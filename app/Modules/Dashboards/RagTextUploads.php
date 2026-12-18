<?php

namespace App\Modules\Dashboards;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

final class RagTextUploads
{
    public const MAX_BYTES = 4096;

    public function store(int $ownerId, mixed $file): string
    {
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw $this->invalid('invalid_file');
        }

        // The client basename is display metadata, never a storage path.
        $name = trim($file->getClientOriginalName(), ' ');

        if ($name === '' || strlen($name) > 1020 || preg_match('/[\p{Cc}\p{Cf}]/u', $name) !== 0
            || mb_strlen($name, 'UTF-8') > 255 || strpbrk($name, '/\\') !== false) {
            throw $this->invalid('invalid_filename');
        }

        if (! str_ends_with(strtolower($name), '.txt')) {
            throw $this->invalid('invalid_file');
        }

        if (preg_match('/(*UCP)\S/u', substr($name, 0, -4)) !== 1) {
            throw $this->invalid('invalid_filename');
        }

        try {
            $bytes = $this->readBounded(@fopen($file->getPathname(), 'rb'));
        } catch (Throwable) {
            throw $this->invalid('invalid_file');
        }

        if ($bytes === null) {
            throw $this->invalid('invalid_file');
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            throw $this->invalid('too_large');
        }

        $this->displayText($bytes);

        $disk = null;
        $writeAttempted = false;

        try {
            $id = (string) Str::uuid();
            $path = $id.'.txt';
            $disk = Storage::disk('rag_uploads');

            DB::transaction(function ($db) use ($ownerId, $id, $path, $name, $bytes, $disk, &$writeAttempted): void {
                // Lock an existing row even when this owner has no previous uploads.
                if ($db->table('users')->where('id', $ownerId)->lockForUpdate()->first(['id']) === null) {
                    throw new RuntimeException('Upload owner unavailable.');
                }

                $uploads = $db->table('rag_text_uploads');
                $version = (int) (clone $uploads)->where('user_id', $ownerId)->where('filename', $name)->max('version') + 1;
                $now = now();

                if (! $uploads->insert([
                    'id' => $id,
                    'user_id' => $ownerId,
                    'filename' => $name,
                    'version' => $version,
                    'checksum' => hash('sha256', $bytes),
                    'size_bytes' => strlen($bytes),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]) || $disk->fileExists($path)) {
                    throw new RuntimeException('Upload could not be reserved.');
                }

                // Also clean up when the adapter fails after writing all or part of the file.
                $writeAttempted = true;
                if (! $disk->put($path, $bytes, 'private')) {
                    throw new RuntimeException('Upload could not be written.');
                }
            });
        } catch (Throwable) {
            if ($writeAttempted && $disk !== null) {
                try {
                    if (! $disk->delete($path)) {
                        Log::warning('RAG text upload cleanup failed.');
                    }
                } catch (Throwable) {
                    Log::warning('RAG text upload cleanup failed.');
                }
            }

            Log::warning('RAG text upload failed.');

            throw $this->invalid('failed');
        }

        return $id;
    }

    /** @return array{name: string, version: int, checksum: string, size: int, chunks: list<array{ordinal: int, start: int, end: int, text: string}>}|null */
    public function preview(int $ownerId, string $id): ?array
    {
        if (! Str::isUuid($id)) {
            return null;
        }

        $id = strtolower($id);

        try {
            $upload = DB::table('rag_text_uploads')->useWritePdo()
                ->where('user_id', $ownerId)->where('id', $id)
                ->first(['filename', 'version', 'checksum', 'size_bytes']);

            if ($upload === null || ($size = (int) $upload->size_bytes) < 1 || $size > self::MAX_BYTES) {
                return null;
            }

            $bytes = $this->readBounded(Storage::disk('rag_uploads')->readStream($id.'.txt'));

            if ($bytes === null || strlen($bytes) !== $size || ! hash_equals($upload->checksum, hash('sha256', $bytes))) {
                return null;
            }

            return [
                'name' => $upload->filename,
                'version' => (int) $upload->version,
                'checksum' => $upload->checksum,
                'size' => $size,
                'chunks' => $this->chunks($this->displayText($bytes)),
            ];
        } catch (ValidationException) {
            return null;
        } catch (Throwable) {
            Log::warning('RAG text upload preview unavailable.');

            return null;
        }
    }

    /** @param  resource|false|null  $stream */
    private function readBounded($stream): ?string
    {
        if (! is_resource($stream)) {
            return null;
        }

        try {
            $bytes = @stream_get_contents($stream, self::MAX_BYTES + 1);

            return is_string($bytes) && (strlen($bytes) > self::MAX_BYTES || feof($stream)) ? $bytes : null;
        } finally {
            fclose($stream);
        }
    }

    private function displayText(string $bytes): string
    {
        $text = str_starts_with($bytes, "\xEF\xBB\xBF") ? substr($bytes, 3) : $bytes;

        // Reject invalid UTF-8, controls, and ASCII-only PDFs; do not treat markup as a file type.
        if (preg_match('/(?![\t\r\n])\p{Cc}/u', $text) !== 0
            || preg_match('/\A%PDF-[0-9]+\.[0-9]+(?:[\r\n]|\z)/', $text) === 1) {
            throw $this->invalid('invalid_text');
        }

        if (preg_match('/(*UCP)\S/u', $text) !== 1) {
            throw $this->invalid('empty');
        }

        return $text;
    }

    /** @return list<array{ordinal: int, start: int, end: int, text: string}> */
    private function chunks(string $text): array
    {
        preg_match_all('/(*UCP)\S+/u', $text, $matches, PREG_OFFSET_CAPTURE);
        $words = $matches[0];
        $total = count($words);
        $chunks = [];

        for ($start = 0; $start < $total; $start += 4) {
            $end = min($start + 5, $total);
            $firstByte = $words[$start][1];
            [$lastWord, $lastByte] = $words[$end - 1];

            $chunks[] = [
                'ordinal' => count($chunks) + 1,
                'start' => $start + 1,
                'end' => $end,
                'text' => substr($text, $firstByte, $lastByte + strlen($lastWord) - $firstByte),
            ];

            if ($end === $total) {
                break;
            }
        }

        return $chunks;
    }

    private function invalid(string $key): ValidationException
    {
        return ValidationException::withMessages(['file' => __('rag.upload.'.$key)]);
    }
}

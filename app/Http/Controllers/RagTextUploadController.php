<?php

namespace App\Http\Controllers;

use App\Modules\Dashboards\RagTextUploads;
use App\Modules\Dashboards\RagUploadHistory;
use App\Modules\Dashboards\TemplateRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as ViewResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RagTextUploadController extends Controller
{
    private const MAX_HISTORY_QUERY_LENGTH = 100;

    private const MAX_HISTORY_PAGE = 999_999_999;

    public function __construct(private TemplateRegistry $registry, private RagTextUploads $uploads) {}

    public function show(Request $request, ?string $upload = null): ViewResponse
    {
        $ownerId = $this->owner($request);
        if ($upload !== null) {
            $upload = $this->uploads->preview($ownerId, $upload);
            abort_if($upload === null, 404);
        }

        return response()->view('admin.rag-upload', ['upload' => $upload, 'maxBytes' => RagTextUploads::MAX_BYTES], 200, [
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ownerId = $this->owner($request);

        try {
            $id = $this->uploads->store($ownerId, $request->file('file'));
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return to_route('dashboards.rag.upload')->withErrors($exception->errors());
        }

        return to_route('dashboards.rag.upload.preview', ['upload' => $id], 303);
    }

    public function history(Request $request, RagUploadHistory $history): Response
    {
        $ownerId = $this->owner($request);
        $parameters = $request->query->all();
        $query = $parameters['q'] ?? '';
        $page = array_key_exists('page', $parameters) ? $parameters['page'] : '1';
        $headers = ['Referrer-Policy' => 'no-referrer'];
        $errors = [];

        if (! is_string($query) || preg_match('/[\p{Cc}\p{Cf}]/u', $query) !== 0
            || mb_strlen($query, 'UTF-8') > self::MAX_HISTORY_QUERY_LENGTH) {
            $errors['q'] = __('rag.upload.invalid_history_query', ['max' => self::MAX_HISTORY_QUERY_LENGTH]);
        }

        if (! is_string($page) || preg_match('/\A[1-9][0-9]*\z/', $page) !== 1 || $page > self::MAX_HISTORY_PAGE) {
            $errors['page'] = __('rag.upload.invalid_history_page', ['max' => self::MAX_HISTORY_PAGE]);
        }

        if ($errors !== []) {
            $headers['Cache-Control'] = 'private, no-store';

            if ($request->expectsJson()) {
                $exception = ValidationException::withMessages($errors);

                return response()->json(['message' => $exception->getMessage(), 'errors' => $exception->errors()], 422, $headers);
            }

            return to_route('dashboards.rag.upload.history')->withErrors($errors)->withHeaders($headers);
        }

        $uploads = $history->paginate($ownerId, $query, (int) $page)->withPath(route('dashboards.rag.upload.history'));

        if ($query !== '') {
            $uploads->appends(['q' => $query]);
        }

        return response()->view('admin.rag-upload-history', ['uploads' => $uploads, 'query' => $query], 200, $headers);
    }

    private function owner(Request $request): int
    {
        $user = $request->user();
        abort_unless($this->registry->available($user)->has('rag-llm'), 404);
        abort_unless($user->can(TemplateRegistry::RAG_UPLOAD_PERMISSION), 403);

        return $user->id;
    }
}

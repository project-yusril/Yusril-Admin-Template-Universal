<?php

namespace App\Modules\Demo;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RagSourceSearch
{
    public static function search(int $ownerId, string $query, int $topK): Collection
    {
        if ($topK < 1 || ! preg_match_all('/[\p{L}\p{N}]+/u', mb_convert_case($query, MB_CASE_LOWER_SIMPLE, 'UTF-8'), $matches)) {
            return new Collection;
        }

        // OR allows partial evidence; rank rewards coverage across distinct terms.
        $terms = implode(' | ', array_slice(array_unique($matches[0]), 0, 20));
        $vector = "to_tsvector('simple', sources.body)";
        $tsquery = "to_tsquery('simple', ?)";

        return self::scopedSources($ownerId)
            ->whereRaw("$vector @@ $tsquery", [$terms])
            ->orderByRaw("ts_rank($vector, $tsquery) desc", [$terms])
            ->orderBy('documents.id')
            ->orderBy('sources.ordinal')
            ->limit(min($topK, 5))
            ->get();
    }

    public static function source(int $ownerId, int $documentId, int $version, int $ordinal): ?object
    {
        return self::scopedSources($ownerId)
            ->where('documents.id', $documentId)
            ->where('sources.version', $version)
            ->where('sources.ordinal', $ordinal)
            ->first();
    }

    private static function scopedSources(int $ownerId): Builder
    {
        return DB::table('demo_document_chunks as sources')
            ->join('demo_documents as documents', function (JoinClause $join): void {
                $join->on('documents.id', '=', 'sources.document_id')
                    ->on('documents.version', '=', 'sources.version');
            })
            ->where('documents.owner_id', $ownerId)
            ->where('documents.demo_batch', DemoSeeder::BATCH)
            ->where('documents.status', 'ready')
            ->select([
                'documents.id as document_id',
                'documents.filename',
                'documents.collection_key',
                'sources.version',
                'sources.ordinal',
                'sources.start_word',
                'sources.end_word',
                'sources.body',
            ]);
    }
}

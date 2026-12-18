<?php

namespace App\Modules\Demo;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DemoDocuments
{
    public function forOwner(int $ownerId): Collection
    {
        return DB::table('demo_documents')->where('owner_id', $ownerId)->orderBy('id')->get();
    }

    public function chunksForOwner(int $ownerId, int $documentId): Collection
    {
        return DB::table('demo_document_chunks as chunks')
            ->join('demo_documents as documents', 'documents.id', '=', 'chunks.document_id')
            ->where('documents.owner_id', $ownerId)
            ->where('documents.status', 'ready')
            ->where('documents.id', $documentId)
            ->orderBy('chunks.ordinal')
            ->get(['chunks.*']);
    }
}

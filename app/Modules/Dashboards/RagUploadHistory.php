<?php

namespace App\Modules\Dashboards;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

final class RagUploadHistory
{
    /** @return LengthAwarePaginator<int, stdClass> */
    public function paginate(int $ownerId, string $query, int $page): LengthAwarePaginator
    {
        $uploads = DB::table('rag_text_uploads')->where('user_id', $ownerId);

        if ($query !== '') {
            // An explicit escape character makes backslashes ordinary characters.
            $literal = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $uploads->whereRaw("filename ILIKE ? ESCAPE '!'", ['%'.$literal.'%']);
        }

        $perPage = 10;
        $total = $uploads->count();

        // Count first so out-of-range pages never execute a large OFFSET.
        $items = $page <= (int) ceil($total / $perPage)
            ? $uploads->orderByDesc('created_at')->orderBy('filename')->orderByDesc('version')->orderByDesc('id')
                ->forPage($page, $perPage)->get(['id', 'filename', 'version', 'size_bytes', 'created_at'])
            : [];

        return new LengthAwarePaginator($items, $total, $perPage, $page);
    }
}

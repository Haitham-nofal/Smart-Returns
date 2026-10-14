<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaginationMeta
{
    public static function from(
        LengthAwarePaginator $paginator
    ): array {
        $lastPage = max(1, $paginator->lastPage());

        $pages = $lastPage <= 3
            ? range(1, $lastPage)
            : [1, 2, 3, '...', $lastPage];

        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $lastPage,
            'pages' => $pages,
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'next_page_url' => $paginator->nextPageUrl(),
        ];
    }
}
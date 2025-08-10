<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

trait Pager
{
    public function pageResults(LengthAwarePaginator $results, ?callable $dataMapper = null): array
    {
        return [
            'currentPage' => $results->currentPage(),
            'perPage' => $results->perPage(),
            'total' => $results->total(),
            'lastPage' => $results->lastPage(),
            'data' =>  $dataMapper ? array_map($dataMapper, $results->items()) : $results->items(),
        ];
    }
    
    public function simplePageResults(Paginator $results, ?callable $dataMapper = null, $items = null): array
    {
        $items = $items ?? $results->items();
        return [
            'currentPage' => $results->currentPage(),
            'perPage' => $results->perPage(),
            // 'total' => $results->total(),
            // 'lastPage' => $results->lastPage(),
            'data' =>  $dataMapper ? array_map($dataMapper, $results->items()) : $items,
        ];
    }
}

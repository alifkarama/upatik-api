<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

abstract class Controller
{
    /** Bentuk Paginated<T> di frontend: data, total, page, per_page, total_pages. */
    protected function paginated(LengthAwarePaginator $p, string $resource): array
    {
        return [
            'data' => $resource::collection($p->getCollection())->resolve(),
            'total' => $p->total(),
            'page' => $p->currentPage(),
            'per_page' => $p->perPage(),
            'total_pages' => max(1, $p->lastPage()),
        ];
    }

    /** Pencarian sederhana (LIKE, tidak peka huruf besar/kecil) pada beberapa kolom. */
    protected function cari(Builder $query, ?string $q, array $kolom): Builder
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $query;
        }
        $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';

        return $query->where(function (Builder $w) use ($kolom, $pola) {
            foreach ($kolom as $k) {
                $w->orWhereRaw("LOWER($k) LIKE ?", [$pola]);
            }
        });
    }
}

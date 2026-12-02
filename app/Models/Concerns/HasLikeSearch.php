<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasLikeSearch
{
    /**
     * Bangun pola LIKE huruf kecil yang aman terhadap wildcard dan portabel di SQLite maupun PostgreSQL.
     */
    protected function makeLikePattern(string $term): string
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($term)));

        return "%{$escaped}%";
    }

    /**
     * Terapkan kondisi pencarian case-insensitive pada kolom tertentu.
     */
    protected function whereLikeColumn(Builder $query, string $column, string $pattern, string $boolean = 'or'): Builder
    {
        $method = $boolean === 'and' ? 'whereRaw' : 'orWhereRaw';

        return $query->{$method}("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
    }
}

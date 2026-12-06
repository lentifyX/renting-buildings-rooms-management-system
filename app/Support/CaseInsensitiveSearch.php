<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CaseInsensitiveSearch
{
    public static function where(
        Builder $query,
        string $column,
        string $search,
        bool $or = false,
        bool $castToText = false
    ): void {
        $expression = $castToText ? "CAST({$column} AS TEXT)" : $column;
        $sql = "LOWER({$expression}) LIKE ?";
        $bindings = ['%'.Str::lower($search).'%'];

        if ($or) {
            $query->orWhereRaw($sql, $bindings);
        } else {
            $query->whereRaw($sql, $bindings);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait HandlesAdminListing
{
    protected function resolvePerPage(Request $request, int $default = 15): int
    {
        $perPage = (int) $request->integer('per_page', $default);

        return max(10, min(100, $perPage));
    }

    protected function resolveSearch(Request $request): string
    {
        return trim((string) $request->string('search', ''));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, string>  $columns
     * @return Builder<TModel>
     */
    protected function applySearchFilter(Builder $query, string $search, array $columns): Builder
    {
        if ($search === '' || $columns === []) {
            return $query;
        }

        $connection = $query->getConnection();
        $operator = ($connection instanceof Connection && $connection->getDriverName() === 'pgsql') ? 'ilike' : 'like';
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        return $query->where(function (Builder $sub) use ($columns, $operator, $pattern): void {
            foreach ($columns as $idx => $column) {
                if ($idx === 0) {
                    $sub->where($column, $operator, $pattern);
                } else {
                    $sub->orWhere($column, $operator, $pattern);
                }
            }
        });
    }
}

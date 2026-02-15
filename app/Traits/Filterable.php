<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (method_exists($this, 'filter' . ucfirst($field))) {
                $this->{'filter' . ucfirst($field)}($query, $value);
            } elseif (in_array($field, $this->filterable ?? [])) {
                $query->where($field, $value);
            }
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $term, array $columns = []): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $searchable = $columns ?: ($this->searchable ?? []);

        return $query->where(function ($q) use ($term, $searchable) {
            foreach ($searchable as $column) {
                $q->orWhere($column, 'LIKE', "%{$term}%");
            }
        });
    }

    public function scopeSortBy(Builder $query, ?string $column, string $direction = 'asc'): Builder
    {
        if (empty($column)) {
            return $query;
        }

        $sortable = $this->sortable ?? [];
        
        if (in_array($column, $sortable) || empty($sortable)) {
            $query->orderBy($column, $direction === 'desc' ? 'desc' : 'asc');
        }

        return $query;
    }
}

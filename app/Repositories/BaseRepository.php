<?php

namespace App\Repositories;

use App\Repositories\Contracts\RepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

abstract class BaseRepository implements RepositoryInterface
{
    protected Model $model;
    protected Builder $query;

    public function __construct()
    {
        $this->model = app($this->model());
        $this->resetQuery();
    }

    abstract protected function model(): string;

    protected function resetQuery(): void
    {
        $this->query = $this->model->newQuery();
    }

    public function all(array $columns = ['*']): Collection
    {
        $result = $this->query->get($columns);
        $this->resetQuery();
        return $result;
    }

    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        $result = $this->query->paginate($perPage, $columns);
        $this->resetQuery();
        return $result;
    }

    public function find(int $id, array $columns = ['*']): ?Model
    {
        $result = $this->query->find($id, $columns);
        $this->resetQuery();
        return $result;
    }

    public function findOrFail(int $id, array $columns = ['*']): Model
    {
        $result = $this->query->findOrFail($id, $columns);
        $this->resetQuery();
        return $result;
    }

    public function findBy(string $field, mixed $value, array $columns = ['*']): ?Model
    {
        $result = $this->query->where($field, $value)->first($columns);
        $this->resetQuery();
        return $result;
    }

    public function findWhere(array $conditions, array $columns = ['*']): Collection
    {
        $result = $this->query->where($conditions)->get($columns);
        $this->resetQuery();
        return $result;
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $model = $this->findOrFail($id);
        $model->update($data);
        return $model->fresh();
    }

    public function delete(int $id): bool
    {
        return $this->findOrFail($id)->delete();
    }

    public function with(array $relations): self
    {
        $this->query->with($relations);
        return $this;
    }

    public function withCount(array $relations): self
    {
        $this->query->withCount($relations);
        return $this;
    }

    public function filter(array $filters): self
    {
        if (method_exists($this->model, 'scopeFilter')) {
            $this->query->filter($filters);
        }
        return $this;
    }

    public function search(?string $term): self
    {
        if (method_exists($this->model, 'scopeSearch')) {
            $this->query->search($term);
        }
        return $this;
    }

    public function sortBy(?string $column, string $direction = 'asc'): self
    {
        if (method_exists($this->model, 'scopeSortBy')) {
            $this->query->sortBy($column, $direction);
        }
        return $this;
    }

    public function withTrashed(): self
    {
        $this->query->withTrashed();
        return $this;
    }

    public function onlyTrashed(): self
    {
        $this->query->onlyTrashed();
        return $this;
    }

    public function restore(int $id): Model
    {
        $model = $this->model->withTrashed()->findOrFail($id);
        $model->restore();
        return $model;
    }

    public function forceDelete(int $id): bool
    {
        return $this->model->withTrashed()->findOrFail($id)->forceDelete();
    }
}

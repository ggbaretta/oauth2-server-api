<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService extends BaseService
{
    public function __construct(
        protected UserRepository $repository
    ) {}

    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository
            ->search($params['search'] ?? null)
            ->filter($params['filters'] ?? [])
            ->sortBy($params['sort'] ?? 'created_at', $params['direction'] ?? 'desc')
            ->paginate($params['per_page'] ?? 15);
    }

    public function create(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        return $this->repository->create($data);
    }

    public function update(int $id, array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        return $this->repository->update($id, $data);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->repository->findByEmail($email);
    }

    public function listTrashed(array $params = []): LengthAwarePaginator
    {
        return $this->repository
            ->onlyTrashed()
            ->search($params['search'] ?? null)
            ->sortBy($params['sort'] ?? 'deleted_at', $params['direction'] ?? 'desc')
            ->paginate($params['per_page'] ?? 15);
    }

    public function restore(int $id): User
    {
        return $this->repository->restore($id);
    }

    public function forceDelete(int $id): bool
    {
        return $this->repository->forceDelete($id);
    }
}

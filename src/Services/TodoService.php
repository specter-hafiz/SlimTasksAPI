<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\TodoRepository;

final class TodoService
{
    public function __construct(private readonly TodoRepository $repo) {}

    public function listByUser(string $userId): array
    {
        return $this->repo->findByUser($userId);
    }

    public function create(string $userId, string $title): array
    {
        return $this->repo->create($userId, $title);
    }

    public function update(string $userId, string $todoId, ?string $title, ?bool $completed): bool
    {
        return $this->repo->updateOwned($userId, $todoId, $title, $completed);
    }

    public function delete(string $userId, string $todoId): bool
    {
        return $this->repo->deleteOwned($userId, $todoId);
    }
}
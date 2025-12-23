<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\TodoService;
use App\Utils\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class TodoController
{
    public function __construct(private readonly TodoService $todos) {}

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $userId = (string)$request->getAttribute('userId');
        $list = $this->todos->listByUser($userId);
        return JsonResponder::json($response, ['data' => $list], 200);
    }

    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $userId = (string)$request->getAttribute('userId');
        $data = (array)($request->getParsedBody() ?? []);
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            return JsonResponder::json($response, ['error' => 'Title is required'], 422);
        }
        $created = $this->todos->create($userId, $title);
        return JsonResponder::json($response, $created, 201);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $userId = (string)$request->getAttribute('userId');
        $todoId = (string)($args['id'] ?? '');
        $data = (array)($request->getParsedBody() ?? []);
        $title = isset($data['title']) ? trim((string)$data['title']) : null;
        $completed = isset($data['completed']) ? (bool)$data['completed'] : null;

        if ($title !== null && $title === '') {
            return JsonResponder::json($response, ['error' => 'Title cannot be empty'], 422);
        }

        $ok = $this->todos->update($userId, $todoId, $title, $completed);
        if (!$ok) {
            return JsonResponder::json($response, ['error' => 'Not found'], 404);
        }
        return JsonResponder::json($response, ['message' => 'Updated'], 200);
    }

    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $userId = (string)$request->getAttribute('userId');
        $todoId = (string)($args['id'] ?? '');
        $ok = $this->todos->delete($userId, $todoId);
        if (!$ok) {
            return JsonResponder::json($response, ['error' => 'Not found'], 404);
        }
        return JsonResponder::json($response, ['message' => 'Deleted'], 200);
    }
}
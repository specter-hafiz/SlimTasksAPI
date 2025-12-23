<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Utils\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array)($request->getParsedBody() ?? []);
        $email = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if ($email === '' || $password === '') {
            return JsonResponder::json($response, ['error' => 'Email and password are required'], 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return JsonResponder::json($response, ['error' => 'Invalid email'], 422);
        }

        try {
            $this->auth->register($email, $password);
            return JsonResponder::json($response, ['message' => 'Registered successfully'], 201);
        } catch (\DomainException $e) {
            return JsonResponder::json($response, ['error' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            return JsonResponder::json($response, ['error' => 'Server error'], 500);
        }
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array)($request->getParsedBody() ?? []);
        $email = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');

        try {
            $token = $this->auth->login($email, $password);
            return JsonResponder::json($response, ['token' => $token], 200);
        } catch (\DomainException $e) {
            return JsonResponder::json($response, ['error' => 'Invalid credentials'], 401);
        } catch (\Throwable $e) {
            return JsonResponder::json($response, ['error' => 'Server error'], 500);
        }
    }
}
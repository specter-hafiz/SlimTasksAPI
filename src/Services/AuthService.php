<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use Firebase\JWT\JWT;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly string $jwtSecret,
        private readonly string $issuer,
        private readonly string $audience,
        private readonly int $ttlSeconds
    ) {}

    public function register(string $email, string $password): void
    {
        $existing = $this->users->findByEmail($email);
        if ($existing) {
            throw new \DomainException('Email already registered');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->users->create($email, $hash);
    }

    public function login(string $email, string $password): string
    {
        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new \DomainException('Invalid credentials');
        }
        $now = time();
        $payload = [
            'iss' => $this->issuer,
            'aud' => $this->audience,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $this->ttlSeconds,
            'sub' => (string)$user['_id'], // ObjectId hex string
            'email' => $user['email'],
        ];
        return JWT::encode($payload, $this->jwtSecret, 'HS256');
    }
}
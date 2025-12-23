<?php
declare(strict_types=1);

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $secret,
        private readonly string $issuer,
        private readonly string $audience
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $auth = $request->getHeaderLine('Authorization');
        if (!str_starts_with($auth, 'Bearer ')) {
            return $this->unauthorized('Missing bearer token');
        }
        $jwt = trim(substr($auth, 7));
        try {
            $decoded = JWT::decode($jwt, new Key($this->secret, 'HS256'));
            if (($decoded->iss ?? null) !== $this->issuer || ($decoded->aud ?? null) !== $this->audience) {
                return $this->unauthorized('Invalid token issuer/audience');
            }
            $userId = $decoded->sub ?? null;
            if (!$userId || !is_string($userId)) {
                return $this->unauthorized('Invalid token subject');
            }
            return $handler->handle($request->withAttribute('userId', $userId));
        } catch (\Throwable $e) {
            return $this->unauthorized('Invalid token');
        }
    }

    private function unauthorized(string $message): ResponseInterface
    {
        $res = new Response(401);
        $res->getBody()->write(json_encode(['error' => $message], JSON_UNESCAPED_SLASHES));
        return $res->withHeader('Content-Type', 'application/json');
    }
}
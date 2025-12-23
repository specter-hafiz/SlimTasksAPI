<?php
declare(strict_types=1);

namespace App\Utils;

use Psr\Http\Message\ResponseInterface;

final class JsonResponder
{
    public static function json(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $response = $response->withStatus($status)->withHeader('Content-Type', 'application/json');
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_SLASHES));
        return $response;
    }
}
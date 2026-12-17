<?php

declare(strict_types=1);

namespace CalmDaily\Support;

use Psr\Http\Message\ResponseInterface;

final class JsonResponder
{
    /**
     * @param array<string, mixed>|list<mixed> $data
     */
    public static function write(ResponseInterface $response, array $data, int $status = 200): ResponseInterface
    {
        $payload = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $response->getBody()->write($payload);

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Middleware;

use CalmDaily\Support\Csrf;
use CalmDaily\Support\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Csrf $csrf)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array($request->getMethod(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $body = $request->getParsedBody();
            $token = null;
            if (is_array($body) && isset($body['csrf_token'])) {
                $token = (string) $body['csrf_token'];
            } else {
                $token = $request->getHeaderLine('X-CSRF-Token');
                $token = $token !== '' ? $token : null;
            }

            if (!$this->csrf->verify($token)) {
                return JsonResponder::write(
                    new Response(),
                    ['ok' => false, 'message' => '请求无效，请刷新页面后重试。'],
                    403
                );
            }
        }

        return $handler->handle($request);
    }
}

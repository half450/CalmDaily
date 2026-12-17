<?php

declare(strict_types=1);

namespace CalmDaily\Middleware;

use CalmDaily\Service\AuthService;
use CalmDaily\Support\AppPaths;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class RequireAdminMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AppPaths $paths,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->auth->isLoggedIn()) {
            $accept = $request->getHeaderLine('Accept');
            $isJson = str_contains($accept, 'application/json')
                || str_contains($request->getHeaderLine('X-Requested-With'), 'XMLHttpRequest');
            $isParseLive = $request->getMethod() === 'POST'
                && str_contains($request->getUri()->getPath(), 'parse-live');

            if ($isJson || $isParseLive) {
                $response = new Response(401);
                $response->getBody()->write(json_encode(
                    ['ok' => false, 'message' => '未登录'],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ));
                return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
            }

            $response = new Response(302);
            return $response->withHeader('Location', $this->paths->url('/admin/login'));
        }

        return $handler->handle($request);
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Admin;

use CalmDaily\Service\AuthService;
use CalmDaily\Support\AppPaths;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class LogoutController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AppPaths $paths,
    ) {
    }

    public function handle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request, $response);
        $this->auth->logout();
        return (new Response(302))->withHeader('Location', $this->paths->url('/admin/login'));
    }
}

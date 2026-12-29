<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Admin;

use CalmDaily\Service\AuthService;
use CalmDaily\Support\AppPaths;
use CalmDaily\Support\Csrf;
use CalmDaily\Support\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class LoginController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Csrf $csrf,
        private readonly View $view,
        private readonly AppPaths $paths,
    ) {
    }

    public function handle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if ($this->auth->isLoggedIn()) {
            return (new Response(302))->withHeader('Location', $this->paths->url('/admin'));
        }

        $error = '';
        if ($request->getMethod() === 'POST') {
            $body = $request->getParsedBody();
            $body = is_array($body) ? $body : [];

            if (!$this->csrf->verify(isset($body['csrf_token']) ? (string) $body['csrf_token'] : null)) {
                $error = '请求无效，请刷新页面后重试。';
            } elseif ($this->auth->isLoginLocked()) {
                $error = '登录尝试过多，请稍后再试。';
            } else {
                $result = $this->auth->attemptLogin(
                    (string) ($body['username'] ?? ''),
                    (string) ($body['password'] ?? '')
                );
                if ($result === true) {
                    return (new Response(302))->withHeader('Location', $this->paths->url('/admin'));
                }
                $error = $result;
            }
        }

        $cssFile = dirname(__DIR__, 3) . '/public/assets/admin.css';
        $cssVersion = is_file($cssFile) ? (string) filemtime($cssFile) : '1';

        return $this->view->render($response, 'admin/login.php', [
            'error' => $error,
            'csrfToken' => $this->csrf->token(),
            'loginUrl' => $this->paths->url('/admin/login'),
            'assetsCss' => $this->paths->assetUrl('/assets/admin.css') . '?v=' . $cssVersion,
            'e' => static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SessionMiddleware implements MiddlewareInterface
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(private readonly array $settings)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $name = (string) ($this->settings['session']['name'] ?? 'calmdaily_admin');
            session_name($name);

            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $cookiePath = '/';
            $basePath = (string) ($this->settings['app']['base_path'] ?? '');
            if ($basePath !== '' && $basePath !== '/') {
                $cookiePath = rtrim($basePath, '/') . '/';
            } elseif (isset($_SERVER['SCRIPT_NAME'])) {
                $detected = str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME']));
                if ($detected !== '/' && $detected !== '.') {
                    // Prefer parent of /public when SCRIPT_NAME ends with /public/index.php
                    if (str_ends_with($detected, '/public')) {
                        $detected = substr($detected, 0, -strlen('/public'));
                    }
                    $cookiePath = ($detected === '' ? '/' : rtrim($detected, '/') . '/');
                }
            }

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => $cookiePath,
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        return $handler->handle($request);
    }
}

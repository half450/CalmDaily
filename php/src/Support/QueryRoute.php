<?php

declare(strict_types=1);

namespace CalmDaily\Support;

final class QueryRoute
{
    /** @var array<string, array<string, string>> */
    private const MAP = [
        'api' => [
            'site' => '/api/site',
            'interest' => '/api/interest',
            'interestclick' => '/api/interest/click',
            'interest/click' => '/api/interest/click',
        ],
        'admin' => [
            '' => '/admin',
            'index' => '/admin',
            'login' => '/admin/login',
            'logout' => '/admin/logout',
            'parselive' => '/admin/parse-live',
            'parse-live' => '/admin/parse-live',
        ],
    ];

    /** @var array<string, array{0: string, 1: string}> */
    private const PATH_TO_QUERY = [
        '/api/site' => ['api', 'site'],
        '/api/interest' => ['api', 'interest'],
        '/api/interest/click' => ['api', 'interestClick'],
        '/admin' => ['admin', 'index'],
        '/admin/login' => ['admin', 'login'],
        '/admin/logout' => ['admin', 'logout'],
        '/admin/parse-live' => ['admin', 'parseLive'],
    ];

    public static function applyToGlobals(): void
    {
        $controller = self::queryValue(['Controller', 'controller']);
        if ($controller === '') {
            return;
        }

        $action = self::queryValue(['action', 'Action']);
        $path = self::toPath($controller, $action);
        if ($path === null) {
            $path = '/__unknown_query_route__';
        }

        $query = $_GET;
        foreach (['Controller', 'controller', 'action', 'Action'] as $key) {
            unset($query[$key]);
        }

        $prefix = self::detectBasePath();
        $requestUri = $prefix . $path;
        if ($query !== []) {
            $requestUri .= '?' . http_build_query($query);
        }

        $_SERVER['REQUEST_URI'] = $requestUri;
        $_GET = $query;
        $_REQUEST = array_merge($_POST, $_GET);
    }

    public static function toPath(string $controller, string $action): ?string
    {
        $controller = strtolower(trim($controller));
        $action = strtolower(trim($action));
        return self::MAP[$controller][$action] ?? null;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function fromPath(string $path): ?array
    {
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            $path = '/admin';
        }
        return self::PATH_TO_QUERY[$path] ?? null;
    }

    /**
     * @param list<string> $keys
     */
    private static function queryValue(array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
                return trim((string) $_GET[$key]);
            }
        }
        return '';
    }

    private static function detectBasePath(): string
    {
        $configured = rtrim((string) ($_ENV['APP_BASE_PATH'] ?? ''), '/');
        if ($configured !== '' && $configured !== '/') {
            return $configured;
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $detected = str_replace('\\', '/', dirname($scriptName));
        if ($detected === '/' || $detected === '.' || $detected === '') {
            return '';
        }
        if (str_ends_with($detected, '/public')) {
            $detected = substr($detected, 0, -strlen('/public'));
        }
        return rtrim($detected, '/');
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Support;

final class AppPaths
{
    public function __construct(private readonly string $basePath)
    {
    }

    public function url(string $path): string
    {
        $route = QueryRoute::fromPath($path);
        $script = $this->scriptName();
        if ($route === null) {
            $path = '/' . ltrim($path, '/');
            $base = rtrim($this->basePath, '/');
            return ($base === '' ? '' : $base) . $path;
        }

        return $script . '?Controller=' . rawurlencode($route[0]) . '&action=' . rawurlencode($route[1]);
    }

    public function assetUrl(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $dir = str_replace('\\', '/', dirname($this->scriptName()));
        if ($dir === '/' || $dir === '.' || $dir === '') {
            return $path;
        }
        return rtrim($dir, '/') . $path;
    }

    private function scriptName(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script !== '' && str_ends_with($script, '.php')) {
            return $script;
        }

        $base = rtrim($this->basePath, '/');
        return ($base === '' ? '' : $base) . '/public/index.php';
    }
}

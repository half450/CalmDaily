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
        $path = '/' . ltrim($path, '/');
        $base = rtrim($this->basePath, '/');
        return ($base === '' ? '' : $base) . $path;
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Support;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class View
{
    public function __construct(private readonly string $templatesDir)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $path = $this->templatesDir . '/' . ltrim($template, '/');
        if (!is_file($path)) {
            throw new RuntimeException('Template not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $path;
        $html = (string) ob_get_clean();

        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}

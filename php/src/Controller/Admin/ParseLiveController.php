<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Admin;

use CalmDaily\Service\LiveApiService;
use CalmDaily\Support\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ParseLiveController
{
    public function __construct(private readonly LiveApiService $liveApi)
    {
    }

    public function handle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];
        $pageInput = $body['live_page_url'] ?? '';
        $detail = $this->liveApi->resolveFromPageInput($pageInput, '');

        if (!is_array($detail)) {
            return JsonResponder::write($response, [
                'ok' => false,
                'message' => is_string($detail) ? $detail : '解析失败',
            ], 200);
        }

        return JsonResponder::write($response, [
            'ok' => true,
            'message' => 'ok',
            'data' => [
                'pageUrl' => $detail['pageUrl'],
                'contId' => $detail['contId'],
                'title' => $detail['title'],
                'statusText' => $detail['statusText'],
                'isOnAir' => !empty($detail['isOnAir']),
            ],
        ], 200);
    }
}

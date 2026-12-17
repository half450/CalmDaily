<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Api;

use CalmDaily\Service\ConfigStore;
use CalmDaily\Support\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SiteController
{
    public function __construct(private readonly ConfigStore $configStore)
    {
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request);

        $response = $response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->withHeader('Pragma', 'no-cache');

        return JsonResponder::write($response, $this->configStore->publicSiteConfig(), 200);
    }
}

<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Api;

use CalmDaily\Service\ConfigStore;
use CalmDaily\Service\InterestService;
use CalmDaily\Support\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class InterestController
{
    public function __construct(
        private readonly InterestService $interestService,
        private readonly ConfigStore $configStore,
    ) {
    }

    public function scores(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->getQueryParams();
        $userId = InterestService::cleanId($query['userId'] ?? '');
        $clientId = InterestService::cleanId($query['clientId'] ?? '');

        $scores = [];
        if ($this->configStore->isRecommendEnabled()) {
            try {
                $scores = $this->interestService->scores($userId, $clientId);
            } catch (Throwable) {
                $scores = [];
            }
        }

        return JsonResponder::write($this->noStore($response), ['scores' => (object) $scores], 200);
    }

    public function click(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            // sendBeacon 以 text/plain 发送，避免触发预检
            $body = json_decode((string) $request->getBody(), true);
        }
        if (!is_array($body)) {
            return JsonResponder::write($this->noStore($response), ['ok' => false, 'error' => 'invalid body'], 400);
        }

        $userId = InterestService::cleanId($body['userId'] ?? '');
        $clientId = InterestService::cleanId($body['clientId'] ?? '');
        $nodeId = InterestService::cleanNumber($body['nodeId'] ?? '');
        $source = (string) ($body['source'] ?? '');
        $contId = InterestService::cleanNumber($body['contId'] ?? '');

        if (($userId === '' && $clientId === '') || $nodeId === null || !InterestService::isValidSource($source)) {
            return JsonResponder::write($this->noStore($response), ['ok' => false, 'error' => 'invalid params'], 400);
        }

        if (!$this->configStore->isRecommendEnabled()) {
            return JsonResponder::write($this->noStore($response), ['ok' => true], 200);
        }

        try {
            $this->interestService->record($userId, $clientId, $nodeId, $source, $contId);
        } catch (Throwable) {
            return JsonResponder::write($this->noStore($response), ['ok' => false, 'error' => 'db error'], 500);
        }

        return JsonResponder::write($this->noStore($response), ['ok' => true], 200);
    }

    private function noStore(ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->withHeader('Pragma', 'no-cache');
    }
}

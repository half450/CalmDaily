<?php

declare(strict_types=1);

namespace CalmDaily\Service;

final class SpecialNewsService
{
    public function __construct(
        private readonly string $token,
        private readonly string $clientType,
        private readonly string $detailsApi = 'https://api.cyol.com/specialNews/details',
    ) {
    }

    /**
     * @param list<string> $contIds
     * @return array<string, list<array{id: string, name: string}>>
     */
    public function nodesByContIds(array $contIds): array
    {
        $ids = [];
        foreach ($contIds as $contId) {
            $contId = trim((string) $contId);
            if (preg_match('/^[1-9][0-9]{0,17}$/', $contId) === 1) {
                $ids[$contId] = $contId;
            }
        }
        $ids = array_values($ids);
        if ($ids === []) {
            return [];
        }

        $rawById = $this->fetchDetails($ids);
        $out = [];
        foreach ($rawById as $contId => $raw) {
            $out[$contId] = $this->parseNodes($raw);
        }
        return $out;
    }

    /**
     * @param list<string> $contIds
     * @return array<string, string>
     */
    private function fetchDetails(array $contIds): array
    {
        if (function_exists('curl_multi_init')) {
            return $this->fetchDetailsMulti($contIds);
        }

        $out = [];
        foreach ($contIds as $contId) {
            $out[$contId] = $this->fetchDetailsOne($contId);
        }
        return $out;
    }

    /**
     * @param list<string> $contIds
     * @return array<string, string>
     */
    private function fetchDetailsMulti(array $contIds): array
    {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($contIds as $contId) {
            $ch = $this->makeHandle($contId);
            if ($ch === false) {
                continue;
            }
            $handles[$contId] = $ch;
            curl_multi_add_handle($mh, $ch);
        }

        $running = 0;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $out = [];
        foreach ($handles as $contId => $ch) {
            $raw = curl_multi_getcontent($ch);
            $out[$contId] = is_string($raw) ? $raw : '';
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }

    private function fetchDetailsOne(string $contId): string
    {
        $ch = $this->makeHandle($contId);
        if ($ch === false) {
            return '';
        }
        $raw = curl_exec($ch);
        curl_close($ch);
        return is_string($raw) ? $raw : '';
    }

    /**
     * @return \CurlHandle|false
     */
    private function makeHandle(string $contId): mixed
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $payload = json_encode(['contId' => (int) $contId]);
        if (!is_string($payload)) {
            return false;
        }

        $ch = curl_init($this->detailsApi);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'cyol-client-type: ' . $this->clientType,
            'cyol-token: ' . $this->token,
        ]);
        return $ch;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function parseNodes(string $raw): array
    {
        if ($raw === '') {
            return [];
        }
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            return [];
        }
        $data = $json['data'] ?? null;
        if (isset($json['code']) && (int) $json['code'] !== 200) {
            return [];
        }
        if (!is_array($data)) {
            return [];
        }
        if (isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        $nodes = [];
        foreach ($data['specialChildList'] ?? [] as $child) {
            if (!is_array($child)) {
                continue;
            }
            $info = isset($child['nodeInfo']) && is_array($child['nodeInfo']) ? $child['nodeInfo'] : [];
            $id = trim((string) ($info['nodeId'] ?? ''));
            if ($id === '' || preg_match('/^[1-9][0-9]{0,17}$/', $id) !== 1) {
                continue;
            }
            $name = trim((string) ($info['name'] ?? $info['nodeName'] ?? $child['name'] ?? ''));
            $nodes[] = ['id' => $id, 'name' => $name];
        }
        return $nodes;
    }
}

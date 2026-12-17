<?php

declare(strict_types=1);

namespace CalmDaily\Service;

use CalmDaily\Support\Sanitizer;
use JsonException;

final class LiveApiService
{
    public function __construct(
        private readonly Sanitizer $sanitizer,
        private readonly string $apiUrl,
        private readonly string $token,
        private readonly string $clientType,
    ) {
    }

    public function parseLivePageInput(mixed $input): string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return '';
        }

        if (preg_match('/^\d{1,32}$/', $input)) {
            return $input;
        }

        if (preg_match('#liveDetail/(\d{1,32})#i', $input, $m)) {
            return $m[1];
        }

        if (preg_match('#[?&]contId=(\d{1,32})#i', $input, $m)) {
            return $m[1];
        }

        return '';
    }

    public function liveDetailPageUrl(mixed $contId): string
    {
        $contId = $this->sanitizer->contId($contId);
        if ($contId === '') {
            return '';
        }
        return 'https://wap.cyol.com/liveDetail/' . $contId;
    }

    /**
     * @return array<string, mixed>|string
     */
    public function fetchCyolLiveDetail(string $contId): array|string
    {
        $contId = $this->sanitizer->contId($contId);
        if ($contId === '') {
            return '直播链接无效，请填写类似 https://wap.cyol.com/liveDetail/1464882 的地址。';
        }

        try {
            $payload = json_encode(['contId' => (int) $contId], JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '拉取直播信息失败：请求编码失败';
        }

        $raw = '';
        $httpCode = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($this->apiUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json',
                'cyol-client-type: ' . $this->clientType,
                'cyol-token: ' . $this->token,
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($raw === false || $raw === '') {
                return '拉取直播信息失败：' . ($curlErr !== '' ? $curlErr : '空响应');
            }
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nAccept: application/json\r\ncyol-client-type: {$this->clientType}\r\ncyol-token: {$this->token}\r\n",
                    'content' => $payload,
                    'timeout' => 12,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = file_get_contents($this->apiUrl, false, $ctx);
            if ($raw === false || $raw === '') {
                return '拉取直播信息失败：无法连接直播接口。';
            }
        }

        $json = json_decode($raw, true);
        if (!is_array($json) || !isset($json['code']) || (int) $json['code'] !== 200 || empty($json['data']) || !is_array($json['data'])) {
            $msg = is_array($json) && !empty($json['message']) ? (string) $json['message'] : '接口未返回有效直播数据';
            return '拉取直播信息失败：' . $msg . ($httpCode ? ' (HTTP ' . $httpCode . ')' : '');
        }

        $data = $json['data'];
        $liveInfo = isset($data['liveInfo']) && is_array($data['liveInfo']) ? $data['liveInfo'] : [];

        $streamUrl = '';
        if (!empty($liveInfo['liveM3u8Url'])) {
            $streamUrl = (string) $liveInfo['liveM3u8Url'];
        } elseif (!empty($liveInfo['liveUrl'])) {
            $streamUrl = (string) $liveInfo['liveUrl'];
        }

        $poster = '';
        if (!empty($liveInfo['livePreviewImgUrl'])) {
            $poster = (string) $liveInfo['livePreviewImgUrl'];
        } elseif (!empty($data['coverPic'])) {
            $poster = (string) $data['coverPic'];
        }

        $title = '';
        if (!empty($data['name'])) {
            $title = (string) $data['name'];
        } elseif (!empty($data['title'])) {
            $title = (string) $data['title'];
        }

        $liveType = isset($liveInfo['liveType']) ? (int) $liveInfo['liveType'] : 0;
        $isExpire = !empty($data['isExpire']);
        $isOnAir = ($streamUrl !== '' && ($liveType === 3 || $liveType === 6) && !$isExpire);

        if ($isOnAir) {
            $statusText = '直播中';
        } elseif ($isExpire) {
            $statusText = '已结束';
        } elseif ($streamUrl === '') {
            $statusText = '暂无流地址 / 未开播';
        } else {
            $statusText = '未开播（liveType=' . $liveType . '）';
        }

        return [
            'contId' => $contId,
            'forwardType' => '8',
            'streamUrl' => $this->sanitizer->url($streamUrl, 500),
            'title' => $this->sanitizer->string($title, 120),
            'poster' => $this->sanitizer->url($poster, 500),
            'statusText' => $statusText,
            'isOnAir' => $isOnAir,
            'pageUrl' => $this->liveDetailPageUrl($contId),
        ];
    }

    /**
     * @return array<string, mixed>|string
     */
    public function resolveFromPageInput(mixed $pageInput, mixed $titleOverride): array|string
    {
        $contId = $this->parseLivePageInput($pageInput);
        if ($contId === '') {
            return '请填写有效的直播链接，例如 https://wap.cyol.com/liveDetail/1464882';
        }

        $detail = $this->fetchCyolLiveDetail($contId);
        if (!is_array($detail)) {
            return $detail;
        }

        $override = $this->sanitizer->string($titleOverride ?? '', 120);
        if ($override !== '') {
            $detail['title'] = $override;
        }

        if ($detail['title'] === '') {
            $detail['title'] = '正在直播';
        }

        return $detail;
    }
}

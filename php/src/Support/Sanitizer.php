<?php

declare(strict_types=1);

namespace CalmDaily\Support;

final class Sanitizer
{
    public function string(mixed $value, int $maxLen): string
    {
        $value = trim((string) $value);
        if (strlen($value) > $maxLen) {
            $value = substr($value, 0, $maxLen);
        }
        return $value;
    }

    public function url(mixed $value, int $maxLen): string
    {
        $value = $this->string($value, $maxLen);
        if ($value === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $value)) {
            return '';
        }
        return $value;
    }

    public function forwardType(mixed $value): string
    {
        $value = $this->string($value, 8);
        if ($value === '' || !preg_match('/^\d+$/', $value)) {
            return '';
        }
        $allowed = $this->allowedForwardTypes();
        return isset($allowed[$value]) ? $value : '';
    }

    public function navForwardType(mixed $value): string
    {
        $value = $this->string($value, 8);
        if ($value === '' || !preg_match('/^\d+$/', $value)) {
            return '';
        }
        $allowed = $this->allowedNavForwardTypes();
        return isset($allowed[$value]) ? $value : '';
    }

    public function contId(mixed $value): string
    {
        $value = $this->string($value, 32);
        if ($value === '' || !preg_match('/^\d+$/', $value)) {
            return '';
        }
        return $value;
    }

    public function navImagePath(mixed $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        if (preg_match('#^assets/nav-uploads/[a-zA-Z0-9._-]+$#', $path)) {
            return $path;
        }

        if (preg_match('#^assets/[a-zA-Z0-9._-]+\.(png|jpe?g|gif|webp)$#i', $path)) {
            return $path;
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    public function allowedForwardTypes(): array
    {
        return [
            '4' => '稿件',
            '5' => '视频',
            '6' => '外链',
            '8' => '直播',
            '9' => '专题',
            '36' => '小程序',
            '54' => '社群',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function allowedNavForwardTypes(): array
    {
        return [
            '54' => '社群',
            '9' => '专题',
            '6' => '外链',
        ];
    }

    public function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function clientIp(): string
    {
        return !empty($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
}

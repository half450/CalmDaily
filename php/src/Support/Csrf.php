<?php

declare(strict_types=1);

namespace CalmDaily\Support;

final class Csrf
{
    public function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function verify(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $known = $_SESSION['csrf_token'] ?? null;
        if (!is_string($known) || $token === null || $token === '') {
            return false;
        }
        return hash_equals($known, $token);
    }
}

#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

$password = $argv[1] ?? '';
if ($password === '') {
    fwrite(STDERR, "用法: php bin/hash_password.php 你的密码\n");
    exit(1);
}

$phpRoot = dirname(__DIR__);
require $phpRoot . '/vendor/autoload.php';

try {
    echo (new CalmDaily\Service\PasswordHasher())->hash($password) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

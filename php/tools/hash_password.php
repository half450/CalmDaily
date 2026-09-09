#!/usr/bin/env php
<?php
if (php_sapi_name() !== 'cli') {
    exit("CLI only\n");
}

$password = isset($argv[1]) ? $argv[1] : '';
if ($password === '') {
    fwrite(STDERR, "用法: php hash_password.php 你的密码\n");
    exit(1);
}

require_once dirname(dirname(__FILE__)) . '/lib/security.php';

try {
    echo hash_password($password) . "\n";
} catch (Exception $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

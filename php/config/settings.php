<?php

declare(strict_types=1);

$phpRoot = dirname(__DIR__);
$repoRoot = dirname($phpRoot);

return [
    'app' => [
        'env' => $_ENV['APP_ENV'] ?? 'local',
        'base_path' => rtrim((string) ($_ENV['APP_BASE_PATH'] ?? ''), '/'),
        'timezone' => 'Asia/Shanghai',
        'php_root' => $phpRoot,
        'repo_root' => $repoRoot,
        'upload_dir' => $repoRoot . '/html/assets/nav-uploads',
        'templates_dir' => $phpRoot . '/templates',
        'weixin_db_file' => $phpRoot . '/../../weixin/db.php',
    ],
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
        'name' => $_ENV['DB_NAME'] ?? 'ai_daily',
        'user' => $_ENV['DB_USER'] ?? 'root',
        'pass' => $_ENV['DB_PASS'] ?? '',
        'time_zone' => $_ENV['DB_TIME_ZONE'] ?? '+08:00',
    ],
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'calmdaily_admin',
        'login_max_attempts' => (int) ($_ENV['LOGIN_MAX_ATTEMPTS'] ?? 5),
        'login_lockout_seconds' => (int) ($_ENV['LOGIN_LOCKOUT_SECONDS'] ?? 900),
    ],
    'cyol' => [
        'api_url' => $_ENV['CYOL_API_URL'] ?? 'https://api.cyol.com/app/liveNews/liveNewsDetails',
        'token' => $_ENV['CYOL_TOKEN'] ?? '',
        'client_type' => $_ENV['CYOL_CLIENT_TYPE'] ?? '02',
    ],
];

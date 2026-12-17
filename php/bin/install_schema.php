#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Create calmdaily_* tables and seed data in ai_daily.
 *
 * Usage:
 *   cd /path/to/CalmDaily/php && php bin/install_schema.php
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

$phpRoot = dirname(__DIR__);
require $phpRoot . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable($phpRoot);
$dotenv->safeLoad();

$settings = require $phpRoot . '/config/settings.php';
$sqlDir = $settings['app']['repo_root'] . '/sql';

$files = [
    $sqlDir . '/create_tables.sql',
    $sqlDir . '/insert_users.sql',
];

foreach ($files as $sqlFile) {
    if (!is_file($sqlFile)) {
        fwrite(STDERR, 'SQL file not found: ' . basename($sqlFile) . "\n");
        exit(1);
    }
}

/**
 * @return list<string>
 */
function load_sql_statements(string $sqlFile): array
{
    $raw = file_get_contents($sqlFile);
    if ($raw === false) {
        throw new RuntimeException('Cannot read ' . $sqlFile);
    }

    $statements = [];
    $buf = [];
    foreach (preg_split('/\r\n|\n|\r/', $raw) as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--')) {
            continue;
        }
        $buf[] = $line;
        if (str_ends_with($trim, ';')) {
            $statements[] = implode("\n", $buf);
            $buf = [];
        }
    }
    return $statements;
}

try {
    $mysqli = CalmDaily\Database\ConnectionFactory::create($settings);
    $db = new CalmDaily\Database\Db($mysqli, (string) $settings['db']['time_zone']);

    foreach ($files as $sqlFile) {
        echo 'Running ' . basename($sqlFile) . "...\n";
        foreach (load_sql_statements($sqlFile) as $sql) {
            $sql = trim($sql);
            if ($sql === '') {
                continue;
            }
            $db->exec($sql);
        }
    }

    $rows = $db->query("SHOW TABLES LIKE 'calmdaily_%'")->fetchAll();
    echo "CalmDaily tables in ai_daily:\n";
    foreach ($rows as $row) {
        $name = (string) array_values($row)[0];
        if (!preg_match('/^calmdaily_[a-z0-9_]+$/', $name)) {
            continue;
        }
        $countRow = $db->query('SELECT COUNT(*) AS c FROM `' . $name . '`')->fetch();
        echo '  ' . $name . ': ' . ($countRow['c'] ?? '?') . " rows\n";
    }
    echo "Done.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}

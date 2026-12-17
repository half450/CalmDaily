<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use mysqli;
use RuntimeException;

final class ConnectionFactory
{
    /**
     * @param array<string, mixed> $settings
     */
    public static function create(array $settings): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $weixinDbFile = (string) ($settings['app']['weixin_db_file'] ?? '');
        if ($weixinDbFile !== '' && is_file($weixinDbFile)) {
            require $weixinDbFile;
            if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
                throw new RuntimeException('weixin/db.php did not create a mysqli instance');
            }
            if ($mysqli->connect_errno) {
                throw new RuntimeException('db connect failed: ' . $mysqli->connect_error);
            }
            $mysqli->set_charset('utf8mb4');
            return $mysqli;
        }

        $db = $settings['db'] ?? [];
        $mysqli = new mysqli(
            (string) ($db['host'] ?? '127.0.0.1'),
            (string) ($db['user'] ?? 'root'),
            (string) ($db['pass'] ?? ''),
            (string) ($db['name'] ?? 'ai_daily'),
            (int) ($db['port'] ?? 3306),
        );
        $mysqli->set_charset('utf8mb4');

        return $mysqli;
    }
}

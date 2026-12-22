<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use mysqli;
use RuntimeException;

/**
 * 与 AITop10 一致：连接由运维维护的 db.php 提供全局 $mysqli，本项目不保存数据库账号。
 *   生产：CalmDaily/../../weixin/db.php（与 AITop10 的 api/../../weixin/db.php 是同一份）
 *   测试机 / 本地：php/db.php
 */
final class ConnectionFactory
{
    /**
     * @param array<string, mixed> $settings
     */
    public static function create(array $settings): mysqli
    {
        if (!extension_loaded('mysqli')) {
            throw new RuntimeException('mysqli extension not loaded; install php8.4-mysqli (or php-mysqli)');
        }

        $candidates = [
            (string) ($settings['app']['prod_db_file'] ?? ''),
            (string) ($settings['app']['local_db_file'] ?? ''),
        ];
        $dbFile = null;
        foreach ($candidates as $file) {
            if ($file !== '' && file_exists($file)) {
                $dbFile = $file;
                break;
            }
        }
        if ($dbFile === null) {
            throw new RuntimeException('db bootstrap file missing');
        }
        require_once $dbFile;

        // require 在方法内时 db.php 里的 $mysqli 是局部变量；已被别处 require_once 过时则只在全局里
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
            $mysqli = $GLOBALS['mysqli'] ?? null;
        }
        if (!($mysqli instanceof mysqli)) {
            throw new RuntimeException('global $mysqli not set; check weixin/db.php or php/db.php');
        }
        $GLOBALS['mysqli'] = $mysqli;

        if ($mysqli->connect_errno) {
            throw new RuntimeException('db connect failed: ' . $mysqli->connect_error);
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $mysqli->set_charset('utf8mb4');

        return $mysqli;
    }
}

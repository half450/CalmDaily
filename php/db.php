<?php

declare(strict_types=1);

/**
 * 本地/测试机数据库连接（与 AITop10 共用 ai_daily 库，部署到 CalmDaily/php/db.php）。
 * 生产环境使用独立 weixin/db.php，由 ConnectionFactory 按路径优先加载，勿与本文件混用。
 * 需要 PHP 8.4 + ext-mysqli。
 */
$mysqli = new mysqli();
$mysqli->connect('127.0.0.1', 'root', '1234567', 'ai_daily', 3306);
$mysqli->set_charset('utf8mb4');

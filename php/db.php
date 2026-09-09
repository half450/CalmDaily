<?php
/**
 * 202.99.27.92 测试机数据库连接（与 AITop10 共用 ai_daily 库）。
 * 部署到服务器 circle/php/db.php；生产环境使用 weixin/db.php。
 */
$mysqli = new mysqli();
$mysqli->connect('127.0.0.1', 'root', '1234567', 'ai_daily', 3306);
$mysqli->set_charset('utf8mb4');

#!/usr/bin/env php
<?php
/**
 * 在 ai_daily 库中创建 calmdaily_* 表并写入初始数据。
 * 用法（在 202 服务器上）：
 *   cd /path/to/circle && php php/tools/install_schema.php
 *
 * 依次执行：
 *   sql/create_tables.sql
 *   sql/insert_users.sql
 */
if (php_sapi_name() !== 'cli') {
    exit("CLI only\n");
}

$root = dirname(dirname(__FILE__));
require_once $root . '/lib/bootstrap.php';

$sqlDir = dirname(dirname(dirname(__FILE__))) . '/sql';
if (!is_dir($sqlDir)) {
    $sqlDir = dirname(dirname(dirname(__FILE__))) . '/../sql';
}

$files = array(
    $sqlDir . '/create_tables.sql',
    $sqlDir . '/insert_users.sql',
);

foreach ($files as $sqlFile) {
    if (!is_file($sqlFile)) {
        fwrite(STDERR, "SQL file not found: " . basename($sqlFile) . "\n");
        exit(1);
    }
}

function load_sql_statements($sqlFile)
{
    $raw = file_get_contents($sqlFile);
    $statements = array();
    $buf = array();
    foreach (preg_split('/\r\n|\n|\r/', $raw) as $line) {
        $trim = trim($line);
        if ($trim === '' || strpos($trim, '--') === 0) {
            continue;
        }
        $buf[] = $line;
        if (substr($trim, -1) === ';') {
            $statements[] = implode("\n", $buf);
            $buf = array();
        }
    }
    return $statements;
}

try {
    $db = Db::get(app_config());
    foreach ($files as $sqlFile) {
        echo "Running " . basename($sqlFile) . "...\n";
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
        $name = array_values($row);
        $name = $name[0];
        if (!preg_match('/^calmdaily_[a-z0-9_]+$/', $name)) {
            continue;
        }
        $countRow = $db->query('SELECT COUNT(*) AS c FROM `' . $name . '`')->fetch();
        echo '  ' . $name . ': ' . $countRow['c'] . " rows\n";
    }
    echo "Done.\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}

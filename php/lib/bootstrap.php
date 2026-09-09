<?php

date_default_timezone_set('Asia/Shanghai');

define('PHP_ROOT', dirname(dirname(__FILE__)));
define('UPLOAD_DIR', PHP_ROOT . '/../html/assets/nav-uploads');

require_once dirname(__FILE__) . '/security.php';
require_once dirname(__FILE__) . '/Db.php';
require_once dirname(__FILE__) . '/config_store.php';
require_once dirname(__FILE__) . '/live_api.php';
require_once dirname(__FILE__) . '/auth.php';

function app_config()
{
    static $cfg = null;
    if ($cfg === null) {
        $defaults = array(
            'timezone' => 'Asia/Shanghai',
            'db_time_zone' => '+08:00',
            'session_name' => 'calmdaily_admin',
            'login_max_attempts' => 5,
            'login_lockout_seconds' => 900,
        );
        $local = PHP_ROOT . '/config.local.php';
        $sample = PHP_ROOT . '/config.sample.php';
        if (is_file($local)) {
            $fileCfg = require $local;
            if (is_array($fileCfg)) {
                $defaults = array_merge($defaults, $fileCfg);
            }
        } elseif (is_file($sample)) {
            $fileCfg = require $sample;
            if (is_array($fileCfg)) {
                $defaults = array_merge($defaults, $fileCfg);
            }
        }
        $cfg = $defaults;
    }
    return $cfg;
}

function bootstrap_database()
{
    static $loaded = false;
    if ($loaded) {
        return;
    }

    // require 在函数内时，被引入文件里的 $mysqli 默认是局部变量，必须提升到 $GLOBALS
    // （与 AITop10 在入口顶层 require db.php 不同）
    $prodDbFile = PHP_ROOT . '/../../weixin/db.php';
    $localDbFile = PHP_ROOT . '/db.php';
    if (file_exists($prodDbFile)) {
        require_once $prodDbFile;
    } elseif (file_exists($localDbFile)) {
        require_once $localDbFile;
    } else {
        throw new Exception('db bootstrap file missing');
    }

    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $GLOBALS['mysqli'] = $mysqli;
    } elseif (!isset($GLOBALS['mysqli']) || !($GLOBALS['mysqli'] instanceof mysqli)) {
        throw new Exception('db bootstrap did not create global $mysqli');
    }

    $loaded = true;
}

function ensure_runtime_dirs()
{
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0750, true);
    }
}

bootstrap_database();
ensure_runtime_dirs();

$appCfg = app_config();
if (!empty($appCfg['timezone'])) {
    date_default_timezone_set($appCfg['timezone']);
}

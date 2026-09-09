<?php
require_once dirname(__FILE__) . '/../lib/bootstrap.php';

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(array('error' => 'Method not allowed'), 405);
}

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

$config = public_site_config();
json_response($config, 200);

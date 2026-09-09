<?php
require_once dirname(__FILE__) . '/../lib/bootstrap.php';

start_admin_session();
if (empty($_SESSION['admin_logged_in'])) {
    json_response(array('ok' => false, 'message' => '未登录'), 401);
}

if (!is_post()) {
    json_response(array('ok' => false, 'message' => 'Method not allowed'), 405);
}

if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    json_response(array('ok' => false, 'message' => '请求无效，请刷新页面后重试。'), 403);
}

$pageInput = isset($_POST['live_page_url']) ? $_POST['live_page_url'] : '';
$detail = resolve_live_from_page_input($pageInput, '');

if (!is_array($detail)) {
    json_response(array(
        'ok' => false,
        'message' => is_string($detail) ? $detail : '解析失败',
    ), 200);
}

json_response(array(
    'ok' => true,
    'message' => 'ok',
    'data' => array(
        'pageUrl' => $detail['pageUrl'],
        'contId' => $detail['contId'],
        'title' => $detail['title'],
        'statusText' => $detail['statusText'],
        'isOnAir' => !empty($detail['isOnAir']),
    ),
), 200);

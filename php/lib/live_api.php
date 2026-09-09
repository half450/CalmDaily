<?php

/**
 * 从直播详情页链接或纯数字 ID 解析 contId。
 * 例：https://wap.cyol.com/liveDetail/1464882
 */
function parse_live_page_input($input)
{
    $input = trim((string) $input);
    if ($input === '') {
        return '';
    }

    if (preg_match('/^\d{1,32}$/', $input)) {
        return $input;
    }

    if (preg_match('#liveDetail/(\d{1,32})#i', $input, $m)) {
        return $m[1];
    }

    if (preg_match('#[?&]contId=(\d{1,32})#i', $input, $m)) {
        return $m[1];
    }

    return '';
}

function live_detail_page_url($contId)
{
    $contId = sanitize_cont_id($contId);
    if ($contId === '') {
        return '';
    }
    return 'https://wap.cyol.com/liveDetail/' . $contId;
}

/**
 * 请求中青直播详情接口，返回规范化信息。
 * @return array|string 成功返回 array，失败返回错误文案
 */
function fetch_cyol_live_detail($contId)
{
    $contId = sanitize_cont_id($contId);
    if ($contId === '') {
        return '直播链接无效，请填写类似 https://wap.cyol.com/liveDetail/1464882 的地址。';
    }

    $url = 'https://api.cyol.com/app/liveNews/liveNewsDetails';
    $payload = json_encode(array('contId' => (int) $contId));

    $raw = '';
    $httpCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Accept: application/json',
            'cyol-client-type: 02',
            'cyol-token: Ecmmu18epJdP89fIlvX',
        ));
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $raw === '') {
            return '拉取直播信息失败：' . ($curlErr !== '' ? $curlErr : '空响应');
        }
    } else {
        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\ncyol-client-type: 02\r\ncyol-token: Ecmmu18epJdP89fIlvX\r\n",
                'content' => $payload,
                'timeout' => 12,
                'ignore_errors' => true,
            ),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false || $raw === '') {
            return '拉取直播信息失败：无法连接直播接口。';
        }
    }

    $json = json_decode($raw, true);
    if (!is_array($json) || !isset($json['code']) || (int) $json['code'] !== 200 || empty($json['data']) || !is_array($json['data'])) {
        $msg = is_array($json) && !empty($json['message']) ? $json['message'] : '接口未返回有效直播数据';
        return '拉取直播信息失败：' . $msg . ($httpCode ? ' (HTTP ' . $httpCode . ')' : '');
    }

    $data = $json['data'];
    $liveInfo = isset($data['liveInfo']) && is_array($data['liveInfo']) ? $data['liveInfo'] : array();

    $streamUrl = '';
    if (!empty($liveInfo['liveM3u8Url'])) {
        $streamUrl = (string) $liveInfo['liveM3u8Url'];
    } elseif (!empty($liveInfo['liveUrl'])) {
        $streamUrl = (string) $liveInfo['liveUrl'];
    }

    $poster = '';
    if (!empty($liveInfo['livePreviewImgUrl'])) {
        $poster = (string) $liveInfo['livePreviewImgUrl'];
    } elseif (!empty($data['coverPic'])) {
        $poster = (string) $data['coverPic'];
    }

    $title = '';
    if (!empty($data['name'])) {
        $title = (string) $data['name'];
    } elseif (!empty($data['title'])) {
        $title = (string) $data['title'];
    }

    $liveType = isset($liveInfo['liveType']) ? (int) $liveInfo['liveType'] : 0;
    $isExpire = !empty($data['isExpire']);
    $isOnAir = ($streamUrl !== '' && ($liveType === 3 || $liveType === 6) && !$isExpire);

    if ($isOnAir) {
        $statusText = '直播中';
    } elseif ($isExpire) {
        $statusText = '已结束';
    } elseif ($streamUrl === '') {
        $statusText = '暂无流地址 / 未开播';
    } else {
        $statusText = '未开播（liveType=' . $liveType . '）';
    }

    return array(
        'contId' => $contId,
        'forwardType' => '8',
        'streamUrl' => sanitize_url($streamUrl, 500),
        'title' => sanitize_string($title, 120),
        'poster' => sanitize_url($poster, 500),
        'statusText' => $statusText,
        'isOnAir' => $isOnAir,
        'pageUrl' => live_detail_page_url($contId),
    );
}

/**
 * 根据表单中的直播链接解析并拉取详情，供预览或保存使用。
 * @return array|string
 */
function resolve_live_from_page_input($pageInput, $titleOverride)
{
    $contId = parse_live_page_input($pageInput);
    if ($contId === '') {
        return '请填写有效的直播链接，例如 https://wap.cyol.com/liveDetail/1464882';
    }

    $detail = fetch_cyol_live_detail($contId);
    if (!is_array($detail)) {
        return $detail;
    }

    $override = sanitize_string(isset($titleOverride) ? $titleOverride : '', 120);
    if ($override !== '') {
        $detail['title'] = $override;
    }

    if ($detail['title'] === '') {
        $detail['title'] = '正在直播';
    }

    return $detail;
}

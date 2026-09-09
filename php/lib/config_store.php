<?php

function db_conn()
{
    return Db::get(app_config());
}

function default_site_config()
{
    return array(
        'live' => array(
            'enabled' => true,
            'contId' => '1458876',
            'forwardType' => '8',
            'streamUrl' => 'https://css.cyol.com/zqh/1458876.m3u8',
            'title' => '“青年舒压艺术空间”慢直播',
            'poster' => 'https://prod-cyolcos-1409912444.cos.ap-beijing.myqcloud.com/image/20260902/1788311233408.JPEG?imageMogr2/thumbnail/1000x/ignore-error/1',
        ),
        'navButtons' => array(
            array('img' => 'assets/gaishanshimian.png', 'alt' => '改善睡眠', 'visible' => true, 'jump' => array('forwardType' => '54', 'contId' => '5')),
            array('img' => 'assets/yundongjianshen.png', 'alt' => '运动健身', 'visible' => true, 'jump' => array('forwardType' => '9', 'contId' => '168540')),
            array('img' => 'assets/zhuanjiakecheng.png', 'alt' => '专家课程', 'visible' => true, 'jump' => array('forwardType' => '6', 'link' => 'https://news.youth.cn/zt/wrxlzzcz/')),
            array('img' => 'assets/shuyazixun.png', 'alt' => '舒压咨询', 'visible' => true, 'jump' => null),
            array('img' => 'assets/yishengkepu.png', 'alt' => '医生科普', 'visible' => true, 'jump' => null),
            array('img' => 'assets/xueyezhichang.png', 'alt' => '学业职场', 'visible' => true, 'jump' => null),
            array('img' => 'assets/jiatingshejiao.png', 'alt' => '家庭社交', 'visible' => true, 'jump' => null),
            array('img' => 'assets/xinlijiankang.png', 'alt' => '心理健康', 'visible' => true, 'jump' => null),
            array('img' => 'assets/kexuejianzhong.png', 'alt' => '科学减重', 'visible' => true, 'jump' => null),
        ),
        'waterfall' => array(
            'showTime' => false,
            'contIds' => array('168540', '265762', '265746'),
        ),
    );
}

function read_site_config()
{
    try {
        $db = db_conn();
        $liveRow = $db->prepare('SELECT enabled, cont_id, forward_type, stream_url, title, poster FROM calmdaily_live WHERE id = 1 LIMIT 1');
        $liveRow->execute(array());
        $live = $liveRow->fetch();

        $navStmt = $db->prepare('SELECT img, alt, jump_enabled, forward_type, cont_id, link_url FROM calmdaily_nav_button ORDER BY sort_order ASC, id ASC');
        $navStmt->execute(array());
        $navRows = $navStmt->fetchAll();

        $wfRow = $db->prepare('SELECT show_time, cont_ids FROM calmdaily_waterfall WHERE id = 1 LIMIT 1');
        $wfRow->execute(array());
        $wf = $wfRow->fetch();

        if (!$live || empty($navRows) || !$wf) {
            return default_site_config();
        }

        return normalize_site_config(array(
            'live' => array(
                'enabled' => (int) $live['enabled'] === 1,
                'contId' => $live['cont_id'],
                'forwardType' => $live['forward_type'],
                'streamUrl' => $live['stream_url'],
                'title' => $live['title'],
                'poster' => $live['poster'],
            ),
            'navButtons' => rows_to_nav_buttons($navRows),
            'waterfall' => array(
                'showTime' => (int) $wf['show_time'] === 1,
                'contIds' => parse_cont_ids($wf['cont_ids']),
            ),
        ));
    } catch (Exception $e) {
        return default_site_config();
    }
}

function set_db_last_error($message)
{
    $GLOBALS['calmdaily_db_error'] = $message;
}

function get_db_last_error()
{
    return isset($GLOBALS['calmdaily_db_error']) ? $GLOBALS['calmdaily_db_error'] : '';
}

function rows_to_nav_buttons($rows)
{
    $buttons = array();
    foreach ($rows as $row) {
        $forwardType = isset($row['forward_type']) ? (string) $row['forward_type'] : '';
        $contId = isset($row['cont_id']) ? (string) $row['cont_id'] : '';
        $link = isset($row['link_url']) ? (string) $row['link_url'] : '';

        $jump = null;
        if ($forwardType === '6' && $link !== '') {
            $jump = array('forwardType' => '6', 'link' => $link);
        } elseif ($forwardType !== '' && $contId !== '') {
            $jump = array('forwardType' => $forwardType, 'contId' => $contId);
        }

        // jump_enabled 字段复用为「是否显示」
        $buttons[] = array(
            'img' => $row['img'],
            'alt' => $row['alt'],
            'visible' => (int) $row['jump_enabled'] === 1,
            'forwardType' => $forwardType,
            'contId' => $contId,
            'link' => $link,
            'jump' => $jump,
        );
    }

    return $buttons;
}

function parse_cont_ids($raw)
{
    $ids = array();
    foreach (preg_split('/[\s,，]+/', trim((string) $raw)) as $id) {
        $clean = sanitize_cont_id($id);
        if ($clean !== '') {
            $ids[] = $clean;
        }
    }
    return $ids;
}

function normalize_site_config($config)
{
    $defaults = default_site_config();
    $out = $defaults;

    if (isset($config['live']) && is_array($config['live'])) {
        $live = $config['live'];
        $out['live']['enabled'] = !empty($live['enabled']);
        $out['live']['contId'] = sanitize_cont_id(isset($live['contId']) ? $live['contId'] : $defaults['live']['contId']);
        $out['live']['forwardType'] = sanitize_forward_type(isset($live['forwardType']) ? $live['forwardType'] : $defaults['live']['forwardType']);
        $out['live']['streamUrl'] = sanitize_url(isset($live['streamUrl']) ? $live['streamUrl'] : $defaults['live']['streamUrl'], 500);
        $out['live']['title'] = sanitize_string(isset($live['title']) ? $live['title'] : $defaults['live']['title'], 120);
        $out['live']['poster'] = sanitize_url(isset($live['poster']) ? $live['poster'] : $defaults['live']['poster'], 500);
    }

    if (isset($config['navButtons']) && is_array($config['navButtons'])) {
        $buttons = array();
        foreach ($config['navButtons'] as $btn) {
            if (!is_array($btn)) {
                continue;
            }
            $normalizedBtn = normalize_nav_button($btn);
            if ($normalizedBtn !== null) {
                $buttons[] = $normalizedBtn;
            }
        }
        if (!empty($buttons)) {
            $out['navButtons'] = $buttons;
        }
    }

    if (isset($config['waterfall']) && is_array($config['waterfall'])) {
        $wf = $config['waterfall'];
        $out['waterfall']['showTime'] = !empty($wf['showTime']);
        if (isset($wf['contIds']) && is_array($wf['contIds'])) {
            $ids = array();
            foreach ($wf['contIds'] as $id) {
                $clean = sanitize_cont_id($id);
                if ($clean !== '') {
                    $ids[] = $clean;
                }
            }
            if (!empty($ids)) {
                $out['waterfall']['contIds'] = $ids;
            }
        }
    }

    return $out;
}

function normalize_nav_button($btn)
{
    $img = sanitize_nav_image_path(isset($btn['img']) ? $btn['img'] : '');
    $alt = sanitize_string(isset($btn['alt']) ? $btn['alt'] : '', 40);
    if ($img === '' || $alt === '') {
        return null;
    }

    $forwardType = sanitize_nav_forward_type(isset($btn['forwardType']) ? $btn['forwardType'] : '');
    $contId = sanitize_cont_id(isset($btn['contId']) ? $btn['contId'] : '');
    $link = sanitize_url(isset($btn['link']) ? $btn['link'] : '', 500);

    $jump = null;
    if (isset($btn['jump']) && is_array($btn['jump'])) {
        $jump = normalize_jump($btn['jump']);
    }
    if ($jump === null) {
        $draft = array('forwardType' => $forwardType);
        if ($forwardType === '6') {
            $draft['link'] = $link;
        } else {
            $draft['contId'] = $contId;
        }
        $jump = normalize_jump($draft);
    }
    if ($jump) {
        $forwardType = $jump['forwardType'];
        $contId = isset($jump['contId']) ? $jump['contId'] : '';
        $link = isset($jump['link']) ? $jump['link'] : '';
    }

    return array(
        'img' => $img,
        'alt' => $alt,
        'visible' => !isset($btn['visible']) || !empty($btn['visible']),
        'forwardType' => $forwardType,
        'contId' => $contId,
        'link' => $link,
        'jump' => $jump,
    );
}

function normalize_jump($jump)
{
    $forwardType = sanitize_nav_forward_type(isset($jump['forwardType']) ? $jump['forwardType'] : '');
    if ($forwardType === '') {
        return null;
    }

    if ($forwardType === '6') {
        $link = sanitize_url(isset($jump['link']) ? $jump['link'] : '', 500);
        if ($link === '') {
            return null;
        }
        return array('forwardType' => '6', 'link' => $link);
    }

    $contId = sanitize_cont_id(isset($jump['contId']) ? $jump['contId'] : '');
    if ($contId === '') {
        return null;
    }

    return array('forwardType' => $forwardType, 'contId' => $contId);
}

function sanitize_nav_image_path($path)
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }

    if (preg_match('#^assets/nav-uploads/[a-zA-Z0-9._-]+$#', $path)) {
        return $path;
    }

    if (preg_match('#^assets/[a-zA-Z0-9._-]+\.(png|jpe?g|gif|webp)$#i', $path)) {
        return $path;
    }

    return '';
}

function public_site_config()
{
    $config = read_site_config();
    $visibleButtons = array();
    foreach ($config['navButtons'] as $btn) {
        if (empty($btn['visible'])) {
            continue;
        }
        $visibleButtons[] = array(
            'img' => $btn['img'],
            'alt' => $btn['alt'],
            'jump' => isset($btn['jump']) ? $btn['jump'] : null,
        );
    }
    $config['navButtons'] = $visibleButtons;
    return $config;
}

function save_live_from_post($post)
{
    try {
        $pageInput = isset($post['live_page_url']) ? $post['live_page_url'] : '';
        $titleOverride = isset($post['live_title']) ? $post['live_title'] : '';
        $detail = resolve_live_from_page_input($pageInput, $titleOverride);

        if (!is_array($detail)) {
            set_db_last_error(is_string($detail) ? $detail : '直播信息解析失败');
            return false;
        }

        // 流地址可能暂时为空（未开播）；前端会按 contId 再拉一次。
        // 若接口也没有流，保留库里旧流作为兜底。
        $existing = read_site_config();
        $streamUrl = $detail['streamUrl'];
        if ($streamUrl === '' && !empty($existing['live']['streamUrl'])) {
            $streamUrl = $existing['live']['streamUrl'];
        }

        $poster = $detail['poster'];
        if ($poster === '' && !empty($existing['live']['poster'])) {
            $poster = $existing['live']['poster'];
        }

        $enabled = !empty($post['live_enabled']);

        $db = db_conn();
        $stmt = $db->prepare(
            'UPDATE calmdaily_live SET enabled = ?, cont_id = ?, forward_type = ?, stream_url = ?, title = ?, poster = ? WHERE id = 1'
        );
        $stmt->execute(array(
            $enabled ? 1 : 0,
            $detail['contId'],
            '8',
            $streamUrl,
            $detail['title'],
            $poster,
        ));

        set_db_last_error('');
        $GLOBALS['calmdaily_live_save_meta'] = array(
            'statusText' => $detail['statusText'],
            'contId' => $detail['contId'],
            'isOnAir' => !empty($detail['isOnAir']),
        );
        return true;
    } catch (Exception $e) {
        set_db_last_error($e->getMessage());
        return false;
    }
}

function get_live_save_meta()
{
    return isset($GLOBALS['calmdaily_live_save_meta']) ? $GLOBALS['calmdaily_live_save_meta'] : null;
}

function save_waterfall_from_post($post)
{
    try {
        $rawIds = isset($post['waterfall_cont_ids']) ? $post['waterfall_cont_ids'] : '';
        // 表单约定空格/换行分隔；顺带把残留逗号当空白，避免中英文逗号混用
        $rawIds = preg_replace('/[,，]+/u', ' ', (string) $rawIds);
        $ids = array();
        foreach (preg_split('/\s+/', trim($rawIds)) as $id) {
            $clean = sanitize_cont_id($id);
            if ($clean !== '') {
                $ids[] = $clean;
            }
        }

        if (empty($ids)) {
            return false;
        }

        $db = db_conn();
        $stmt = $db->prepare('UPDATE calmdaily_waterfall SET show_time = ?, cont_ids = ? WHERE id = 1');
        $stmt->execute(array(
            !empty($post['waterfall_show_time']) ? 1 : 0,
            implode(',', $ids),
        ));

        set_db_last_error('');
        return true;
    } catch (Exception $e) {
        set_db_last_error($e->getMessage());
        return false;
    }
}

function save_nav_from_post($post, $files)
{
    try {
        $buttons = array();
        $rows = isset($post['nav_alt']) && is_array($post['nav_alt']) ? $post['nav_alt'] : array();

        foreach ($rows as $index => $alt) {
            $alt = sanitize_string($alt, 40);
            if ($alt === '') {
                continue;
            }

            $existingImg = sanitize_nav_image_path(isset($post['nav_img_existing'][$index]) ? $post['nav_img_existing'][$index] : '');
            $img = $existingImg;

            if (isset($files['nav_img']['name'][$index]) && $files['nav_img']['error'][$index] === UPLOAD_ERR_OK) {
                $uploaded = save_nav_upload(
                    $files['nav_img']['tmp_name'][$index],
                    $files['nav_img']['name'][$index],
                    $files['nav_img']['size'][$index]
                );
                if ($uploaded !== '') {
                    $img = $uploaded;
                }
            }

            if ($img === '') {
                continue;
            }

            $visible = !empty($post['nav_visible'][$index]);
            $forwardType = sanitize_nav_forward_type(isset($post['nav_forward_type'][$index]) ? $post['nav_forward_type'][$index] : '');
            $contId = sanitize_cont_id(isset($post['nav_cont_id'][$index]) ? $post['nav_cont_id'][$index] : '');
            $link = sanitize_url(isset($post['nav_link'][$index]) ? $post['nav_link'][$index] : '', 500);
            if ($forwardType === '6') {
                $contId = '';
            } else {
                $link = '';
            }

            $buttons[] = array(
                'img' => $img,
                'alt' => $alt,
                'visible' => $visible,
                'forwardType' => $forwardType,
                'contId' => $contId,
                'link' => $link,
            );
        }

        if (empty($buttons)) {
            return false;
        }

        $buttons = normalize_site_config(array('navButtons' => $buttons));
        $buttons = $buttons['navButtons'];

        $db = db_conn();
        $db->beginTransaction();
        $db->exec('DELETE FROM calmdaily_nav_button');

        $insert = $db->prepare(
            'INSERT INTO calmdaily_nav_button (sort_order, img, alt, jump_enabled, forward_type, cont_id, link_url) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($buttons as $sort => $btn) {
            $forwardType = !empty($btn['forwardType']) ? $btn['forwardType'] : null;
            $contId = !empty($btn['contId']) ? $btn['contId'] : null;
            $link = !empty($btn['link']) ? $btn['link'] : null;

            $insert->execute(array(
                $sort + 1,
                $btn['img'],
                $btn['alt'],
                !empty($btn['visible']) ? 1 : 0,
                $forwardType,
                $contId,
                $link,
            ));
        }

        $db->commit();
        set_db_last_error('');
        return true;
    } catch (Exception $e) {
        try {
            $db = db_conn();
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        } catch (Exception $ignored) {
        }
        set_db_last_error($e->getMessage());
        return false;
    }
}

function save_nav_upload($tmpPath, $originalName, $size)
{
    if ($size <= 0 || $size > 512000) {
        return '';
    }

    $info = @getimagesize($tmpPath);
    if ($info === false) {
        return '';
    }

    $allowed = array(
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_GIF => 'gif',
    );

    if (!isset($allowed[$info[2]])) {
        return '';
    }

    $ext = $allowed[$info[2]];
    $name = 'nav_' . date('YmdHis') . '_' . bin2hex(openssl_random_pseudo_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0750, true);
    }

    if (!move_uploaded_file($tmpPath, $dest)) {
        return '';
    }

    @chmod($dest, 0644);
    return 'assets/nav-uploads/' . $name;
}

function find_admin_user($username)
{
    $db = db_conn();
    $stmt = $db->prepare('SELECT id, username, password_hash, status FROM calmdaily_admin_user WHERE username = ? LIMIT 1');
    $stmt->execute(array($username));
    return $stmt->fetch();
}

function change_admin_password($userId, $currentPassword, $newPassword)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return '账号无效。';
    }

    $newPassword = (string) $newPassword;
    if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
        return '新密码长度须为 8～72 位。';
    }

    try {
        $db = db_conn();
        $stmt = $db->prepare('SELECT id, password_hash, status FROM calmdaily_admin_user WHERE id = ? LIMIT 1');
        $stmt->execute(array($userId));
        $user = $stmt->fetch();

        if (!$user || (int) $user['status'] !== 1) {
            return '账号不可用。';
        }

        if (!verify_password_hash($currentPassword, $user['password_hash'])) {
            return '当前密码不正确。';
        }

        $hash = hash_password($newPassword);
        $upd = $db->prepare('UPDATE calmdaily_admin_user SET password_hash = ? WHERE id = ?');
        $upd->execute(array($hash, $userId));

        set_db_last_error('');
        return true;
    } catch (Exception $e) {
        set_db_last_error($e->getMessage());
        return '修改密码失败。';
    }
}

<?php
require_once dirname(__FILE__) . '/../lib/bootstrap.php';

require_admin();

$message = '';
$error = '';
$dbError = get_db_last_error();
$config = read_site_config();
$forwardTypes = allowed_forward_types();
$activePanel = 'live';
$username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'admin';

$liveForm = array(
    'pageUrl' => live_detail_page_url($config['live']['contId']),
    'title' => $config['live']['title'],
    'enabled' => !empty($config['live']['enabled']),
    'contId' => $config['live']['contId'],
    'statusText' => '',
);

if (is_post()) {
    if (!verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error = '请求无效，请刷新页面后重试。';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $ok = false;

        if ($action === 'live_parse' || $action === 'live') {
            $activePanel = 'live';
        } elseif ($action === 'nav') {
            $activePanel = 'nav';
        } elseif ($action === 'waterfall') {
            $activePanel = 'waterfall';
        } elseif ($action === 'password') {
            $activePanel = 'password';
        }

        if ($action === 'live_parse') {
            $pageInput = isset($_POST['live_page_url']) ? $_POST['live_page_url'] : '';
            $titleOverride = isset($_POST['live_title']) ? $_POST['live_title'] : '';
            $detail = resolve_live_from_page_input($pageInput, $titleOverride);
            $liveForm['pageUrl'] = sanitize_string($pageInput, 500);
            $liveForm['enabled'] = !empty($_POST['live_enabled']);
            if (is_array($detail)) {
                $ok = true;
                $liveForm['pageUrl'] = $detail['pageUrl'];
                $liveForm['title'] = $detail['title'];
                $liveForm['contId'] = $detail['contId'];
                $liveForm['statusText'] = $detail['statusText'];
                $message = '已解析直播信息，可修改标题后点击「更新直播配置」。当前状态：' . $detail['statusText'];
            } else {
                $error = is_string($detail) ? $detail : '解析失败';
                if ($titleOverride !== '') {
                    $liveForm['title'] = sanitize_string($titleOverride, 120);
                }
            }
        } elseif ($action === 'live') {
            $ok = save_live_from_post($_POST);
            if ($ok) {
                $meta = get_live_save_meta();
                $status = ($meta && !empty($meta['statusText'])) ? $meta['statusText'] : '';
                $message = '直播配置已更新。' . ($status !== '' ? ' 当前状态：' . $status : '');
            } else {
                $message = '直播配置保存失败。';
            }
            $liveForm['pageUrl'] = isset($_POST['live_page_url']) ? sanitize_string($_POST['live_page_url'], 500) : $liveForm['pageUrl'];
            $liveForm['title'] = isset($_POST['live_title']) ? sanitize_string($_POST['live_title'], 120) : $liveForm['title'];
            $liveForm['enabled'] = !empty($_POST['live_enabled']);
        } elseif ($action === 'nav') {
            $ok = save_nav_from_post($_POST, $_FILES);
            $message = $ok ? '导航按钮已保存。' : '导航按钮保存失败，请检查图标与名称。';
        } elseif ($action === 'waterfall') {
            $ok = save_waterfall_from_post($_POST);
            $message = $ok ? '瀑布流配置已保存。' : '瀑布流配置保存失败。';
        } elseif ($action === 'password') {
            $result = change_admin_password(
                isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : 0,
                isset($_POST['current_password']) ? $_POST['current_password'] : '',
                isset($_POST['new_password']) ? $_POST['new_password'] : ''
            );
            if ($result === true) {
                $ok = true;
                $message = '密码已更新。';
            } else {
                $error = is_string($result) ? $result : '修改密码失败。';
            }
        } else {
            $error = '未知操作。';
        }

        if (!$ok && $error === '') {
            $error = $message;
            $message = '';
        }

        $dbError = get_db_last_error();
        $config = read_site_config();
        if ($action === 'live' && $ok) {
            $liveForm['pageUrl'] = live_detail_page_url($config['live']['contId']);
            $liveForm['title'] = $config['live']['title'];
            $liveForm['enabled'] = !empty($config['live']['enabled']);
            $liveForm['contId'] = $config['live']['contId'];
            $meta = get_live_save_meta();
            if ($meta && !empty($meta['statusText'])) {
                $liveForm['statusText'] = $meta['statusText'];
            }
        }
    }
} elseif (isset($_GET['panel'])) {
    $panel = sanitize_string($_GET['panel'], 20);
    if (in_array($panel, array('live', 'nav', 'waterfall', 'password'), true)) {
        $activePanel = $panel;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>CalmDaily 后台管理</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="admin-shell">
    <section class="admin-hero">
      <div class="admin-hero__copy">
        <p class="admin-hero__eyebrow">后台管理</p>
        <h1>舒压日报配置</h1>
        <p>当前用户：<?php echo e($username); ?></p>
      </div>
      <div class="admin-hero__right">
        <div class="admin-hero__actions" id="panelTabs">
          <button type="button" class="secondary-button<?php echo $activePanel === 'live' ? ' secondary-button--active' : ''; ?>" data-panel="live">直播配置</button>
          <button type="button" class="secondary-button<?php echo $activePanel === 'nav' ? ' secondary-button--active' : ''; ?>" data-panel="nav">导航按钮</button>
          <button type="button" class="secondary-button<?php echo $activePanel === 'waterfall' ? ' secondary-button--active' : ''; ?>" data-panel="waterfall">瀑布流</button>
          <button type="button" class="secondary-button<?php echo $activePanel === 'password' ? ' secondary-button--active' : ''; ?>" data-panel="password">修改密码</button>
          <a class="ghost-button" href="logout.php">退出</a>
        </div>
      </div>
    </section>

    <main>
      <?php if ($message !== ''): ?><p class="success"><?php echo e($message); ?></p><?php endif; ?>
      <?php if ($error !== ''): ?><p class="error"><?php echo e($error); ?></p><?php endif; ?>
      <?php if ($dbError !== ''): ?><p class="error">数据库：<?php echo e($dbError); ?></p><?php endif; ?>

      <section class="panel<?php echo $activePanel === 'live' ? ' is-active' : ''; ?>" id="panel-live" data-panel-section="live">
        <p class="panel-head__eyebrow">LIVE</p>
        <h2>直播配置</h2>
        <p class="hint">粘贴直播详情页链接即可，例如 <code>https://wap.cyol.com/liveDetail/1464882</code>。系统会自动识别稿件 ID，并拉取标题与直播状态。</p>
        <form method="post" action="dashboard.php">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <label class="check-row">
            <input type="checkbox" name="live_enabled" value="1" <?php echo !empty($liveForm['enabled']) ? 'checked' : ''; ?> />
            显示直播区块
          </label>
          <label>直播链接
            <input type="text" name="live_page_url" value="<?php echo e($liveForm['pageUrl']); ?>" maxlength="500" required placeholder="https://wap.cyol.com/liveDetail/1464882" />
          </label>
          <label>直播标题（可修改）
            <input type="text" name="live_title" value="<?php echo e($liveForm['title']); ?>" maxlength="120" placeholder="解析后自动填入，也可手动修改" />
          </label>
          <?php if ($liveForm['statusText'] !== '' || $liveForm['contId'] !== ''): ?>
            <p class="live-status">
              <?php if ($liveForm['contId'] !== ''): ?>稿件 ID：<code><?php echo e($liveForm['contId']); ?></code><?php endif; ?>
              <?php if ($liveForm['statusText'] !== ''): ?>
                <?php if ($liveForm['contId'] !== ''): ?> · <?php endif; ?>
                状态：<strong><?php echo e($liveForm['statusText']); ?></strong>
              <?php endif; ?>
            </p>
          <?php endif; ?>
          <div class="btn-row">
            <button type="submit" class="ghost-button" name="action" value="live_parse">解析直播信息</button>
            <button type="submit" class="primary-button" name="action" value="live">更新直播配置</button>
          </div>
        </form>
      </section>

      <section class="panel<?php echo $activePanel === 'nav' ? ' is-active' : ''; ?>" id="panel-nav" data-panel-section="nav">
        <p class="panel-head__eyebrow">NAV</p>
        <h2>导航按钮</h2>
        <p class="hint">每项可设置：名称、图标、跳转类型（稿件/专题/外链等）、对应 ID。未勾选「启用跳转」时按钮不可点击。</p>
        <form method="post" action="dashboard.php" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <input type="hidden" name="action" value="nav" />
          <div class="nav-table">
            <?php foreach ($config['navButtons'] as $i => $btn): ?>
              <?php
                $jump = isset($btn['jump']) && is_array($btn['jump']) ? $btn['jump'] : null;
                $ft = $jump ? $jump['forwardType'] : '9';
                $contId = ($jump && isset($jump['contId'])) ? $jump['contId'] : '';
                $link = ($jump && isset($jump['link'])) ? $jump['link'] : '';
              ?>
              <div class="nav-row">
                <div class="nav-preview">
                  <img src="../../html/<?php echo e($btn['img']); ?>" alt="" />
                </div>
                <div class="nav-fields">
                  <input type="hidden" name="nav_img_existing[<?php echo $i; ?>]" value="<?php echo e($btn['img']); ?>" />
                  <label>按钮名称
                    <input type="text" name="nav_alt[<?php echo $i; ?>]" value="<?php echo e($btn['alt']); ?>" maxlength="40" required />
                  </label>
                  <label>更换图标（PNG/JPG/GIF，≤500KB）
                    <input type="file" name="nav_img[<?php echo $i; ?>]" accept="image/png,image/jpeg,image/gif" />
                  </label>
                  <label class="check-row">
                    <input type="checkbox" name="nav_enabled[<?php echo $i; ?>]" value="1" <?php echo $jump ? 'checked' : ''; ?> />
                    启用跳转
                  </label>
                  <div class="grid-2">
                    <label>类型 (forwardType)
                      <select name="nav_forward_type[<?php echo $i; ?>]">
                        <?php foreach ($forwardTypes as $value => $label): ?>
                          <option value="<?php echo e($value); ?>" <?php echo $ft === $value ? 'selected' : ''; ?>><?php echo e($value . ' · ' . $label); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label>内容 ID (contId)
                      <input type="text" name="nav_cont_id[<?php echo $i; ?>]" value="<?php echo e($contId); ?>" maxlength="32" />
                    </label>
                  </div>
                  <label>外链 URL（类型选「6 · 外链」时填写）
                    <input type="url" name="nav_link[<?php echo $i; ?>]" value="<?php echo e($link); ?>" maxlength="500" />
                  </label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="btn-row">
            <button type="submit" class="primary-button">保存导航按钮</button>
          </div>
        </form>
      </section>

      <section class="panel<?php echo $activePanel === 'waterfall' ? ' is-active' : ''; ?>" id="panel-waterfall" data-panel-section="waterfall">
        <p class="panel-head__eyebrow">FEED</p>
        <h2>瀑布流</h2>
        <form method="post" action="dashboard.php">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <input type="hidden" name="action" value="waterfall" />
          <label class="check-row">
            <input type="checkbox" name="waterfall_show_time" value="1" <?php echo !empty($config['waterfall']['showTime']) ? 'checked' : ''; ?> />
            显示稿件发布时间
          </label>
          <label>专题 ID 列表（逗号或换行分隔）
            <textarea name="waterfall_cont_ids" rows="3"><?php echo e(implode(', ', $config['waterfall']['contIds'])); ?></textarea>
          </label>
          <div class="btn-row">
            <button type="submit" class="primary-button">保存瀑布流配置</button>
          </div>
        </form>
      </section>

      <section class="panel<?php echo $activePanel === 'password' ? ' is-active' : ''; ?>" id="panel-password" data-panel-section="password">
        <p class="panel-head__eyebrow">ACCOUNT</p>
        <h2>修改密码</h2>
        <form method="post" action="dashboard.php" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <input type="hidden" name="action" value="password" />
          <label>当前密码
            <input type="password" name="current_password" required maxlength="72" />
          </label>
          <label>新密码（至少 8 位）
            <input type="password" name="new_password" required minlength="8" maxlength="72" />
          </label>
          <div class="btn-row">
            <button type="submit" class="primary-button">更新密码</button>
          </div>
        </form>
      </section>

      <section class="panel muted-panel" id="panel-meta">
        <p>公开配置：<code>/php/api/site.php</code> · 前端：<code>/html/CalmDaily.html</code></p>
      </section>
    </main>
  </div>

  <script>
    (function () {
      var tabs = document.getElementById("panelTabs");
      if (!tabs) return;
      var buttons = tabs.querySelectorAll("[data-panel]");
      var sections = document.querySelectorAll("[data-panel-section]");

      function showPanel(name) {
        for (var i = 0; i < buttons.length; i++) {
          var btn = buttons[i];
          if (btn.getAttribute("data-panel") === name) {
            btn.className = "secondary-button secondary-button--active";
          } else {
            btn.className = "secondary-button";
          }
        }
        for (var j = 0; j < sections.length; j++) {
          var sec = sections[j];
          if (sec.getAttribute("data-panel-section") === name) {
            sec.className = "panel is-active";
          } else {
            sec.className = "panel";
          }
        }
      }

      tabs.addEventListener("click", function (e) {
        var t = e.target;
        if (!t || !t.getAttribute) return;
        var name = t.getAttribute("data-panel");
        if (!name) return;
        showPanel(name);
      });
    })();
  </script>
</body>
</html>

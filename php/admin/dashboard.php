<?php
require_once dirname(__FILE__) . '/../lib/bootstrap.php';

require_admin();

$message = '';
$error = '';
$dbError = get_db_last_error();
$config = read_site_config();
$navForwardTypes = allowed_nav_forward_types();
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
        <p class="hint">粘贴直播详情页链接后会自动解析，例如 <code>https://wap.cyol.com/liveDetail/1464882</code>。解析成功前不能更新配置。</p>
        <form method="post" action="dashboard.php" id="liveConfigForm">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <input type="hidden" name="action" value="live" />
          <label class="check-row">
            <input type="checkbox" name="live_enabled" value="1" <?php echo !empty($liveForm['enabled']) ? 'checked' : ''; ?> />
            显示直播区块
          </label>
          <label>直播链接
            <input type="text" name="live_page_url" id="livePageUrl" value="<?php echo e($liveForm['pageUrl']); ?>" maxlength="500" required placeholder="https://wap.cyol.com/liveDetail/1464882" autocomplete="off" />
          </label>
          <label>直播标题（可修改）
            <input type="text" name="live_title" id="liveTitle" value="<?php echo e($liveForm['title']); ?>" maxlength="120" placeholder="解析成功后自动填入，也可手动修改" />
          </label>
          <p class="live-status" id="liveStatusBox">粘贴链接后将自动解析</p>
          <p class="hint" id="liveParseHint" aria-live="polite"></p>
          <div class="btn-row">
            <button type="submit" class="primary-button" id="liveUpdateBtn" name="action" value="live" disabled>更新直播配置</button>
          </div>
        </form>
      </section>

      <section class="panel<?php echo $activePanel === 'nav' ? ' is-active' : ''; ?>" id="panel-nav" data-panel-section="nav">
        <p class="panel-head__eyebrow">NAV</p>
        <h2>导航按钮</h2>
        <p class="hint">可新增、删除、上下调整顺序。「是否显示」控制前端是否出现该按钮；类型与 ID / 外链可先留空，稍后再配。</p>
        <form method="post" action="dashboard.php" enctype="multipart/form-data" id="navConfigForm">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>" />
          <input type="hidden" name="action" value="nav" />
          <div class="nav-table" id="navTable">
            <?php foreach ($config['navButtons'] as $i => $btn): ?>
              <?php
                $visible = !isset($btn['visible']) || !empty($btn['visible']);
                $ft = !empty($btn['forwardType']) ? $btn['forwardType'] : '54';
                if (!isset($navForwardTypes[$ft])) {
                    $ft = '54';
                }
                $contId = isset($btn['contId']) ? $btn['contId'] : '';
                $link = isset($btn['link']) ? $btn['link'] : '';
                $isLink = ($ft === '6');
                $img = isset($btn['img']) ? $btn['img'] : '';
              ?>
              <div class="nav-row" data-nav-row>
                <div class="nav-side">
                  <div class="nav-preview">
                    <?php if ($img !== ''): ?>
                      <img src="../../html/<?php echo e($img); ?>" alt="" data-nav-preview />
                    <?php else: ?>
                      <div class="nav-preview__empty" data-nav-preview-empty>无图</div>
                      <img src="" alt="" data-nav-preview hidden />
                    <?php endif; ?>
                  </div>
                  <div class="nav-order-btns">
                    <button type="button" class="ghost-button nav-order-btn" data-nav-up title="上移">↑</button>
                    <button type="button" class="ghost-button nav-order-btn" data-nav-down title="下移">↓</button>
                  </div>
                </div>
                <div class="nav-fields">
                  <input type="hidden" name="nav_img_existing[<?php echo $i; ?>]" value="<?php echo e($img); ?>" data-nav-existing />
                  <div class="nav-line nav-line--identity">
                    <label class="nav-field-grow">按钮名称
                      <input type="text" name="nav_alt[<?php echo $i; ?>]" value="<?php echo e($btn['alt']); ?>" maxlength="40" required data-nav-alt />
                    </label>
                    <label class="nav-field-file">更换图标
                      <input type="file" name="nav_img[<?php echo $i; ?>]" accept="image/png,image/jpeg,image/gif" data-nav-file />
                    </label>
                  </div>
                  <div class="nav-line nav-line--jump">
                    <label class="toggle-field">
                      <span class="toggle-field__text">是否显示</span>
                      <span class="toggle">
                        <input type="checkbox" name="nav_visible[<?php echo $i; ?>]" value="1" <?php echo $visible ? 'checked' : ''; ?> data-nav-visible />
                        <span class="toggle__ui" aria-hidden="true"><span class="toggle__knob"></span></span>
                      </span>
                    </label>
                    <label class="nav-field-type">类型
                      <select name="nav_forward_type[<?php echo $i; ?>]" data-nav-type>
                        <?php foreach ($navForwardTypes as $value => $label): ?>
                          <option value="<?php echo e($value); ?>" <?php echo $ft === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label class="nav-field-id" data-nav-id-wrap <?php echo $isLink ? 'hidden' : ''; ?>>内容 ID
                      <input type="text" name="nav_cont_id[<?php echo $i; ?>]" value="<?php echo e($contId); ?>" maxlength="32" data-nav-cont />
                    </label>
                  </div>
                  <label class="nav-link-field" data-nav-link-wrap <?php echo $isLink ? '' : 'hidden' ?>>外链地址
                    <input type="url" name="nav_link[<?php echo $i; ?>]" value="<?php echo e($link); ?>" maxlength="500" placeholder="https://" data-nav-link />
                  </label>
                  <div class="nav-row-actions">
                    <button type="button" class="ghost-button nav-remove-btn" data-nav-remove>删除</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <template id="navRowTemplate">
            <div class="nav-row" data-nav-row>
              <div class="nav-side">
                <div class="nav-preview">
                  <div class="nav-preview__empty" data-nav-preview-empty>无图</div>
                  <img src="" alt="" data-nav-preview hidden />
                </div>
                <div class="nav-order-btns">
                  <button type="button" class="ghost-button nav-order-btn" data-nav-up title="上移">↑</button>
                  <button type="button" class="ghost-button nav-order-btn" data-nav-down title="下移">↓</button>
                </div>
              </div>
              <div class="nav-fields">
                <input type="hidden" name="nav_img_existing[__i__]" value="" data-nav-existing />
                <div class="nav-line nav-line--identity">
                  <label class="nav-field-grow">按钮名称
                    <input type="text" name="nav_alt[__i__]" value="" maxlength="40" required data-nav-alt />
                  </label>
                  <label class="nav-field-file">更换图标
                    <input type="file" name="nav_img[__i__]" accept="image/png,image/jpeg,image/gif" data-nav-file />
                  </label>
                </div>
                <div class="nav-line nav-line--jump">
                  <label class="toggle-field">
                    <span class="toggle-field__text">是否显示</span>
                    <span class="toggle">
                      <input type="checkbox" name="nav_visible[__i__]" value="1" checked data-nav-visible />
                      <span class="toggle__ui" aria-hidden="true"><span class="toggle__knob"></span></span>
                    </span>
                  </label>
                  <label class="nav-field-type">类型
                    <select name="nav_forward_type[__i__]" data-nav-type>
                      <?php foreach ($navForwardTypes as $value => $label): ?>
                        <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label class="nav-field-id" data-nav-id-wrap>内容 ID
                    <input type="text" name="nav_cont_id[__i__]" value="" maxlength="32" data-nav-cont />
                  </label>
                </div>
                <label class="nav-link-field" data-nav-link-wrap hidden>外链地址
                  <input type="url" name="nav_link[__i__]" value="" maxlength="500" placeholder="https://" data-nav-link />
                </label>
                <div class="nav-row-actions">
                  <button type="button" class="ghost-button nav-remove-btn" data-nav-remove>删除</button>
                </div>
              </div>
            </div>
          </template>

          <div class="btn-row nav-form-actions">
            <button type="button" class="secondary-button" id="navAddBtn">新增按钮</button>
            <button type="submit" class="primary-button" id="navSaveBtn">保存导航按钮</button>
          </div>
        </form>
        <div class="nav-save-toast" id="navSaveToast" hidden>
          <p>有未保存的修改，请点击保存</p>
          <div class="nav-save-toast__actions">
            <button type="button" class="secondary-button" id="navScrollBottomBtn">一键到底</button>
            <button type="button" class="primary-button" id="navSaveToastBtn">保存</button>
          </div>
        </div>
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
          <label>专题 ID 列表（空格或换行分隔）
            <textarea name="waterfall_cont_ids" rows="3"><?php echo e(implode("\n", $config['waterfall']['contIds'])); ?></textarea>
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
      if (tabs) {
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
      }

      var form = document.getElementById("liveConfigForm");
      var urlInput = document.getElementById("livePageUrl");
      var titleInput = document.getElementById("liveTitle");
      var updateBtn = document.getElementById("liveUpdateBtn");
      var statusBox = document.getElementById("liveStatusBox");
      var hint = document.getElementById("liveParseHint");
      var csrfInput = form ? form.querySelector('input[name="csrf_token"]') : null;
      if (!form || !urlInput || !updateBtn || !csrfInput || !statusBox) return;

      var parsedUrl = "";
      var timer = null;
      var seq = 0;

      function escapeHtml(str) {
        return String(str || "")
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;");
      }

      function setUpdateEnabled(on) {
        updateBtn.disabled = !on;
      }

      function setHint(msg, type) {
        if (!hint) return;
        hint.textContent = msg || "";
        hint.className = "hint";
        if (type === "error") hint.className = "hint live-parse-hint-error";
        if (type === "ok") hint.className = "hint live-parse-hint-ok";
      }

      function renderStatus(contId, status) {
        if (!contId && !status) {
          statusBox.textContent = "粘贴链接后将自动解析";
          return;
        }
        var html = "";
        if (contId) {
          html += "稿件 ID：<code>" + escapeHtml(contId) + "</code>";
        }
        if (status) {
          if (contId) html += " · ";
          html += "状态：<strong>" + escapeHtml(status) + "</strong>";
        }
        statusBox.innerHTML = html;
      }

      function markUnparsed(reason) {
        parsedUrl = "";
        setUpdateEnabled(false);
        if (reason) setHint(reason, "error");
      }

      function parseNow(trigger) {
        var url = (urlInput.value || "").replace(/^\s+|\s+$/g, "");
        if (!url) {
          markUnparsed("请先粘贴直播链接。");
          renderStatus("", "");
          return;
        }
        if (url === parsedUrl) {
          setUpdateEnabled(true);
          return;
        }

        var mySeq = ++seq;
        setUpdateEnabled(false);
        setHint(trigger === "paste" ? "正在解析粘贴的链接…" : "正在解析直播信息…", "");

        var body =
          "csrf_token=" +
          encodeURIComponent(csrfInput.value) +
          "&live_page_url=" +
          encodeURIComponent(url);

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "parse_live.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
        xhr.onreadystatechange = function () {
          if (xhr.readyState !== 4 || mySeq !== seq) return;
          var json = null;
          try {
            json = JSON.parse(xhr.responseText || "");
          } catch (e) {
            markUnparsed("解析接口返回异常，请稍后重试。");
            return;
          }
          if (!json || !json.ok || !json.data) {
            markUnparsed((json && json.message) || "解析失败");
            renderStatus("", "解析失败");
            return;
          }

          var data = json.data;
          if (data.pageUrl) urlInput.value = data.pageUrl;
          if (data.title) titleInput.value = data.title;
          renderStatus(data.contId || "", data.statusText || "");
          parsedUrl = (urlInput.value || "").replace(/^\s+|\s+$/g, "");
          setUpdateEnabled(true);
          setHint("解析成功，可修改标题后更新配置。当前状态：" + (data.statusText || ""), "ok");
        };
        xhr.onerror = function () {
          if (mySeq !== seq) return;
          markUnparsed("网络错误，解析失败。");
        };
        xhr.send(body);
      }

      function scheduleParse() {
        setUpdateEnabled(false);
        if (timer) clearTimeout(timer);
        timer = setTimeout(function () {
          parseNow("input");
        }, 450);
      }

      urlInput.addEventListener("paste", function () {
        setUpdateEnabled(false);
        setTimeout(function () {
          parseNow("paste");
        }, 0);
      });

      urlInput.addEventListener("input", function () {
        parsedUrl = "";
        setUpdateEnabled(false);
        setHint("链接已变更，等待自动解析…", "");
        scheduleParse();
      });

      form.addEventListener("submit", function (e) {
        var url = (urlInput.value || "").replace(/^\s+|\s+$/g, "");
        if (updateBtn.disabled || !parsedUrl || url !== parsedUrl) {
          e.preventDefault();
          setHint("请等待直播链接解析成功后再更新。", "error");
          return false;
        }
      });

      if ((urlInput.value || "").replace(/^\s+|\s+$/g, "")) {
        parseNow("init");
      } else {
        setUpdateEnabled(false);
      }
    })();

    (function () {
      var form = document.getElementById("navConfigForm");
      var table = document.getElementById("navTable");
      var addBtn = document.getElementById("navAddBtn");
      var tpl = document.getElementById("navRowTemplate");
      var toast = document.getElementById("navSaveToast");
      var toastBtn = document.getElementById("navSaveToastBtn");
      var scrollBottomBtn = document.getElementById("navScrollBottomBtn");
      if (!form || !table || !tpl) return;

      var dirty = false;
      var submitting = false;

      function setDirty(on) {
        dirty = !!on;
        if (!toast) return;
        if (dirty) toast.removeAttribute("hidden");
        else toast.setAttribute("hidden", "hidden");
      }

      function syncNavRow(row) {
        var typeSelect = row.querySelector("[data-nav-type]");
        var idWrap = row.querySelector("[data-nav-id-wrap]");
        var linkWrap = row.querySelector("[data-nav-link-wrap]");
        if (!typeSelect || !idWrap || !linkWrap) return;
        var isLink = typeSelect.value === "6";
        if (isLink) {
          idWrap.setAttribute("hidden", "hidden");
          linkWrap.removeAttribute("hidden");
        } else {
          linkWrap.setAttribute("hidden", "hidden");
          idWrap.removeAttribute("hidden");
        }
      }

      function reindexRows() {
        var rows = table.querySelectorAll("[data-nav-row]");
        for (var i = 0; i < rows.length; i++) {
          var row = rows[i];
          var fields = row.querySelectorAll("[name]");
          for (var j = 0; j < fields.length; j++) {
            var el = fields[j];
            var name = el.getAttribute("name") || "";
            el.setAttribute("name", name.replace(/\[\d+\]|\[__i__\]/, "[" + i + "]"));
          }
        }
      }

      function bindRow(row) {
        var typeSelect = row.querySelector("[data-nav-type]");
        if (typeSelect) {
          typeSelect.addEventListener("change", function () {
            syncNavRow(row);
            setDirty(true);
          });
        }
        syncNavRow(row);

        var fileInput = row.querySelector("[data-nav-file]");
        if (fileInput) {
          fileInput.addEventListener("change", function () {
            var file = fileInput.files && fileInput.files[0];
            var img = row.querySelector("[data-nav-preview]");
            var empty = row.querySelector("[data-nav-preview-empty]");
            setDirty(true);
            if (!file || !img) return;
            var url = URL.createObjectURL(file);
            img.src = url;
            img.removeAttribute("hidden");
            if (empty) empty.setAttribute("hidden", "hidden");
          });
        }
      }

      table.addEventListener("click", function (e) {
        var t = e.target;
        if (!t || !t.getAttribute) return;
        var row = t.closest ? t.closest("[data-nav-row]") : null;
        if (!row) return;

        if (t.getAttribute("data-nav-up") !== null) {
          var prev = row.previousElementSibling;
          if (prev) {
            table.insertBefore(row, prev);
            reindexRows();
            setDirty(true);
          }
          return;
        }
        if (t.getAttribute("data-nav-down") !== null) {
          var next = row.nextElementSibling;
          if (next) {
            table.insertBefore(next, row);
            reindexRows();
            setDirty(true);
          }
          return;
        }
        if (t.getAttribute("data-nav-remove") !== null) {
          var rows = table.querySelectorAll("[data-nav-row]");
          if (rows.length <= 1) {
            alert("至少保留一个导航按钮。");
            return;
          }
          if (confirm("确定删除这个导航按钮？")) {
            row.parentNode.removeChild(row);
            reindexRows();
            setDirty(true);
          }
        }
      });

      form.addEventListener("input", function () {
        setDirty(true);
      });
      form.addEventListener("change", function () {
        setDirty(true);
      });

      if (addBtn) {
        addBtn.addEventListener("click", function () {
          var node = document.importNode(tpl.content, true);
          var row = node.querySelector("[data-nav-row]");
          table.appendChild(node);
          bindRow(row);
          reindexRows();
          setDirty(true);
          row.scrollIntoView({ behavior: "smooth", block: "center" });
        });
      }

      if (toastBtn) {
        toastBtn.addEventListener("click", function () {
          var saveBtn = document.getElementById("navSaveBtn");
          if (saveBtn) saveBtn.click();
          else if (typeof form.requestSubmit === "function") form.requestSubmit();
        });
      }

      if (scrollBottomBtn) {
        scrollBottomBtn.addEventListener("click", function () {
          var actions = document.querySelector(".nav-form-actions");
          if (actions && actions.scrollIntoView) {
            actions.scrollIntoView({ behavior: "smooth", block: "end" });
          } else {
            window.scrollTo(0, document.documentElement.scrollHeight);
          }
        });
      }

      form.addEventListener("submit", function (e) {
        reindexRows();
        var rows = table.querySelectorAll("[data-nav-row]");
        for (var i = 0; i < rows.length; i++) {
          var row = rows[i];
          var existing = row.querySelector("[data-nav-existing]");
          var fileInput = row.querySelector("[data-nav-file]");
          var hasExisting = existing && existing.value;
          var hasFile = fileInput && fileInput.files && fileInput.files.length;
          if (!hasExisting && !hasFile) {
            e.preventDefault();
            alert("新增按钮需要上传图标。");
            if (fileInput) fileInput.focus();
            return false;
          }
        }
        submitting = true;
        setDirty(false);
      });

      window.addEventListener("beforeunload", function (e) {
        if (!dirty || submitting) return;
        e.preventDefault();
        e.returnValue = "有未保存的修改";
        return e.returnValue;
      });

      var existing = table.querySelectorAll("[data-nav-row]");
      for (var i = 0; i < existing.length; i++) {
        bindRow(existing[i]);
      }
      reindexRows();
    })();
  </script>
</body>
</html>

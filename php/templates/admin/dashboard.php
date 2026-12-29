<?php
/** @var string $message */
/** @var string $error */
/** @var string $dbError */
/** @var array $config */
/** @var array $navForwardTypes */
/** @var string $activePanel */
/** @var string $username */
/** @var array $liveForm */
/** @var array $interestReport */
/** @var string $csrfToken */
/** @var string $adminUrl */
/** @var string $logoutUrl */
/** @var string $parseLiveUrl */
/** @var string $apiSiteUrl */
/** @var string $assetsCss */
/** @var callable $e */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>CalmDaily 后台管理</title>
  <link rel="stylesheet" href="<?= $e($assetsCss) ?>" />
</head>
<body>
  <div class="admin-shell">
    <section class="admin-hero">
      <div class="admin-hero__copy">
        <p class="admin-hero__eyebrow">后台管理</p>
        <h1>舒压日报配置</h1>
        <p>当前用户：<?= $e($username) ?></p>
      </div>
      <div class="admin-hero__right">
        <div class="admin-hero__actions" id="panelTabs">
          <button type="button" class="secondary-button<?= $activePanel === 'live' ? ' secondary-button--active' : '' ?>" data-panel="live">直播配置</button>
          <button type="button" class="secondary-button<?= $activePanel === 'nav' ? ' secondary-button--active' : '' ?>" data-panel="nav">导航按钮</button>
          <button type="button" class="secondary-button<?= $activePanel === 'waterfall' ? ' secondary-button--active' : '' ?>" data-panel="waterfall">瀑布流</button>
          <button type="button" class="secondary-button<?= $activePanel === 'interest' ? ' secondary-button--active' : '' ?>" data-panel="interest">个性推荐</button>
          <button type="button" class="secondary-button<?= $activePanel === 'password' ? ' secondary-button--active' : '' ?>" data-panel="password">修改密码</button>
          <a class="ghost-button" href="<?= $e($logoutUrl) ?>">退出</a>
        </div>
      </div>
    </section>

    <main>
      <?php if ($message !== ''): ?><p class="success"><?= $e($message) ?></p><?php endif; ?>
      <?php if ($error !== ''): ?><p class="error"><?= $e($error) ?></p><?php endif; ?>
      <?php if ($dbError !== ''): ?><p class="error">数据库：<?= $e($dbError) ?></p><?php endif; ?>

      <section class="panel<?= $activePanel === 'live' ? ' is-active' : '' ?>" id="panel-live" data-panel-section="live">
        <p class="panel-head__eyebrow">LIVE</p>
        <h2>直播配置</h2>
        <p class="hint">粘贴直播详情页链接后会自动解析，例如 <code>https://wap.cyol.com/liveDetail/1464882</code>。解析成功前不能更新配置。</p>
        <form method="post" action="<?= $e($adminUrl) ?>" id="liveConfigForm">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
          <input type="hidden" name="action" value="live" />
          <label class="check-row">
            <input type="checkbox" name="live_enabled" value="1" <?= !empty($liveForm['enabled']) ? 'checked' : '' ?> />
            显示直播区块
          </label>
          <label>直播链接
            <input type="text" name="live_page_url" id="livePageUrl" value="<?= $e($liveForm['pageUrl']) ?>" maxlength="500" required placeholder="https://wap.cyol.com/liveDetail/1464882" autocomplete="off" />
          </label>
          <label>直播标题（可修改）
            <input type="text" name="live_title" id="liveTitle" value="<?= $e($liveForm['title']) ?>" maxlength="120" placeholder="解析成功后自动填入，也可手动修改" />
          </label>
          <p class="live-status" id="liveStatusBox">粘贴链接后将自动解析</p>
          <p class="hint" id="liveParseHint" aria-live="polite"></p>
          <div class="btn-row">
            <button type="submit" class="primary-button" id="liveUpdateBtn" name="action" value="live" disabled>更新直播配置</button>
          </div>
        </form>
      </section>

      <section class="panel<?= $activePanel === 'nav' ? ' is-active' : '' ?>" id="panel-nav" data-panel-section="nav">
        <p class="panel-head__eyebrow">NAV</p>
        <h2>导航按钮</h2>
        <p class="hint">可新增、删除、上下调整顺序。「是否显示」控制前端是否出现该按钮；类型与 ID / 外链可先留空，稍后再配。</p>
        <?php if (!$uploadsEnabled): ?>
          <p class="error"><?= $e($uploadDisabledMessage) ?>现有图标继续生效，暂时不能更换图标或新增按钮；名称、显示、跳转类型、排序、删除仍可正常修改。</p>
        <?php endif; ?>
        <form method="post" action="<?= $e($adminUrl) ?>" enctype="multipart/form-data" id="navConfigForm">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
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
                $nodeId = isset($btn['nodeId']) ? $btn['nodeId'] : '';
                $isLink = ($ft === '6');
                $img = isset($btn['img']) ? $btn['img'] : '';
              ?>
              <div class="nav-row" data-nav-row>
                <div class="nav-side">
                  <div class="nav-preview">
                    <?php if ($img !== ''): ?>
                      <img src="../html/<?= $e($img) ?>" alt="" data-nav-preview />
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
                  <input type="hidden" name="nav_img_existing[<?= $i ?>]" value="<?= $e($img) ?>" data-nav-existing />
                  <div class="nav-line nav-line--identity">
                    <label class="nav-field-grow">按钮名称
                      <input type="text" name="nav_alt[<?= $i ?>]" value="<?= $e($btn['alt']) ?>" maxlength="40" required data-nav-alt />
                    </label>
                    <?php if ($uploadsEnabled): ?>
                    <label class="nav-field-file">更换图标
                      <input type="file" name="nav_img[<?= $i ?>]" accept="image/png,image/jpeg,image/gif" data-nav-file />
                    </label>
                    <?php else: ?>
                    <span class="nav-field-file muted">更换图标：<?= $e($uploadDisabledMessage) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="nav-line nav-line--jump">
                    <label class="toggle-field">
                      <span class="toggle-field__text">是否显示</span>
                      <span class="toggle">
                        <input type="checkbox" name="nav_visible[<?= $i ?>]" value="1" <?= $visible ? 'checked' : '' ?> data-nav-visible />
                        <span class="toggle__ui" aria-hidden="true"><span class="toggle__knob"></span></span>
                      </span>
                    </label>
                    <label class="nav-field-type">类型
                      <select name="nav_forward_type[<?= $i ?>]" data-nav-type>
                        <?php foreach ($navForwardTypes as $value => $label): ?>
                          <option value="<?= $e($value) ?>" <?= $ft === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label class="nav-field-id" data-nav-id-wrap <?= $isLink ? 'hidden' : '' ?>>内容 ID
                      <input type="text" name="nav_cont_id[<?= $i ?>]" value="<?= $e($contId) ?>" maxlength="32" data-nav-cont />
                    </label>
                  </div>
                  <label class="nav-link-field" data-nav-link-wrap <?= $isLink ? '' : 'hidden' ?>>外链地址
                    <input type="url" name="nav_link[<?= $i ?>]" value="<?= $e($link) ?>" maxlength="500" placeholder="https://" data-nav-link />
                  </label>
                  <label class="nav-link-field" data-nav-node-wrap <?= $ft === '9' ? '' : 'hidden' ?>>定位栏目（App 外打开时跳到专题内该栏目）
                    <select name="nav_node_id[<?= $i ?>]" data-nav-node data-current="<?= $e($nodeId) ?>">
                      <option value="">不定位（专题顶部）</option>
                      <?php if ($nodeId !== ''): ?>
                        <option value="<?= $e($nodeId) ?>" selected>栏目 <?= $e($nodeId) ?></option>
                      <?php endif; ?>
                    </select>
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
                  <?php if ($uploadsEnabled): ?>
                  <label class="nav-field-file">更换图标
                    <input type="file" name="nav_img[__i__]" accept="image/png,image/jpeg,image/gif" data-nav-file />
                  </label>
                  <?php else: ?>
                  <span class="nav-field-file muted">更换图标：<?= $e($uploadDisabledMessage) ?></span>
                  <?php endif; ?>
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
                        <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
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
                <label class="nav-link-field" data-nav-node-wrap hidden>定位栏目（App 外打开时跳到专题内该栏目）
                  <select name="nav_node_id[__i__]" data-nav-node data-current="">
                    <option value="">不定位（专题顶部）</option>
                  </select>
                </label>
                <div class="nav-row-actions">
                  <button type="button" class="ghost-button nav-remove-btn" data-nav-remove>删除</button>
                </div>
              </div>
            </div>
          </template>

          <div class="btn-row nav-form-actions">
            <button type="button" class="secondary-button" id="navAddBtn"<?= $uploadsEnabled ? '' : ' disabled title="' . $e($uploadDisabledMessage) . '"' ?>>新增按钮</button>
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

      <section class="panel<?= $activePanel === 'waterfall' ? ' is-active' : '' ?>" id="panel-waterfall" data-panel-section="waterfall">
        <p class="panel-head__eyebrow">FEED</p>
        <h2>瀑布流</h2>
        <form method="post" action="<?= $e($adminUrl) ?>">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
          <input type="hidden" name="action" value="waterfall" />
          <label class="check-row">
            <input type="checkbox" name="waterfall_show_time" value="1" <?= !empty($config['waterfall']['showTime']) ? 'checked' : '' ?> />
            显示稿件发布时间
          </label>
          <label>专题 ID 列表（空格或换行分隔）
            <textarea name="waterfall_cont_ids" rows="3"><?= $e(implode("\n", $config['waterfall']['contIds'])) ?></textarea>
          </label>
          <div class="btn-row">
            <button type="submit" class="primary-button">保存瀑布流配置</button>
          </div>
        </form>
      </section>

      <section class="panel<?= $activePanel === 'interest' ? ' is-active' : '' ?>" id="panel-interest" data-panel-section="interest">
        <p class="panel-head__eyebrow">RECOMMEND</p>
        <h2>个性推荐</h2>
        <form method="post" action="<?= $e($adminUrl) ?>" class="recommend-switch-form">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
          <input type="hidden" name="action" value="recommend" />
          <label class="toggle-field toggle-field--inline">
            <span class="toggle-field__text">开启个性推荐</span>
            <span class="toggle">
              <input type="checkbox" name="recommend_enabled" value="1" <?= !empty($config['recommend']['enabled']) ? 'checked' : '' ?> />
              <span class="toggle__ui" aria-hidden="true"><span class="toggle__knob"></span></span>
            </span>
          </label>
          <p class="hint">关闭后，前端瀑布流按发布时间排序，不再按用户爱好加权，也不再记录新的点击。</p>
          <div class="btn-row">
            <button type="submit" class="primary-button">保存开关</button>
          </div>
        </form>
        <p class="hint">统计近 <?= (int) ($interestReport['windowDays'] ?? 90) ?> 天有点击的用户。点过导航按钮或瀑布流稿件后，前端会按栏目爱好给瀑布流加权。分数规则：按钮 3 分、稿件 1 分，按 14 天半衰期衰减。</p>
        <div class="stat-grid">
          <div class="stat-card">
            <p class="stat-card__label">个性化推荐用户</p>
            <p class="stat-card__value"><?= (int) ($interestReport['userCount'] ?? 0) ?></p>
          </div>
          <div class="stat-card">
            <p class="stat-card__label">登录用户</p>
            <p class="stat-card__value"><?= (int) ($interestReport['loggedInCount'] ?? 0) ?></p>
          </div>
          <div class="stat-card">
            <p class="stat-card__label">未登录设备</p>
            <p class="stat-card__value"><?= (int) ($interestReport['guestCount'] ?? 0) ?></p>
          </div>
          <div class="stat-card">
            <p class="stat-card__label">点击次数</p>
            <p class="stat-card__value"><?= (int) ($interestReport['eventCount'] ?? 0) ?></p>
          </div>
        </div>

        <h3 class="interest-subtitle">整体爱好</h3>
        <?php if (empty($interestReport['topics'])): ?>
          <p class="hint">还没有兴趣数据。用户在前端点击栏目或稿件后会出现在这里。</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="interest-table">
              <thead>
                <tr>
                  <th>栏目</th>
                  <th>感兴趣用户</th>
                  <th>点击次数</th>
                  <th>合计兴趣分</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($interestReport['topics'] as $topic): ?>
                  <tr>
                    <td><?= $e($topic['name']) ?> <span class="muted">#<?= $e($topic['nodeId']) ?></span></td>
                    <td><?= (int) $topic['userCount'] ?></td>
                    <td><?= (int) $topic['clicks'] ?></td>
                    <td><?= $e(number_format((float) $topic['score'], 2)) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <h3 class="interest-subtitle">用户爱好</h3>
        <?php if (empty($interestReport['users'])): ?>
          <p class="hint">暂无用户记录。</p>
        <?php else: ?>
          <?php if (!empty($interestReport['truncated'])): ?>
            <p class="hint">用户较多，这里只显示最近活跃的 200 人。</p>
          <?php endif; ?>
          <div class="table-wrap">
            <table class="interest-table">
              <thead>
                <tr>
                  <th>用户</th>
                  <th>爱好</th>
                  <th>点击</th>
                  <th>最近活跃</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($interestReport['users'] as $user): ?>
                  <tr>
                    <td>
                      <span class="user-kind"><?= ($user['kind'] ?? '') === 'user' ? '登录用户' : '未登录' ?></span>
                      <code><?= $e($user['id'] ?? '') ?></code>
                    </td>
                    <td>
                      <?php if (empty($user['hobbies'])): ?>
                        <span class="muted">暂无</span>
                      <?php else: ?>
                        <div class="hobby-tags">
                          <?php foreach ($user['hobbies'] as $hobby): ?>
                            <span class="hobby-tag"><?= $e($hobby['name']) ?> <?= $e(number_format((float) $hobby['score'], 2)) ?></span>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td><?= (int) ($user['clicks'] ?? 0) ?></td>
                    <td><?= $e($user['lastActive'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel<?= $activePanel === 'password' ? ' is-active' : '' ?>" id="panel-password" data-panel-section="password">
        <p class="panel-head__eyebrow">ACCOUNT</p>
        <h2>修改密码</h2>
        <form method="post" action="<?= $e($adminUrl) ?>" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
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
        <p>公开配置：<code><?= $e($apiSiteUrl) ?></code> · 前端：<code>/html/CalmDaily.html</code></p>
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
        xhr.open("POST", <?= json_encode($parseLiveUrl, JSON_UNESCAPED_UNICODE) ?>, true);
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

      var topicNodesCache = {};

      function fetchTopicNodes(contId) {
        if (!topicNodesCache[contId]) {
          topicNodesCache[contId] = fetch("https://api.cyol.com/specialNews/details", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
              "cyol-client-type": "02",
              "cyol-token": "Ecmmu18epJdP89fIlvX"
            },
            body: JSON.stringify({ contId: Number(contId) })
          })
            .then(function (res) { return res.json(); })
            .then(function (json) {
              var list = (json && json.data && json.data.specialChildList) || [];
              return list
                .map(function (child) { return child.nodeInfo || {}; })
                .filter(function (node) { return node.nodeId; })
                .map(function (node) { return { id: String(node.nodeId), name: node.name || "" }; });
            })
            .catch(function () {
              delete topicNodesCache[contId];
              return [];
            });
        }
        return topicNodesCache[contId];
      }

      function loadNodeOptions(row) {
        var nodeSelect = row.querySelector("[data-nav-node]");
        var contInput = row.querySelector("[data-nav-cont]");
        if (!nodeSelect || !contInput) return;
        var contId = (contInput.value || "").replace(/\D/g, "");
        if (!contId) return;
        fetchTopicNodes(contId).then(function (nodes) {
          if (!nodes.length) return;
          var current = nodeSelect.value || nodeSelect.getAttribute("data-current") || "";
          nodeSelect.innerHTML = "";
          var none = document.createElement("option");
          none.value = "";
          none.textContent = "不定位（专题顶部）";
          nodeSelect.appendChild(none);
          var matched = false;
          nodes.forEach(function (node) {
            var opt = document.createElement("option");
            opt.value = node.id;
            opt.textContent = node.name + "（" + node.id + "）";
            if (node.id === current) {
              opt.selected = true;
              matched = true;
            }
            nodeSelect.appendChild(opt);
          });
          if (current && !matched) {
            var stale = document.createElement("option");
            stale.value = current;
            stale.textContent = "栏目 " + current + "（不在该专题中）";
            stale.selected = true;
            nodeSelect.appendChild(stale);
          }
        });
      }

      function syncNavRow(row) {
        var typeSelect = row.querySelector("[data-nav-type]");
        var idWrap = row.querySelector("[data-nav-id-wrap]");
        var linkWrap = row.querySelector("[data-nav-link-wrap]");
        var nodeWrap = row.querySelector("[data-nav-node-wrap]");
        if (!typeSelect || !idWrap || !linkWrap) return;
        var isLink = typeSelect.value === "6";
        if (isLink) {
          idWrap.setAttribute("hidden", "hidden");
          linkWrap.removeAttribute("hidden");
        } else {
          linkWrap.setAttribute("hidden", "hidden");
          idWrap.removeAttribute("hidden");
        }
        if (nodeWrap) {
          if (typeSelect.value === "9") {
            nodeWrap.removeAttribute("hidden");
            loadNodeOptions(row);
          } else {
            nodeWrap.setAttribute("hidden", "hidden");
          }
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

        var contInput = row.querySelector("[data-nav-cont]");
        if (contInput) {
          contInput.addEventListener("change", function () {
            var nodeSelect = row.querySelector("[data-nav-node]");
            if (nodeSelect) {
              nodeSelect.value = "";
              nodeSelect.setAttribute("data-current", "");
            }
            syncNavRow(row);
          });
        }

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
            alert(<?= json_encode($uploadsEnabled ? '新增按钮需要上传图标。' : $uploadDisabledMessage, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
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

<?php
/** @var string $error */
/** @var string $csrfToken */
/** @var string $loginUrl */
/** @var string $assetsCss */
/** @var callable $e */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>CalmDaily 后台登录</title>
  <link rel="stylesheet" href="<?= $e($assetsCss) ?>" />
</head>
<body>
  <main class="auth-card">
    <p class="admin-hero__eyebrow">CalmDaily</p>
    <h1>舒压日报后台</h1>
    <p class="hint">默认账号 admin / changeme 或 zhangliyou / changeme，登录后请尽快修改密码。</p>
    <?php if ($error !== ''): ?>
      <p class="error"><?= $e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($loginUrl) ?>" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>" />
      <label>
        用户名
        <input type="text" name="username" required maxlength="32" />
      </label>
      <label>
        密码
        <input type="password" name="password" required maxlength="128" />
      </label>
      <div class="btn-row">
        <button type="submit" class="primary-button">登录后台</button>
      </div>
    </form>
  </main>
</body>
</html>

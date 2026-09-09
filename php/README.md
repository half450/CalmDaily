# CalmDaily PHP 后台

目标环境与 [AITop10](https://github.com/) 一致：**PHP 5.4+ / MySQL 5.7 / mysqli**，无 Composer 依赖。

## 目录

```
php/
  admin/          # 后台登录与配置页（Session + CSRF）
  api/site.php    # 前端公开配置 JSON（无需登录；勿用 config.php，易被拦截）
  lib/            # Db / Auth / 校验 / 配置读写（禁止直访）
  db.php          # 测试机 mysqli 连接（与 AITop10 共用 ai_daily）
  config.sample.php
  tools/          # 建表、生成密码哈希（仅 CLI）
html/
  CalmDaily.html  # H5 页面（启动时拉取 api/site.php）
  assets/         # 静态资源；导航图标上传到 assets/nav-uploads/
跳转测试.html     # 原生 App 跳转测试页
sql/
  create_tables.sql # 建表
  insert_users.sql  # 用户 + 直播/导航/瀑布流默认数据
```

## 部署步骤（202 测试机）

1. 将本仓库放到站点目录（例如 `circle/`），保证 `html/` 与 `php/` 同级。
2. 确认 `php/db.php` 指向 `ai_daily`（生产由 `weixin/db.php` 提供 `$mysqli`）。
3. 初始化表与数据：
   ```bash
   php php/tools/install_schema.php
   ```
   或分步执行：
   ```bash
   mysql -u... ai_daily < sql/create_tables.sql
   mysql -u... ai_daily < sql/insert_users.sql
   ```
4. 默认账号：`admin` / `changeme`，以及 `zhangliyou` / `changeme` — **登录后立即改密**。
5. 后台地址：`/php/admin/`  
   前端地址：`/html/CalmDaily.html`  
   配置接口：`/php/api/site.php`

可选：复制 `config.sample.php` 为 `config.local.php` 调整会话名与登录锁定。

## 可配置项

| 模块 | 字段 |
|------|------|
| 直播 | 是否显示、稿件 contId、forwardType、m3u8 流地址、标题、封面 |
| 导航按钮 | 名称、图标、是否跳转、forwardType、contId / 外链 |
| 瀑布流 | 是否显示稿件时间、专题 contIds |

前端 `html/CalmDaily.html` 通过 `fetch("../php/api/site.php")` 覆盖本地默认配置。

## 安全说明

- 后台：Session 登录、登录失败锁定、CSRF Token、`HttpOnly` Cookie、登录后 `session_regenerate_id`
- 写库：mysqli 预处理；`forwardType` / `contId` / URL 白名单与格式校验
- 上传：仅 PNG/JPG/GIF，≤500KB，`getimagesize` 校验；上传目录禁止执行脚本
- `php/lib`、`php/data` 通过 `.htaccess` 拒绝直访
- 密码：bcrypt（PHP 5.5+ 用 `password_*`，5.4 用 `crypt` 兼容）

## 生成新密码哈希

```bash
php php/tools/hash_password.php '你的新密码'
```

将输出写入 `calmdaily_admin_user.password_hash`，或直接在后台「修改密码」。

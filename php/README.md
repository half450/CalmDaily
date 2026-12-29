# CalmDaily PHP 后台

目标环境：**PHP 8.4 + MySQL 5.7/8 + mysqli**，基于 **Composer + Slim 4**（路由 / 中间件 / PHP-DI）。

## 目录

```
php/
  public/           # Web 唯一入口（index.php）与后台 CSS
  config/           # settings / dependencies / routes
  src/              # Controller / Service / Middleware / Database
  templates/admin/  # 后台 PHP 视图
  bin/              # CLI：建表、生成密码哈希
  db.php            # 测试机/本地数据库连接（生产用 ../../weixin/db.php）
  .env.example      # 复制为 .env（不含数据库账号）
html/
  CalmDaily.html    # H5（启动时拉取 php/public/index.php?Controller=api&action=site）
  assets/           # 静态资源；导航图标上传到 assets/nav-uploads/
跳转测试.html
sql/
  init.sql          # 建表 + 初始数据（一键初始化）
```

## 路由

入口统一为 `php/public/index.php`，用 GET 参数区分接口，不依赖伪静态转发。

| Method | 地址 | 说明 |
|--------|------|------|
| GET | `/php/public/index.php?Controller=api&action=site` | 前端公开配置 JSON（无需登录） |
| GET | `/php/public/index.php?Controller=api&action=interest` | 按 userId / clientId 返回栏目兴趣分 |
| POST | `/php/public/index.php?Controller=api&action=interestClick` | 记录导航或稿件点击 |
| GET/POST | `/php/public/index.php?Controller=admin&action=login` | 后台登录 |
| GET/POST | `/php/public/index.php?Controller=admin&action=index` | 配置仪表盘 |
| POST | `/php/public/index.php?Controller=admin&action=parseLive` | 直播解析 AJAX |
| GET | `/php/public/index.php?Controller=admin&action=logout` | 登出 |

（以上路径相对站点挂载前缀；本地若 document root 为 `php/public`，则入口为 `/index.php?...`。）

## 部署步骤（202 测试机）

1. 将本仓库放到站点目录（目录名 `CalmDaily/`，与 AITop10 的 `api/` 同级），保证 `html/` 与 `php/` 同级。
2. 安装依赖：
   ```bash
   cd php && composer install --no-dev -o
   ```
3. 配置环境：
   ```bash
   cp .env.example .env
   ```
   数据库连接与 AITop10 相同，由运维维护的 `db.php` 提供全局 `$mysqli`，项目内不保存线上账号：
   - **生产**：`CalmDaily/../../weixin/db.php`（`CalmDaily/` 与 AITop10 的 `api/` 平级，两者用同一份 `weixin/db.php`；存在即优先使用）
   - **测试机 / 本地**：`php/db.php`（按机器修改账号密码）
4. 初始化表与数据：
   ```bash
   php bin/install_schema.php
   ```
   或：
   ```bash
   mysql -u... -p ai_daily < ../sql/init.sql
   ```
5. 默认账号：`admin` / `changeme`，以及 `zhangliyou` / `changeme` — **登录后立即改密**。
6. 网关只需能执行 PHP 8.4+，并允许访问真实文件 `/CalmDaily/php/public/index.php`。`/CalmDaily/html/` 为纯静态。`src/`、`config/`、`templates/`、`vendor/`、`.env`、`db.php` 仍应禁止外网访问。
7. 地址：
   - 后台：`/CalmDaily/php/public/index.php?Controller=admin&action=login`
   - 前端：`/CalmDaily/html/CalmDaily.html`
   - 配置接口：`/CalmDaily/php/public/index.php?Controller=api&action=site`

可选：在 `.env` 设置 `APP_BASE_PATH=/CalmDaily/php`（当自动检测基路径不准时）。

## 可配置项

| 模块 | 字段 |
|------|------|
| 直播 | 是否显示、稿件 contId、forwardType、m3u8 流地址、标题、封面 |
| 导航按钮 | 名称、图标、是否跳转、forwardType、contId / 外链 |
| 瀑布流 | 是否显示稿件时间、是否开启个性推荐；稿件来自导航里的专题按钮 |
| 个性推荐 | 个性化推荐用户数、整体爱好、用户爱好；按导航专题统计，名称用按钮名称 |

前端 `html/CalmDaily.html` 通过 `fetch("../php/public/index.php?Controller=api&action=site")` 覆盖本地默认配置。

## 安全说明

- 后台：Session 登录、登录失败锁定、CSRF、`HttpOnly` + `SameSite=Lax` Cookie、登录后 `session_regenerate_id`
- 写库：mysqli 预处理；`forwardType` / `contId` / URL 白名单与格式校验
- 上传：**当前已因安全原因暂时关闭**（`UploadService::ENABLED = false`，后台提示「图片上传功能已暂时关闭」）。重新开放时改为 `true`；开放后仅 PNG/JPG/GIF，≤500KB，`getimagesize` 校验；上传目录禁止执行脚本
- `src/`、`config/`、`templates/`、`vendor/`、`bin/`、`.env` 禁止 Web 直访
- 密码：`password_hash` / `password_verify`（`PASSWORD_DEFAULT`）

## 本地开发

```bash
cd php
cp .env.example .env
composer install
composer start
# 访问 http://127.0.0.1:8080/index.php?Controller=api&action=site
# 与 http://127.0.0.1:8080/index.php?Controller=admin&action=login
```

## 生成新密码哈希

```bash
php bin/hash_password.php '你的新密码'
```

将输出写入 `calmdaily_admin_user.password_hash`，或直接在后台「修改密码」。

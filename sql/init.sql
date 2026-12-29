-- =============================================================================
-- CalmDaily 舒压日报 — 数据库初始化（建表 + 初始数据）
-- 库：ai_daily（与 AITop10 共用，仅重建 calmdaily_ 前缀表）
-- 用法：mysql -u用户名 -p ai_daily < sql/init.sql
--   或：cd php && php bin/install_schema.php
-- 默认后台账号：admin / changeme、zhangliyou / changeme（上线后请立即改密）
-- =============================================================================

/*!40101 SET NAMES utf8mb4 */;

USE `ai_daily`;

-- -----------------------------------------------------------------------------
-- 1. 建表
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS `calmdaily_admin_user`;
CREATE TABLE `calmdaily_admin_user` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '登录名',
  `password_hash` varchar(255) NOT NULL COMMENT 'bcrypt 密码哈希',
  `status` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 启用，0 禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 后台用户';

DROP TABLE IF EXISTS `calmdaily_live`;
CREATE TABLE `calmdaily_live` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `enabled` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 显示直播区块',
  `cont_id` varchar(32) NOT NULL DEFAULT '',
  `forward_type` varchar(8) NOT NULL DEFAULT '8',
  `stream_url` varchar(500) NOT NULL DEFAULT '',
  `title` varchar(120) NOT NULL DEFAULT '',
  `poster` varchar(500) NOT NULL DEFAULT '',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 直播配置';

DROP TABLE IF EXISTS `calmdaily_nav_button`;
CREATE TABLE `calmdaily_nav_button` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `img` varchar(200) NOT NULL DEFAULT '',
  `alt` varchar(40) NOT NULL DEFAULT '',
  `jump_enabled` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 前端显示，0 隐藏',
  `forward_type` varchar(8) DEFAULT NULL,
  `cont_id` varchar(32) DEFAULT NULL,
  `link_url` varchar(500) DEFAULT NULL,
  `node_id` varchar(32) DEFAULT NULL COMMENT '专题内定位的栏目 nodeId，仅专题类型使用',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 导航按钮';

DROP TABLE IF EXISTS `calmdaily_waterfall`;
CREATE TABLE `calmdaily_waterfall` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `show_time` tinyint(4) NOT NULL DEFAULT 0 COMMENT '1 显示稿件时间',
  `cont_ids` varchar(500) NOT NULL DEFAULT '' COMMENT '专题 ID，逗号分隔',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 瀑布流配置';

DROP TABLE IF EXISTS `calmdaily_recommend`;
CREATE TABLE `calmdaily_recommend` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `enabled` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 开启个性推荐',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 个性推荐开关';

DROP TABLE IF EXISTS `calmdaily_interest_event`;
CREATE TABLE `calmdaily_interest_event` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` varchar(64) NOT NULL DEFAULT '' COMMENT '中青 App 用户 ID，未登录为空',
  `client_id` varchar(64) NOT NULL DEFAULT '' COMMENT '本地设备 ID',
  `node_id` int(10) unsigned NOT NULL COMMENT '专题子栏目 nodeId',
  `source` enum('nav','article') NOT NULL COMMENT 'nav 点击按钮，article 点击稿件',
  `cont_id` bigint(20) unsigned DEFAULT NULL COMMENT '稿件 contId',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_created` (`user_id`, `created_at`),
  KEY `idx_client_created` (`client_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 用户兴趣点击';

-- -----------------------------------------------------------------------------
-- 2. 初始数据
-- -----------------------------------------------------------------------------

-- 后台用户（默认密码均为 changeme）
INSERT INTO `calmdaily_admin_user` (`username`, `password_hash`, `status`) VALUES
  ('admin', '$2y$10$NNDwgT2R42Ub9jMuXUaPFue.VwBP8sBIRV8vEX2N8fk/1gzLCjxRu', 1),
  ('zhangliyou', '$2y$10$NNDwgT2R42Ub9jMuXUaPFue.VwBP8sBIRV8vEX2N8fk/1gzLCjxRu', 1);

-- 直播默认配置
INSERT INTO `calmdaily_live` (`id`, `enabled`, `cont_id`, `forward_type`, `stream_url`, `title`, `poster`) VALUES
  (1, 1, '1458876', '8', 'https://css.cyol.com/zqh/1458876.m3u8', '“青年舒压艺术空间”慢直播', 'https://prod-cyolcos-1409912444.cos.ap-beijing.myqcloud.com/image/20260902/1788311233408.JPEG?imageMogr2/thumbnail/1000x/ignore-error/1');

-- 九宫格导航按钮（专题入口；瀑布流跟这些专题按钮走）
INSERT INTO `calmdaily_nav_button` (`sort_order`, `img`, `alt`, `jump_enabled`, `forward_type`, `cont_id`, `link_url`, `node_id`) VALUES
  (1, 'assets/button1_video.png', '舒压视频', 1, '9', '1553621', NULL, NULL),
  (2, 'assets/button2_art.png', '舒压艺术', 1, '9', '1553540', NULL, NULL),
  (3, 'assets/button3_community.png', '舒压社群', 1, '54', '19', NULL, NULL),
  (4, 'assets/button4_live.png', '舒压直播', 1, '9', '1553720', NULL, NULL),
  (5, 'assets/button5_music.png', '舒压音乐', 1, '9', '1553708', NULL, NULL),
  (6, 'assets/button6_poem.png', '舒压诗歌', 1, '9', '1553712', NULL, NULL),
  (7, 'assets/button7_news.png', '中青健闻', 1, '9', '1553425', NULL, NULL),
  (8, 'assets/button8_mental.png', '心理健康', 1, '6', NULL, 'https://news.youth.cn/zt/wrxlzzcz/', NULL),
  (9, 'assets/button9_course.png', '专家课程', 1, '9', '1554298', NULL, NULL);

-- 瀑布流默认配置（导航专题按钮；接口实际按当前可见专题按钮汇总）
INSERT INTO `calmdaily_waterfall` (`id`, `show_time`, `cont_ids`) VALUES
  (1, 0, '1553621,1553540,1553720,1553708,1553712,1553425,1554298');

-- 个性推荐默认开启
INSERT INTO `calmdaily_recommend` (`id`, `enabled`) VALUES
  (1, 1);

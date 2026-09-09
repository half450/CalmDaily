-- =============================================================================
-- CalmDaily 舒压日报 — 建表
-- 库：ai_daily（与 AITop10 共用）
-- 表前缀：calmdaily_
-- =============================================================================

/*!40101 SET NAMES utf8mb4 */;

USE `ai_daily`;

CREATE TABLE IF NOT EXISTS `calmdaily_admin_user` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '登录名',
  `password_hash` varchar(255) NOT NULL COMMENT 'bcrypt 密码哈希',
  `status` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 启用，0 禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 后台用户';

CREATE TABLE IF NOT EXISTS `calmdaily_live` (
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

CREATE TABLE IF NOT EXISTS `calmdaily_nav_button` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `img` varchar(200) NOT NULL DEFAULT '',
  `alt` varchar(40) NOT NULL DEFAULT '',
  `jump_enabled` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1 前端显示，0 隐藏',
  `forward_type` varchar(8) DEFAULT NULL,
  `cont_id` varchar(32) DEFAULT NULL,
  `link_url` varchar(500) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 导航按钮';

CREATE TABLE IF NOT EXISTS `calmdaily_waterfall` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `show_time` tinyint(4) NOT NULL DEFAULT 0 COMMENT '1 显示稿件时间',
  `cont_ids` varchar(500) NOT NULL DEFAULT '' COMMENT '专题 ID，逗号分隔',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CalmDaily 瀑布流配置';

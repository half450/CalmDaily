-- =============================================================================
-- CalmDaily 初始化数据
-- 依赖：先执行 create_tables.sql
-- 内容：
--   1. 后台用户 admin、zhangliyou（张力友），密码均为 changeme
--   2. 直播 / 导航 / 瀑布流默认配置
-- =============================================================================

/*!40101 SET NAMES utf8mb4 */;

USE `ai_daily`;

-- bcrypt(changeme)
SET @pwd := '$2y$10$NNDwgT2R42Ub9jMuXUaPFue.VwBP8sBIRV8vEX2N8fk/1gzLCjxRu';

INSERT INTO `calmdaily_admin_user` (`username`, `password_hash`, `status`)
SELECT 'admin', @pwd, 1
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `calmdaily_admin_user` WHERE `username` = 'admin' LIMIT 1
);

INSERT INTO `calmdaily_admin_user` (`username`, `password_hash`, `status`)
SELECT 'zhangliyou', @pwd, 1
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `calmdaily_admin_user` WHERE `username` = 'zhangliyou' LIMIT 1
);

INSERT INTO `calmdaily_live` (`id`, `enabled`, `cont_id`, `forward_type`, `stream_url`, `title`, `poster`)
SELECT 1, 1, '1458876', '8', 'https://css.cyol.com/zqh/1458876.m3u8', '“青年舒压艺术空间”慢直播',
  'https://prod-cyolcos-1409912444.cos.ap-beijing.myqcloud.com/image/20260902/1788311233408.JPEG?imageMogr2/thumbnail/1000x/ignore-error/1'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calmdaily_live` WHERE `id` = 1 LIMIT 1);

INSERT INTO `calmdaily_waterfall` (`id`, `show_time`, `cont_ids`)
SELECT 1, 0, '168540,265762,265746'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calmdaily_waterfall` WHERE `id` = 1 LIMIT 1);

INSERT INTO `calmdaily_nav_button` (`sort_order`, `img`, `alt`, `jump_enabled`, `forward_type`, `cont_id`, `link_url`)
SELECT t.sort_order, t.img, t.alt, t.jump_enabled, t.forward_type, t.cont_id, t.link_url
FROM (
  SELECT 1 AS sort_order, 'assets/gaishanshimian.png' AS img, '改善睡眠' AS alt, 1 AS jump_enabled, '54' AS forward_type, '5' AS cont_id, NULL AS link_url
  UNION ALL SELECT 2, 'assets/yundongjianshen.png', '运动健身', 1, '9', '168540', NULL
  UNION ALL SELECT 3, 'assets/zhuanjiakecheng.png', '专家课程', 1, '6', NULL, 'https://news.youth.cn/zt/wrxlzzcz/'
  UNION ALL SELECT 4, 'assets/shuyazixun.png', '舒压咨询', 1, NULL, NULL, NULL
  UNION ALL SELECT 5, 'assets/yishengkepu.png', '医生科普', 1, NULL, NULL, NULL
  UNION ALL SELECT 6, 'assets/xueyezhichang.png', '学业职场', 1, NULL, NULL, NULL
  UNION ALL SELECT 7, 'assets/jiatingshejiao.png', '家庭社交', 1, NULL, NULL, NULL
  UNION ALL SELECT 8, 'assets/xinlijiankang.png', '心理健康', 1, NULL, NULL, NULL
  UNION ALL SELECT 9, 'assets/kexuejianzhong.png', '科学减重', 1, NULL, NULL, NULL
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `calmdaily_nav_button` LIMIT 1);

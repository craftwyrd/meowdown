<?php
/**
 * Meowdown 主题入口
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEOWDOWN_VERSION', '1.1.0' );
define( 'MEOWDOWN_DIR', get_template_directory() );
define( 'MEOWDOWN_URI', get_template_directory_uri() );

require MEOWDOWN_DIR . '/inc/setup.php';        // 主题支持、菜单、资源加载
require MEOWDOWN_DIR . '/inc/customizer.php';   // 外观 → 自定义 里的主题设置
require MEOWDOWN_DIR . '/inc/icons.php';        // 内联 SVG 图标
require MEOWDOWN_DIR . '/inc/template-tags.php';// 模板辅助函数
require MEOWDOWN_DIR . '/inc/content.php';      // 正文处理：Markdown 兼容、标题锚点、提示块
require MEOWDOWN_DIR . '/inc/markdown.php';     // 整页 Markdown 编辑器、组件输出（隐藏内容、图标）
require MEOWDOWN_DIR . '/inc/stats.php';        // 阅读数、点赞
require MEOWDOWN_DIR . '/inc/migrate.php';      // 从原 lolimeow 主题迁移阅读数、点赞数
require MEOWDOWN_DIR . '/inc/comments.php';     // 评论列表与表单
require MEOWDOWN_DIR . '/inc/menus.php';        // 导航与站点跳板菜单
require MEOWDOWN_DIR . '/inc/admin/login.php';  // 登录页样式
require MEOWDOWN_DIR . '/inc/admin/admin.php';  // 后台配色、仪表盘概览、文章列表阅读数

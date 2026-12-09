<?php
/**
 * Meowdown 主题入口
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEOWDOWN_VERSION', '1.0.0' );
define( 'MEOWDOWN_DIR', get_template_directory() );
define( 'MEOWDOWN_URI', get_template_directory_uri() );

require MEOWDOWN_DIR . '/inc/setup.php';        // 主题支持、菜单、资源加载
require MEOWDOWN_DIR . '/inc/customizer.php';   // 外观 → 自定义 里的主题设置
require MEOWDOWN_DIR . '/inc/icons.php';        // 内联 SVG 图标
require MEOWDOWN_DIR . '/inc/template-tags.php';// 模板辅助函数
require MEOWDOWN_DIR . '/inc/content.php';      // 正文处理：Markdown 兼容、标题锚点、短代码
require MEOWDOWN_DIR . '/inc/stats.php';        // 阅读数、点赞
require MEOWDOWN_DIR . '/inc/comments.php';     // 评论列表与表单
require MEOWDOWN_DIR . '/inc/menus.php';        // 导航与站点跳板菜单

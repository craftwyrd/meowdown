<?php
/**
 * WordPress Playground 预览用：1.1 版样式检查的演示数据（只在本地预览环境运行）
 * 横幅用博客正在用的那张图，另建几篇带分类、标签、阅读数的文章
 */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/taxonomy.php'; // wp_create_category
wp_set_current_user( 1 );

set_theme_mod( 'meowdown_banner_image', 'https://blog.drivod.top/wp-content/uploads/2026/01/%E9%AD%94%E5%8D%A1%E5%B0%91%E5%A5%B3%E6%A8%B1-%E7%BE%8E%E5%B0%91%E5%A5%B3-%E5%BA%8A-%E6%89%8B%E6%9C%BA-%E7%99%BD%E8%89%B2%E8%A2%9C%E5%AD%90-4k%E5%8A%A8%E6%BC%AB%E5%A3%81%E7%BA%B8_%E5%BD%BC%E5%B2%B8%E5%9B%BE%E7%BD%91-scaled.jpg' );
set_theme_mod( 'meowdown_banner_zoom', 152 );
set_theme_mod( 'meowdown_banner_pos_x', 100 );
set_theme_mod( 'meowdown_banner_pos_y', 55 );
set_theme_mod( 'meowdown_profile_bio', '写代码，也写生活。' );
set_theme_mod( 'meowdown_social_github', 'https://github.com/' );

if ( get_page_by_path( 'v11-demo-1', OBJECT, 'post' ) ) {
	return;
}

$posts = array(
	array( 'WebRTC 低延迟直播：从 WHEP 到 NATMap 打洞', '折腾', array( 'WebRTC', 'SRS' ), 864, '家里宽带没有公网 IP，怎么让朋友顺畅看直播？记录 SRS + WHEP + NATMap 的整套折腾过程。' ),
	array( 'Docker 配置国内镜像加速源', '运维', array( 'Docker', 'Linux' ), 2310, '默认源拉镜像太慢，换成国内镜像后速度明显提升。这里整理了 daemon.json 的写法和几个常用源。' ),
	array( 'CSS 小技巧：用 radial-gradient 画波浪花边', '前端', array( 'CSS' ), 540, '不用图片，一行 background 就能画出波浪边，还能跟着暗色模式变色。' ),
);
foreach ( $posts as $i => list( $title, $cat, $tags, $views, $text ) ) {
	$cat_id = wp_create_category( $cat );
	$id     = wp_insert_post( array(
		'post_title'    => $title,
		'post_name'     => 'v11-demo-' . ( $i + 1 ),
		'post_content'  => "<p>{$text}</p><h2>第一节</h2><p>正文内容。</p><h2>第二节</h2><p>正文内容。</p>",
		'post_status'   => 'publish',
		'post_category' => array( $cat_id ),
		'tags_input'    => $tags,
		'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( $i + 1 ) * 5 * DAY_IN_SECONDS ),
	) );
	update_post_meta( $id, 'meowdown_views', $views );
}
$demo = get_page_by_path( 'meowdown-demo', OBJECT, 'post' );
if ( $demo ) {
	update_post_meta( $demo->ID, 'meowdown_views', 1200 );
	stick_post( $demo->ID );
}

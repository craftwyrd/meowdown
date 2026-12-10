<?php
/**
 * 登录页（wp-login.php）：换成主题的配色与 Logo
 * 开关在 外观 → 自定义 → Meowdown 主题设置 → 后台与登录
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 登录页 Logo 图片：站点 Logo → 博主头像 → 站点图标；都没有返回空字符串（用内置爱心）
 */
function meowdown_login_logo_url() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$url = wp_get_attachment_image_url( $logo_id, 'medium' );
		if ( $url ) {
			return $url;
		}
	}
	$avatar = meowdown_opt( 'profile_avatar' );
	if ( $avatar ) {
		return $avatar;
	}
	return (string) get_site_icon_url( 160 );
}

add_action( 'login_enqueue_scripts', function () {
	if ( ! meowdown_opt( 'login_style' ) ) {
		return;
	}
	wp_enqueue_style( 'meowdown-login', MEOWDOWN_URI . '/assets/css/login.css', array( 'login' ), MEOWDOWN_VERSION );

	$css  = '';
	$logo = meowdown_login_logo_url();
	if ( $logo ) {
		$css .= sprintf( '.login h1 a::before{background-image:url("%s");background-color:transparent;}', esc_url( $logo ) );
	}
	$bg = meowdown_opt( 'login_bg' );
	if ( $bg ) {
		$css .= sprintf( 'body.login{background-image:linear-gradient(rgb(250 248 249 / .55),rgb(250 248 249 / .55)),url("%s");background-size:cover;background-position:center;background-attachment:fixed;}', esc_url( $bg ) );
		$css .= sprintf( '@media (prefers-color-scheme: dark){body.login{background-image:linear-gradient(rgb(22 19 26 / .6),rgb(22 19 26 / .6)),url("%s");}}', esc_url( $bg ) );
	}
	if ( $css ) {
		wp_add_inline_style( 'meowdown-login', $css );
	}
} );

// Logo 链接回本站首页，文字显示站点名（默认是 WordPress.org）
add_filter( 'login_headerurl', function ( $url ) {
	return meowdown_opt( 'login_style' ) ? home_url( '/' ) : $url;
} );
add_filter( 'login_headertext', function ( $text ) {
	return meowdown_opt( 'login_style' ) ? get_bloginfo( 'name' ) : $text;
} );

// 浏览器标签页标题：「登录 ‹ 站点名」后面不再带「— WordPress」
add_filter( 'login_title', function ( $title ) {
	if ( ! meowdown_opt( 'login_style' ) ) {
		return $title;
	}
	return preg_replace( '/\s*(&#8212;|—)\s*WordPress\s*$/u', '', $title );
} );

// 登录页也用主题的站点图标兜底
add_action( 'login_head', function () {
	if ( meowdown_opt( 'login_style' ) && ! has_site_icon() ) {
		echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\'%3E%3Cpath fill=\'%23D9548C\' d=\'M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.6 4.5c2.1 0 3.6 1.2 5.4 3.2 1.8-2 3.3-3.2 5.4-3.2 3.6 0 5.7 3.8 4.2 7.3C19.5 16.4 12 21 12 21z\'/%3E%3C/svg%3E">' . "\n";
	}
} );

<?php
/**
 * 阅读数与点赞（存在文章 meta 里）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function meowdown_views( $post_id = 0 ) {
	return (int) get_post_meta( $post_id ? $post_id : get_the_ID(), 'meowdown_views', true );
}

function meowdown_likes( $post_id = 0 ) {
	return (int) get_post_meta( $post_id ? $post_id : get_the_ID(), 'meowdown_likes', true );
}

/**
 * 阅读数：打开文章页时 +1（不统计已登录的编辑者和明显的爬虫）
 */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'post' ) || is_preview() || current_user_can( 'edit_posts' ) ) {
		return;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
	if ( '' === $ua || preg_match( '/bot|spider|crawl|slurp|curl|wget|python|headless/', $ua ) ) {
		return;
	}
	$id = get_queried_object_id();
	update_post_meta( $id, 'meowdown_views', meowdown_views( $id ) + 1 );
} );

/**
 * 点赞 / 取消点赞。前端用 localStorage 记录是否已赞，服务端只做加减。
 */
function meowdown_ajax_like() {
	check_ajax_referer( 'meowdown', 'nonce' );
	$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$undo = ! empty( $_POST['undo'] );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		wp_send_json_error( null, 400 );
	}
	$likes = max( 0, meowdown_likes( $id ) + ( $undo ? -1 : 1 ) );
	update_post_meta( $id, 'meowdown_likes', $likes );
	wp_send_json_success( array( 'likes' => $likes ) );
}
add_action( 'wp_ajax_meowdown_like', 'meowdown_ajax_like' );
add_action( 'wp_ajax_nopriv_meowdown_like', 'meowdown_ajax_like' );

/** 后台文章列表显示阅读数 */
add_filter( 'manage_posts_columns', function ( $cols ) {
	$cols['meowdown_views'] = '阅读';
	return $cols;
} );
add_action( 'manage_posts_custom_column', function ( $col, $id ) {
	if ( 'meowdown_views' === $col ) {
		echo esc_html( meowdown_views( $id ) );
	}
}, 10, 2 );

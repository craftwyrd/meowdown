<?php
/**
 * 从原 lolimeow 主题迁移阅读数和点赞数
 *
 * lolimeow 把阅读数存在文章 meta「post_views_count」，点赞数存在「post_likes_count」；
 * Meowdown 用的是「meowdown_views」「meowdown_likes」。换主题后两边对不上，阅读数会从 0 重新计。
 *
 * 规则：
 * - 新旧相加（换主题后 Meowdown 自己计的数也保留）
 * - 每篇文章迁移后记一个标记（_meowdown_lolimeow_migrated），重复执行不会重复累加
 * - 旧字段原样保留，不删除
 * - 管理员进后台时自动执行一次，结果在后台顶部提示一次
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 旧字段 => 新字段 */
function meowdown_lolimeow_meta_map() {
	return array(
		'post_views_count' => 'meowdown_views',
		'post_likes_count' => 'meowdown_likes',
	);
}

/**
 * 执行迁移
 *
 * @return array{posts:int, views:int, likes:int} 迁移的文章数、累加的阅读数和点赞数
 */
function meowdown_migrate_lolimeow_stats() {
	global $wpdb;
	$flag   = '_meowdown_lolimeow_migrated';
	$result = array( 'posts' => 0, 'views' => 0, 'likes' => 0 );

	// 有旧数据、且还没迁移过的文章
	$old_keys = array_keys( meowdown_lolimeow_meta_map() );
	$post_ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm
		WHERE pm.meta_key IN (%s, %s)
		AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} f WHERE f.post_id = pm.post_id AND f.meta_key = %s )",
		$old_keys[0],
		$old_keys[1],
		$flag
	) );

	foreach ( array_map( 'intval', $post_ids ) as $post_id ) {
		foreach ( meowdown_lolimeow_meta_map() as $old_key => $new_key ) {
			// lolimeow 的值可能是空字符串或「12」这样的字符串；同一篇有多条时取最大的那条
			$values = get_post_meta( $post_id, $old_key, false );
			$old    = $values ? max( array_map( 'intval', $values ) ) : 0;
			if ( $old > 0 ) {
				update_post_meta( $post_id, $new_key, (int) get_post_meta( $post_id, $new_key, true ) + $old );
				$result[ 'meowdown_views' === $new_key ? 'views' : 'likes' ] += $old;
			}
		}
		update_post_meta( $post_id, $flag, time() );
		$result['posts']++;
	}
	return $result;
}

/**
 * 管理员进后台时执行一次；之后靠选项跳过，不再查询
 */
add_action( 'admin_init', function () {
	if ( get_option( 'meowdown_lolimeow_migrated' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$result = meowdown_migrate_lolimeow_stats();
	update_option( 'meowdown_lolimeow_migrated', array_merge( $result, array( 'time' => time() ) ), false );
	if ( $result['posts'] ) {
		set_transient( 'meowdown_lolimeow_migrated_notice', $result, DAY_IN_SECONDS );
	}
} );

add_action( 'admin_notices', function () {
	$result = get_transient( 'meowdown_lolimeow_migrated_notice' );
	if ( ! $result || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	delete_transient( 'meowdown_lolimeow_migrated_notice' );
	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html( sprintf(
			'Meowdown：已从原 lolimeow 主题迁移 %d 篇文章的数据，共 %s 次阅读、%s 个点赞（和换主题后新计的数相加；原来的字段保留未删除）。',
			$result['posts'],
			number_format_i18n( $result['views'] ),
			number_format_i18n( $result['likes'] )
		) )
	);
} );

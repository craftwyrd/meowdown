<?php
/**
 * WordPress Playground 本地测试：lolimeow 阅读数 / 点赞数迁移（inc/migrate.php）
 * ?step=setup 造数据并清掉迁移记录；?step=check 输出当前数值；?step=reset 只清掉「已迁移」选项（模拟选项丢失）
 */
require_once '/wordpress/wp-load.php';
header( 'Content-Type: text/plain; charset=utf-8' );

$a = get_page_by_path( 'v11-demo-1', OBJECT, 'post' );
$b = get_page_by_path( 'v11-demo-3', OBJECT, 'post' );
$c = get_page_by_path( 'meowdown-demo', OBJECT, 'post' );
$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : 'check';

if ( 'setup' === $step ) {
	delete_option( 'meowdown_lolimeow_migrated' );
	delete_transient( 'meowdown_lolimeow_migrated_notice' );
	delete_post_meta_by_key( '_meowdown_lolimeow_migrated' );
	delete_post_meta_by_key( 'post_views_count' );
	delete_post_meta_by_key( 'post_likes_count' );
	// A：换主题后已计 864，旧主题 100 → 应为 964
	update_post_meta( $a->ID, 'meowdown_views', 864 );
	update_post_meta( $a->ID, 'post_views_count', '100' );
	// B：只有旧数据 50 → 应为 50
	delete_post_meta( $b->ID, 'meowdown_views' );
	update_post_meta( $b->ID, 'post_views_count', '50' );
	// C：阅读旧值为空字符串（lolimeow 会这样存）→ 阅读不变 1200；点赞 2 + 7 → 9
	update_post_meta( $c->ID, 'meowdown_views', 1200 );
	update_post_meta( $c->ID, 'post_views_count', '' );
	update_post_meta( $c->ID, 'meowdown_likes', 2 );
	update_post_meta( $c->ID, 'post_likes_count', '7' );
	echo "setup ok\n";
}
if ( 'reset' === $step ) {
	delete_option( 'meowdown_lolimeow_migrated' );
	echo "reset ok\n";
}
foreach ( array( 'A' => $a, 'B' => $b, 'C' => $c ) as $name => $p ) {
	printf( "%s views=%s likes=%s flag=%s\n", $name, get_post_meta( $p->ID, 'meowdown_views', true ), get_post_meta( $p->ID, 'meowdown_likes', true ), get_post_meta( $p->ID, '_meowdown_lolimeow_migrated', true ) ? 'yes' : 'no' );
}
echo 'option=' . wp_json_encode( get_option( 'meowdown_lolimeow_migrated' ) ) . "\n";

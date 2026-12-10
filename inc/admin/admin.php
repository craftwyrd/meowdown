<?php
/**
 * 后台界面：Meowdown 配色方案、仪表盘「博客概览」、文章列表阅读数列、页脚文字
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 后台配色方案：个人资料 → 管理界面配色方案 里可选「Meowdown」
 */
add_action( 'admin_init', function () {
	wp_admin_css_color(
		'meowdown',
		'Meowdown',
		MEOWDOWN_URI . '/assets/css/admin-colors.css?mdv=' . MEOWDOWN_VERSION, // ver 会被 WordPress 换成自己的版本号
		array( '#241d2a', '#352c3c', '#d9548c', '#f6c9dc' ),
		array(
			'base'    => '#a99db2',
			'focus'   => '#f59cc0',
			'current' => '#ffffff',
		)
	);
} );

/**
 * 没自己改过配色的用户（值为空或 WordPress 默认的 fresh / modern）默认用 Meowdown。
 * 想用回 WordPress 配色的人可以在个人资料里选「浅色」「午夜」等其他方案，或在主题设置里关掉这个默认值。
 */
add_filter( 'get_user_option_admin_color', function ( $color ) {
	// WordPress 7 起新用户的默认方案叫 modern，之前是 fresh
	if ( in_array( (string) $color, array( '', 'fresh', 'modern' ), true ) && meowdown_opt( 'admin_scheme' ) ) {
		return 'meowdown';
	}
	return $color;
} );

/**
 * 区块编辑器的主题色跟着配色方案走（WordPress 只给自带方案设置了这些变量）
 */
add_action( 'admin_head', function () {
	if ( 'meowdown' !== get_user_option( 'admin_color' ) ) {
		return;
	}
	$vars = array(
		// WordPress 6.x 的主题色变量
		'--wp-admin-theme-color'                                => '#d9548c',
		'--wp-admin-theme-color--rgb'                           => '217,84,140',
		'--wp-admin-theme-color-darker-10'                      => '#c93f7a',
		'--wp-admin-theme-color-darker-10--rgb'                 => '201,63,122',
		'--wp-admin-theme-color-darker-20'                      => '#b8366f',
		'--wp-admin-theme-color-darker-20--rgb'                 => '184,54,111',
		// WordPress 7 设计系统（--wpds-*）里的品牌色
		'--wpds-color-background-interactive-brand-strong'        => '#d9548c',
		'--wpds-color-background-interactive-brand-strong-active' => '#b8366f',
		'--wpds-color-foreground-interactive-brand-strong'        => '#ffffff',
		'--wpds-color-foreground-interactive-brand-strong-active' => '#ffffff',
		'--wpds-color-background-interactive-brand-weak-active'   => '#fdeef4',
		'--wpds-color-foreground-interactive-brand'               => '#b8366f',
		'--wpds-color-foreground-interactive-brand-active'        => '#9e2b5d',
		'--wpds-color-background-thumb-brand'                     => '#d9548c',
		'--wpds-color-background-thumb-brand-active'              => '#d9548c',
		'--wpds-color-stroke-interactive-brand'                   => '#d9548c',
		'--wpds-color-stroke-interactive-brand-active'            => '#b8366f',
		'--wpds-color-stroke-surface-brand'                       => '#f6c9dc',
		'--wpds-color-stroke-surface-brand-strong'                => '#d9548c',
		'--wpds-color-background-surface-brand'                   => '#fdf3f7',
	);
	$css = '';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ' !important;';
	}
	// 新版编辑器把这些变量写在 html 和根容器的行内样式里，需要 !important 才能盖过
	echo '<style id="meowdown-admin-theme">html,body.admin-color-meowdown,[data-wpds-root-provider]{' . $css . '}</style>' . "\n";
} );

/** 后台左下角文字 */
add_filter( 'admin_footer_text', function () {
	return sprintf(
		'<span class="meowdown-footer">用 <a href="%s">Meowdown</a> 主题写作中 ♥</span>',
		esc_url( admin_url( 'customize.php?autofocus[panel]=meowdown' ) )
	);
} );

/* ───────── 仪表盘：博客概览 ───────── */

add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'meowdown_overview', 'Meowdown · 博客概览', 'meowdown_dashboard_overview' );

	// 放到第一列最上面
	global $wp_meta_boxes;
	$normal = $wp_meta_boxes['dashboard']['normal']['core'] ?? array();
	if ( isset( $normal['meowdown_overview'] ) ) {
		$mine = array( 'meowdown_overview' => $normal['meowdown_overview'] );
		unset( $normal['meowdown_overview'] );
		$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $mine, $normal ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'index.php' === $hook ) {
		wp_enqueue_style( 'meowdown-dashboard', MEOWDOWN_URI . '/assets/css/admin.css', array(), MEOWDOWN_VERSION );
	}
} );

/** 全站阅读数、点赞数合计（存在 postmeta 里），缓存 10 分钟 */
function meowdown_site_totals() {
	$totals = get_transient( 'meowdown_site_totals' );
	if ( is_array( $totals ) ) {
		return $totals;
	}
	global $wpdb;
	$sum    = function ( $key ) use ( $wpdb ) {
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT SUM(CAST(pm.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish'",
			$key
		) );
	};
	$totals = array(
		'views' => $sum( 'meowdown_views' ),
		'likes' => $sum( 'meowdown_likes' ),
	);
	set_transient( 'meowdown_site_totals', $totals, 10 * MINUTE_IN_SECONDS );
	return $totals;
}

function meowdown_dashboard_overview() {
	$posts    = wp_count_posts( 'post' );
	$comments = wp_count_comments();
	$totals   = meowdown_site_totals();
	$since    = meowdown_opt( 'since' );
	$days     = $since ? max( 1, (int) floor( ( time() - strtotime( $since ) ) / DAY_IN_SECONDS ) ) : 0;

	$stats = array(
		array( '已发布', (int) $posts->publish, admin_url( 'edit.php?post_status=publish&post_type=post' ) ),
		array( '草稿', (int) $posts->draft, admin_url( 'edit.php?post_status=draft&post_type=post' ) ),
		array( '待审评论', (int) $comments->moderated, admin_url( 'edit-comments.php?comment_status=moderated' ) ),
		array( '总阅读', $totals['views'], '' ),
		array( '总点赞', $totals['likes'], '' ),
	);
	if ( $days ) {
		$stats[] = array( '运行天数', $days, '' );
	}

	$top = get_posts( array(
		'post_type'        => 'post',
		'posts_per_page'   => 5,
		'meta_key'         => 'meowdown_views', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'orderby'          => 'meta_value_num',
		'order'            => 'DESC',
		'no_found_rows'    => true,
		'suppress_filters' => false,
	) );

	$drafts = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'draft',
		'posts_per_page' => 3,
		'author'         => get_current_user_id(),
		'orderby'        => 'modified',
		'no_found_rows'  => true,
	) );
	?>
	<div class="md-dash">
		<div class="md-dash-actions">
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">写文章</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=meowdown' ) ); ?>">主题设置</a>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">查看站点</a>
		</div>

		<ul class="md-dash-stats">
			<?php foreach ( $stats as list( $label, $num, $link ) ) : ?>
				<li>
					<?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>"><?php endif; ?>
					<b><?php echo esc_html( number_format_i18n( $num ) ); ?></b><span><?php echo esc_html( $label ); ?></span>
					<?php if ( $link ) : ?></a><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $drafts ) : ?>
			<h3 class="md-dash-title">继续写</h3>
			<ul class="md-dash-list">
				<?php foreach ( $drafts as $draft ) : ?>
					<li>
						<a href="<?php echo esc_url( get_edit_post_link( $draft ) ); ?>"><?php echo esc_html( get_the_title( $draft ) ? get_the_title( $draft ) : '（无标题）' ); ?></a>
						<span><?php echo esc_html( human_time_diff( get_post_modified_time( 'U', true, $draft ) ) . '前改过' ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $top ) : ?>
			<h3 class="md-dash-title">阅读最多</h3>
			<ol class="md-dash-list">
				<?php foreach ( $top as $item ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $item ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $item ) ); ?></a>
						<span><?php echo esc_html( number_format_i18n( meowdown_views( $item->ID ) ) ); ?> 阅读</span>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
	<?php
}

/* ───────── 文章列表：阅读 / 点赞列 ───────── */

add_filter( 'manage_post_posts_columns', function ( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'date' === $key ) {
			$out['meowdown_views'] = '阅读';
			$out['meowdown_likes'] = '点赞';
		}
		$out[ $key ] = $label;
	}
	return $out;
} );

add_action( 'manage_post_posts_custom_column', function ( $column, $post_id ) {
	if ( 'meowdown_views' === $column ) {
		echo esc_html( number_format_i18n( meowdown_views( $post_id ) ) );
	} elseif ( 'meowdown_likes' === $column ) {
		echo esc_html( number_format_i18n( meowdown_likes( $post_id ) ) );
	}
}, 10, 2 );

add_filter( 'manage_edit-post_sortable_columns', function ( $columns ) {
	$columns['meowdown_views'] = 'meowdown_views';
	$columns['meowdown_likes'] = 'meowdown_likes';
	return $columns;
} );

add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	$orderby = $query->get( 'orderby' );
	if ( in_array( $orderby, array( 'meowdown_views', 'meowdown_likes' ), true ) ) {
		// 没有这个字段的文章也要列出来，按 0 算
		$query->set( 'meta_query', array(
			'relation' => 'OR',
			'has'      => array( 'key' => $orderby, 'type' => 'NUMERIC' ),
			'none'     => array( 'key' => $orderby, 'compare' => 'NOT EXISTS' ),
		) );
		$query->set( 'orderby', array( 'has' => $query->get( 'order' ) ? $query->get( 'order' ) : 'DESC' ) );
	}
} );

add_action( 'admin_head-edit.php', function () {
	echo '<style>.fixed .column-meowdown_views,.fixed .column-meowdown_likes{width:64px;text-align:right}.fixed .column-meowdown_views a,.fixed .column-meowdown_likes a{justify-content:flex-end}</style>';
} );

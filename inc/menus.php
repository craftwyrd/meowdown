<?php
/**
 * 导航菜单与站点跳板
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 顶栏导航；未设置菜单时显示「首页 + 页面」
 */
function meowdown_primary_menu() {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'nav-list',
			'depth'          => 2,
		) );
		return;
	}
	echo '<ul class="nav-list">';
	printf( '<li class="%s"><a href="%s">首页</a></li>', ( is_front_page() || is_home() ) ? 'current-menu-item' : '', esc_url( home_url( '/' ) ) );
	wp_list_pages( array( 'title_li' => '', 'depth' => 1, 'number' => 6 ) );
	echo '</ul>';
}

/**
 * 「站点跳板」菜单的条目
 * 菜单项的 CSS 类里写 icon-video 等选择图标，描述作为副标题
 */
function meowdown_portal_items() {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['portal'] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations['portal'] );
	if ( ! $items ) {
		return array();
	}
	$out = array();
	foreach ( $items as $item ) {
		if ( $item->menu_item_parent ) {
			continue;
		}
		$icon = 'globe';
		foreach ( (array) $item->classes as $class ) {
			if ( 0 === strpos( $class, 'icon-' ) ) {
				$icon = substr( $class, 5 );
			}
		}
		$host = wp_parse_url( $item->url, PHP_URL_HOST );
		$out[] = array(
			'title'  => $item->title,
			'url'    => $item->url,
			'desc'   => $item->description ? $item->description : (string) $host,
			'icon'   => $icon,
			'tone'   => meowdown_tone( $item->title ),
			'target' => $item->target ? $item->target : ( $host && home_url() && false === strpos( home_url(), $host ) ? '_blank' : '' ),
		);
	}
	return $out;
}

/** 顶栏跳板：前 N 个直接显示，其余收进下拉 */
function meowdown_portal_nav() {
	$items = meowdown_portal_items();
	if ( ! $items ) {
		return;
	}
	$inline = array_slice( $items, 0, (int) meowdown_opt( 'portal_inline' ) );
	$rest   = array_slice( $items, count( $inline ) );

	echo '<span class="sep" aria-hidden="true"></span>';
	foreach ( $inline as $item ) {
		printf(
			'<a class="portal" href="%s"%s>%s%s</a>',
			esc_url( $item['url'] ),
			$item['target'] ? ' target="' . esc_attr( $item['target'] ) . '" rel="noopener"' : '',
			esc_html( $item['title'] ),
			meowdown_icon( 'ext', 11, 'ext' )
		);
	}
	if ( $rest ) {
		echo '<span class="more"><button class="portal" type="button" aria-haspopup="true" aria-expanded="false" data-more>站点' . meowdown_icon( 'chevron', 12 ) . '</button><span class="more-menu" role="menu">'; // phpcs:ignore
		foreach ( $rest as $item ) {
			meowdown_portal_link( $item, 'menuitem' );
		}
		echo '</span></span>';
	}
}

/** 单个站点条目（下拉菜单、侧栏共用） */
function meowdown_portal_link( $item, $role = '' ) {
	printf(
		'<a class="site" href="%s"%s%s><span class="ico %s">%s</span><span class="site-text"><b>%s</b><small>%s</small></span><span class="state">%s</span></a>',
		esc_url( $item['url'] ),
		$item['target'] ? ' target="' . esc_attr( $item['target'] ) . '" rel="noopener"' : '',
		$role ? ' role="' . esc_attr( $role ) . '"' : '',
		esc_attr( $item['tone'] ),
		meowdown_icon( $item['icon'], 17 ),
		esc_html( $item['title'] ),
		esc_html( $item['desc'] ),
		meowdown_icon( 'ext', 12 )
	);
}

/** 页脚链接 */
function meowdown_footer_menu() {
	if ( has_nav_menu( 'footer' ) ) {
		wp_nav_menu( array(
			'theme_location' => 'footer',
			'container'      => false,
			'menu_class'     => 'footer-links',
			'depth'          => 1,
		) );
	}
}

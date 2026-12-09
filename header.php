<?php
/**
 * 页头
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">跳到正文</a>

<header class="topbar">
	<div class="wrap">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'thumbnail', false, array( 'class' => 'brand-logo', 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="brand-mark"><?php echo meowdown_icon( 'heart', 16 ); // phpcs:ignore ?></span>
			<?php endif; ?>
			<span class="brand-name"><?php bloginfo( 'name' ); ?></span>
			<?php if ( meowdown_opt( 'brand_suffix' ) ) : ?><small><?php echo esc_html( meowdown_opt( 'brand_suffix' ) ); ?></small><?php endif; ?>
		</a>

		<nav class="nav" id="site-nav" aria-label="主导航">
			<?php meowdown_primary_menu(); ?>
			<?php meowdown_portal_nav(); ?>
		</nav>

		<div class="right">
			<form class="search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo meowdown_icon( 'search', 15 ); // phpcs:ignore ?>
				<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="搜索文章" aria-label="搜索文章">
				<kbd>Ctrl K</kbd>
			</form>
			<button class="btn btn-ghost btn-icon" type="button" data-theme-toggle aria-label="切换明暗主题" title="切换明暗主题">
				<?php echo meowdown_icon( 'moon', 18, 'i-moon' ) . meowdown_icon( 'sun', 18, 'i-sun' ); // phpcs:ignore ?>
			</button>
			<button class="btn btn-ghost btn-icon nav-toggle" type="button" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="菜单">
				<?php echo meowdown_icon( 'menu', 18 ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</header>

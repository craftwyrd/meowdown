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

<?php if ( meowdown_opt( 'side_deco' ) ) : ?>
	<div class="side-deco l" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
	<div class="side-deco r" aria-hidden="true"><span></span><span></span><span></span></div>
<?php endif; ?>

<header class="topbar" data-topbar>
	<div class="wrap">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'class' => 'brand-logo', 'alt' => '' ) ); ?>
			<?php endif; ?>
			<span class="brand-name"><?php bloginfo( 'name' ); ?></span>
			<?php if ( meowdown_opt( 'brand_suffix' ) ) : ?><small><?php echo esc_html( meowdown_opt( 'brand_suffix' ) ); ?></small><?php endif; ?>
		</a>

		<nav class="nav" id="site-nav" aria-label="主导航">
			<?php meowdown_primary_menu(); ?>
			<?php meowdown_portal_nav(); ?>
		</nav>

		<div class="right">
			<form class="top-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo meowdown_icon( 'search', 14 ); // phpcs:ignore ?>
				<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="搜索文章" aria-label="搜索文章">
				<kbd>Ctrl K</kbd>
			</form>
			<div class="lighting" role="group" aria-label="明暗模式">
				<button type="button" data-theme-set="light" aria-label="亮色" title="亮色"><?php echo meowdown_icon( 'sun', 14 ); // phpcs:ignore ?></button>
				<button type="button" data-theme-set="dark" aria-label="暗色" title="暗色"><?php echo meowdown_icon( 'moon', 14 ); // phpcs:ignore ?></button>
			</div>
			<?php meowdown_user_menu(); ?>
			<button class="btn btn-ghost btn-icon nav-toggle" type="button" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="菜单">
				<?php echo meowdown_icon( 'menu', 18 ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</header>

<?php if ( meowdown_has_banner() ) : ?>
	<section class="banner" style="<?php echo esc_attr( meowdown_banner_style() ); ?>">
		<div class="banner-img<?php echo meowdown_opt( 'banner_image' ) ? '' : ' is-default'; ?>" aria-hidden="true"></div>
		<div class="banner-main">
			<h1 class="text-gradient"><?php echo esc_html( meowdown_opt( 'banner_title' ) ? meowdown_opt( 'banner_title' ) : get_bloginfo( 'name' ) ); ?></h1>
			<?php if ( meowdown_opt( 'banner_motto' ) ) : ?>
				<p class="motto" data-typing="<?php echo esc_attr( meowdown_opt( 'banner_motto' ) ); ?>"><?php echo esc_html( meowdown_opt( 'banner_motto' ) ); ?></p>
			<?php endif; ?>
		</div>
		<svg class="waves" viewBox="0 24 150 28" preserveAspectRatio="none" aria-hidden="true">
			<defs><path id="banner-wave" d="M-160 44c30 0 58-18 88-18s58 18 88 18 58-18 88-18 58 18 88 18v44h-352z"/></defs>
			<g><use href="#banner-wave" x="48" y="0"/><use href="#banner-wave" x="48" y="3"/><use href="#banner-wave" x="48" y="5"/><use href="#banner-wave" x="48" y="7"/></g>
		</svg>
	</section>
<?php endif; ?>

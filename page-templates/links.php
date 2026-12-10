<?php
/**
 * Template Name: 友链
 * 友链在后台「链接」里管理；页面正文显示在友链下方（可以写申请说明）
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
the_post();
$cats = get_terms( array( 'taxonomy' => 'link_category', 'hide_empty' => true ) );
?>
<main id="main" class="wrap">
	<header class="page-head card">
		<div class="crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">首页</a><i>/</i><span>links</span></div>
		<h1><?php the_title(); ?></h1>
	</header>
	<div class="layout">
		<section class="content">
			<?php
			$groups = $cats && ! is_wp_error( $cats ) ? $cats : array( null );
			foreach ( $groups as $group ) :
				$links = get_bookmarks( array( 'category' => $group ? $group->term_id : '', 'orderby' => 'rating', 'order' => 'DESC' ) );
				if ( ! $links ) {
					continue;
				}
				?>
				<?php if ( $group && count( $groups ) > 1 ) : ?><h2 class="section-title"><?php echo esc_html( $group->name ); ?></h2><?php endif; ?>
				<div class="friends">
					<?php foreach ( $links as $link ) : ?>
						<a class="card friend" href="<?php echo esc_url( $link->link_url ); ?>" target="_blank" rel="noopener">
							<?php if ( $link->link_image ) : ?>
								<img class="avatar" src="<?php echo esc_url( $link->link_image ); ?>" width="44" height="44" alt="" loading="lazy">
							<?php else : ?>
								<?php echo meowdown_avatar( $link->link_name, '', 44 ); // phpcs:ignore ?>
							<?php endif; ?>
							<span><b><?php echo esc_html( $link->link_name ); ?></b><small><?php echo esc_html( $link->link_description ? $link->link_description : wp_parse_url( $link->link_url, PHP_URL_HOST ) ); ?></small></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( trim( get_the_content() ) ) : ?>
				<article class="card article"><div class="prose"><?php the_content(); ?></div></article>
			<?php endif; ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</section>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();

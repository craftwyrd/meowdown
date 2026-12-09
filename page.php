<?php
/**
 * 独立页面
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
the_post();
?>
<main id="main" class="wrap">
	<header class="article-head">
		<div class="crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">~</a><i>/</i><span><?php echo esc_html( urldecode( get_post_field( 'post_name' ) ) ); ?></span></div>
		<h1><?php the_title(); ?></h1>
	</header>
	<div class="layout layout-article">
		<section class="content">
			<article <?php post_class( 'card article' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="article-cover"><?php the_post_thumbnail( 'meowdown-banner' ); ?></div>
				<?php endif; ?>
				<div class="prose" data-prose>
					<?php
					the_content();
					wp_link_pages( array( 'before' => '<nav class="page-links">分页：', 'after' => '</nav>' ) );
					?>
				</div>
			</article>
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

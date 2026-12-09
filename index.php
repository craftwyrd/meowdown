<?php
/**
 * 首页 / 文章列表
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="wrap">
	<?php if ( is_home() && ! is_paged() && meowdown_opt( 'hero_enable' ) ) : ?>
		<?php get_template_part( 'template-parts/hero' ); ?>
	<?php endif; ?>

	<div class="layout">
		<section class="content">
			<div class="section-head">
				<h2 class="section-title">最新文章</h2>
				<?php
				$cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 5, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
				if ( count( $cats ) > 1 ) :
					?>
					<nav class="tabs" aria-label="分类">
						<a class="on" href="<?php echo esc_url( get_post_type_archive_link( 'post' ) ); ?>">全部</a>
						<?php foreach ( $cats as $c ) : ?>
							<a href="<?php echo esc_url( get_category_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</div>

			<?php if ( have_posts() ) : ?>
				<div class="posts">
					<?php
					while ( have_posts() ) {
						the_post();
						get_template_part( 'template-parts/card' );
					}
					?>
				</div>
				<?php meowdown_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/empty' ); ?>
			<?php endif; ?>
		</section>

		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();

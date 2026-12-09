<?php
/**
 * 搜索结果
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="wrap">
	<header class="page-head card">
		<div class="crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">~</a><i>/</i><span>search</span></div>
		<h1>搜索：<?php echo esc_html( get_search_query() ); ?></h1>
		<span class="page-count mono"><?php echo (int) $wp_query->found_posts; ?> 个结果</span>
	</header>
	<div class="layout">
		<section class="content">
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

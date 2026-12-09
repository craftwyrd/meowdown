<?php
/**
 * 分类 / 标签 / 日期 / 作者归档
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="wrap">
	<header class="page-head card">
		<div class="crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">~</a><i>/</i><span><?php
		if ( is_category() ) {
			echo 'category';
		} elseif ( is_tag() ) {
			echo 'tag';
		} elseif ( is_author() ) {
			echo 'author';
		} else {
			echo 'archive';
		}
		?></span></div>
		<h1><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<?php the_archive_description( '<div class="page-desc">', '</div>' ); ?>
		<span class="page-count mono"><?php echo (int) $wp_query->found_posts; ?> 篇</span>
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

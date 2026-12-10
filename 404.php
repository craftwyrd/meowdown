<?php
/**
 * 404
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="wrap">
	<section class="card notfound">
		<p class="breadcrumb-head"><span>Not Found</span></p>
		<h1 class="text-gradient">404</h1>
		<p>这个页面不存在，可能已经被删除或移动了。</p>
		<div class="actions">
			<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">回到首页</a>
		</div>
		<?php get_search_form(); ?>
	</section>
</main>
<?php
get_footer();

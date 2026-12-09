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
		<div class="prompt">~ $ cat <?php echo esc_html( wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/', PHP_URL_PATH ) ); ?></div>
		<p class="prompt err">cat: No such file or directory</p>
		<h1>404</h1>
		<p>这个页面不存在，可能被猫叼走了。</p>
		<div class="actions">
			<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">回到首页</a>
		</div>
		<?php get_search_form(); ?>
	</section>
</main>
<?php
get_footer();

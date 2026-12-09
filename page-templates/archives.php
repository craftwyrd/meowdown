<?php
/**
 * Template Name: 归档
 * 按年份列出全部文章
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
the_post();
$all = get_posts( array( 'numberposts' => -1, 'post_status' => 'publish' ) );
$by_year = array();
foreach ( $all as $p ) {
	$by_year[ get_the_date( 'Y', $p ) ][] = $p;
}
?>
<main id="main" class="wrap">
	<header class="page-head card">
		<div class="crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">~</a><i>/</i><span>archives</span></div>
		<h1><?php the_title(); ?></h1>
		<span class="page-count mono"><?php echo count( $all ); ?> 篇</span>
	</header>
	<div class="layout">
		<section class="content">
			<div class="card timeline">
				<?php foreach ( $by_year as $year => $posts ) : ?>
					<h2 class="year"><?php echo esc_html( $year ); ?><small><?php echo count( $posts ); ?> 篇</small></h2>
					<ul>
						<?php foreach ( $posts as $p ) : ?>
							<li>
								<time class="mono"><?php echo esc_html( get_the_date( 'm-d', $p ) ); ?></time>
								<a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</div>
		</section>
		<?php get_sidebar(); ?>
	</div>
</main>
<?php
get_footer();

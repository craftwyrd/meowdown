<?php
/**
 * 侧栏（列表页）
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside class="side">
	<?php if ( meowdown_opt( 'side_profile' ) ) : ?>
		<?php get_template_part( 'template-parts/profile' ); ?>
	<?php endif; ?>

	<?php
	$sites = meowdown_opt( 'side_sites' ) ? meowdown_portal_items() : array();
	if ( $sites ) :
		?>
		<section class="card widget">
			<h4 class="widget-title">我的站点</h4>
			<div class="site-list">
				<?php
				foreach ( $sites as $site ) {
					meowdown_portal_link( $site );
				}
				?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$hot = meowdown_opt( 'side_hot' ) ? meowdown_hot_posts( 5 ) : array();
	if ( $hot ) :
		?>
		<section class="card widget">
			<h4 class="widget-title">热门文章</h4>
			<ol class="hot">
				<?php foreach ( $hot as $i => $hot_post ) : ?>
					<li>
						<a class="thumb" href="<?php echo esc_url( get_permalink( $hot_post ) ); ?>" tabindex="-1" aria-hidden="true">
							<img src="<?php echo esc_url( meowdown_cover_url( $hot_post, 'thumbnail' ), array( 'http', 'https', 'data' ) ); ?>" alt="" loading="lazy" decoding="async">
							<span class="num"><?php echo (int) $i + 1; ?></span>
						</a>
						<div>
							<a class="title" href="<?php echo esc_url( get_permalink( $hot_post ) ); ?>"><?php echo esc_html( get_the_title( $hot_post ) ); ?></a>
							<small><?php echo esc_html( meowdown_num( meowdown_views( $hot_post->ID ) ) ); ?> 次阅读</small>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php
	$tags = meowdown_opt( 'side_tags' ) ? get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 24 ) ) : array();
	if ( $tags ) :
		?>
		<section class="card widget">
			<h4 class="widget-title">标签云</h4>
			<div class="tags">
				<?php foreach ( $tags as $tag ) : ?>
					<a class="pill" href="<?php echo esc_url( get_tag_link( $tag ) ); ?>"><?php echo esc_html( $tag->name ); ?><sup><?php echo (int) $tag->count; ?></sup></a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( meowdown_opt( 'side_archive' ) ) : ?>
		<?php
		$months = wp_get_archives( array( 'type' => 'monthly', 'limit' => 6, 'format' => 'custom', 'show_post_count' => true, 'echo' => false, 'before' => '<li>', 'after' => '</li>' ) );
		if ( $months ) :
			// 「2026年12月&nbsp;(4)」→ 名称 + 右侧数字
			$months = preg_replace( '/<\/a>&nbsp;\((\d+)\)/', '</a><span>$1</span>', $months );
			?>
			<section class="card widget">
				<h4 class="widget-title">归档</h4>
				<ul class="archive"><?php echo $months; // phpcs:ignore ?></ul>
			</section>
		<?php endif; ?>
	<?php endif; ?>

	<?php dynamic_sidebar( 'sidebar' ); ?>
</aside>

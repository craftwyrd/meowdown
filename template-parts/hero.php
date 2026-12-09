<?php
/**
 * 首页欢迎区
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$latest = get_posts( array( 'numberposts' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true ) );
$counts = wp_count_posts();
?>
<section class="card hero">
	<div class="hero-main">
		<?php if ( meowdown_opt( 'hero_prompt' ) ) : ?>
			<div class="prompt"><?php echo esc_html( meowdown_opt( 'hero_prompt' ) ); ?><span class="cur"></span></div>
		<?php endif; ?>
		<h1><?php echo meowdown_hero_title(); // phpcs:ignore ?></h1>
		<?php if ( meowdown_opt( 'hero_desc' ) ) : ?>
			<p><?php echo esc_html( meowdown_opt( 'hero_desc' ) ); ?></p>
		<?php endif; ?>
		<div class="actions">
			<?php if ( $latest && meowdown_opt( 'hero_btn_text' ) ) : ?>
				<a class="btn btn-primary" href="<?php echo esc_url( get_permalink( $latest[0] ) ); ?>"><?php echo esc_html( meowdown_opt( 'hero_btn_text' ) ); ?></a>
			<?php endif; ?>
			<?php if ( meowdown_opt( 'hero_btn2_text' ) && meowdown_opt( 'hero_btn2_url' ) ) : ?>
				<a class="btn btn-outline" href="<?php echo esc_url( meowdown_opt( 'hero_btn2_url' ) ); ?>" target="_blank" rel="noopener"><?php echo meowdown_icon( 'ext', 15 ) . esc_html( meowdown_opt( 'hero_btn2_text' ) ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
	</div>
	<div class="hero-stats">
		<div><b><?php echo esc_html( number_format( (int) $counts->publish ) ); ?></b><span>文章</span></div>
		<div><b><?php echo esc_html( number_format( (int) wp_count_terms( array( 'taxonomy' => 'post_tag' ) ) ) ); ?></b><span>标签</span></div>
		<div><b><?php echo esc_html( number_format( meowdown_running_days() ) ); ?></b><span>运行天数</span></div>
	</div>
</section>

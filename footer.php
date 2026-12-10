<?php
/**
 * 页脚
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$footer_text = meowdown_opt( 'footer_text' );
?>
<footer class="footer">
	<div class="wrap">
		<nav class="footer-nav">
			<?php meowdown_footer_menu(); ?>
			<?php if ( meowdown_opt( 'pet_enable' ) ) : ?>
				<button class="link-btn" type="button" data-pet-toggle>收起<?php echo esc_html( meowdown_opt( 'pet_name' ) ); ?></button>
			<?php endif; ?>
		</nav>
		<div class="footer-info">
			<span>
				<?php if ( $footer_text ) : ?>
					<?php echo wp_kses_post( $footer_text ); ?>
				<?php else : ?>
					© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?><span class="dot"></span>Theme by Meowdown
				<?php endif; ?>
			</span>
			<?php if ( meowdown_opt( 'icp' ) ) : ?>
				<a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener nofollow"><?php echo esc_html( meowdown_opt( 'icp' ) ); ?></a>
			<?php endif; ?>
			<?php if ( meowdown_opt( 'police_beian' ) ) : ?>
				<a href="https://beian.mps.gov.cn/" target="_blank" rel="noopener nofollow"><?php echo esc_html( meowdown_opt( 'police_beian' ) ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</footer>

<button class="to-top" type="button" data-to-top aria-label="回到顶部"><?php echo meowdown_icon( 'arrow-up', 18 ); // phpcs:ignore ?></button>

<?php wp_footer(); ?>
</body>
</html>

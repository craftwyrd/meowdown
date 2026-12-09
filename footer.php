<?php
/**
 * 页脚
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$footer_text = miaowo_opt( 'footer_text' );
?>
<footer class="footer">
	<div class="wrap">
		<div class="footer-info">
			<span>
				<?php if ( $footer_text ) : ?>
					<?php echo wp_kses_post( $footer_text ); ?>
				<?php else : ?>
					© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> · Made with <span class="heart">♥</span>
				<?php endif; ?>
			</span>
			<?php if ( miaowo_opt( 'icp' ) ) : ?>
				<a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener nofollow"><?php echo esc_html( miaowo_opt( 'icp' ) ); ?></a>
			<?php endif; ?>
			<?php if ( miaowo_opt( 'police_beian' ) ) : ?>
				<a href="https://beian.mps.gov.cn/" target="_blank" rel="noopener nofollow"><?php echo esc_html( miaowo_opt( 'police_beian' ) ); ?></a>
			<?php endif; ?>
		</div>
		<nav class="footer-nav">
			<?php miaowo_footer_menu(); ?>
			<?php if ( miaowo_opt( 'pet_enable' ) ) : ?>
				<button class="link-btn" type="button" data-pet-toggle>收起<?php echo esc_html( miaowo_opt( 'pet_name' ) ); ?></button>
			<?php endif; ?>
		</nav>
	</div>
</footer>

<button class="to-top" type="button" data-to-top aria-label="回到顶部"><?php echo miaowo_icon( 'arrow-up', 18 ); // phpcs:ignore ?></button>

<?php wp_footer(); ?>
</body>
</html>

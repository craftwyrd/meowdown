<?php
/**
 * 博主卡片
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="card widget profile">
	<div class="profile-top">
		<?php echo meowdown_owner_avatar( 56 ); // phpcs:ignore ?>
		<div>
			<h3><?php echo esc_html( meowdown_author_name() ); ?></h3>
			<?php if ( meowdown_opt( 'profile_role' ) ) : ?><p class="mono"><?php echo esc_html( meowdown_opt( 'profile_role' ) ); ?></p><?php endif; ?>
		</div>
	</div>
	<?php if ( meowdown_opt( 'profile_bio' ) ) : ?>
		<div class="bio"><?php echo esc_html( meowdown_opt( 'profile_bio' ) ); ?></div>
	<?php endif; ?>
	<?php echo meowdown_social_links(); // phpcs:ignore ?>
</section>

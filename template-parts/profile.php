<?php
/**
 * 博主卡片
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$counts = wp_count_posts();
?>
<section class="card widget profile">
	<h4 class="widget-title">博主</h4>
	<div class="profile-avatar"><?php echo meowdown_owner_avatar( 88 ); // phpcs:ignore ?></div>
	<h3><?php echo esc_html( meowdown_author_name() ); ?></h3>
	<?php if ( meowdown_opt( 'profile_role' ) ) : ?><p class="role"><?php echo esc_html( meowdown_opt( 'profile_role' ) ); ?></p><?php endif; ?>
	<?php if ( meowdown_opt( 'profile_bio' ) ) : ?>
		<div class="bio"><?php echo esc_html( meowdown_opt( 'profile_bio' ) ); ?></div>
	<?php endif; ?>
	<?php echo meowdown_social_links(); // phpcs:ignore ?>
	<div class="profile-stats">
		<div><b><?php echo esc_html( number_format( (int) $counts->publish ) ); ?></b><span>文章</span></div>
		<div><b><?php echo esc_html( meowdown_num( wp_count_comments()->approved ) ); ?></b><span>评论</span></div>
		<div><b><?php echo esc_html( number_format( meowdown_running_days() ) ); ?></b><span>天</span></div>
	</div>
</section>

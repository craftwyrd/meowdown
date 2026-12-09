<?php
/**
 * 评论区
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( post_password_required() ) {
	return;
}
?>
<section class="card comments" id="comments">
	<h2 class="section-title">评论 <span class="chip t-accent"><?php echo (int) get_comments_number(); ?></span></h2>

	<?php if ( comments_open() ) : ?>
		<?php meowdown_comment_form(); ?>
	<?php else : ?>
		<p class="muted">评论已关闭。</p>
	<?php endif; ?>

	<?php if ( have_comments() ) : ?>
		<ol class="comment-list">
			<?php
			wp_list_comments( array(
				'callback'    => 'meowdown_comment',
				'style'       => 'ol',
				'avatar_size' => 38,
			) );
			?>
		</ol>
		<?php
		the_comments_pagination( array(
			'prev_text' => '上一页',
			'next_text' => '下一页',
			'class'     => 'pager',
		) );
		?>
	<?php endif; ?>
</section>

<?php
/**
 * 评论列表与表单
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 单条评论（wp_list_comments 回调，结束标签由 WordPress 输出）
 */
function meowdown_comment( $comment, $args, $depth ) {
	$is_owner = $comment->user_id && (int) $comment->user_id === (int) get_post_field( 'post_author', $comment->comment_post_ID );
	$classes  = 'cmt' . ( $comment->comment_parent ? ' child' : '' );
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( $classes, $comment ); ?>>
		<?php echo meowdown_avatar( $comment->comment_author, $comment->comment_author_email, $depth > 1 ? 30 : 38 ); // phpcs:ignore ?>
		<div class="cmt-body">
			<div class="who">
				<b><?php echo get_comment_author_link( $comment ); // phpcs:ignore ?></b>
				<?php if ( $is_owner ) : ?><span class="chip t-accent">作者</span><?php endif; ?>
				<small><time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>"><?php echo esc_html( human_time_diff( get_comment_date( 'U', $comment ), time() ) . '前' ); ?></time></small>
			</div>
			<?php if ( '0' === $comment->comment_approved ) : ?>
				<p class="pending">评论正在等待审核</p>
			<?php endif; ?>
			<div class="text"><?php comment_text( $comment ); ?></div>
			<?php
			comment_reply_link( array_merge( $args, array(
				'depth'      => $depth,
				'max_depth'  => $args['max_depth'],
				'reply_text' => '回复',
				'before'     => '<span class="reply-btn">',
				'after'      => '</span>',
			) ) );
			?>
		</div>
	<?php
}

/**
 * 表单字段
 */
add_filter( 'comment_form_default_fields', function ( $fields ) {
	$commenter = wp_get_current_commenter();
	$req       = get_option( 'require_name_email' );
	$star      = $req ? ' *' : '';
	$fields    = array(
		'author' => sprintf( '<input class="input" id="author" name="author" type="text" placeholder="昵称%s" value="%s" maxlength="245" autocomplete="name"%s>', $star, esc_attr( $commenter['comment_author'] ), $req ? ' required' : '' ),
		'email'  => sprintf( '<input class="input" id="email" name="email" type="email" placeholder="邮箱%s" value="%s" maxlength="100" autocomplete="email"%s>', $star, esc_attr( $commenter['comment_author_email'] ), $req ? ' required' : '' ),
		'url'    => sprintf( '<input class="input" id="url" name="url" type="url" placeholder="网站" value="%s" maxlength="200" autocomplete="url">', esc_attr( $commenter['comment_author_url'] ) ),
	);
	// 三个输入框放在同一行
	$fields['author'] = '<div class="row">' . $fields['author'];
	$fields['url']   .= '</div>';
	return $fields;
} );

// 把评论框放到昵称/邮箱后面
add_filter( 'comment_form_fields', function ( $fields ) {
	if ( isset( $fields['comment'] ) ) {
		$comment = $fields['comment'];
		unset( $fields['comment'] );
		$fields['comment'] = $comment;
	}
	return $fields;
} );

function meowdown_comment_form() {
	comment_form( array(
		'title_reply'          => '',
		'title_reply_before'   => '',
		'title_reply_after'    => '',
		'class_form'           => 'comment-form',
		'comment_notes_before' => '',
		'comment_notes_after'  => '',
		'logged_in_as'         => '',
		'comment_field'        => '<textarea class="input" id="comment" name="comment" placeholder="写下你的想法…" maxlength="65525" required></textarea>',
		'submit_field'         => '<div class="form-foot"><span>邮箱不会公开</span>%1$s %2$s</div>',
		'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="btn btn-primary %3$s">%4$s</button>',
		'label_submit'         => '发布评论',
		'cancel_reply_link'    => '取消回复',
	) );
}

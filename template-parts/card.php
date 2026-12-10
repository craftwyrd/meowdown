<?php
/**
 * 文章卡片（列表用）：封面在左，右侧分类 / 标题 / 摘要 / 作者与统计
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cat = meowdown_primary_category();
?>
<article <?php post_class( 'card entry-card' ); ?>>
	<a class="cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<img src="<?php echo esc_url( meowdown_cover_url(), array( 'http', 'https', 'data' ) ); ?>" alt="" loading="lazy" decoding="async">
	</a>
	<div class="post-main">
		<?php if ( $cat ) : ?>
			<div class="post-top"><a class="pill" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><i></i><?php echo esc_html( $cat->name ); ?></a></div>
		<?php endif; ?>
		<h3 class="post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p><?php echo esc_html( meowdown_excerpt() ); ?></p>
		<div class="post-foot">
			<span class="diamond"><?php echo meowdown_owner_avatar( 50 ); // phpcs:ignore ?></span>
			<div class="post-info">
				<div class="post-stats">
					<span class="stat"><?php echo meowdown_icon( 'eye', 13 ) . esc_html( meowdown_num( meowdown_views() ) ); // phpcs:ignore ?></span>
					<span class="stat"><?php echo meowdown_icon( 'comment', 13 ) . esc_html( get_comments_number() ); // phpcs:ignore ?></span>
					<?php
					$tags = get_the_tags();
					if ( $tags ) {
						foreach ( array_slice( $tags, 0, 2 ) as $tag ) {
							printf( '<a class="tag" href="%s">%s</a>', esc_url( get_tag_link( $tag ) ), esc_html( $tag->name ) );
						}
					}
					?>
				</div>
				<div class="post-author">@<?php the_author(); ?><span class="dot"></span><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( meowdown_date() ); ?></time></div>
			</div>
			<?php if ( is_sticky() && is_home() && ! is_paged() ) : ?><span class="pinned">TOP</span><?php endif; ?>
		</div>
	</div>
</article>

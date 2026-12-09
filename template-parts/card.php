<?php
/**
 * 文章卡片（列表用）
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cat = meowdown_primary_category();
?>
<article <?php post_class( 'card entry-card' ); ?>>
	<a class="cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<img src="<?php echo esc_url( meowdown_cover_url(), array( 'http', 'https', 'data' ) ); ?>" alt="" loading="lazy" decoding="async">
		<?php if ( $cat ) : ?><span class="chip"><?php echo esc_html( $cat->name ); ?></span><?php endif; ?>
	</a>
	<div class="post-main">
		<div class="post-top">
			<?php if ( is_sticky() && is_home() && ! is_paged() ) : ?><span class="pinned">PINNED</span><?php endif; ?>
			<time class="mono" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( meowdown_date() ); ?></time>
		</div>
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p><?php echo esc_html( meowdown_excerpt() ); ?></p>
		<div class="post-foot">
			<?php
			$tags = get_the_tags();
			if ( $tags ) {
				foreach ( array_slice( $tags, 0, 3 ) as $tag ) {
					printf( '<a class="tag" href="%s">%s</a>', esc_url( get_tag_link( $tag ) ), esc_html( $tag->name ) );
				}
			}
			?>
			<span class="stat push"><?php echo meowdown_icon( 'eye', 14 ) . esc_html( meowdown_num( meowdown_views() ) ); // phpcs:ignore ?></span>
			<span class="stat"><?php echo meowdown_icon( 'comment', 14 ) . esc_html( get_comments_number() ); // phpcs:ignore ?></span>
		</div>
	</div>
</article>

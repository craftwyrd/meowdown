<?php
/**
 * 文章页
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
the_post();
$cat = meowdown_primary_category();
?>
<main id="main" class="wrap">
	<header class="article-head">
		<div class="crumbs">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">~</a><i>/</i>
			<?php if ( $cat ) : ?><a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><i>/</i><?php endif; ?>
			<span><?php echo esc_html( urldecode( get_post_field( 'post_name' ) ) ); ?></span>
		</div>
		<h1><?php the_title(); ?></h1>
		<div class="byline">
			<?php echo meowdown_owner_avatar( 26 ); // phpcs:ignore ?>
			<span><?php the_author(); ?></span><span class="dot"></span>
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( meowdown_date() ); ?></time><span class="dot"></span>
			<span>阅读约 <?php echo (int) meowdown_reading_minutes(); ?> 分钟</span><span class="dot"></span>
			<span><?php echo esc_html( meowdown_num( meowdown_views() ) ); ?> 次阅读</span>
			<?php if ( get_the_modified_date( 'Ymd' ) > get_the_date( 'Ymd' ) ) : ?>
				<span class="dot"></span><span>更新于 <?php echo esc_html( get_the_modified_date( 'Y-m-d' ) ); ?></span>
			<?php endif; ?>
			<?php if ( $cat ) : ?><a class="chip <?php echo esc_attr( meowdown_tone( $cat->name ) ); ?>" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
		</div>
	</header>

	<div class="layout layout-article">
		<section class="content">
			<article <?php post_class( 'card article' ); ?>>
				<div class="article-cover">
					<img src="<?php echo esc_url( has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'meowdown-banner' ) : meowdown_generated_cover( get_post(), true ), array( 'http', 'https', 'data' ) ); ?>" alt="">
				</div>
				<div class="prose" data-prose>
					<?php
					the_content();
					wp_link_pages( array( 'before' => '<nav class="page-links">分页：', 'after' => '</nav>' ) );
					?>
				</div>

				<div class="article-foot">
					<div class="tags">
						<?php
						foreach ( (array) get_the_tags() as $tag ) {
							if ( $tag ) {
								printf( '<a href="%s">%s</a>', esc_url( get_tag_link( $tag ) ), esc_html( $tag->name ) );
							}
						}
						?>
					</div>
					<?php if ( meowdown_opt( 'post_like' ) ) : ?>
						<button class="btn btn-outline like" type="button" data-like="<?php the_ID(); ?>" aria-label="点赞">
							<?php echo meowdown_icon( 'heart', 16 ); // phpcs:ignore ?><span data-like-num><?php echo (int) meowdown_likes(); ?></span>
						</button>
					<?php endif; ?>
				</div>
				<?php if ( meowdown_opt( 'post_license' ) ) : ?>
					<div class="license"><?php echo esc_html( meowdown_opt( 'post_license' ) ); ?></div>
				<?php endif; ?>
			</article>

			<?php
			$prev = get_previous_post();
			$next = get_next_post();
			if ( $prev || $next ) :
				?>
				<nav class="post-nav" aria-label="上一篇 / 下一篇">
					<?php if ( $prev ) : ?>
						<a class="card" href="<?php echo esc_url( get_permalink( $prev ) ); ?>"><small>← 上一篇</small><b><?php echo esc_html( get_the_title( $prev ) ); ?></b></a>
					<?php else : ?><span></span><?php endif; ?>
					<?php if ( $next ) : ?>
						<a class="card next" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><small>下一篇 →</small><b><?php echo esc_html( get_the_title( $next ) ); ?></b></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</section>

		<aside class="side">
			<div class="side-sticky">
				<?php if ( meowdown_opt( 'post_toc' ) ) : ?>
					<nav class="card widget toc" data-toc hidden aria-label="文章目录">
						<h4>目录</h4>
						<ol></ol>
						<div class="progress"><i data-progress></i></div>
					</nav>
				<?php endif; ?>
				<?php if ( meowdown_opt( 'side_profile' ) ) : ?>
					<?php get_template_part( 'template-parts/profile' ); ?>
				<?php endif; ?>
			</div>
		</aside>
	</div>
</main>
<?php
get_footer();

<?php
/**
 * 模板辅助函数
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 博主昵称，未设置时用站点标题 */
function meowdown_author_name() {
	$name = meowdown_opt( 'profile_name' );
	return $name ? $name : get_bloginfo( 'name' );
}

/** 根据任意字符串稳定地挑一个配色 */
function meowdown_tone( $key ) {
	$tones = array( 't-accent', 't-lilac', 't-mint', 't-sky', 't-amber' );
	return $tones[ abs( crc32( (string) $key ) ) % count( $tones ) ];
}

/** 文章主分类 */
function meowdown_primary_category( $post = null ) {
	$cats = get_the_category( $post ? $post->ID : 0 );
	return $cats ? $cats[0] : null;
}

/** 阅读时长（分钟），中文按 400 字/分钟估算 */
function meowdown_reading_minutes( $post = null ) {
	$post  = get_post( $post );
	$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$count = mb_strlen( preg_replace( '/\s+/u', '', $text ) );
	return max( 1, (int) ceil( $count / 400 ) );
}

/** 摘要：优先手写摘要，否则截取正文 */
function meowdown_excerpt( $post = null, $length = 110 ) {
	$post = get_post( $post );
	if ( has_excerpt( $post ) ) {
		$text = $post->post_excerpt;
	} else {
		$text = strip_shortcodes( $post->post_content );
		// 去掉代码块，摘要里不要出现代码
		$text = preg_replace( '#<pre[^>]*>.*?</pre>#is', '', $text );
		$text = preg_replace( '/```.*?```/s', '', $text );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	$text = preg_replace( '/[#>*`_~\[\]]+/u', '', $text ); // 去掉 Markdown 标记
	return mb_strlen( $text ) > $length ? mb_substr( $text, 0, $length ) . '…' : $text;
}

/**
 * 封面图地址：特色图片 → 正文第一张图 → 自动生成的封面
 */
function meowdown_cover_url( $post = null, $size = 'meowdown-card' ) {
	$post = get_post( $post );
	if ( has_post_thumbnail( $post ) ) {
		$url = get_the_post_thumbnail_url( $post, $size );
		if ( $url ) {
			return $url;
		}
	}
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '/!\[[^\]]*\]\(([^)\s]+)/', $post->post_content, $m ) ) {
		return $m[1];
	}
	return meowdown_generated_cover( $post, 'meowdown-banner' === $size );
}

/**
 * 生成 SVG 封面（data URI），颜色由文章 ID 决定，图案中间显示分类首字
 */
function meowdown_generated_cover( $post, $wide = false ) {
	$post  = get_post( $post );
	$seed  = abs( crc32( 'meowdown' . $post->ID ) );
	$pairs = array( array( 160, 200 ), array( 330, 290 ), array( 265, 220 ), array( 205, 245 ), array( 38, 350 ), array( 180, 260 ), array( 300, 340 ) );
	list( $a, $b ) = $pairs[ $seed % count( $pairs ) ];
	$cat   = meowdown_primary_category( $post );
	$glyph = $cat ? mb_substr( $cat->name, 0, 1 ) : mb_substr( get_the_title( $post ), 0, 1 );
	$glyph = htmlspecialchars( $glyph ? $glyph : '#', ENT_QUOTES | ENT_XML1, 'UTF-8' );
	list( $w, $h ) = $wide ? array( 1600, 686 ) : array( 800, 500 );

	$svg = "<svg xmlns='http://www.w3.org/2000/svg' width='{$w}' height='{$h}' viewBox='0 0 800 500' preserveAspectRatio='xMidYMid slice'>"
		. "<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='hsl({$a},70%,72%)'/><stop offset='1' stop-color='hsl({$b},60%,58%)'/></linearGradient>"
		. "<pattern id='d' width='26' height='26' patternUnits='userSpaceOnUse'><circle cx='2' cy='2' r='1.6' fill='white' fill-opacity='.28'/></pattern></defs>"
		. "<rect width='800' height='500' fill='url(#g)'/><rect width='800' height='500' fill='url(#d)'/>"
		. "<circle cx='660' cy='90' r='190' fill='white' fill-opacity='.12'/><circle cx='120' cy='470' r='150' fill='white' fill-opacity='.1'/>"
		. "<rect x='250' y='120' width='300' height='220' rx='22' fill='white' fill-opacity='.9'/><rect x='250' y='120' width='300' height='38' rx='22' fill='white'/>"
		. "<circle cx='280' cy='139' r='6' fill='hsl({$a},70%,70%)'/><circle cx='300' cy='139' r='6' fill='hsl({$b},50%,72%)'/><circle cx='320' cy='139' r='6' fill='#e5dde3'/>"
		. "<text x='400' y='272' text-anchor='middle' font-family='Consolas,monospace,sans-serif' font-size='64' font-weight='700' fill='hsl({$b},45%,42%)'>{$glyph}</text></svg>";

	return 'data:image/svg+xml,' . rawurlencode( $svg );
}

/**
 * 头像：默认昵称首字母头像（不请求外部服务），可在设置里开启 Gravatar
 */
function meowdown_avatar( $name, $email = '', $size = 36, $class = '' ) {
	$name = trim( (string) $name );
	if ( meowdown_opt( 'gravatar' ) && $email ) {
		$base = trailingslashit( meowdown_opt( 'gravatar_url' ) );
		$url  = $base . md5( strtolower( trim( $email ) ) ) . '?s=' . ( $size * 2 ) . '&d=identicon';
		return sprintf( '<img class="avatar %s" src="%s" width="%d" height="%d" alt="" loading="lazy">', esc_attr( $class ), esc_url( $url ), $size, $size );
	}
	$letter = $name ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : '?';
	return sprintf(
		'<span class="avatar %s %s" style="width:%dpx;height:%dpx;font-size:%dpx" aria-hidden="true">%s</span>',
		esc_attr( $class ),
		esc_attr( meowdown_tone( $name ) ),
		$size,
		$size,
		(int) round( $size * 0.42 ),
		esc_html( $letter )
	);
}

/** 博主头像（侧栏、文章署名） */
function meowdown_owner_avatar( $size = 56, $class = '' ) {
	$img = meowdown_opt( 'profile_avatar' );
	if ( $img ) {
		return sprintf( '<img class="avatar %s" src="%s" width="%d" height="%d" alt="%s">', esc_attr( $class ), esc_url( $img ), $size, $size, esc_attr( meowdown_author_name() ) );
	}
	return meowdown_avatar( meowdown_author_name(), '', $size, $class . ' owner' );
}

/** 运行天数 */
function meowdown_running_days() {
	$since = meowdown_opt( 'since' );
	if ( ! $since ) {
		// 未设置时取最早一篇文章的日期
		$first = get_posts( array( 'numberposts' => 1, 'order' => 'ASC', 'orderby' => 'date', 'fields' => 'ids' ) );
		$since = $first ? get_the_date( 'Y-m-d', $first[0] ) : gmdate( 'Y-m-d' );
	}
	$ts = strtotime( $since );
	return $ts ? max( 1, (int) floor( ( time() - $ts ) / DAY_IN_SECONDS ) ) : 1;
}

/** 欢迎区标题：换行 → <br>，{name} → 渐变站点名 */
function meowdown_hero_title() {
	$title = esc_html( meowdown_opt( 'hero_title' ) );
	$title = str_replace( '{name}', '<span class="grad">' . esc_html( get_bloginfo( 'name' ) ) . '</span>', $title );
	return nl2br( $title, false );
}

/** 分页 */
function meowdown_pagination() {
	$links = paginate_links( array(
		'type'      => 'array',
		'mid_size'  => 1,
		'prev_text' => '上一页',
		'next_text' => '下一页',
	) );
	if ( ! $links ) {
		return;
	}
	echo '<nav class="pager" aria-label="分页">';
	foreach ( $links as $link ) {
		echo str_replace( array( 'page-numbers current', 'page-numbers dots' ), array( 'page-numbers on', 'page-numbers dots' ), $link ); // phpcs:ignore
	}
	echo '</nav>';
}

/** 社交链接 */
function meowdown_social_links() {
	$items = array(
		'github' => array( meowdown_opt( 'social_github' ), 'GitHub' ),
		'gitee'  => array( meowdown_opt( 'social_gitee' ), 'Gitee' ),
		'bili'   => array( meowdown_opt( 'social_bili' ), 'Bilibili' ),
		'mail'   => array( meowdown_opt( 'social_email' ) ? 'mailto:' . antispambot( meowdown_opt( 'social_email' ) ) : '', '邮箱' ),
		'rss'    => array( meowdown_opt( 'social_rss' ) ? get_feed_link() : '', 'RSS' ),
	);
	$out = '';
	foreach ( $items as $icon => $item ) {
		if ( $item[0] ) {
			$out .= sprintf( '<a href="%1$s" aria-label="%2$s" title="%2$s" target="_blank" rel="noopener">%3$s</a>', esc_url( $item[0], array( 'http', 'https', 'mailto' ) ), esc_attr( $item[1] ), meowdown_icon( $icon ) );
		}
	}
	return $out ? '<div class="social">' . $out . '</div>' : '';
}

/** 文章发布日期（列表用） */
function meowdown_date( $post = null ) {
	return get_the_date( 'Y-m-d', $post );
}

/** 数字缩写 1.2k */
function meowdown_num( $n ) {
	$n = (int) $n;
	return $n >= 10000 ? round( $n / 1000, 1 ) . 'k' : number_format( $n );
}

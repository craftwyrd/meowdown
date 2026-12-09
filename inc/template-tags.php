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
 * 按显示宽度折行（中文按 1 个字宽、英文数字按约半个字宽估算），最多 $max_lines 行
 */
function meowdown_wrap_title( $text, $max_em, $max_lines ) {
	preg_match_all( '/[A-Za-z0-9._\-+#]+|\s+|./u', $text, $m );
	$lines = array( '' );
	$width = 0;
	foreach ( $m[0] as $tok ) {
		$w = preg_match( '/^\s+$/u', $tok ) ? 0.3 : ( preg_match( '/^[\x20-\x7e]+$/', $tok ) ? strlen( $tok ) * 0.56 : mb_strlen( $tok ) );
		if ( $width + $w > $max_em && '' !== trim( $lines[ count( $lines ) - 1 ] ) ) {
			if ( count( $lines ) === $max_lines ) {
				$last = rtrim( $lines[ $max_lines - 1 ] );
				$lines[ $max_lines - 1 ] = mb_substr( $last, 0, max( 1, mb_strlen( $last ) - 1 ) ) . '…';
				return $lines;
			}
			$lines[] = '';
			$width   = 0;
			if ( preg_match( '/^\s+$/u', $tok ) ) {
				continue;
			}
		}
		$lines[ count( $lines ) - 1 ] .= $tok;
		$width += $w;
	}
	return array_map( 'trim', $lines );
}

/**
 * 生成 SVG 封面（data URI）：渐变底色 + 文章标题 + 标签，颜色由文章 ID 决定
 */
function meowdown_generated_cover( $post, $wide = false ) {
	$post  = get_post( $post );
	$seed  = abs( crc32( 'meowdown' . $post->ID ) );
	$pairs = array( array( 330, 280 ), array( 265, 220 ), array( 200, 250 ), array( 160, 205 ), array( 345, 20 ), array( 290, 330 ), array( 220, 280 ) );
	list( $a, $b ) = $pairs[ $seed % count( $pairs ) ];
	list( $w, $h ) = $wide ? array( 1600, 686 ) : array( 800, 500 );
	$esc = function ( $t ) {
		return htmlspecialchars( $t, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	};

	$title = wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	$lines = meowdown_wrap_title( $title, 13.2, 3 );
	$size  = count( $lines ) >= 3 ? 46 : 52;
	$lh    = $size * 1.32;
	$y0    = 250 - ( count( $lines ) - 1 ) * $lh / 2 + $size * 0.35;
	$text  = '';
	foreach ( $lines as $i => $line ) {
		$text .= "<tspan x='64' y='" . round( $y0 + $i * $lh ) . "'>" . $esc( $line ) . '</tspan>';
	}

	$tags = get_the_tags( $post->ID );
	$tagline = $tags ? implode( '   ', array_map( function ( $t ) {
		return '#' . $t->name;
	}, array_slice( $tags, 0, 3 ) ) ) : '';

	$font = "PingFang SC,Microsoft YaHei,Noto Sans SC,Source Han Sans SC,sans-serif";
	$svg  = "<svg xmlns='http://www.w3.org/2000/svg' width='{$w}' height='{$h}' viewBox='0 0 800 500' preserveAspectRatio='xMidYMid slice'>"
		. "<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='hsl({$a},62%,66%)'/><stop offset='1' stop-color='hsl({$b},55%,52%)'/></linearGradient>"
		. "<pattern id='d' width='24' height='24' patternUnits='userSpaceOnUse'><circle cx='2' cy='2' r='1.4' fill='white' fill-opacity='.22'/></pattern></defs>"
		. "<rect width='800' height='500' fill='url(#g)'/><rect width='800' height='500' fill='url(#d)'/>"
		. "<circle cx='700' cy='60' r='210' fill='white' fill-opacity='.10'/><circle cx='40' cy='520' r='170' fill='white' fill-opacity='.08'/>"
		. "<text font-family='{$font}' font-size='{$size}' font-weight='700' fill='white'>{$text}</text>"
		. ( $tagline ? "<text x='64' y='446' font-family='Consolas,Menlo,monospace,{$font}' font-size='22' fill='white' fill-opacity='.8'>" . $esc( $tagline ) . '</text>' : '' )
		. "<path transform='translate(700 412) scale(2.1)' fill='white' fill-opacity='.85' d='M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.6 4.5c2.1 0 3.6 1.2 5.4 3.2 1.8-2 3.3-3.2 5.4-3.2 3.6 0 5.7 3.8 4.2 7.3C19.5 16.4 12 21 12 21z'/>"
		. '</svg>';

	return 'data:image/svg+xml,' . rawurlencode( $svg );
}

/**
 * 文章页顶部的封面：只用特色图片，不显示自动生成的封面；
 * 特色图片已经出现在正文里时不重复显示
 */
function meowdown_banner_url( $post = null ) {
	$post = get_post( $post );
	if ( ! has_post_thumbnail( $post ) ) {
		return '';
	}
	$file = get_attached_file( get_post_thumbnail_id( $post ) );
	$name = $file ? pathinfo( $file, PATHINFO_FILENAME ) : '';
	if ( $name && false !== strpos( $post->post_content, $name ) ) {
		return '';
	}
	return get_the_post_thumbnail_url( $post, 'large' );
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

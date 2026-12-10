<?php
/**
 * 正文处理
 * - 兼容 GitHuber MD（WP Githuber MD）插件的转义问题
 * - 标题自动加 id 与 # 锚点，供目录使用
 * - GitHub 风格提示块：> [!NOTE] / [!TIP] / [!WARNING] / [!IMPORTANT] / [!CAUTION]
 * - 表格外包一层可横向滚动的容器
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GitHuber MD 会对代码块多转义一层（&amp;lt; 之类），这里只去掉多出的那一层，
 * 保留代码本身的实体以及 <pre>/<code> 上的全部属性（language-xxx 等类名前端要用）。
 */
function meowdown_fix_double_escape( $content ) {
	return preg_replace_callback(
		'/(<pre\b[^>]*>)(\s*)(<code\b[^>]*>)(.*?)(<\/code>)(\s*)(<\/pre>)/is',
		function ( $m ) {
			$code = str_replace(
				array( '&amp;amp;', '&amp;#039;', '&amp;quot;', '&amp;lt;', '&amp;gt;' ),
				array( '&amp;', '&#039;', '&quot;', '&lt;', '&gt;' ),
				$m[4]
			);
			return $m[1] . $m[2] . $m[3] . $code . $m[5] . $m[6] . $m[7];
		},
		$content
	);
}
add_filter( 'the_content', 'meowdown_fix_double_escape', 20 );
add_filter( 'the_excerpt', 'meowdown_fix_double_escape', 20 );

/**
 * GitHuber MD 禁用内联 HTML 时会把行内 <code> 转义成文本，这里只恢复无属性的成对 code 标签。
 * 代码块内部不处理，避免把代码里真实写的 <code> 字符串还原成标签。
 */
function meowdown_restore_inline_code( $content ) {
	$parts = preg_split( '/(<pre\b.*?<\/pre>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( 0 === stripos( $part, '<pre' ) ) {
			continue;
		}
		$parts[ $i ] = preg_replace( '/&lt;code&gt;(.*?)&lt;\/code&gt;/is', '<code>$1</code>', $part );
	}
	return implode( '', $parts );
}
add_filter( 'the_content', 'meowdown_restore_inline_code', 100 );

/**
 * 标题锚点：给 h1~h3 补 id，并在前面加一个 # 链接
 */
function meowdown_heading_anchors( $content ) {
	if ( ! is_singular() || ! in_the_loop() ) {
		return $content;
	}
	$used  = array();
	$index = 0;
	return preg_replace_callback(
		'/<h([1-3])(\s[^>]*)?>(.*?)<\/h\1>/is',
		function ( $m ) use ( &$used, &$index ) {
			$level = $m[1];
			$attrs = $m[2] ?? '';
			$inner = $m[3];
			$index++;
			if ( preg_match( '/\sid=["\']([^"\']+)["\']/', $attrs, $idm ) ) {
				$id = $idm[1];
			} else {
				$slug = sanitize_title( wp_strip_all_tags( $inner ) );
				// 中文标题 sanitize_title 会得到一串编码，改用序号
				$id = ( $slug && ! preg_match( '/%[0-9a-f]{2}/i', $slug ) ) ? $slug : 'section-' . $index;
				while ( isset( $used[ $id ] ) ) {
					$id .= '-' . $index;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			return sprintf( '<h%1$s%2$s><a class="anchor" href="#%3$s" aria-hidden="true" tabindex="-1">#</a>%4$s</h%1$s>', $level, $attrs, esc_attr( $id ), $inner );
		},
		$content
	);
}
add_filter( 'the_content', 'meowdown_heading_anchors', 30 );

/**
 * 提示块的五种类型：类名、图标、默认标题。GitHub 风格提示块和「提示框」区块共用
 */
function meowdown_callout_types() {
	return array(
		'note'      => array( 'icon' => 'info', 'label' => '说明' ),
		'tip'       => array( 'icon' => 'bulb', 'label' => '提示' ),
		'important' => array( 'icon' => 'bang', 'label' => '重要' ),
		'warn'      => array( 'icon' => 'warn', 'label' => '注意' ),
		'caution'   => array( 'icon' => 'octagon', 'label' => '警告' ),
	);
}

/**
 * 输出一个提示块
 *
 * @param string $type  meowdown_callout_types() 里的键
 * @param string $title 标题（已转义的 HTML），留空用默认标题
 * @param string $body  正文 HTML
 */
function meowdown_callout_html( $type, $title, $body ) {
	$types = meowdown_callout_types();
	$type  = isset( $types[ $type ] ) ? $type : 'note';
	return sprintf(
		'<div class="callout %s">%s<b>%s</b><div>%s</div></div>',
		esc_attr( $type ),
		meowdown_icon( $types[ $type ]['icon'], 16 ),
		'' !== trim( wp_strip_all_tags( $title ) ) ? $title : esc_html( $types[ $type ]['label'] ),
		$body
	);
}

/**
 * GitHub 风格提示块：> [!NOTE] / [!TIP] / [!IMPORTANT] / [!WARNING] / [!CAUTION]
 */
function meowdown_callouts( $content ) {
	$map = array(
		'NOTE'      => 'note',
		'TIP'       => 'tip',
		'IMPORTANT' => 'important',
		'WARNING'   => 'warn',
		'CAUTION'   => 'caution',
	);
	return preg_replace_callback(
		'/<blockquote>\s*<p>\s*\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*(?:<br\s*\/?>)?\s*(.*?)<\/blockquote>/is',
		function ( $m ) use ( $map ) {
			return meowdown_callout_html( $map[ strtoupper( $m[1] ) ], '', '<p>' . $m[2] );
		},
		$content
	);
}
add_filter( 'the_content', 'meowdown_callouts', 25 );

/** 表格横向滚动 */
add_filter( 'the_content', function ( $content ) {
	return preg_replace( '/<table\b(.*?)<\/table>/is', '<div class="table-wrap"><table$1</table></div>', $content );
}, 26 );

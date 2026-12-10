<?php
/**
 * 整页 Markdown 写作
 *
 * 文章和页面不用区块编辑器，改用经典编辑页，正文区换成 assets/js/md-editor.js：
 * - Markdown 原文存在 post_content_filtered（与 Jetpack / WP Githuber MD 的存法一致）
 * - 编辑器渲染好的 HTML 存在 post_content，前台直接输出，不需要再解析 Markdown
 * - HTML 里的图标占位、「隐藏内容」标记在这里按访客身份处理后输出
 *
 * 组件写法（:::tip、:::details、:::tabs、:::card、:::download、:::hidden）见 README。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 用 Markdown 编辑器写的文章类型 */
function meowdown_md_post_types() {
	return (array) apply_filters( 'meowdown_markdown_post_types', array( 'post', 'page' ) );
}

/** 文章是否是 Markdown 写的（本主题，或以前的 WP Githuber MD / Jetpack） */
function meowdown_is_md_post( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return false;
	}
	foreach ( array( '_meowdown_md', '_is_githuber_markdown', '_wpcom_is_markdown' ) as $key ) {
		if ( get_post_meta( $post->ID, $key, true ) ) {
			return true;
		}
	}
	return false;
}

/* ═════════════ 公共资源 ═════════════ */

add_action( 'init', function () {
	wp_register_style( 'meowdown-prose', MEOWDOWN_URI . '/assets/css/prose.css', array(), MEOWDOWN_VERSION );
	wp_register_style( 'meowdown-content', MEOWDOWN_URI . '/assets/css/content.css', array(), MEOWDOWN_VERSION );
	wp_register_script( 'meowdown-highlight', MEOWDOWN_URI . '/assets/js/highlight.js', array(), MEOWDOWN_VERSION, true );
	wp_register_script( 'meowdown-marked', MEOWDOWN_URI . '/assets/js/vendor/marked.min.js', array(), '15.0.12', true );
} );

/* ═════════════ 后台编辑页 ═════════════ */

// 文章、页面关掉区块编辑器
add_filter( 'use_block_editor_for_post_type', function ( $use, $post_type ) {
	return in_array( $post_type, meowdown_md_post_types(), true ) ? false : $use;
}, 20, 2 );

/** 当前是不是我们接管的编辑页 */
function meowdown_md_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'post' === $screen->base && in_array( $screen->post_type, meowdown_md_post_types(), true );
}

// 关掉可视化编辑器：WordPress 自己的 #content 变成普通文本框，由我们的编辑器写入 HTML
add_filter( 'user_can_richedit', function ( $can ) {
	return meowdown_md_screen() ? false : $can;
} );

add_filter( 'admin_body_class', function ( $classes ) {
	return meowdown_md_screen() ? $classes . ' meowdown-md-active' : $classes;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! meowdown_md_screen() ) {
		return;
	}
	$post = get_post();
	wp_enqueue_media( $post ? array( 'post' => $post->ID ) : array() );
	wp_enqueue_style( 'meowdown-md-editor', MEOWDOWN_URI . '/assets/css/md-editor.css', array( 'meowdown-prose', 'meowdown-content' ), MEOWDOWN_VERSION );
	wp_enqueue_script(
		'meowdown-md-editor',
		MEOWDOWN_URI . '/assets/js/md-editor.js',
		array( 'jquery', 'wp-element', 'meowdown-highlight', 'meowdown-marked' ),
		MEOWDOWN_VERSION,
		true
	);

	$icons = array();
	foreach ( array( 'info', 'bulb', 'bang', 'warn', 'octagon', 'link', 'download', 'lock', 'unlock', 'chevron', 'menu' ) as $name ) {
		$icons[ $name ] = meowdown_icon( $name, 16 );
	}
	wp_localize_script( 'meowdown-md-editor', 'MEOWDOWN_EDITOR', array(
		'icons'    => $icons,
		'callouts' => meowdown_callout_types(),
		'home'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
	) );
} );

// 编辑器挂载点 + Markdown 原文（name 由脚本按需加上：旧文章没改动时不提交，HTML 原样保留）
add_action( 'edit_form_after_title', function ( $post ) {
	if ( ! meowdown_md_screen() ) {
		return;
	}
	// 编辑页拿到的 $post 已经按「编辑」场景转义过，这里取原始值，下面统一转义一次
	$is_md    = meowdown_is_md_post( $post );
	$filtered = (string) get_post_field( 'post_content_filtered', $post->ID, 'raw' );
	$source   = $is_md && '' !== $filtered ? $filtered : (string) get_post_field( 'post_content', $post->ID, 'raw' );
	printf(
		'<div id="meowdown-md-root" class="meowdown-md-root"><p class="md-loading">编辑器加载中…</p></div><textarea id="meowdown-md-source" data-markdown="%s" hidden>%s</textarea>',
		$is_md ? '1' : '0',
		esc_textarea( $source )
	);
} );

/* ═════════════ 保存 ═════════════ */

// Markdown 原文存进 post_content_filtered。这一步在 WordPress 过滤 HTML 之后，
// 原文不会被 kses 改动（原文只给编辑器用，不会直接输出到页面）
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( ! isset( $postarr['meowdown_md'] ) || ! in_array( $data['post_type'], meowdown_md_post_types(), true ) ) {
		return $data;
	}
	$data['post_content_filtered'] = (string) $postarr['meowdown_md'];
	$GLOBALS['meowdown_md_saving'] = true;
	return $data;
}, 10, 2 );

add_action( 'wp_insert_post', function ( $post_id, $post ) {
	// 更新文章时修订版本会先于文章本身触发这个钩子，跳过修订版本，不要提前清掉标记
	if ( empty( $GLOBALS['meowdown_md_saving'] ) || 'revision' === $post->post_type ) {
		return;
	}
	$GLOBALS['meowdown_md_saving'] = false;
	update_post_meta( $post_id, '_meowdown_md', 1 );
}, 10, 2 );

// 修订版本也记下 Markdown 原文：恢复旧版本、恢复自动保存时原文和 HTML 一起回去
add_filter( '_wp_post_revision_fields', function ( $fields ) {
	$fields['post_content_filtered'] = 'Markdown';
	return $fields;
} );

/* ═════════════ 前台输出 ═════════════ */

// Markdown 文章的 HTML 已经排好段落，不要再让 wpautop 加 <p>、<br>（做法同 do_blocks）
add_filter( 'the_content', function ( $content ) {
	if ( meowdown_is_md_post() ) {
		$priority = has_filter( 'the_content', 'wpautop' );
		if ( false !== $priority && doing_filter( 'the_content' ) ) {
			remove_filter( 'the_content', 'wpautop', $priority );
			add_filter( 'the_content', '_restore_wpautop_hook', $priority + 1 );
		}
	}
	return $content;
}, 8 );

add_filter( 'the_content', 'meowdown_md_output', 12 );

/**
 * 隐藏内容按访客身份显示或换成提示；图标占位换成 SVG
 */
function meowdown_md_output( $html ) {
	if ( false !== strpos( $html, '<!--md-hidden:' ) ) {
		$post_id = get_the_ID();
		$out     = '';
		$parts   = preg_split( '/(<!--md-hidden:(?:reply|login)-->.*?<!--\/md-hidden-->)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $part ) {
			if ( preg_match( '/^<!--md-hidden:(reply|login)-->(.*)<!--\/md-hidden-->$/s', $part, $m ) ) {
				$out .= meowdown_hidden_html( $m[1], $m[2], $post_id );
				continue;
			}
			// 没配对的开始标记：后面的内容一律不输出，宁可少显示也不泄露
			$stray = strpos( $part, '<!--md-hidden:' );
			if ( false !== $stray ) {
				$out .= substr( $part, 0, $stray );
				break;
			}
			$out .= $part;
		}
		$html = $out;
	}
	if ( false !== strpos( $html, 'md-icon' ) ) {
		$html = preg_replace_callback(
			'/<i class="md-icon" data-icon="([\w-]+)" data-size="(\d+)"><\/i>/',
			function ( $m ) {
				return meowdown_icon( $m[1], min( 64, (int) $m[2] ) );
			},
			$html
		);
	}
	return $html;
}

/**
 * 隐藏内容是否对当前访客可见
 */
function meowdown_hidden_visible( $mode, $post_id ) {
	if ( is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST && ! current_user_can( 'edit_post', $post_id ) ) ) {
		return false;
	}
	if ( current_user_can( 'edit_post', $post_id ) ) {
		return true;
	}
	if ( 'login' === $mode ) {
		return is_user_logged_in();
	}
	// 评论后可见：已登录用户看自己的评论，游客按评论时浏览器记下的邮箱找
	$args = array(
		'post_id' => $post_id,
		'status'  => 'approve',
		'count'   => true,
		'type'    => 'comment',
	);
	if ( is_user_logged_in() ) {
		$args['user_id'] = get_current_user_id();
	} else {
		$commenter = wp_get_current_commenter();
		if ( empty( $commenter['comment_author_email'] ) ) {
			return false;
		}
		$args['author_email'] = $commenter['comment_author_email'];
	}
	return get_comments( $args ) > 0;
}

function meowdown_hidden_html( $mode, $content, $post_id ) {
	$mode = 'login' === $mode ? 'login' : 'reply';

	if ( meowdown_hidden_visible( $mode, $post_id ) ) {
		return sprintf(
			'<div class="md-hidden is-open"><div class="md-hidden-tag">%s%s</div>%s</div>',
			meowdown_icon( 'unlock', 14 ),
			'login' === $mode ? '登录可见的内容' : '评论可见的内容',
			$content
		);
	}

	if ( 'login' === $mode ) {
		$tip = sprintf( '这里有一段内容，<a href="%s">登录</a>后可见', esc_url( wp_login_url( get_permalink( $post_id ) ) ) );
	} else {
		$tip = comments_open( $post_id )
			? sprintf( '这里有一段内容，<a href="%s">发表评论</a>并通过审核后可见', esc_url( get_permalink( $post_id ) . '#respond' ) )
			: '这里有一段评论后可见的内容（本文已关闭评论）';
	}
	return '<div class="md-hidden">' . meowdown_icon( 'lock', 16 ) . '<span>' . $tip . '</span></div>';
}

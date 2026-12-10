<?php
/**
 * 主题基础设置与资源加载
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'meowdown', MEOWDOWN_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 64, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );

	add_image_size( 'meowdown-card', 640, 400, true );
	add_image_size( 'meowdown-banner', 1600, 686, true );

	register_nav_menus( array(
		'primary' => '顶栏导航',
		'portal'  => '站点跳板（顶栏右侧 + 侧栏「我的站点」）',
		'footer'  => '页脚链接',
	) );
} );

// 内容宽度（嵌入内容用）
add_action( 'after_setup_theme', function () {
	$GLOBALS['content_width'] = 760;
}, 0 );

add_action( 'widgets_init', function () {
	register_sidebar( array(
		'name'          => '侧栏（附加小工具）',
		'id'            => 'sidebar',
		'description'   => '显示在内置侧栏卡片之后',
		'before_widget' => '<section id="%1$s" class="card widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );
} );

/**
 * 去掉会请求第三方域名的 WordPress 默认行为（emoji 走 s.w.org CDN）
 */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'dns-prefetch' === $relation ) {
		$urls = array_filter( $urls, function ( $url ) {
			$url = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;
			return false === strpos( $url, 's.w.org' );
		} );
	}
	return $urls;
}, 10, 2 );

// 前台不显示 WordPress 管理工具栏（登录后用顶栏的头像菜单代替）
add_filter( 'show_admin_bar', function ( $show ) {
	return ( ! is_admin() && meowdown_opt( 'hide_admin_bar' ) ) ? false : $show;
} );

// body 上标记是否有横幅，顶栏据此决定透明还是实色
add_filter( 'body_class', function ( $classes ) {
	$classes[] = meowdown_has_banner() ? 'has-banner' : 'no-banner';
	return $classes;
} );

// 启用「链接」管理，友链页面模板用它
add_filter( 'pre_option_link_manager_enabled', '__return_true' );

// 摘要
add_filter( 'excerpt_length', function () {
	return 120;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );

/**
 * 资源加载
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'meowdown', MEOWDOWN_URI . '/assets/css/main.css', array( 'meowdown-prose' ), MEOWDOWN_VERSION );
	wp_enqueue_style( 'meowdown-content' );

	wp_enqueue_script( 'meowdown', MEOWDOWN_URI . '/assets/js/main.js', array( 'meowdown-highlight' ), MEOWDOWN_VERSION, true );
	wp_localize_script( 'meowdown', 'MEOWDOWN', array(
		'ajax'       => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'meowdown' ),
		'mermaidUrl' => MEOWDOWN_URI . '/assets/js/vendor/mermaid.min.js',
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	if ( meowdown_opt( 'pet_enable' ) ) {
		wp_enqueue_script( 'meowdown-pet', MEOWDOWN_URI . '/assets/js/pet.js', array(), MEOWDOWN_VERSION, true );
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", (string) meowdown_opt( 'pet_lines' ) ) ) ) );
		wp_localize_script( 'meowdown-pet', 'MEOWDOWN_PET', array(
			'name'  => meowdown_opt( 'pet_name' ),
			'lines' => $lines,
			'size'  => (int) meowdown_opt( 'pet_size' ),
			'pack'  => meowdown_pet_packs()[ meowdown_opt( 'pet_pack' ) ] ?? null,
			'skin'  => array(
				'idle'  => meowdown_opt( 'pet_skin_idle' ),
				'walk'  => meowdown_opt( 'pet_skin_walk' ),
				'sleep' => meowdown_opt( 'pet_skin_sleep' ),
				'drag'  => meowdown_opt( 'pet_skin_drag' ),
			),
		) );
	}
} );

/**
 * 网页宠物形象包
 *
 * 放在主题的 pets/<名字>/ 或 wp-content/uploads/meowdown-pets/<名字>/ 下，
 * 目录里有 pack.json 即可被识别（格式见 pets/README.md）；同名时 uploads 里的优先。
 *
 * @return array<string, array> 名字 => pack.json 内容（附带 base：图片相对路径的基准网址）
 */
function meowdown_pet_packs() {
	static $packs = null;
	if ( null !== $packs ) {
		return $packs;
	}
	$packs   = array();
	$uploads = wp_upload_dir( null, false );
	$roots   = array(
		array( MEOWDOWN_DIR . '/pets', MEOWDOWN_URI . '/pets' ),
		array( $uploads['basedir'] . '/meowdown-pets', $uploads['baseurl'] . '/meowdown-pets' ),
	);
	foreach ( $roots as list( $dir, $url ) ) {
		foreach ( glob( $dir . '/*/pack.json' ) ?: array() as $file ) {
			$folder = basename( dirname( $file ) );
			$slug   = sanitize_key( $folder );
			$data   = json_decode( preg_replace( '/^\xEF\xBB\xBF/', '', (string) file_get_contents( $file ) ), true ); // 去掉记事本加的 BOM
			if ( '' === $slug || ! is_array( $data ) || empty( $data['poses'] ) ) {
				continue;
			}
			$data['base']   = $url . '/' . rawurlencode( $folder ) . '/';
			$packs[ $slug ] = $data;
		}
	}
	return $packs;
}

/**
 * 首屏前确定明暗主题，避免闪烁
 */
add_action( 'wp_head', function () {
	$default = meowdown_opt( 'color_scheme' );
	?>
	<script>(function(){try{var s=localStorage.getItem('meowdown-theme');var d=<?php echo wp_json_encode( $default ); ?>;var t=s||(d==='auto'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):d);document.documentElement.dataset.theme=t;}catch(e){}})();</script>
	<meta name="theme-color" content="#f6f6f8" media="(prefers-color-scheme: light)">
	<meta name="theme-color" content="#0e0e0e" media="(prefers-color-scheme: dark)">
	<?php
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\'%3E%3Cpath fill=\'%23D9548C\' d=\'M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.6 4.5c2.1 0 3.6 1.2 5.4 3.2 1.8-2 3.3-3.2 5.4-3.2 3.6 0 5.7 3.8 4.2 7.3C19.5 16.4 12 21 12 21z\'/%3E%3C/svg%3E">' . "\n";
	}
}, 1 );

// 编辑器里使用和前台一致的正文样式
add_action( 'after_setup_theme', function () {
	add_editor_style( 'assets/css/editor.css' );
} );

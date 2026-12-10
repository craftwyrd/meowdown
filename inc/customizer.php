<?php
/**
 * 主题设置：外观 → 自定义 → 「Meowdown 主题设置」
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 所有设置项的默认值
 */
function meowdown_defaults() {
	return array(
		// 外观
		'color_scheme'   => 'auto',
		'brand_suffix'   => '',
		'since'          => '',
		'side_deco'      => true,
		// 首页横幅
		'banner_enable'  => true,
		'banner_image'   => '',
		'banner_zoom'    => 100,
		'banner_pos_x'   => 50,
		'banner_pos_y'   => 50,
		'banner_title'   => '',
		'banner_motto'   => '写代码，也写生活。',
		// 博主信息
		'profile_avatar' => '',
		'profile_name'   => '',
		'profile_role'   => 'Developer',
		'profile_bio'    => '',
		'social_github'  => '',
		'social_gitee'   => '',
		'social_bili'    => '',
		'social_email'   => '',
		'social_rss'     => true,
		// 侧栏
		'side_profile'   => true,
		'side_sites'     => true,
		'side_tags'      => true,
		'side_hot'       => true,
		'side_archive'   => true,
		// 站点跳板
		'portal_inline'  => 1,
		// 文章
		'post_license'   => '本文采用 CC BY-NC-SA 4.0 协议，转载请注明出处。',
		'post_toc'       => true,
		'post_like'      => true,
		'gravatar'       => false,
		'gravatar_url'   => 'https://cravatar.cn/avatar/',
		// 页脚
		'footer_text'    => '',
		'icp'            => '',
		'police_beian'   => '',
		// 网页宠物
		'pet_enable'     => true,
		'pet_name'       => '八条',
		'pet_size'       => 100,
		'pet_pack'       => 'batiao',
		'pet_lines'      => "喵？\n代码写完了吗？\n摸摸头 ♥\n今天也要好好吃饭\n……（发呆中）\n再摸要收费了",
		'pet_skin_idle'  => '',
		'pet_skin_walk'  => '',
		'pet_skin_sleep' => '',
		'pet_skin_drag'  => '',
		// 后台与登录
		'login_style'    => true,
		'login_bg'       => '',
		'admin_scheme'   => true,
		'hide_admin_bar' => true,
	);
}

/**
 * 读取设置
 */
function meowdown_opt( $key ) {
	$defaults = meowdown_defaults();
	return get_theme_mod( 'meowdown_' . $key, $defaults[ $key ] ?? '' );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {
	$d = meowdown_defaults();

	$wp->add_panel( 'meowdown', array(
		'title'    => 'Meowdown 主题设置',
		'priority' => 30,
	) );

	$sections = array(
		'meowdown_look'    => '外观',
		'meowdown_hero'    => '首页横幅',
		'meowdown_profile' => '博主信息与社交',
		'meowdown_side'    => '侧栏与站点跳板',
		'meowdown_post'    => '文章与评论',
		'meowdown_footer'  => '页脚与备案',
		'meowdown_pet'     => '网页宠物',
		'meowdown_admin'   => '后台与登录',
	);
	foreach ( $sections as $id => $title ) {
		$wp->add_section( $id, array( 'title' => $title, 'panel' => 'meowdown' ) );
	}

	/**
	 * 注册一个设置项 + 控件
	 */
	$add = function ( $key, $section, $label, $type = 'text', $extra = array() ) use ( $wp, $d ) {
		$sanitize = array(
			'checkbox' => 'meowdown_sanitize_bool',
			'number'   => 'absint',
			'url'      => 'esc_url_raw',
			'email'    => 'sanitize_email',
			'textarea' => 'sanitize_textarea_field',
			'image'    => 'esc_url_raw',
			'select'   => 'sanitize_key',
			'date'     => 'sanitize_text_field',
		);
		$wp->add_setting( 'meowdown_' . $key, array(
			'default'           => $d[ $key ],
			'sanitize_callback' => $sanitize[ $type ] ?? 'sanitize_text_field',
		) );
		$args = array_merge( array(
			'label'   => $label,
			'section' => $section,
			'type'    => $type,
		), $extra );
		if ( 'image' === $type ) {
			unset( $args['type'] );
			$wp->add_control( new WP_Customize_Image_Control( $wp, 'meowdown_' . $key, $args ) );
		} else {
			$wp->add_control( 'meowdown_' . $key, $args );
		}
	};

	// 外观
	$add( 'color_scheme', 'meowdown_look', '默认配色', 'select', array(
		'choices'     => array( 'auto' => '跟随系统', 'light' => '浅色', 'dark' => '暗色' ),
		'description' => '访客手动切换后会记住自己的选择',
	) );
	$add( 'brand_suffix', 'meowdown_look', '站点名后的小字', 'text', array( 'description' => '留空不显示' ) );
	$add( 'since', 'meowdown_look', '建站日期', 'date', array( 'description' => '用于计算「运行天数」，格式 2024-01-01' ) );
	$add( 'side_deco', 'meowdown_look', '宽屏时页面两侧显示描边小圆点', 'checkbox' );

	// 横幅
	$add( 'banner_enable', 'meowdown_hero', '首页显示大图横幅', 'checkbox', array( 'description' => '只在首页第一页显示；关闭后顶栏改为普通白色导航条' ) );
	$add( 'banner_image', 'meowdown_hero', '横幅图片', 'image', array( 'description' => '建议横图，宽 1920 以上；留空用柔和渐变' ) );
	$add( 'banner_zoom', 'meowdown_hero', '图片缩放（%）', 'number', array(
		'description' => '100 = 刚好铺满。图片边上有黑边或水印时调大（如 150），再用下面的位置把要裁掉的部分挪出画面',
		'input_attrs' => array( 'min' => 100, 'max' => 300, 'step' => 2 ),
	) );
	$add( 'banner_pos_x', 'meowdown_hero', '水平位置（%）', 'number', array( 'description' => '0 = 靠左，50 = 居中，100 = 靠右', 'input_attrs' => array( 'min' => 0, 'max' => 100 ) ) );
	$add( 'banner_pos_y', 'meowdown_hero', '垂直位置（%）', 'number', array( 'description' => '0 = 靠上，50 = 居中，100 = 靠下', 'input_attrs' => array( 'min' => 0, 'max' => 100 ) ) );
	$add( 'banner_title', 'meowdown_hero', '横幅标题', 'text', array( 'description' => '留空使用站点标题' ) );
	$add( 'banner_motto', 'meowdown_hero', '横幅标语', 'text', array( 'description' => '标题下方逐字打出的一句话，留空不显示' ) );

	// 博主
	$add( 'profile_avatar', 'meowdown_profile', '头像', 'image' );
	$add( 'profile_name', 'meowdown_profile', '昵称', 'text', array( 'description' => '留空使用站点标题' ) );
	$add( 'profile_role', 'meowdown_profile', '身份（等宽小字）' );
	$add( 'profile_bio', 'meowdown_profile', '一句话介绍', 'textarea' );
	$add( 'social_github', 'meowdown_profile', 'GitHub 链接', 'url' );
	$add( 'social_gitee', 'meowdown_profile', 'Gitee 链接', 'url' );
	$add( 'social_bili', 'meowdown_profile', 'B 站链接', 'url' );
	$add( 'social_email', 'meowdown_profile', '邮箱', 'email' );
	$add( 'social_rss', 'meowdown_profile', '显示 RSS 订阅', 'checkbox' );

	// 侧栏
	$add( 'side_profile', 'meowdown_side', '显示博主卡片', 'checkbox' );
	$add( 'side_sites', 'meowdown_side', '显示「我的站点」（来自「站点跳板」菜单）', 'checkbox' );
	$add( 'side_tags', 'meowdown_side', '显示标签', 'checkbox' );
	$add( 'side_hot', 'meowdown_side', '显示热门文章（按阅读数）', 'checkbox' );
	$add( 'side_archive', 'meowdown_side', '显示归档', 'checkbox' );
	$add( 'portal_inline', 'meowdown_side', '顶栏直接显示几个站点', 'number', array(
		'description' => '「站点跳板」菜单的前 N 项直接显示在顶栏，其余收进「站点」下拉。菜单项的「CSS 类」可填 icon-video / icon-tool / icon-pulse / icon-book / icon-image / icon-code / icon-music 选择图标，「描述」会显示为副标题。',
		'input_attrs' => array( 'min' => 0, 'max' => 5 ),
	) );

	// 文章
	$add( 'post_toc', 'meowdown_post', '显示文章目录', 'checkbox' );
	$add( 'post_like', 'meowdown_post', '显示点赞按钮', 'checkbox' );
	$add( 'post_license', 'meowdown_post', '文末版权声明', 'textarea', array( 'description' => '留空不显示' ) );
	$add( 'gravatar', 'meowdown_post', '评论使用 Gravatar 头像', 'checkbox', array( 'description' => '关闭时使用昵称首字母头像，不请求任何外部服务' ) );
	$add( 'gravatar_url', 'meowdown_post', 'Gravatar 镜像地址', 'url' );

	// 页脚
	$add( 'footer_text', 'meowdown_footer', '页脚文字', 'text', array( 'description' => '留空显示「© 年份 站点名」' ) );
	$add( 'icp', 'meowdown_footer', 'ICP 备案号' );
	$add( 'police_beian', 'meowdown_footer', '公安备案号' );

	// 宠物
	$add( 'pet_enable', 'meowdown_pet', '启用网页宠物', 'checkbox' );
	$add( 'pet_name', 'meowdown_pet', '宠物名字' );
	$add( 'pet_size', 'meowdown_pet', '宽度（像素）', 'number', array( 'input_attrs' => array( 'min' => 60, 'max' => 240 ) ) );
	$add( 'pet_lines', 'meowdown_pet', '点击时的台词', 'textarea', array( 'description' => '一行一句' ) );
	$packs = array( '' => '不用形象包' );
	foreach ( meowdown_pet_packs() as $slug => $pack ) {
		$packs[ $slug ] = $pack['name'] ?? $slug;
	}
	$add( 'pet_pack', 'meowdown_pet', '形象包', 'select', array(
		'choices'     => $packs,
		'description' => '形象包放在主题的 pets/ 或 wp-content/uploads/meowdown-pets/ 目录下，格式见主题里的 pets/README.md。选中的形象包找不到时，会用下面的自定义图片或内置小猫。',
	) );
	$add( 'pet_skin_idle', 'meowdown_pet', '自定义形象：站立/发呆', 'image', array( 'description' => '不用形象包时生效；四张图都留空使用内置小猫。支持 PNG / GIF / WebP / SVG，朝右绘制；只传这一张也可以，其余状态会复用它。' ) );
	$add( 'pet_skin_walk', 'meowdown_pet', '自定义形象：走路', 'image' );
	$add( 'pet_skin_sleep', 'meowdown_pet', '自定义形象：睡觉', 'image' );
	$add( 'pet_skin_drag', 'meowdown_pet', '自定义形象：被拎起来', 'image' );

	// 后台与登录
	$add( 'login_style', 'meowdown_admin', '登录页使用主题样式', 'checkbox', array( 'description' => 'Logo 依次取：站点 Logo → 博主头像 → 站点图标 → 内置爱心' ) );
	$add( 'login_bg', 'meowdown_admin', '登录页背景图', 'image', array( 'description' => '留空为主题的点阵底纹' ) );
	$add( 'hide_admin_bar', 'meowdown_admin', '前台不显示 WordPress 管理工具栏', 'checkbox', array( 'description' => '登录后改为顶栏右侧的头像菜单（写文章、编辑本页、评论、后台等）' ) );
	$add( 'admin_scheme', 'meowdown_admin', '后台默认使用 Meowdown 配色', 'checkbox', array( 'description' => '对没有自己改过配色的用户生效；每个人也可以在「个人资料 → 管理界面配色方案」里单独选择' ) );
} );

function meowdown_sanitize_bool( $value ) {
	return (bool) $value;
}

<?php
/**
 * Theme features, files and speed.
 *
 * @package AlAnfalDoc
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'alanfal-doc', get_template_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/editor.css' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'custom-logo',
			array(
				'width'       => 600,
				'height'      => 200,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
		register_nav_menus(
			array(
				'primary'         => __( 'Main menu', 'alanfal-doc' ),
				'footer'          => __( 'Footer: useful links', 'alanfal-doc' ),
				'footer-services' => __( 'Footer: services', 'alanfal-doc' ),
			)
		);
	}
);

add_action(
	'after_setup_theme',
	function () {
		$GLOBALS['content_width'] = 780; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	},
	0
);

add_action(
	'widgets_init',
	function () {
		register_sidebar(
			array(
				'name'          => __( 'Blog sidebar', 'alanfal-doc' ),
				'id'            => 'blog',
				'before_widget' => '<div class="side-box %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2>',
				'after_title'   => '</h2>',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory_uri();
		$ver = function ( $file ) {
			return AADT_VERSION . '.' . filemtime( get_template_directory() . $file );
		};
		wp_enqueue_style( 'alanfal-doc', $dir . '/assets/css/main.css', array(), $ver( '/assets/css/main.css' ) );
		// Small enough to travel inside the page: the first view does not wait for a second file.
		wp_style_add_data( 'alanfal-doc', 'path', get_template_directory() . '/assets/css/main.css' );
		wp_enqueue_script(
			'alanfal-doc',
			$dir . '/assets/js/main.js',
			array(),
			$ver( '/assets/js/main.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

/** Animations can be switched off in Al Anfal > Settings; they rest while a page is edited in Elementor. */
add_filter(
	'body_class',
	function ( $c ) {
		$editing = isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only read.
		if ( ! $editing && ( ! function_exists( 'aad_opt' ) || aad_opt( 'motion' ) ) ) {
			$c[] = 'mo';
		}
		return $c;
	}
);

/** The one font file is on this server and is requested early, so text does not jump. */
add_action(
	'wp_head',
	function () {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/montserrat-latin-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#0A5C36">' . "\n";
	},
	1
);

add_filter(
	'styles_inline_size_limit',
	function ( $limit ) {
		return max( (int) $limit, 60000 );
	}
);

/** The browser fetches a page when the visitor points at its link, so the click opens at once. */
add_filter(
	'wp_speculation_rules_configuration',
	function ( $config ) {
		return is_array( $config ) ? array(
			'mode'      => 'prefetch',
			'eagerness' => 'moderate',
		) : $config;
	}
);

/** The logo is shown about 200 pixels wide. */
add_filter(
	'get_custom_logo_image_attributes',
	function ( $attr ) {
		$attr['sizes'] = '200px';
		return $attr;
	}
);

/** Files this theme does not need. */
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	}
);
add_filter( 'emoji_svg_url', '__return_false' );

/** Block styles only where a block needs them, not on every page. */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

add_filter(
	'excerpt_length',
	function () {
		return 28;
	}
);
add_filter(
	'excerpt_more',
	function () {
		return '...';
	}
);

/** Elementor: this theme prints its own page headings. */
add_filter( 'hello_elementor_page_title', '__return_false' );

/** Search shows pages, services, countries, events and articles. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'posts_per_page', 12 );
		}
	}
);

// Links in the dropdowns carry their flag or icon, and a long list is shown in columns.
add_filter(
	'nav_menu_item_title',
	function ( $title, $item, $args, $depth ) {
		if ( ! $depth || ! function_exists( 'aad_flag' ) || empty( $args->theme_location ) || 'primary' !== $args->theme_location ) {
			return $title;
		}
		$pic = '';
		if ( 'aad_country' === $item->object ) {
			$pic = aad_flag( (int) $item->object_id, 24 );
		} elseif ( 'aad_service' === $item->object ) {
			$pic = '<i class="menu-ico">' . aad_icon( (string) get_post_meta( (int) $item->object_id, '_aad_icon', true ) ) . '</i>';
		}
		return $pic . '<span>' . $title . '</span>';
	},
	10,
	4
);
add_filter(
	'wp_nav_menu_objects',
	function ( $items ) {
		$n = array_count_values( array_map( 'intval', wp_list_pluck( $items, 'menu_item_parent' ) ) );
		foreach ( $items as $it ) {
			if ( isset( $n[ $it->ID ] ) && $n[ $it->ID ] > 5 ) {
				$it->classes[] = 'menu-cols';
				$it->classes[] = $n[ $it->ID ] > 10 ? 'menu-cols-3' : 'menu-cols-2';
			}
		}
		return $items;
	}
);

// On a phone the name opens the page and the arrow next to it opens the list below.
add_filter(
	'walker_nav_menu_start_el',
	function ( $html, $item, $depth, $args ) {
		if ( $depth || empty( $args->theme_location ) || 'primary' !== $args->theme_location || ! in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
			return $html;
		}
		/* translators: %s: menu item. */
		return $html . '<button class="sub-btn" type="button" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Show the list: %s', 'alanfal-doc' ), wp_strip_all_tags( $item->title ) ) ) . '"><i aria-hidden="true"></i></button>';
	},
	10,
	4
);

// WordPress marks the blog as the parent of services, countries and events too; only articles belong to it.
add_filter(
	'nav_menu_css_class',
	function ( $classes, $item ) {
		if ( (int) get_option( 'page_for_posts' ) === (int) $item->object_id && ! is_home() && ! is_singular( 'post' ) && ! is_category() && ! is_tag() && ! is_date() ) {
			$classes = array_diff( $classes, array( 'current_page_parent' ) );
		}
		return $classes;
	},
	10,
	2
);

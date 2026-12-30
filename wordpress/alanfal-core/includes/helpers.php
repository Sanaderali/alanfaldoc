<?php
/**
 * Small helpers shared by the plugin and the theme.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Default contact details. Change them in Al Anfal > Settings, not here. */
function aad_defaults() {
	return array(
		'tagline'      => 'Document Clearing & Business Setup in Dubai',
		'email'        => 'hello@alanfaldoc.com',
		'whatsapp'     => '971509529201',
		'wa_message'   => 'Hello Al Anfal Doc, I would like some help.',
		'address'      => 'Dubai, UAE',
		'hours'        => "Mon-Fri: 9:00AM - 6:30PM\nSaturday: 8:30AM - 3:30PM\nSunday: Closed",
		'legal_name'   => 'Al Anfal Documents Clearing Services LLC',
		'about'        => 'Dubai company formation, trade licence renewal, government approvals, document attestation and visa application support for business owners, investors and expatriates.',
		'cta_text'     => 'Get a Free Quote',
		'cta_url'      => '/contact/',
		'notify_email' => '',
		'autoreply'    => '1',
		'facebook'     => '',
		'instagram'    => '',
		'linkedin'     => '',
		'x'            => '',
		'youtube'      => '',
		'tiktok'       => '',
		'ga_id'        => 'G-KVNZMJ27DM',
		'google_code'  => '',
		'bing_code'    => '',
		'header_tpl'   => '',
		'footer_tpl'   => '',
		'fast_mode'    => '1',
		'motion'       => '1',
		'groq_key'     => '',
	);
}

/** One site setting. */
function aad_opt( $key ) {
	$opts = wp_parse_args( (array) get_option( 'aad_settings', array() ), aad_defaults() );
	return isset( $opts[ $key ] ) ? $opts[ $key ] : '';
}

/** All icon shapes. */
function aad_icons() {
	static $icons = null;
	if ( null === $icons ) {
		$icons = require AAD_DIR . 'includes/icons.php';
	}
	return $icons;
}

/** Inline SVG icon (already safe markup from a fixed list). */
function aad_icon( $name, $class = '' ) {
	$icons = aad_icons();
	if ( empty( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( trim( 'aad-i ' . $class ) ) . '" viewBox="' . esc_attr( $icons[ $name ][0] ) . '" aria-hidden="true" focusable="false">' . $icons[ $name ][1] . '</svg>';
}

/** The same icon as a small 3D picture; the flat icon where there is none. */
function aad_icon3d( $name, $size = 64, $class = '' ) {
	static $have = null;
	if ( null === $have ) {
		$have = array_flip( array_map( 'basename', (array) glob( AAD_DIR . 'assets/3d/i-*.webp' ) ) );
	}
	if ( ! isset( $have[ 'i-' . $name . '.webp' ] ) ) {
		return aad_icon( $name, $class );
	}
	return '<img class="' . esc_attr( trim( 'i3 ' . $class ) ) . '" src="' . esc_url( AAD_URL . 'assets/3d/i-' . $name . '.webp' ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
}

/** 3D object: passport, stamp, document, city, globe, plane, key, shield, chat. */
function aad_obj( $name, $class = '', $eager = false ) {
	$dim = array(
		'city'     => array( 660, 840 ),
		'passport' => array( 540, 600 ),
		'stamp'    => array( 540, 600 ),
		'document' => array( 540, 630 ),
		'shield'   => array( 480, 540 ),
		'globe'    => array( 540, 540 ),
	);
	$d   = isset( $dim[ $name ] ) ? $dim[ $name ] : array( 480, 480 );
	return '<img class="' . esc_attr( trim( 'obj obj-' . $name . ' ' . $class ) ) . '" src="' . esc_url( AAD_URL . 'assets/3d/' . $name . '.webp' ) . '" alt="" width="' . $d[0] . '" height="' . $d[1] . '" decoding="async" ' . ( $eager ? 'loading="eager"' . ( 'city' === $name ? ' fetchpriority="high"' : '' ) : 'loading="lazy"' ) . '>';
}

/** The 3D object that fits an icon. */
function aad_obj_for( $icon ) {
	$map = array(
		'passport'     => 'passport id-card address-card people-roof user graduation-cap',
		'stamp'        => 'stamp landmark file-signature scale-balanced gears medal',
		'city'         => 'building building-columns location-dot house briefcase',
		'shield'       => 'shield-heart shield-halved lock',
		'globe'        => 'earth-americas globe chart-line',
		'plane'        => 'plane truck',
		'key'          => 'key user-tie handshake wallet credit-card hand-holding-dollar',
		'chat'         => 'headset comments envelope language',
	);
	foreach ( $map as $obj => $icons ) {
		if ( in_array( $icon, explode( ' ', $icons ), true ) ) {
			return $obj;
		}
	}
	return 'document';
}

/** Icon names for select boxes. */
function aad_icon_choices() {
	$out = array( '' => '-' );
	foreach ( array_keys( aad_icons() ) as $k ) {
		$out[ $k ] = ucwords( str_replace( '-', ' ', $k ) );
	}
	return $out;
}

/**
 * Turn a link setting into a URL. Accepts a string or an Elementor URL value.
 * A link that starts with "/" is relative to this website, so it survives a move to another domain or folder.
 */
function aad_href( $v ) {
	if ( is_array( $v ) ) {
		$v = isset( $v['url'] ) ? $v['url'] : '';
	}
	$v = trim( (string) $v );
	if ( 'whatsapp' === $v ) {
		return aad_wa_link();
	}
	if ( '' !== $v && '/' === $v[0] && 0 !== strpos( $v, '//' ) ) {
		$v = home_url( $v );
	}
	return $v;
}

/** target / rel attributes for a link setting. */
function aad_target( $v ) {
	$ext = is_array( $v ) ? ! empty( $v['is_external'] ) : false;
	return ( $ext || 'whatsapp' === $v || ( is_array( $v ) && isset( $v['url'] ) && 'whatsapp' === $v['url'] ) ) ? ' target="_blank" rel="noopener"' : '';
}

function aad_wa_link( $message = '' ) {
	$n = preg_replace( '/\D+/', '', aad_opt( 'whatsapp' ) );
	return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode( $message ? $message : aad_opt( 'wa_message' ) ) : '';
}

/** WhatsApp number as people read it. */
function aad_wa_show() {
	$n = preg_replace( '/\D+/', '', aad_opt( 'whatsapp' ) );
	return $n ? ( preg_match( '/^971(\d{2})(\d{3})(\d{4})$/', $n, $m ) ? "+971 $m[1] $m[2] $m[3]" : '+' . $n ) : '';
}

/** Heading text: line breaks are kept and *words between stars* get the highlight colour. */
function aad_title( $t ) {
	$t = nl2br( esc_html( trim( (string) $t ) ), false );
	return preg_replace( '/\*([^*]+)\*/', '<span class="hl">$1</span>', $t );
}

/** Button. $style: primary | cta | outline | light | link */
function aad_btn( $text, $url, $style = 'primary' ) {
	$href = aad_href( $url );
	if ( '' === trim( (string) $text ) || '' === $href ) {
		return '';
	}
	$class = 'link' === $style ? 'text-link' : 'btn btn-' . $style;
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $href ) . '"' . aad_target( $url ) . '>' . esc_html( $text ) . '<i class="arr" aria-hidden="true"></i></a>';
}

/** Post meta that is always an array. */
function aad_list( $post_id, $key ) {
	$v = get_post_meta( $post_id, $key, true );
	return is_array( $v ) ? $v : array();
}

/** Published posts of a type, cached per request, with their pictures. */
function aad_posts( $type, $args = array() ) {
	static $cache = array();
	$args = wp_parse_args(
		$args,
		array(
			'post_type'        => $type,
			'post_status'      => 'publish',
			'numberposts'      => 200,
			'orderby'          => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'suppress_filters' => false,
		)
	);
	$key  = md5( wp_json_encode( $args ) );
	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = aad_prime_covers( get_posts( $args ) );
	}
	return $cache[ $key ];
}

/** Read the pictures of many items with two queries instead of two for each card. */
function aad_prime_covers( $posts ) {
	$ids = array();
	foreach ( $posts as $p ) {
		$ids[] = (int) get_post_thumbnail_id( $p );
	}
	$ids = array_filter( array_unique( $ids ) );
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
	return $posts;
}

/** Find a published item by its URL slug. */
function aad_by_slug( $type, $slug ) {
	foreach ( aad_posts( $type ) as $p ) {
		if ( $p->post_name === $slug ) {
			return $p;
		}
	}
	return null;
}

/** Items marked "Featured" first, then the rest. */
function aad_featured( $type, $n ) {
	$star = array();
	$rest = array();
	foreach ( aad_posts( $type ) as $p ) {
		if ( get_post_meta( $p->ID, '_aad_featured', true ) ) {
			$star[] = $p;
		} else {
			$rest[] = $p;
		}
	}
	return array_slice( array_merge( $star, $rest ), 0, max( 1, (int) $n ) );
}

/** Flag image URL of a country: own image, or the bundled flag by its two-letter code. */
function aad_flag_url( $post_id ) {
	$own = get_post_meta( $post_id, '_aad_flag_image', true );
	if ( $own ) {
		return aad_href( $own );
	}
	$code = strtolower( preg_replace( '/[^a-z]/i', '', (string) get_post_meta( $post_id, '_aad_flag', true ) ) );
	return $code && file_exists( AAD_DIR . 'assets/flags/' . $code . '.svg' ) ? AAD_URL . 'assets/flags/' . $code . '.svg' : '';
}

function aad_flag( $post_id, $w = 32 ) {
	$u = aad_flag_url( $post_id );
	return $u ? '<img class="flag" src="' . esc_url( $u ) . '" alt="" width="' . (int) $w . '" height="' . (int) round( $w * 0.75 ) . '" loading="lazy" decoding="async">' : '';
}

/**
 * Card picture: the featured image when there is one, otherwise a light drawn cover with the item's icon.
 */
function aad_cover( $post, $size = 'medium_large' ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( has_post_thumbnail( $post ) ) {
		return '<div class="cover">' . get_the_post_thumbnail( $post, $size, array( 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 92vw, 460px' ) ) . '</div>';
	}
	$icon = get_post_meta( $post->ID, '_aad_icon', true );
	if ( ! $icon ) {
		$icon = 'aad_event' === $post->post_type ? 'calendar-days' : 'newspaper';
		if ( 'post' === $post->post_type ) {
			$cats = get_the_category( $post->ID );
			$map  = array(
				'visa'                    => 'passport',
				'banking'                 => 'building-columns',
				'company-formation'       => 'building',
				'licensing-ejari'         => 'id-card',
				'investment-holding'      => 'chart-line',
				'documents-attestation'   => 'file-circle-check',
				'documents'               => 'file-circle-check',
				'country-guides'          => 'earth-americas',
			);
			if ( $cats && isset( $map[ $cats[0]->slug ] ) ) {
				$icon = $map[ $cats[0]->slug ];
			}
		}
	}
	return aad_cover_art( $icon, $post->ID );
}

function aad_cover_art( $icon, $seed = 0 ) {
	return '<div class="cover cover-art cover-' . ( 1 + ( absint( $seed ) % 4 ) ) . '" aria-hidden="true">' . aad_icon3d( $icon, 128 ) . '</div>';
}

/** Image from an Elementor media value, a URL or an attachment ID. */
function aad_img( $v, $alt = '', $size = 'large', $eager = false ) {
	$id  = is_array( $v ) && ! empty( $v['id'] ) ? (int) $v['id'] : 0;
	$att = $eager ? array(
		'loading'       => 'eager',
		'fetchpriority' => 'high',
	) : array( 'loading' => 'lazy' );
	if ( $id ) {
		if ( $alt ) {
			$att['alt'] = $alt;
		}
		$html = wp_get_attachment_image( $id, $size, false, $att );
		if ( $html ) {
			return $html;
		}
	}
	$u = aad_href( $v );
	if ( ! $u ) {
		return '';
	}
	$dim = false !== strpos( $u, 'hero-team.webp' ) ? ' width="1400" height="650" srcset="' . esc_url( AAD_URL . 'assets/img/hero-team-800.webp' ) . ' 800w, ' . esc_url( $u ) . ' 1400w" sizes="(max-width: 1000px) 100vw, 780px"' : '';
	if ( 0 === strpos( $u, AAD_URL . 'assets/photos/' ) ) {
		$dim = ' width="' . ( preg_match( '/(free-quote|whatsapp)/', $u ) ? '1200" height="800' : '720" height="900' ) . '" srcset="' . esc_url( str_replace( '.webp', '-s.webp', $u ) ) . ( preg_match( '/(free-quote|whatsapp)/', $u ) ? ' 640w, ' . esc_url( $u ) . ' 1200w" sizes="(max-width: 900px) 100vw, 760px"' : ' 384w, ' . esc_url( $u ) . ' 720w" sizes="(max-width: 900px) 62vw, 230px"' );
	}
	return '<img src="' . esc_url( $u ) . '" alt="' . esc_attr( $alt ) . '"' . $dim . ' decoding="async" ' . ( $eager ? 'loading="eager"' . ( 'city' === $name ? ' fetchpriority="high"' : '' ) : 'loading="lazy"' ) . '>';
}

/** Social profiles that have a link. */
function aad_social_links() {
	$out = array();
	foreach ( array(
		'facebook'  => array( 'Facebook', 'facebook-f' ),
		'instagram' => array( 'Instagram', 'instagram' ),
		'linkedin'  => array( 'LinkedIn', 'linkedin-in' ),
		'x'         => array( 'X', 'x-twitter' ),
		'youtube'   => array( 'YouTube', 'youtube' ),
		'tiktok'    => array( 'TikTok', 'tiktok' ),
	) as $k => $d ) {
		if ( aad_opt( $k ) ) {
			$out[] = array(
				'url'   => aad_opt( $k ),
				'label' => $d[0],
				'icon'  => $d[1],
			);
		}
	}
	return $out;
}

/** Content links are stored as "/services/..." so they work on any domain; complete them when a page is shown. */
function aad_fix_links( $html ) {
	return preg_replace_callback(
		'#href="(/(?!/)[^"]*)"#',
		function ( $m ) {
			$p = $m[1];
			if ( ! preg_match( '/[?#.]/', $p ) ) {
				$p = trailingslashit( $p );
			}
			return 'href="' . esc_url( home_url( $p ) ) . '"';
		},
		(string) $html
	);
}
add_filter( 'the_content', 'aad_fix_links', 20 );
add_filter( 'elementor/frontend/the_content', 'aad_fix_links', 20 );

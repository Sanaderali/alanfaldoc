<?php
/**
 * Content types, categories and web addresses (same addresses as the previous website).
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Slug => settings of every public type. */
function aad_types() {
	return array(
		'aad_service' => array( __( 'Services', 'alanfal-core' ), __( 'Service', 'alanfal-core' ), 'services', 'dashicons-portfolio', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'elementor' ) ),
		'aad_landing' => array( __( 'Service × Country', 'alanfal-core' ), __( 'Service × Country page', 'alanfal-core' ), '', 'dashicons-networking', array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'elementor' ) ),
		'aad_country' => array( __( 'Countries', 'alanfal-core' ), __( 'Country', 'alanfal-core' ), 'countries', 'dashicons-admin-site-alt3', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'elementor' ) ),
		'aad_region'  => array( __( 'Regions', 'alanfal-core' ), __( 'Region page', 'alanfal-core' ), '', 'dashicons-location-alt', array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'elementor' ) ),
		'aad_event'   => array( __( 'Events', 'alanfal-core' ), __( 'Event', 'alanfal-core' ), 'events', 'dashicons-calendar-alt', array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'elementor' ) ),
		'aad_faq'     => array( __( 'FAQs', 'alanfal-core' ), __( 'Question', 'alanfal-core' ), false, 'dashicons-editor-help', array( 'title', 'editor', 'page-attributes' ) ),
		'aad_review'  => array( __( 'Reviews', 'alanfal-core' ), __( 'Review', 'alanfal-core' ), false, 'dashicons-star-filled', array( 'title', 'editor', 'thumbnail', 'page-attributes' ) ),
	);
}

function aad_register_types() {
	$pos = 21;
	foreach ( aad_types() as $type => $t ) {
		$public = false !== $t[2];
		register_post_type(
			$type,
			array(
				'labels'              => array(
					'name'          => $t[0],
					'singular_name' => $t[1],
					/* translators: %s: item name. */
					'add_new_item'  => sprintf( __( 'Add %s', 'alanfal-core' ), $t[1] ),
					/* translators: %s: item name. */
					'edit_item'     => sprintf( __( 'Edit %s', 'alanfal-core' ), $t[1] ),
					/* translators: %s: item name. */
					'search_items'  => sprintf( __( 'Search %s', 'alanfal-core' ), $t[0] ),
				),
				'public'              => $public,
				'show_ui'             => true,
				'show_in_rest'        => true,
				'publicly_queryable'  => $public,
				'exclude_from_search' => ! $public,
				'has_archive'         => false,
				'menu_icon'           => $t[3],
				'menu_position'       => $pos++,
				'supports'            => $t[4],
				'rewrite'             => $public ? array(
					'slug'       => $t[2] ? $t[2] : $type,
					'with_front' => false,
				) : false,
			)
		);
	}
	register_taxonomy(
		'aad_service_group',
		'aad_service',
		array(
			'label'             => __( 'Service groups', 'alanfal-core' ),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
		)
	);
	register_taxonomy(
		'aad_event_type',
		'aad_event',
		array(
			'label'             => __( 'Event types', 'alanfal-core' ),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
		)
	);
	register_taxonomy(
		'aad_faq_group',
		'aad_faq',
		array(
			'label'             => __( 'FAQ groups', 'alanfal-core' ),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'aad_register_types', 5 );

/**
 * /services/<service>/<country>/ and /countries/<country>/<region>/.
 * The stored slug is "<first>-<second>", which lets WordPress find the page without an extra query.
 */
function aad_rewrite_rules() {
	$skip = '(?!feed/?$|embed/?$|trackback/?$|page/|\d+/?$)';
	add_rewrite_rule( '^services/([^/]+)/' . $skip . '([^/]+)/?$', 'index.php?aad_landing=$matches[1]-$matches[2]', 'top' );
	add_rewrite_rule( '^countries/([^/]+)/' . $skip . '([^/]+)/?$', 'index.php?aad_region=$matches[1]-$matches[2]', 'top' );
	add_rewrite_rule( '^blog/page/(\d+)/?$', 'index.php?pagename=blog&paged=$matches[1]', 'top' );
	add_rewrite_rule( '^llms\.txt$', 'index.php?aad_llms=1', 'top' );
}
add_action( 'init', 'aad_rewrite_rules', 6 );

add_filter(
	'query_vars',
	function ( $v ) {
		$v[] = 'aad_llms';
		return $v;
	}
);

add_filter(
	'post_type_link',
	function ( $link, $post ) {
		if ( 'aad_landing' === $post->post_type || 'aad_region' === $post->post_type ) {
			$first = (string) get_post_meta( $post->ID, 'aad_landing' === $post->post_type ? '_aad_service' : '_aad_country', true );
			if ( $first && 0 === strpos( $post->post_name, $first . '-' ) && get_option( 'permalink_structure' ) ) {
				$base = 'aad_landing' === $post->post_type ? 'services' : 'countries';
				return home_url( user_trailingslashit( "$base/$first/" . substr( $post->post_name, strlen( $first ) + 1 ) ) );
			}
		}
		return $link;
	},
	10,
	2
);

/** Keep the slug of Service × Country and Region pages in step with the chosen service / country. */
function aad_sync_slug( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'auto-draft' === $post->post_status ) {
		return;
	}
	if ( 'aad_landing' === $post->post_type ) {
		$a = get_post_meta( $post_id, '_aad_service', true );
		$b = get_post_meta( $post_id, '_aad_country', true );
	} elseif ( 'aad_region' === $post->post_type ) {
		$a = get_post_meta( $post_id, '_aad_country', true );
		$b = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
		if ( $a && 0 === strpos( $b, $a . '-' ) ) {
			return;
		}
	} else {
		return;
	}
	if ( $a && $b && $post->post_name !== "$a-$b" ) {
		wp_update_post(
			array(
				'ID'        => $post_id,
				'post_name' => "$a-$b",
			)
		);
	}
}

/** Useful columns in the admin lists. */
add_filter(
	'manage_aad_event_posts_columns',
	function ( $c ) {
		$c['aad_when'] = __( 'Date', 'alanfal-core' ) . ' / ' . __( 'Seats', 'alanfal-core' );
		return $c;
	}
);
add_action(
	'manage_aad_event_posts_custom_column',
	function ( $col, $id ) {
		if ( 'aad_when' === $col ) {
			echo esc_html( aad_event_when( $id ) );
			$cap = (int) get_post_meta( $id, '_aad_capacity', true );
			echo '<br>' . esc_html( aad_event_booked( $id ) . ( $cap ? ' / ' . $cap : '' ) );
		}
	},
	10,
	2
);

/** Events, FAQs and reviews open in the simple editor, with their details directly under the text. */
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $type ) {
		return in_array( $type, array( 'aad_event', 'aad_faq', 'aad_review' ), true ) ? false : $use;
	},
	10,
	2
);

/** Header lines nobody needs. */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );

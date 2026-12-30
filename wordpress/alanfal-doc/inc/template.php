<?php
/**
 * Helpers for the templates. They work without the Al Anfal Core plugin too.
 *
 * @package AlAnfalDoc
 */

defined( 'ABSPATH' ) || exit;

/** Is the companion plugin active? */
function aadt_core() {
	return function_exists( 'aad_opt' );
}

function aadt_opt( $key ) {
	return aadt_core() ? aad_opt( $key ) : '';
}

function aadt_icon( $name ) {
	return aadt_core() ? aad_icon( $name ) : '';
}

/** Print an Elementor template chosen in Al Anfal > Settings. Returns false when none is set. */
function aadt_elementor_part( $key ) {
	$id = (int) aadt_opt( $key );
	if ( ! $id || ! did_action( 'elementor/loaded' ) || 'publish' !== get_post_status( $id ) || get_queried_object_id() === $id ) {
		return false;
	}
	$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id );
	if ( ! $html ) {
		return false;
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
	return true;
}

/** Breadcrumb line. */
function aadt_crumbs() {
	if ( ! aadt_core() || is_front_page() ) {
		return;
	}
	$t = aad_trail();
	echo '<nav class="crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'alanfal-doc' ) . '"><ol>';
	foreach ( $t as $i => $c ) {
		$last = count( $t ) - 1 === $i;
		echo '<li>' . ( $last || ! $c[1] ? '<span' . ( $last ? ' aria-current="page"' : '' ) . '>' . esc_html( wp_strip_all_tags( $c[0] ) ) . '</span>' : '<a href="' . esc_url( $c[1] ) . '">' . esc_html( wp_strip_all_tags( $c[0] ) ) . '</a>' ) . '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Top band of a page. $a: eyebrow, title, text, buttons (HTML), art (HTML).
 */
function aadt_hero( $a ) {
	$a = wp_parse_args(
		$a,
		array(
			'eyebrow' => '',
			'title'   => '',
			'text'    => '',
			'buttons' => '',
			'art'     => '',
		)
	);
	echo '<section class="page-hero"><div class="wrap"><div>';
	aadt_crumbs();
	echo $a['eyebrow'] ? '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '';
	echo '<h1>' . esc_html( $a['title'] ) . '</h1>';
	echo $a['text'] ? '<p class="lead">' . esc_html( $a['text'] ) . '</p>' : '';
	echo $a['buttons'] ? '<div class="actions">' . $a['buttons'] . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with aad_btn().
	echo '</div>' . ( $a['art'] ? '<div class="page-hero-art">' . ( aadt_core() ? aad_art3( $a['art'], aadt_obj() ) : $a['art'] ) . '</div>' : '' ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with aad_cover().
}

/** The 3D object that belongs to this page. */
function aadt_obj() {
	$id   = is_singular() ? get_queried_object_id() : 0;
	$type = $id ? get_post_type( $id ) : '';
	if ( 'aad_service' === $type ) {
		return aad_obj_for( (string) get_post_meta( $id, '_aad_icon', true ) );
	}
	if ( 'aad_landing' === $type ) {
		$sv = aad_by_slug( 'aad_service', get_post_meta( $id, '_aad_service', true ) );
		return $sv ? aad_obj_for( (string) get_post_meta( $sv->ID, '_aad_icon', true ) ) : 'document';
	}
	if ( in_array( $type, array( 'aad_country', 'aad_region' ), true ) ) {
		return 'plane';
	}
	return 'aad_event' === $type || is_404() ? 'chat' : ( 'post' === $type ? array( 'document', 'stamp', 'passport', 'key' )[ $id % 4 ] : 'document' );
}

/** Quote + WhatsApp buttons. */
function aadt_cta_buttons() {
	return aadt_core() ? aad_btn( aad_opt( 'cta_text' ), aad_opt( 'cta_url' ), 'cta' ) . ( aad_opt( 'whatsapp' ) ? aad_btn( __( 'WhatsApp', 'alanfal-doc' ), 'whatsapp', 'outline' ) : '' ) : '';
}

/** "Written by ... Last updated ..." */
function aadt_byline( $id ) {
	$who = get_post_meta( $id, '_aad_author', true );
	echo '<p class="byline">';
	/* translators: %s: author. */
	echo esc_html( sprintf( __( 'Written by %s', 'alanfal-doc' ), $who ? $who : get_bloginfo( 'name' ) ) ) . ' <span aria-hidden="true">·</span> ';
	/* translators: %s: date. */
	echo esc_html( sprintf( __( 'Updated %s', 'alanfal-doc' ), get_the_modified_date( '', $id ) ) ) . '</p>';
}

/** Quick answer, key takeaways and the at-a-glance table. */
function aadt_summary( $id ) {
	if ( ! aadt_core() ) {
		return;
	}
	$answer = get_post_meta( $id, '_aad_answer', true );
	$points = aad_list( $id, '_aad_takeaways' );
	$table  = aad_list( $id, '_aad_table' );
	if ( $answer ) {
		echo '<div class="answer"><h2>' . esc_html__( 'Quick answer', 'alanfal-doc' ) . '</h2><p>' . esc_html( $answer ) . '</p></div>';
	}
	if ( $points ) {
		echo '<div class="points"><h2>' . esc_html__( 'Key takeaways', 'alanfal-doc' ) . '</h2><ul>';
		foreach ( $points as $p ) {
			echo '<li>' . aadt_icon( 'circle-check' ) . '<span>' . esc_html( $p ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul></div>';
	}
	aadt_table( $table, __( 'At a glance', 'alanfal-doc' ) );
}

function aadt_table( $rows, $title ) {
	if ( ! $rows ) {
		return;
	}
	echo '<div class="glance"><h2>' . esc_html( $title ) . '</h2><table><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><th scope="row">' . esc_html( $r['label'] ) . '</th><td>' . esc_html( $r['value'] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function aadt_sources( $id ) {
	$rows = aadt_core() ? aad_list( $id, '_aad_sources' ) : array();
	if ( ! $rows ) {
		return;
	}
	echo '<div class="sources"><h2>' . esc_html__( 'Sources', 'alanfal-doc' ) . '</h2><ul>';
	foreach ( $rows as $r ) {
		echo '<li><a href="' . esc_url( $r['url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $r['title'] ) . '</a></li>';
	}
	echo '</ul></div>';
}

function aadt_faqs( $id, $title ) {
	$rows = aadt_core() ? aad_list( $id, '_aad_faqs' ) : array();
	if ( $rows ) {
		echo '<section class="page-faqs"><h2>' . esc_html( $title ) . '</h2>' . aad_accordion( $rows ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/** Small links with a flag. $items: posts, $label: callback for the text, $flag: callback for the country post ID. */
function aadt_chips( $title, $intro, $items ) {
	if ( ! $items ) {
		return;
	}
	echo '<section class="chips-box"><h2>' . esc_html( $title ) . '</h2>' . ( $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' ) . '<ul class="chips">';
	foreach ( $items as $i ) {
		echo '<li><a href="' . esc_url( $i['url'] ) . '">' . ( empty( $i['flag'] ) ? '' : aad_flag( $i['flag'], 20 ) ) . esc_html( $i['label'] ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</ul></section>';
}

/** Service × Country pages for one service or one country. */
function aadt_landings( $by, $slug, $skip = 0 ) {
	return get_posts(
		array(
			'post_type'   => 'aad_landing',
			'numberposts' => 60,
			'exclude'     => $skip ? array( $skip ) : array(),
			'orderby'     => 'title',
			'order'       => 'ASC',
			'meta_key'    => '_aad_' . $by, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
}

/** Sidebar of services, countries and similar pages. */
function aadt_side( $current = '' ) {
	if ( ! aadt_core() ) {
		return;
	}
	echo '<aside class="side"><div class="side-box side-cta"><h2>' . esc_html__( 'Get a free quote', 'alanfal-doc' ) . '</h2><p>' . esc_html__( 'We confirm the steps, documents and fees in writing before any work starts.', 'alanfal-doc' ) . '</p>' . aadt_cta_buttons() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<nav class="side-box" aria-label="' . esc_attr__( 'Services', 'alanfal-doc' ) . '"><h2>' . esc_html__( 'All services', 'alanfal-doc' ) . '</h2><ul class="side-list">';
	foreach ( aad_featured( 'aad_service', 100 ) as $p ) {
		echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '"' . ( $p->post_name === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( get_the_title( $p ) ) . '</a></li>';
	}
	echo '</ul></nav></aside>';
}

/** Pages built with Elementor carry their own layout: no title band and no narrow column. */
function aadt_is_built( $id ) {
	return aadt_core() ? aad_is_built( $id ) : 'builder' === get_post_meta( $id, '_elementor_edit_mode', true );
}

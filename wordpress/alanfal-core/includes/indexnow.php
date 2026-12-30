<?php
/**
 * IndexNow: tells Bing (and the engines that share its list) about a new or changed page at once.
 * Bing's index also feeds Copilot and other assistants. Google does not take part in IndexNow.
 *
 * @package alanfal-core
 */

defined( 'ABSPATH' ) || exit;

/** The key is public by design: the engines read it back from /<key>.txt to see that the site sent the message. */
function aad_indexnow_key() {
	$k = (string) get_option( 'aad_indexnow_key' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $k ) ) {
		$k = md5( wp_generate_password( 64, true, true ) );
		update_option( 'aad_indexnow_key', $k );
	}
	return $k;
}

add_action(
	'init',
	function () {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared.
		if ( preg_match( '#^/[a-f0-9]{32}\.txt$#', $path ) && '/' . aad_indexnow_key() . '.txt' === $path ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo aad_indexnow_key(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hex digits.
			exit;
		}
	},
	1
);

/** Collects addresses; one message a few minutes later carries them all. */
function aad_indexnow_add( $url ) {
	$q = (array) get_option( 'aad_indexnow_queue', array() );
	if ( $url && ! in_array( $url, $q, true ) && count( $q ) < 1000 ) {
		$q[] = $url;
		update_option( 'aad_indexnow_queue', array_values( array_filter( $q ) ), false );
	}
	if ( ! wp_next_scheduled( 'aad_indexnow_send' ) ) {
		wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, 'aad_indexnow_send' );
	}
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' === $new && is_post_type_viewable( $post->post_type ) && 'attachment' !== $post->post_type && ! get_post_meta( $post->ID, '_aad_noindex', true ) ) {
			aad_indexnow_add( get_permalink( $post ) );
		}
	},
	20,
	3
);

/** Sends the list. Kept for another try when the service does not answer. */
function aad_indexnow_send() {
	$q    = array_values( array_filter( (array) get_option( 'aad_indexnow_queue', array() ) ) );
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! $q || ! get_option( 'blog_public' ) || ! strpos( $host, '.' ) ) {
		return;
	}
	$r    = wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout' => 15,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode(
				array(
					'host'        => $host,
					'key'         => aad_indexnow_key(),
					'keyLocation' => home_url( '/' . aad_indexnow_key() . '.txt' ),
					'urlList'     => $q,
				)
			),
		)
	);
	$code = is_wp_error( $r ) ? $r->get_error_message() : (int) wp_remote_retrieve_response_code( $r );
	update_option( 'aad_indexnow_last', array( 'time' => time(), 'code' => $code, 'count' => count( $q ) ), false );
	if ( 200 === $code || 202 === $code ) {
		update_option( 'aad_indexnow_queue', array_values( array_diff( (array) get_option( 'aad_indexnow_queue', array() ), $q ) ), false );
	} elseif ( 422 === $code ) {
		update_option( 'aad_indexnow_queue', array(), false );
	} elseif ( ! wp_next_scheduled( 'aad_indexnow_send' ) ) {
		wp_schedule_single_event( time() + 6 * HOUR_IN_SECONDS, 'aad_indexnow_send' );
	}
}
add_action( 'aad_indexnow_send', 'aad_indexnow_send' );

<?php
/**
 * Limits on the server: how often one visitor may send forms, comments, searches, API requests and logins.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Name of a counter. Only a scrambled form of the address is kept. */
function aad_limit_key( $what, $who = null ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'aad_rl_' . $what . '_' . substr( wp_hash( null === $who ? $ip : $who ), 0, 20 );
}

/** How often something happened in the running period. */
function aad_limit_count( $key ) {
	if ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) {
		return (int) apcu_fetch( $key );
	}
	$v = get_transient( $key );
	return is_array( $v ) && $v[1] > time() ? (int) $v[0] : 0;
}

/** Count one more. The period starts with the first one and is not made longer by the next ones. */
function aad_limit_hit( $key, $seconds ) {
	if ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) {
		apcu_add( $key, 0, $seconds );
		return (int) apcu_inc( $key );
	}
	$v = get_transient( $key );
	$v = is_array( $v ) && $v[1] > time() ? array( $v[0] + 1, $v[1] ) : array( 1, time() + $seconds );
	set_transient( $key, $v, max( 1, $v[1] - time() ) );
	return $v[0];
}

/** Count this request and say whether it is one too many. */
function aad_too_many( $what, $max, $seconds, $who = null ) {
	return aad_limit_hit( aad_limit_key( $what, $who ), $seconds ) > $max;
}

function aad_limit_text() {
	return __( 'Too many requests. Please wait a little and try again, or contact us on WhatsApp.', 'alanfal-core' );
}

/** Searches are not taken from the page cache, so they are the easiest way to keep the server busy. */
add_action(
	'template_redirect',
	function () {
		if ( is_search() && ! is_user_logged_in() && aad_too_many( 'search', 20, MINUTE_IN_SECONDS ) ) {
			do_action( 'litespeed_control_set_nocache', 'limit' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- LiteSpeed Cache.
			header( 'Retry-After: 60' );
			wp_die( esc_html( aad_limit_text() ), '', array( 'response' => 429 ) );
		}
	},
	1
);

/** Public API: 60 requests a minute; the list of user names is not public. */
add_filter(
	'rest_pre_dispatch',
	function ( $result ) {
		if ( null === $result && ! is_user_logged_in() && aad_too_many( 'api', 60, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'rate', aad_limit_text(), array( 'status' => 429 ) );
		}
		return $result;
	}
);
add_filter(
	'rest_endpoints',
	function ( $e ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $e ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $e[ $route ] );
				}
			}
		}
		return $e;
	}
);

add_action(
	'pre_comment_on_post',
	function () {
		if ( ! current_user_can( 'moderate_comments' ) && aad_too_many( 'comment', 5, 10 * MINUTE_IN_SECONDS ) ) {
			wp_die( esc_html( aad_limit_text() ), '', array( 'response' => 429, 'back_link' => true ) );
		}
	}
);

/** Login: after 8 wrong passwords the address waits up to 15 minutes, even with the right one. */
add_action(
	'wp_login_failed',
	function () {
		aad_limit_hit( aad_limit_key( 'login' ), 15 * MINUTE_IN_SECONDS );
	}
);
add_filter(
	'authenticate',
	function ( $user ) {
		return aad_limit_count( aad_limit_key( 'login' ) ) >= 8 ? new WP_Error( 'rate', __( 'Too many wrong passwords. Please try again in 15 minutes.', 'alanfal-core' ) ) : $user;
	},
	99
);
add_action(
	'lostpassword_post',
	function ( $errors ) {
		if ( is_wp_error( $errors ) && aad_too_many( 'lost', 5, HOUR_IN_SECONDS ) ) {
			$errors->add( 'rate', aad_limit_text() );
		}
	}
);

/** Changes made from the terminal or by cron: tell the web server to forget what it keeps in memory. */
if ( 'cli' === PHP_SAPI && defined( 'AAD_OBJECT_CACHE' ) ) {
	add_filter(
		'query',
		function ( $sql ) {
			static $done = false;
			if ( ! $done && preg_match( '/^\s*(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE)\b/i', $sql ) ) {
				$done = true;
				add_action( 'shutdown', 'wp_cache_flush', 9999 );
			}
			return $sql;
		}
	);
}

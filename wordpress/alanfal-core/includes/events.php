<?php
/**
 * Event dates, lists, seats and the "add to calendar" file.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Start / end as a timestamp in the website's time zone (0 = to be announced). */
function aad_event_time( $id, $end = false ) {
	$v = get_post_meta( $id, $end ? '_aad_end' : '_aad_start', true );
	if ( ! $v ) {
		return 0;
	}
	try {
		return ( new DateTimeImmutable( $v, wp_timezone() ) )->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

function aad_event_when( $id ) {
	$s = aad_event_time( $id );
	if ( ! $s ) {
		return __( 'Date to be announced', 'alanfal-core' );
	}
	$e   = aad_event_time( $id, true );
	$d   = get_option( 'date_format' );
	$t   = get_option( 'time_format' );
	$out = wp_date( $d, $s ) . ', ' . wp_date( $t, $s );
	if ( $e > $s ) {
		$out .= ' - ' . ( wp_date( 'Ymd', $e ) === wp_date( 'Ymd', $s ) ? wp_date( $t, $e ) : wp_date( $d, $e ) . ', ' . wp_date( $t, $e ) );
	}
	return $out;
}

/** An event is past when its end (or the end of its start day) has gone by. */
function aad_event_past( $id ) {
	$s = aad_event_time( $id );
	if ( ! $s ) {
		return false;
	}
	$e = aad_event_time( $id, true );
	if ( ! $e ) {
		$e = ( new DateTimeImmutable( wp_date( 'Y-m-d', $s ) . ' 23:59:59', wp_timezone() ) )->getTimestamp();
	}
	return $e < time();
}

/** Upcoming events by date (undated ones last) or past events, newest first. */
function aad_events( $n = 0, $when = 'upcoming', $type = '' ) {
	$args = array();
	if ( $type ) {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small list.
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'aad_event_type',
				'field'    => 'slug',
				'terms'    => $type,
			),
		);
	}
	$list = array_filter(
		aad_posts( 'aad_event', $args ),
		function ( $p ) use ( $when ) {
			return 'all' === $when || ( 'past' === $when ) === aad_event_past( $p->ID );
		}
	);
	usort(
		$list,
		function ( $a, $b ) use ( $when ) {
			$x = aad_event_time( $a->ID );
			$y = aad_event_time( $b->ID );
			$x = $x ? $x : PHP_INT_MAX;
			$y = $y ? $y : PHP_INT_MAX;
			return 'past' === $when ? $y <=> $x : $x <=> $y;
		}
	);
	return $n ? array_slice( $list, 0, (int) $n ) : $list;
}

function aad_event_booked( $id ) {
	return (int) get_post_meta( $id, '_aad_booked', true );
}

/** open | full | closed | past */
function aad_event_state( $id ) {
	if ( aad_event_past( $id ) ) {
		return 'past';
	}
	if ( get_post_meta( $id, '_aad_closed', true ) ) {
		return 'closed';
	}
	$cap = (int) get_post_meta( $id, '_aad_capacity', true );
	return $cap && aad_event_booked( $id ) >= $cap ? 'full' : 'open';
}

/** /events/<slug>/?ics=1 downloads a calendar file. */
add_action(
	'template_redirect',
	function () {
		if ( ! is_singular( 'aad_event' ) || ! isset( $_GET['ics'] ) || post_password_required() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$id = get_queried_object_id();
		$s  = aad_event_time( $id );
		if ( ! $s ) {
			return;
		}
		$e   = aad_event_time( $id, true );
		$esc = function ( $t ) {
			return str_replace( array( '\\', ';', ',', "\r", "\n" ), array( '\\\\', '\;', '\,', '', '\n' ), html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) );
		};
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $id ) ) . '.ics"' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text calendar file.
		echo implode(
			"\r\n",
			array(
				'BEGIN:VCALENDAR',
				'VERSION:2.0',
				'PRODID:-//Al Anfal Doc//Events//EN',
				'BEGIN:VEVENT',
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar file (text/calendar), values are escaped for that format.
				'UID:event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
				'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
				'DTSTART:' . gmdate( 'Ymd\THis\Z', $s ),
				'DTEND:' . gmdate( 'Ymd\THis\Z', $e > $s ? $e : $s + HOUR_IN_SECONDS ),
				'SUMMARY:' . $esc( get_post_field( 'post_title', $id ) ),
				'LOCATION:' . $esc( trim( get_post_meta( $id, '_aad_venue', true ) . ', ' . get_post_meta( $id, '_aad_address', true ), ', ' ) ),
				'URL:' . get_permalink( $id ),
		// phpcs:enable
				'END:VEVENT',
				'END:VCALENDAR',
				'',
			)
		);
		exit;
	}
);

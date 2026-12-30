<?php
/**
 * Work in the background: the visitor gets an answer at once, emails go out afterwards.
 * A job that fails is tried again after 1, 5, 25 and 125 minutes. Runs right after the answer and every 5 minutes by cron.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, fixed name.

const AAD_QUEUE_TRIES = 5;

function aad_queue_table() {
	return $GLOBALS['wpdb']->prefix . 'aad_jobs';
}

function aad_queue_install() {
	if ( '1' === get_option( 'aad_queue_db' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		'CREATE TABLE ' . aad_queue_table() . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		job varchar(40) NOT NULL,
		data longtext NOT NULL,
		tries tinyint(3) unsigned NOT NULL DEFAULT 0,
		run_at bigint(20) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY run_at (run_at)
		) ' . $GLOBALS['wpdb']->get_charset_collate() . ';'
	);
	update_option( 'aad_queue_db', '1' );
}
add_action( 'init', 'aad_queue_install' );

/** Put a job in the queue. "email" is built in; others are added with the filter "aad_job_{name}" that returns true when done. */
function aad_queue_add( $job, $data ) {
	global $wpdb;
	$ok = $wpdb->insert(
		aad_queue_table(),
		array(
			'job'    => $job,
			'data'   => wp_json_encode( $data ),
			'run_at' => time(),
		)
	);
	if ( ! $ok ) {
		// The queue is not available: do it now rather than lose it.
		return (bool) apply_filters( 'aad_job_' . $job, false, $data );
	}
	if ( ! has_action( 'shutdown', 'aad_queue_after' ) ) {
		add_action( 'shutdown', 'aad_queue_after', 100 );
	}
	return true;
}

/** The visitor already has the whole answer when this starts. */
function aad_queue_after() {
	ignore_user_abort( true );
	if ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	} elseif ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	aad_queue_run();
}

function aad_queue_run( $max = 20 ) {
	global $wpdb;
	$t    = aad_queue_table();
	$done = 0;
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE run_at <= %d AND tries < %d ORDER BY id LIMIT %d", time(), AAD_QUEUE_TRIES, $max ) ) as $j ) {
		// Two runs at the same time never take the same job.
		$mine = $wpdb->query( $wpdb->prepare( "UPDATE $t SET tries = tries + 1, run_at = %d WHERE id = %d AND tries = %d AND run_at = %d", time() + 60 * 5 ** (int) $j->tries, $j->id, $j->tries, $j->run_at ) );
		if ( ! $mine ) {
			continue;
		}
		try {
			$ok = apply_filters( 'aad_job_' . $j->job, false, json_decode( $j->data, true ) );
		} catch ( Throwable $e ) {
			$ok = false;
		}
		if ( $ok ) {
			$wpdb->delete( $t, array( 'id' => $j->id ) );
			++$done;
		}
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE tries >= %d AND run_at < %d", AAD_QUEUE_TRIES, time() - 30 * DAY_IN_SECONDS ) );
	return $done;
}

add_filter(
	'aad_job_email',
	function ( $ok, $m ) {
		return wp_mail( $m['to'], $m['subject'], $m['body'], isset( $m['headers'] ) ? $m['headers'] : array() );
	},
	10,
	2
);

/** Every 5 minutes from the hosting's cron (server/tasks.sh): what could not be sent at once is tried again. */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'alanfal queue',
		function () {
			aad_queue_run( 100 );
		}
	);
}

/** An email that could not be sent must not go unnoticed. */
add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( ! $s || ! in_array( $s->id, array( 'dashboard', 'edit-aad_enquiry' ), true ) || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$n = (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT COUNT(*) FROM ' . aad_queue_table() . ' WHERE tries >= %d', AAD_QUEUE_TRIES ) );
		if ( $n ) {
			/* translators: %d: number of emails. */
			echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( '%d emails about enquiries could not be sent. The enquiries themselves are saved in the list "Enquiries".', 'alanfal-core' ), $n ) ) . '</p></div>';
		}
		$last = (int) get_option( 'aad_backup' );
		if ( $last && $last < time() - 3 * DAY_IN_SECONDS ) {
			/* translators: %s: date. */
			echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'The nightly backup has not worked since %s. The reason is in the file alanfal-wp/deploy.log on the hosting.', 'alanfal-core' ), wp_date( get_option( 'date_format' ), $last ) ) ) . '</p></div>';
		}
	}
);

<?php
/**
 * Enquiry and event registration forms: spam checks, storage, emails and the Enquiries list.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'aad_enquiry',
			array(
				'labels'          => array(
					'name'          => __( 'Enquiries', 'alanfal-core' ),
					'singular_name' => __( 'Enquiry', 'alanfal-core' ),
					'edit_item'     => __( 'Enquiry', 'alanfal-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 4,
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	},
	7
);

function aad_enquiry_states() {
	return array(
		'new'       => __( 'New', 'alanfal-core' ),
		'contacted' => __( 'Contacted', 'alanfal-core' ),
		'won'       => __( 'Client', 'alanfal-core' ),
		'closed'    => __( 'Closed', 'alanfal-core' ),
	);
}

/**
 * The form. $a: fields quick|full, service (preselected title), event (ID), button.
 */
function aad_form( $a = array() ) {
	$a     = wp_parse_args(
		$a,
		array(
			'fields'  => 'full',
			'service' => '',
			'event'   => 0,
			'button'  => __( 'Send request', 'alanfal-core' ),
		)
	);
	$u     = wp_unique_id( 'aadf' );
	$full  = 'full' === $a['fields'];
	$input = function ( $name, $label, $type, $auto, $req ) use ( $u ) {
		return '<p class="f"><label for="' . esc_attr( "$u-$name" ) . '">' . esc_html( $label ) . ( $req ? ' <span aria-hidden="true">*</span>' : '' ) . '</label><input id="' . esc_attr( "$u-$name" ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $auto ) . '" maxlength="120"' . ( $req ? ' required' : '' ) . '></p>';
	};
	$say   = array(
		'req'   => __( 'Please fill in this field.', 'alanfal-core' ),
		'email' => __( 'Please enter a valid email address, for example name@example.com.', 'alanfal-core' ),
		'wait'  => __( 'Sending...', 'alanfal-core' ),
		'net'   => __( 'No connection. Please check your internet and try again, or contact us on WhatsApp.', 'alanfal-core' ),
		'code'  => __( 'Country code', 'alanfal-core' ),
		'find'  => __( 'Search a country', 'alanfal-core' ),
		'done'  => __( 'Received', 'alanfal-core' ),
	);
	$h     = '<form class="aad-form' . ( $full ? '' : ' aad-form-quick' ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-rest="' . esc_url( rest_url( 'aad/v1/enquiry' ) ) . '" data-art="' . esc_url( AAD_URL . 'assets/' ) . '" data-say="' . esc_attr( wp_json_encode( $say ) ) . '">';
	$h    .= '<input type="hidden" name="action" value="aad_enquiry"><input type="hidden" name="t" value=""><input type="hidden" name="lang" value="en"><input type="hidden" name="page" value="' . esc_url( aad_current_url() ) . '">';
	$h    .= '<p class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
	$h    .= $input( 'name', __( 'Your name', 'alanfal-core' ), 'text', 'name', true ) . $input( 'email', __( 'Email', 'alanfal-core' ), 'email', 'email', true );
	$h .= $input( 'phone', __( 'Phone / WhatsApp', 'alanfal-core' ), 'tel', 'tel', false );
	if ( $a['event'] ) {
		$h .= '<input type="hidden" name="event" value="' . (int) $a['event'] . '">';
	} else {
		$h .= '<p class="f"><label for="' . esc_attr( $u ) . '-service">' . esc_html__( 'Service', 'alanfal-core' ) . '</label><select id="' . esc_attr( $u ) . '-service" name="service"><option value="">' . esc_html__( 'Select a service', 'alanfal-core' ) . '</option>';
		$groups = array();
		foreach ( aad_posts( 'aad_service' ) as $s ) {
			$g                                = aad_group_of( $s );
			$groups[ $g ? $g->name : '' ][] = '<option value="' . esc_attr( $s->post_title ) . '"' . selected( $a['service'], $s->post_title, false ) . '>' . esc_html( $s->post_title ) . '</option>';
		}
		foreach ( $groups as $g => $rows ) {
			$h .= '' === $g ? implode( '', $rows ) : '<optgroup label="' . esc_attr( $g ) . '">' . implode( '', $rows ) . '</optgroup>';
		}
		$h .= '</select></p>';
	}
	if ( $full ) {
		$h .= '<p class="f f-wide"><label for="' . esc_attr( $u ) . '-m">' . esc_html__( 'How can we help?', 'alanfal-core' ) . '</label><textarea id="' . esc_attr( $u ) . '-m" name="message" rows="5" maxlength="3000"' . ( $a['event'] ? '' : ' required' ) . '></textarea></p>';
	}
	$h .= '<p class="f f-wide f-send"><button class="btn btn-cta" type="submit">' . esc_html( $a['button'] ) . '<i class="arr" aria-hidden="true"></i></button></p><p class="form-note f-wide" role="status" aria-live="polite">';
	if ( isset( $_GET['sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$h .= '1' === $_GET['sent'] ? esc_html__( 'Thank you! We have received your request and will reply as soon as possible.', 'alanfal-core' ) : esc_html__( 'Your request could not be sent. Please check the form and try again.', 'alanfal-core' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return $h . '</p></form>';
}

function aad_current_url() {
	return home_url( isset( $_SERVER['REQUEST_URI'] ) ? strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) : '/' );
}

/** Check and save one request. Returns the enquiry number or a WP_Error. */
function aad_save_enquiry( $in ) {
	$g = function ( $k, $max = 120 ) use ( $in ) {
		return isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? mb_substr( trim( (string) $in[ $k ] ), 0, $max ) : '';
	};
	if ( '' !== $g( 'website' ) || ( '' !== $g( 't' ) && (int) $g( 't' ) < 2 ) ) {
		return new WP_Error( 'spam', __( 'Please wait a moment and send the form again.', 'alanfal-core' ), array( 'status' => 400 ) );
	}
	$name    = sanitize_text_field( $g( 'name' ) );
	$email   = sanitize_email( $g( 'email' ) );
	$phone   = sanitize_text_field( $g( 'phone', 40 ) );
	$cc      = $g( 'phone_cc', 6 );
	if ( '' !== $phone && preg_match( '/^\+\d{1,4}$/', $cc ) && ! preg_match( '/^(\+|00)/', $phone ) ) {
		$phone = $cc . ' ' . preg_replace( '/^0(?=\d)/', '', $phone );
	}
	$service = sanitize_text_field( $g( 'service' ) );
	$message = sanitize_textarea_field( $g( 'message', 3000 ) );
	$event   = absint( $g( 'event' ) );
	if ( '' === $name || ! is_email( $email ) ) {
		return new WP_Error( 'fields', __( 'Please enter your name and a valid email address.', 'alanfal-core' ), array( 'status' => 400 ) );
	}
	if ( substr_count( strtolower( $message ), 'http' ) > 3 ) {
		return new WP_Error( 'spam', __( 'Please remove some of the links from your message.', 'alanfal-core' ), array( 'status' => 400 ) );
	}
	$rate = aad_limit_key( 'form' );
	if ( aad_limit_count( $rate ) >= 8 || aad_limit_count( aad_limit_key( 'forms', 'all' ) ) >= 100 ) {
		return new WP_Error( 'rate', aad_limit_text(), array( 'status' => 429 ) );
	}
	if ( $event ) {
		if ( 'aad_event' !== get_post_type( $event ) || 'publish' !== get_post_status( $event ) || 'open' !== aad_event_state( $event ) ) {
			return new WP_Error( 'event', __( 'Registration for this event is closed.', 'alanfal-core' ), array( 'status' => 400 ) );
		}
		$dupe = get_posts(
			array(
				'post_type'   => 'aad_enquiry',
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'  => array(
					array(
						'key'   => '_aad_event',
						'value' => $event,
					),
					array(
						'key'   => '_aad_email',
						'value' => $email,
					),
				),
			)
		);
		if ( $dupe ) {
			return new WP_Error( 'event', __( 'This email address is already registered for the event.', 'alanfal-core' ), array( 'status' => 400 ) );
		}
	}
	aad_limit_hit( $rate, HOUR_IN_SECONDS );
	aad_limit_hit( aad_limit_key( 'forms', 'all' ), HOUR_IN_SECONDS );
	$topic = $event ? get_post_field( 'post_title', $event ) : ( $service ? $service : __( 'General enquiry', 'alanfal-core' ) );
	$id    = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'aad_enquiry',
				'post_status' => 'publish',
				'post_title'  => $name . ' - ' . $topic,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = array(
		'_aad_name'    => $name,
		'_aad_email'   => $email,
		'_aad_phone'   => $phone,
		'_aad_topic'   => $topic,
		'_aad_message' => $message,
		'_aad_page'    => esc_url_raw( $g( 'page', 300 ) ),
		'_aad_state'   => 'new',
	);
	if ( $event ) {
		$meta['_aad_event'] = $event;
		update_post_meta( $event, '_aad_booked', aad_event_booked( $event ) + 1 );
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, wp_slash( $v ) );
	}

	$to = array_filter( array_map( 'sanitize_email', explode( ',', aad_opt( 'notify_email' ) ? aad_opt( 'notify_email' ) : aad_opt( 'email' ) ) ) );
	aad_queue_add(
		'email',
		array(
			'to'      => $to ? array_values( $to ) : get_option( 'admin_email' ),
			/* translators: 1: number, 2: topic. */
			'subject' => sprintf( __( 'New enquiry #%1$d: %2$s', 'alanfal-core' ), $id, $topic ),
			'body'    => "Name: $name\nEmail: $email\nPhone: $phone\nTopic: $topic\n\n$message\n\nPage: " . $meta['_aad_page'] . "\n" . admin_url( "post.php?post=$id&action=edit" ),
			'headers' => array( 'Reply-To: ' . str_replace( array( '<', '>', '"', ',' ), '', $name ) . " <$email>" ),
		)
	);
	if ( '1' === (string) aad_opt( 'autoreply' ) ) {
		$body = sprintf( "Hello %s,\n\nThank you for contacting %s. We have received your request about \"%s\" (reference #%d) and will reply as soon as possible.\n", $name, get_bloginfo( 'name' ), $topic, $id );
		if ( $event ) {
			$body .= "\nWhen: " . aad_event_when( $event );
			$body .= "\nWhere: " . trim( get_post_meta( $event, '_aad_venue', true ) . ', ' . get_post_meta( $event, '_aad_address', true ), ', ' );
			$join  = get_post_meta( $event, '_aad_join', true );
			$body .= $join ? "\nJoin online: $join" : '';
			$body .= "\nDetails: " . get_permalink( $event ) . "\n";
		}
		aad_queue_add(
			'email',
			array(
				'to'      => $email,
				'subject' => sprintf( '%s: we received your request (#%d)', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $id ),
				'body'    => $body . "\n" . aad_opt( 'legal_name' ) . ( aad_wa_show() ? "\nWhatsApp: " . aad_wa_show() : '' ) . "\n" . home_url( '/' ),
			)
		);
	}
	return $id;
}

/** Pages can be fully cached: the form needs no per-visitor token because it only creates an enquiry. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'aad/v1',
			'/enquiry',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$id = aad_save_enquiry( $r->get_body_params() );
					$lang = sanitize_key( (string) $r->get_param( 'lang' ) );
					if ( is_wp_error( $id ) ) {
						return new WP_Error( $id->get_error_code(), aad_lang_say( $id->get_error_message(), $lang ), $id->get_error_data() );
					}
					return array(
						/* translators: %d: reference number. */
						'message' => aad_lang_say( sprintf( __( 'Thank you! We have received your request (reference #%d) and will reply as soon as possible.', 'alanfal-core' ), $id ), $lang ),
					);
				},
			)
		);
	}
);

/** The same form without JavaScript. */
function aad_enquiry_post() {
	$id   = aad_save_enquiry( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, see above.
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/contact/' );
	wp_safe_redirect( add_query_arg( 'sent', is_wp_error( $id ) ? '0' : '1', remove_query_arg( 'sent', $back ) ) );
	exit;
}
add_action( 'admin_post_nopriv_aad_enquiry', 'aad_enquiry_post' );
add_action( 'admin_post_aad_enquiry', 'aad_enquiry_post' );

/** A deleted registration frees its seat. */
add_action(
	'wp_trash_post',
	function ( $id ) {
		$e = 'aad_enquiry' === get_post_type( $id ) ? (int) get_post_meta( $id, '_aad_event', true ) : 0;
		if ( $e ) {
			update_post_meta( $e, '_aad_booked', max( 0, aad_event_booked( $e ) - 1 ) );
		}
	}
);
add_action(
	'untrashed_post',
	function ( $id ) {
		$e = 'aad_enquiry' === get_post_type( $id ) ? (int) get_post_meta( $id, '_aad_event', true ) : 0;
		if ( $e ) {
			update_post_meta( $e, '_aad_booked', aad_event_booked( $e ) + 1 );
		}
		if ( 'aad_enquiry' === get_post_type( $id ) ) {
			wp_publish_post( $id );
		}
	}
);

add_filter(
	'manage_aad_enquiry_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => __( 'Enquiry', 'alanfal-core' ),
			'aad_email'  => __( 'Email', 'alanfal-core' ),
			'aad_phone'  => __( 'Phone', 'alanfal-core' ),
			'aad_status' => __( 'Status', 'alanfal-core' ),
			'date'       => __( 'Received', 'alanfal-core' ),
		);
	}
);
add_action(
	'manage_aad_enquiry_posts_custom_column',
	function ( $c, $id ) {
		if ( 'aad_email' === $c ) {
			$e = get_post_meta( $id, '_aad_email', true );
			echo '<a href="' . esc_url( 'mailto:' . $e ) . '">' . esc_html( $e ) . '</a>';
		} elseif ( 'aad_phone' === $c ) {
			echo esc_html( get_post_meta( $id, '_aad_phone', true ) );
		} elseif ( 'aad_status' === $c ) {
			$s = get_post_meta( $id, '_aad_state', true );
			$l = aad_enquiry_states();
			echo '<span class="aad-badge ' . esc_attr( $s ) . '">' . esc_html( isset( $l[ $s ] ) ? $l[ $s ] : $s ) . '</span>';
		}
	},
	10,
	2
);
add_action(
	'add_meta_boxes_aad_enquiry',
	function () {
		add_meta_box(
			'aad-enquiry',
			__( 'Details', 'alanfal-core' ),
			function ( $post ) {
				wp_nonce_field( 'aad_state', 'aad_state_nonce' );
				echo '<table class="widefat striped"><tbody>';
				foreach ( array(
					'_aad_name'    => __( 'Name', 'alanfal-core' ),
					'_aad_email'   => __( 'Email', 'alanfal-core' ),
					'_aad_phone'   => __( 'Phone', 'alanfal-core' ),
					'_aad_topic'   => __( 'Topic', 'alanfal-core' ),
					'_aad_message' => __( 'Message', 'alanfal-core' ),
					'_aad_page'    => __( 'Sent from', 'alanfal-core' ),
				) as $k => $l ) {
					echo '<tr><th style="width:140px">' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( get_post_meta( $post->ID, $k, true ) ) ) . '</td></tr>';
				}
				echo '</tbody></table><p><label><strong>' . esc_html__( 'Status', 'alanfal-core' ) . '</strong> <select name="aad_state">';
				foreach ( aad_enquiry_states() as $k => $l ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( get_post_meta( $post->ID, '_aad_state', true ), $k, false ), esc_html( $l ) );
				}
				echo '</select></label></p><p><label><strong>' . esc_html__( 'Your notes (only your team sees them)', 'alanfal-core' ) . '</strong><br><textarea name="aad_note" rows="4" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_aad_note', true ) ) . '</textarea></label></p>';
			},
			'aad_enquiry',
			'normal',
			'high'
		);
	}
);
add_action(
	'save_post_aad_enquiry',
	function ( $id ) {
		if ( isset( $_POST['aad_state_nonce'], $_POST['aad_state'] ) && wp_verify_nonce( sanitize_key( $_POST['aad_state_nonce'] ), 'aad_state' ) && current_user_can( 'edit_post', $id ) ) {
			update_post_meta( $id, '_aad_state', sanitize_key( $_POST['aad_state'] ) );
			update_post_meta( $id, '_aad_note', sanitize_textarea_field( wp_unslash( isset( $_POST['aad_note'] ) ? $_POST['aad_note'] : '' ) ) );
		}
	}
);

/** Personal data tools (Tools > Export / Erase personal data) cover enquiries too. */
function aad_enquiries_of( $email ) {
	return get_posts(
		array(
			'post_type'   => array( 'aad_enquiry', 'aad_review' ),
			'post_status' => 'any',
			'numberposts' => 200,
			'fields'      => 'ids',
			'meta_key'    => '_aad_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
}
add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $x ) {
		$x['aad'] = array(
			'exporter_friendly_name' => 'Al Anfal enquiries',
			'callback'               => function ( $email ) {
				$out = array();
				foreach ( aad_enquiries_of( $email ) as $id ) {
					$data = array();
					foreach ( array( 'name', 'email', 'phone', 'topic', 'message' ) as $k ) {
						$data[] = array(
							'name'  => ucfirst( $k ),
							'value' => 'aad_review' === get_post_type( $id ) && in_array( $k, array( 'name', 'message' ), true ) ? get_post_field( 'name' === $k ? 'post_title' : 'post_content', $id ) : get_post_meta( $id, "_aad_$k", true ),
						);
					}
					$out[] = array(
						'group_id'    => 'aad',
						'group_label' => 'Enquiries',
						'item_id'     => "enquiry-$id",
						'data'        => $data,
					);
				}
				return array(
					'data' => $out,
					'done' => true,
				);
			},
		);
		return $x;
	}
);
add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $x ) {
		$x['aad'] = array(
			'eraser_friendly_name' => 'Al Anfal enquiries',
			'callback'             => function ( $email ) {
				$ids = aad_enquiries_of( $email );
				foreach ( $ids as $id ) {
					wp_delete_post( $id, true );
				}
				return array(
					'items_removed'  => count( $ids ),
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $x;
	}
);

/** Emails carry the company name and an address that can be answered, instead of "WordPress <wordpress@...>". */
add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		return 'WordPress' === $name ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $name;
	}
);
add_filter(
	'wp_mail_from',
	function ( $from ) {
		$to   = explode( ',', aad_opt( 'notify_email' ) ? aad_opt( 'notify_email' ) : aad_opt( 'email' ) );
		$mail = sanitize_email( $to[0] );
		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		// Only an address of this website: mail in the name of another domain is treated as spam.
		return 0 === strpos( $from, 'wordpress@' ) && $mail && substr( $mail, -strlen( '@' . $host ) ) === '@' . $host ? $mail : $from;
	}
);

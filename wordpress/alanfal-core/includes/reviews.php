<?php
/**
 * Review form for clients: [aad_review_form], shown on the page /review/. A sent review waits as "Pending" until the team publishes it.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** The page is made once. Deleting or renaming it later is respected. */
add_action(
	'init',
	function () {
		if ( get_option( 'aad_review_page' ) || ! add_option( 'aad_review_page', '1' ) || get_page_by_path( 'review' ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_name'      => 'review',
				'post_title'     => 'Leave a Review',
				'post_excerpt'   => 'Thank you for choosing us. Your honest opinion helps other people decide and helps us improve.',
				'post_content'   => "<!-- wp:shortcode -->\n[aad_review_form]\n<!-- /wp:shortcode -->",
				'comment_status' => 'closed',
				// Only for clients who got the link: not for search engines.
				'meta_input'     => array( '_aad_noindex' => '1' ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'aad_review_page', (string) $id );
		}
	},
	20
);

add_shortcode(
	'aad_review_form',
	function () {
		$u   = wp_unique_id( 'aadr' );
		$say = array(
			'req'   => __( 'Please fill in this field.', 'alanfal-core' ),
			'email' => __( 'Please enter a valid email address, for example name@example.com.', 'alanfal-core' ),
			'wait'  => __( 'Sending...', 'alanfal-core' ),
			'net'   => __( 'No connection. Please check your internet and try again, or contact us on WhatsApp.', 'alanfal-core' ),
			'done'  => __( 'Received', 'alanfal-core' ),
		);
		$star = ' <span aria-hidden="true">*</span>';
		$text = function ( $name, $label, $type, $auto, $req = true ) use ( $u, $star ) {
			return '<p class="f"><label for="' . esc_attr( "$u-$name" ) . '">' . esc_html( $label ) . ( $req ? $star : '' ) . '</label><input id="' . esc_attr( "$u-$name" ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $auto ) . '" maxlength="120"' . ( $req ? ' required' : '' ) . '></p>';
		};
		$h  = '<div class="form-box"><form class="aad-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-event="review" data-rest="' . esc_url( rest_url( 'aad/v1/review' ) ) . '" data-art="' . esc_url( AAD_URL . 'assets/' ) . '" data-say="' . esc_attr( wp_json_encode( $say ) ) . '">';
		$h .= '<input type="hidden" name="action" value="aad_review"><input type="hidden" name="t" value=""><input type="hidden" name="lang" value="en"><p class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		$h .= '<fieldset class="f f-wide rate" id="' . esc_attr( $u ) . '-r"><legend>' . esc_html__( 'Your rating', 'alanfal-core' ) . $star . '</legend><div class="rate-row">';
		for ( $i = 1; $i <= 5; $i++ ) {
			/* translators: %d: number of stars. */
			$h .= '<label><input type="radio" name="rating" value="' . $i . '" required aria-label="' . esc_attr( sprintf( __( '%d out of 5 stars', 'alanfal-core' ), $i ) ) . '">' . aad_icon( 'star' ) . '</label>';
		}
		$h .= '</div></fieldset>';
		$h .= $text( 'name', __( 'Your name', 'alanfal-core' ), 'text', 'name' ) . $text( 'email', __( 'Email', 'alanfal-core' ), 'email', 'email' ) . $text( 'place', __( 'Company or country', 'alanfal-core' ), 'text', 'organization', false );
		$h .= '<p class="f"><label for="' . esc_attr( $u ) . '-service">' . esc_html__( 'Service', 'alanfal-core' ) . '</label><select id="' . esc_attr( $u ) . '-service" name="service"><option value="">' . esc_html__( 'Select a service', 'alanfal-core' ) . '</option>';
		foreach ( aad_posts( 'aad_service' ) as $s ) {
			$h .= '<option value="' . esc_attr( $s->post_title ) . '">' . esc_html( $s->post_title ) . '</option>';
		}
		$h .= '</select></p>';
		$h .= '<p class="f f-wide"><label for="' . esc_attr( $u ) . '-m">' . esc_html__( 'Your review', 'alanfal-core' ) . $star . '</label><textarea id="' . esc_attr( $u ) . '-m" name="message" rows="5" maxlength="1000" required></textarea></p>';
		$h .= '<p class="f f-wide agree" id="' . esc_attr( $u ) . '-a"><label><input type="checkbox" name="agree" value="1" required><b>' . esc_html__( 'I agree that my name, company or country, rating and review are shown on this website.', 'alanfal-core' ) . '</b></label></p>';
		$h .= '<p class="f-wide hint">' . esc_html__( 'Your email address is never shown. We only use it to confirm that the review is genuine.', 'alanfal-core' ) . '</p>';
		$h .= '<p class="f f-wide f-send"><button class="btn btn-cta" type="submit">' . esc_html__( 'Send review', 'alanfal-core' ) . '<i class="arr" aria-hidden="true"></i></button></p><p class="form-note f-wide" role="status" aria-live="polite">';
		if ( isset( $_GET['sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$h .= esc_html( '1' === $_GET['sent'] ? aad_review_thanks() : __( 'Your review could not be sent. Please check the form and try again.', 'alanfal-core' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return $h . '</p></form></div>';
	}
);

function aad_review_thanks() {
	return __( 'Thank you for your review! We will check it and then show it on the website.', 'alanfal-core' );
}

/** Check and save one review. Returns its number or a WP_Error. */
function aad_save_review( $in ) {
	$g   = function ( $k, $max = 120 ) use ( $in ) {
		return isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? mb_substr( trim( (string) $in[ $k ] ), 0, $max ) : '';
	};
	$bad = function ( $text, $status = 400 ) {
		return new WP_Error( 'review', $text, array( 'status' => $status ) );
	};
	if ( '' !== $g( 'website' ) || ( '' !== $g( 't' ) && (int) $g( 't' ) < 2 ) ) {
		return $bad( __( 'Please wait a moment and send the form again.', 'alanfal-core' ) );
	}
	$name  = sanitize_text_field( $g( 'name' ) );
	$email = sanitize_email( $g( 'email' ) );
	$text  = sanitize_textarea_field( $g( 'message', 1000 ) );
	$stars = (int) $g( 'rating' );
	if ( '' === $name || ! is_email( $email ) ) {
		return $bad( __( 'Please enter your name and a valid email address.', 'alanfal-core' ) );
	}
	if ( $stars < 1 || $stars > 5 || '' === $text ) {
		return $bad( __( 'Please choose your rating and write a few words.', 'alanfal-core' ) );
	}
	if ( '1' !== $g( 'agree' ) ) {
		return $bad( __( 'Please agree that we may show your review.', 'alanfal-core' ) );
	}
	if ( preg_match( '#https?:|www\.#i', $text . $name . $g( 'place' ) ) ) {
		return $bad( __( 'Please send your review without links.', 'alanfal-core' ) );
	}
	if ( aad_limit_count( aad_limit_key( 'review' ) ) >= 3 || aad_limit_count( aad_limit_key( 'reviews', 'all' ) ) >= 40 ) {
		return $bad( aad_limit_text(), 429 );
	}
	aad_limit_hit( aad_limit_key( 'review' ), HOUR_IN_SECONDS );
	aad_limit_hit( aad_limit_key( 'reviews', 'all' ), HOUR_IN_SECONDS );
	$role = implode( ' · ', array_filter( array( sanitize_text_field( $g( 'service' ) ), sanitize_text_field( $g( 'place' ) ) ) ) );
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'aad_review',
				'post_status'  => 'pending',
				'post_title'   => $name,
				'post_content' => $text,
				'meta_input'   => array(
					'_aad_role'   => $role,
					'_aad_rating' => (string) $stars,
					'_aad_email'  => $email,
					'_aad_agreed' => gmdate( 'Y-m-d H:i' ) . ' UTC',
				),
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$to = array_filter( array_map( 'sanitize_email', explode( ',', aad_opt( 'notify_email' ) ? aad_opt( 'notify_email' ) : aad_opt( 'email' ) ) ) );
	aad_queue_add(
		'email',
		array(
			'to'      => $to ? array_values( $to ) : get_option( 'admin_email' ),
			/* translators: 1: stars, 2: name. */
			'subject' => sprintf( __( 'New review: %1$d stars from %2$s', 'alanfal-core' ), $stars, $name ),
			'body'    => "Name: $name\nEmail: $email\nService / company: $role\nStars: $stars of 5\n\n$text\n\nIt is not on the website yet. Read it and press Publish:\n" . admin_url( "post.php?post=$id&action=edit" ),
			'headers' => array( 'Reply-To: ' . str_replace( array( '<', '>', '"', ',' ), '', $name ) . " <$email>" ),
		)
	);
	return $id;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'aad/v1',
			'/review',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // Public form; it can only create a review that waits for the team.
				'callback'            => function ( WP_REST_Request $r ) {
					$id   = aad_save_review( $r->get_body_params() );
					$lang = sanitize_key( (string) $r->get_param( 'lang' ) );
					if ( is_wp_error( $id ) ) {
						return new WP_Error( $id->get_error_code(), aad_lang_say( $id->get_error_message(), $lang ), $id->get_error_data() );
					}
					return array( 'message' => aad_lang_say( aad_review_thanks(), $lang ) );
				},
			)
		);
	}
);

/** The same form without JavaScript. */
function aad_review_post() {
	$id   = aad_save_review( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, see above.
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/review/' );
	wp_safe_redirect( add_query_arg( 'sent', is_wp_error( $id ) ? '0' : '1', remove_query_arg( 'sent', $back ) ) );
	exit;
}
add_action( 'admin_post_nopriv_aad_review', 'aad_review_post' );
add_action( 'admin_post_aad_review', 'aad_review_post' );

/** Reviews list: the link for clients, and stars and service of each review. */
add_action(
	'admin_notices',
	function () {
		$s  = get_current_screen();
		$id = (int) get_option( 'aad_review_page' );
		if ( $s && 'edit-aad_review' === $s->id && $id > 1 && 'publish' === get_post_status( $id ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Send this link to your clients. Their reviews wait here as "Pending" until you publish them:', 'alanfal-core' ) . ' <a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank"><strong>' . esc_html( get_permalink( $id ) ) . '</strong></a></p></div>';
		}
	}
);
add_filter(
	'manage_aad_review_posts_columns',
	function ( $c ) {
		$date = isset( $c['date'] ) ? $c['date'] : '';
		unset( $c['date'] );
		return $c + array(
			'aad_stars' => __( 'Stars', 'alanfal-core' ),
			'aad_role'  => __( 'Service or company', 'alanfal-core' ),
			'date'      => $date,
		);
	}
);
add_action(
	'manage_aad_review_posts_custom_column',
	function ( $c, $id ) {
		if ( 'aad_stars' === $c ) {
			echo esc_html( get_post_meta( $id, '_aad_rating', true ) );
		} elseif ( 'aad_role' === $c ) {
			echo esc_html( get_post_meta( $id, '_aad_role', true ) );
		}
	},
	10,
	2
);

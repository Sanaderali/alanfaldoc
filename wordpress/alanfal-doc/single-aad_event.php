<?php
/**
 * One event with registration.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id    = get_the_ID();
$aadt_state = aad_event_state( $aadt_id );
$aadt_types = get_the_terms( $aadt_id, 'aad_event_type' );
$aadt_btn   = 'open' === $aadt_state ? '<a class="btn btn-cta" href="#register">' . esc_html__( 'Register', 'alanfal-doc' ) . '<i class="arr" aria-hidden="true"></i></a>' : '';
if ( aad_event_time( $aadt_id ) && 'past' !== $aadt_state ) {
	$aadt_btn .= '<a class="btn btn-outline" href="' . esc_url( add_query_arg( 'ics', 1, get_permalink() ) ) . '" rel="nofollow">' . esc_html__( 'Add to calendar', 'alanfal-doc' ) . '</a>';
}
aadt_hero(
	array(
		'eyebrow' => $aadt_types && ! is_wp_error( $aadt_types ) ? $aadt_types[0]->name : __( 'Event', 'alanfal-doc' ),
		'title'   => get_the_title(),
		'text'    => get_the_excerpt(),
		'buttons' => $aadt_btn,
		'art'     => aad_cover( get_post(), 'large' ),
	)
);
$aadt_cap  = (int) get_post_meta( $aadt_id, '_aad_capacity', true );
$aadt_rows = array(
	array( 'calendar-days', __( 'When', 'alanfal-doc' ), aad_event_when( $aadt_id ) ),
	array( 'location-dot', __( 'Where', 'alanfal-doc' ), trim( get_post_meta( $aadt_id, '_aad_venue', true ) . "\n" . get_post_meta( $aadt_id, '_aad_address', true ) ) ),
	array( 'wallet', __( 'Price', 'alanfal-doc' ), get_post_meta( $aadt_id, '_aad_price', true ) ),
	array( 'user', __( 'Host', 'alanfal-doc' ), get_post_meta( $aadt_id, '_aad_speaker', true ) ),
	array( 'users', __( 'Seats left', 'alanfal-doc' ), $aadt_cap && 'past' !== $aadt_state ? (string) max( 0, $aadt_cap - aad_event_booked( $aadt_id ) ) : '' ),
);
?>
<div class="wrap page-body with-side">
	<article>
		<div class="prose"><?php the_content(); ?></div>
		<section id="register" class="form-box">
			<?php
			$aadt_msg = array(
				'past'   => __( 'This event has ended.', 'alanfal-doc' ),
				'full'   => __( 'This event is fully booked. Contact us to hear about the next date.', 'alanfal-doc' ),
				'closed' => __( 'Registration for this event is closed.', 'alanfal-doc' ),
			);
			if ( 'open' === $aadt_state ) {
				echo '<h2>' . esc_html__( 'Register for this event', 'alanfal-doc' ) . '</h2>';
				echo aad_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'event'  => $aadt_id,
						'button' => __( 'Register', 'alanfal-doc' ),
					)
				);
			} else {
				echo '<p class="empty">' . esc_html( $aadt_msg[ $aadt_state ] ) . '</p>' . aad_btn( __( 'Contact us', 'alanfal-doc' ), '/contact/', 'outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</section>
	</article>
	<aside class="side">
		<div class="side-box"><h2><?php esc_html_e( 'Event details', 'alanfal-doc' ); ?></h2><ul class="event-facts">
			<?php
			foreach ( $aadt_rows as $aadt_r ) {
				if ( $aadt_r[2] ) {
					echo '<li>' . aad_icon( $aadt_r[0] ) . '<div><strong>' . esc_html( $aadt_r[1] ) . '</strong>' . nl2br( esc_html( $aadt_r[2] ) ) . '</div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			?>
		</ul></div>
	</aside>
</div>
<?php
get_footer();

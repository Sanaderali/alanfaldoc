<?php
/**
 * One service.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id    = get_the_ID();
$aadt_slug  = get_post_field( 'post_name', $aadt_id );
$aadt_group = aad_group_of( get_post() );
aadt_hero(
	array(
		'eyebrow' => $aadt_group ? $aadt_group->name : '',
		'title'   => get_the_title(),
		'text'    => get_the_excerpt(),
		'buttons' => aadt_cta_buttons(),
		'art'     => aad_cover( get_post(), 'large' ),
	)
);
?>
<div class="wrap page-body with-side">
	<article>
		<?php
		aadt_byline( $aadt_id );
		aadt_summary( $aadt_id );
		echo '<div class="prose">';
		the_content();
		echo '</div>';
		/* translators: %s: service. */
		aadt_faqs( $aadt_id, sprintf( __( 'Questions about %s', 'alanfal-doc' ), get_the_title() ) );
		$aadt_items = array();
		foreach ( aadt_landings( 'service', $aadt_slug ) as $aadt_l ) {
			$aadt_c = aad_by_slug( 'aad_country', get_post_meta( $aadt_l->ID, '_aad_country', true ) );
			if ( $aadt_c ) {
				$aadt_items[] = array(
					'url'   => get_permalink( $aadt_l ),
					'label' => $aadt_c->post_title,
					'flag'  => $aadt_c->ID,
				);
			}
		}
		/* translators: %s: service. */
		aadt_chips( sprintf( __( '%s for investors from your country', 'alanfal-doc' ), get_the_title() ), __( 'Each guide covers the tax points, document route, currency and payment rules of the home country.', 'alanfal-doc' ), $aadt_items );
		aadt_sources( $aadt_id );
		?>
	</article>
	<?php aadt_side( $aadt_slug ); ?>
</div>
<?php
$aadt_rel = array_filter(
	array_map(
		function ( $s ) {
			return aad_by_slug( 'aad_service', $s );
		},
		aad_list( $aadt_id, '_aad_related' )
	)
);
if ( $aadt_rel ) {
	echo '<section class="sec sec-pale"><div class="wrap"><div class="sec-head"><h2>' . esc_html__( 'Related services', 'alanfal-doc' ) . '</h2></div><div class="grid grid-3">';
	foreach ( array_slice( $aadt_rel, 0, 3 ) as $aadt_p ) {
		echo aad_service_card( $aadt_p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div></div></section>';
}
aad_section(
	'form',
	array(
		/* translators: %s: service. */
		'title' => sprintf( __( 'Need help with %s?', 'alanfal-doc' ), html_entity_decode( get_the_title( $aadt_id ), ENT_QUOTES, 'UTF-8' ) ),
	)
);
get_footer();

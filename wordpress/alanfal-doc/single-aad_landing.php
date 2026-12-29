<?php
/**
 * One service for one country.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id = get_the_ID();
$aadt_s  = get_post_meta( $aadt_id, '_aad_service', true );
$aadt_c  = get_post_meta( $aadt_id, '_aad_country', true );
$aadt_sv = aad_by_slug( 'aad_service', $aadt_s );
$aadt_co = aad_by_slug( 'aad_country', $aadt_c );
$aadt_h  = get_post_meta( $aadt_id, '_aad_headline', true );
aadt_hero(
	array(
		'eyebrow' => implode( ' · ', array_filter( array( $aadt_co ? $aadt_co->post_title : '', $aadt_sv ? $aadt_sv->post_title : '' ) ) ),
		'title'   => $aadt_h ? $aadt_h : get_the_title(),
		'text'    => get_the_excerpt(),
		'buttons' => aadt_cta_buttons(),
		'art'     => has_post_thumbnail() || ! $aadt_co ? aad_cover( get_post(), 'large' ) : '<div class="cover cover-flag">' . aad_flag( $aadt_co->ID, 220 ) . '</div>',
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
		aadt_faqs( $aadt_id, __( 'Frequently asked questions', 'alanfal-doc' ) );
		$aadt_a = array();
		foreach ( aadt_landings( 'country', $aadt_c, $aadt_id ) as $aadt_l ) {
			$aadt_v = aad_by_slug( 'aad_service', get_post_meta( $aadt_l->ID, '_aad_service', true ) );
			if ( $aadt_v ) {
				$aadt_a[] = array(
					'url'   => get_permalink( $aadt_l ),
					'label' => $aadt_v->post_title,
				);
			}
		}
		$aadt_b = array();
		foreach ( aadt_landings( 'service', $aadt_s, $aadt_id ) as $aadt_l ) {
			$aadt_v = aad_by_slug( 'aad_country', get_post_meta( $aadt_l->ID, '_aad_country', true ) );
			if ( $aadt_v ) {
				$aadt_b[] = array(
					'url'   => get_permalink( $aadt_l ),
					'label' => $aadt_v->post_title,
					'flag'  => $aadt_v->ID,
				);
			}
		}
		/* translators: %s: country. */
		aadt_chips( sprintf( __( 'More services for %s', 'alanfal-doc' ), $aadt_co ? $aadt_co->post_title : '' ), '', $aadt_a );
		aadt_chips( __( 'The same service for other countries', 'alanfal-doc' ), '', $aadt_b );
		aadt_sources( $aadt_id );
		?>
	</article>
	<?php aadt_side( $aadt_s ); ?>
</div>
<?php
aad_section( 'form' );
get_footer();

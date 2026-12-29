<?php
/**
 * One region of a country.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id = get_the_ID();
$aadt_co = aad_by_slug( 'aad_country', get_post_meta( $aadt_id, '_aad_country', true ) );
$aadt_h  = get_post_meta( $aadt_id, '_aad_headline', true );
aadt_hero(
	array(
		'eyebrow' => trim( ( $aadt_co ? $aadt_co->post_title . ' · ' : '' ) . get_post_meta( $aadt_id, '_aad_cities', true ), ' ·' ),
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
		aadt_table( aad_list( $aadt_id, '_aad_facts' ), __( 'Useful facts', 'alanfal-doc' ) );
		echo '<div class="prose">';
		the_content();
		echo '</div>';
		aadt_faqs( $aadt_id, __( 'Frequently asked questions', 'alanfal-doc' ) );
		aadt_sources( $aadt_id );
		?>
	</article>
	<?php aadt_side(); ?>
</div>
<?php
aad_section( 'form' );
get_footer();

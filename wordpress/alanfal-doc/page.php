<?php
/**
 * Pages. Elementor pages use the full width; ordinary pages get a title band and a text column.
 *
 * @package AlAnfalDoc
 */

get_header();
while ( have_posts() ) {
	the_post();
	$aadt_id = get_the_ID();
	if ( aadt_core() && aad_fast_page() === $aadt_id ) {
		aad_el_print( aad_el_data( $aadt_id ) );
	} elseif ( aadt_is_built( $aadt_id ) ) {
		the_content();
	} else {
		aadt_hero(
			array(
				'title' => get_the_title(),
				'text'  => has_excerpt() ? get_the_excerpt() : '',
			)
		);
		echo '<div class="wrap page-body"><div class="prose">';
		the_content();
		wp_link_pages();
		echo '</div></div>';
	}
}
get_footer();

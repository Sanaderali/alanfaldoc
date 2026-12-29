<?php
/**
 * Page not found.
 *
 * @package AlAnfalDoc
 */

get_header();
aadt_hero(
	array(
		'eyebrow' => '404',
		'title'   => __( 'This page was not found', 'alanfal-doc' ),
		'text'    => __( 'The address may have changed. Search the website or start from one of our services.', 'alanfal-doc' ),
		'art'     => aadt_core() ? aad_cover_art( 'magnifying-glass', 2 ) : '',
	)
);
echo '<div class="wrap page-body">';
get_search_form();
echo '</div>';
if ( aadt_core() ) {
	aad_section( 'services', array( 'count' => 6 ) );
}
get_footer();

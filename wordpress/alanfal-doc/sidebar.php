<?php
/**
 * Blog sidebar. Own widgets (Appearance > Widgets) replace the standard boxes.
 *
 * @package AlAnfalDoc
 */

echo '<aside class="side">';
if ( is_active_sidebar( 'blog' ) ) {
	dynamic_sidebar( 'blog' );
} else {
	echo '<div class="side-box"><h2>' . esc_html__( 'Search', 'alanfal-doc' ) . '</h2>';
	get_search_form();
	echo '</div><nav class="side-box" aria-label="' . esc_attr__( 'Categories', 'alanfal-doc' ) . '"><h2>' . esc_html__( 'Categories', 'alanfal-doc' ) . '</h2><ul class="side-list">';
	wp_list_categories( array( 'title_li' => '' ) );
	echo '</ul></nav>';
	if ( aadt_core() ) {
		echo '<div class="side-box side-cta"><h2>' . esc_html__( 'Get a free quote', 'alanfal-doc' ) . '</h2><p>' . esc_html__( 'We confirm the steps, documents and fees in writing before any work starts.', 'alanfal-doc' ) . '</p>' . aadt_cta_buttons() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
echo '</aside>';

<?php
/**
 * Bottom of every page.
 *
 * @package AlAnfalDoc
 */

?>
</main>
<?php
if ( ! aadt_elementor_part( 'footer_tpl' ) ) {
	get_template_part( 'template-parts/site-footer' );
}
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed SVG markup.
if ( aadt_core() && aad_wa_link() ) {
	echo '<a class="wa" href="' . esc_url( aad_wa_link() ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Chat with us on WhatsApp', 'alanfal-doc' ) . '">' . aad_icon( 'whatsapp' ) . '</a>';
}
// Phones: the three ways to reach us are always under the thumb.
if ( aadt_core() ) {
	echo '<nav class="dock" aria-label="' . esc_attr__( 'Quick contact', 'alanfal-doc' ) . '">';
	echo aad_opt( 'phone' ) ? '<a href="' . esc_url( aad_tel() ) . '">' . aad_icon( 'phone' ) . esc_html__( 'Call', 'alanfal-doc' ) . '</a>' : '';
	echo aad_wa_link() ? '<a href="' . esc_url( aad_wa_link() ) . '" target="_blank" rel="noopener">' . aad_icon( 'whatsapp' ) . esc_html__( 'WhatsApp', 'alanfal-doc' ) . '</a>' : '';
	echo aad_opt( 'cta_text' ) ? '<a class="dock-main" href="' . esc_url( aad_href( aad_opt( 'cta_url' ) ) ) . '">' . esc_html( aad_opt( 'cta_text' ) ) . '</a>' : '';
	echo '</nav>';
}
// phpcs:enable
wp_footer();
?>
</body>
</html>

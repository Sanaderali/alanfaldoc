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
if ( aadt_core() && aad_wa_link() ) {
	echo '<a class="wa" href="' . esc_url( aad_wa_link() ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Chat with us on WhatsApp', 'alanfal-doc' ) . '">' . aad_icon( 'whatsapp' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
wp_footer();
?>
</body>
</html>

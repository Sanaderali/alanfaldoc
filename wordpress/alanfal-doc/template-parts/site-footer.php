<?php
/**
 * Footer with menus, contact details and social links.
 *
 * @package AlAnfalDoc
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons and buttons are escaped by the helpers.
$aadt_menu = function ( $place, $title ) {
	if ( has_nav_menu( $place ) ) {
		echo '<nav aria-label="' . esc_attr( $title ) . '"><h2>' . esc_html( $title ) . '</h2>';
		wp_nav_menu(
			array(
				'theme_location' => $place,
				'container'      => false,
				'menu_class'     => 'nav-list',
				'depth'          => 1,
			)
		);
		echo '</nav>';
	}
};
?>
<footer class="site-footer">
	<?php echo aadt_core() ? '<div class="footer-city" aria-hidden="true">' . aad_obj( 'city' ) . '</div>' : ''; ?>
	<div class="wrap footer-grid">
		<section>
			<h2><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h2>
			<p><?php echo esc_html( aadt_opt( 'about' ) ? aadt_opt( 'about' ) : get_bloginfo( 'description' ) ); ?></p>
			<?php echo aadt_core() ? aad_contact_list() : ''; ?>
		</section>
		<?php
		$aadt_menu( 'footer', __( 'Useful Links', 'alanfal-doc' ) );
		$aadt_menu( 'footer-services', __( 'Services', 'alanfal-doc' ) );
		?>
		<?php if ( aadt_core() ) : ?>
		<div>
			<section class="footer-box">
				<h2><?php esc_html_e( 'Need help with paperwork?', 'alanfal-doc' ); ?></h2>
				<p><?php esc_html_e( 'Tell us what you need and we confirm the steps, documents and fees.', 'alanfal-doc' ); ?></p>
				<?php echo aad_btn( aad_opt( 'cta_text' ), aad_opt( 'cta_url' ), 'cta' ); ?>
			</section>
			<?php if ( aad_social_links() ) : ?>
			<ul class="social">
				<?php foreach ( aad_social_links() as $aadt_s ) : ?>
				<li><a href="<?php echo esc_url( $aadt_s['url'] ); ?>" target="_blank" rel="noopener"><?php echo aad_icon( $aadt_s['icon'] ) . esc_html( $aadt_s['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
	<div class="wrap footer-end">
		<span>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . ( aadt_opt( 'legal_name' ) ? aadt_opt( 'legal_name' ) : get_bloginfo( 'name' ) ) ); ?></span>
		<span class="made"><?php esc_html_e( 'Designed and developed with', 'alanfal-doc' ); ?> <svg class="heart" viewBox="0 0 24 24" role="img" aria-label="<?php esc_attr_e( 'love', 'alanfal-doc' ); ?>"><path d="M12 21s-7.5-4.6-10-9.3C.3 8.300 2 4.500 5.700 4.100 8.200 3.800 10.500 5.200 12 7.500c1.500-2.300 3.800-3.700 6.300-3.400C22 4.500 23.700 8.300 22 11.700 19.500 16.400 12 21 12 21z"/></svg> <?php esc_html_e( 'by', 'alanfal-doc' ); ?> <a href="https://www.linkedin.com/in/sundarali/" target="_blank" rel="noopener">Sanader</a></span>
		<span><?php the_privacy_policy_link( '', ' ' ); ?><a href="#top"><?php esc_html_e( 'Back to top', 'alanfal-doc' ); ?></a></span>
	</div>
</footer>

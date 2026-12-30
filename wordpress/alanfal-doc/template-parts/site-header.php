<?php
/**
 * Top bar, logo, menu and quote button.
 *
 * @package AlAnfalDoc
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- aadt_icon() returns fixed SVG markup.
$aadt_phone = aadt_opt( 'phone' );
$aadt_mail  = aadt_opt( 'email' );
?>
<?php if ( aadt_core() ) : ?>
<div class="topbar"><div class="topbar-in">
	<span><?php echo esc_html( aad_opt( 'tagline' ) ); ?></span>
	<span class="topbar-links">
		<?php if ( $aadt_phone ) : ?>
			<a href="<?php echo esc_url( aad_tel() ); ?>"><?php echo aadt_icon( 'phone' ) . esc_html( $aadt_phone ); ?></a>
		<?php endif; ?>
		<?php if ( $aadt_mail ) : ?>
			<a class="hide-s" href="<?php echo esc_url( 'mailto:' . $aadt_mail ); ?>"><?php echo aadt_icon( 'envelope' ) . esc_html( $aadt_mail ); ?></a>
		<?php endif; ?>
		<?php if ( aad_social_links() ) : ?>
			<span class="topbar-social">
			<?php foreach ( aad_social_links() as $aadt_s ) : ?>
				<a href="<?php echo esc_url( $aadt_s['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $aadt_s['label'] ); ?>"><?php echo aadt_icon( $aadt_s['icon'] ); ?></a>
			<?php endforeach; ?>
			</span>
		<?php endif; ?>
	</span>
</div></div>
<?php endif; ?>
<header class="site-header">
	<div class="nav">
		<?php
		if ( has_custom_logo() ) {
			the_custom_logo();
		} else {
			echo '<a class="site-name" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
		}
		?>
		<button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu"><?php esc_html_e( 'Menu', 'alanfal-doc' ); ?><i aria-hidden="true"></i></button>
		<nav id="menu" class="menu" aria-label="<?php esc_attr_e( 'Main', 'alanfal-doc' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'nav-list',
					'depth'          => 2,
					'fallback_cb'    => 'wp_page_menu',
				)
			);
			if ( function_exists( 'pll_the_languages' ) ) {
				echo '<ul class="langs">';
				pll_the_languages( array( 'display_names_as' => 'slug' ) );
				echo '</ul>';
			}
			if ( aadt_opt( 'cta_text' ) ) {
				echo '<a class="btn btn-cta" href="' . esc_url( aad_href( aad_opt( 'cta_url' ) ) ) . '">' . esc_html( aad_opt( 'cta_text' ) ) . '</a>';
			}
			?>
		</nav>
	</div>
</header>

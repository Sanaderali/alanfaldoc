<?php
/**
 * Top bar, logo, menu and quote button.
 *
 * @package AlAnfalDoc
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- aadt_icon() returns fixed SVG markup.
$aadt_wa    = aadt_core() ? aad_wa_link() : '';
$aadt_mail  = aadt_opt( 'email' );
?>
<?php if ( aadt_core() ) : ?>
<div class="topbar"><div class="topbar-in">
	<span><?php echo esc_html( aad_opt( 'tagline' ) ); ?></span>
	<span class="topbar-links">
		<?php if ( $aadt_wa ) : ?>
			<a href="<?php echo esc_url( $aadt_wa ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( 'WhatsApp ' . aad_wa_show() ); ?>"><?php echo aadt_icon( 'whatsapp' ); ?><bdi dir="ltr"><?php echo esc_html( aad_wa_show() ); ?></bdi></a>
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
		<nav id="menu" class="menu" aria-label="<?php esc_attr_e( 'Main', 'alanfal-doc' ); ?>"><div class="menu-panel">
			<div class="menu-top"><strong><?php esc_html_e( 'Menu', 'alanfal-doc' ); ?></strong><button class="menu-close" type="button" aria-label="<?php esc_attr_e( 'Close menu', 'alanfal-doc' ); ?>"><?php echo aadt_icon( 'xmark' ) ? aadt_icon( 'xmark' ) : '&times;'; ?></button></div>
			<div class="menu-search"><?php get_search_form(); ?></div>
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
			?>
			<?php if ( aadt_core() ) : ?>
			<div class="menu-foot">
				<?php if ( aad_opt( 'cta_text' ) ) : ?>
				<a class="btn btn-cta" href="<?php echo esc_url( aad_href( aad_opt( 'cta_url' ) ) ); ?>"><?php echo esc_html( aad_opt( 'cta_text' ) ); ?></a>
				<?php endif; ?>
				<div class="menu-quick">
					<?php if ( aad_wa_link() ) : ?>
					<a class="btn btn-outline" href="<?php echo esc_url( aad_wa_link() ); ?>" target="_blank" rel="noopener"><?php echo aadt_icon( 'whatsapp' ); ?><span class="sr"><?php esc_html_e( 'WhatsApp', 'alanfal-doc' ); ?></span></a>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
		</div></nav>
		<div class="nav-tools">
			<form role="search" method="get" class="hs" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="sr" for="hs"><?php esc_html_e( 'Search', 'alanfal-doc' ); ?></label>
				<input type="search" id="hs" name="s" placeholder="<?php esc_attr_e( 'Search services, countries, guides...', 'alanfal-doc' ); ?>" autocomplete="off" required>
				<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'alanfal-doc' ); ?>"><?php echo aadt_icon( 'magnifying-glass' ); ?></button>
			</form>
			<?php echo aadt_core() ? aad_lang_menu() : ''; ?>
			<?php if ( aadt_core() && aad_opt( 'cta_text' ) ) : ?>
			<a class="btn btn-cta nav-cta" href="<?php echo esc_url( aad_href( aad_opt( 'cta_url' ) ) ); ?>"><?php echo esc_html( aad_opt( 'cta_text' ) ); ?></a>
			<?php endif; ?>
			<button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="<?php esc_attr_e( 'Menu', 'alanfal-doc' ); ?>"><i aria-hidden="true"></i></button>
		</div>
	</div>
</header>

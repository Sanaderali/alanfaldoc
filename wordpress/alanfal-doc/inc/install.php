<?php
/**
 * Appearance > Al Anfal setup: installs the two plugins with one click and leads to the content import.
 *
 * @package AlAnfalDoc
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'Al Anfal setup', 'alanfal-doc' ), __( 'Al Anfal setup', 'alanfal-doc' ), 'install_plugins', 'alanfal-setup', 'aadt_setup_page' );
	}
);

add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( current_user_can( 'install_plugins' ) && ! aadt_core() && ( ! $s || 'appearance_page_alanfal-setup' !== $s->id ) ) {
			echo '<div class="notice notice-info"><p><strong>Al Anfal Doc:</strong> ' . esc_html__( 'finish the setup to add your services, countries, events and pages.', 'alanfal-doc' ) . ' <a class="button button-primary" href="' . esc_url( admin_url( 'themes.php?page=alanfal-setup' ) ) . '">' . esc_html__( 'Open the setup', 'alanfal-doc' ) . '</a></p></div>';
		}
	}
);

/** Newest bundled plugin version, to offer an update after a theme update. */
function aadt_core_outdated() {
	return defined( 'AAD_VERSION' ) && version_compare( AAD_VERSION, AADT_VERSION, '<' );
}

function aadt_setup_page() {
	$core = aadt_core();
	$el   = did_action( 'elementor/loaded' );
	$done = get_option( 'aad_setup_done' );
	$step = function ( $n, $ok, $title, $text, $button ) {
		echo '<div class="card" style="max-width:760px"><h2>' . ( $ok ? '<span style="color:#0a5c36">&#10003;</span> ' : (int) $n . '. ' ) . esc_html( $title ) . '</h2><p>' . esc_html( $text ) . '</p>' . $button . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	};
	$btn  = function ( $what, $label ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="aadt_install"><input type="hidden" name="what" value="' . esc_attr( $what ) . '">' . wp_nonce_field( 'aadt_install', '_wpnonce', true, false ) . '<button class="button button-primary">' . esc_html( $label ) . '</button></form>';
	};
	echo '<div class="wrap"><h1>' . esc_html__( 'Al Anfal setup', 'alanfal-doc' ) . '</h1>';
	if ( isset( $_GET['err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['err'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	$old = aadt_core_outdated();
	$step( 1, $core && ! $old, __( 'Al Anfal Core plugin', 'alanfal-doc' ), __( 'Services, countries, events, enquiries and the editable sections. It is included in this theme.', 'alanfal-doc' ), $core && ! $old ? '' : $btn( 'core', $old ? __( 'Update', 'alanfal-doc' ) : __( 'Install and activate', 'alanfal-doc' ) ) );
	$step( 2, $el, __( 'Elementor (free)', 'alanfal-doc' ), __( 'Edit every page visually. The free version is enough.', 'alanfal-doc' ), $el ? '' : $btn( 'elementor', __( 'Install and activate', 'alanfal-doc' ) ) );
	$step( 3, $done, __( 'Content', 'alanfal-doc' ), __( 'Fill the website with all pages, services, countries and articles.', 'alanfal-doc' ), $core ? '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=alanfal-import' ) ) . '">' . esc_html__( 'Go to the import', 'alanfal-doc' ) . '</a></p>' : '' );
	echo '</div>';
}

add_action(
	'admin_post_aadt_install',
	function () {
		check_admin_referer( 'aadt_install' );
		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to install plugins.', 'alanfal-doc' ) );
		}
		$what = isset( $_POST['what'] ) && 'elementor' === $_POST['what'] ? 'elementor' : 'core';
		$file = 'elementor' === $what ? 'elementor/elementor.php' : 'alanfal-core/alanfal-core.php';
		$err  = '';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( ! file_exists( WP_PLUGIN_DIR . '/' . $file ) || ( 'core' === $what && aadt_core_outdated() ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$src = get_template_directory() . '/inc/alanfal-core.zip';
			if ( 'elementor' === $what ) {
				$api = plugins_api( 'plugin_information', array( 'slug' => 'elementor', 'fields' => array( 'sections' => false ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				$src = is_wp_error( $api ) ? '' : $api->download_link;
				$err = is_wp_error( $api ) ? $api->get_error_message() : '';
			}
			if ( $src ) {
				$skin = new WP_Ajax_Upgrader_Skin();
				$up   = new Plugin_Upgrader( $skin );
				$res = $up->install( $src, array( 'overwrite_package' => true ) );
				if ( is_wp_error( $res ) ) {
					$err = $res->get_error_message();
				} elseif ( ! $res ) {
					$err = trim( __( 'The plugin could not be installed. Add it in Plugins > Add New instead.', 'alanfal-doc' ) . ' ' . wp_strip_all_tags( $skin->get_error_messages() ) );
				}
			}
		}
		if ( ! $err ) {
			$res = activate_plugin( $file );
			$err = is_wp_error( $res ) ? $res->get_error_message() : '';
			delete_transient( 'elementor_activation_redirect' );
		}
		wp_safe_redirect( admin_url( 'themes.php?page=alanfal-setup' . ( $err ? '&err=' . rawurlencode( $err ) : '' ) ) );
		exit;
	}
);

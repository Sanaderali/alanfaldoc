<?php
/**
 * Al Anfal > Settings: contact details, social links, analytics and layout options.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

function aad_setting_groups() {
	return array(
		__( 'Contact details', 'alanfal-core' )       => array(
			'tagline'    => array( __( 'Top bar line', 'alanfal-core' ), 'text' ),
			'email'      => array( __( 'Email', 'alanfal-core' ), 'text' ),
			'whatsapp'   => array( __( 'WhatsApp number with country code (empty = no button)', 'alanfal-core' ), 'text' ),
			'wa_message' => array( __( 'WhatsApp first message', 'alanfal-core' ), 'text' ),
			'address'    => array( __( 'Address', 'alanfal-core' ), 'text' ),
			'hours'      => array( __( 'Opening hours (one per line)', 'alanfal-core' ), 'textarea' ),
			'legal_name' => array( __( 'Legal company name', 'alanfal-core' ), 'text' ),
			'about'      => array( __( 'Short text in the footer', 'alanfal-core' ), 'textarea' ),
		),
		__( 'Header button', 'alanfal-core' )         => array(
			'cta_text' => array( __( 'Text', 'alanfal-core' ), 'text' ),
			'cta_url'  => array( __( 'Link', 'alanfal-core' ), 'text' ),
		),
		__( 'Enquiries', 'alanfal-core' )             => array(
			'notify_email' => array( __( 'Send new enquiries to (empty = the email above; several addresses: separate with commas)', 'alanfal-core' ), 'text' ),
			'autoreply'    => array( __( 'Send a confirmation email to the visitor', 'alanfal-core' ), 'check' ),
		),
		__( 'Social media links', 'alanfal-core' )    => array(
			'facebook'  => array( 'Facebook', 'url' ),
			'instagram' => array( 'Instagram', 'url' ),
			'linkedin'  => array( 'LinkedIn', 'url' ),
			'x'         => array( 'X', 'url' ),
			'youtube'   => array( 'YouTube', 'url' ),
			'tiktok'    => array( 'TikTok', 'url' ),
		),
		__( 'Google and Bing', 'alanfal-core' )       => array(
			'ga_id'       => array( __( 'Google Analytics ID (G-...)', 'alanfal-core' ), 'text' ),
			'google_code' => array( __( 'Google Search Console verification code', 'alanfal-core' ), 'text' ),
			'bing_code'   => array( __( 'Bing verification code', 'alanfal-core' ), 'text' ),
		),
		__( 'Languages', 'alanfal-core' )             => array(
			'groq_key' => array( __( 'Groq API key: texts that have no translation yet are translated in the background, a few every 5 minutes (stays on the server; empty = off)', 'alanfal-core' ), 'secret' ),
		),
		__( 'Layout and speed', 'alanfal-core' )      => array(
			'header_tpl' => array( __( 'Header: use an Elementor template instead', 'alanfal-core' ), 'template' ),
			'footer_tpl' => array( __( 'Footer: use an Elementor template instead', 'alanfal-core' ), 'template' ),
			'fast_mode'  => array( __( 'Fast mode: pages made only of Al Anfal sections are shown to visitors without loading Elementor files', 'alanfal-core' ), 'check' ),
			'motion'     => array( __( 'Animations: sections, cards and buttons move gently (visitors who switched animations off on their device never see them)', 'alanfal-core' ), 'check' ),
		),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Al Anfal', 'alanfal-core' ), __( 'Al Anfal', 'alanfal-core' ), 'manage_options', 'alanfal', 'aad_settings_page', 'dashicons-building', 3 );
		add_submenu_page( 'alanfal', __( 'Settings', 'alanfal-core' ), __( 'Settings', 'alanfal-core' ), 'manage_options', 'alanfal', 'aad_settings_page' );
		add_submenu_page( 'alanfal', __( 'Import content', 'alanfal-core' ), __( 'Import content', 'alanfal-core' ), 'manage_options', 'alanfal-import', 'aad_import_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting( 'aad_settings', 'aad_settings', array( 'sanitize_callback' => 'aad_sanitize_settings' ) );
	}
);

function aad_sanitize_settings( $in ) {
	$out = array();
	foreach ( aad_setting_groups() as $fields ) {
		foreach ( $fields as $k => $f ) {
			$v = isset( $in[ $k ] ) ? $in[ $k ] : '';
			if ( 'textarea' === $f[1] ) {
				$out[ $k ] = sanitize_textarea_field( $v );
			} elseif ( 'url' === $f[1] ) {
				$out[ $k ] = esc_url_raw( $v );
			} elseif ( 'secret' === $f[1] ) {
				// Shown as dots; left as it is unless a new one is typed. A single minus removes it.
				$v         = sanitize_text_field( $v );
				$old       = 'groq_key' === $k && 0 !== strpos( aad_opt( $k ), 'gsk_' ) ? '' : aad_opt( $k );
				$out[ $k ] = '-' === $v ? '' : ( '' === $v ? $old : $v );
				if ( 'groq_key' === $k && '' !== $v && '-' !== $v ) {
					if ( preg_match( '/^gsk_\w{20,}$/', $v ) ) {
						delete_transient( 'aad_tr_rest' );
						delete_option( 'aad_tr_code' );
					} else {
						$out[ $k ] = $old;
						add_settings_error( 'aad_settings', 'groq', __( 'The Groq key was not saved: a key starts with gsk_ and has no spaces. Please copy it again from console.groq.com/keys.', 'alanfal-core' ) );
					}
				}
			} elseif ( 'check' === $f[1] ) {
				$out[ $k ] = $v ? '1' : '0';
			} elseif ( 'template' === $f[1] ) {
				$out[ $k ] = $v ? absint( $v ) : '';
			} else {
				$out[ $k ] = sanitize_text_field( $v );
			}
		}
	}
	// Accept a pasted <meta> tag as well as the bare code.
	foreach ( array( 'google_code', 'bing_code' ) as $k ) {
		if ( isset( $in[ $k ] ) && preg_match( '/content=["\']([^"\']+)/', $in[ $k ], $m ) ) {
			$out[ $k ] = sanitize_text_field( $m[1] );
		}
	}
	if ( $out['ga_id'] && ! preg_match( '/^G-[A-Z0-9]+$/i', $out['ga_id'] ) ) {
		$out['ga_id'] = '';
	}
	return $out;
}

function aad_settings_page() {
	$tpls = get_posts(
		array(
			'post_type'   => 'elementor_library',
			'numberposts' => 100,
			'post_status' => 'publish',
		)
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Al Anfal settings', 'alanfal-core' ) . '</h1>';
	settings_errors();
	echo '<form method="post" action="options.php">';
	settings_fields( 'aad_settings' );
	foreach ( aad_setting_groups() as $title => $fields ) {
		echo '<div class="aad-card"><h2>' . esc_html( $title ) . '</h2>';
		if ( isset( $fields['groq_key'] ) ) {
			echo '<p>' . wp_kses( implode( '<br>', array_map( 'esc_html', aad_lang_status() ) ), array( 'br' => array() ) ) . '</p>';
		}
		foreach ( $fields as $k => $f ) {
			$n = 'aad_settings[' . $k . ']';
			$v = aad_opt( $k );
			echo '<div class="aad-field">';
			if ( 'check' === $f[1] ) {
				printf( '<label><input type="checkbox" name="%s" value="1"%s> %s</label>', esc_attr( $n ), checked( $v, '1', false ), esc_html( $f[0] ) );
			} else {
				printf( '<label for="%s"><strong>%s</strong></label>', esc_attr( 'aad-' . $k ), esc_html( $f[0] ) );
				if ( 'textarea' === $f[1] ) {
					printf( '<textarea id="%s" name="%s" rows="3">%s</textarea>', esc_attr( 'aad-' . $k ), esc_attr( $n ), esc_textarea( $v ) );
				} elseif ( 'template' === $f[1] ) {
					printf( '<select id="%s" name="%s"><option value="">%s</option>', esc_attr( 'aad-' . $k ), esc_attr( $n ), esc_html__( 'Theme default (fastest)', 'alanfal-core' ) );
					foreach ( $tpls as $t ) {
						printf( '<option value="%d"%s>%s</option>', (int) $t->ID, selected( (int) $v, $t->ID, false ), esc_html( $t->post_title ) );
					}
					echo '</select>';
				} elseif ( 'secret' === $f[1] ) {
					printf( '<input id="%s" type="password" name="%s" value="" autocomplete="new-password" placeholder="%s">', esc_attr( 'aad-' . $k ), esc_attr( $n ), esc_attr( ( 'groq_key' === $k ? aad_lang_key() : $v ) ? __( 'Saved. Type a new key to change it, or - to remove it.', 'alanfal-core' ) : '' ) );
				} else {
					printf( '<input id="%s" type="text" name="%s" value="%s">', esc_attr( 'aad-' . $k ), esc_attr( $n ), esc_attr( $v ) );
				}
			}
			echo '</div>';
		}
		echo '</div>';
	}
	submit_button();
	echo '</form></div>';
}

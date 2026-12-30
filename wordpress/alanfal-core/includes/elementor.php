<?php
/**
 * Elementor (free) integration: widgets, page data, colours and the fast output for visitors.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	function ( $m ) {
		$m->add_category(
			'alanfal',
			array(
				'title' => __( 'Al Anfal sections', 'alanfal-core' ),
				'icon'  => 'eicon-site-logo',
			)
		);
	}
);

add_action(
	'elementor/widgets/register',
	function ( $manager ) {
		require_once AAD_DIR . 'includes/elementor-widgets.php';
		foreach ( array_keys( aad_sections() ) as $key ) {
			$class = 'AAD_Widget_' . $key;
			if ( class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
);

/** The theme brings its own font and colours, so Elementor does not need Google Fonts. */
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

/** One page section as Elementor data: a full-width container that holds one Al Anfal widget. */
function aad_el( $key, $settings = array() ) {
	$id   = function () {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	};
	$conf = aad_sections();
	foreach ( $settings as $k => $v ) {
		$f = $conf[ $key ]['fields'][ $k ];
		if ( 'url' === $f['type'] ) {
			$settings[ $k ] = array(
				'url'         => $v,
				'is_external' => '',
				'nofollow'    => '',
			);
		} elseif ( 'repeater' === $f['type'] ) {
			$settings[ $k ] = aad_el_rows( $f, $v );
		}
	}
	return array(
		'id'       => $id(),
		'elType'   => 'container',
		'settings' => array( '_title' => $conf[ $key ]['title'] ) + aad_el_box(),
		'elements' => array(
			array(
				'id'         => $id(),
				'elType'     => 'widget',
				'settings'   => (object) $settings,
				'elements'   => array(),
				'widgetType' => 'aad-' . str_replace( '_', '-', $key ),
			),
		),
		'isInner'  => false,
	);
}

/** Repeater rows in the shape Elementor stores them. */
function aad_el_rows( $field, $rows ) {
	foreach ( $rows as &$row ) {
		foreach ( $row as $k => $v ) {
			$type = isset( $field['extra'][ $k ] ) ? $field['extra'][ $k ]['type'] : 'text';
			if ( 'url' === $type && ! is_array( $v ) ) {
				$row[ $k ] = array( 'url' => $v );
			} elseif ( 'image' === $type && ! is_array( $v ) ) {
				$row[ $k ] = array( 'url' => $v );
			}
		}
		$row['_id'] = substr( md5( wp_json_encode( $row ) . wp_rand() ), 0, 7 );
	}
	return $rows;
}

/** Container without gaps or paddings, edge to edge. */
function aad_el_box() {
	$zero = array(
		'unit'     => 'px',
		'top'      => '0',
		'right'    => '0',
		'bottom'   => '0',
		'left'     => '0',
		'isLinked' => true,
	);
	return array(
		'content_width' => 'full',
		'padding'       => $zero,
		'flex_gap'      => array(
			'unit'     => 'px',
			'size'     => 0,
			'column'   => '0',
			'row'      => '0',
			'isLinked' => true,
		),
	);
}

/** Decoded Elementor data of a page. */
function aad_el_data( $post_id ) {
	$d = get_post_meta( $post_id, '_elementor_data', true );
	$d = is_string( $d ) ? json_decode( $d, true ) : $d;
	return is_array( $d ) ? $d : array();
}

/** True when a page consists only of Al Anfal sections in untouched containers, so it can be printed without Elementor. */
function aad_el_simple( $els ) {
	static $known = null;
	if ( null === $known ) {
		$known = aad_sections();
	}
	foreach ( $els as $e ) {
		$set = isset( $e['settings'] ) ? (array) $e['settings'] : array();
		if ( 'container' === $e['elType'] ) {
			$box = aad_el_box();
			unset( $set['_title'] );
			foreach ( $set as $k => $v ) {
				if ( ! isset( $box[ $k ] ) || $box[ $k ] != $v ) { // phpcs:ignore Universal.Operators.StrictComparisons -- "0" and 0 are the same here.
					return false;
				}
			}
			if ( empty( $e['elements'] ) || ! aad_el_simple( $e['elements'] ) ) {
				return false;
			}
			continue;
		}
		$key = isset( $e['widgetType'] ) && 0 === strpos( $e['widgetType'], 'aad-' ) ? str_replace( '-', '_', substr( $e['widgetType'], 4 ) ) : '';
		if ( ! $key || ! isset( $known[ $key ] ) || array_diff_key( $set, $known[ $key ]['fields'] ) ) {
			return false;
		}
	}
	return (bool) $els;
}

/** Print stored Elementor data without Elementor: our sections fully, the basic free widgets in a simple form. */
function aad_el_print( $els ) {
	foreach ( $els as $e ) {
		$set  = isset( $e['settings'] ) ? (array) $e['settings'] : array();
		$type = isset( $e['widgetType'] ) ? $e['widgetType'] : '';
		if ( 0 === strpos( $type, 'aad-' ) ) {
			aad_section( str_replace( '-', '_', substr( $type, 4 ) ), $set );
		} elseif ( 'heading' === $type ) {
			echo '<div class="wrap"><h2>' . wp_kses_post( isset( $set['title'] ) ? $set['title'] : '' ) . '</h2></div>';
		} elseif ( 'text-editor' === $type ) {
			echo '<div class="wrap prose">' . wp_kses_post( isset( $set['editor'] ) ? $set['editor'] : '' ) . '</div>';
		} elseif ( 'image' === $type && ! empty( $set['image'] ) ) {
			echo '<div class="wrap">' . aad_img( $set['image'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} elseif ( 'button' === $type ) {
			echo '<div class="wrap">' . aad_btn( isset( $set['text'] ) ? $set['text'] : '', isset( $set['link'] ) ? $set['link'] : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! empty( $e['elements'] ) ) {
			aad_el_print( $e['elements'] );
		}
	}
}

/** Is this page made with Elementor (even when the plugin is currently off)? */
function aad_is_built( $post_id ) {
	return 'builder' === get_metadata_raw( 'post', $post_id, '_elementor_edit_mode', true );
}

/** The page that is printed directly in this request (0 = none). */
function aad_fast_page() {
	static $id = null;
	if ( null === $id ) {
		$id = 0;
		if ( did_action( 'wp' ) && is_page() && ! is_preview() && ! post_password_required() && ! isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$p    = get_queried_object_id();
			$off  = ! did_action( 'elementor/loaded' );
			$fast = '1' === (string) aad_opt( 'fast_mode' ) && ! is_user_logged_in();
			if ( aad_is_built( $p ) && ( $off || ( $fast && aad_el_simple( aad_el_data( $p ) ) ) ) ) {
				$id = $p;
			}
		}
	}
	return $id;
}

/** Tell Elementor there is nothing to load for a page we print ourselves. */
add_action(
	'wp',
	function () {
		$fast = aad_fast_page();
		if ( $fast ) {
			add_filter(
				'get_post_metadata',
				function ( $v, $post_id, $key ) use ( $fast ) {
					return '_elementor_edit_mode' === $key && (int) $post_id === $fast ? array( '' ) : $v;
				},
				10,
				3
			);
		}
	}
);

/** Elementor was installed after the import: apply the settings then. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'aad_setup_done' ) && ! get_option( 'aad_elementor_done' ) && current_user_can( 'manage_options' ) ) {
			aad_elementor_setup();
		}
	}
);

/** Elementor in the theme's look: called by the importer or when Elementor is added later. */
function aad_elementor_setup() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return false;
	}
	update_option( 'elementor_cpt_support', array_values( array_unique( array_merge( (array) get_option( 'elementor_cpt_support', array( 'page', 'post' ) ), array( 'aad_service', 'aad_country', 'aad_event', 'aad_landing', 'aad_region' ) ) ) ) );
	update_option( 'elementor_disable_color_schemes', 'yes' );
	update_option( 'elementor_disable_typography_schemes', 'yes' );
	update_option( 'elementor_google_font', '0' );
	update_option( 'elementor_onboarded', true );
	$kits = \Elementor\Plugin::$instance->kits_manager;
	$kit  = $kits->get_active_kit();
	if ( ! $kit || ! $kit->get_id() ) {
		$kits->create_default();
		$kit = $kits->get_active_kit();
	}
	if ( $kit && $kit->get_id() && ! get_post_meta( $kit->get_id(), '_aad_kit', true ) ) {
		$color = function ( $id, $title, $c ) {
			return array(
				'_id'   => $id,
				'title' => $title,
				'color' => $c,
			);
		};
		$font  = function ( $id, $title, $w ) {
			return array(
				'_id'                    => $id,
				'title'                  => $title,
				'typography_typography'  => 'custom',
				'typography_font_family' => 'Montserrat',
				'typography_font_weight' => $w,
			);
		};
		$kit->update_settings(
			array(
				'system_colors'     => array( $color( 'primary', 'Green', '#0A5C36' ), $color( 'secondary', 'Dark green', '#04301C' ), $color( 'text', 'Text', '#14231B' ), $color( 'accent', 'Bright green', '#12935A' ) ),
				'custom_colors'     => array( $color( 'aadpale', 'Light green', '#ECF7F1' ), $color( 'aadgrey', 'Very light green', '#F6FBF8' ), $color( 'aadwhite', 'White', '#FFFFFF' ) ),
				'system_typography' => array( $font( 'primary', 'Headings', '700' ), $font( 'secondary', 'Sub-headings', '600' ), $font( 'text', 'Text', '400' ), $font( 'accent', 'Buttons', '700' ) ),
				'container_width'   => array(
					'unit' => 'px',
					'size' => 1180,
				),
			)
		);
		update_post_meta( $kit->get_id(), '_aad_kit', 1 );
	}
	update_option( 'aad_elementor_done', 1 );
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return true;
}

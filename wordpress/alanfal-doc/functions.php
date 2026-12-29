<?php
/**
 * Al Anfal Doc theme.
 *
 * @package AlAnfalDoc
 */

defined( 'ABSPATH' ) || exit;

define( 'AADT_VERSION', '1.0.0' );

require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/template.php';
if ( is_admin() ) {
	require get_template_directory() . '/inc/install.php';
}

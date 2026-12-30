<?php
/**
 * Plugin Name:       Al Anfal Core
 * Description:       Services, countries, events, FAQs, reviews, enquiries, Elementor widgets and the content importer for the Al Anfal Doc theme. Keeps your content safe if the theme is ever changed.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Al Anfal Documents Clearing Services LLC
 * Author URI:        https://alanfaldoc.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       alanfal-core
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

define( 'AAD_VERSION', '1.0.0' );
define( 'AAD_FILE', __FILE__ );
define( 'AAD_DIR', plugin_dir_path( __FILE__ ) );
define( 'AAD_URL', plugin_dir_url( __FILE__ ) );

require_once AAD_DIR . 'includes/helpers.php';
require_once AAD_DIR . 'includes/lang.php';
require_once AAD_DIR . 'includes/guard.php';
require_once AAD_DIR . 'includes/queue.php';
require_once AAD_DIR . 'includes/post-types.php';
require_once AAD_DIR . 'includes/meta.php';
require_once AAD_DIR . 'includes/settings.php';
require_once AAD_DIR . 'includes/events.php';
require_once AAD_DIR . 'includes/enquiries.php';
require_once AAD_DIR . 'includes/reviews.php';
require_once AAD_DIR . 'includes/sections.php';
require_once AAD_DIR . 'includes/seo.php';
require_once AAD_DIR . 'includes/indexnow.php';
require_once AAD_DIR . 'includes/articles.php';
require_once AAD_DIR . 'includes/elementor.php';
require_once AAD_DIR . 'includes/importer.php';

register_activation_hook(
	__FILE__,
	function () {
		aad_register_types();
		aad_rewrite_rules();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

<?php
/**
 * Plugin Name: Optinexs Core
 * Description: Site features for optinexs.co.uk: central contact settings, enquiry form with stored submissions, SEO meta, Open Graph, structured data, and the page installer. Designed for the Optinexs block theme.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Author: Optinexs Solutions
 * License: GPL-2.0-or-later
 * Text Domain: optinexs-core
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

define( 'OX_CORE_VERSION', '1.0.0' );
define( 'OX_CORE_FILE', __FILE__ );
define( 'OX_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'OX_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once OX_CORE_DIR . 'includes/settings.php';
require_once OX_CORE_DIR . 'includes/shortcodes.php';
require_once OX_CORE_DIR . 'includes/forms.php';
require_once OX_CORE_DIR . 'includes/seo.php';
require_once OX_CORE_DIR . 'includes/setup.php';
require_once OX_CORE_DIR . 'includes/hardening.php';

register_activation_hook( __FILE__, 'ox_core_activate' );

/**
 * Activation: register content types, install pages, flush rewrite rules.
 */
function ox_core_activate() {
	ox_register_enquiry_post_type();
	ox_install_content();
	flush_rewrite_rules();
}

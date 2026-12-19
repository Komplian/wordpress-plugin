<?php
/**
 * Plugin Name:       Komplian Sales OS Connector
 * Plugin URI:        https://komplian.com/integrations
 * Description:       Connect your WordPress to Komplian: the AI chat and website button, your forms and booking calendars as blocks, and the articles Kai writes published on your blog with their SEO title.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Komplian
 * Author URI:        https://komplian.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       komplian-sales-os-connector
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

define( 'KOMPLIAN_VERSION', '1.2.0' );
define( 'KOMPLIAN_FILE', __FILE__ );
define( 'KOMPLIAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'KOMPLIAN_URL', plugin_dir_url( __FILE__ ) );

/*
 * Where Komplian answers. A developer can point the plugin at a local copy of
 * Komplian by defining these in wp-config.php; nobody else needs to.
 */
if ( ! defined( 'KOMPLIAN_API_URL' ) ) {
	define( 'KOMPLIAN_API_URL', 'https://api.komplian.com' );
}
if ( ! defined( 'KOMPLIAN_APP_URL' ) ) {
	define( 'KOMPLIAN_APP_URL', 'https://app.komplian.com' );
}
/*
 * Where visitors' browsers load the chat from. The same API, unless the site
 * reaches Komplian at an address browsers cannot (a WordPress in a container).
 */
if ( ! defined( 'KOMPLIAN_PUBLIC_API_URL' ) ) {
	define( 'KOMPLIAN_PUBLIC_API_URL', KOMPLIAN_API_URL );
}

require_once KOMPLIAN_DIR . 'includes/class-komplian-api.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-service-user.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-connection.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-embeds.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-seo.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-languages.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-rest.php';
require_once KOMPLIAN_DIR . 'includes/class-komplian-admin.php';

Komplian_Service_User::init();
Komplian_Connection::init();
Komplian_Embeds::init();
Komplian_Seo::init();
Komplian_Languages::init();
Komplian_Rest::init();
Komplian_Admin::init();

register_deactivation_hook( __FILE__, array( 'Komplian_Connection', 'deactivate' ) );

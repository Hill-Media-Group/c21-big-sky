<?php
/**
 * Plugin Name:       Century 21 Big Sky Core
 * Description:       Agents, communities, routed lead forms, MLS search slots, and SEO/AEO schema for Century 21 Big Sky.
 * Version: 0.6.1
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Hill Media Group
 * Author URI:        https://hillmediagroup.com
 * Text Domain:       c21bs
 */

defined( 'ABSPATH' ) || exit;

define( 'C21BS_VERSION', '0.6.1' );
define( 'C21BS_FILE', __FILE__ );
define( 'C21BS_DIR', plugin_dir_path( __FILE__ ) );
define( 'C21BS_URL', plugin_dir_url( __FILE__ ) );

require_once C21BS_DIR . 'inc/helpers.php';
require_once C21BS_DIR . 'inc/settings.php';
require_once C21BS_DIR . 'inc/post-types.php';
require_once C21BS_DIR . 'inc/offices.php';
require_once C21BS_DIR . 'inc/fields.php';
require_once C21BS_DIR . 'inc/shortcodes.php';
require_once C21BS_DIR . 'inc/forms.php';
require_once C21BS_DIR . 'inc/seo.php';
require_once C21BS_DIR . 'inc/schema.php';
require_once C21BS_DIR . 'inc/brand.php';
require_once C21BS_DIR . 'inc/photos.php';
require_once C21BS_DIR . 'inc/town-photos.php';
require_once C21BS_DIR . 'inc/home.php';
require_once C21BS_DIR . 'inc/hero.php';
require_once C21BS_DIR . 'inc/agent-page.php';
require_once C21BS_DIR . 'inc/community-page.php';
require_once C21BS_DIR . 'inc/pages.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once C21BS_DIR . 'inc/cli.php';
}

register_activation_hook( __FILE__, function () {
	c21bs_register_post_types();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'c21bs-core', C21BS_URL . 'assets/core.css', array(), C21BS_VERSION );
} );

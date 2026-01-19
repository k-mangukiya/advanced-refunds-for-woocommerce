<?php
/**
 * Plugin Name:       Advanced Refunds for WooCommerce
 * Description:       Add a dedicated refund management system to your WooCommerce store. Allow customers to request refunds and manage them from the admin panel.
 * Version:           1.0.0
 * Requires at least: 5.2
 * Requires PHP:      7.4
 * Author:            kmangukiya
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advanced-refunds-for-woocommerce
 *
 * @package Advanced_Refunds_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ARWC_FILE' ) ) :
    define( 'ARWC_FILE', __FILE__ ); // Define the plugin file path.
endif;

if ( ! defined( 'ARWC_BASENAME' ) ) :
    define( 'ARWC_BASENAME', plugin_basename( ARWC_FILE ) ); // Define the plugin basename.
endif;

if ( ! defined( 'ARWC_VERSION' ) ) :
    define( 'ARWC_VERSION', '1.0.0' ); // Define the plugin version.
endif;

if ( ! defined( 'ARWC_PATH' ) ) :
    define( 'ARWC_PATH', plugin_dir_path( __FILE__ ) ); // Define the plugin directory path.
endif;

if ( ! defined( 'ARWC_TEMPLATE_PATH' ) ) :
	define( 'ARWC_TEMPLATE_PATH', ARWC_PATH . '/templates/' ); // Define the plugin directory path.
endif;

if ( ! defined( 'ARWC_URL' ) ) :
    define( 'ARWC_URL', plugin_dir_url( __FILE__ ) ); // Define the plugin directory URL.
endif;

if ( ! class_exists( 'ARWC', false ) ) :
    include_once ARWC_PATH . 'includes/class-arwc.php';
    include_once ARWC_PATH . 'includes/hpos.php';
endif;

$GLOBALS['ARWC'] = ARWC::instance();

if (class_exists ( 'ARWC' )) :
    register_activation_hook( __FILE__, [ 'ARWC', 'plugin_activate' ] );
endif;

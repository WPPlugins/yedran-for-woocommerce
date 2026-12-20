<?php
/**
 * Plugin Name:       Yedran for WooCommerce
 * Description:       Connects your WooCommerce store to Yedran: its sales chat on every storefront page, answering shoppers from your catalogue and orders and recognising customers who are logged in.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Yedran
 * Author URI:        https://yedran.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       yedran-for-woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 */

defined( 'ABSPATH' ) || exit;

define( 'YEDRAN_WC_VERSION', '1.0.0' );
define( 'YEDRAN_WC_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-yedran-wc-connection.php';
require_once __DIR__ . '/includes/class-yedran-wc-rest.php';
require_once __DIR__ . '/includes/class-yedran-wc-storefront.php';
require_once __DIR__ . '/includes/class-yedran-wc-admin.php';

/** Output: none; WooCommerce told this plugin works with its order tables, which it never reads directly. */
function yedran_wc_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', YEDRAN_WC_FILE, true );
	}
}

add_action( 'before_woocommerce_init', 'yedran_wc_declare_compatibility' );
add_action( 'rest_api_init', array( 'Yedran_WC_REST', 'register' ) );
add_action( 'wp_enqueue_scripts', array( 'Yedran_WC_Storefront', 'enqueue_widget' ) );
add_filter( 'script_loader_tag', array( 'Yedran_WC_Storefront', 'widget_tag' ), 10, 2 );
add_action( 'wp_head', array( 'Yedran_WC_Storefront', 'identity_meta' ) );
add_action( 'wc_ajax_yedran_identity', array( 'Yedran_WC_Storefront', 'identity' ) );
add_action( 'admin_menu', array( 'Yedran_WC_Admin', 'menu' ) );
add_action( 'admin_post_yedran_wc_widget', array( 'Yedran_WC_Admin', 'save_widget' ) );
add_action( 'admin_post_yedran_wc_disconnect', array( 'Yedran_WC_Admin', 'disconnect' ) );
add_filter( 'plugin_action_links_' . plugin_basename( YEDRAN_WC_FILE ), array( 'Yedran_WC_Admin', 'action_links' ) );

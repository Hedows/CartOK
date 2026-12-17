<?php
/**
 * Plugin Name:       Cartok – Click to Chat Button & Cart Checkout for WooCommerce
 * Plugin URI:        https://hedows.com/wordpress/cartok-plugin/
 * Description:       Floating WhatsApp chat button and chat popup for your whole site, plus WooCommerce ordering on WhatsApp: order buttons, order form popup, cart popup, share button, shortcode and block.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * Author:            Hedows Technologies
 * Author URI:        https://hedows.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cartok
 *
 * @package Cartok
 */

defined( 'ABSPATH' ) || exit;

define( 'CARTOK_VERSION', '1.0.0' );
define( 'CARTOK_FILE', __FILE__ );
define( 'CARTOK_DIR', plugin_dir_path( __FILE__ ) );
define( 'CARTOK_URL', plugin_dir_url( __FILE__ ) );

require_once CARTOK_DIR . 'includes/class-cartok-settings.php';

// Declare compatibility with HPOS (custom order tables) and Cart/Checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CARTOK_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CARTOK_FILE, true );
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		set_transient( 'cartok_activated', 1, 60 );
		if ( false === get_option( Cartok_Settings::OPTION ) ) {
			add_option( Cartok_Settings::OPTION, array(), '', false );
		}
		require_once CARTOK_DIR . 'includes/class-cartok-helpers.php';
		require_once CARTOK_DIR . 'includes/class-cartok-data.php';
		Cartok_Data::install();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'cartok_purge' );
	}
);

add_action( 'init', 'cartok_boot', 0 );

/**
 * Boot the plugin. The floating button works on any site; the WooCommerce
 * features load only when WooCommerce is active and enabled in the settings.
 */
function cartok_boot() {
	require_once CARTOK_DIR . 'includes/class-cartok-helpers.php';
	require_once CARTOK_DIR . 'includes/class-cartok-data.php';
	require_once CARTOK_DIR . 'includes/class-cartok-float.php';
	require_once CARTOK_DIR . 'includes/class-cartok-blocks.php';

	Cartok_Settings::instance();
	Cartok_Data::instance();
	Cartok_Float::instance();
	Cartok_Blocks::instance();

	// WooCommerce admin menu tidy-up works even when the ordering features are switched off.
	if ( is_admin() && class_exists( 'WooCommerce' ) ) {
		require_once CARTOK_DIR . 'includes/class-cartok-admin-menu.php';
		Cartok_Admin_Menu::instance();
	}

	if ( class_exists( 'WooCommerce' ) && Cartok_Settings::is( 'woo_enabled' ) ) {
		require_once CARTOK_DIR . 'includes/class-cartok-frontend.php';
		require_once CARTOK_DIR . 'includes/class-cartok-order.php';
		require_once CARTOK_DIR . 'includes/class-cartok-admin.php';

		Cartok_Frontend::instance();
		Cartok_Order::instance();
		Cartok_Admin::instance();
	}
}

/**
 * Suggested text for Settings > Privacy > Policy Guide.
 */
add_action(
	'admin_init',
	static function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'Cartok',
			wp_kses_post(
				'<p class="privacy-policy-tutorial">' . __( 'Cartok opens WhatsApp when a visitor clicks a chat or order button. It does not send visitor data to any server of its own.', 'cartok' ) . '</p>'
				. '<strong class="privacy-policy-tutorial">' . __( 'Suggested text:', 'cartok' ) . '</strong> '
				. __( 'When you click a WhatsApp button on this site, your browser opens WhatsApp with a prefilled message. The message may contain the page you were viewing and, for orders, the products and the contact details you entered in the order form. WhatsApp (Meta Platforms, Inc.) processes this data under its own privacy policy. We keep an anonymous counter of button clicks (date, page and agent name only). If you place an order through the form, your details may also be emailed to the shop and to you.', 'cartok' )
			)
		);
	}
);

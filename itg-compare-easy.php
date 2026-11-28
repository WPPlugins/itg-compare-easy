<?php
/**
 * Plugin Name: ITG Compare Easy
 * Plugin URI:  https://it-gradient.ru/itg-compare-easy
 * Description: Lightweight product comparison for WooCommerce with jQuery, AJAX, Cookie storage and Elementor widgets.
 * Version:     1.5.0
 * Author:      IT-Gradient
 * Author URI:  https://it-gradient.ru
 * License:     GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: itg-compare-easy
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to: 11.2.1
 * Elementor tested up to: 4.4.2
 *
 * @package ITG_Compare_Easy
 *
 * ITG Compare Easy is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( PHP_VERSION_ID < 80000 ) {
	add_action( 'admin_notices', static function () {
		echo '<div class="notice notice-error"><p>'
			. esc_html__( 'ITG Compare Easy requires PHP 8.0 or newer.', 'itg-compare-easy' )
			. '</p></div>';
	} );
	return;
}

if ( version_compare( $GLOBALS['wp_version'] ?? '0.0', '6.0', '<' ) ) {
	add_action( 'admin_notices', static function () {
		echo '<div class="notice notice-error"><p>'
			. esc_html__( 'ITG Compare Easy requires WordPress 6.0 or newer.', 'itg-compare-easy' )
			. '</p></div>';
	} );
	return;
}

define( 'ITGCOEA_VERSION', '1.5.0' );
define( 'ITGCOEA_FILE',    __FILE__ );
define( 'ITGCOEA_DIR',     plugin_dir_path( __FILE__ ) );
define( 'ITGCOEA_URL',     plugin_dir_url( __FILE__ ) );
define( 'ITGCOEA_COOKIE',  'itgcoea_items' );
define( 'ITGCOEA_LEGACY_COOKIE', 'itg_cmp_items' );

/* -----------------------------------------------------------------------
 * "Settings" link on the Plugins list screen
 * --------------------------------------------------------------------- */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( array $links ): array {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=itg-compare-easy' ) ),
		esc_html__( 'Settings', 'itg-compare-easy' )
	);
	array_unshift( $links, $settings_link );
	return $links;
} );

/* -----------------------------------------------------------------------
 * WooCommerce HPOS compatibility
 * --------------------------------------------------------------------- */
add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables', __FILE__, true
		);
	}
} );

/* -----------------------------------------------------------------------
 * Bootstrap
 * --------------------------------------------------------------------- */
add_action( 'plugins_loaded', static function () {

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', static function () {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'ITG Compare Easy requires WooCommerce to be installed and active.', 'itg-compare-easy' )
				. '</p></div>';
		} );
		return;
	}

	if ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '7.0', '<' ) ) {
		add_action( 'admin_notices', static function () {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'ITG Compare Easy requires WooCommerce 7.0 or newer.', 'itg-compare-easy' )
				. '</p></div>';
		} );
		return;
	}

	require_once ITGCOEA_DIR . 'includes/class-itgcoea-cookie.php';
	require_once ITGCOEA_DIR . 'includes/class-itgcoea-ajax.php';
	require_once ITGCOEA_DIR . 'includes/class-itgcoea-shortcode.php';
	require_once ITGCOEA_DIR . 'includes/class-itgcoea-page-setup.php';
	require_once ITGCOEA_DIR . 'includes/class-itgcoea-frontend.php';
	require_once ITGCOEA_DIR . 'includes/class-itgcoea-settings.php';
	ITGCOEA_Page_Setup::migrate_legacy_option();
	ITGCOEA_Settings::init();
	ITGCOEA_Cookie::init();
	ITGCOEA_Ajax::init();
	ITGCOEA_Shortcode::init();
	ITGCOEA_Frontend::init();

	/**
	 * Fires after the plugin has booted and all subsystems are initialized.
	 */
	do_action( 'itgcoea_loaded' );

	add_action( 'elementor/widgets/register', static function ( $manager ) {
		require_once ITGCOEA_DIR . 'elementor/class-itgcoea-button-widget.php';
		require_once ITGCOEA_DIR . 'elementor/class-itgcoea-table-widget.php';
		if ( ! $manager->get_widget_types( 'itgcoea_compare_button' ) ) {
			$manager->register( new ITGCOEA_Button_Widget() );
		}
		if ( ! $manager->get_widget_types( 'itgcoea_compare_table' ) ) {
			$manager->register( new ITGCOEA_Table_Widget() );
		}
	} );
} );

/* -----------------------------------------------------------------------
 * Activation / Deactivation
 * --------------------------------------------------------------------- */
register_activation_hook( __FILE__, static function () {
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, static function () {
	flush_rewrite_rules();
} );

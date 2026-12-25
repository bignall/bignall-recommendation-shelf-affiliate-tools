<?php
/**
 * Plugin Name:       Bignall Recommendation Shelf Affiliate Tools
 * Plugin URI:        https://rbcreativesolutions.net/bignall-recommendation-shelf-affiliate-tools/
 * Description:       Writes item descriptions and social posts with AI, turns your WarriorPlus and JVZoo offers into Recommendation Shelf items, cloaks links from the item screen, shows clicks for each item and link, and emails you about links that stopped paying.
 * Version:           0.11.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  bignall-recommendation-shelf, bignall-offer-links
 * Author:            RB Creative Solutions
 * Author URI:        https://rbcreativesolutions.net/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bignall-recommendation-shelf-affiliate-tools
 *
 * @package BignallRSAffiliateTools
 */

defined( 'ABSPATH' ) || exit;

// Keep this file PHP 5.6-compatible so old hosts get a notice instead of a parse error.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Recommendation Shelf Affiliate Tools requires PHP 8.1 or newer.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p></div>';
		}
	);
	return;
}

// The same add-on from before it was renamed (Where to Buy Pro, then Where to Buy Affiliate
// Tools) uses the same settings, so Recommendation Shelf Affiliate Tools turns it off and takes over.
$bignall_rs_affiliate_tools_old = array( 'where-to-buy-affiliate-tools/where-to-buy-affiliate-tools.php', 'where-to-buy-pro/where-to-buy-pro.php' );
$bignall_rs_affiliate_tools_off = function () use ( $bignall_rs_affiliate_tools_old ) {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	foreach ( $bignall_rs_affiliate_tools_old as $old ) {
		if ( is_plugin_active( $old ) ) {
			deactivate_plugins( $old, true );
		}
	}
};
register_activation_hook( __FILE__, $bignall_rs_affiliate_tools_off );
add_action( 'admin_init', $bignall_rs_affiliate_tools_off );

// Another copy is already loaded in this request: let it run, and the old one is turned off above.
if ( defined( 'WTBP_FILE' ) || defined( 'BIGNALL_RS_AFFILIATE_TOOLS_FILE' ) || defined( 'WHERE_TO_BUY_AFFILIATE_TOOLS_FILE' ) ) {
	return;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Recommendation Shelf Affiliate Tools is missing its dependencies. Run "composer install" in the plugin folder, or install a release zip.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p></div>';
		}
	);
	return;
}

if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}
require_once __DIR__ . '/vendor/autoload.php';

define( 'BIGNALL_RS_AFFILIATE_TOOLS_FILE', __FILE__ );

BignallRSAffiliateTools\Bootstrap::plugin( __FILE__ )->boot();

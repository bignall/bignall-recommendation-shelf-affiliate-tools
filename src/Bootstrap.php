<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package PickShelfAffiliateTools
 */

declare(strict_types=1);

namespace PickShelfAffiliateTools;

use PickShelfAffiliateTools\Admin\ImportPage;
use PickShelfAffiliateTools\Admin\SettingsPage;
use PickShelfAffiliateTools\Vendor\Bignall\WPFoundation\Plugin;
use PickShelfAffiliateTools\Vendor\Bignall\WPFoundation\Support\Handlers\RemoteRegistrationHandler;
use PickShelfAffiliateTools\Vendor\Bignall\WPFoundation\Support\Support;

final class Bootstrap {

	public const PREFIX       = 'wtbp';
	public const CORE         = 'pickshelf/pickshelf.php';
	public const CORE_VERSION = '0.15.0';

	public const SUPPORT_URL  = 'https://rbcreativesolutions.net/support/';
	public const PRIVACY_URL  = 'https://rbcreativesolutions.net/privacy-policy/';
	public const REGISTER_URL = 'https://rbcreativesolutions.net/wp-json/rb-registrations/v1/register';

	/**
	 * The support box on Pro's own screens, with optional free registration. Shared with the
	 * other RB Creative Solutions plugins, so registering once covers them all.
	 */
	public static function support(): Support {
		return Support::make( self::SUPPORT_URL )
			->author( 'RB Creative Solutions' )
			->group( 'rb-creative-solutions' )
			->registration(
				new RemoteRegistrationHandler( self::REGISTER_URL ),
				perks: array(
					__( 'Priority email support', 'pickshelf-affiliate-tools' ),
					__( 'Early access to new versions', 'pickshelf-affiliate-tools' ),
					__( 'Setup tips for PickShelf Affiliate Tools', 'pickshelf-affiliate-tools' ),
				),
				privacyUrl: self::PRIVACY_URL,
				confirmByEmail: true
			)
			->screens( 'pickshelf_item_page_' . ImportPage::SLUG, 'pickshelf_item_page_' . SettingsPage::SLUG )
			// Not on WordPress.org yet, so no review link in the footer.
			->reviewUrl( '' );
	}

	public static function plugin( string $file ): Plugin {
		return Plugin::create( $file, self::PREFIX )
			->requires(
				php: '8.1',
				wp: '6.5',
				plugins: array(
					self::CORE => 'PickShelf',
				)
			)
			->requirement( array( self::class, 'coreVersion' ) )
			->requirement( array( self::class, 'cloaker' ) )
			->options(
				array(
					Settings::OPTION   => Settings::defaults(),
					ImageRoles::OPTION => ImageRoles::defaults(),
				)
			)
			->settings( Ai\Settings::store() )
			->options(
				array(
					Ai\Writer::LOG   => array(),
					Ai\Queue::OPTION => array(),
					Ai\Queue::STATUS => array(),
				)
			)
			->cron( DeadLinks::HOOK, 'weekly' )
			->migration( '0.8.0', array( Migrations::class, 'pickShelfNames' ) )
			->deleteDataOnUninstall( true )
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) )
			// On init, so its translated text isn't loaded too early.
			->onReady(
				static function ( Plugin $plugin ): void {
					add_action( 'init', static fn () => $plugin->support( self::support() ) );
				}
			);
	}

	/**
	 * Offer Link Cloaker must be active. Checked by its constant rather than its folder, so it
	 * works from either folder: offer-link-cloaker, or aff-link-cloaker from before the rename.
	 */
	public static function cloaker(): ?string {
		if ( defined( 'ALC_FILE' ) ) {
			return null;
		}
		/* translators: %s: plugin name */
		return sprintf( __( 'The plugin "%s" must be installed and active.', 'pickshelf-affiliate-tools' ), 'Offer Link Cloaker' );
	}

	/** PickShelf must be new enough to have the item editor and Social posts hooks Pro uses. */
	public static function coreVersion(): ?string {
		if ( ! defined( 'PICKSHELF_FILE' ) ) {
			return null; // Not active: the plugin requirement reports that.
		}
		$version = (string) get_file_data( PICKSHELF_FILE, array( 'Version' => 'Version' ) )['Version'];
		if ( version_compare( $version, self::CORE_VERSION, '>=' ) ) {
			return null;
		}
		/* translators: 1: required version, 2: installed version */
		return sprintf( __( 'PickShelf Affiliate Tools needs PickShelf %1$s or newer (you have %2$s).', 'pickshelf-affiliate-tools' ), self::CORE_VERSION, $version );
	}
}

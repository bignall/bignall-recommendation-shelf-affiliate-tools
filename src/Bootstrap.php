<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools;

use BignallRSAffiliateTools\Admin\ImportPage;
use BignallRSAffiliateTools\Admin\SettingsPage;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Plugin;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Support\Handlers\RemoteRegistrationHandler;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Support\Support;

final class Bootstrap {

	public const PREFIX       = 'wtbp';
	public const CORE         = 'bignall-recommendation-shelf/bignall-recommendation-shelf.php';
	public const CORE_VERSION = '0.16.1';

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
					__( 'Priority email support', 'bignall-recommendation-shelf-affiliate-tools' ),
					__( 'Early access to new versions', 'bignall-recommendation-shelf-affiliate-tools' ),
					__( 'Setup tips for Recommendation Shelf Affiliate Tools', 'bignall-recommendation-shelf-affiliate-tools' ),
				),
				privacyUrl: self::PRIVACY_URL,
				confirmByEmail: true
			)
			->screens( 'bignall_rs_item_page_' . ImportPage::SLUG, 'bignall_rs_item_page_' . SettingsPage::SLUG )
			// Not on WordPress.org yet, so no review link in the footer.
			->reviewUrl( '' );
	}

	public static function plugin( string $file ): Plugin {
		return Plugin::create( $file, self::PREFIX )
			->requires(
				php: '8.1',
				wp: '6.5',
				plugins: array(
					self::CORE => 'Bignall Recommendation Shelf',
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
			->migration( '0.8.0', array( Migrations::class, 'recommendationShelfNames' ) )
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
	 * Bignall Offer Links must be running. Its constant is only set once it has started, not
	 * while it waits to take over from Offer Link Cloaker, its old name.
	 *
	 * The requirement messages aren't translated: they're checked before init, and loading
	 * translations that early makes WordPress print a notice on sites that show debug messages,
	 * which stops redirects such as /go/ links.
	 */
	public static function cloaker(): ?string {
		if ( defined( 'BIGNALL_OL_FILE' ) ) {
			return null;
		}
		return 'The plugin "Bignall Offer Links" must be installed and active.';
	}

	/** Recommendation Shelf must be new enough to have the item editor and Social posts hooks Pro uses. */
	public static function coreVersion(): ?string {
		if ( ! defined( 'BIGNALL_RS_FILE' ) ) {
			return null; // Not active: the plugin requirement reports that.
		}
		$version = (string) get_file_data( BIGNALL_RS_FILE, array( 'Version' => 'Version' ) )['Version'];
		if ( version_compare( $version, self::CORE_VERSION, '>=' ) ) {
			return null;
		}
		return sprintf( 'Recommendation Shelf Affiliate Tools needs Recommendation Shelf %1$s or newer (you have %2$s).', self::CORE_VERSION, $version );
	}
}

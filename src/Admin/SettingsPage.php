<?php
/**
 * Recommendation Shelf → Affiliate Tools.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRSAffiliateTools\App;
use BignallRSAffiliateTools\DeadLinks;
use BignallRSAffiliateTools\Settings;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Admin\Tabs;

final class SettingsPage {

	public const SLUG = 'wtbp-settings';

	/** The tabs' ids, which are also their #anchors. */
	public const TAB_SETTINGS = 'settings';
	public const TAB_ROLES    = 'image-roles';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 21 );
		add_action( 'admin_post_wtbp_test_email', array( self::class, 'testEmail' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( string $hook ): void {
		if ( 'bignall_rs_item_page_' . self::SLUG !== $hook ) {
			return;
		}
		Tabs::enqueue();
		wp_enqueue_style( 'wtbp-settings-page', App::url( 'assets/settings-page.css' ), array(), App::version() );
	}

	/** @param string $tab Tab to open: one of the TAB_ constants. */
	public static function url( array $args = array(), string $tab = '' ): string {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=bignall_rs_item&page=' . self::SLUG ) ) . ( '' !== $tab ? '#' . $tab : '' );
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=bignall_rs_item', __( 'Recommendation Shelf Affiliate Tools Settings', 'bignall-recommendation-shelf-affiliate-tools' ), __( 'Affiliate Tools', 'bignall-recommendation-shelf-affiliate-tools' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function testEmail(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'bignall-recommendation-shelf-affiliate-tools' ), 403 );
		}
		check_admin_referer( 'wtbp_test_email' );
		$result = DeadLinks::send( true );
		wp_safe_redirect( self::url( array( 'wtbp_tested' => $result < 0 ? 'failed' : (string) $result ), self::TAB_SETTINGS ) );
		exit;
	}

	public static function render(): void {
		?>
		<div class="wrap wtbp-settings">
			<h1><?php esc_html_e( 'Recommendation Shelf Affiliate Tools Settings', 'bignall-recommendation-shelf-affiliate-tools' ); ?></h1>
			<?php
			( new Tabs( 'wtbp-settings-tabs', __( 'Settings sections', 'bignall-recommendation-shelf-affiliate-tools' ) ) )
				->tab( self::TAB_SETTINGS, __( 'Settings', 'bignall-recommendation-shelf-affiliate-tools' ), array( self::class, 'settings' ) )
				->tab( self::TAB_ROLES, __( 'Image roles', 'bignall-recommendation-shelf-affiliate-tools' ), array( ImageRolesSettings::class, 'render' ) )
				->render();
			?>
		</div>
		<?php
	}

	/** A tab's title, then "Settings saved" if that tab was just saved. */
	public static function heading( string $title, string $tab ): void {
		echo '<h2 class="wtbp-tab-title">' . esc_html( $title ) . '</h2>';
		if ( ! isset( $_GET['saved'] ) || $tab !== $_GET['saved'] ) { // phpcs:ignore WordPress.Security
			return;
		}
		foreach ( get_settings_errors() as $message ) {
			$type = in_array( $message['type'], array( 'updated', 'success' ), true ) ? 'success' : 'error';
			// "inline" keeps WordPress from moving it out of the tab.
			echo '<div class="notice notice-' . esc_attr( $type ) . ' inline"><p>' . wp_kses_post( $message['message'] ) . '</p></div>';
		}
	}

	/** Hidden fields for a tab's own form. Saving comes back to the same tab. */
	public static function fields( string $group, string $tab ): void {
		settings_fields( $group );
		// After settings_fields(), which prints one without the tab.
		echo '<input type="hidden" name="_wp_http_referer" value="' . esc_attr( self::url( array( 'saved' => $tab ), $tab ) ) . '" />';
	}

	/** The Settings tab. */
	public static function settings(): void {
		$s      = Settings::all();
		$name   = Settings::OPTION;
		$tested = isset( $_GET['wtbp_tested'] ) ? sanitize_key( wp_unslash( $_GET['wtbp_tested'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<?php self::heading( __( 'Settings', 'bignall-recommendation-shelf-affiliate-tools' ), self::TAB_SETTINGS ); ?>
			<?php if ( 'failed' === $tested ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'WordPress couldn’t send the email. Check your site’s email setup (an SMTP plugin usually fixes this).', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p></div>
			<?php elseif ( '' !== $tested ) : ?>
				<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( /* translators: %s: email address */ __( 'Test email sent to %s.', 'bignall-recommendation-shelf-affiliate-tools' ), Settings::emailTo() ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php self::fields( Settings::GROUP, self::TAB_SETTINGS ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Imported items', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[import_status]" value="draft" <?php checked( $s['import_status'], 'draft' ); ?> /> <?php esc_html_e( 'Save as drafts, so I can add a photo and description first', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label><br />
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[import_status]" value="publish" <?php checked( $s['import_status'], 'publish' ); ?> /> <?php esc_html_e( 'Publish straight away', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Amazon links', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[cloak_amazon]" value="1" <?php checked( $s['cloak_amazon'], 1 ); ?> /> <?php esc_html_e( 'Offer “Cloak this link” for Amazon too', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off by default. Amazon Associates rules require that people can tell a link goes to Amazon, so check the current Operating Agreement before cloaking Amazon links.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Weekly link check', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[dead_link_email]" value="1" <?php checked( $s['dead_link_email'], 1 ); ?> /> <?php esc_html_e( 'Email me once a week when store links stop working', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
							<p class="description"><?php esc_html_e( 'Lists offers that were paused, banned or ended, deleted cloaked links, and broken pasted links on published items. Nothing is sent in weeks with no problems.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
							<p>
								<label for="wtbp-email-to"><?php esc_html_e( 'Send it to', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
								<input type="email" id="wtbp-email-to" class="regular-text" name="<?php echo esc_attr( $name ); ?>[email_to]" value="<?php echo esc_attr( (string) $s['email_to'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>" />
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wtbp_test_email" />
				<?php wp_nonce_field( 'wtbp_test_email' ); ?>
				<?php submit_button( __( 'Send the link check now', 'bignall-recommendation-shelf-affiliate-tools' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php
	}
}

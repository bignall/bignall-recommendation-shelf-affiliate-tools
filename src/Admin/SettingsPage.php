<?php
/**
 * PickShelf → Affiliate Tools.
 *
 * @package PickShelfAffiliateTools
 */

declare(strict_types=1);

namespace PickShelfAffiliateTools\Admin;

use PickShelfAffiliateTools\DeadLinks;
use PickShelfAffiliateTools\Settings;

final class SettingsPage {

	public const SLUG = 'wtbp-settings';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 21 );
		add_action( 'admin_post_wtbp_test_email', array( self::class, 'testEmail' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=pickshelf_item&page=' . self::SLUG ) );
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=pickshelf_item', __( 'PickShelf Affiliate Tools Settings', 'pickshelf-affiliate-tools' ), __( 'Affiliate Tools', 'pickshelf-affiliate-tools' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function testEmail(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'pickshelf-affiliate-tools' ), 403 );
		}
		check_admin_referer( 'wtbp_test_email' );
		$result = DeadLinks::send( true );
		wp_safe_redirect( self::url( array( 'wtbp_tested' => $result < 0 ? 'failed' : (string) $result ) ) );
		exit;
	}

	public static function render(): void {
		$s      = Settings::all();
		$name   = Settings::OPTION;
		$tested = isset( $_GET['wtbp_tested'] ) ? sanitize_key( wp_unslash( $_GET['wtbp_tested'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PickShelf Affiliate Tools Settings', 'pickshelf-affiliate-tools' ); ?></h1>
			<?php settings_errors(); ?>
			<?php if ( 'failed' === $tested ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'WordPress couldn’t send the email. Check your site’s email setup (an SMTP plugin usually fixes this).', 'pickshelf-affiliate-tools' ); ?></p></div>
			<?php elseif ( '' !== $tested ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %s: email address */ __( 'Test email sent to %s.', 'pickshelf-affiliate-tools' ), Settings::emailTo() ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( Settings::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Imported items', 'pickshelf-affiliate-tools' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[import_status]" value="draft" <?php checked( $s['import_status'], 'draft' ); ?> /> <?php esc_html_e( 'Save as drafts, so I can add a photo and description first', 'pickshelf-affiliate-tools' ); ?></label><br />
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[import_status]" value="publish" <?php checked( $s['import_status'], 'publish' ); ?> /> <?php esc_html_e( 'Publish straight away', 'pickshelf-affiliate-tools' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Amazon links', 'pickshelf-affiliate-tools' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[cloak_amazon]" value="1" <?php checked( $s['cloak_amazon'], 1 ); ?> /> <?php esc_html_e( 'Offer “Cloak this link” for Amazon too', 'pickshelf-affiliate-tools' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off by default. Amazon Associates rules require that people can tell a link goes to Amazon, so check the current Operating Agreement before cloaking Amazon links.', 'pickshelf-affiliate-tools' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Weekly link check', 'pickshelf-affiliate-tools' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[dead_link_email]" value="1" <?php checked( $s['dead_link_email'], 1 ); ?> /> <?php esc_html_e( 'Email me once a week when store links stop working', 'pickshelf-affiliate-tools' ); ?></label>
							<p class="description"><?php esc_html_e( 'Lists offers that were paused, banned or ended, deleted cloaked links, and broken pasted links on published items. Nothing is sent in weeks with no problems.', 'pickshelf-affiliate-tools' ); ?></p>
							<p>
								<label for="wtbp-email-to"><?php esc_html_e( 'Send it to', 'pickshelf-affiliate-tools' ); ?></label>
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
				<?php submit_button( __( 'Send the link check now', 'pickshelf-affiliate-tools' ), 'secondary', 'submit', false ); ?>
			</form>

			<?php ImageRolesSettings::render(); ?>
		</div>
		<?php
	}
}

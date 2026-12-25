<?php
/**
 * The "Image roles" tab of Recommendation Shelf → Affiliate Tools: a table of roles, each with a
 * name and an optional size (exactly, or at least). Its own form and option group, so saving
 * it can't wipe the other settings on the page.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRSAffiliateTools\App;
use BignallRSAffiliateTools\ImageRoles;

final class ImageRolesSettings {

	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( string $hook ): void {
		if ( 'bignall_rs_item_page_' . SettingsPage::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wtbp-images', App::url( 'assets/images.css' ), array(), App::version() );
		wp_enqueue_script( 'wtbp-image-roles', App::url( 'assets/image-roles.js' ), array(), App::version(), true );
	}

	public static function render(): void {
		$name  = ImageRoles::OPTION;
		$roles = ImageRoles::all();
		SettingsPage::heading( __( 'Image roles', 'bignall-recommendation-shelf-affiliate-tools' ), SettingsPage::TAB_ROLES );
		?>
		<p class="description wtbp-roles__intro"><?php esc_html_e( 'An item can have any number of images. Give each one a role, such as Banner or Icon, in the Images tab when you edit the item. One image can have several roles, and a role can have several images. The featured image is the item’s main picture.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
		<form method="post" action="options.php" class="wtbp-roles">
			<?php SettingsPage::fields( ImageRoles::GROUP, SettingsPage::TAB_ROLES ); ?>
			<table class="widefat striped wtbp-roles__table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Role', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Image size', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Width × height (pixels)', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bignall-recommendation-shelf-affiliate-tools' ); ?></span></th>
					</tr>
				</thead>
				<tbody class="wtbp-roles__rows">
					<?php
					foreach ( $roles as $i => $role ) {
						self::row( $name . '[' . $i . ']', $role );
					}
					?>
				</tbody>
			</table>
			<template class="wtbp-roles__template">
				<?php self::row( $name . '[__i__]', array( 'id' => '', 'name' => '', 'rule' => ImageRoles::ANY, 'width' => 0, 'height' => 0 ) ); ?>
			</template>
			<p>
				<button type="button" class="button wtbp-roles__add"><?php esc_html_e( 'Add a role', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'Deleting a role takes it off every image that had it; the images stay with their items. Changing a size later leaves images that no longer fit marked in the Images tab.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
			<?php submit_button( __( 'Save image roles', 'bignall-recommendation-shelf-affiliate-tools' ) ); ?>
		</form>
		<?php
	}

	/** @param array{id: string, name: string, rule: string, width: int, height: int} $role Role. */
	private static function row( string $field, array $role ): void {
		$primary = ImageRoles::PRIMARY === $role['id'];
		?>
		<tr class="wtbp-roles__row">
			<td>
				<input type="hidden" name="<?php echo esc_attr( $field ); ?>[id]" value="<?php echo esc_attr( $role['id'] ); ?>" />
				<?php if ( $primary ) : ?>
					<strong><?php echo esc_html( $role['name'] ); ?></strong>
					<span class="description"><?php esc_html_e( '(always there)', 'bignall-recommendation-shelf-affiliate-tools' ); ?></span>
				<?php else : ?>
					<label class="screen-reader-text"><?php esc_html_e( 'Role name', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $role['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Banner', 'bignall-recommendation-shelf-affiliate-tools' ); ?>" />
				<?php endif; ?>
			</td>
			<td>
				<select class="wtbp-roles__rule" name="<?php echo esc_attr( $field ); ?>[rule]" aria-label="<?php esc_attr_e( 'Image size', 'bignall-recommendation-shelf-affiliate-tools' ); ?>">
					<option value="<?php echo esc_attr( ImageRoles::ANY ); ?>" <?php selected( $role['rule'], ImageRoles::ANY ); ?>><?php esc_html_e( 'Any size', 'bignall-recommendation-shelf-affiliate-tools' ); ?></option>
					<option value="<?php echo esc_attr( ImageRoles::EXACT ); ?>" <?php selected( $role['rule'], ImageRoles::EXACT ); ?>><?php esc_html_e( 'Exactly', 'bignall-recommendation-shelf-affiliate-tools' ); ?></option>
					<option value="<?php echo esc_attr( ImageRoles::MIN ); ?>" <?php selected( $role['rule'], ImageRoles::MIN ); ?>><?php esc_html_e( 'At least', 'bignall-recommendation-shelf-affiliate-tools' ); ?></option>
				</select>
			</td>
			<td class="wtbp-roles__size">
				<input type="number" min="0" max="20000" step="1" class="small-text" name="<?php echo esc_attr( $field ); ?>[width]" value="<?php echo esc_attr( $role['width'] ? (string) $role['width'] : '' ); ?>" aria-label="<?php esc_attr_e( 'Width in pixels', 'bignall-recommendation-shelf-affiliate-tools' ); ?>" />
				×
				<input type="number" min="0" max="20000" step="1" class="small-text" name="<?php echo esc_attr( $field ); ?>[height]" value="<?php echo esc_attr( $role['height'] ? (string) $role['height'] : '' ); ?>" aria-label="<?php esc_attr_e( 'Height in pixels', 'bignall-recommendation-shelf-affiliate-tools' ); ?>" />
			</td>
			<td>
				<?php if ( ! $primary ) : ?>
					<button type="button" class="button-link button-link-delete wtbp-roles__delete"><?php esc_html_e( 'Delete', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
}

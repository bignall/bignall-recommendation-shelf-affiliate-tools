<?php
/**
 * The "Image roles" section of PickShelf → Affiliate Tools: a table of roles, each with a
 * name and an optional size (exactly, or at least). Its own form and option group, so saving
 * it can't wipe the other settings on the page.
 *
 * @package PickShelfAffiliateTools
 */

declare(strict_types=1);

namespace PickShelfAffiliateTools\Admin;

use PickShelfAffiliateTools\App;
use PickShelfAffiliateTools\ImageRoles;

final class ImageRolesSettings {

	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( string $hook ): void {
		if ( 'pickshelf_item_page_' . SettingsPage::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wtbp-images', App::url( 'assets/images.css' ), array(), App::version() );
		wp_enqueue_script( 'wtbp-image-roles', App::url( 'assets/image-roles.js' ), array(), App::version(), true );
	}

	public static function render(): void {
		$name  = ImageRoles::OPTION;
		$roles = ImageRoles::all();
		?>
		<h2 id="image-roles"><?php esc_html_e( 'Image roles', 'pickshelf-affiliate-tools' ); ?></h2>
		<p class="description wtbp-roles__intro"><?php esc_html_e( 'An item can have any number of images. Give each one a role, such as Banner or Icon, in the Images box when you edit the item. One image can have several roles, and a role can have several images. Primary is the item’s featured image.', 'pickshelf-affiliate-tools' ); ?></p>
		<form method="post" action="options.php" class="wtbp-roles">
			<?php settings_fields( ImageRoles::GROUP ); ?>
			<table class="widefat striped wtbp-roles__table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Role', 'pickshelf-affiliate-tools' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Image size', 'pickshelf-affiliate-tools' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Width × height (pixels)', 'pickshelf-affiliate-tools' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'pickshelf-affiliate-tools' ); ?></span></th>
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
				<button type="button" class="button wtbp-roles__add"><?php esc_html_e( 'Add a role', 'pickshelf-affiliate-tools' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'Deleting a role takes it off every image that had it; the images stay with their items. Changing a size later leaves images that no longer fit marked in the Images box.', 'pickshelf-affiliate-tools' ); ?></p>
			<?php submit_button( __( 'Save image roles', 'pickshelf-affiliate-tools' ) ); ?>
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
					<span class="description"><?php esc_html_e( '(the featured image; always there)', 'pickshelf-affiliate-tools' ); ?></span>
				<?php else : ?>
					<label class="screen-reader-text"><?php esc_html_e( 'Role name', 'pickshelf-affiliate-tools' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $role['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Banner', 'pickshelf-affiliate-tools' ); ?>" />
				<?php endif; ?>
			</td>
			<td>
				<select class="wtbp-roles__rule" name="<?php echo esc_attr( $field ); ?>[rule]" aria-label="<?php esc_attr_e( 'Image size', 'pickshelf-affiliate-tools' ); ?>">
					<option value="<?php echo esc_attr( ImageRoles::ANY ); ?>" <?php selected( $role['rule'], ImageRoles::ANY ); ?>><?php esc_html_e( 'Any size', 'pickshelf-affiliate-tools' ); ?></option>
					<option value="<?php echo esc_attr( ImageRoles::EXACT ); ?>" <?php selected( $role['rule'], ImageRoles::EXACT ); ?>><?php esc_html_e( 'Exactly', 'pickshelf-affiliate-tools' ); ?></option>
					<option value="<?php echo esc_attr( ImageRoles::MIN ); ?>" <?php selected( $role['rule'], ImageRoles::MIN ); ?>><?php esc_html_e( 'At least', 'pickshelf-affiliate-tools' ); ?></option>
				</select>
			</td>
			<td class="wtbp-roles__size">
				<input type="number" min="0" max="20000" step="1" class="small-text" name="<?php echo esc_attr( $field ); ?>[width]" value="<?php echo esc_attr( $role['width'] ? (string) $role['width'] : '' ); ?>" aria-label="<?php esc_attr_e( 'Width in pixels', 'pickshelf-affiliate-tools' ); ?>" />
				×
				<input type="number" min="0" max="20000" step="1" class="small-text" name="<?php echo esc_attr( $field ); ?>[height]" value="<?php echo esc_attr( $role['height'] ? (string) $role['height'] : '' ); ?>" aria-label="<?php esc_attr_e( 'Height in pixels', 'pickshelf-affiliate-tools' ); ?>" />
			</td>
			<td>
				<?php if ( ! $primary ) : ?>
					<button type="button" class="button-link button-link-delete wtbp-roles__delete"><?php esc_html_e( 'Delete', 'pickshelf-affiliate-tools' ); ?></button>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
}

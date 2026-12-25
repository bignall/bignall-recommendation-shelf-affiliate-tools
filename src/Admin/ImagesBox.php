<?php
/**
 * The "Images" tab on the item editor: add any number of images from the Media Library, drag
 * them into order, and tick the roles each one has. The Featured image choice is WordPress's own featured image.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRS\Items;
use BignallRSAffiliateTools\App;
use BignallRSAffiliateTools\ImageRoles;

final class ImagesBox {

	private const NONCE  = 'wtbp_images';
	private const NOTICE = 'wtbp_image_errors_';
	private const TAB    = 'wtb-item-images';

	public static function init(): void {
		add_filter( 'bignall_rs_item_tabs', array( self::class, 'addTab' ), 10, 2 );
		add_action( 'add_meta_boxes_' . Items::POST_TYPE, array( self::class, 'addBox' ), 30 );
		add_action( 'save_post_' . Items::POST_TYPE, array( self::class, 'save' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
	}

	/**
	 * @param array<int, array<string, mixed>> $tabs Add-ons' tabs in the item editor.
	 * @return array<int, array<string, mixed>>
	 */
	public static function addTab( array $tabs, \WP_Post $post ): array {
		$count  = count( ImageRoles::forItem( $post->ID ) );
		$tabs[] = array(
			'id'     => self::TAB,
			'label'  => __( 'Images', 'bignall-recommendation-shelf-affiliate-tools' ),
			'render' => array( self::class, 'render' ),
			'badge'  => $count ? (string) $count : '',
		);
		return $tabs;
	}

	/** A meta box only in the block editor, which has no tabs. */
	public static function addBox(): void {
		if ( use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			add_meta_box( 'wtbp-images', __( 'Images', 'bignall-recommendation-shelf-affiliate-tools' ), array( self::class, 'render' ), Items::POST_TYPE, 'normal', 'default' );
		}
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || Items::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wtbp-images', App::url( 'assets/images.css' ), array(), App::version() );
		wp_enqueue_script( 'wtbp-images', App::url( 'assets/images-box.js' ), array( 'jquery', 'jquery-ui-sortable', 'media-editor' ), App::version(), true );

		$post   = get_post();
		$roles  = array();
		$images = array();
		foreach ( ImageRoles::all() as $role ) {
			$roles[] = $role + array( 'size' => ImageRoles::sizeText( $role ) );
		}
		foreach ( $post ? ImageRoles::forItem( $post->ID ) : array() as $image ) {
			$images[] = self::imageData( $image['id'] ) + array( 'roles' => $image['roles'] );
		}

		wp_localize_script(
			'wtbp-images',
			'wtbpImages',
			array(
				'roles'  => $roles,
				'images' => $images,
				'text'   => array(
					'add'         => __( 'Add images', 'bignall-recommendation-shelf-affiliate-tools' ),
					'frameTitle'  => __( 'Add images to this item', 'bignall-recommendation-shelf-affiliate-tools' ),
					'remove'      => __( 'Remove', 'bignall-recommendation-shelf-affiliate-tools' ),
					'removeLabel' => __( 'Remove this image from the item', 'bignall-recommendation-shelf-affiliate-tools' ),
					'rolesLabel'  => __( 'Roles', 'bignall-recommendation-shelf-affiliate-tools' ),
					'empty'       => __( 'No images yet. Add images, then tick the roles each one is for.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'unknown'     => __( 'size unknown', 'bignall-recommendation-shelf-affiliate-tools' ),
					/* translators: %s: the size a role needs, e.g. "Exactly 512 × 512" */
					'needs'       => __( 'Needs: %s', 'bignall-recommendation-shelf-affiliate-tools' ),
					'noFit'       => __( 'This image doesn’t fit this role’s size any more. Save to take the role off, or change the role’s size in settings.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'drag'        => __( 'Drag to change the order', 'bignall-recommendation-shelf-affiliate-tools' ),
				),
			)
		);
	}

	/** @return array{id: int, url: string, width: int, height: int, filename: string, alt: string} */
	private static function imageData( int $id ): array {
		[ $width, $height ] = ImageRoles::size( $id );
		$thumb              = wp_get_attachment_image_src( $id, 'medium' );
		return array(
			'id'       => $id,
			'url'      => is_array( $thumb ) ? (string) $thumb[0] : (string) wp_get_attachment_url( $id ),
			'width'    => $width,
			'height'   => $height,
			'filename' => wp_basename( (string) get_attached_file( $id ) ),
			'alt'      => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		?>
		<div class="wtbp-images" data-primary="<?php echo esc_attr( (string) (int) get_post_thumbnail_id( $post ) ); ?>">
			<?php // Filled in by images-box.js. Without it nothing is sent, so saving changes nothing. ?>
			<noscript><p><?php esc_html_e( 'The Images tab needs JavaScript.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p></noscript>
		</div>
		<p class="description">
			<?php
			printf(
				/* translators: %s: link to the Image roles settings */
				esc_html__( 'The featured image is the item’s main picture. You can also set it in the Featured image box. Add or change roles in %s.', 'bignall-recommendation-shelf-affiliate-tools' ),
				'<a href="' . esc_url( SettingsPage::url( array(), SettingsPage::TAB_ROLES ) ) . '">' . esc_html__( 'Image roles settings', 'bignall-recommendation-shelf-affiliate-tools' ) . '</a>'
			);
			?>
		</p>
		<?php
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_key( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['wtbp_images'] ) && is_array( $_POST['wtbp_images'] ) ? wp_unslash( $_POST['wtbp_images'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cast below.
		if ( empty( $raw['present'] ) ) {
			return; // The box's script didn't run, so the form holds no images: leave them as they are.
		}

		$images = array();
		foreach ( is_array( $raw['items'] ?? null ) ? $raw['items'] : array() as $row ) {
			if ( is_array( $row ) ) {
				$images[] = array(
					'id'    => absint( $row['id'] ?? 0 ),
					'roles' => array_map( 'sanitize_key', is_array( $row['roles'] ?? null ) ? $row['roles'] : array() ),
				);
			}
		}
		$problems = ImageRoles::save( $post_id, $images );

		// Primary: only act when it was changed here, so a change made in the Featured image box wins.
		$primary = absint( $raw['primary'] ?? 0 );
		$was     = absint( $raw['primary_was'] ?? 0 );
		if ( $primary !== $was ) {
			$role = ImageRoles::find( ImageRoles::PRIMARY );
			[ $width, $height ] = $primary > 0 ? ImageRoles::size( $primary ) : array( 0, 0 );
			if ( 0 === $primary ) {
				delete_post_thumbnail( $post_id );
			} elseif ( null !== $role && ! ImageRoles::fits( $role, $width, $height ) ) {
				$problems[] = ImageRoles::problem( $primary, $role, $width, $height );
			} elseif ( wp_attachment_is_image( $primary ) ) {
				set_post_thumbnail( $post_id, $primary );
			}
		}

		if ( $problems ) {
			set_transient( self::NOTICE . get_current_user_id(), $problems, 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notices(): void {
		$key    = self::NOTICE . get_current_user_id();
		$errors = get_transient( $key );
		if ( ! is_array( $errors ) || ! $errors ) {
			return;
		}
		delete_transient( $key );
		foreach ( $errors as $error ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( (string) $error ) . '</p></div>';
		}
	}
}

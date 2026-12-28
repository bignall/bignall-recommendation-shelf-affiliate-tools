<?php
/**
 * Write with AI in a tab of its own in the item editor, and the "Write with AI" bulk action and
 * progress notice in the Items list.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRS\Items;
use BignallRS\Reviews;
use BignallRSAffiliateTools\Ai\Meta;
use BignallRSAffiliateTools\Ai\Queue;
use BignallRSAffiliateTools\Ai\Settings as AiSettings;
use BignallRSAffiliateTools\App;

final class AiBox {

	private const BULK = 'wtbp_ai_write';
	private const TAB  = 'wtb-item-ai';

	public static function init(): void {
		// After the Images tab, which is added at 10.
		add_filter( 'bignall_rs_item_tabs', array( self::class, 'addTab' ), 11 );
		add_action( 'bignall_rs_social_box_top', array( self::class, 'inSocialBox' ) );
		add_action( 'bignall_rs_social_box_saved', array( self::class, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'bulk_actions-edit-' . Items::POST_TYPE, array( self::class, 'bulkActions' ) );
		add_filter( 'handle_bulk_actions-edit-' . Items::POST_TYPE, array( self::class, 'handleBulk' ), 10, 3 );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || Items::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'wtbp-ai-editor', App::url( 'assets/ai-editor.css' ), array(), App::version() );
		wp_enqueue_script( 'wtbp-ai-editor', App::url( 'assets/ai-editor.js' ), array( 'wp-api-fetch' ), App::version(), true );
		wp_localize_script(
			'wtbp-ai-editor',
			'wtbpAi',
			array(
				'item' => (int) get_the_ID(),
				'ns'   => 'wtbp/v1',
				'text' => array(
					'working'      => __( 'Claude is reading the pages and writing. This can take a few minutes…', 'bignall-recommendation-shelf-affiliate-tools' ),
					'done'         => __( 'Done. The tabs with a dot have changes: read them through, change anything that isn’t right, then save.', 'bignall-recommendation-shelf-affiliate-tools' ),
					/* translators: %s: list of fields, such as "Short description, Review". */
					'filled'       => __( 'Filled in: %s.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'pagesRead'    => __( 'Pages read for the descriptions and posts:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'reviewsRead'  => __( 'Other reviews read for the review:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'kept'         => __( 'Fields that already had text were kept. Tick “Replace what’s there” to rewrite them.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'nothing'      => __( 'Tick what you’d like written first.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'review'       => __( 'Review', 'bignall-recommendation-shelf-affiliate-tools' ),
					'reviewCheck'  => __( 'Make the review yours: change anything that isn’t what you think.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'reviewEmpty'  => __( 'For a review, write a few of your own thoughts in the Review tab first, or add a link to another review there.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'noteWrite'    => __( 'Claude’s note:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'noteReview'   => __( 'Claude’s note on the review:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'failed'       => __( 'Writing failed:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'failedReview' => __( 'Writing the review failed:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'putBack'      => __( 'What you had is back.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'imageDone'    => __( 'Photo set.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'saveFirst'    => __( 'Save the item once (as a draft is fine) before writing with AI.', 'bignall-recommendation-shelf-affiliate-tools' ),
				),
			)
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $tabs Extra tabs in the item editor.
	 * @return array<int, array<string, mixed>>
	 */
	public static function addTab( array $tabs ): array {
		$tabs[] = array(
			'id'     => self::TAB,
			'label'  => __( 'Write with AI', 'bignall-recommendation-shelf-affiliate-tools' ),
			'render' => array( self::class, 'render' ),
		);
		return $tabs;
	}

	/** In the block editor, if a site turns it on for items, there are no tabs: keep it with the social posts. */
	public static function inSocialBox( \WP_Post $post ): void {
		if ( use_block_editor_for_post_type( Items::POST_TYPE ) ) {
			self::render( $post );
		}
	}

	public static function render( \WP_Post $post ): void {
		if ( ! AiSettings::isConfigured() ) {
			?>
			<div class="wtb-ai">
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the AI Writing settings. */
						wp_kses_post( __( 'Add an Anthropic API key under <a href="%s">AI Writing</a> to get help writing this item’s descriptions, review and social posts.', 'bignall-recommendation-shelf-affiliate-tools' ) ),
						esc_url( AiSettingsPage::url() )
					);
					?>
				</p>
			</div>
			<?php
			return;
		}
		$at     = (int) get_post_meta( $post->ID, Meta::AI_AT, true );
		$source = (string) get_post_meta( $post->ID, Meta::AI_SOURCE, true );
		$page   = (string) get_post_meta( $post->ID, Meta::READ_PAGE, true );
		$fields = array(
			'description' => __( 'Short description', 'bignall-recommendation-shelf-affiliate-tools' ),
			'notes'       => __( 'Full description', 'bignall-recommendation-shelf-affiliate-tools' ),
			'social'      => __( 'Social posts', 'bignall-recommendation-shelf-affiliate-tools' ),
		);
		// Recommendation Shelf before 0.18.0 has no Other reviews field.
		$review = method_exists( Reviews::class, 'parseLinks' );
		?>
		<div class="wtb-ai">
			<div class="wtb-ai__bar">
				<span class="wtb-ai__tip-wrap">
					<button type="button" class="button button-primary wtb-ai__write" aria-describedby="wtb-ai-tip"><?php esc_html_e( 'Write with AI', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
					<span class="wtb-ai__tip" id="wtb-ai-tip" role="tooltip"><?php esc_html_e( 'Claude reads the linked pages before it writes, so each use may cost several cents or more on your Anthropic account. A review is written separately and adds to that.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></span>
				</span>
				<fieldset class="wtb-ai__opts">
					<legend class="screen-reader-text"><?php esc_html_e( 'What to write', 'bignall-recommendation-shelf-affiliate-tools' ); ?></legend>
					<?php foreach ( $fields as $value => $label ) : ?>
						<label><input type="checkbox" class="wtb-ai__fill" value="<?php echo esc_attr( $value ); ?>" checked /> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					<?php if ( $review ) : ?>
						<label><input type="checkbox" class="wtb-ai__fill" value="review" aria-describedby="wtb-ai-review-note" /> <?php esc_html_e( 'Review', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
					<?php endif; ?>
				</fieldset>
			</div>
			<fieldset class="wtb-ai__opts wtb-ai__how">
				<legend><?php esc_html_e( 'For descriptions and social posts:', 'bignall-recommendation-shelf-affiliate-tools' ); ?></legend>
				<label><input type="checkbox" class="wtb-ai__source" checked /> <?php esc_html_e( 'Use what’s there as source', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
				<label><input type="checkbox" class="wtb-ai__replace" /> <?php esc_html_e( 'Replace what’s there', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
			</fieldset>
			<?php if ( $review ) : ?>
				<p class="description" id="wtb-ai-review-note"><?php esc_html_e( 'A review always builds on the thoughts in your review field and replaces them with the finished text. It reads only the links under “Other reviews”. This is just to help you out: put your own thoughts there first, even a few rough notes.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
			<?php endif; ?>
			<details class="wtb-ai__page">
				<summary>
					<?php
					esc_html_e( 'Product page for AI (optional)', 'bignall-recommendation-shelf-affiliate-tools' );
					if ( '' !== $page ) {
						echo ' <span class="description">' . esc_html( (string) wp_parse_url( $page, PHP_URL_HOST ) ) . '</span>';
					}
					?>
				</summary>
				<label class="screen-reader-text" for="wtb-read-page"><?php esc_html_e( 'Product page for AI (optional)', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
				<input type="url" id="wtb-read-page" name="bignall_rs_social[read_page]" class="large-text" placeholder="https://" value="<?php echo esc_attr( $page ); ?>" />
				<span class="description"><?php esc_html_e( 'Claude reads the pages at this item’s saved links. Add the product’s own sales page here when a link goes through a page Claude can’t get past (WarriorPlus does this).', 'bignall-recommendation-shelf-affiliate-tools' ); ?></span>
			</details>
			<p class="wtb-ai__status" role="status" aria-live="polite"></p>
			<p class="wtb-ai__undo-row" hidden><button type="button" class="button-link wtb-ai__undo"><?php esc_html_e( 'Put back what I had', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button></p>
			<div class="wtb-ai__image" hidden>
				<img alt="" />
				<p><button type="button" class="button wtb-ai__use-image"><?php esc_html_e( 'Use as the item’s photo', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
				<span class="description"><?php esc_html_e( 'Product image from the sales page. Only use images the seller lets affiliates use.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></span></p>
			</div>
			<?php if ( $at ) : ?>
				<p class="description">
				<?php
				printf(
					/* translators: 1: date, 2: where the text came from. */
					esc_html__( 'Last written with AI on %1$s (%2$s).', 'bignall-recommendation-shelf-affiliate-tools' ),
					esc_html( wp_date( (string) get_option( 'date_format' ), $at ) ),
					'page' === $source ? esc_html__( 'read the linked pages', 'bignall-recommendation-shelf-affiliate-tools' ) : esc_html__( 'from the item’s own text', 'bignall-recommendation-shelf-affiliate-tools' )
				);
				?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the product page and, when the AI button filled the form, when it was written.
	 *
	 * @param int                  $post_id Item.
	 * @param array<string, mixed> $raw     Submitted wtb_social fields.
	 */
	public static function save( int $post_id, array $raw ): void {
		if ( array_key_exists( 'read_page', $raw ) ) {
			$page = esc_url_raw( trim( (string) $raw['read_page'] ), array( 'http', 'https' ) );
			if ( '' !== $page ) {
				update_post_meta( $post_id, Meta::READ_PAGE, $page );
			} else {
				delete_post_meta( $post_id, Meta::READ_PAGE );
			}
		}
		if ( ! empty( $raw['ai_at'] ) ) {
			update_post_meta( $post_id, Meta::AI_AT, time() );
			update_post_meta( $post_id, Meta::AI_SOURCE, 'page' === ( $raw['ai_source'] ?? '' ) ? 'page' : 'item' );
		}
	}

	/** @param array<string, string> $actions */
	public static function bulkActions( array $actions ): array {
		if ( AiSettings::isConfigured() ) {
			$actions[ self::BULK ] = __( 'Write with AI', 'bignall-recommendation-shelf-affiliate-tools' );
		}
		return $actions;
	}

	/**
	 * @param string    $redirect Where to go after.
	 * @param string    $action   Bulk action.
	 * @param list<int> $ids      Chosen items.
	 */
	public static function handleBulk( string $redirect, string $action, array $ids ): string {
		if ( self::BULK !== $action || ! current_user_can( 'edit_posts' ) ) {
			return $redirect;
		}
		$ids = array_values( array_filter( array_map( 'intval', $ids ), static fn ( int $id ): bool => current_user_can( 'edit_post', $id ) ) );
		Queue::add( $ids );
		return add_query_arg( 'wtbp_ai_queued', count( $ids ), $redirect );
	}

	/** On the Items list: how bulk writing is going. */
	public static function notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-' . Items::POST_TYPE !== $screen->id ) {
			return;
		}
		$pending = count( Queue::pending() );
		$status  = Queue::status();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$queued = isset( $_GET['wtbp_ai_queued'] ) ? absint( $_GET['wtbp_ai_queued'] ) : 0;
		if ( $queued ) {
			/* translators: %d: number of items. */
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( sprintf( _n( '%d item is queued for writing with AI. They’re written one at a time in the background and marked “Needs review”.', '%d items are queued for writing with AI. They’re written one at a time in the background and marked “Needs review”.', $queued, 'bignall-recommendation-shelf-affiliate-tools' ), $queued ) ) . '</p></div>';
		} elseif ( $pending ) {
			/* translators: 1: items left, 2: items done. */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( 'Writing with AI: %1$d left, %2$d done. Reload to see progress.', 'bignall-recommendation-shelf-affiliate-tools' ), $pending, $status['done'] ) ) . '</p></div>';
		}
		if ( $status['failed'] && ! $pending ) {
			/* translators: 1: number of failed items, 2: the last error. */
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( sprintf( __( 'Writing with AI failed for %1$d item(s). Last error: %2$s', 'bignall-recommendation-shelf-affiliate-tools' ), $status['failed'], $status['error'] ) ) . '</p></div>';
			// Shown once.
			update_option(
				Queue::STATUS,
				array_merge(
					$status,
					array(
						'failed' => 0,
						'error'  => '',
					)
				),
				false
			);
		}
	}
}

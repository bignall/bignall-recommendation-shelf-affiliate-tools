<?php
/**
 * Write with AI in the item editor's Review tab (through Recommendation Shelf's
 * bignall_rs_review_box_bottom hook). It only fills the field: nothing is kept until the item is saved.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRS\Items;
use BignallRSAffiliateTools\Ai\Rest;
use BignallRSAffiliateTools\Ai\Settings as AiSettings;
use BignallRSAffiliateTools\App;

final class ReviewBox {

	public static function init(): void {
		add_action( 'bignall_rs_review_box_bottom', array( self::class, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || Items::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! AiSettings::isConfigured() ) {
			return;
		}
		// Its styles are AiBox's, on the same screen.
		wp_enqueue_script( 'wtbp-ai-review', App::url( 'assets/ai-review.js' ), array( 'wp-api-fetch' ), App::version(), true );
		wp_localize_script(
			'wtbp-ai-review',
			'wtbpAiReview',
			array(
				'item' => (int) get_the_ID(),
				'path' => '/' . Rest::NS . '/ai/review',
				'text' => array(
					'working'   => __( 'Claude is reading and writing. This can take a minute or two…', 'bignall-recommendation-shelf-affiliate-tools' ),
					'done'      => __( 'Done. Read it through and make it yours: change anything that isn’t what you think, then save.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'failed'    => __( 'Writing failed:', 'bignall-recommendation-shelf-affiliate-tools' ),
					'empty'     => __( 'Write a few of your own thoughts first, or add a link to another review.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'putBack'   => __( 'Your own text is back.', 'bignall-recommendation-shelf-affiliate-tools' ),
					'saveFirst' => __( 'Save the item once (as a draft is fine) before writing with AI.', 'bignall-recommendation-shelf-affiliate-tools' ),
				),
			)
		);
	}

	public static function render(): void {
		?>
		<div class="wtb-ai-review">
			<h3 class="wtb-ai-review__title"><?php esc_html_e( 'Write with AI', 'bignall-recommendation-shelf-affiliate-tools' ); ?></h3>
			<?php if ( AiSettings::isConfigured() ) : ?>
				<p><?php esc_html_e( 'This is just to help you out. Put your own thoughts in the review field first, even a few rough notes. AI builds the review on what you wrote, and uses the other reviews above only to fill it in.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
				<p class="wtb-ai__bar">
					<button type="button" class="button button-secondary wtb-ai-review__write"><?php esc_html_e( 'Write with AI', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
					<button type="button" class="button-link wtb-ai-review__undo" hidden><?php esc_html_e( 'Put back what I had', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button>
				</p>
				<p class="wtb-ai__status" role="status" aria-live="polite"></p>
			<?php else : ?>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the AI Writing settings. */
						wp_kses_post( __( 'Add an Anthropic API key under <a href="%s">AI Writing</a> to get help turning your thoughts into a review.', 'bignall-recommendation-shelf-affiliate-tools' ) ),
						esc_url( AiSettingsPage::url() )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}

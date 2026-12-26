<?php
/**
 * Recommendation Shelf → AI Writing: the Anthropic API key, model, effort and voice, and recent runs.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallRSAffiliateTools\Ai\Settings;
use BignallRSAffiliateTools\Ai\Writer;
use BignallRS\Items;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Plugin;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Settings\Fields;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Settings\SettingsPage as Page;

final class AiSettingsPage {

	public const SLUG = 'wtbp-ai';

	public static function init( Plugin $plugin ): void {
		$plugin->settingsPage( self::page() );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . Items::POST_TYPE . '&page=' . self::SLUG );
	}

	public static function page(): Page {
		return ( new Page( Settings::store(), self::SLUG, __( 'AI Writing', 'bignall-recommendation-shelf-affiliate-tools' ) ) )
			->parent( 'edit.php?post_type=' . Items::POST_TYPE, __( 'AI Writing', 'bignall-recommendation-shelf-affiliate-tools' ) )
			->tab( 'wtb-ai-main', __( 'AI Writing', 'bignall-recommendation-shelf-affiliate-tools' ), array( self::class, 'rows' ), __( 'Write descriptions, reviews and social posts with Claude', 'bignall-recommendation-shelf-affiliate-tools' ) );
	}

	public static function rows( Fields $f ): void {
		$f->html(
			'',
			static function (): void {
				echo '<p>' . esc_html__( 'On each item, “Write with AI” above the tabs fills in the short description, full description, social posts and review: tick the ones you want. For the descriptions and posts, Claude reads the pages at the item’s links (up to five) and, unless you untick it, uses what the fields already say. It writes in its own words, without prices or ratings. The button only fills the form: nothing is kept until you save. “Write with AI” in the Items list’s bulk actions writes the descriptions and posts of several items in the background and marks them “Needs review”.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p>';
				echo '<p>' . esc_html__( 'A review builds on the thoughts you’ve written in the Review tab, and reads only the other reviews you’ve linked to there (up to five).', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p>';
				echo '<p class="description">' . wp_kses_post(
					sprintf(
						/* translators: %s: Anthropic link. */
						__( 'This sends the item’s title, text and store links (and, for a review, your thoughts and your links to other reviews with their notes) to Anthropic’s API, and Claude may visit those pages. See <a href="%s">Anthropic’s privacy policy</a>. Reading pages is most of the cost: each use may be several cents or more, and a review adds to that.', 'bignall-recommendation-shelf-affiliate-tools' ),
						'https://www.anthropic.com/legal/privacy'
					)
				) . '</p>';
			}
		);
		if ( Settings::keyFromConstant() ) {
			$f->html(
				__( 'Anthropic API key', 'bignall-recommendation-shelf-affiliate-tools' ),
				static function (): void {
					echo '<p>' . wp_kses_post( __( 'Set in <code>wp-config.php</code> (<code>WTBP_ANTHROPIC_API_KEY</code>).', 'bignall-recommendation-shelf-affiliate-tools' ) ) . '</p>';
				}
			);
		} else {
			$f->secret(
				'api_key',
				__( 'Anthropic API key', 'bignall-recommendation-shelf-affiliate-tools' ),
				wp_kses_post(
					sprintf(
						/* translators: %s: link to the Anthropic console. */
						__( 'Create one at <a href="%s" target="_blank" rel="noopener">platform.claude.com</a>. Or keep it out of the database with <code>define( \'WTBP_ANTHROPIC_API_KEY\', \'sk-ant-…\' );</code> in wp-config.php.', 'bignall-recommendation-shelf-affiliate-tools' ),
						'https://platform.claude.com/settings/keys'
					)
				),
				placeholder: 'sk-ant-…'
			);
		}
		$f->select(
			'model',
			__( 'Model', 'bignall-recommendation-shelf-affiliate-tools' ),
			array(
				'claude-opus-5-5'   => __( 'Claude Opus 5.5 (best writing)', 'bignall-recommendation-shelf-affiliate-tools' ),
				'claude-sonnet-5-5' => __( 'Claude Sonnet 5.5 (cheaper)', 'bignall-recommendation-shelf-affiliate-tools' ),
				'claude-haiku-5-5'  => __( 'Claude Haiku 5.5 (cheapest)', 'bignall-recommendation-shelf-affiliate-tools' ),
			)
		);
		$f->select(
			'effort',
			__( 'Effort', 'bignall-recommendation-shelf-affiliate-tools' ),
			array(
				'low'    => __( 'Low (fastest)', 'bignall-recommendation-shelf-affiliate-tools' ),
				'medium' => __( 'Medium', 'bignall-recommendation-shelf-affiliate-tools' ),
				'high'   => __( 'High (most careful)', 'bignall-recommendation-shelf-affiliate-tools' ),
			),
			esc_html__( 'How much Claude thinks before writing. Medium suits most items.', 'bignall-recommendation-shelf-affiliate-tools' )
		);
		$f->textarea( 'voice', __( 'Voice', 'bignall-recommendation-shelf-affiliate-tools' ), esc_html__( 'How the writing should sound, and anything Claude should always or never do.', 'bignall-recommendation-shelf-affiliate-tools' ), rows: 6 );
		$f->checkbox( 'fetch_pages', __( 'Store pages', 'bignall-recommendation-shelf-affiliate-tools' ), __( 'Let Claude read the pages at an item’s links before it writes', 'bignall-recommendation-shelf-affiliate-tools' ), esc_html__( 'Amazon often blocks this; Claude then works from the item’s own text.', 'bignall-recommendation-shelf-affiliate-tools' ) );
		$f->checkbox( 'auto_image', __( 'Product images', 'bignall-recommendation-shelf-affiliate-tools' ), __( 'Suggest the product image from the sales page for items without a photo', 'bignall-recommendation-shelf-affiliate-tools' ), esc_html__( 'Never from Amazon. Bulk writing sets it as the item’s photo; in the editor you choose.', 'bignall-recommendation-shelf-affiliate-tools' ) );
		$f->html( __( 'Recent runs', 'bignall-recommendation-shelf-affiliate-tools' ), array( self::class, 'history' ) );
	}

	public static function history(): void {
		$runs = Writer::history();
		if ( ! $runs ) {
			echo '<p class="description">' . esc_html__( 'Nothing written yet.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:52rem"><tbody>';
		foreach ( array_slice( $runs, 0, 10 ) as $run ) {
			$title = get_the_title( (int) $run['item'] );
			printf(
				'<tr><td>%1$s</td><td><a href="%2$s">%3$s</a></td><td>%4$s</td><td>%5$s</td></tr>',
				esc_html( wp_date( 'M j, g:i a', (int) $run['time'] ) ),
				esc_url( (string) get_edit_post_link( (int) $run['item'] ) ),
				esc_html( '' !== $title ? $title : '#' . (int) $run['item'] ),
				$run['ok'] ? '<span class="wtb-status wtb-status--ok">' . esc_html__( 'Written', 'bignall-recommendation-shelf-affiliate-tools' ) . '</span>' : '<span class="wtb-status wtb-status--bad">' . esc_html__( 'Failed', 'bignall-recommendation-shelf-affiliate-tools' ) . '</span>',
				esc_html( (string) $run['detail'] )
			);
		}
		echo '</tbody></table>';
	}
}

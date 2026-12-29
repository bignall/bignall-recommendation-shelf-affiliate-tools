<?php
/**
 * Recommendation Shelf → Import Offers: make items from your WarriorPlus offers (listed from the
 * WarriorPlus API through Bignall Offer Links) or from pasted JVZoo links.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Admin;

use BignallOL\Importer;
use BignallOL\Sources\Offer;
use BignallRS\Items;
use BignallRSAffiliateTools\App;
use BignallRSAffiliateTools\Cloak;
use BignallRSAffiliateTools\OfferImport;
use BignallRSAffiliateTools\Settings;
use BignallRSAffiliateTools\Vendor\Bignall\WPFoundation\Admin\Tabs;

final class ImportPage {

	public const SLUG = 'wtbp-import';

	private const RESULTS = 'wtbp_import_results_';

	/** Each tab's id starts with this. */
	private const TABS = 'wtbp-import';

	/** Offers shown at a time. */
	private const PER_PAGE = 25;

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_post_wtbp_import', array( self::class, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/** @param string $tab Tab to open: "warriorplus" or "jvzoo". */
	public static function url( array $args = array(), string $tab = '' ): string {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=bignall_rs_item&page=' . self::SLUG ) ) . ( '' !== $tab ? '#' . self::TABS . '-' . $tab : '' );
	}

	public static function assets( string $hook ): void {
		if ( 'bignall_rs_item_page_' . self::SLUG !== $hook ) {
			return;
		}
		Tabs::enqueue();
		wp_enqueue_style( 'wtbp-import-offers', App::url( 'assets/import-offers.css' ), array(), App::version() );
		wp_enqueue_script( 'wtbp-import-offers', App::url( 'assets/import-offers.js' ), array(), App::version(), true );
		wp_localize_script(
			'wtbp-import-offers',
			'wtbpOffers',
			array(
				/* translators: 1: first offer shown, 2: last offer shown, 3: number of offers */
				'range'  => __( '%1$d–%2$d of %3$d offers', 'bignall-recommendation-shelf-affiliate-tools' ),
				/* translators: 1: page number, 2: number of pages */
				'page'   => __( 'Page %1$d of %2$d', 'bignall-recommendation-shelf-affiliate-tools' ),
				/* translators: 1: number of offers ticked */
				'chosen' => __( '%1$d selected', 'bignall-recommendation-shelf-affiliate-tools' ),
			)
		);
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=bignall_rs_item', __( 'Import Offers', 'bignall-recommendation-shelf-affiliate-tools' ), __( 'Import Offers', 'bignall-recommendation-shelf-affiliate-tools' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
	}

	public static function handle(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'bignall-recommendation-shelf-affiliate-tools' ), 403 );
		}
		check_admin_referer( 'wtbp_import' );

		$tab     = 'jvzoo' === sanitize_key( wp_unslash( $_POST['tab'] ?? '' ) ) ? 'jvzoo' : 'warriorplus';
		$status  = 'publish' === sanitize_key( wp_unslash( $_POST['status'] ?? '' ) ) && current_user_can( 'publish_posts' ) ? 'publish' : 'draft';
		$options = array(
			'status'   => $status,
			'category' => absint( $_POST['category'] ?? 0 ),
		);

		$offers = array();
		$errors = array();
		if ( 'warriorplus' === $tab ) {
			$keys   = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['offers'] ?? array() ) );
			$source = Cloak::source( 'warriorplus' );
			$all    = $source ? $source->listOffers() : array();
			if ( is_wp_error( $all ) ) {
				$errors[] = $all->get_error_message();
				$all      = array();
			}
			foreach ( $all as $offer ) {
				if ( in_array( $offer->key(), $keys, true ) ) {
					$offers[] = $offer;
				}
			}
		} else {
			$text = sanitize_textarea_field( wp_unslash( (string) ( $_POST['links'] ?? '' ) ) );
			foreach ( Importer::parsePasted( $text ) as $row ) {
				$offer = Cloak::sources()->offerFromUrl( $row['url'], $row['name'] );
				if ( is_wp_error( $offer ) ) {
					$errors[] = $row['url'] . ': ' . $offer->get_error_message();
				} elseif ( 'jvzoo' !== $offer->source && 'warriorplus' !== $offer->source ) {
					/* translators: %s: pasted URL */
					$errors[] = sprintf( __( '%s isn’t a JVZoo or WarriorPlus affiliate link.', 'bignall-recommendation-shelf-affiliate-tools' ), $row['url'] );
				} else {
					$offers[] = $offer;
				}
			}
		}

		$results = array();
		foreach ( OfferImport::run( $offers, $options ) as $r ) {
			$results[] = array(
				'name'    => $r['offer']->name,
				'status'  => $r['status'],
				'item_id' => $r['item_id'],
				'error'   => $r['error'] ? $r['error']->get_error_message() : '',
			);
		}
		set_transient( self::RESULTS . get_current_user_id(), compact( 'results', 'errors' ), HOUR_IN_SECONDS );

		wp_safe_redirect( self::url( array( 'done' => $tab ), $tab ) );
		exit;
	}

	public static function render(): void {
		$offers = self::offers();
		?>
		<div class="wrap wtbp-import">
			<h1><?php esc_html_e( 'Import Offers', 'bignall-recommendation-shelf-affiliate-tools' ); ?></h1>
			<p><?php esc_html_e( 'Make a Recommendation Shelf item for each offer you promote. Each item gets the offer’s cloaked link, so clicks are counted and the button hides itself if the offer stops paying.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
			<?php
			( new Tabs( self::TABS, __( 'Networks', 'bignall-recommendation-shelf-affiliate-tools' ) ) )
				->tab(
					self::TABS . '-warriorplus',
					'WarriorPlus',
					static function () use ( $offers ): void {
						self::form( 'warriorplus', static fn (): bool => self::warriorPlus( $offers ) );
					},
					badge: is_array( $offers ) && $offers ? number_format_i18n( count( $offers ) ) : ''
				)
				->tab(
					self::TABS . '-jvzoo',
					'JVZoo',
					static function (): void {
						self::form( 'jvzoo', static fn (): bool => self::jvzoo() );
					}
				)
				->render();
			?>
		</div>
		<?php
	}

	/**
	 * One tab's own form, so creating items from one tab leaves the other alone.
	 *
	 * @param callable(): bool $fields Prints the tab's part; whether there's anything to submit.
	 */
	private static function form( string $tab, callable $fields ): void {
		?>
		<h2 class="wtbp-tab-title"><?php echo esc_html( 'jvzoo' === $tab ? 'JVZoo' : 'WarriorPlus' ); ?></h2>
		<?php self::results( $tab ); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wtbp_import" />
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" />
			<?php
			wp_nonce_field( 'wtbp_import', '_wpnonce', true );
			if ( $fields() ) {
				self::options( $tab );
				submit_button( __( 'Create items', 'bignall-recommendation-shelf-affiliate-tools' ), 'primary', 'wtbp-create-' . $tab );
			}
			?>
		</form>
		<?php
	}

	/** Whether offers you aren't approved for are listed too. */
	private static function showAll(): bool {
		return ! empty( $_GET['all'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/** @return list<Offer>|\WP_Error|null The WarriorPlus offers to list, by name; null when there's no API key. */
	private static function offers(): array|\WP_Error|null {
		$source = Cloak::source( 'warriorplus' );
		if ( ! $source || ! $source->canListOffers() ) {
			return null;
		}
		$offers = $source->listOffers( isset( $_GET['refresh'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( is_wp_error( $offers ) ) {
			return $offers;
		}
		if ( ! self::showAll() ) {
			$offers = array_values( array_filter( $offers, static fn ( Offer $o ): bool => $o->isPromotable() ) );
		}
		usort( $offers, static fn ( Offer $a, Offer $b ): int => strcasecmp( $a->name, $b->name ) );
		return $offers;
	}

	/**
	 * @param list<Offer>|\WP_Error|null $offers From offers().
	 * @return bool Whether there's anything to submit.
	 */
	private static function warriorPlus( array|\WP_Error|null $offers ): bool {
		if ( null === $offers ) {
			echo '<p>' . wp_kses_post( sprintf( /* translators: %s: settings URL */ __( 'Add your WarriorPlus API key in <a href="%s">Offer Links → Settings</a> first, then come back here.', 'bignall-recommendation-shelf-affiliate-tools' ), esc_url( Cloak::settingsUrl() ) ) ) . '</p>';
			return false;
		}
		if ( is_wp_error( $offers ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $offers->get_error_message() ) . '</p></div>';
			return false;
		}
		$all = self::showAll();
		?>
		<p>
			<?php if ( $all ) : ?>
				<a href="<?php echo esc_url( self::url( array(), 'warriorplus' ) ); ?>"><?php esc_html_e( 'Show approved offers only', 'bignall-recommendation-shelf-affiliate-tools' ); ?></a>
			<?php else : ?>
				<a href="<?php echo esc_url( self::url( array( 'all' => 1 ), 'warriorplus' ) ); ?>"><?php esc_html_e( 'Show all offers, including ones you’re not approved for', 'bignall-recommendation-shelf-affiliate-tools' ); ?></a>
			<?php endif; ?>
			· <a href="<?php echo esc_url( self::url( array( 'refresh' => 1 ) + ( $all ? array( 'all' => 1 ) : array() ), 'warriorplus' ) ); ?>"><?php esc_html_e( 'Refresh from WarriorPlus', 'bignall-recommendation-shelf-affiliate-tools' ); ?></a>
		</p>
		<?php
		if ( ! $offers ) {
			echo '<p>' . esc_html__( 'No offers to show.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p>';
			return false;
		}
		$items = self::existingItems( $offers );
		?>
		<div class="wtbp-offers" data-per-page="<?php echo esc_attr( (string) self::PER_PAGE ); ?>">
		<p class="wtbp-offers__search" hidden>
			<label class="screen-reader-text" for="wtbp-offers-search"><?php esc_html_e( 'Search offers', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
			<input type="search" id="wtbp-offers-search" placeholder="<?php esc_attr_e( 'Search by offer or vendor', 'bignall-recommendation-shelf-affiliate-tools' ); ?>" autocomplete="off" />
		</p>
		<?php self::pageBar(); ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<?php // Not "check-column": WordPress's own select-all unticks rows it can't see, which would drop choices on other pages. ?>
					<td class="wtbp-offers__all"><input type="checkbox" aria-label="<?php esc_attr_e( 'Select all on this page', 'bignall-recommendation-shelf-affiliate-tools' ); ?>" /></td>
					<th><?php esc_html_e( 'Offer', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
					<th><?php esc_html_e( 'Vendor', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
					<th><?php esc_html_e( 'Your status', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
					<th><?php esc_html_e( 'Item', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $offers as $offer ) : ?>
				<?php
				$item_id = $items[ $offer->key() ] ?? 0;
				$can     = $offer->isPromotable() && ! $item_id;
				$id      = 'wtbp-offer-' . md5( $offer->key() );
				?>
				<tr>
					<th scope="row" class="check-column"><input type="checkbox" class="wtbp-offer" id="<?php echo esc_attr( $id ); ?>" name="offers[]" value="<?php echo esc_attr( $offer->key() ); ?>" <?php disabled( ! $can ); ?> /></th>
					<td><label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $offer->name ); ?></strong></label></td>
					<td><?php echo esc_html( $offer->vendor ); ?></td>
					<td><?php echo esc_html( '' !== $offer->requestStatus ? ucfirst( strtolower( $offer->requestStatus ) ) : '—' ); ?></td>
					<td>
						<?php if ( $item_id ) : ?>
							<a href="<?php echo esc_url( (string) get_edit_post_link( $item_id ) ); ?>"><?php echo esc_html( get_the_title( $item_id ) ); ?></a>
						<?php elseif ( ! $offer->isPromotable() ) : ?>
							<?php esc_html_e( 'Not approved yet', 'bignall-recommendation-shelf-affiliate-tools' ); ?>
						<?php else : ?>
							—
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="wtbp-offers__none" hidden><?php esc_html_e( 'No offers match your search.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
		<?php self::pageBar(); ?>
		</div>
		<?php
		return true;
	}

	/** The count, what's selected and the page buttons, above and below the list. The script fills it in. */
	private static function pageBar(): void {
		$buttons = array(
			'first' => array( '«', __( 'First page', 'bignall-recommendation-shelf-affiliate-tools' ) ),
			'prev'  => array( '‹', __( 'Previous page', 'bignall-recommendation-shelf-affiliate-tools' ) ),
			'next'  => array( '›', __( 'Next page', 'bignall-recommendation-shelf-affiliate-tools' ) ),
			'last'  => array( '»', __( 'Last page', 'bignall-recommendation-shelf-affiliate-tools' ) ),
		);
		?>
		<div class="wtbp-offers__bar" hidden>
			<span class="wtbp-offers__count"></span>
			<span class="wtbp-offers__chosen" hidden><span class="wtbp-offers__chosen-count"></span><button type="button" class="button-link wtbp-offers__clear"><?php esc_html_e( 'Clear', 'bignall-recommendation-shelf-affiliate-tools' ); ?></button></span>
			<span class="wtbp-offers__pages">
				<?php foreach ( $buttons as $go => [ $sign, $label ] ) : ?>
					<?php if ( 'next' === $go ) : ?>
						<span class="wtbp-offers__page"></span>
					<?php endif; ?>
					<button type="button" class="button" data-go="<?php echo esc_attr( $go ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $sign ); ?></button>
				<?php endforeach; ?>
			</span>
		</div>
		<?php
	}

	/** @return bool Whether there's anything to submit. */
	private static function jvzoo(): bool {
		?>
		<p><?php esc_html_e( 'Paste your JVZoo affiliate links, one per line, as “Product name | link” or just the link. A JVZoo link without a name is called “JVZoo product” and its number until you rename it. WarriorPlus links work here too.', 'bignall-recommendation-shelf-affiliate-tools' ); ?></p>
		<p><label class="screen-reader-text" for="wtbp-links"><?php esc_html_e( 'Affiliate links', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
		<textarea id="wtbp-links" name="links" rows="8" class="large-text code" placeholder="https://www.jvzoo.com/c/12345/67890"></textarea></p>
		<?php
		return true;
	}

	private static function options( string $tab ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => Items::TAXONOMY,
				'hide_empty' => false,
			)
		);
		$status = (string) Settings::get( 'import_status' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="wtbp-category-<?php echo esc_attr( $tab ); ?>"><?php esc_html_e( 'Category', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label></th>
				<td>
					<select id="wtbp-category-<?php echo esc_attr( $tab ); ?>" name="category">
						<option value="0"><?php esc_html_e( '— none —', 'bignall-recommendation-shelf-affiliate-tools' ); ?></option>
						<?php foreach ( is_array( $terms ) ? $terms : array() as $term ) : ?>
							<option value="<?php echo esc_attr( (string) $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'New items', 'bignall-recommendation-shelf-affiliate-tools' ); ?></th>
				<td>
					<label><input type="radio" name="status" value="draft" <?php checked( 'draft', $status ); ?> /> <?php esc_html_e( 'Drafts', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
					&nbsp;
					<label><input type="radio" name="status" value="publish" <?php checked( 'publish', $status ); ?> /> <?php esc_html_e( 'Published', 'bignall-recommendation-shelf-affiliate-tools' ); ?></label>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Items made earlier for these offers, without creating anything. Looking up every offer takes
	 * two queries each, so only offers with the same id or link as an item's cloaked link are.
	 *
	 * @param list<Offer> $offers Offers.
	 * @return array<string, int> Offer key => item id.
	 */
	private static function existingItems( array $offers ): array {
		$items = get_posts(
			array(
				'post_type'      => Items::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'meta_key'       => OfferImport::META_LINK, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);
		update_meta_cache( 'post', $items );
		$links = array_map( static fn ( int $id ): int => (int) get_post_meta( $id, OfferImport::META_LINK, true ), $items );
		update_meta_cache( 'post', $links );

		$known = array();
		foreach ( $links as $link_id ) {
			$known[ 'id:' . \BignallOL\Links::meta( $link_id, 'offer_id' ) ]    = true;
			$known[ 'url:' . \BignallOL\Links::meta( $link_id, 'target_url' ) ] = true;
		}
		unset( $known['id:'], $known['url:'] );

		$out = array();
		foreach ( $offers as $offer ) {
			if ( isset( $known[ 'id:' . $offer->offerId ] ) || isset( $known[ 'url:' . $offer->affiliateUrl ] ) ) {
				$link_id = \BignallOL\Links::findExisting( $offer->source, $offer->offerId, $offer->affiliateUrl );
				$item_id = $link_id ? OfferImport::itemFor( $link_id ) : 0;
				if ( $item_id ) {
					$out[ $offer->key() ] = $item_id;
				}
			}
		}
		return $out;
	}

	/** What the last import did, in the tab it was started from. */
	private static function results( string $tab ): void {
		if ( ! isset( $_GET['done'] ) || $tab !== $_GET['done'] ) { // phpcs:ignore WordPress.Security
			return;
		}
		$key  = self::RESULTS . get_current_user_id();
		$data = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $data ) ) {
			return;
		}
		$labels = array(
			'created' => __( 'Item created', 'bignall-recommendation-shelf-affiliate-tools' ),
			'exists'  => __( 'Already had an item', 'bignall-recommendation-shelf-affiliate-tools' ),
			'error'   => __( 'Not imported', 'bignall-recommendation-shelf-affiliate-tools' ),
		);
		foreach ( $data['errors'] as $error ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $error ) . '</p></div>';
		}
		if ( ! $data['results'] ) {
			if ( ! $data['errors'] ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Nothing was selected.', 'bignall-recommendation-shelf-affiliate-tools' ) . '</p></div>';
			}
			return;
		}
		echo '<div class="notice notice-success inline"><table class="widefat striped" style="margin:.75em 0"><tbody>';
		foreach ( $data['results'] as $r ) {
			echo '<tr><td>';
			if ( $r['item_id'] ) {
				echo '<a href="' . esc_url( (string) get_edit_post_link( (int) $r['item_id'] ) ) . '">' . esc_html( $r['name'] ) . '</a>';
			} else {
				echo esc_html( $r['name'] );
			}
			echo '</td><td>' . esc_html( $labels[ $r['status'] ] ?? $r['status'] ) . ( '' !== $r['error'] ? ': ' . esc_html( $r['error'] ) : '' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}

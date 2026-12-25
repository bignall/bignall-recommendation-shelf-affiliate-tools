<?php
/**
 * REST routes for the Recommendation Shelf browser extension. It signs in with an Application Password.
 *
 *   GET  wtbp/v1/extractor/setup          Site name, stores, categories and image roles.
 *   GET  wtbp/v1/extractor/links?search=  Cloaked links to choose from.
 *   GET  wtbp/v1/extractor/items?search=  Items to choose from, for updating one.
 *   POST wtbp/v1/extractor/items          Make an item (see Extractor::create()).
 *   GET  wtbp/v1/extractor/items/<id>     One item, as the extension shows it.
 *   POST wtbp/v1/extractor/items/<id>     Change an item (see Extractor::update()).
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools;

use BignallRS\Items;

final class ExtractorRest {

	public const NS = 'wtbp/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		// Before WordPress's own check of cookies without a nonce (100).
		add_filter( 'rest_authentication_errors', array( self::class, 'preferPassword' ), 80 );
	}

	/**
	 * Sign the extension in with its Application Password even when the browser's cookies came too.
	 *
	 * Some hosts (SiteGround) put a robot check in front of the site, and only a request with the
	 * browser's cookies gets past it once the person has passed the check. If they're also logged in
	 * to WordPress, core goes by the login cookie, ignores the password, and then refuses the request
	 * for having no nonce. The password is proof enough, and another site can't send it.
	 *
	 * @param \WP_Error|true|null $result Result so far.
	 * @return \WP_Error|true|null
	 */
	public static function preferPassword( $result ) {
		$route = (string) ( $GLOBALS['wp']->query_vars['rest_route'] ?? '' );
		if ( ! empty( $result ) || ! str_starts_with( $route, '/' . self::NS . '/extractor/' ) || ! isset( $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'] ) ) {
			return $result;
		}
		if ( ! is_user_logged_in() || null !== rest_get_authenticated_app_password() ) {
			return $result; // Not signed in by cookie: core has handled the password.
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- credentials, checked as they are, like core does.
		$user = wp_authenticate_application_password( null, wp_unslash( $_SERVER['PHP_AUTH_USER'] ), wp_unslash( $_SERVER['PHP_AUTH_PW'] ) );
		if ( $user instanceof \WP_User ) {
			wp_set_current_user( $user->ID );
			return true;
		}
		wp_set_current_user( 0 );
		return new \WP_Error( 'wtbp_extension_password', __( 'WordPress didn’t accept that user name and Application Password.', 'bignall-recommendation-shelf-affiliate-tools' ), array( 'status' => 401 ) );
	}

	/** Whether the user may make items. */
	public static function canEdit(): bool {
		$type = get_post_type_object( Items::POST_TYPE );
		return null !== $type && current_user_can( $type->cap->edit_posts );
	}

	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/extractor/setup',
			array(
				'methods'             => 'GET',
				'callback'            => static fn () => rest_ensure_response( Extractor::setup() ),
				'permission_callback' => array( self::class, 'canEdit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/extractor/links',
			array(
				'methods'             => 'GET',
				'callback'            => static fn ( \WP_REST_Request $r ) => rest_ensure_response( Extractor::links( (string) $r['search'] ) ),
				'permission_callback' => array( self::class, 'canEdit' ),
				'args'                => array(
					'search' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/extractor/items',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => static fn ( \WP_REST_Request $r ) => rest_ensure_response( Extractor::search( (string) $r['search'] ) ),
					'permission_callback' => array( self::class, 'canEdit' ),
					'args'                => array(
						'search' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'create' ),
					'permission_callback' => array( self::class, 'canEdit' ),
				),
			)
		);
		$can_item = static fn ( \WP_REST_Request $r ): bool => Extractor::canEditItem( (int) $r['id'] );
		register_rest_route(
			self::NS,
			'/extractor/items/(?P<id>\\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => static fn ( \WP_REST_Request $r ) => rest_ensure_response( Extractor::load( (int) $r['id'] ) ),
					'permission_callback' => $can_item,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'update' ),
					'permission_callback' => $can_item,
				),
			)
		);
	}

	public static function create( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$data = $request->get_json_params();
		$made = Extractor::create( is_array( $data ) ? $data : array() );
		return is_wp_error( $made ) ? $made : new \WP_REST_Response( $made, 201 );
	}

	public static function update( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$data  = $request->get_json_params();
		$saved = Extractor::update( (int) $request['id'], is_array( $data ) ? $data : array() );
		return is_wp_error( $saved ) ? $saved : rest_ensure_response( $saved );
	}
}

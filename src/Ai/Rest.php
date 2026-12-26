<?php
/**
 * REST routes for the item editor: write with AI, for the item or its review (returns text, saves
 * nothing), and use the suggested product image as the item's photo.
 *
 * @package BignallRSAffiliateTools
 */

declare(strict_types=1);

namespace BignallRSAffiliateTools\Ai;

use BignallRS\Items;
use BignallRS\Reviews;

final class Rest {

	public const NS = 'wtbp/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	public static function routes(): void {
		$item = array(
			'required'          => true,
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		);
		$can  = static fn ( \WP_REST_Request $r ): bool => current_user_can( 'edit_post', (int) $r['item'] ) && Items::POST_TYPE === get_post_type( (int) $r['item'] );
		register_rest_route(
			self::NS,
			'/ai/write',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'write' ),
				'permission_callback' => $can,
				'args'                => array(
					'item'         => $item,
					'parts'        => array(
						'type'    => 'array',
						'items'   => array(
							'type' => 'string',
							'enum' => Writer::PARTS,
						),
						'default' => Writer::PARTS,
					),
					// Whether to work from what the fields say, and what they say now, saved or not.
					'source'       => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'description'  => array( 'type' => 'string' ),
					'notes'        => array( 'type' => 'string' ),
					'social_short' => array( 'type' => 'string' ),
					'social_long'  => array( 'type' => 'string' ),
					'read_page'    => array(
						'type'              => 'string',
						'sanitize_callback' => static fn ( $v ): string => esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) ),
					),
				),
			)
		);
		// Recommendation Shelf before 0.18.0 has no Other reviews field.
		if ( method_exists( Reviews::class, 'parseLinks' ) ) {
			register_rest_route(
				self::NS,
				'/ai/review',
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'review' ),
					'permission_callback' => $can,
					'args'                => array(
						'item'   => $item,
						// What's in the fields now, saved or not.
						'review' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => static fn ( $v ): string => wp_kses_post( (string) $v ),
						),
						'links'  => array(
							'type'    => 'string',
							'default' => '',
						),
					),
				)
			);
		}
		register_rest_route(
			self::NS,
			'/ai/image',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'image' ),
				'permission_callback' => static fn ( \WP_REST_Request $r ): bool => $can( $r ) && current_user_can( 'upload_files' ),
				'args'                => array(
					'item' => $item,
					'url'  => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);
	}

	public static function write( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$now = array();
		foreach ( array( 'description', 'notes', 'social_short', 'social_long', 'read_page' ) as $field ) {
			if ( null !== $request[ $field ] ) {
				$now[ $field ] = (string) $request[ $field ];
			}
		}
		$result = Writer::write( (int) $request['item'], (array) $request['parts'], (bool) $request['source'], $now );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		$result['notes_html'] = Apply::paragraphs( $result['notes'] );
		return rest_ensure_response( $result );
	}

	public static function review( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$result = ReviewWriter::write( (int) $request['item'], (string) $request['review'], (string) $request['links'] );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		return rest_ensure_response( $result );
	}

	public static function image( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$item = (int) $request['item'];
		$id   = Apply::setImage( $item, (string) $request['url'] );
		if ( is_wp_error( $id ) ) {
			$id->add_data( array( 'status' => 400 ) );
			return $id;
		}
		require_once ABSPATH . 'wp-admin/includes/post.php';
		return rest_ensure_response(
			array(
				'id'   => $id,
				'html' => _wp_post_thumbnail_html( $id, $item ),
			)
		);
	}
}

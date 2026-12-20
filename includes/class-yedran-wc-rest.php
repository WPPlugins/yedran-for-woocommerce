<?php

defined( 'ABSPATH' ) || exit;

/** The routes Yedran calls with the store's WooCommerce API keys: pair the store, and unpair it when Yedran switches it off. */
class Yedran_WC_REST {

	/** Output: none; `POST` and `DELETE /wp-json/wc-yedran/v1/session` registered. */
	public static function register() {
		register_rest_route(
			'wc-yedran/v1',
			'/session',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'pair' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'unpair' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);
	}

	/** Output: whether the caller may manage the store. */
	public static function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/** Input: Yedran's pairing request under one of the store's API keys. Output: true once kept; 400 for a malformed field, 403 when no API key sent it. */
	public static function pair( WP_REST_Request $request ) {
		$fields = Yedran_WC_Connection::pairing_fields( $request );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$key_id = Yedran_WC_Connection::request_key_id( $request );
		if ( 0 === $key_id ) {
			return new WP_Error( 'yedran_wc_key_required', __( 'Yedran pairs the store with its WooCommerce API key.', 'yedran-for-woocommerce' ), array( 'status' => 403 ) );
		}
		Yedran_WC_Connection::pair( $fields, $key_id );
		return rest_ensure_response( true );
	}

	/** Input: Yedran's unpairing request under its API key. Output: true once the connection is forgotten and the key revoked, or when nothing was connected; 409 when another key asks. */
	public static function unpair( WP_REST_Request $request ) {
		$connection = Yedran_WC_Connection::get();
		if ( null === $connection ) {
			return rest_ensure_response( true );
		}
		if ( Yedran_WC_Connection::request_key_id( $request ) !== (int) $connection['key_id'] ) {
			return new WP_Error( 'yedran_wc_other_connection', __( 'This store is connected to Yedran under another API key.', 'yedran-for-woocommerce' ), array( 'status' => 409 ) );
		}
		Yedran_WC_Connection::forget();
		return rest_ensure_response( true );
	}
}

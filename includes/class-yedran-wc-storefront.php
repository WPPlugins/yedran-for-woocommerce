<?php

defined( 'ABSPATH' ) || exit;

/** Yedran on the storefront while the store is connected: the widget, and the store login that tells it who is logged in. */
class Yedran_WC_Storefront {

	const HANDLE = 'yedran-wc-widget';

	const VISITOR = '/^[A-Za-z0-9_-]{1,128}$/';

	/** Output: none; Yedran's widget script, from the address Yedran paired, queued in the footer when connected and switched on. */
	public static function enqueue_widget() {
		$connection = Yedran_WC_Connection::get();
		if ( null === $connection || empty( $connection['widget'] ) || empty( $connection['widget_src'] ) ) {
			return;
		}
		wp_enqueue_script(
			self::HANDLE,
			$connection['widget_src'],
			array(),
			YEDRAN_WC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/** Input: a script tag and its handle. Output: the widget's tag carrying Yedran's API base and the store's chat channel; any other tag unchanged. */
	public static function widget_tag( $tag, $handle ) {
		$connection = Yedran_WC_Connection::get();
		if ( self::HANDLE !== $handle || null === $connection ) {
			return $tag;
		}
		$data = sprintf( '<script data-api-base="%s" data-channel-id="%s" ', esc_attr( $connection['api_base'] ), esc_attr( $connection['channel_id'] ) );
		return preg_replace( '/<script /', $data, $tag, 1 );
	}

	/** Output: the meta tag naming the store's identity path for Yedran's widget, while the store is connected. */
	public static function identity_meta() {
		if ( null === Yedran_WC_Connection::get() || ! class_exists( 'WC_AJAX' ) ) {
			return;
		}
		echo '<meta name="yedran-store-identity" content="' . esc_attr( WC_AJAX::get_endpoint( 'yedran_identity' ) ) . '">' . "\n";
	}

	/** Input: the widget asking with the store's cookies, and its visitor id. Output: Yedran's answer to the store-signed session, relayed with its status; an anonymous answer when the store is not connected or the request is refused. */
	public static function identity() {
		$connection = Yedran_WC_Connection::get();
		if ( null === $connection ) {
			self::answer( 404, array( 'status' => 'anonymous' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$visitor = isset( $_GET['visitor'] ) ? sanitize_text_field( wp_unslash( $_GET['visitor'] ) ) : '';
		if ( ! preg_match( self::VISITOR, $visitor ) ) {
			self::answer( 400, array( 'status' => 'anonymous' ) );
		}
		$user                = get_current_user_id();
		$signed              = array(
			'store'     => $connection['store'],
			'customer'  => $user > 0 ? (string) $user : '',
			'visitor'   => $visitor,
			'timestamp' => (string) time(),
		);
		$signed['signature'] = hash_hmac( 'sha256', implode( "\n", array_values( $signed ) ), $connection['secret'] );
		$response            = wp_remote_get(
			$connection['identity_url'] . '?' . http_build_query( $signed ),
			array(
				'timeout' => 5,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			self::answer( 502, array( 'status' => 'anonymous' ) );
		}
		$answer = json_decode( (string) wp_remote_retrieve_body( $response ) );
		if ( ! is_object( $answer ) ) {
			self::answer( 502, array( 'status' => 'anonymous' ) );
		}
		self::answer( (int) wp_remote_retrieve_response_code( $response ), $answer );
	}

	/** Input: a status and an answer. Output: the answer as JSON, never cached, then the request ends. */
	private static function answer( $status, $answer ) {
		nocache_headers();
		wp_send_json( $answer, $status );
	}
}

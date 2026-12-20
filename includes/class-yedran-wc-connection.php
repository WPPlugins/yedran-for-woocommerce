<?php

defined( 'ABSPATH' ) || exit;

/** What Yedran handed the store at pairing, the widget switch and the WooCommerce API key Yedran holds. */
class Yedran_WC_Connection {

	const OPTION = 'yedran_wc_connection';

	const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

	const SECRET = '/^[0-9a-f]{64}$/';

	const APP_URLS = array( 'identity_url', 'disconnect_url', 'api_base', 'console_url' );

	/** Output: the connection Yedran paired (its fields, `widget` and `key_id`), or null while the store is not connected. */
	public static function get() {
		$connection = get_option( self::OPTION );
		if ( ! is_array( $connection ) || empty( $connection['store'] ) || empty( $connection['secret'] ) ) {
			return null;
		}
		return $connection;
	}

	/** Output: Yedran's console address, `YEDRAN_APP_URL` from wp-config.php when it is set. */
	public static function app_url() {
		return untrailingslashit( defined( 'YEDRAN_APP_URL' ) ? (string) YEDRAN_APP_URL : 'https://app.yedran.com' );
	}

	/** Output: the origin Yedran's widget script is served from, `YEDRAN_WIDGET_ORIGIN` from wp-config.php when it is set. */
	public static function widget_origin() {
		return self::origin( defined( 'YEDRAN_WIDGET_ORIGIN' ) ? (string) YEDRAN_WIDGET_ORIGIN : 'https://cdn.yedran.com' );
	}

	/** Input: a URL. Output: its scheme, host and port when it is http or https, else an empty string. */
	public static function origin( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return '';
		}
		$scheme = strtolower( $parts['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
		$tail = ( 'https' === $scheme && 443 === $port ) || ( 'http' === $scheme && 80 === $port ) ? '' : ':' . $port;
		return $scheme . '://' . strtolower( $parts['host'] ) . $tail;
	}

	/** Output: the Connect to Yedran link, naming this store's address. */
	public static function connect_url() {
		return self::app_url() . '/connect/woocommerce?store=' . rawurlencode( home_url( '/' ) );
	}

	/** Input: Yedran's pairing request. Output: the eight fields it carries, cleaned, or a 400 error naming the first malformed one. */
	public static function pairing_fields( WP_REST_Request $request ) {
		$fields = array();
		foreach ( array( 'store', 'secret', 'channel_id', 'identity_url', 'disconnect_url', 'api_base', 'console_url', 'widget_src' ) as $name ) {
			$value           = $request->get_param( $name );
			$fields[ $name ] = is_string( $value ) ? trim( $value ) : '';
		}
		$app    = self::origin( self::app_url() );
		$widget = self::widget_origin();
		$valid  = array(
			'store'      => (bool) preg_match( self::UUID, $fields['store'] ),
			'channel_id' => (bool) preg_match( self::UUID, $fields['channel_id'] ),
			'secret'     => (bool) preg_match( self::SECRET, $fields['secret'] ),
		);
		foreach ( array_merge( self::APP_URLS, array( 'widget_src' ) ) as $name ) {
			$fields[ $name ] = esc_url_raw( $fields[ $name ], array( 'http', 'https' ) );
			$origin          = self::origin( $fields[ $name ] );
			$allowed         = 'widget_src' === $name ? array( $app, $widget ) : array( $app );
			$valid[ $name ]  = '' !== $origin && in_array( $origin, $allowed, true );
		}
		foreach ( $valid as $name => $ok ) {
			if ( ! $ok ) {
				/* translators: %s: the name of the malformed pairing field. */
				return new WP_Error( 'yedran_wc_pairing_malformed', sprintf( __( 'The Yedran pairing field %s is malformed.', 'yedran-for-woocommerce' ), $name ), array( 'status' => 400 ) );
			}
		}
		return $fields;
	}

	/** Input: the pairing fields and the API key that sent them. Output: none; kept, with the widget switch on at the first pairing and as the admin left it on a later one. */
	public static function pair( array $fields, $key_id ) {
		$current          = self::get();
		$fields['widget'] = null === $current || ! isset( $current['widget'] ) ? true : (bool) $current['widget'];
		$fields['key_id'] = (int) $key_id;
		update_option( self::OPTION, $fields, true );
	}

	/** Input: whether the widget shows on the storefront. Output: none; kept while the store is connected. */
	public static function set_widget( $on ) {
		$connection = self::get();
		if ( null === $connection ) {
			return;
		}
		$connection['widget'] = (bool) $on;
		update_option( self::OPTION, $connection, true );
	}

	/** Input: a REST request WooCommerce authenticated with an API key. Output: that key's id, 0 when it came without one. */
	public static function request_key_id( WP_REST_Request $request ) {
		$consumer_key = isset( $_SERVER['PHP_AUTH_USER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) ) : '';
		foreach ( array( 'consumer_key', 'oauth_consumer_key' ) as $name ) {
			$value = $request->get_param( $name );
			if ( '' === $consumer_key && is_string( $value ) ) {
				$consumer_key = sanitize_text_field( $value );
			}
		}
		if ( '' === $consumer_key || ! function_exists( 'wc_api_hash' ) ) {
			return 0;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$key_id = $wpdb->get_var( $wpdb->prepare( 'SELECT key_id FROM %i WHERE consumer_key = %s', $wpdb->prefix . 'woocommerce_api_keys', wc_api_hash( $consumer_key ) ) );
		return absint( $key_id );
	}

	/** Output: whether Yedran confirmed the disconnect (200, or 404 when it already had the store off); false when nothing is connected or Yedran did not answer. */
	public static function notify_disconnect() {
		$connection = self::get();
		if ( null === $connection || empty( $connection['disconnect_url'] ) ) {
			return false;
		}
		$timestamp = (string) time();
		$body      = array(
			'store'     => $connection['store'],
			'timestamp' => $timestamp,
			'signature' => hash_hmac( 'sha256', "disconnect\n" . $connection['store'] . "\n" . $timestamp, $connection['secret'] ),
		);
		$response  = wp_remote_post(
			$connection['disconnect_url'],
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return false;
		}
		return in_array( (int) wp_remote_retrieve_response_code( $response ), array( 200, 404 ), true );
	}

	/** Output: none; Yedran's WooCommerce API key for this connection is revoked, its webhooks deleted and the connection forgotten. */
	public static function forget() {
		$connection = self::get();
		if ( null !== $connection && ! empty( $connection['key_id'] ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( $wpdb->prefix . 'woocommerce_api_keys', array( 'key_id' => (int) $connection['key_id'] ), array( '%d' ) );
		}
		if ( null !== $connection ) {
			self::delete_webhooks( $connection['store'] );
		}
		delete_option( self::OPTION );
	}

	/** Input: the connection's store id. Output: none; the store's webhooks that deliver to that one Yedran integration are deleted. */
	private static function delete_webhooks( $store ) {
		$suffix = '/webhooks/integrations/woocommerce/' . $store;
		$data   = new WC_Webhook_Data_Store();
		foreach ( $data->search_webhooks( array( 'limit' => -1 ) ) as $webhook_id ) {
			$webhook = wc_get_webhook( $webhook_id );
			if ( $webhook && substr( untrailingslashit( $webhook->get_delivery_url() ), -strlen( $suffix ) ) === $suffix ) {
				$webhook->delete( true );
			}
		}
	}
}

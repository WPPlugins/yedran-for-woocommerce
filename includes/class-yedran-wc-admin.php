<?php

defined( 'ABSPATH' ) || exit;

/** The plugin's page under WooCommerce: connect, the widget switch, disconnect. */
class Yedran_WC_Admin {

	const PAGE = 'yedran-for-woocommerce';

	const CAPABILITY = 'manage_woocommerce';

	/** Output: the plugin page's address in the admin. */
	public static function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/** Output: none; the page added under the WooCommerce menu. */
	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Yedran for WooCommerce', 'yedran-for-woocommerce' ), __( 'Yedran', 'yedran-for-woocommerce' ), self::CAPABILITY, self::PAGE, array( __CLASS__, 'render' ) );
	}

	/** Input: the plugin's links on the Plugins screen. Output: those links, led by Settings. */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'yedran-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/** Output: none; the plugin page printed. */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage this store.', 'yedran-for-woocommerce' ) );
		}
		$connection = Yedran_WC_Connection::get();
		echo '<div class="wrap"><h1>' . esc_html__( 'Yedran for WooCommerce', 'yedran-for-woocommerce' ) . '</h1>';
		self::notices( $connection );
		if ( null === $connection ) {
			self::render_connect();
		} else {
			self::render_connected( $connection );
		}
		echo '</div>';
	}

	/** Output: none; the consent line and the Connect to Yedran button. */
	private static function render_connect() {
		echo '<p>' . esc_html__( 'Connect this store to Yedran to put its sales chat on every storefront page. The chat answers shoppers from your catalogue and orders and recognises customers who are logged in.', 'yedran-for-woocommerce' ) . '</p>';
		$consent = sprintf(
			/* translators: 1: Yedran's Terms of Service URL, 2: Yedran's Privacy Policy URL. */
			__( 'When you click Connect to Yedran, your browser opens Yedran with this store\'s address. After you sign in, WooCommerce asks you to approve API keys for Yedran, which then reads your products, orders and customers. Connecting means you accept Yedran\'s <a href="%1$s" target="_blank" rel="noopener noreferrer">Terms of Service</a> and <a href="%2$s" target="_blank" rel="noopener noreferrer">Privacy Policy</a>.', 'yedran-for-woocommerce' ),
			esc_url( 'https://yedran.com/terms' ),
			esc_url( 'https://yedran.com/privacy' )
		);
		echo '<p>' . wp_kses(
			$consent,
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( Yedran_WC_Connection::connect_url() ) . '">' . esc_html__( 'Connect to Yedran', 'yedran-for-woocommerce' ) . '</a></p>';
	}

	/** Input: the connection. Output: none; the connected status, the widget switch and the Disconnect button. */
	private static function render_connected( array $connection ) {
		echo '<p><strong>' . esc_html__( 'This store is connected to Yedran.', 'yedran-for-woocommerce' ) . '</strong> ';
		echo '<a href="' . esc_url( $connection['console_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open Yedran', 'yedran-for-woocommerce' ) . '</a></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="yedran_wc_widget">';
		wp_nonce_field( 'yedran_wc_widget' );
		echo '<p><label><input type="checkbox" name="yedran_wc_widget" value="yes" ' . checked( ! empty( $connection['widget'] ), true, false ) . '> ';
		echo esc_html__( 'Show the Yedran chat on every storefront page', 'yedran-for-woocommerce' ) . '</label></p>';
		submit_button( __( 'Save', 'yedran-for-woocommerce' ) );
		echo '</form>';
		echo '<h2>' . esc_html__( 'Disconnect', 'yedran-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Disconnecting removes the chat from your storefront, revokes the API key Yedran was given and tells Yedran to switch this store off.', 'yedran-for-woocommerce' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="yedran_wc_disconnect">';
		wp_nonce_field( 'yedran_wc_disconnect' );
		submit_button( __( 'Disconnect', 'yedran-for-woocommerce' ), 'secondary' );
		echo '</form>';
	}

	/** Input: the connection or null. Output: none; the dismissible notice for the page's landing or last action, if any. */
	private static function notices( $connection ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$landing = isset( $_GET['yedran'] ) ? sanitize_key( wp_unslash( $_GET['yedran'] ) ) : '';
		$code    = isset( $_GET['code'] ) ? sanitize_key( wp_unslash( $_GET['code'] ) ) : '';
		$done    = isset( $_GET['yedran_wc_notice'] ) ? sanitize_key( wp_unslash( $_GET['yedran_wc_notice'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( 'connected' === $landing && null !== $connection ) {
			self::notice( 'success', __( 'Your store is connected to Yedran.', 'yedran-for-woocommerce' ) );
		} elseif ( 'connected' === $landing ) {
			self::notice( 'error', __( 'Yedran connected your store but did not finish setting up this plugin. Click Connect to Yedran again.', 'yedran-for-woocommerce' ) );
		} elseif ( 'error' === $landing ) {
			/* translators: %s: the error code Yedran returned. */
			self::notice( 'error', sprintf( __( 'Yedran could not connect your store (%s). Click Connect to Yedran to try again.', 'yedran-for-woocommerce' ), '' === $code ? 'unknown' : $code ) );
		}
		if ( 'saved' === $done ) {
			self::notice( 'success', __( 'Settings saved.', 'yedran-for-woocommerce' ) );
		} elseif ( 'disconnected' === $done ) {
			self::notice( 'success', __( 'Your store is disconnected from Yedran.', 'yedran-for-woocommerce' ) );
		} elseif ( 'disconnected_unconfirmed' === $done ) {
			self::notice( 'warning', __( 'Your store is disconnected here and Yedran\'s API key is revoked, but Yedran did not confirm the disconnect. Switch the store off in the Yedran console too.', 'yedran-for-woocommerce' ) );
		}
	}

	/** Input: a notice type (success, warning, error) and its text. Output: none; the dismissible notice printed. */
	private static function notice( $type, $text ) {
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
	}

	/** Output: none; the request stops unless the admin may manage the store. */
	private static function authorize() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage this store.', 'yedran-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
	}

	/** Output: none; the widget switch saved, then back to the plugin page. */
	public static function save_widget() {
		self::authorize();
		check_admin_referer( 'yedran_wc_widget' );
		$on = isset( $_POST['yedran_wc_widget'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['yedran_wc_widget'] ) );
		Yedran_WC_Connection::set_widget( $on );
		wp_safe_redirect( add_query_arg( 'yedran_wc_notice', 'saved', self::page_url() ) );
		exit;
	}

	/** Output: none; Yedran told (signed), the API key revoked and the connection forgotten whatever Yedran answered, then back to the plugin page. */
	public static function disconnect() {
		self::authorize();
		check_admin_referer( 'yedran_wc_disconnect' );
		$confirmed = Yedran_WC_Connection::notify_disconnect();
		Yedran_WC_Connection::forget();
		wp_safe_redirect( add_query_arg( 'yedran_wc_notice', $confirmed ? 'disconnected' : 'disconnected_unconfirmed', self::page_url() ) );
		exit;
	}
}

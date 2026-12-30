<?php
/**
 * WooCommerce account integration.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Account;

use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WebTecnologie\WtePayCommunity\Blockchain\RpcValues;
use WebTecnologie\WtePayCommunity\Mainnet\{Chain, Portal};

/** WooCommerce account integration. */
final class Module {

	public const ENDPOINT       = 'webtecnologie-pay-community';
	public const REST_NAMESPACE = 'webtecnologie-pay-community/v1';

	/**
	 * Register account hooks and the public wallet shortcode.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', self::endpoint( ... ) );
		add_shortcode( 'webtecnologie_pay_community_wallet', array( Portal::class, 'wallet' ) );
		add_filter(
			'woocommerce_account_menu_items',
			static function ( array $items ): array {
				$logout = $items['customer-logout'] ?? null;
				unset( $items['customer-logout'] );
				$items[ self::ENDPOINT ] = 'WebTecnologie PAY Community';
				if ( null !== $logout ) {
					$items['customer-logout'] = $logout;
				}
				return $items;
			}
		);
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', self::render( ... ) );
		add_action( 'rest_api_init', self::routes( ... ) );
		add_filter(
			'rest_post_dispatch',
			static function ( $response, $server, WP_REST_Request $request ) {
				if ( $request->get_route() === '/' . self::REST_NAMESPACE . '/account/mainnet-history' ) {
					$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
				}
				return $response;
			},
			10,
			3
		);
	}

	/**
	 * Register the account rewrite endpoint.
	 *
	 * @return void
	 */
	public static function endpoint(): void {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Build an account section URL.
	 *
	 * @param string $section Account tab.
	 * @return string
	 */
	public static function url( string $section ): string {
		return add_query_arg( 'wte_section', $section, wc_get_account_endpoint_url( self::ENDPOINT ) );
	}

	/**
	 * Display an allowed section for the signed-in customer.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		nocache_headers();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection with sanitized, allowlisted values.
		$section = is_string( $_GET['wte_section'] ?? null ) ? sanitize_key( wp_unslash( $_GET['wte_section'] ) ) : 'dashboard';
		Portal::account( $section );
	}

	/**
	 * Register the authenticated history route.
	 *
	 * @return void
	 */
	public static function routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/account/mainnet-history',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function ( WP_REST_Request $request ): bool|\WP_Error {
					if ( ! is_user_logged_in() || ! current_user_can( 'read' ) || wp_get_session_token() === '' ) {
						return new \WP_Error( 'webtecnologie_pay_login', __( 'Accedi al tuo account.', 'webtecnologie-pay' ), array( 'status' => 401 ) );
					}
					return wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) !== false
						? true : new \WP_Error( 'webtecnologie_pay_nonce', __( 'Ricarica la pagina e riprova.', 'webtecnologie-pay' ), array( 'status' => 403 ) );
				},
				'callback'            => self::history( ... ),
			)
		);
	}

	/**
	 * Validate and rate-limit a history request.
	 *
	 * @param WP_REST_Request $request History request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function history( WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$body = $request->get_json_params();
		$end  = $body['endBlock'] ?? null;
		if ( strlen( $request->get_body() ) > 256 || ! is_array( $body ) || array_diff_key(
			$body,
			array(
				'wallet'   => true,
				'endBlock' => true,
			)
		) !== array()
			|| ! is_string( $body['wallet'] ?? null ) || ( null !== $end && ! is_int( $end ) ) ) {
			return new \WP_Error( 'webtecnologie_pay_history_invalid', __( 'Richiesta non valida.', 'webtecnologie-pay' ), array( 'status' => 400 ) );
		}

		try {
			$wallet = RpcValues::hex( $body['wallet'], 20 );
		} catch ( \DomainException ) {
			return new \WP_Error( 'webtecnologie_pay_history_invalid', __( 'Indirizzo wallet non valido.', 'webtecnologie-pay' ), array( 'status' => 400 ) );
		}
		$bucket   = get_current_user_id() . '_' . intdiv( time(), 60 );
		$key      = 'webtecnologie_pay_hist_' . $bucket;
		$requests = get_transient( $key );
		// Preserve the remaining quota during the upgrade minute.
		if ( false === $requests ) {
			$requests = get_transient( 'wtecomm_hist_' . $bucket );
		}
		$requests = (int) $requests;
		if ( $requests >= 6 ) {
			return new \WP_Error( 'webtecnologie_pay_rate', __( 'Riprova tra un minuto.', 'webtecnologie-pay' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $requests + 1, 60 );
		try {
			return new \WP_REST_Response( Chain::configured()->transfers( $wallet, $end ), 200 );
		} catch ( \InvalidArgumentException ) {
			return new \WP_Error( 'webtecnologie_pay_history_invalid', __( 'Intervallo non valido.', 'webtecnologie-pay' ), array( 'status' => 400 ) );
		} catch ( \Throwable ) {
			return new \WP_Error( 'webtecnologie_pay_history_unavailable', __( 'Storico Mainnet temporaneamente indisponibile.', 'webtecnologie-pay' ), array( 'status' => 503 ) );
		}
	}
}

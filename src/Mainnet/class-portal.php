<?php
/**
 * Wallet and history views.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Mainnet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WebTecnologie\WtePayCommunity\Account\Module as Account;
use WebTecnologie\WtePayCommunity\WooCommerce\WalletConnector;

/** Wallet and history views. */
final class Portal {

	private const NAME = 'WebTecnologie PAY Community';
	private const NAV  = array(
		'dashboard'    => 'Panoramica',
		'wallets'      => 'Wallet',
		'transactions' => 'Storico',
	);

	/**
	 * Render account navigation and the selected view.
	 *
	 * @param string $section Account tab.
	 * @return void
	 */
	public static function account( string $section ): void {
		if ( ! isset( self::NAV[ $section ] ) ) {
			$section = 'dashboard';
		}
		echo '<section class="webtecnologie-pay-community wte-mainnet-portal" data-wte-community-account>';
		self::heading();
		echo '<nav class="wte-account-nav" aria-label="WebTecnologie PAY Community">';
		foreach ( self::NAV as $key => $label ) {
			echo '<a href="' . esc_url( Account::url( $key ) ) . '"' . ( $key === $section ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		if ( 'transactions' === $section ) {
			echo '<p>' . esc_html__( 'Gli ordini del negozio sono disponibili in ', 'webtecnologie-pay' ) . '<a href="'
				. esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">' . esc_html__( 'I miei ordini', 'webtecnologie-pay' ) . '</a>.</p>';
		} elseif ( 'dashboard' === $section ) {
			echo '<p>' . esc_html__( 'Consulta il wallet WTE e i movimenti finalizzati su Base Mainnet.', 'webtecnologie-pay' ) . '</p>';
		}
		$session = wp_get_session_token();
		$scope   = '' === $session ? '' : hash_hmac( 'sha256', 'wte-community-wallet-preference', $session );
		self::render_wallet( false, 'transactions' === $section, $scope );
		echo '</section>';
	}

	/**
	 * Return the public wallet shortcode markup.
	 *
	 * @return string
	 */
	public static function wallet(): string {
		ob_start();
		try {
			self::render_wallet( true );
			return (string) ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * Print the network heading.
	 *
	 * @return void
	 */
	private static function heading(): void {
		echo '<header class="wte-mainnet-heading"><h2>' . esc_html( self::NAME )
			. '</h2><span class="wte-ui-tag">' . esc_html__( 'Base Mainnet · 8453', 'webtecnologie-pay' ) . '</span></header>';
	}

	/**
	 * Render balance controls and optional history.
	 *
	 * @param bool   $standalone Whether to show the page heading.
	 * @param bool   $history Whether to include transfers.
	 * @param string $scope Session preference key.
	 * @return void
	 */
	private static function render_wallet( bool $standalone, bool $history = false, string $scope = '' ): void {
		WalletConnector::enqueue();
		wp_enqueue_style( 'webtecnologie_pay_community_mainnet_portal', plugins_url( 'assets/mainnet-wallet.css', WEBTECNOLOGIE_PAY_COMMUNITY_FILE ), array(), WEBTECNOLOGIE_PAY_COMMUNITY_VERSION );
		wp_enqueue_script(
			'webtecnologie_pay_community_mainnet_wallet',
			plugins_url( 'assets/mainnet-wallet.js', WEBTECNOLOGIE_PAY_COMMUNITY_FILE ),
			array( 'webtecnologie_pay_community_wallet_connector' ),
			WEBTECNOLOGIE_PAY_COMMUNITY_VERSION,
			true
		);

		$token = Profile::TOKEN;
		echo '<section class="webtecnologie-pay-community wte-mainnet-portal" data-wte-community-wallet data-token="' . esc_attr( $token )
			. '" data-wte-wallet-scope="' . esc_attr( $scope ) . '">';
		if ( $standalone ) {
			self::heading();
		} else {
			echo '<h3>' . esc_html( $history ? 'Movimenti WTE' : 'Wallet WTE' ) . '</h3>';
		}
		echo '<p>' . esc_html__( 'Consulta il saldo WTE del wallet su Base Mainnet.', 'webtecnologie-pay' ) . '</p>'
			. '<div class="wte-mainnet-actions"><button type="button" class="wtepay-button" data-wte-connect>' . esc_html__( 'Collega wallet', 'webtecnologie-pay' ) . '</button>'
			. '<button type="button" class="wtepay-button wtepay-button-secondary" data-wte-switch hidden>' . esc_html__( 'Passa a Base Mainnet', 'webtecnologie-pay' ) . '</button>'
			. '<button type="button" class="wtepay-button wtepay-button-secondary" data-wte-disconnect hidden>' . esc_html__( 'Disconnetti', 'webtecnologie-pay' ) . '</button></div>'
			. '<p role="status" aria-live="polite" data-wte-status>' . esc_html__( 'Wallet scollegato', 'webtecnologie-pay' ) . '</p>'
			. '<dl><dt>' . esc_html__( 'Saldo', 'webtecnologie-pay' ) . '</dt><dd data-wte-balance>— WTE</dd><dt>' . esc_html__( 'Rete attiva', 'webtecnologie-pay' ) . '</dt><dd data-wte-network>—</dd>'
			. '<dt>' . esc_html__( 'Wallet', 'webtecnologie-pay' ) . '</dt><dd><code data-wte-address>—</code></dd><dt>' . esc_html__( 'Contratto WTE', 'webtecnologie-pay' ) . '</dt><dd><a href="'
			. esc_url( Profile::EXPLORER . '/token/' . $token ) . '" target="_blank" rel="noopener noreferrer"><code>'
			. esc_html( $token ) . '</code></a></dd></dl>'
			. '<p><a data-wte-history hidden target="_blank" rel="noopener noreferrer">' . esc_html__( 'Storico completo su BaseScan', 'webtecnologie-pay' ) . '</a></p>';
		if ( $history ) {
			self::render_history();
		}
		echo '</section>';
	}

	/**
	 * Print the authenticated history container.
	 *
	 * @return void
	 */
	private static function render_history(): void {
		echo '<section class="wte-mainnet-history" data-wte-history-panel data-endpoint="'
			. esc_url( rest_url( Account::REST_NAMESPACE . '/account/mainnet-history' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '">'
			. '<p data-wte-history-status role="status">' . esc_html__( 'Collega il wallet per vedere i movimenti WTE finalizzati.', 'webtecnologie-pay' ) . '</p>'
			. '<ul data-wte-history-items hidden></ul>'
			. '<button type="button" class="wtepay-button wtepay-button-secondary" data-wte-history-more hidden>' . esc_html__( 'Blocchi precedenti', 'webtecnologie-pay' ) . '</button>'
			. '<button type="button" class="wtepay-button wtepay-button-secondary" data-wte-history-retry hidden>' . esc_html__( 'Riprova', 'webtecnologie-pay' ) . '</button></section>';
	}
}

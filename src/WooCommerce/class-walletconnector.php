<?php
/**
 * Optional WalletConnect configuration.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Optional WalletConnect configuration. */
final class WalletConnector {

	private const OPTION = 'webtecnologie_pay_community_reown_project_id';

	/**
	 * Migrate the previous ID and register admin settings.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		// Run on upgrades as well as activation. Keep the old value for rollback.
		if ( false === get_option( self::OPTION, false ) ) {
			$previous = get_option( 'wte_community_reown_project_id', '' );
			if ( is_string( $previous ) && preg_match( '/\A[a-f0-9]{32}\z/i', trim( $previous ) ) ) {
				add_option( self::OPTION, trim( $previous ), '', false );
			}
		}
		add_action(
			'admin_menu',
			static function (): void {
				add_options_page(
					'WebTecnologie PAY Community',
					'WebTecnologie PAY Community',
					'manage_options',
					'webtecnologie_pay_community',
					self::show_settings( ... )
				);
			}
		);
		add_action(
			'admin_init',
			static function (): void {
				register_setting(
					'webtecnologie_pay_community',
					self::OPTION,
					array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => self::sanitize_project( ... ),
					)
				);
			}
		);
	}

	/**
	 * Validate a public Reown project ID.
	 *
	 * @param mixed $value Input to validate.
	 * @return string
	 */
	public static function sanitize_project( mixed $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value || preg_match( '/\A[a-f0-9]{32}\z/Di', $value ) ) {
			return $value;
		}
		add_settings_error( self::OPTION, 'webtecnologie_pay_community_reown_invalid', __( 'Il Project ID Reown deve avere 32 caratteri esadecimali.', 'webtecnologie-pay' ) );
		return (string) get_option( self::OPTION, '' );
	}

	/**
	 * Display the settings form to administrators.
	 *
	 * @return void
	 */
	public static function show_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>WebTecnologie PAY Community</h1><p>' . esc_html__( 'Wallet e storico WTE in sola lettura su Base Mainnet.', 'webtecnologie-pay' ) . '</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'webtecnologie_pay_community' );
		settings_errors( self::OPTION );
		echo '<p><label for="wte-community-reown">' . esc_html__( 'Project ID Reown', 'webtecnologie-pay' ) . '</label> <input type="text" class="regular-text"'
			. ' id="wte-community-reown" name="' . esc_attr( self::OPTION ) . '" maxlength="32" value="'
			. esc_attr( (string) get_option( self::OPTION, '' ) ) . '"></p>';
		echo '<p>' . ( is_readable( self::adapter_path() )
			? 'Adattatore locale WalletConnect rilevato.'
			: 'Per usare WalletConnect installa l’adattatore locale come descritto nella guida.' ) . '</p>';
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Locate the separately installed connector.
	 *
	 * @return string
	 */
	private static function adapter_path(): string {
		return WP_CONTENT_DIR . '/wte-community-reown/connector.js';
	}

	/**
	 * Load local scripts and public connector settings.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		$handle = 'webtecnologie_pay_community_wallet_connector';
		if ( wp_script_is( $handle, 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( $handle, plugins_url( 'assets/wallet-connector.js', WEBTECNOLOGIE_PAY_COMMUNITY_FILE ), array(), WEBTECNOLOGIE_PAY_COMMUNITY_VERSION, true );
		$path   = self::adapter_path();
		$config = array(
			'projectId' => (string) get_option( self::OPTION, '' ),
			'sdkUrl'    => is_readable( $path ) ? add_query_arg( 'ver', (string) filemtime( $path ), content_url( 'wte-community-reown/connector.js' ) ) : '',
		);
		wp_add_inline_script(
			$handle,
			'window.WtePayCommunityWalletConfig = ' .
			wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}
}

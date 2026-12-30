<?php
/**
 * WebTecnologie PAY Community Edition bootstrap.
 *
 * @package WebTecnologiePay
 *
 * Plugin Name: WebTecnologie PAY
 * Description: Community Edition. View WTE balances and finalized transfers in WooCommerce My Account on Base Mainnet.
 * Version: 0.6.9
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Author: WebTecnologie
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: webtecnologie-pay
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBTECNOLOGIE_PAY_COMMUNITY_FILE', __FILE__ );
define( 'WEBTECNOLOGIE_PAY_COMMUNITY_VERSION', '0.6.9' );

spl_autoload_register(
	static function ( string $class_name ): void {
		static $files = array(
			WebTecnologie\WtePayCommunity\Account\Module::class => '/src/Account/class-module.php',
			WebTecnologie\WtePayCommunity\Blockchain\DisputedEvidence::class => '/src/Blockchain/class-disputedevidence.php',
			WebTecnologie\WtePayCommunity\Blockchain\JsonRpcTransport::class => '/src/Blockchain/class-jsonrpctransport.php',
			WebTecnologie\WtePayCommunity\Blockchain\RpcFailure::class => '/src/Blockchain/class-rpcfailure.php',
			WebTecnologie\WtePayCommunity\Blockchain\RpcProvider::class => '/src/Blockchain/interface-rpcprovider.php',
			WebTecnologie\WtePayCommunity\Blockchain\RpcValues::class => '/src/Blockchain/class-rpcvalues.php',
			WebTecnologie\WtePayCommunity\Mainnet\Chain::class => '/src/Mainnet/class-chain.php',
			WebTecnologie\WtePayCommunity\Mainnet\Portal::class => '/src/Mainnet/class-portal.php',
			WebTecnologie\WtePayCommunity\Mainnet\Profile::class => '/src/Mainnet/class-profile.php',
			WebTecnologie\WtePayCommunity\Mainnet\Provider::class => '/src/Mainnet/class-provider.php',
			WebTecnologie\WtePayCommunity\WooCommerce\WalletConnector::class => '/src/WooCommerce/class-walletconnector.php',
		);
		if ( isset( $files[ $class_name ] ) ) {
			require_once __DIR__ . $files[ $class_name ];
		}
	}
);

use WebTecnologie\WtePayCommunity\Account\Module;
use WebTecnologie\WtePayCommunity\WooCommerce\WalletConnector;

register_activation_hook(
	__FILE__,
	static function (): void {
		Module::endpoint();
		flush_rewrite_rules( false );
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( \WooCommerce::class, false ) ) {
			return;
		}
		Module::register();
		WalletConnector::register_settings();
	}
);

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

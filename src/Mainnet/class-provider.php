<?php
/**
 * Read-only RPC adapter.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Mainnet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WebTecnologie\WtePayCommunity\Blockchain\{JsonRpcTransport, RpcProvider};

/** Read-only RPC adapter. */
final readonly class Provider implements RpcProvider {

	/**
	 * Initialize read-only rpc adapter.
	 *
	 * @param JsonRpcTransport $transport HTTPS client.
	 */
	public function __construct( private JsonRpcTransport $transport ) {}

	/**
	 * Return the provider identity used for independence checks.
	 *
	 * @return string
	 */
	public function identity(): string {
		return $this->transport->host; }

	/**
	 * Group endpoints by operator domain.
	 *
	 * @return string
	 */
	public function operator(): string {
		// Treat endpoints on the same operator domain as one source.
		$labels = explode( '.', $this->identity() );
		return implode( '.', array_slice( $labels, -2 ) );
	}

	/**
	 * Run a read-only RPC method with positional parameters.
	 *
	 * @param string $method RPC method.
	 * @param array  $parameters Positional arguments.
	 * @return mixed
	 */
	public function read( string $method, array $parameters ): mixed {
		return $this->transport->read( $method, $parameters );
	}
}

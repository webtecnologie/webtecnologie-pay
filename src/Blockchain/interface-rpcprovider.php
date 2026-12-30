<?php
/**
 * Read-only RPC contract.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Blockchain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Read-only RPC contract. */
interface RpcProvider {

	/**
	 * Return the provider identity used for independence checks.
	 *
	 * @return string
	 */
	public function identity(): string;

	/**
	 * Run a read-only RPC method with positional parameters.
	 *
	 * @param string $method RPC method.
	 * @param array  $parameters Positional arguments.
	 * @return mixed
	 */
	public function read( string $method, array $parameters ): mixed;
}

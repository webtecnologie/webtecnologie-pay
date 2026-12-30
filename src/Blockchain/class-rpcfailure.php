<?php
/**
 * Unavailable RPC evidence.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Blockchain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Unavailable RPC evidence. */
final class RpcFailure extends \RuntimeException {

}

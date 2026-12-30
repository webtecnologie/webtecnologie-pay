<?php
/**
 * Finalized transfer reconciliation.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Mainnet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DomainException;
use WebTecnologie\WtePayCommunity\Blockchain\{DisputedEvidence, JsonRpcTransport, RpcFailure, RpcProvider, RpcValues};

/** Finalized transfer reconciliation. */
final readonly class Chain {

	/**
	 * Initialize finalized transfer reconciliation.
	 *
	 * @param array            $deployment Network and contract profile.
	 * @param array            $providers Two independent sources.
	 * @param RpcProvider|null $history_fallback Optional third source.
	 * @throws \InvalidArgumentException If the input violates the method constraints.
	 */
	public function __construct(
		public array $deployment,
		private array $providers,
		private ?RpcProvider $history_fallback = null,
	) {
		if ( Profile::CHAIN_ID !== $deployment['chainId'] || count( $providers ) !== 2 ) {
			throw new \InvalidArgumentException( 'Invalid Mainnet profile.' );
		}
		RpcValues::assert_independent( ...$providers );
		if ( $providers[0] instanceof Provider && $providers[1] instanceof Provider
			&& $providers[0]->operator() === $providers[1]->operator() ) {
			throw new \InvalidArgumentException( 'Independent Mainnet RPCs required.' );
		}
	}

	/**
	 * Build the read-only Base provider set.
	 *
	 * @return self
	 */
	public static function configured(): self {
		$deployment = array(
			'chainId'              => Profile::CHAIN_ID,
			'tokenDeploymentBlock' => Profile::TOKEN_DEPLOYMENT_BLOCK,
			'token'                => array(
				'address' => strtolower( Profile::TOKEN ),
				'sha256'  => Profile::TOKEN_RUNTIME_SHA256,
			),
		);
		return new self(
			$deployment,
			array(
				new Provider( new JsonRpcTransport( 'https://mainnet.base.org' ) ),
				new Provider( new JsonRpcTransport( 'https://base-rpc.publicnode.com' ) ),
			),
			new Provider( new JsonRpcTransport( 'https://base.gateway.tenderly.co' ) )
		);
	}

	/**
	 * Compare finalized transfers within a bounded block window.
	 *
	 * @param string   $wallet Public account address.
	 * @param int|null $end_block Last height to include.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @throws RpcFailure If the requested evidence is unavailable.
	 * @throws \InvalidArgumentException If the input violates the method constraints.
	 * @return array
	 */
	public function transfers( string $wallet, ?int $end_block = null ): array {
		$word       = '0x' . self::address_word( $wallet );
		$block      = $this->finalized();
		$deployment = $this->deployment['tokenDeploymentBlock'];
		$tip        = $block['number'];
		if ( null !== $end_block && ( $end_block < $deployment || $end_block > $tip ) ) {
			throw new \InvalidArgumentException( 'Invalid history block.' );
		}
		$token = $this->deployment['token'];
		foreach ( $this->providers as $provider ) {
			RpcValues::assert_contract_code( $provider, $token['address'], $token['sha256'], self::at( $block ) );
		}

		$end = $end_block ?? $tip;
		// The pinned contract has zero initial supply and monotonically counts all mints.
		if ( $this->total_minted( $block ) === str_repeat( '0', 64 ) ) {
			return array(
				'chainId'   => Profile::CHAIN_ID,
				'fromBlock' => $deployment,
				'toBlock'   => $end,
				'nextBlock' => null,
				'transfers' => array(),
			);
		}

		$start   = max( $deployment, $end - 1999 );
		$filter  = array(
			'address'   => $token['address'],
			'fromBlock' => '0x' . dechex( $start ),
			'toBlock'   => '0x' . dechex( $end ),
		);
		$topic   = '0xddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';
		$lookup  = fn( RpcProvider $rpc ): array => $this->transfer_logs( $rpc, $filter, $topic, $word, $start, $end );
		$results = array();
		foreach ( $this->providers as $rpc ) {
			try {
				$results[] = $lookup( $rpc );
			} catch ( RpcFailure ) {
				// Transport failures may be corroborated by the independent history provider.
				continue;
			}
		}
		if ( count( $results ) === 1 && null !== $this->history_fallback ) {
			$results[] = $lookup( $this->verified_history_fallback( $block, $token ) );
		}
		if ( count( $results ) !== 2 ) {
			throw new RpcFailure( 'mainnet_transfer_logs_unavailable' );
		}
		if ( $results[0] !== $results[1] ) {
			throw new DisputedEvidence( 'mainnet_transfer_log_disagreement' );
		}
		return array(
			'chainId'   => Profile::CHAIN_ID,
			'fromBlock' => $start,
			'toBlock'   => $end,
			'nextBlock' => $start > $deployment ? $start - 1 : null,
			'transfers' => $results[0],
		);
	}

	/**
	 * Check independence, finality and code before using the fallback.
	 *
	 * @param array $block Block reference.
	 * @param array $token Token profile.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @throws RpcFailure If the requested evidence is unavailable.
	 * @return RpcProvider
	 */
	private function verified_history_fallback( array $block, array $token ): RpcProvider {
		$fallback = $this->history_fallback ?? throw new RpcFailure( 'mainnet_history_fallback_unavailable' );
		foreach ( $this->providers as $rpc ) {
			RpcValues::assert_independent( $rpc, $fallback );
			if ( $rpc instanceof Provider && $fallback instanceof Provider && $rpc->operator() === $fallback->operator() ) {
				throw new DisputedEvidence( 'mainnet_history_fallback_not_independent' );
			}
		}
		if ( RpcValues::quantity( $fallback->read( 'eth_chainId', array() ) ) !== Profile::CHAIN_ID
			|| RpcValues::block( $fallback, 'finalized' )['number'] < $block['number']
			|| RpcValues::block( $fallback, $block['number'] )['hash'] !== $block['hash'] ) {
			throw new DisputedEvidence( 'mainnet_history_fallback_finality' );
		}
		RpcValues::assert_contract_code( $fallback, $token['address'], $token['sha256'], self::at( $block ) );
		return $fallback;
	}

	/**
	 * Validate and deduplicate matching transfer events.
	 *
	 * @param RpcProvider $rpc Log source.
	 * @param array       $filter Log query constraints.
	 * @param string      $topic Event signature.
	 * @param string      $wallet Public account address.
	 * @param int         $start First allowed height.
	 * @param int         $end Last allowed height.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return array
	 */
	private function transfer_logs( RpcProvider $rpc, array $filter, string $topic, string $wallet, int $start, int $end ): array {
		$transfers = array();
		foreach ( array( array( $topic, $wallet ), array( $topic, null, $wallet ) ) as $topics ) {
			$entries = $rpc->read( 'eth_getLogs', array( $filter + array( 'topics' => $topics ) ) );
			if ( ! is_array( $entries ) || ! array_is_list( $entries ) || count( $entries ) > 256 ) {
				throw new DisputedEvidence( 'invalid_mainnet_transfer_logs' );
			}
			foreach ( $entries as $entry ) {
				$block     = RpcValues::quantity( RpcValues::field( $entry, 'blockNumber' ) );
				$index     = RpcValues::quantity( RpcValues::field( $entry, 'logIndex' ) );
				$arguments = RpcValues::field( $entry, 'topics' );
				if ( $block < $start || $block > $end || ( $entry->removed ?? null ) !== false
					|| RpcValues::hex( RpcValues::field( $entry, 'address' ), 20 ) !== $filter['address']
					|| ! is_array( $arguments ) || ! array_is_list( $arguments ) || count( $arguments ) !== 3
					|| RpcValues::hex( $arguments[0], 32 ) !== $topic || RpcValues::hex( $arguments[ count( $topics ) - 1 ], 32 ) !== $wallet ) {
					throw new DisputedEvidence( 'unexpected_mainnet_transfer_log' );
				}
				$amount = self::decimal( self::bytes32( RpcValues::field( $entry, 'data' ) ) );
				if ( '0' === $amount ) {
					continue;
				}
				$log = array(
					'block'     => $block,
					'index'     => $index,
					'blockHash' => RpcValues::hex( RpcValues::field( $entry, 'blockHash' ), 32 ),
					'hash'      => RpcValues::hex( RpcValues::field( $entry, 'transactionHash' ), 32 ),
					'from'      => self::decode_address( self::bytes32( $arguments[1] ) ),
					'to'        => self::decode_address( self::bytes32( $arguments[2] ) ),
					'amount'    => $amount,
				);
				$key = $block . ':' . $index;
				if ( isset( $transfers[ $key ] ) && $transfers[ $key ] !== $log ) {
					throw new DisputedEvidence( 'conflicting_mainnet_transfer_log' );
				}
				$transfers[ $key ] = $log;
			}
		}
		$ordered = array_values( $transfers );
		usort( $ordered, static fn( array $a, array $b ): int=>array( $b['block'], $b['index'] ) <=> array( $a['block'], $a['index'] ) );
		return $ordered;
	}

	/**
	 * Require agreement on a finalized block.
	 *
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return array
	 */
	private function finalized(): array {
		foreach ( $this->providers as $rpc ) {
			if ( RpcValues::quantity( $rpc->read( 'eth_chainId', array() ) ) !== Profile::CHAIN_ID ) {
				throw new DisputedEvidence( 'wrong_rpc_chain' );
			}
		}
		[$a, $b] = $this->providers;
		$height  = min( RpcValues::block( $a, 'finalized' )['number'], RpcValues::block( $b, 'finalized' )['number'] );
		$block   = RpcValues::block( $a, $height );
		if ( $height < $this->deployment['tokenDeploymentBlock'] || RpcValues::block( $b, $height )['hash'] !== $block['hash'] ) {
			throw new DisputedEvidence( 'mainnet_finality_not_agreed' );
		}
		return $block;
	}

	/**
	 * Read the minted amount from both providers.
	 *
	 * @param array $block Block reference.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return string
	 */
	private function total_minted( array $block ): string {
		$args    = array(
			array(
				'to'   => $this->deployment['token']['address'],
				'data' => '0xa2309ff8',
			),
			self::at( $block ),
		);
		[$a, $b] = $this->providers;
		$amount  = RpcValues::hex( $a->read( 'eth_call', $args ), 32 );
		if ( RpcValues::hex( $b->read( 'eth_call', $args ), 32 ) !== $amount ) {
			throw new DisputedEvidence( 'mainnet_call_disagreement' );
		}
		return substr( $amount, 2 );
	}

	/**
	 * Build a canonical block selector.
	 *
	 * @param array $block Block reference.
	 * @return array
	 */
	private static function at( array $block ): array {
		return array(
			'blockHash'        => $block['hash'],
			'requireCanonical' => true,
		);
	}

	/**
	 * Strip the prefix from a validated 32-byte value.
	 *
	 * @param string $value Input to validate.
	 * @return string
	 */
	public static function bytes32( string $value ): string {
		return substr( RpcValues::hex( $value, 32 ), 2 );
	}
	/**
	 * Left-pad an address for an indexed topic.
	 *
	 * @param string $address Contract or wallet address.
	 * @return string
	 */
	public static function address_word( string $address ): string {
		return str_repeat( '0', 24 ) . substr( RpcValues::hex( $address, 20 ), 2 );
	}
	/**
	 * Extract an address from an ABI word.
	 *
	 * @param string $word Hexadecimal ABI word.
	 * @throws DomainException If the address word is malformed.
	 * @return string
	 */
	private static function decode_address( string $word ): string {
		if ( substr( $word, 0, 24 ) !== str_repeat( '0', 24 ) ) {
			throw new DomainException( 'Invalid ABI address.' );
		}
		return '0x' . substr( $word, 24 );
	}
	/**
	 * Convert an unsigned hexadecimal word to decimal without floats.
	 *
	 * @param string $word Hexadecimal ABI word.
	 * @return string
	 */
	private static function decimal( string $word ): string {
		$bytes   = hex2bin( $word );
		$decimal = '0';
		foreach ( str_split( $bytes ) as $byte ) {
			$carry  = ord( $byte );
			$result = '';
			for ( $i = strlen( $decimal ) - 1; $i >= 0; $i-- ) {
				$carry += (int) $decimal[ $i ] * 256;
				$result = ( $carry % 10 ) . $result;
				$carry  = intdiv( $carry, 10 );
			}
			$decimal = ltrim( ( 0 === $carry ? '' : (string) $carry ) . $result, '0' );
			if ( '' === $decimal ) {
				$decimal = '0';
			}
		}
		return $decimal;
	}
}

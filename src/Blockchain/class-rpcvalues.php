<?php
/**
 * RPC response validation.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Blockchain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use stdClass;

/** RPC response validation. */
final class RpcValues {

	/**
	 * Extract a required response field.
	 *
	 * @param mixed  $value Input to validate.
	 * @param string $name Required field.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return mixed
	 */
	public static function field( mixed $value, string $name ): mixed {
		if ( ! $value instanceof stdClass || ! property_exists( $value, $name ) ) {
			throw new DisputedEvidence( 'missing_rpc_field' );
		}
		return $value->$name;
	}

	/**
	 * Validate and normalize hexadecimal bytes.
	 *
	 * @param mixed    $value Input to validate.
	 * @param int|null $bytes Required byte length.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return string
	 */
	public static function hex( mixed $value, ?int $bytes = null ): string {
		if ( ! is_string( $value ) || ! preg_match( '/\A0x(?:[a-fA-F0-9]{2})*\z/D', $value )
			|| ( null !== $bytes && strlen( $value ) !== 2 + $bytes * 2 ) ) {
			throw new DisputedEvidence( 'invalid_rpc_bytes' );
		}
		return strtolower( $value );
	}

	/**
	 * Decode a canonical quantity within the PHP integer range.
	 *
	 * @param mixed $value Input to validate.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return int
	 */
	public static function quantity( mixed $value ): int {
		if ( ! is_string( $value ) || ! preg_match( '/\A0x(?:0|[1-9a-f][0-9a-f]*)\z/D', $value ) ) {
			throw new DisputedEvidence( 'invalid_rpc_quantity' );
		}
		$hex   = substr( $value, 2 );
		$limit = dechex( PHP_INT_MAX );
		if ( strlen( $hex ) > strlen( $limit )
			|| ( strlen( $hex ) === strlen( $limit ) && strcmp( $hex, $limit ) > 0 ) ) {
			throw new DisputedEvidence( 'rpc_quantity_overflow' );
		}
		return (int) hexdec( $hex );
	}

	/**
	 * Reject duplicate RPC sources.
	 *
	 * @param RpcProvider $primary First source.
	 * @param RpcProvider $secondary Second source.
	 * @throws \InvalidArgumentException If the input violates the method constraints.
	 * @return void
	 */
	public static function assert_independent( RpcProvider $primary, RpcProvider $secondary ): void {
		if ( $primary->identity() === '' || $secondary->identity() === ''
			|| $primary->identity() === $secondary->identity()
			) {
			throw new \InvalidArgumentException( 'Distinct RPC provider identities are required.' );
		}
	}

	/**
	 * Compare deployed bytecode with the expected digest.
	 *
	 * @param RpcProvider  $provider Read-only source.
	 * @param string       $address Contract or wallet address.
	 * @param string       $expected Expected runtime code digest.
	 * @param array|string $block Block reference.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @return void
	 */
	public static function assert_contract_code( RpcProvider $provider, string $address, string $expected, array|string $block ): void {
		$code = self::hex( $provider->read( 'eth_getCode', array( $address, $block ) ) );
		if ( '0x' === $code || ! hash_equals( $expected, hash( 'sha256', hex2bin( substr( $code, 2 ) ) ) ) ) {
			throw new DisputedEvidence( 'unexpected_contract_code' );
		}
	}

	/**
	 * Validate the requested block and its hash.
	 *
	 * @param RpcProvider $provider Read-only source.
	 * @param int|string  $number Height or tag.
	 * @throws DisputedEvidence If the evidence fails validation.
	 * @throws RpcFailure If the requested evidence is unavailable.
	 * @return array
	 */
	public static function block( RpcProvider $provider, int|string $number ): array {
		$tag   = is_int( $number ) ? '0x' . dechex( $number ) : $number;
		$block = $provider->read( 'eth_getBlockByNumber', array( $tag, false ) );
		if ( null === $block ) {
			throw new RpcFailure( 'rpc_block_unavailable' );
		}
		$height = self::quantity( self::field( $block, 'number' ) );
		if ( is_int( $number ) && $height !== $number ) {
			throw new DisputedEvidence( 'unexpected_block_height' );
		}

		return array(
			'number'       => $height,
			'hash'         => self::hex( self::field( $block, 'hash' ), 32 ),
			'time'         => self::quantity( self::field( $block, 'timestamp' ) ),
			'transactions' => $block->transactions ?? array(),
		);
	}
}

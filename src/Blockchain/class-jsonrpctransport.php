<?php
/**
 * Bounded HTTPS JSON-RPC transport.
 *
 * @package WebTecnologiePay
 */

declare(strict_types=1);

namespace WebTecnologie\WtePayCommunity\Blockchain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Closure;
use JsonException;

/** Bounded HTTPS JSON-RPC transport. */
final readonly class JsonRpcTransport {

	private const MAX_BODY = 2_097_152;
	private const METHODS  = array( 'eth_chainId', 'eth_getBlockByNumber', 'eth_getLogs', 'eth_getCode', 'eth_call' );

	/**
	 * Normalized endpoint hostname.
	 *
	 * @var string
	 */
	public string $host;

	/**
	 * Initialize bounded https json-rpc transport.
	 *
	 * @param string       $endpoint HTTPS RPC URL.
	 * @param Closure|null $exchange Optional transport for encoded test requests.
	 * @throws \InvalidArgumentException If the input violates the method constraints.
	 */
	public function __construct( private string $endpoint, ?Closure $exchange = null ) {
		$parts = wp_parse_url( $endpoint );
		if ( ! is_array( $parts ) || ( $parts['scheme'] ?? null ) !== 'https'
			|| ! isset( $parts['host'] ) || ! preg_match( '/\A[a-z0-9][a-z0-9.-]*\z/Di', $parts['host'] )
			|| array_intersect( array( 'user', 'pass', 'fragment', 'query' ), array_keys( $parts ) )
			|| ( isset( $parts['port'] ) && 443 !== $parts['port'] )
			|| preg_match( '/[\x00-\x20\x7f\\\\]/', $endpoint ) ) {
			throw new \InvalidArgumentException( 'Invalid RPC endpoint.' );
		}
		$this->host     = strtolower( $parts['host'] );
		$this->exchange = $exchange ?? $this->exchange_http( ... );
	}

	/**
	 * Encoded request handler.
	 *
	 * @var Closure
	 */
	private Closure $exchange;

	/**
	 * Run a read-only RPC method with positional parameters.
	 *
	 * @param string $method RPC method.
	 * @param array  $parameters Positional arguments.
	 * @throws RpcFailure If the requested evidence is unavailable.
	 * @throws \InvalidArgumentException If the input violates the method constraints.
	 * @return mixed
	 */
	public function read( string $method, array $parameters ): mixed {
		if ( ! in_array( $method, self::METHODS, true ) || ! array_is_list( $parameters ) ) {
			throw new \InvalidArgumentException( 'Unsupported read-only RPC operation.' );
		}

		$id = bin2hex( random_bytes( 12 ) );
		try {
			$body = ( $this->exchange )(
				wp_json_encode(
					array(
						'jsonrpc' => '2.0',
						'id'      => $id,
						'method'  => $method,
						'params'  => $parameters,
					),
					JSON_THROW_ON_ERROR
				)
			);
			if ( ! is_string( $body ) || strlen( $body ) > self::MAX_BODY ) {
				throw new RpcFailure( 'rpc_response_too_large' );
			}
			$response = json_decode( $body, false, 32, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING );
		} catch ( JsonException ) {
			throw new RpcFailure( 'rpc_invalid_json' );
		} catch ( RpcFailure $failure ) {
			throw $failure;
		} catch ( \RuntimeException ) {
			throw new RpcFailure( 'rpc_transport_unavailable' );
		}

		if ( ! $response instanceof \stdClass || ( $response->jsonrpc ?? null ) !== '2.0'
			|| ( $response->id ?? null ) !== $id || property_exists( $response, 'error' )
			|| ! property_exists( $response, 'result' ) ) {
			throw new RpcFailure( 'rpc_invalid_or_failed_response' );
		}
		return $response->result;
	}

	/**
	 * Post JSON with bounded timeouts and response size.
	 *
	 * @param string $payload Encoded JSON request.
	 * @throws RpcFailure If the requested evidence is unavailable.
	 * @return string
	 */
	private function exchange_http( string $payload ): string {
		// WordPress exposes the total timeout in its HTTP API. The Requests
		// hook preserves the connection limit for this POST on either transport.
		$connect_timeout = function ( $url, $headers, $body, $method, array &$options ) use ( $payload ): void {
			if ( $url === $this->endpoint && 'POST' === $method && $body === $payload ) {
				$options['connect_timeout'] = 2;
			}
		};
		add_action( 'requests-requests.before_request', $connect_timeout, 10, 5 );
		try {
			$response = wp_remote_post(
				$this->endpoint,
				array(
					'headers'             => array(
						'Content-Type'    => 'application/json',
						'Accept'          => 'application/json',
						'Accept-Encoding' => 'identity',
					),
					'body'                => $payload,
					'timeout'             => 6,
					'redirection'         => 0,
					'sslverify'           => true,
					'reject_unsafe_urls'  => true,
					// Fetch one extra byte so a truncated JSON response cannot pass.
					'limit_response_size' => self::MAX_BODY + 1,
				)
			);
		} finally {
			remove_action( 'requests-requests.before_request', $connect_timeout, 10 );
		}

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			throw new RpcFailure( 'rpc_http_unavailable' );
		}

		return wp_remote_retrieve_body( $response );
	}
}

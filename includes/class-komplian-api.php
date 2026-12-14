<?php
/**
 * The only door to Komplian: every call the plugin makes goes through here.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * Talks to api.komplian.com with the site key the connection gave.
 */
class Komplian_Api {

	/**
	 * Calls Komplian's API.
	 *
	 * @param string     $method   GET or POST.
	 * @param string     $path     Path under the API, starting with /api/.
	 * @param array|null $body     JSON body for POST.
	 * @param string     $site_key The site key, or '' for the connection's first call.
	 * @param int        $timeout  Seconds to wait for Komplian.
	 * @return array{status:int,data:mixed}|WP_Error
	 */
	public static function request( $method, $path, $body = null, $site_key = '', $timeout = 20 ) {
		$headers = array(
			'Accept' => 'application/json',
		);
		if ( '' !== $site_key ) {
			$headers['Authorization'] = 'Bearer ' . $site_key;
		}
		$args = array(
			'method'      => $method,
			'timeout'     => max( 1, (int) $timeout ),
			'redirection' => 0,
			'headers'     => $headers,
			'user-agent'  => 'Komplian-WordPress/' . KOMPLIAN_VERSION . '; ' . home_url( '/' ),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$response = wp_remote_request( untrailingslashit( KOMPLIAN_API_URL ) . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
		return array(
			'status' => (int) wp_remote_retrieve_response_code( $response ),
			'data'   => is_array( $decoded ) ? $decoded : null,
		);
	}

	/**
	 * The error message Komplian gave, if any.
	 *
	 * @param array $result A result of request().
	 * @return string
	 */
	public static function error_message( $result ) {
		if ( is_array( $result ) && isset( $result['data']['error']['message'] ) && is_string( $result['data']['error']['message'] ) ) {
			return $result['data']['error']['message'];
		}
		return '';
	}
}

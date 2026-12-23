<?php
/**
 * Functions for handling remote museum connections.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * Checks if the origin domain is authorized to make REST requests.
 *
 * @param string|null $origin The url of the origin, or null to use $_SERVER['HTTP_ORIGIN'].
 */
function origin_authorized( $origin = null ) {
	if ( ! get_option( 'wpm_allow_remote_requests' ) ) {
		return false;
	}
	$rest_authorized_domains = get_option( 'wpm_rest_authorized_domains' );
	if ( is_null( $origin ) ) {
		if ( empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			return false;
		}
		$origin = esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) );
	}

	$authorized = false;
	if ( ! $rest_authorized_domains ) {
		$authorized = true;
	} else {
		$origin_host        = strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) );
		$authorized_domains = array_filter( array_map( 'trim', explode( ',', $rest_authorized_domains ) ) );
		foreach ( $authorized_domains as $domain ) {
			// Entries may be typed with or without a scheme. A domain also
			// covers its subdomains, but not longer names that contain it.
			$host = str_contains( $domain, '//' ) ? (string) wp_parse_url( $domain, PHP_URL_HOST ) : $domain;
			$host = strtolower( trim( $host, '/' ) );
			if ( '' !== $host && ( $origin_host === $host || str_ends_with( $origin_host, '.' . $host ) ) ) {
				$authorized = true;
				break;
			}
		}
	}
	return $authorized;
}

/**
 * Allows REST requests from other sites.
 */
function handle_preflight() {
	if ( ! get_option( 'wpm_allow_remote_requests' ) ) {
		return;
	}
	if ( empty( $_SERVER['HTTP_ORIGIN'] ) ) {
		return;
	}

	$origin = esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) );
	if ( ! origin_authorized( $origin ) ) {
		return;
	}

	header( "Access-Control-Allow-Origin: $origin" );
	header( 'Access-Control-Allow-Methods: POST, GET' );
	header( 'Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization' );
}
add_action( 'rest_api_init', __NAMESPACE__ . '\handle_preflight' );

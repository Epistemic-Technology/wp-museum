<?php
/**
 * Functions for dealing with CustomPostType objects.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

/**
 * A filter for WP_QUERY to allow for searching just the post title.
 *
 * @link https://wordpress.stackexchange.com/questions/18703/wp-query-with-post-title-like-something
 *
 * @param string   $where    The existing WHERE clause.
 * @param WP_QUERY $wp_query The query object.
 * @return string The modified WHERE clause.
 */
function post_search_filter( string $where, \WP_Query $wp_query ): string {
	global $wpdb;

	$search_term = $wp_query->get( 'post_title' );
	if ( $search_term && is_string( $search_term ) ) {
		$where .= ' AND ' . $wpdb->posts . '.post_title LIKE \'%' . esc_sql( $wpdb->esc_like( $search_term ) ) . '%\'';
	}
	$search_term = $wp_query->get( 'post_content' );
	if ( $search_term && is_string( $search_term ) ) {
		$where .= ' AND ' . $wpdb->posts . '.post_content LIKE \'%' . esc_sql( $wpdb->esc_like( $search_term ) ) . '%\'';
	}
	return $where;
}

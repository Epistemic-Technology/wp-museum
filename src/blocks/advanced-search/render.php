<?php
/**
 * Block for creating an advanced search page.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WordPress includes this file inside a function, so these variables are local.

if ( is_admin() ) {
	return null;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads the address; nothing is saved.
if ( isset( $_GET['searchText'] ) ) {
	$attributes['defaultSearch'] = [
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads the address; nothing is saved.
		'searchText' => sanitize_text_field( wp_unslash( $_GET['searchText'] ) ),
	];
}

$encoded_attributes = wp_json_encode( $attributes );

?>
<div 
	class='wpm-advanced-search-block-frontend' 
	data-attributes='<?php echo esc_attr( $encoded_attributes ); ?>'
>
</div>


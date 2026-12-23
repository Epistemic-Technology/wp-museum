<?php
/**
 * Upgrades from older versions, stable identifiers, and uninstall.
 *
 * @package MikeThicke\WPMuseum
 */

use MikeThicke\WPMuseum;

require_once dirname( __DIR__ ) . '/helpers/museum-test-data.php';

class UpgradeAndCleanupTest extends WP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();
		WPMuseum\db_version_check();
		MuseumTestData::setup_complete_test_environment( $this->factory );
		WPMuseum\create_mobject_post_types();
		wp_cache_flush();
	}

	public function test_generic_names_gain_the_prefix_without_losing_values() {
		global $wpdb;
		update_option( 'show_post_status', '1' );
		update_option( 'rest_authorized_domains', 'museum.org' );
		$collection = $this->factory->post->create( [ 'post_type' => 'wpm_collection' ] );
		$object     = $this->factory->post->create( [ 'post_type' => 'wpm_instrument' ] );
		$other      = $this->factory->post->create();
		add_post_meta( $collection, 'object_tags', [ 'brass', "it's" ] );
		add_post_meta( $collection, 'single_page', '0' );
		add_post_meta( $object, 'include_oai_pmh', '0' );
		add_post_meta( $other, 'object_tags', 'not ours' );
		$term = wp_insert_term( 'Featured', 'wpm_collection_tag' );
		wp_set_object_terms( $collection, [ $term['term_id'] ], 'wpm_collection_tag' );
		$wpdb->update( $wpdb->term_taxonomy, [ 'taxonomy' => 'collection_tag' ], [ 'taxonomy' => 'wpm_collection_tag' ] );
		wp_cache_flush();

		WPMuseum\migrate_unprefixed_names();
		WPMuseum\migrate_unprefixed_names(); // Safe to repeat.

		$this->assertSame( '1', get_option( 'wpm_show_post_status' ) );
		$this->assertSame( 'museum.org', get_option( 'wpm_rest_authorized_domains' ) );
		$this->assertFalse( get_option( 'show_post_status' ) );
		$this->assertSame( [ 'brass', "it's" ], get_post_meta( $collection, 'wpm_object_tags', true ) );
		$this->assertSame( '0', get_post_meta( $collection, 'wpm_single_page', true ) );
		$this->assertFalse( metadata_exists( 'post', $collection, 'object_tags' ) );
		$this->assertSame( '0', get_post_meta( $object, 'wpm_include_oai_pmh', true ) );
		$this->assertSame( 'not ours', get_post_meta( $other, 'object_tags', true ) );
		$this->assertTrue( has_term( 'featured', 'wpm_collection_tag', $collection ) );
	}

	private function rename_kind( string $label ): string {
		$kind        = WPMuseum\get_kind_from_typename( 'wpm_instrument' ) ?? $this->kind;
		$this->kind  = $kind;
		$kind->label = $label;
		$kind->save_to_db();
		wp_cache_flush();
		return WPMuseum\get_kind( $kind->kind_id )->type_name;
	}

	private function rename_field( $field, string $name ): string {
		return WPMuseum\MObjectField::from_rest(
			[
				'field_id' => $field->field_id,
				'kind_id'  => $field->kind_id,
				'name'     => $name,
				'type'     => $field->type,
			]
		)->slug;
	}

	private $kind;

	public function test_identifiers_are_fixed_once_there_is_data() {
		$kind  = WPMuseum\get_kind_from_typename( 'wpm_instrument' );
		$field = array_values( WPMuseum\get_mobject_fields( $kind->kind_id ) )[0];
		$id    = $this->factory->post->create( [ 'post_type' => 'wpm_instrument', 'post_status' => 'draft' ] );
		update_post_meta( $id, $field->slug, 'value' );

		$this->assertSame( $field->slug, $this->rename_field( $field, 'Completely Different' ) );
		$this->assertSame( 'wpm_instrument', $this->rename_kind( 'Scientific Apparatus' ) );
		$this->assertSame( 'Scientific Apparatus', WPMuseum\get_kind( $kind->kind_id )->label );
	}

	public function test_identifiers_follow_the_name_until_there_is_data() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_type = 'wpm_instrument'" );
		$kind  = WPMuseum\get_kind_from_typename( 'wpm_instrument' );
		$field = array_values( WPMuseum\get_mobject_fields( $kind->kind_id ) )[0];

		$this->assertSame( 'completely-different', $this->rename_field( $field, 'Completely Different' ) );
		$this->assertSame( 'wpm_apparatus', $this->rename_kind( 'Apparatus' ) );
	}

	public function test_non_latin_labels_get_usable_names() {
		$this->assertSame( 'cafe-table', WPMuseum\ObjectKind::name_from_label( 'Café Table' ) );
		$this->assertMatchesRegularExpression( '/^kind-[0-9a-f]{8}$/', WPMuseum\ObjectKind::name_from_label( '絵画' ) );
	}

	public function test_public_site_search_without_kinds_does_not_recurse() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}wpm_mobject_kinds" );
		wp_cache_flush();
		$this->go_to( '/?s=orrery' );
		$this->assertTrue( is_search() );
	}

	public function test_uninstall_keeps_data_unless_asked() {
		$this->assertFalse( WPMuseum\clean_up_site() );
		$this->assertNotEmpty( WPMuseum\get_mobject_kinds() );
	}

	public function test_drafts_of_collections_are_not_named_in_the_public_taxonomy() {
		$draft = $this->factory->post->create( [ 'post_type' => 'wpm_collection', 'post_status' => 'draft', 'post_title' => 'Secret Gift' ] );
		$term  = (int) get_post_meta( $draft, 'wpm_collection_term_id', true );
		$this->assertGreaterThan( 0, $term );
		$this->assertContains( $term, WPMuseum\unpublished_collection_term_ids() );

		wp_set_current_user( 0 );
		$list = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/wpm_collection_tax' ) )->get_data();
		$this->assertNotContains( 'Secret Gift', wp_list_pluck( $list, 'name' ) );
		$this->assertSame( 404, rest_do_request( new WP_REST_Request( 'GET', "/wp/v2/wpm_collection_tax/$term" ) )->get_status() );
	}

	public function test_csv_cells_cannot_start_a_formula() {
		$this->assertSame( "'=1+1", WPMuseum\csv_safe_cell( '=1+1' ) );
		$this->assertSame( '-5', WPMuseum\csv_safe_cell( '-5' ) );
		$this->assertSame( 'Brass', WPMuseum\csv_safe_cell( 'Brass' ) );
	}
}

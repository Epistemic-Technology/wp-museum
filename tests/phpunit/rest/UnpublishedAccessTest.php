<?php
/**
 * Unpublished museum content must not be readable without permission.
 *
 * @package MikeThicke\WPMuseum
 */

namespace MikeThicke\WPMuseum\Tests\REST;

use MikeThicke\WPMuseum;

require_once __DIR__ . '/base-rest.php';
require_once dirname( __DIR__ ) . '/helpers/museum-test-data.php';

/**
 * Reads unpublished objects and collections as visitors and as staff.
 */
class UnpublishedAccessTest extends BaseRESTTest {

	public function setUp(): void {
		parent::setUp();
		WPMuseum\db_version_check();
		\MuseumTestData::setup_complete_test_environment( $this->factory );
		WPMuseum\create_mobject_post_types();
		wp_cache_flush();
		( new WPMuseum\Objects_Controller() )->register_routes();
	}

	private function get_status( string $path, int $user_id ): int {
		wp_set_current_user( $user_id );
		return rest_do_request( new \WP_REST_Request( 'GET', '/wp-museum/v1' . $path ) )->get_status();
	}

	private function make( string $type, array $args ): int {
		return $this->factory->post->create( [ 'post_type' => $type ] + $args );
	}

	public static function unpublished(): array {
		return [
			'draft'    => [ [ 'post_status' => 'draft' ] ],
			'pending'  => [ [ 'post_status' => 'pending' ] ],
			'private'  => [ [ 'post_status' => 'private' ] ],
			'trash'    => [ [ 'post_status' => 'trash' ] ],
			'password' => [ [ 'post_status' => 'publish', 'post_password' => 'x' ] ],
		];
	}

	/**
	 * @dataProvider unpublished
	 */
	public function test_visitors_and_contributors_cannot_read( array $args ) {
		$object      = $this->make( 'wpm_instrument', $args );
		$collection  = $this->make( 'wpm_collection', $args );
		$contributor = $this->factory->user->create( [ 'role' => 'contributor' ] );
		$editor      = $this->factory->user->create( [ 'role' => 'editor' ] );
		$paths       = [
			"/all/$object",
			"/wpm_instrument/$object",
			"/all/$object/images",
			"/all/$object/children",
			"/collections/$collection",
			"/collections/$collection/objects",
		];
		foreach ( $paths as $path ) {
			$this->assertSame( 404, $this->get_status( $path, 0 ), "visitor $path" );
			$this->assertSame( 404, $this->get_status( $path, $contributor ), "contributor $path" );
			$this->assertSame( 200, $this->get_status( $path, $editor ), "editor $path" );
		}
	}

	public function test_published_objects_are_public_but_other_posts_are_not_served() {
		$object = $this->make( 'wpm_instrument', [ 'post_status' => 'publish' ] );
		$post   = $this->make( 'post', [ 'post_status' => 'publish' ] );
		$this->assertSame( 200, $this->get_status( "/all/$object", 0 ) );
		$this->assertSame( 404, $this->get_status( "/all/$post", 0 ) );
		$this->assertSame( 404, $this->get_status( "/collections/$object", 0 ) );
	}

	public function test_unpublished_children_are_left_out() {
		$kind_id = WPMuseum\get_kind_from_typename( 'wpm_instrument' )->kind_id;
		$shown   = $this->make( 'wpm_instrument', [ 'post_status' => 'publish' ] );
		$hidden  = $this->make( 'wpm_instrument', [ 'post_status' => 'draft' ] );
		$parent  = $this->make( 'wpm_instrument', [ 'post_status' => 'publish' ] );
		update_post_meta( $parent, 'wpm_child_objects', [ $kind_id => [ $shown, $hidden ] ] );

		wp_set_current_user( 0 );
		$data = rest_do_request( new \WP_REST_Request( 'GET', "/wp-museum/v1/all/$parent/children" ) )->get_data();
		$this->assertSame( [ $shown ], array_column( $data[ $kind_id ], 'ID' ) );
	}

	public function test_oai_record_requires_a_published_object() {
		$kind      = WPMuseum\get_kind_from_typename( 'wpm_instrument' );
		$published = $this->make( 'wpm_instrument', [ 'post_status' => 'publish' ] );
		$draft     = $this->make( 'wpm_instrument', [ 'post_status' => 'draft' ] );
		$kind->set_oai_pmh_mappings( WPMuseum\OaiPmhMappings::with_defaults() );
		$kind->save_to_db();
		wp_cache_flush();
		$found = fn( $id ) => WPMuseum\get_post_by_oai_identifier( WPMuseum\get_oai_identifier( get_post( $id ) ) );
		$this->assertSame( $published, $found( $published )->ID ?? null );
		$this->assertEmpty( $found( $draft ) );
	}

	public function test_registering_a_remote_cannot_set_client_id_or_blocked() {
		update_option( 'wpm_allow_remote_requests', 1 );
		$request = new \WP_REST_Request( 'POST', '/wp-museum/v1/register_remote' );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_header( 'origin', 'https://example.org' );
		$_SERVER['HTTP_ORIGIN'] = 'https://example.org';
		$request->set_body( wp_json_encode( [ 'uuid' => wp_generate_uuid4(), 'title' => '<b>x</b>', 'client_id' => 999, 'blocked' => true ] ) );
		wp_set_current_user( 0 );
		$response = rest_do_request( $request );
		unset( $_SERVER['HTTP_ORIGIN'] );
		$this->assertSame( 200, $response->get_status() );
		$clients = WPMuseum\RemoteClient::get_all_clients();
		$this->assertCount( 1, $clients );
		$this->assertNotEquals( 999, $clients[0]->client_id );
		$this->assertEmpty( $clients[0]->blocked );
		$this->assertSame( 'x', $clients[0]->title );
	}

	public function test_authorized_domains_match_whole_host_names() {
		update_option( 'wpm_allow_remote_requests', 1 );
		update_option( 'wpm_rest_authorized_domains', 'museum.org, https://other.net/' );
		$this->assertTrue( WPMuseum\origin_authorized( 'https://museum.org' ) );
		$this->assertTrue( WPMuseum\origin_authorized( 'https://www.museum.org' ) );
		$this->assertTrue( WPMuseum\origin_authorized( 'https://other.net' ) );
		$this->assertFalse( WPMuseum\origin_authorized( 'https://museum.org.evil.com' ) );
		$this->assertFalse( WPMuseum\origin_authorized( 'https://notmuseum.org' ) );
	}

	/**
	 * Users with an application password are only identified after `init`.
	 */
	public function test_fields_are_registered_for_a_user_identified_late() {
		$kind = WPMuseum\get_kind_from_typename( 'wpm_instrument' );
		$slug = array_key_first( WPMuseum\get_mobject_fields( $kind->kind_id ) );
		unregister_post_meta( 'wpm_instrument', $slug );

		wp_set_current_user( 0 );
		rest_do_request( new \WP_REST_Request( 'GET', '/' ) );
		$this->assertArrayNotHasKey( $slug, get_registered_meta_keys( 'post', 'wpm_instrument' ) );

		wp_set_current_user( $this->factory->user->create( [ 'role' => 'administrator' ] ) );
		rest_do_request( new \WP_REST_Request( 'GET', '/' ) );
		$this->assertArrayHasKey( $slug, get_registered_meta_keys( 'post', 'wpm_instrument' ) );
	}

	public function test_objects_with_the_same_date_are_not_repeated_across_pages() {
		$ids = $this->factory->post->create_many( 9, [ 'post_type' => 'wpm_instrument', 'post_date' => '2020-01-01 00:00:00' ] );
		$got = [];
		foreach ( [ 1, 2, 3 ] as $page ) {
			$query = new \WP_Query( [ 'post_type' => 'wpm_instrument', 'posts_per_page' => 3, 'paged' => $page, 'post__in' => $ids, 'fields' => 'ids' ] );
			$got   = array_merge( $got, $query->posts );
		}
		$this->assertSame( array_reverse( $ids ), $got );
	}
}

<?php
use WP_Mock\Tools\TestCase;

/**
 * searchfilter() points the results page at the resolver's order (plan 3.3
 * step 1, #379).
 */
class SearchFilterTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		WP_Mock::userFunction( 'maybe_unserialize' )->andReturnUsing(
			static function ( $value ) {
				return is_string( $value ) && preg_match( '/^a:\d+:\{/', $value ) ? unserialize( $value ) : $value; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			}
		);
		WT_Search_Index::use_rows( SearchFixture::rows() );
	}

	public function tearDown(): void {
		WT_Search_Index::use_rows( null );
		parent::tearDown();
	}

	private function search( string $term ): FakeQuery {
		WP_Mock::userFunction( 'is_admin', array( 'return' => false ) );
		WP_Mock::userFunction(
			'get_query_var',
			array(
				'args'   => array( 's' ),
				'return' => $term,
			)
		);
		$query = new FakeQuery();
		searchfilter( $query );
		return $query;
	}

	public function test_russian_comes_first_in_resolver_order() {
		$query = $this->search( 'russian' );
		$this->assertSame( array( 'languages', 'videos' ), $query->calls['post_type'] );
		$this->assertArrayNotHasKey( 's', $query->calls, 's stays set for the page and its title' );
		$this->assertTrue( $query->calls['wt_resolved'] );
		$this->assertSame( 'post__in', $query->calls['orderby'] );
		$this->assertSame( array( 8, 9, 10, 11, 12, 507 ), $query->calls['post__in'] );
	}

	public function test_a_video_search_lists_the_video() {
		$query = $this->search( 'jenni finnish' );
		$this->assertSame( array( SearchFixture::JENNI ), $query->calls['post__in'] );
	}

	public function test_no_match_gives_no_results() {
		$query = $this->search( 'xyzzy' );
		$this->assertSame( array( 0 ), $query->calls['post__in'] );
	}

	public function test_a_place_only_match_gives_no_languages() {
		$query = $this->search( 'Aotearoa' ); // New Zealand's endonym; no language names it.
		$this->assertSame( array( 0 ), $query->calls['post__in'], 'a territory never pulls in its languages (#379)' );
	}

	public function test_text_search_is_dropped_only_for_resolved_queries() {
		$resolved = new FakeQuery();
		$resolved->set( 'wt_resolved', true );
		$this->assertSame( '', wt_search_skip_text_search( ' AND (post_title LIKE x)', $resolved ) );
		$this->assertSame( ' AND x', wt_search_skip_text_search( ' AND x', new FakeQuery() ) );
	}

	public function test_admin_request_returns_query_unmodified() {
		WP_Mock::userFunction( 'is_admin', array( 'return' => true ) );
		$query = new FakeQuery();
		searchfilter( $query );
		$this->assertSame( array(), $query->calls );
	}

	public function test_a_query_with_a_post_type_is_left_alone() {
		WP_Mock::userFunction( 'is_admin', array( 'return' => false ) );
		$query                          = new FakeQuery();
		$query->query_vars['post_type'] = 'fellows';
		searchfilter( $query );
		$this->assertSame( array(), $query->calls );
	}
}

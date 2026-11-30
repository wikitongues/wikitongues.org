<?php
use WP_Mock\Tools\TestCase;

/**
 * The search page's pure helpers (plan 3.3 step 2), on the resolver's
 * fixture.
 */
class SearchPageTest extends TestCase {

	/** @var array */
	private $rows;

	public function setUp(): void {
		parent::setUp();
		WP_Mock::userFunction( 'maybe_unserialize' )->andReturnUsing(
			static function ( $value ) {
				return is_string( $value ) && preg_match( '/^a:\d+:\{/', $value ) ? unserialize( $value ) : $value; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			}
		);
		$this->rows = SearchFixture::rows();
	}

	private function resolve( string $q ): array {
		return WT_Search_Resolver::resolve( $this->rows, $q );
	}

	public function test_the_list_opens_on_the_answers_kind() {
		$this->assertSame( 'territory', wt_search_active_kind( $this->resolve( 'Georgia' ), '' ) );
	}

	public function test_a_requested_kind_wins_when_it_has_results() {
		$r = $this->resolve( 'Georgia' );
		$this->assertSame( 'language', wt_search_active_kind( $r, 'language' ) );
		$this->assertSame( 'territory', wt_search_active_kind( $r, 'fellow' ), 'no fellows: fall back' );
	}

	public function test_without_an_answer_the_list_opens_on_the_first_group() {
		$this->assertSame( 'video', wt_search_active_kind( $this->resolve( 'jenni' ), '' ) );
		$this->assertSame( '', wt_search_active_kind( $this->resolve( 'xyzzy' ), '' ) );
	}

	public function test_paginate_clamps_the_page() {
		$rows = range( 1, 45 );
		$this->assertSame( array( 41, 42, 43, 44, 45 ), wt_search_paginate( $rows, 3 )['rows'] );
		$this->assertSame( 3, wt_search_paginate( $rows, 9 )['page'] );
		$this->assertSame( 0, wt_search_paginate( $rows, 0 )['offset'] );
		$this->assertSame( 1, wt_search_paginate( array(), 1 )['pages'] );
	}

	public function test_speaker_comes_from_the_title() {
		$this->assertSame( 'Jenni', wt_search_speaker( 'Jenni speaking Finnish' ) );
		$this->assertSame( 'Wendy and Jennifer', wt_search_speaker( 'Wendy and Jennifer speaking Mandarin Chinese' ) );
		$this->assertSame( 'A Finnish story', wt_search_speaker( 'A Finnish story' ) );
	}

	public function test_finnish_speakers_skip_private_videos() {
		$names = array_map( static fn( $v ) => wt_search_speaker( $v['n'] ), wt_search_speakers( $this->rows, SearchFixture::FINNISH ) );
		$this->assertSame( array( 'Jenni', 'Päivi' ), $names, 'Aino’s video is Private' );
	}

	public function test_a_speaker_recorded_twice_is_listed_once() {
		$videos = array(
			array( 'n' => 'Awapuhi speaking Hawaiian' ),
			array( 'n' => 'awapuhi speaking Niʻihau' ),
			array( 'n' => 'Keola speaking Hawaiian' ),
		);
		$this->assertSame( array( 'Awapuhi speaking Hawaiian', 'Keola speaking Hawaiian' ), array_column( wt_search_unique_speakers( $videos ), 'n' ) );
	}

	public function test_recorded_share_names_the_most_recorded_first() {
		$share = wt_search_recorded_share( $this->rows, array( 1, 3, 4, 7, 13, 999 ) );
		$this->assertSame( 5, $share['total'], 'an ID outside the index does not count' );
		$this->assertSame( 4, $share['recorded'] );
		$this->assertSame( array( 'French', 'Hawaiian', 'Maori', 'Rarotongan' ), $share['names'] );
	}

	public function test_archive_share_counts_every_language() {
		$share = wt_search_archive_share( $this->rows );
		$this->assertSame( 17, $share['total'] );
		$this->assertSame( 8, $share['recorded'] );
	}

	public function test_search_performed_event() {
		$this->assertSame(
			array(
				'event'                => 'search_performed',
				'search_query'         => 'Georgia',
				'search_results_count' => 3,
				'search_answer_kind'   => 'territory',
				'search_match_level'   => 'exact_name',
			),
			wt_search_event( $this->resolve( 'Georgia' ) )
		);
		$none = wt_search_event( $this->resolve( 'xyzzy' ) );
		$this->assertSame( 'none', $none['search_answer_kind'] );
		$this->assertSame( 0, $none['search_results_count'] );
	}

	public function test_neighbours_put_recorded_first_and_leave_out_the_answer() {
		$by_id = array();
		foreach ( $this->rows as $row ) {
			if ( 'language' === $row['k'] ) {
				$by_id[ (int) $row['id'] ] = $row;
			}
		}
		$names = array_column( wt_search_neighbours( $by_id, array( 13, 4, 3, 1, 1, 999 ), 1 ), 'n' );
		$this->assertSame( array( 'Maori', 'Rarotongan', 'Tahitian' ), $names, 'Hawaiian is the answer; 999 is not in the index' );
		$this->assertCount( 2, wt_search_neighbours( $by_id, array( 3, 4, 13 ), 0, 2 ) );
	}

	public function test_kind_labels() {
		$this->assertSame( 'Language family', wt_search_kind_label( 'family' ) );
		$this->assertSame( 'Territories', wt_search_kind_label( 'territory', 2 ) );
	}
}

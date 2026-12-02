<?php
use WP_Mock\Tools\TestCase;

class SearchIndexTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		WP_Mock::userFunction( 'maybe_unserialize' )->andReturnUsing(
			static function ( $value ) {
				return is_string( $value ) && preg_match( '/^a:\d+:\{/', $value ) ? unserialize( $value ) : $value; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			}
		);
		WP_Mock::userFunction( 'wp_json_encode' )->andReturnUsing(
			static function ( $data, $flags = 0 ) {
				return json_encode( $data, $flags );
			}
		);
	}

	public function test_rows_sorted_by_kind_then_id() {
		$rows  = SearchFixture::rows();
		$kinds = array_values( array_unique( array_column( $rows, 'k' ) ) );
		$this->assertSame( WT_Search_Index::KINDS, $kinds );
		$languages = array_column( array_filter( $rows, static fn( $r ) => 'language' === $r['k'] ), 'id' );
		$sorted    = $languages;
		sort( $sorted );
		$this->assertSame( $sorted, array_values( $languages ) );
	}

	public function test_a_rebuild_of_unchanged_data_is_byte_identical() {
		$raw      = SearchFixture::raw();
		$reversed = array_map( 'array_reverse', $raw );
		$this->assertSame(
			WT_Search_Index::encode( WT_Search_Index::build_rows( $raw ) ),
			WT_Search_Index::encode( WT_Search_Index::build_rows( $reversed ) )
		);
		$rows = WT_Search_Index::build_rows( $raw );
		$this->assertSame(
			array(
				'added'   => 0,
				'removed' => 0,
				'changed' => 0,
			),
			WT_Search_Index::diff( $rows, $rows )
		);
	}

	public function test_language_row() {
		$rows = array_column( SearchFixture::rows(), null, 'c' );
		$haw  = $rows['haw'];
		$this->assertSame( 'Hawaiian', $haw['n'] );
		$this->assertSame( 'hawaiian', $haw['f'] );
		$this->assertSame( array( 'haw', 'hawa1245' ), $haw['i'] );
		$this->assertSame( 3, $haw['r'] );
		$this->assertNotContains( 'hawaiian', $haw['a'], 'the name is not repeated as an alternate' );
		$this->assertSame( 0, $rows['tah']['r'] );
	}

	public function test_private_videos_are_left_out_and_videos_keep_their_languages() {
		$videos = array_column( array_filter( SearchFixture::rows(), static fn( $r ) => 'video' === $r['k'] ), null, 'id' );
		$this->assertArrayNotHasKey( 505, $videos );
		$this->assertSame( array( 15 ), $videos[500]['l'] );
		$this->assertSame( array( 'jenni_20130303_fin' ), $videos[500]['i'] );
	}

	public function test_split_names_keeps_bracketed_parts() {
		$this->assertSame(
			array( 'भोजपुरी (Bhōjpurī)', 'भोजपुरी', 'Bhōjpurī', 'Bhojpuri' ),
			WT_Search_Index::split_names( 'भोजपुरी (Bhōjpurī), Bhojpuri, ,' )
		);
	}

	public function test_diff_counts_by_kind_and_id() {
		$a = array(
			array(
				'k'  => 'language',
				'id' => 1,
				'n'  => 'A',
			),
			array(
				'k'  => 'video',
				'id' => 1,
				'n'  => 'B',
			),
		);
		$b = array(
			array(
				'k'  => 'language',
				'id' => 1,
				'n'  => 'A2',
			),
			array(
				'k'  => 'territory',
				'id' => 9,
				'n'  => 'C',
			),
		);
		$this->assertSame(
			array(
				'added'   => 1,
				'removed' => 1,
				'changed' => 1,
			),
			WT_Search_Index::diff( $a, $b )
		);
	}
}

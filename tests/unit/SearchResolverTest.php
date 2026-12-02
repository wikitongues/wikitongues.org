<?php
use WP_Mock\Tools\TestCase;

/**
 * Plan 3.3's example cases: every row of the table resolves as written.
 */
class SearchResolverTest extends TestCase {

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

	private function answer( array $r ): ?string {
		return $r['answer'] ? $r['answer']['k'] . ':' . $r['answer']['n'] : null;
	}

	private function names( array $r, string $kind ): array {
		return array_column( $r['groups'][ $kind ] ?? array(), 'n' );
	}

	private function also( array $r ): array {
		return array_map( static fn( $m ) => $m['k'] . ':' . $m['n'], $r['also'] );
	}

	public function test_also_never_offers_a_video_or_an_alternate_name_prefix() {
		$this->assertSame( array(), $this->also( $this->resolve( 'haw' ) ), 'Hawraz speaking Central Kurdish is listed, not a chip' );
		$this->assertSame( array(), $this->also( $this->resolve( 'Austronesian' ) ), 'Mor only matches through "Austronesian Mor"' );
		$this->assertContains( 'Mor', $this->names( $this->resolve( 'Austronesian' ), 'language' ) );
	}

	public function test_iso_code() {
		$r = $this->resolve( 'haw' );
		$this->assertSame( 'language:Hawaiian', $this->answer( $r ) );
		$this->assertSame( 'exact_identifier', $r['level'] );
		$this->assertContains( 'Hawai’i Pidgin', $this->names( $r, 'language' ) );
	}

	public function test_glottocode() {
		$r = $this->resolve( 'hawa1245' );
		$this->assertSame( 'language:Hawaiian', $this->answer( $r ) );
		$this->assertSame( 'exact_identifier', $r['level'] );
	}

	/**
	 * @requires extension intl
	 */
	public function test_folding_makes_maori_and_macron_maori_alike() {
		foreach ( array( 'Maori', 'Māori', 'MAORI' ) as $q ) {
			$r = $this->resolve( $q );
			$this->assertSame( 'language:Maori', $this->answer( $r ), $q );
			$this->assertSame( 'exact_name', $r['level'] );
			$this->assertSame( array( 'Maori', 'Rarotongan' ), $this->names( $r, 'language' ) );
			$this->assertSame( 'exact_alternate', WT_Search_Resolver::LEVELS[ $r['groups']['language'][1]['level'] ] );
			$this->assertSame( array(), $r['also'] );
		}
	}

	public function test_georgia_answers_the_territory_and_lists_georgian() {
		$r = $this->resolve( 'Georgia' );
		$this->assertSame( 'territory:Georgia', $this->answer( $r ) );
		$this->assertSame( array( 'language:Georgian' ), $this->also( $r ), 'a near match of another kind is an Also chip' );
		$this->assertSame( 'Georgian', $this->names( $r, 'language' )[0] );
		$this->assertContains( 'Old Georgian', $this->names( $r, 'language' ) );
	}

	public function test_exact_name_beats_prefix() {
		$r = $this->resolve( 'French' );
		$this->assertSame( 'language:French', $this->answer( $r ) );
		$this->assertSame( array( 'French Polynesia' ), $this->names( $r, 'territory' ) );
		$this->assertSame( array( 'territory:French Polynesia' ), $this->also( $r ) );
	}

	public function test_russian_is_first_and_a_territory_does_not_flood_the_list() {
		$r = $this->resolve( 'Russian' );
		$this->assertSame( 'language:Russian', $this->answer( $r ) );
		$this->assertSame(
			array( 'Russian', 'Russian Sign Language', 'Skolt Sámi', 'Belarusan', 'Prussian' ),
			$this->names( $r, 'language' )
		);
		$this->assertSame( array( 'Russian Federation' ), $this->names( $r, 'territory' ) );
		$this->assertSame( array( 'territory:Russian Federation' ), $this->also( $r ) );
		$this->assertSame( array( 'Andrey speaking Russian' ), $this->names( $r, 'video' ) );
		$this->assertSame( SearchFixture::RUSSIAN, WT_Search_Resolver::post_ids( $r, array( 'language', 'video' ) )[0] );
	}

	public function test_tahitian_is_a_gap() {
		$r = $this->resolve( 'Tahitian' );
		$this->assertSame( 'language:Tahitian', $this->answer( $r ) );
		$this->assertSame( 0, $r['answer']['r'] );
		$this->assertSame( 1, $r['total'] );
	}

	public function test_family_answer() {
		$this->assertSame( 'family:Austronesian', $this->answer( $this->resolve( 'Austronesian' ) ) );
	}

	public function test_region_answer_lists_french_polynesia() {
		$r = $this->resolve( 'Polynesia' );
		$this->assertSame( 'region:Polynesia', $this->answer( $r ) );
		$this->assertSame( array( 'French Polynesia' ), $this->names( $r, 'territory' ) );
	}

	public function test_region_names_are_decoded() {
		$this->assertSame( 'region:Australia & New Zealand', $this->answer( $this->resolve( 'australia & new zealand' ) ) );
	}

	public function test_fellow_answer() {
		$this->assertSame( 'fellow:Kagiso Malefo', $this->answer( $this->resolve( 'Kagiso Malefo' ) ) );
	}

	public function test_autonym() {
		$r = $this->resolve( 'Euskara' );
		$this->assertSame( 'language:Basque', $this->answer( $r ) );
		$this->assertSame( 'exact_alternate', $r['level'] );
		$this->assertSame( array( 'Txeli speaking Euskara' ), $this->names( $r, 'video' ) );
	}

	public function test_bracketed_romanization_matches() {
		$this->assertSame( 'language:Russian', $this->answer( $this->resolve( 'russkiy yazyk' ) ) );
	}

	public function test_prefix_only_gives_no_answer() {
		$r = $this->resolve( 'austro' );
		$this->assertNull( $r['answer'] );
		$this->assertSame( array( 'Austro-Asiatic', 'Austronesian' ), $this->names( $r, 'family' ) );
	}

	public function test_zero_results_and_close_names() {
		$r = $this->resolve( 'xyzzy' );
		$this->assertNull( $r['answer'] );
		$this->assertSame( array(), $r['groups'] );
		$this->assertSame( array(), $r['suggestions'] );

		$r = $this->resolve( 'Tahitain' );
		$this->assertSame( array(), $r['groups'] );
		$this->assertSame( array( 'Tahitian' ), array_column( $r['suggestions'], 'n' ) );
	}

	public function test_finnish_answers_the_language_with_videos_last() {
		$r = $this->resolve( 'Finnish' );
		$this->assertSame( 'language:Finnish', $this->answer( $r ) );
		$this->assertSame( array( 'Finnish', 'Kven Finnish' ), $this->names( $r, 'language' ) );
		$this->assertSame( array( 'Jenni speaking Finnish', 'Päivi speaking Finnish' ), $this->names( $r, 'video' ) );
		$this->assertSame( array( 'language', 'video' ), array_keys( $r['groups'] ) );
	}

	public function test_exact_video_title() {
		$r = $this->resolve( 'Jenni speaking Finnish' );
		$this->assertSame( 'video:Jenni speaking Finnish', $this->answer( $r ) );
		$this->assertSame( 'exact_name', $r['level'] );
	}

	public function test_all_words_finds_one_video() {
		$r = $this->resolve( 'jenni finnish' );
		$this->assertSame( 'video:Jenni speaking Finnish', $this->answer( $r ) );
		$this->assertSame( 'all_words', $r['level'] );
	}

	public function test_video_slug() {
		$r = $this->resolve( 'jenni_20130303_fin' );
		$this->assertSame( SearchFixture::JENNI, $r['answer']['id'] );
		$this->assertSame( 'exact_identifier', $r['level'] );
	}

	public function test_speaker_prefix_lists_videos_without_an_answer() {
		$r = $this->resolve( 'jenni' );
		$this->assertNull( $r['answer'] );
		$this->assertSame( 'Jenni speaking Finnish', $this->names( $r, 'video' )[0] );
		$this->assertCount( 4, $this->names( $r, 'video' ) );
	}

	public function test_a_tie_of_one_kind_is_no_answer() {
		$r = $this->resolve( 'Jennifer speaking English' );
		$this->assertNull( $r['answer'] );
		$this->assertSame( array( 501, 502 ), array_column( $r['groups']['video'], 'id' ) );
	}

	public function test_private_videos_never_match() {
		$this->assertSame( array(), $this->resolve( 'Aino' )['groups'] );
	}

	public function test_short_query_matches_only_from_the_start() {
		$r = $this->resolve( 'ss' );
		$this->assertSame( array(), $r['groups'], '"ss" is inside Russian but starts nothing' );
	}

	public function test_blank_query() {
		$r = $this->resolve( "  \t" );
		$this->assertNull( $r['answer'] );
		$this->assertSame( 0, $r['total'] );
	}

	public function test_post_ids_put_the_answer_first_then_languages_then_videos() {
		$ids = WT_Search_Resolver::post_ids( $this->resolve( 'Finnish' ), array( 'language', 'video' ) );
		$this->assertSame( array( SearchFixture::FINNISH, 16, SearchFixture::JENNI, 504 ), $ids );
	}
}

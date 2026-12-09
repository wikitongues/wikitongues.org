<?php
use WP_Mock\Tools\TestCase;

class DisplayTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		WP_Mock::userFunction( 'esc_attr' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'esc_html' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'esc_url' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'wp_kses_post' )->andReturnArg( 0 );
	}

	public function test_a_collapsed_letter_shows_its_first_paragraph() {
		$html = wt_rights_letter(
			array(
				'html' => '<p>One.</p><p>Two.</p>',
				'name' => 'A. Director',
				'role' => 'Director',
			),
			true
		);

		$this->assertStringStartsWith( '<div class="wt-rights__letter wt_prose"><p>One.</p><details', $html );
		$this->assertStringContainsString( '<summary>Read the full letter</summary><p>Two.</p>', $html );
		$this->assertStringContainsString( '<strong>A. Director</strong><br>Director', $html );
	}

	public function test_a_one_paragraph_letter_has_nothing_to_fold() {
		$html = wt_rights_letter(
			array(
				'html' => '<p>One.</p>',
				'name' => '',
				'role' => '',
			),
			true
		);

		$this->assertSame( '<div class="wt-rights__letter wt_prose"><p>One.</p></div>', $html );
	}

	public function test_links_line_falls_back_to_the_bare_url() {
		$html = wt_rights_links_line(
			array(
				array(
					'url'   => 'https://example.org/a',
					'label' => 'A',
				),
				array(
					'url'   => 'https://www.example.org/b',
					'label' => '',
				),
			)
		);

		$this->assertSame( '<p class="wt-rights__links"><a href="https://example.org/a" rel="noopener">A</a> · <a href="https://www.example.org/b" rel="noopener">example.org/b</a></p>', $html );
		$this->assertSame( '', wt_rights_links_line( array() ) );
	}

	public function test_the_trend_badge_carries_its_value() {
		$this->assertSame( '<span class="wt-rights__trend" data-trend="negative">Negative</span>', wt_rights_trend_badge( 'negative' ) );
		$this->assertSame( '', wt_rights_trend_badge( '' ) );
	}

	/** Plan 2.2, "Release data: nation IDs": the release's list wins, sorted and unique. */
	public function test_region_places_come_from_the_releases_nation_ids() {
		WP_Mock::userFunction( 'get_term_meta' )->with( 7, 'nation_ids', true )->andReturn( '["recB","recA","recB"]' );

		$this->assertSame( array( 'recA', 'recB' ), wt_rights_region_places( 7 ) );
	}

	/** Plan 2.2, "Seven-region world map": regions grouped by release order, numbered 02–08. */
	public function test_the_world_set_groups_places_by_release_order() {
		$set = wt_rights_world_set(
			array(
				2 => array( 'recEurope0000001' ),
				1 => array( 'recAsia000000002', 'recAsia000000001' ),
				3 => array(),
			)
		);

		$this->assertSame( array( 'recAsia000000001', 'recAsia000000002', 'recEurope0000001' ), $set['places'] );
		$this->assertSame( 'world', $set['view'] );
		$this->assertSame(
			array(
				1 => '02',
				2 => '03',
			),
			$set['frame']['labels']
		);
		$this->assertSame( 2, $set['groups']['recEurope0000001'] );
		$this->assertSame( 1, $set['groups']['recAsia000000001'] );
	}

	public function test_no_world_map_with_fewer_than_two_regions_mapped() {
		$this->assertNull(
			wt_rights_world_set(
				array(
					1 => array( 'recAsia000000001' ),
					2 => array(),
				)
			)
		);
		$this->assertNull( wt_rights_world_set( array() ) );
	}

	public function test_world_classes_mark_released_regions_and_the_next_one() {
		$this->assertSame(
			'is-next-1',
			wt_rights_world_classes(
				array(
					1 => 'upcoming',
					2 => 'upcoming',
				)
			)
		);
		$this->assertSame(
			'is-released-1 is-next-2',
			wt_rights_world_classes(
				array(
					2 => 'embargoed',
					1 => 'released',
				)
			)
		);
		$this->assertSame(
			'is-released-1 is-released-2',
			wt_rights_world_classes(
				array(
					1 => 'released',
					2 => 'released',
				)
			)
		);
	}

	/** Plan 2.2, "Region pages before release": a released region points to the next. */
	public function test_the_next_line_names_the_region_and_its_date() {
		$this->assertSame( 'Next release: Europe · March 31, 2027', wt_rights_next_line( 'Europe', '2027-03-31' ) );
		$this->assertSame( 'Next release: Europe', wt_rights_next_line( 'Europe', '' ) );
	}

	public function test_no_territories_without_nation_ids() {
		WP_Mock::userFunction( 'get_term_meta' )->with( 7, 'nation_ids', true )->andReturn( '' );

		$this->assertSame( array(), wt_rights_region_territories( 7 ) );
	}
}

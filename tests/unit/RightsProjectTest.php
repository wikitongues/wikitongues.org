<?php
use WP_Mock\Tools\TestCase;

/**
 * The Language Rights project page's fields and signup button (plan 2.2,
 * "Project page before the announcement"), against the spec's example cases.
 */
class RightsProjectTest extends TestCase {

	public function test_empty_fields_hide_every_block() {
		$page = wt_rights_project_clean( array() );

		$this->assertSame( '', $page['deck'] );
		$this->assertSame( '', $page['signup_label'] );
		$this->assertSame( array(), $page['columns'] );
		$this->assertSame( array(), $page['stats'] );
		$this->assertSame( array(), $page['frames'] );
		$this->assertSame( array(), $page['people'] );
		$this->assertSame( array(), $page['faqs'] );
	}

	public function test_acf_false_and_null_read_as_empty() {
		$page = wt_rights_project_clean(
			array(
				'rights_deck'        => null,
				'rights_why_columns' => false,
				'rights_faqs'        => '',
			)
		);

		$this->assertSame( '', $page['deck'] );
		$this->assertSame( array(), $page['columns'] );
		$this->assertSame( array(), $page['faqs'] );
	}

	public function test_filled_page_keeps_its_copy_trimmed() {
		$page = wt_rights_project_clean(
			array(
				'rights_deck'         => '  The first worldwide assessment. ',
				'rights_signup_label' => 'Be the first to read each region',
				'rights_why_columns'  => array(
					array(
						'label' => 'THE STAKES',
						'title' => '7,000 languages',
						'text'  => 'Around 7,000 languages.',
					),
					array(
						'label' => 'ONLY A LABEL',
						'title' => '',
						'text'  => '',
					),
				),
				'rights_stats'        => array(
					array(
						'value' => '204',
						'label' => 'countries and places assessed',
					),
					array(
						'value' => '7',
						'label' => '',
					),
				),
			)
		);

		$this->assertSame( 'The first worldwide assessment.', $page['deck'] );
		$this->assertSame( 'Be the first to read each region', $page['signup_label'] );
		$this->assertCount( 1, $page['columns'], 'A column with only a label has nothing to say.' );
		$this->assertSame(
			array(
				array(
					'value' => '204',
					'label' => 'countries and places assessed',
				),
			),
			$page['stats']
		);
	}

	public function test_the_contact_sheet_holds_nine_frames_at_most() {
		$frames = array();
		for ( $i = 1; $i <= 11; $i++ ) {
			$frames[] = array(
				'label'  => sprintf( '%02d', $i ),
				'title'  => 'Region',
				'marked' => 1 === $i,
			);
		}

		$page = wt_rights_project_clean( array( 'rights_next_frames' => $frames ) );

		$this->assertCount( 9, $page['frames'] );
		$this->assertTrue( $page['frames'][0]['marked'] );
		$this->assertFalse( $page['frames'][1]['marked'] );
	}

	public function test_people_need_a_name_and_faqs_an_id() {
		$page = wt_rights_project_clean(
			array(
				'rights_people' => array(
					array(
						'photo' => '17',
						'name'  => 'Kristen',
						'role'  => 'Research lead',
					),
					array(
						'photo' => 18,
						'name'  => '',
						'role'  => 'Unnamed',
					),
				),
				'rights_faqs'   => array( 7, '8', 'nope', 0 ),
			)
		);

		$this->assertSame(
			array(
				array(
					'photo' => 17,
					'name'  => 'Kristen',
					'role'  => 'Research lead',
				),
			),
			$page['people']
		);
		$this->assertSame( array( 7, 8 ), $page['faqs'] );
	}

	public function test_the_signup_button_keeps_its_default_label_and_link_style() {
		WP_Mock::userFunction( 'home_url', array( 'return' => 'https://wikitongues.org/#signup' ) );
		WP_Mock::passthruFunction( 'esc_url' );
		WP_Mock::passthruFunction( 'esc_attr' );
		WP_Mock::passthruFunction( 'esc_html' );

		$link = wt_rights_updates_button( 'south-central-asia' );

		$this->assertStringContainsString( 'class="wt-rights__updates"', $link );
		$this->assertStringContainsString( '>Get release updates<', $link );
	}

	public function test_the_project_page_signup_is_a_labelled_button() {
		WP_Mock::userFunction( 'home_url', array( 'return' => 'https://wikitongues.org/#signup' ) );
		WP_Mock::passthruFunction( 'esc_url' );
		WP_Mock::passthruFunction( 'esc_attr' );
		WP_Mock::passthruFunction( 'esc_html' );

		$link = wt_rights_updates_button( 'project', 'Be the first to read each region', true );

		$this->assertStringContainsString( 'class="wt-rights__updates wt-rights__updates--button"', $link );
		$this->assertStringContainsString( 'data-rights-updates="project"', $link );
		$this->assertStringContainsString( '>Be the first to read each region<', $link );
	}
	/** Nine placeholders as typed on 9 December: 01 marked. */
	private function placeholders(): array {
		$frames = array(
			array(
				'label'  => '01 · 10 DEC',
				'title'  => 'Announcement and white paper',
				'marked' => true,
			),
		);
		for ( $n = 2; $n <= 8; $n++ ) {
			$frames[] = array(
				'label'  => sprintf( '%02d', $n ),
				'title'  => 'Region',
				'marked' => false,
			);
		}
		$frames[] = array(
			'label'  => '09',
			'title'  => 'Global report',
			'marked' => false,
		);
		return $frames;
	}

	/** The release on 10 December: announcement past, no region released. */
	private function milestones( array $done = array() ): array {
		$names      = array(
			2 => 'South and Central Asia',
			3 => 'Europe',
			4 => 'Middle East and North Africa',
			5 => 'East and Southern Africa',
			6 => 'East Asia and Pacific',
			7 => 'West and Central Africa',
			8 => 'Americas',
		);
		$milestones = array(
			1 => array(
				'date'  => '2026-12-10',
				'title' => 'Announcement and white paper',
				'done'  => true,
				'url'   => '',
			),
		);
		foreach ( $names as $n => $name ) {
			$milestones[ $n ] = array(
				'date'  => '2027-01-' . sprintf( '%02d', 10 + $n ),
				'title' => $name,
				'done'  => in_array( $n, $done, true ),
				'url'   => in_array( $n, $done, true ) ? 'https://wikitongues.org/language-rights/report/' . $n . '/' : '',
			);
		}
		$milestones[9] = array(
			'date'  => '2027-08-25',
			'title' => 'Global report',
			'done'  => false,
			'url'   => '',
		);
		return $milestones;
	}

	public function test_before_a_release_the_sheet_shows_the_placeholders() {
		$frames = wt_rights_sheet_frames( $this->placeholders(), array() );

		$this->assertCount( 9, $frames );
		$this->assertSame( array( '01 · 10 DEC', 'Announcement and white paper', 'next', '' ), array_values( $frames[0] ) );
		$this->assertSame( 'Region', $frames[1]['title'] );
		$this->assertSame( 'upcoming', $frames[1]['state'] );
	}

	public function test_no_placeholders_and_no_release_means_no_sheet() {
		$this->assertSame( array(), wt_rights_sheet_frames( array(), array() ) );
	}

	public function test_on_announcement_day_the_release_fills_every_frame() {
		$frames = wt_rights_sheet_frames( $this->placeholders(), $this->milestones() );

		$this->assertSame( 'done', $frames[0]['state'] );
		$this->assertSame( array( '02 · 12 JAN 2027', 'South and Central Asia', 'next', '' ), array_values( $frames[1] ) );
		$this->assertSame( 'upcoming', $frames[2]['state'] );
		$this->assertSame( '09 · 25 AUG 2027', $frames[8]['label'] );
	}

	public function test_a_released_region_is_done_and_the_next_moves_on() {
		$frames = wt_rights_sheet_frames( $this->placeholders(), $this->milestones( array( 2 ) ) );

		$this->assertSame( array( 'done', 'done', 'next', 'upcoming' ), array_column( array_slice( $frames, 0, 4 ), 'state' ) );
		$this->assertSame( 'https://wikitongues.org/language-rights/report/2/', $frames[1]['url'], 'A released region links to its page.' );
	}

	public function test_a_milestone_the_release_lacks_keeps_its_placeholder() {
		$milestones = $this->milestones();
		unset( $milestones[1] ); // A release without the announcement date.

		$frames = wt_rights_sheet_frames( $this->placeholders(), $milestones );

		$this->assertSame( '01 · 10 DEC', $frames[0]['label'] );
		$this->assertSame( 'upcoming', $frames[0]['state'], 'With release data, the placeholder flag no longer marks.' );
		$this->assertSame( 'next', $frames[1]['state'] );
	}
}

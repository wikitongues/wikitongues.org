<?php
use WP_Mock\Tools\TestCase;

/**
 * The Language Rights project page's fields and signup button (plan 2.2, "Project page before the announcement"), against the
 * spec's example cases.
 */
class RightsProjectTest extends TestCase {

	public function test_empty_fields_hide_every_block() {
		$page = wt_rights_project_clean( array() );

		foreach ( array_keys( WT_RIGHTS_PROJECT_TEXT ) as $key ) {
			$this->assertSame( '', $page[ $key ], $key );
		}
	}

	public function test_acf_false_and_null_read_as_empty() {
		$page = wt_rights_project_clean(
			array(
				'rights_deck'       => null,
				'rights_paper_text' => false,
				'rights_why_kicker' => array( 'not text' ),
			)
		);

		$this->assertSame( '', $page['deck'] );
		$this->assertSame( '', $page['paper_text'] );
		$this->assertSame( '', $page['why_kicker'] );
	}

	public function test_filled_page_keeps_its_copy_trimmed() {
		$page = wt_rights_project_clean(
			array(
				'rights_why_heading'      => ' Language rights shape daily life. ',
				'rights_schedule_heading' => 'Seven regional releases. One global report.',
			)
		);

		$this->assertSame( 'Language rights shape daily life.', $page['why_heading'] );
		$this->assertSame( 'Seven regional releases. One global report.', $page['schedule_heading'] );
	}

	public function test_the_white_paper_pdf_is_an_attachment_id() {
		$page = wt_rights_project_clean( array( 'rights_paper_file' => 412 ) );

		$this->assertSame( '412', $page['paper_file'] );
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

	/** Prototype B layered: the hero kicker moves from the announcement to the next region. */
	public function test_kicker_before_any_release() {
		$this->assertSame( 'Wikitongues · First edition', wt_rights_project_kicker( '', '2026-12-09', '', '', '' ) );
	}

	public function test_kicker_names_the_announcement_through_its_day() {
		$this->assertSame( 'Project announcement · December 10, 2026', wt_rights_project_kicker( '2026-12-10', '2026-12-09', 'South and Central Asia', '2027-02-19', '2027-08-25' ) );
		$this->assertSame( 'Project announcement · December 10, 2026', wt_rights_project_kicker( '2026-12-10', '2026-12-10', 'South and Central Asia', '2027-02-19', '2027-08-25' ) );
	}

	public function test_kicker_names_the_next_region_after_the_announcement() {
		$this->assertSame( 'Next release · South and Central Asia · February 19, 2027', wt_rights_project_kicker( '2026-12-10', '2026-12-11', 'South and Central Asia', '2027-02-19', '2027-08-25' ) );
		$this->assertSame( 'Next release · Europe', wt_rights_project_kicker( '2026-12-10', '2027-02-20', 'Europe', '', '' ) );
	}

	public function test_kicker_names_the_complete_edition_once_all_are_released() {
		$this->assertSame( 'Complete edition · August 25, 2027', wt_rights_project_kicker( '2026-12-10', '2027-08-05', '', '', '2027-08-25' ) );
	}

	public function test_next_region_is_the_first_not_released() {
		$this->assertSame( 0, wt_rights_next_index( array( 'upcoming', 'upcoming' ) ) );
		$this->assertSame( 1, wt_rights_next_index( array( 'released', 'upcoming', 'upcoming' ) ) );
	}

	public function test_an_embargoed_region_is_still_next() {
		$this->assertSame( 0, wt_rights_next_index( array( 'embargoed', 'upcoming' ) ) );
	}

	public function test_no_next_region_once_all_are_released() {
		$this->assertNull( wt_rights_next_index( array( 'released', 'released' ) ) );
		$this->assertNull( wt_rights_next_index( array() ) );
	}

	public function test_paper_lead_is_the_first_two_paragraphs() {
		$split = wt_rights_paper_split( "<p>One.</p>\n<p>Two.</p>\n<p>Three.</p>\n<h3>Method</h3>" );
		$this->assertSame( "<p>One.</p>\n<p>Two.</p>", $split['lead'] );
		$this->assertSame( "<p>Three.</p>\n<h3>Method</h3>", $split['rest'] );
	}

	public function test_paper_lead_stops_at_a_heading() {
		$split = wt_rights_paper_split( "<p class=\"x\">One.</p>\n<h3>Method</h3>\n<p>Two.</p>" );
		$this->assertSame( '<p class="x">One.</p>', $split['lead'] );
		$this->assertSame( "<h3>Method</h3>\n<p>Two.</p>", $split['rest'] );
	}

	public function test_paper_opening_with_a_heading_has_no_lead() {
		$split = wt_rights_paper_split( '<h3>Method</h3><p>One.</p>' );
		$this->assertSame( '', $split['lead'] );
		$this->assertSame( '<h3>Method</h3><p>One.</p>', $split['rest'] );
	}

	public function test_short_paper_is_all_lead() {
		$this->assertSame(
			array(
				'lead' => "<p>One.</p>\n<p>Two\nlines.</p>",
				'rest' => '',
			),
			wt_rights_paper_split( "<p>One.</p><p>Two\nlines.</p>" )
		);
		$this->assertSame(
			array(
				'lead' => '',
				'rest' => '',
			),
			wt_rights_paper_split( '' )
		);
	}
}

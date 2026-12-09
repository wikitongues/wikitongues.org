<?php
use WP_Mock\Tools\TestCase;

/**
 * The Language Rights project page's fields, white paper gate and signup
 * button (plan 2.2, "Project page before the announcement"), against the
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

	public function test_the_white_paper_waits_for_the_announcement_date() {
		$this->assertFalse( wt_rights_paper_is_out( '', '2026-12-10' ), 'No release, no paper.' );
		$this->assertFalse( wt_rights_paper_is_out( '2026-12-10', '2026-12-09' ), 'The day before.' );
		$this->assertTrue( wt_rights_paper_is_out( '2026-12-10', '2026-12-10' ), 'Announcement day.' );
		$this->assertTrue( wt_rights_paper_is_out( '2026-12-10', '2027-02-19' ) );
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
}

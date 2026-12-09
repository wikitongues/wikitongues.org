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
}

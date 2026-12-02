<?php
use WP_Mock\Tools\TestCase;

/**
 * Site banner selection (plan 1.4), tested against the spec's example cases.
 */
class SiteBannerTest extends TestCase {

	private const HOME = 'https://wikitongues.org/';

	public function setUp(): void {
		parent::setUp();
		WP_Mock::userFunction(
			'wp_parse_url',
			array(
				'return' => function ( $url, $component = -1 ) {
					return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
				},
			)
		);
	}

	private function giving_tuesday( array $overrides = array() ): array {
		return array_merge(
			array(
				'banner_id' => 'giving-tuesday-2026',
				'message'   => 'Gifts are matched today, Giving Tuesday.',
				'cta_label' => 'Give today',
				'cta_type'  => 'form',
				'cta_url'   => '',
				'cta_form'  => 'FUNTESTCODE',
				'enabled'   => true,
				'start'     => '2026-12-01 00:00:00',
				'end'       => '2026-12-01 23:59:00',
			),
			$overrides
		);
	}

	private function rights_launch( array $overrides = array() ): array {
		return array_merge(
			array(
				'banner_id' => 'language-rights-launch',
				'message'   => 'The Language Rights report is here.',
				'cta_label' => 'Read it',
				'cta_type'  => 'link',
				'cta_url'   => 'https://wikitongues.org/language-rights/',
				'cta_form'  => '',
				'enabled'   => true,
				'start'     => '2026-12-10 00:00:00',
				'end'       => '2026-12-24 23:59:00',
			),
			$overrides
		);
	}

	private function eastern( string $time ): DateTimeImmutable {
		return new DateTimeImmutable( $time, new DateTimeZone( 'America/New_York' ) );
	}

	private function pick( array $rows, DateTimeImmutable $now, string $path = '/languages/yoruba/', string $home = self::HOME ): ?array {
		return wt_site_banner_pick( $rows, $now, $path, $home );
	}

	// Example case: Giving Tuesday.

	public function test_giving_tuesday_shows_at_midnight_eastern() {
		$banner = $this->pick( array( $this->giving_tuesday() ), $this->eastern( '2026-12-01 00:00:00' ) );
		$this->assertSame( 'giving-tuesday-2026', $banner['banner_id'] ?? null );
	}

	public function test_midnight_eastern_is_five_utc() {
		$rows = array( $this->giving_tuesday() );
		$this->assertNull( $this->pick( $rows, new DateTimeImmutable( '2026-12-01 04:59:59', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertNotNull( $this->pick( $rows, new DateTimeImmutable( '2026-12-01 05:00:00', new DateTimeZone( 'UTC' ) ) ) );
	}

	public function test_giving_tuesday_is_gone_at_its_end() {
		$rows = array( $this->giving_tuesday() );
		$this->assertNotNull( $this->pick( $rows, $this->eastern( '2026-12-01 23:58:59' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 23:59:00' ) ) );
	}

	public function test_giving_tuesday_not_before_its_start() {
		$this->assertNull( $this->pick( array( $this->giving_tuesday() ), $this->eastern( '2026-11-30 23:59:59' ) ) );
	}

	public function test_donation_form_banner_is_hidden_on_donate() {
		$this->assertNull( $this->pick( array( $this->giving_tuesday() ), $this->eastern( '2026-12-01 12:00:00' ), '/donate/' ) );
		$this->assertNull( $this->pick( array( $this->giving_tuesday() ), $this->eastern( '2026-12-01 12:00:00' ), '/donate' ) );
	}

	public function test_donation_form_href_opens_the_campaign() {
		$this->assertSame( '?form=FUNTESTCODE', wt_site_banner_href( $this->giving_tuesday() ) );
	}

	// Example case: no campaign code.

	public function test_donation_form_without_code_never_shows() {
		$rows = array( $this->giving_tuesday( array( 'cta_form' => '' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	// Example case: Rights announcement.

	public function test_rights_banner_shows_elsewhere() {
		$this->assertNotNull( $this->pick( array( $this->rights_launch() ), $this->eastern( '2026-12-10 09:00:00' ), '/' ) );
	}

	public function test_rights_banner_is_hidden_on_its_target() {
		$this->assertNull( $this->pick( array( $this->rights_launch() ), $this->eastern( '2026-12-10 09:00:00' ), '/language-rights/' ) );
	}

	public function test_relative_link_target_is_hidden_too() {
		$rows = array( $this->rights_launch( array( 'cta_url' => '/language-rights' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-10 09:00:00' ), '/language-rights/' ) );
	}

	public function test_target_under_a_subdirectory_home() {
		$home = 'http://localhost:8888/wikitongues/';
		$rows = array( $this->rights_launch( array( 'cta_url' => 'http://localhost:8888/wikitongues/language-rights/' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-10 09:00:00' ), '/language-rights/', $home ) );
		$this->assertNotNull( $this->pick( $rows, $this->eastern( '2026-12-10 09:00:00' ), '/', $home ) );
	}

	public function test_off_site_link_is_never_a_target() {
		$this->assertSame( '', wt_site_banner_target_path( $this->rights_launch( array( 'cta_url' => 'https://example.org/language-rights/' ) ), self::HOME ) );
	}

	// Example case: overlap.

	public function test_first_live_banner_in_list_order_wins() {
		$year_end  = $this->rights_launch(
			array(
				'banner_id' => 'year-end-2026',
				'start'     => '2026-12-26 00:00:00',
				'end'       => '2027-01-01 00:00:00',
			)
		);
		$evergreen = $this->rights_launch(
			array(
				'banner_id' => 'evergreen',
				'start'     => '',
				'end'       => '',
			)
		);
		$rows      = array( $year_end, $evergreen );
		$this->assertSame( 'year-end-2026', $this->pick( $rows, $this->eastern( '2026-12-28 12:00:00' ) )['banner_id'] );
		$this->assertSame( 'evergreen', $this->pick( $rows, $this->eastern( '2027-01-01 00:00:00' ) )['banner_id'] );
	}

	// Example case: emergency off.

	public function test_off_always_wins() {
		$rows = array( $this->giving_tuesday( array( 'enabled' => false ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 14:00:00' ) ) );
	}

	// Example case: nothing live.

	public function test_empty_list_shows_nothing() {
		$this->assertNull( $this->pick( array(), $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	public function test_open_window_is_live_while_on() {
		$rows = array(
			$this->rights_launch(
				array(
					'start' => '',
					'end'   => '',
				)
			),
		);
		$this->assertNotNull( $this->pick( $rows, $this->eastern( '2030-01-01 00:00:00' ) ) );
	}

	public function test_blank_message_never_shows() {
		$rows = array( $this->rights_launch( array( 'message' => '  ' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-12 09:00:00' ) ) );
	}

	// Templates (plan 1.5): every banner follows the same rules.

	private function year_end_appeal( array $overrides = array() ): array {
		return $this->rights_launch(
			array_merge(
				array(
					'banner_id' => 'year-end-appeal-2026',
					'template'  => 'appeal',
					'message'   => 'Wikitongues runs on small gifts.',
					'body'      => "Nine in ten languages have no recording.\n\nA gift this month records one.",
				),
				$overrides
			)
		);
	}

	public function test_a_row_saved_before_templates_is_a_strip() {
		$this->assertSame( 'strip', wt_site_banner_template( $this->giving_tuesday() ) );
		$this->assertSame( 'strip', wt_site_banner_template( $this->giving_tuesday( array( 'template' => 'something-else' ) ) ) );
		$this->assertSame( 'appeal', wt_site_banner_template( $this->year_end_appeal() ) );
	}

	public function test_a_live_appeal_shows_like_any_banner() {
		$banner = $this->pick( array( $this->year_end_appeal() ), $this->eastern( '2026-12-12 09:00:00' ) );
		$this->assertSame( 'year-end-appeal-2026', $banner['banner_id'] ?? null );
	}

	public function test_an_appeal_above_a_live_strip_wins_and_only_one_shows() {
		$rows   = array( $this->year_end_appeal(), $this->rights_launch() );
		$banner = $this->pick( $rows, $this->eastern( '2026-12-12 09:00:00' ) );
		$this->assertSame( 'year-end-appeal-2026', $banner['banner_id'] ?? null );
	}

	public function test_an_appeal_without_a_body_never_shows() {
		$rows = array( $this->year_end_appeal( array( 'body' => " \n " ) ), $this->rights_launch() );
		$this->assertSame( 'language-rights-launch', $this->pick( $rows, $this->eastern( '2026-12-12 09:00:00' ) )['banner_id'] ?? null, 'The next live banner shows instead.' );
		$this->assertTrue( wt_site_banner_is_complete( $this->giving_tuesday( array( 'body' => '' ) ) ), 'A strip needs no body.' );
	}

	public function test_an_appeal_is_hidden_on_its_target_page_and_outside_its_window() {
		$appeal = $this->year_end_appeal();
		$this->assertNull( $this->pick( array( $appeal ), $this->eastern( '2026-12-12 09:00:00' ), '/language-rights/' ) );
		$this->assertNull( $this->pick( array( $appeal ), $this->eastern( '2026-12-25 09:00:00' ) ) );
		$this->assertNull( $this->pick( array( $this->year_end_appeal( array( 'enabled' => false ) ) ), $this->eastern( '2026-12-12 09:00:00' ) ) );
	}

	public function test_an_appeal_body_splits_into_paragraphs_on_blank_lines() {
		$this->assertSame(
			array( 'Nine in ten languages have no recording.', "A gift this month\nrecords one." ),
			wt_site_banner_paragraphs( "  Nine in ten languages have no recording.\r\n\r\n \n\nA gift this month\nrecords one.\n\n" )
		);
		$this->assertSame( array(), wt_site_banner_paragraphs( " \n\n " ) );
	}

	// Unreadable dates fail closed.

	public function test_unreadable_start_hides_the_banner() {
		$rows = array( $this->giving_tuesday( array( 'start' => '1 Dec 2026 12:00 am' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	public function test_unreadable_end_hides_the_banner() {
		$rows = array( $this->giving_tuesday( array( 'end' => 'tomorrow' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	public function test_overflowed_date_hides_the_banner() {
		$rows = array( $this->giving_tuesday( array( 'start' => '2026-11-31 00:00:00' ) ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	public function test_null_bounds_are_open() {
		$rows = array(
			$this->rights_launch(
				array(
					'start' => null,
					'end'   => null,
				)
			),
		);
		$this->assertNotNull( $this->pick( $rows, $this->eastern( '2026-12-12 09:00:00' ) ) );
	}

	// The current page, from the request.

	public function test_request_path_drops_the_query_string() {
		$this->assertSame( '/donate/', wt_site_banner_site_path( '/donate/?form=FUNTESTCODE&utm_source=x', self::HOME ) );
	}

	public function test_request_path_strips_a_subdirectory_home() {
		$home = 'http://localhost:8888/wikitongues/';
		$this->assertSame( '/language-rights/', wt_site_banner_site_path( '/wikitongues/language-rights', $home ) );
		$this->assertSame( '/', wt_site_banner_site_path( '/wikitongues/', $home ) );
	}

	public function test_request_path_for_the_home_page() {
		$this->assertSame( '/', wt_site_banner_site_path( '/', self::HOME ) );
		$this->assertSame( '/', wt_site_banner_site_path( '/?s=yoruba', self::HOME ) );
	}

	public function test_request_path_is_case_and_slash_insensitive() {
		$this->assertSame( '/donate/', wt_site_banner_site_path( '/Donate', self::HOME ) );
	}

	// FundraiseUp campaign keys.

	public function test_element_code_from_a_donorsupport_link_never_shows() {
		$rows = array( $this->giving_tuesday( array( 'cta_form' => 'XTRAFEBU' ) ) );
		$this->assertSame( '', wt_site_banner_href( $rows[0] ) );
		$this->assertNull( $this->pick( $rows, $this->eastern( '2026-12-01 12:00:00' ) ) );
	}

	public function test_campaign_key_is_found_in_a_pasted_url() {
		$this->assertSame( 'FUNFLYUUBYT', wt_site_banner_campaign_key( 'https://wikitongues.org/?form=FUNFLYUUBYT' ) );
		$this->assertSame( 'FUNFLYUUBYT', wt_site_banner_campaign_key( ' funflyuubyt ' ) );
		$this->assertSame( '', wt_site_banner_campaign_key( 'https://wikitongues.donorsupport.co/-/XTRAFEBU' ) );
	}

	public function test_campaign_validation_explains_an_element_code() {
		$this->assertTrue( wt_site_banner_validate_campaign( true, 'FUNFLYUUBYT' ) );
		$this->assertStringContainsString( 'donorsupport.co', wt_site_banner_validate_campaign( true, 'XTRAFEBU' ) );
		$this->assertStringContainsString( 'starts with FUN', wt_site_banner_validate_campaign( true, 'general fund' ) );
	}

	public function test_campaign_is_saved_as_the_bare_key() {
		$this->assertSame( 'FUNFLYUUBYT', wt_site_banner_save_campaign( '?form=funflyuubyt' ) );
	}

	// Display: lead-in and dismiss.

	public function test_text_before_the_first_colon_is_the_lead_in() {
		$parts = wt_site_banner_message_parts( 'Giving Tuesday: 9 in 10 languages still have no voice in our archive.' );
		$this->assertSame( 'Giving Tuesday:', $parts['lead'] );
		$this->assertSame( ' 9 in 10 languages still have no voice in our archive.', $parts['rest'] );
	}

	public function test_no_lead_in_without_an_early_colon() {
		$this->assertSame( '', wt_site_banner_message_parts( 'Read the Language Rights report.' )['lead'] );
		$this->assertSame( '', wt_site_banner_message_parts( 'A very long opening sentence that runs well past forty characters: then more' )['lead'] );
		$this->assertSame( '', wt_site_banner_message_parts( 'Ends with a colon:' )['lead'] );
	}

	public function test_dismiss_check_looks_for_this_banner_id() {
		WP_Mock::userFunction(
			'wp_json_encode',
			array(
				'return' => function ( $value ) {
					return json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
				},
			)
		);
		$script = wt_site_banner_dismiss_check( 'giving-tuesday-2026' );
		$this->assertStringContainsString( 'indexOf("giving-tuesday-2026")', $script );
		$this->assertStringContainsString( 'wt_site_banner_dismissed', $script );
		$this->assertStringContainsString( 'sessionStorage', $script, 'A dismissal lasts one visit, not forever.' );
		$this->assertStringNotContainsString( 'localStorage', $script );
		$this->assertStringContainsString( 'catch(e)', $script );
	}

	// Admin validation.

	public function test_end_before_start_is_refused() {
		$_POST['acf'] = array( 'field_wt_site_banner_rows' => array( 'row-0' => array( 'field_wt_site_banner_start' => '2026-12-01 00:00:00' ) ) );
		WP_Mock::passthruFunction( 'wp_unslash' );
		WP_Mock::passthruFunction( 'sanitize_text_field' );
		$input = 'acf[field_wt_site_banner_rows][row-0][field_wt_site_banner_end]';
		$this->assertIsString( wt_site_banner_validate_end( true, '2026-11-30 23:00:00', array(), $input ) );
		$this->assertTrue( wt_site_banner_validate_end( true, '2026-12-01 23:59:00', array(), $input ) );
		unset( $_POST['acf'] );
	}

	public function test_banner_id_must_be_a_slug() {
		$this->assertTrue( wt_site_banner_validate_id( true, 'giving-tuesday-2026' ) );
		$this->assertIsString( wt_site_banner_validate_id( true, 'Giving Tuesday' ) );
		$this->assertIsString( wt_site_banner_validate_id( true, 'giving--tuesday' ) );
	}

	public function test_banner_ids_must_be_unique() {
		$_POST['acf'] = array(
			'field_wt_site_banner_rows' => array(
				'row-0'         => array( 'field_wt_site_banner_id' => 'giving-tuesday-2026' ),
				'row-1'         => array( 'field_wt_site_banner_id' => 'giving-tuesday-2026' ),
				'row-2'         => array( 'field_wt_site_banner_id' => 'language-rights-launch' ),
				'acfcloneindex' => array( 'field_wt_site_banner_id' => 'giving-tuesday-2026' ),
			),
		);
		WP_Mock::passthruFunction( 'wp_unslash' );
		$this->assertIsString( wt_site_banner_validate_id( true, 'giving-tuesday-2026' ) );
		$this->assertTrue( wt_site_banner_validate_id( true, 'language-rights-launch' ) );
		unset( $_POST['acf'] );
	}

	public function test_id_count_ignores_the_template_row() {
		$rows = array(
			'row-0'         => array( 'field_wt_site_banner_id' => 'a' ),
			'acfcloneindex' => array( 'field_wt_site_banner_id' => 'a' ),
		);
		$this->assertSame( 1, wt_site_banner_id_count( $rows, 'a' ) );
		$this->assertSame( 0, wt_site_banner_id_count( 'not rows', 'a' ) );
	}

	public function test_banner_field_help_moves_into_a_tip() {
		$field = wt_site_banner_tip_field(
			array(
				'key'          => 'field_wt_site_banner_message',
				'instructions' => 'One line of plain text, up to 100 characters.',
			)
		);
		$this->assertSame( '', $field['instructions'] );
		$this->assertSame( 'One line of plain text, up to 100 characters.', $field['wt_tip'] );
	}

	public function test_other_fields_keep_their_help() {
		$field = array(
			'key'          => 'field_5f3a',
			'instructions' => 'Leave me alone.',
		);
		$this->assertSame( $field, wt_site_banner_tip_field( $field ) );
	}

	public function test_tip_button_is_added_to_the_label() {
		WP_Mock::passthruFunction( 'wp_strip_all_tags' );
		WP_Mock::passthruFunction( 'esc_attr' );
		$label = wt_site_banner_tip_label( 'Message', array( 'wt_tip' => 'Up to 100 characters.' ) );
		$this->assertStringContainsString( '<button type="button" class="acf-js-tooltip wt-sb-tip" title="Up to 100 characters."', $label );
		$this->assertSame( 'Message', wt_site_banner_tip_label( 'Message', array( 'wt_tip' => 'x' ), 'admin' ) );
		$this->assertSame( 'Message', wt_site_banner_tip_label( 'Message', array() ) );
	}
}

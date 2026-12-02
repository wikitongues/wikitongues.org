<?php
use PHPUnit\Framework\TestCase;
use WT\Rights\Release_Status;

class ReleasesAdminTest extends TestCase {

	private function entry( string $to ): array {
		return array(
			'at'   => '2027-02-19T09:00:00+00:00',
			'by'   => 'frederico',
			'from' => 'embargoed',
			'to'   => $to,
		);
	}

	public function test_the_log_puts_the_newest_change_first_and_keeps_a_limit() {
		$log = Release_Status::log( array( $this->entry( 'embargoed' ) ), $this->entry( 'released' ) );
		$this->assertSame( 'released', $log[0]['to'] );
		$this->assertCount( 2, $log );

		$full = array_fill( 0, 20, $this->entry( 'embargoed' ) );
		$log  = Release_Status::log( $full, $this->entry( 'released' ) );
		$this->assertCount( 20, $log );
		$this->assertSame( 'released', $log[0]['to'] );
	}

	public function test_each_change_says_what_it_does_before_it_runs() {
		$this->assertStringContainsString( '13 reports are made public and indexed', wt_rights_status_confirmation( 'Testland Region', Release_Status::RELEASED, 13 ) );
		$this->assertStringContainsString( 'Press accounts and admins can read its 13 reports', wt_rights_status_confirmation( 'Testland Region', Release_Status::EMBARGOED, 13 ) );
		$this->assertStringContainsString( 'PDFs are deleted from the server', wt_rights_status_confirmation( 'Testland Region', Release_Status::UPCOMING, 1 ) );
		$this->assertStringContainsString( 'Its 1 report is hidden', wt_rights_status_confirmation( 'Testland Region', Release_Status::UPCOMING, 1 ) );
	}

	public function test_buttons_name_the_move() {
		$this->assertSame( 'Release', wt_rights_status_action( Release_Status::RELEASED ) );
		$this->assertSame( 'Embargo', wt_rights_status_action( Release_Status::EMBARGOED ) );
		$this->assertSame( 'Back to upcoming', wt_rights_status_action( Release_Status::UPCOMING ) );
	}

	public function test_the_screen_names_who_stages_pdfs() {
		$this->assertSame( 'Frederico', wt_rights_release_contact() );
	}

	public function test_the_menu_puts_releases_then_regions_then_reports() {
		$menu  = array(
			5  => array( 'Reports', 'edit_rights_reports', 'edit.php?post_type=rights_reports' ),
			15 => array( 'Regions', 'edit_rights_reports', 'edit-tags.php?taxonomy=rights_region&amp;post_type=rights_reports' ),
			16 => array( 'Something else', 'manage_options', 'other' ),
			17 => array( 'Releases', 'manage_options', 'wt-rights-releases' ),
		);
		$slugs = array_column( wt_rights_sort_submenu( $menu ), 2 );
		$this->assertSame( array( 'wt-rights-releases', 'edit-tags.php?taxonomy=rights_region&amp;post_type=rights_reports', 'edit.php?post_type=rights_reports', 'other' ), $slugs );
	}

	public function test_a_report_links_to_its_doc_and_airtable_record() {
		$this->assertSame( 'https://docs.google.com/document/d/1AbC_d-9/edit', wt_rights_doc_url( '1AbC_d-9' ) );
		$this->assertSame( '', wt_rights_doc_url( '' ) );

		$base = wt_rights_airtable_link_base();
		$this->assertSame( 'appNepprRJAcVGnsL', $base['base'], 'Links open the production base, where real releases come from.' );
		$this->assertSame( 'https://airtable.com/appNepprRJAcVGnsL/' . $base['reports'] . '/recAbc123', wt_rights_airtable_url( $base['reports'], 'recAbc123' ) );
		$this->assertSame( 'https://airtable.com/appNepprRJAcVGnsL/' . $base['reports'], wt_rights_airtable_url( $base['reports'] ) );
		$this->assertSame( '', wt_rights_airtable_url( $base['reports'], 'not a record' ) );
	}

	public function test_sources_are_read_from_what_the_import_stored() {
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'return' => function ( $id, $key ) {
					return array(
						'_rights_report'      => '{"doc_id":"1AbC","record_id":"recX1"}',
						'_airtable_record_id' => 'recX1',
					)[ $key ] ?? '';
				},
			)
		);
		$sources = wt_rights_report_sources( 7 );
		$this->assertSame( 'https://docs.google.com/document/d/1AbC/edit', $sources['doc'] );
		$this->assertStringEndsWith( '/recX1', $sources['airtable'] );
	}
}

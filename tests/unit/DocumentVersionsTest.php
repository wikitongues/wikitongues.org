<?php
/**
 * Document versions: semver, editions, sorting and the migration plan.
 * Spec: plan.md, "White paper as a document version".
 */

use WP_Mock\Tools\TestCase;

class DocumentVersionsTest extends TestCase {

	// -------------------------------------------------------------------------
	// wt_semver_normalize() / wt_semver_edition()
	// -------------------------------------------------------------------------

	public function test_whole_numbers_read_as_minor_zero(): void {
		$this->assertSame( '2.0', wt_semver_normalize( '2' ) );
		$this->assertSame( '2.0', wt_semver_normalize( 2 ) );
		$this->assertSame( '2.1', wt_semver_normalize( ' 2.1 ' ) );
		$this->assertSame( '1.10', wt_semver_normalize( '01.10' ) );
	}

	public function test_anything_else_is_not_a_version(): void {
		$this->assertNull( wt_semver_normalize( 'v2' ) );
		$this->assertNull( wt_semver_normalize( '2.1.3' ) );
		$this->assertNull( wt_semver_normalize( '' ) );
		$this->assertNull( wt_semver_normalize( null ) );
		$this->assertNull( wt_semver_normalize( 2.5 ) );
	}

	public function test_edition_is_the_major_number(): void {
		$this->assertSame( 2, wt_semver_edition( '2.1' ) );
		$this->assertSame( 1, wt_semver_edition( '1' ) );
		$this->assertSame( 0, wt_semver_edition( 'draft' ) );
	}

	// -------------------------------------------------------------------------
	// wt_document_version_error() — rule 2a
	// -------------------------------------------------------------------------

	public function test_a_first_version_may_start_at_any_edition(): void {
		// Earlier editions aren't online: the toolkit's first version here is 2.0.
		$this->assertNull( wt_document_version_error( '1.0', array() ) );
		$this->assertNull( wt_document_version_error( '2.0', array() ) );
	}

	public function test_a_version_joins_an_edition_or_opens_the_next(): void {
		// Spanish 1.0 joins English's edition 1; Spanish 2.0 opens edition 2.
		$this->assertNull( wt_document_version_error( '1.0', array( 1 ) ) );
		$this->assertNull( wt_document_version_error( '1.1', array( 1 ) ) );
		$this->assertNull( wt_document_version_error( '2.0', array( 1 ) ) );
		$this->assertSame(
			'This document has edition 1. Use one of those, or 2 for a new edition.',
			wt_document_version_error( '3.0', array( 1 ) )
		);
	}

	public function test_a_saved_version_keeps_its_own_edition(): void {
		// The toolkit's only version, 2.0, re-saved: no other version has an edition.
		$this->assertNull( wt_document_version_error( '2.0', array(), 2 ) );
		$this->assertNull( wt_document_version_error( '2.1', array(), 2 ) );
		// English 3.0 re-saved beside Spanish 1.0 (a gap from before the rule).
		$this->assertNull( wt_document_version_error( '3.0', array( 1 ), 3 ) );
		$this->assertNull( wt_document_version_error( '4.0', array( 1 ), 3 ) );
		$this->assertNotNull( wt_document_version_error( '5.0', array( 1 ), 3 ) );
	}

	public function test_malformed_and_zero_editions_are_refused(): void {
		$this->assertNotNull( wt_document_version_error( 'two', array( 1 ) ) );
		$this->assertNotNull( wt_document_version_error( '0.1', array() ) );
		$this->assertNotNull( wt_document_version_error( '2.0.1', array() ) );
	}

	// -------------------------------------------------------------------------
	// wt_document_versions_sort() — rule 4
	// -------------------------------------------------------------------------

	// -------------------------------------------------------------------------
	// wt_document_version_files()
	// -------------------------------------------------------------------------

	public function test_files_come_from_the_repeater_in_the_editors_order(): void {
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'files', 7 ),
				'return' => array(
					array(
						'format' => 'Letter',
						'file'   => array( 'url' => 'https://example.com/letter.pdf' ),
					),
					array(
						'format' => 'A4',
						'file'   => 'https://example.com/a4.pdf',
					),
					array(
						'format' => 'Mobile',
						'file'   => '',
					),
				),
			)
		);

		$this->assertSame(
			array(
				array(
					'format' => 'Letter',
					'url'    => 'https://example.com/letter.pdf',
				),
				array(
					'format' => 'A4',
					'url'    => 'https://example.com/a4.pdf',
				),
			),
			wt_document_version_files( 7 )
		);
	}

	public function test_a_version_not_yet_migrated_reads_its_old_file(): void {
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'files', 7 ),
				'return' => false,
			)
		);
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 7, 'file', true ),
				'return' => '123',
			)
		);
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 7, 'format', true ),
				'return' => 'A4',
			)
		);
		WP_Mock::userFunction(
			'wp_get_attachment_url',
			array(
				'args'   => array( 123 ),
				'return' => 'https://example.com/uploads/old.pdf',
			)
		);

		$this->assertSame(
			array(
				array(
					'format' => 'A4',
					'url'    => 'https://example.com/uploads/old.pdf',
				),
			),
			wt_document_version_files( 7 )
		);
	}

	public function test_a_version_with_no_file_has_no_files(): void {
		WP_Mock::userFunction( 'get_field', array( 'return' => false ) );
		WP_Mock::userFunction( 'get_post_meta', array( 'return' => '' ) );

		$this->assertSame( array(), wt_document_version_files( 7 ) );
	}

	public function test_sorts_by_semver_not_by_string(): void {
		$rows = wt_document_versions_sort(
			array(
				array(
					'version' => '1.2',
					'lang'    => 'English',
				),
				array(
					'version' => '1.10',
					'lang'    => 'English',
				),
				array(
					'version' => '2.0',
					'lang'    => 'Español',
				),
				array(
					'version' => '2.0',
					'lang'    => 'English',
				),
			)
		);
		$this->assertSame(
			array( '2.0 English', '2.0 Español', '1.10 English', '1.2 English' ),
			array_map(
				function ( $r ) {
					return $r['version'] . ' ' . $r['lang'];
				},
				$rows
			)
		);
	}

	// -------------------------------------------------------------------------
	// wt_document_versions_migration_plan() — rule 7
	// -------------------------------------------------------------------------

	/** The Language Sustainability Toolkit: English 2, one post per format. */
	private function toolkit(): array {
		return array(
			$this->version( 17299, 'Mobile', 12003 ),
			$this->version( 17297, 'A4', 12001 ),
			$this->version( 17298, 'Letter', 12002 ),
		);
	}

	private function version( int $id, string $format, int $file, array $overrides = array() ): array {
		return array_merge(
			array(
				'id'        => $id,
				'parent'    => 17296,
				'language'  => 3072,
				'version'   => '2',
				'format'    => $format,
				'file'      => $file,
				'has_files' => false,
				'policy'    => '',
			),
			$overrides
		);
	}

	public function test_per_format_posts_merge_into_the_lowest_id(): void {
		$plan = wt_document_versions_migration_plan( $this->toolkit(), array( 17296 => 17298 ) );

		$this->assertSame( array( 17297 ), array_keys( $plan['merge'] ) );
		$this->assertSame( array( 17298, 17299 ), $plan['merge'][17297]['absorb'] );
		$this->assertSame(
			array( 'A4', 'Letter', 'Mobile' ),
			array_column( $plan['merge'][17297]['files'], 'format' )
		);
		$this->assertSame( array( 12001, 12002, 12003 ), array_column( $plan['merge'][17297]['files'], 'file' ) );
		$this->assertSame( array( 17297 => '2.0' ), $plan['renumber'], 'merged-away posts are not renumbered' );
		$this->assertSame( array( 17296 => 17297 ), $plan['repoint'] );
		$this->assertSame( array(), $plan['conflicts'] );
	}

	public function test_a_single_post_moves_its_file_into_files(): void {
		$plan = wt_document_versions_migration_plan(
			array(
				$this->version(
					21001,
					'A4',
					21002,
					array(
						'parent'  => 21000,
						'version' => '1',
					)
				),
			),
			array( 21000 => 21001 )
		);
		$this->assertSame( array( 'A4' ), array_column( $plan['merge'][21001]['files'], 'format' ) );
		$this->assertSame( array(), $plan['merge'][21001]['absorb'] );
		$this->assertSame( array( 21001 => '1.0' ), $plan['renumber'] );
		$this->assertSame( array(), $plan['repoint'] );
	}

	public function test_a_second_run_changes_nothing(): void {
		// After the first run: 17297 has files and 2.0; 17298 and 17299 are trashed (not passed in).
		$plan = wt_document_versions_migration_plan(
			array(
				$this->version(
					17297,
					'A4',
					12001,
					array(
						'version'   => '2.0',
						'has_files' => true,
					)
				),
			),
			array( 17296 => 17297 )
		);
		$this->assertSame( array(), $plan['renumber'] );
		$this->assertSame( array(), $plan['merge'] );
		$this->assertSame( array(), $plan['repoint'] );
		$this->assertSame( array(), $plan['conflicts'] );
	}

	public function test_conflicting_groups_are_reported_and_left_alone(): void {
		$shared_format = wt_document_versions_migration_plan(
			array( $this->version( 1, 'A4', 10 ), $this->version( 2, 'A4', 11 ) ),
			array()
		);
		$this->assertSame( array(), $shared_format['merge'] );
		$this->assertCount( 1, $shared_format['conflicts'] );

		$already = wt_document_versions_migration_plan(
			array( $this->version( 1, 'A4', 10, array( 'has_files' => true ) ), $this->version( 2, 'Letter', 11 ) ),
			array()
		);
		$this->assertSame( array(), $already['merge'] );
		$this->assertCount( 1, $already['conflicts'] );

		$no_file = wt_document_versions_migration_plan(
			array( $this->version( 1, 'A4', 10 ), $this->version( 2, 'Letter', 0 ) ),
			array()
		);
		$this->assertSame( array(), $no_file['merge'] );
		$this->assertCount( 1, $no_file['conflicts'] );

		$not_a_number = wt_document_versions_migration_plan( array( $this->version( 1, 'A4', 10, array( 'version' => 'v2' ) ) ), array() );
		$this->assertCount( 1, $not_a_number['conflicts'] );
	}

	public function test_different_gate_policies_warn(): void {
		$plan = wt_document_versions_migration_plan(
			array(
				$this->version( 1, 'A4', 10, array( 'policy' => 'none' ) ),
				$this->version( 2, 'Letter', 11, array( 'policy' => 'hard' ) ),
			),
			array()
		);
		$this->assertCount( 1, $plan['warnings'] );
		$this->assertSame( array( 2 ), $plan['merge'][1]['absorb'] );
	}

	public function test_languages_and_versions_never_merge_together(): void {
		$plan = wt_document_versions_migration_plan(
			array(
				$this->version( 1, 'A4', 10 ),
				$this->version( 2, 'A4', 11, array( 'language' => 999 ) ),
				$this->version( 3, 'A4', 12, array( 'version' => '1' ) ),
			),
			array()
		);
		$this->assertSame( array(), $plan['conflicts'] );
		$this->assertSame( array( 1, 2, 3 ), array_keys( $plan['merge'] ) );
		foreach ( $plan['merge'] as $merge ) {
			$this->assertSame( array(), $merge['absorb'] );
		}
	}

	// -------------------------------------------------------------------------
	// wt_document_nearest_text() — rule 1
	// -------------------------------------------------------------------------

	/** The spec's white paper: English 1.1 and 2.0 with text, Spanish 1.0 without, Spanish 2.0 with. */
	private function paper(): array {
		return array(
			'eng-2.0' => array(
				'lang'     => 'eng',
				'version'  => '2.0',
				'has_text' => true,
			),
			'spa-2.0' => array(
				'lang'     => 'spa',
				'version'  => '2.0',
				'has_text' => true,
			),
			'eng-1.1' => array(
				'lang'     => 'eng',
				'version'  => '1.1',
				'has_text' => true,
			),
			'spa-1.0' => array(
				'lang'     => 'spa',
				'version'  => '1.0',
				'has_text' => false,
			),
		);
	}

	public function test_a_version_with_text_points_at_itself(): void {
		$this->assertSame( 'eng-1.1', wt_document_nearest_text( $this->paper(), 'eng-1.1', 'eng-2.0' ) );
	}

	public function test_no_text_points_at_the_same_languages_closest_edition(): void {
		$this->assertSame( 'spa-2.0', wt_document_nearest_text( $this->paper(), 'spa-1.0', 'eng-2.0' ) );
	}

	public function test_a_tie_between_editions_goes_to_the_newer(): void {
		$versions = array(
			'eng-1.0' => array(
				'lang'     => 'eng',
				'version'  => '1.0',
				'has_text' => true,
			),
			'eng-2.0' => array(
				'lang'     => 'eng',
				'version'  => '2.0',
				'has_text' => false,
			),
			'eng-3.0' => array(
				'lang'     => 'eng',
				'version'  => '3.0',
				'has_text' => true,
			),
		);
		$this->assertSame( 'eng-3.0', wt_document_nearest_text( $versions, 'eng-2.0', 'eng-1.0' ) );
	}

	public function test_then_the_same_edition_in_another_language(): void {
		// The spec's case: Spanish 1.0 has no text and Spanish has nothing else → English 1.1.
		$versions = $this->paper();
		unset( $versions['spa-2.0'], $versions['eng-2.0'] );
		$this->assertSame( 'eng-1.1', wt_document_nearest_text( $versions, 'spa-1.0', 'eng-1.1' ) );
	}

	public function test_then_the_selected_version_or_nothing(): void {
		$versions = array(
			'spa-1.0' => array(
				'lang'     => 'spa',
				'version'  => '1.0',
				'has_text' => false,
			),
			'eng-2.0' => array(
				'lang'     => 'eng',
				'version'  => '2.0',
				'has_text' => true,
			),
		);
		$this->assertSame( 'eng-2.0', wt_document_nearest_text( $versions, 'spa-1.0', 'eng-2.0' ) );

		$versions['eng-2.0']['has_text'] = false;
		$this->assertNull( wt_document_nearest_text( $versions, 'spa-1.0', 'eng-2.0' ) );
		$this->assertNull( wt_document_nearest_text( $versions, 'fra-1.0', 'eng-2.0' ) );
	}

	public function test_read_links_need_the_document_text_layout(): void {
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'main_content', 5 ),
				'return' => array( array( 'acf_fc_layout' => 'text_layout' ), array( 'acf_fc_layout' => 'document_text_layout' ) ),
			)
		);
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'main_content', 6 ),
				'return' => array( array( 'acf_fc_layout' => 'text_layout' ) ),
			)
		);
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'main_content', 7 ),
				'return' => false,
			)
		);

		$this->assertTrue( wt_document_has_text_layout( 5 ) );
		$this->assertFalse( wt_document_has_text_layout( 6 ) );
		$this->assertFalse( wt_document_has_text_layout( 7 ) );
	}
}

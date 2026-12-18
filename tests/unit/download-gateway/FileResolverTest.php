<?php

use WP_Mock\Tools\TestCase;
use WT\DownloadGateway\DocumentFileResolver;
use WT\DownloadGateway\FileResolverRegistry;

class FileResolverTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		FileResolverRegistry::reset();
	}

	// -------------------------------------------------------------------------
	// DocumentFileResolver::resolve()
	// -------------------------------------------------------------------------

	public function test_resolve_returns_url_string_from_acf(): void {
		$this->mock_unmigrated();
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'file', 42 ),
				'return' => 'https://example.com/uploads/doc.pdf',
			)
		);

		$resolver = new DocumentFileResolver();
		$this->assertSame( 'https://example.com/uploads/doc.pdf', $resolver->resolve( 42 ) );
	}

	public function test_resolve_extracts_url_from_acf_array_format(): void {
		$this->mock_unmigrated();
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'file', 42 ),
				'return' => array(
					'url'      => 'https://example.com/uploads/doc.pdf',
					'filename' => 'doc.pdf',
				),
			)
		);

		$resolver = new DocumentFileResolver();
		$this->assertSame( 'https://example.com/uploads/doc.pdf', $resolver->resolve( 42 ) );
	}

	public function test_resolve_returns_null_when_field_is_empty(): void {
		$this->mock_unmigrated();
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'file', 42 ),
				'return' => false,
			)
		);

		$resolver = new DocumentFileResolver();
		$this->assertNull( $resolver->resolve( 42 ) );
	}

	public function test_resolve_returns_null_when_array_has_no_url_key(): void {
		$this->mock_unmigrated();
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'file', 42 ),
				'return' => array( 'filename' => 'doc.pdf' ), // malformed — no 'url' key
			)
		);

		$resolver = new DocumentFileResolver();
		$this->assertNull( $resolver->resolve( 42 ) );
	}

	public function test_resolve_picks_the_requested_format(): void {
		$this->mock_files();
		$this->assertSame( 'https://example.com/letter.pdf', ( new DocumentFileResolver() )->resolve( 42, 'Letter' ) );
	}

	public function test_resolve_without_a_format_gets_the_first_file(): void {
		$this->mock_files();
		$this->assertSame( 'https://example.com/a4.pdf', ( new DocumentFileResolver() )->resolve( 42 ) );
	}

	public function test_resolve_with_an_unknown_format_gets_the_first_file(): void {
		$this->mock_files();
		$this->assertSame( 'https://example.com/a4.pdf', ( new DocumentFileResolver() )->resolve( 42, 'Mobile' ) );
	}

	public function test_resolve_follows_a_merged_version_to_its_format(): void {
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 43, '_merged_into', true ),
				'return' => '42',
			)
		);
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 43, '_merged_format', true ),
				'return' => 'Letter',
			)
		);
		$this->mock_files();
		$this->assertSame( 'https://example.com/letter.pdf', ( new DocumentFileResolver() )->resolve( 43 ) );
	}

	public function test_pick_skips_rows_without_a_file(): void {
		$rows = array(
			array(
				'format' => 'A4',
				'file'   => '',
			),
			array(
				'format' => 'Letter',
				'file'   => 'https://example.com/letter.pdf',
			),
		);
		$this->assertSame( 'https://example.com/letter.pdf', DocumentFileResolver::pick( $rows, null ) );
		$this->assertSame( 'https://example.com/letter.pdf', DocumentFileResolver::pick( $rows, 'A4' ) );
		$this->assertNull( DocumentFileResolver::pick( array(), null ) );
	}

	public function test_storage_type_is_media(): void {
		$resolver = new DocumentFileResolver();
		$this->assertSame( 'media', $resolver->storage_type() );
	}

	// -------------------------------------------------------------------------
	// FileResolverRegistry
	// -------------------------------------------------------------------------

	public function test_has_resolver_returns_false_for_unregistered_type(): void {
		$this->assertFalse( FileResolverRegistry::has_resolver( 'document_files' ) );
	}

	public function test_has_resolver_returns_true_after_registering(): void {
		FileResolverRegistry::register( 'document_files', new DocumentFileResolver() );
		$this->assertTrue( FileResolverRegistry::has_resolver( 'document_files' ) );
	}

	public function test_for_post_returns_null_when_post_not_found(): void {
		WP_Mock::userFunction(
			'get_post_type',
			array(
				'args'   => array( 99 ),
				'return' => false,
			)
		);

		$this->assertNull( FileResolverRegistry::for_post( 99 ) );
	}

	public function test_for_post_returns_null_when_no_resolver_for_post_type(): void {
		WP_Mock::userFunction(
			'get_post_type',
			array(
				'args'   => array( 42 ),
				'return' => 'videos',
			)
		);

		$this->assertNull( FileResolverRegistry::for_post( 42 ) );
	}

	public function test_for_post_returns_registered_resolver(): void {
		$resolver = new DocumentFileResolver();
		FileResolverRegistry::register( 'document_files', $resolver );

		WP_Mock::userFunction(
			'get_post_type',
			array(
				'args'   => array( 42 ),
				'return' => 'document_files',
			)
		);

		$this->assertSame( $resolver, FileResolverRegistry::for_post( 42 ) );
	}

	public function test_reset_clears_all_resolvers(): void {
		FileResolverRegistry::register( 'document_files', new DocumentFileResolver() );
		FileResolverRegistry::reset();
		$this->assertFalse( FileResolverRegistry::has_resolver( 'document_files' ) );
	}

	private function mock_unmigrated(): void {
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 42, '_merged_into', true ),
				'return' => '',
			)
		);
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'files', 42 ),
				'return' => false,
			)
		);
	}

	private function mock_files(): void {
		WP_Mock::userFunction(
			'get_post_meta',
			array(
				'args'   => array( 42, '_merged_into', true ),
				'return' => '',
			)
		);
		WP_Mock::userFunction(
			'get_field',
			array(
				'args'   => array( 'files', 42 ),
				'return' => array(
					array(
						'format' => 'A4',
						'file'   => 'https://example.com/a4.pdf',
					),
					array(
						'format' => 'Letter',
						'file'   => 'https://example.com/letter.pdf',
					),
				),
			)
		);
	}
}

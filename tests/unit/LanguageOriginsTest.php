<?php
use WP_Mock\Tools\TestCase;

class LanguageOriginsTest extends TestCase {

	public function test_split_trims_and_drops_empty_names() {
		$this->assertSame(
			array( 'South Korea', 'North Korea' ),
			wt_split_origin_titles( " South Korea,North Korea ,, \xc2\xa0" )
		);
	}

	public function test_split_of_blank_text_is_empty() {
		$this->assertSame( array(), wt_split_origin_titles( '' ) );
	}

	public function test_origin_gallery_filter_targets_nations_of_origin() {
		$this->assertSame(
			array(
				'meta_key'   => 'nations_of_origin',
				'meta_value' => '20613',
			),
			wt_origin_gallery_filter( 20613 )
		);
	}
}

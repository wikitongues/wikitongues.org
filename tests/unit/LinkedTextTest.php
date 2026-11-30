<?php
use WP_Mock\Tools\TestCase;

/**
 * wt_linked_text(): the linked description component (plan 3.3 step 2b).
 */
class LinkedTextTest extends TestCase {

	public function setUp(): void {
		parent::setUp();
		WP_Mock::passthruFunction( 'esc_url' );
		WP_Mock::userFunction( 'esc_html' )->andReturnUsing( static fn( $s ) => htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ) );
	}

	public function test_tahitian_links_its_places_family_and_script() {
		$text = 'Tahitian, original to France, is an Austronesian language written with the Latin script. In the language itself, it is called Reo Tahiti. Also spoken in French Polynesia.';
		$html = wt_linked_text(
			$text,
			array(
				'France'           => '/territories/france/',
				'French Polynesia' => '/territories/french-polynesia/',
				'Austronesian'     => '/archive/?genealogy=austronesian',
				'Latin'            => '/archive/?writing_system=latin',
			)
		);
		$this->assertSame(
			'Tahitian, original to <a href="/territories/france/">France</a>, is an <a href="/archive/?genealogy=austronesian">Austronesian</a> language written with the <a href="/archive/?writing_system=latin">Latin</a> script. In the language itself, it is called Reo Tahiti. Also spoken in <a href="/territories/french-polynesia/">French Polynesia</a>.',
			$html
		);
	}

	public function test_a_label_never_matches_inside_a_word() {
		$this->assertSame(
			'Georgian, original to <a href="/g">Georgia</a>.',
			wt_linked_text( 'Georgian, original to Georgia.', array( 'Georgia' => '/g' ) )
		);
	}

	public function test_longest_label_wins_and_each_links_once() {
		$this->assertSame(
			'<a href="/fp">French Polynesia</a> and <a href="/f">French</a>, French again.',
			wt_linked_text(
				'French Polynesia and French, French again.',
				array(
					'French'           => '/f',
					'French Polynesia' => '/fp',
				)
			)
		);
	}

	public function test_text_is_escaped_and_unknown_labels_ignored() {
		$this->assertSame(
			'Tom &amp; Jerry &lt;b&gt;',
			wt_linked_text(
				'Tom & Jerry <b>',
				array(
					'Nowhere' => '/n',
					''        => '/empty',
					'Tom'     => '',
				)
			)
		);
	}

	public function test_a_reserved_name_is_never_linked() {
		$this->assertSame(
			'Cherokee, original to the United States, is written with the <a href="/s">Cherokee</a> script.',
			wt_linked_text( 'Cherokee, original to the United States, is written with the Cherokee script.', array( 'Cherokee' => '/s' ), array( 'Cherokee' ) )
		);
	}

	public function test_accented_labels_match_whole_words() {
		$this->assertSame(
			'Spoken in <a href="/c">Côte d’Ivoire</a>.',
			wt_linked_text( 'Spoken in Côte d’Ivoire.', array( 'Côte d’Ivoire' => '/c' ) )
		);
	}
}

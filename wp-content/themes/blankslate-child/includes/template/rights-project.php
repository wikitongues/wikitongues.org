<?php
/**
 * The Language Rights project page's own fields (plan 2.2, "Project page
 * before the announcement"): the ACF group "Template: Language Rights
 * project", read once and cleaned so the template only checks for empties.
 */

/** The group's fields, by key in the cleaned array. */
const WT_RIGHTS_PROJECT_TEXT = array(
	'deck'             => 'rights_deck',
	'signup_label'     => 'rights_signup_label',
	'why_kicker'       => 'rights_why_kicker',
	'why_heading'      => 'rights_why_heading',
	'paper_kicker'     => 'rights_paper_kicker',
	'paper_intro'      => 'rights_paper_intro',
	'paper_document'   => 'rights_paper_document',
	'paper_text'       => 'rights_paper_text',
	'paper_file'       => 'rights_paper_file',
	'schedule_heading' => 'rights_schedule_heading',
	'schedule_intro'   => 'rights_schedule_intro',
);

/**
 * Reads the project page's fields.
 *
 * @param int $post_id The page.
 * @return array<string, string> See wt_rights_project_clean().
 */
function wt_rights_project_fields( int $post_id ): array {
	$raw = array();
	if ( function_exists( 'get_field' ) && $post_id > 0 ) {
		foreach ( WT_RIGHTS_PROJECT_TEXT as $name ) {
			$raw[ $name ] = get_field( $name, $post_id );
		}
	}
	return wt_rights_project_clean( $raw );
}

/**
 * Cleans raw field values: every field a trimmed string, empty when ACF has
 * nothing, so an empty field hides its block.
 *
 * @param array<string, mixed> $raw Field name → value, as ACF returns it.
 * @return array<string, string> Keyed as WT_RIGHTS_PROJECT_TEXT.
 */
function wt_rights_project_clean( array $raw ): array {
	$clean = array();
	foreach ( WT_RIGHTS_PROJECT_TEXT as $key => $name ) {
		$value         = $raw[ $name ] ?? '';
		$clean[ $key ] = is_scalar( $value ) ? trim( (string) $value ) : '';
	}
	return $clean;
}

/**
 * The hero kicker (plan 2.2, "Prototype B layered"): the announcement through
 * its day, then the next regional release, then the Complete Edition. Days
 * turn over in Eastern time.
 *
 * @param string $announced_on The announcement date (Y-m-d), '' with no release.
 * @param string $today        Today in Eastern time (Y-m-d).
 * @param string $next_name    The next region's name, '' once all are released.
 * @param string $next_date    Its planned release date (Y-m-d), or ''.
 * @param string $synthesis    The Complete Edition's date (Y-m-d), or ''.
 */
function wt_rights_project_kicker( string $announced_on, string $today, string $next_name, string $next_date, string $synthesis ): string {
	$date = static fn( string $ymd ): string => gmdate( 'F j, Y', (int) strtotime( $ymd . ' 12:00:00 UTC' ) );
	if ( '' === $announced_on ) {
		return 'Wikitongues · First edition';
	}
	if ( $today <= $announced_on ) {
		return 'Project announcement · ' . $date( $announced_on );
	}
	if ( '' !== $next_name ) {
		return 'Next release · ' . $next_name . ( '' !== $next_date ? ' · ' . $date( $next_date ) : '' );
	}
	return 'Complete edition' . ( '' !== $synthesis ? ' · ' . $date( $synthesis ) : '' );
}

/**
 * Today's date in Eastern time, as the site banner counts days.
 */
function wt_rights_today_eastern(): string {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'America/New_York' ) ) )->format( 'Y-m-d' );
}

/**
 * Where the white paper's links go (plan 2.2, "White paper as a document
 * version", rule 9). With a document picked, "Read the white paper" opens its
 * page and the PDF is the release's paper_url. Without one, the page keeps the
 * old block: the text inline and the picked PDF, else paper_url.
 *
 * @param string $document_url The picked document's permalink, or ''.
 * @param string $text         The old inline text field, or ''.
 * @param string $file_url     The old PDF field's URL, or ''.
 * @param string $paper_url    The release's paper_url, or ''.
 * @return array{read: string, text: string, pdf: string} read: the document page; text: inline text; pdf: the PDF link.
 */
function wt_rights_paper_links( string $document_url, string $text, string $file_url, string $paper_url ): array {
	if ( '' !== $document_url ) {
		return array(
			'read' => $document_url,
			'text' => '',
			'pdf'  => $paper_url,
		);
	}
	return array(
		'read' => '',
		'text' => $text,
		'pdf'  => '' !== $file_url ? $file_url : $paper_url,
	);
}

/**
 * The white paper's document page, as picked on the project page, or ''.
 * The schedule reads it on the hub too, so it finds the project page itself.
 */
function wt_rights_paper_document_url(): string {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$url   = '';
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup.
			'meta_value'     => 'template-rights-project.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	if ( $pages ) {
		$document_id = (int) wt_rights_project_fields( (int) $pages[0] )['paper_document'];
		if ( $document_id > 0 && 'publish' === get_post_status( $document_id ) ) {
			$url = (string) get_permalink( $document_id );
		}
	}
	return $url;
}

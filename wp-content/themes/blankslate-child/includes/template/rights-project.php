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
 * Splits the white paper's text into its opening paragraphs and the rest.
 *
 * The lead is the leading run of `<p>` elements, at most $count of them; it
 * stops early at anything that is not a paragraph (a heading, a list), so a
 * paper that opens with a heading has no lead. The two parts concatenate back
 * to the original text, less the whitespace between them.
 *
 * @param string $html  The paper's text (HTML from the White paper text field).
 * @param int    $count How many paragraphs the lead may hold.
 * @return array{lead: string, rest: string}
 */
function wt_rights_paper_split( string $html, int $count = 2 ): array {
	$rest = trim( $html );
	$lead = array();
	while ( count( $lead ) < $count && preg_match( '/^<p\b[^>]*>.*?<\/p>/is', $rest, $match ) ) {
		$lead[] = $match[0];
		$rest   = ltrim( substr( $rest, strlen( $match[0] ) ) );
	}
	return array(
		'lead' => implode( "\n", $lead ),
		'rest' => $rest,
	);
}

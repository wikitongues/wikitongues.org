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
 * Whether the white paper block may show: only once the release's
 * announcement date has come, so its text and link never go out early.
 *
 * @param string $announced_on Y-m-d from the release's front matter, or ''.
 * @param string $today        Y-m-d, the site's date.
 */
function wt_rights_paper_is_out( string $announced_on, string $today ): bool {
	return '' !== $announced_on && $announced_on <= $today;
}

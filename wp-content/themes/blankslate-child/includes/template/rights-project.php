<?php
/**
 * The Language Rights project page's own fields (plan 2.2, "Project page
 * before the announcement"): the ACF group "Template: Language Rights
 * project", read once and cleaned so the template only checks for empties.
 */

/** The single-value fields of the group, by key in the cleaned array. */
const WT_RIGHTS_PROJECT_TEXT = array(
	'deck'           => 'rights_deck',
	'signup_label'   => 'rights_signup_label',
	'why_kicker'     => 'rights_why_kicker',
	'next_kicker'    => 'rights_next_kicker',
	'next_heading'   => 'rights_next_heading',
	'next_intro'     => 'rights_next_intro',
	'people_kicker'  => 'rights_people_kicker',
	'people_heading' => 'rights_people_heading',
	'faq_kicker'     => 'rights_faq_kicker',
	'faq_heading'    => 'rights_faq_heading',
);

/**
 * Reads the project page's fields.
 *
 * @param int $post_id The page.
 * @return array<string, mixed> See wt_rights_project_clean().
 */
function wt_rights_project_fields( int $post_id ): array {
	$raw = array();
	if ( function_exists( 'get_field' ) && $post_id > 0 ) {
		foreach ( WT_RIGHTS_PROJECT_TEXT as $name ) {
			$raw[ $name ] = get_field( $name, $post_id );
		}
		foreach ( array( 'rights_why_columns', 'rights_stats', 'rights_next_frames', 'rights_people', 'rights_faqs' ) as $name ) {
			$raw[ $name ] = get_field( $name, $post_id );
		}
	}
	return wt_rights_project_clean( $raw );
}

/**
 * Cleans raw field values: strings trimmed, empty rows dropped, nine frames
 * at most. A row with nothing to show is left out, so an empty list hides its
 * block.
 *
 * @param array<string, mixed> $raw Field name → value, as ACF returns it.
 * @return array{deck: string, signup_label: string, why_kicker: string, next_kicker: string, next_heading: string, next_intro: string, people_kicker: string, people_heading: string, faq_kicker: string, faq_heading: string, columns: list<array{label: string, title: string, text: string}>, stats: list<array{value: string, label: string}>, frames: list<array{label: string, title: string, marked: bool}>, people: list<array{photo: int, name: string, role: string}>, faqs: list<int>}
 */
function wt_rights_project_clean( array $raw ): array {
	$str  = static fn( $value ): string => is_scalar( $value ) ? trim( (string) $value ) : '';
	$rows = static function ( $value, array $keys, array $needs ) use ( $str ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean = array();
			foreach ( $keys as $key ) {
				$clean[ $key ] = $str( $row[ $key ] ?? '' );
			}
			foreach ( $needs as $key ) {
				if ( '' !== $clean[ $key ] ) {
					$out[] = $clean;
					break;
				}
			}
		}
		return $out;
	};

	$clean = array();
	foreach ( WT_RIGHTS_PROJECT_TEXT as $key => $name ) {
		$clean[ $key ] = $str( $raw[ $name ] ?? '' );
	}

	$clean['columns'] = $rows( $raw['rights_why_columns'] ?? null, array( 'label', 'title', 'text' ), array( 'title', 'text' ) );
	$clean['stats']   = array_values(
		array_filter(
			$rows( $raw['rights_stats'] ?? null, array( 'value', 'label' ), array( 'value' ) ),
			static fn( array $stat ): bool => '' !== $stat['label']
		)
	);

	$clean['frames'] = array();
	foreach ( array_slice( is_array( $raw['rights_next_frames'] ?? null ) ? $raw['rights_next_frames'] : array(), 0, 9 ) as $frame ) {
		if ( ! is_array( $frame ) || ( '' === $str( $frame['label'] ?? '' ) && '' === $str( $frame['title'] ?? '' ) ) ) {
			continue;
		}
		$clean['frames'][] = array(
			'label'  => $str( $frame['label'] ?? '' ),
			'title'  => $str( $frame['title'] ?? '' ),
			'marked' => ! empty( $frame['marked'] ),
		);
	}

	$clean['people'] = array();
	foreach ( is_array( $raw['rights_people'] ?? null ) ? $raw['rights_people'] : array() as $person ) {
		if ( ! is_array( $person ) || '' === $str( $person['name'] ?? '' ) ) {
			continue;
		}
		$clean['people'][] = array(
			'photo' => is_numeric( $person['photo'] ?? null ) ? (int) $person['photo'] : 0,
			'name'  => $str( $person['name'] ),
			'role'  => $str( $person['role'] ?? '' ),
		);
	}

	$clean['faqs'] = array();
	foreach ( is_array( $raw['rights_faqs'] ?? null ) ? $raw['rights_faqs'] : array() as $faq ) {
		$id = is_numeric( $faq ) ? (int) $faq : 0;
		if ( $id > 0 ) {
			$clean['faqs'][] = $id;
		}
	}

	return $clean;
}

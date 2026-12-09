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
	'people_intro'   => 'rights_people_intro',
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
 * @return array{deck: string, signup_label: string, why_kicker: string, next_kicker: string, next_heading: string, next_intro: string, people_kicker: string, people_heading: string, people_intro: string, faq_kicker: string, faq_heading: string, columns: list<array{label: string, title: string, text: string}>, stats: list<array{value: string, label: string}>, frames: list<array{label: string, title: string, marked: bool}>, people: list<int>, faqs: list<int>}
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

	$ids             = static function ( $value ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$out[] = (int) $id;
			}
		}
		return $out;
	};
	$clean['people'] = $ids( $raw['rights_people'] ?? null );
	$clean['faqs']   = $ids( $raw['rights_faqs'] ?? null );

	return $clean;
}

/**
 * The milestones the imported release knows, keyed by their schedule number:
 * the announcement (01), each region, the Complete Edition. Empty before a
 * release is imported.
 *
 * @param string $today Y-m-d, the site's date.
 * @return array<int, array{date: string, title: string, done: bool, url: string}>
 */
function wt_rights_project_milestones( string $today ): array {
	if ( ! function_exists( 'wt_rights_regions' ) ) {
		return array();
	}
	$regions = wt_rights_regions();
	if ( ! $regions ) {
		return array();
	}
	$front = (array) wt_rights_front_matter();
	$out   = array();

	$announced = (string) ( $front['announcement']['release_date'] ?? '' );
	if ( '' !== $announced ) {
		$out[1] = array(
			'date'  => $announced,
			'title' => 'Announcement and white paper',
			'done'  => $announced <= $today,
			'url'   => '',
		);
	}
	foreach ( $regions as $region ) {
		$number         = wt_rights_milestone_number( (int) get_term_meta( $region->term_id, 'order', true ) );
		$released       = \WT\Rights\Release_Status::RELEASED === wt_rights_region_status( $region->term_id );
		$link           = $released ? get_term_link( $region ) : '';
		$out[ $number ] = array(
			'date'  => (string) get_term_meta( $region->term_id, 'release_date', true ),
			'title' => $region->name,
			'done'  => $released,
			'url'   => is_string( $link ) ? $link : '',
		);
	}
	$out[ wt_rights_milestone_total( count( $regions ) ) ] = array(
		'date'  => (string) ( $front['synthesis']['release_date'] ?? '' ),
		'title' => 'Global report',
		'done'  => false, // The Complete Edition has no release status yet.
		'url'   => '',
	);
	return $out;
}

/**
 * The contact sheet's frames: frame n is milestone n from the release when the
 * release has it, else placeholder frame n. With release data, done frames are
 * marked done, the first frame not done is next and the rest upcoming; before
 * any release, the placeholders' own Marked flag picks the next frame. A
 * released region links to its region page.
 *
 * @param list<array{label: string, title: string, marked: bool}>                   $placeholders From wt_rights_project_clean().
 * @param array<int, array{date: string, title: string, done: bool, url: string}> $milestones   From wt_rights_project_milestones().
 * @return list<array{label: string, title: string, state: string, url: string, number: string, date: string}> State is done, next or upcoming; number and date (Y-m-d) only for release milestones, for the relative date.
 */
function wt_rights_sheet_frames( array $placeholders, array $milestones ): array {
	$count = max( count( $placeholders ), $milestones ? max( array_keys( $milestones ) ) : 0 );
	$next  = false;
	$out   = array();
	for ( $n = 1; $n <= $count; $n++ ) {
		if ( isset( $milestones[ $n ] ) ) {
			$milestone = $milestones[ $n ];
			$date      = '' !== $milestone['date'] ? strtoupper( gmdate( 'j M Y', (int) strtotime( $milestone['date'] . ' 12:00:00 UTC' ) ) ) : '';
			if ( $milestone['done'] ) {
				$state = 'done';
			} elseif ( ! $next ) {
				$state = 'next';
				$next  = true;
			} else {
				$state = 'upcoming';
			}
			$out[] = array(
				'label'  => sprintf( '%02d', $n ) . ( '' !== $date ? ' · ' . $date : '' ),
				'title'  => $milestone['title'],
				'state'  => $state,
				'url'    => $milestone['url'],
				'number' => sprintf( '%02d', $n ),
				'date'   => '' !== $date ? $milestone['date'] : '',
			);
		} elseif ( isset( $placeholders[ $n - 1 ] ) ) {
			$frame = $placeholders[ $n - 1 ];
			$out[] = array(
				'label'  => $frame['label'],
				'title'  => $frame['title'],
				'state'  => ! $milestones && $frame['marked'] ? 'next' : 'upcoming',
				'url'    => '',
				'number' => '',
				'date'   => '',
			);
		}
	}
	return $out;
}

/**
 * A People post as the project page's card shows it: profile picture, name
 * and leadership title, the fields the People template uses.
 *
 * @param int $post_id A People post.
 * @return array{name: string, role: string, photo: int}
 */
function wt_rights_project_person( int $post_id ): array {
	$picture = function_exists( 'get_field' ) ? get_field( 'profile_picture', $post_id ) : null;
	$photo   = is_array( $picture ) ? (int) ( $picture['ID'] ?? $picture['id'] ?? 0 ) : ( is_numeric( $picture ) ? (int) $picture : 0 );
	return array(
		'name'  => get_the_title( $post_id ),
		'role'  => function_exists( 'get_field' ) ? trim( (string) get_field( 'leadership_title', $post_id ) ) : '',
		'photo' => $photo,
	);
}

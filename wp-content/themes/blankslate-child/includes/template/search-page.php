<?php
/**
 * The search results page (plan.md 3.3, step 2): what the answer card, the
 * "Also" chips and the grouped list show. The resolver (typeahead plugin)
 * decides what matches; this file only turns its result into page data.
 * modules/search/search-page.php renders it.
 *
 * The first block is pure (tests/unit/SearchPageTest.php); the second reads
 * WordPress.
 *
 * @package blankslate-child
 */

/** Items per page in each All results gallery. */
const WT_SEARCH_PER_PAGE = 24;

/** Speakers listed on a language's answer card. */
const WT_SEARCH_MAX_SPEAKERS = 12;

/** Cards in the "Keep exploring" row. */
const WT_SEARCH_MAX_EXPLORE = 6;

/**
 * A kind's label, singular or plural.
 *
 * @param string $kind  Index kind.
 * @param int    $count How many.
 * @return string
 */
function wt_search_kind_label( string $kind, int $count = 1 ): string {
	$labels = array(
		'language'  => array( 'Language', 'Languages' ),
		'territory' => array( 'Territory', 'Territories' ),
		'family'    => array( 'Language family', 'Language families' ),
		'region'    => array( 'Region', 'Regions' ),
		'fellow'    => array( 'Fellow', 'Fellows' ),
		'video'     => array( 'Video', 'Videos' ),
	);
	$pair   = $labels[ $kind ] ?? array( ucfirst( $kind ), ucfirst( $kind ) . 's' );
	return 1 === $count ? $pair[0] : $pair[1];
}

/**
 * Which group the list opens on: the one asked for, else the answer's kind,
 * else the first group. '' when nothing matched.
 *
 * @param array  $result    From WT_Search_Resolver::resolve().
 * @param string $requested The `kind` URL parameter.
 * @return string
 */
function wt_search_active_kind( array $result, string $requested ): string {
	$groups = $result['groups'] ?? array();
	if ( '' !== $requested && isset( $groups[ $requested ] ) ) {
		return $requested;
	}
	$answer = $result['answer'] ?? null;
	if ( is_array( $answer ) && isset( $groups[ $answer['k'] ] ) ) {
		return (string) $answer['k'];
	}
	$kinds = array_keys( $groups );
	return $kinds ? (string) $kinds[0] : '';
}

/**
 * Who speaks in a video, from its title: "Jenni speaking Finnish" → "Jenni".
 * A title without " speaking " is returned whole.
 *
 * @param string $title Video title.
 * @return string
 */
function wt_search_speaker( string $title ): string {
	$at = stripos( $title, ' speaking ' );
	return false === $at ? $title : trim( substr( $title, 0, $at ) );
}

/**
 * A language's speakers: index video rows naming it, in index order.
 *
 * @param array $rows        Index rows.
 * @param int   $language_id Language post ID.
 * @param int   $limit       Most to return.
 * @return array
 */
function wt_search_speakers( array $rows, int $language_id, int $limit = WT_SEARCH_MAX_SPEAKERS ): array {
	$found = array();
	foreach ( $rows as $row ) {
		if ( 'video' === $row['k'] && in_array( $language_id, $row['l'] ?? array(), true ) ) {
			$found[] = $row;
			if ( count( $found ) >= $limit ) {
				break;
			}
		}
	}
	return $found;
}

/**
 * One video per speaker, the first: a person recorded three times is listed
 * once.
 *
 * @param array $videos Index video rows.
 * @return array
 */
function wt_search_unique_speakers( array $videos ): array {
	$seen = array();
	$kept = array();
	foreach ( $videos as $video ) {
		$key = mb_strtolower( wt_search_speaker( (string) $video['n'] ) );
		if ( ! isset( $seen[ $key ] ) ) {
			$seen[ $key ] = true;
			$kept[]       = $video;
		}
	}
	return $kept;
}

/**
 * How many of a set of languages are recorded, and the names of the
 * recorded ones, most recorded first. Only languages in the index (public)
 * count.
 *
 * @param array $rows         Index rows.
 * @param int[] $language_ids Language post IDs.
 * @return array{total: int, recorded: int, names: string[], rows: array}
 */
function wt_search_recorded_share( array $rows, array $language_ids ): array {
	$wanted = array_flip( array_map( 'intval', $language_ids ) );
	$named  = array();
	$share  = array(
		'total'    => 0,
		'recorded' => 0,
		'names'    => array(),
		'rows'     => array(),
	);
	foreach ( $rows as $row ) {
		if ( 'language' !== $row['k'] || ! isset( $wanted[ (int) $row['id'] ] ) ) {
			continue;
		}
		++$share['total'];
		if ( ( $row['r'] ?? 0 ) > 0 ) {
			++$share['recorded'];
			$named[] = $row;
		}
	}
	usort(
		$named,
		static fn( $a, $b ) => array( $b['r'], (string) $a['n'] ) <=> array( $a['r'], (string) $b['n'] )
	);
	$share['names'] = array_map( static fn( $row ) => (string) $row['n'], $named );
	$share['rows']  = $named;
	return $share;
}

/**
 * Neighbours for "Keep exploring": index rows of the given IDs and kind,
 * recorded first (most recordings first), then by name; the answer itself
 * left out.
 *
 * @param array<int, array> $rows_by_id Index rows of one kind, keyed by ID.
 * @param int[]             $ids        Candidate IDs.
 * @param int               $exclude    The answer's ID.
 * @param int               $max        Most to return.
 * @return array
 */
function wt_search_neighbours( array $rows_by_id, array $ids, int $exclude, int $max = WT_SEARCH_MAX_EXPLORE ): array {
	$found = array();
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
		if ( $id !== $exclude && isset( $rows_by_id[ $id ] ) ) {
			$found[] = $rows_by_id[ $id ];
		}
	}
	usort(
		$found,
		static fn( $a, $b ) => array( (int) ( $b['r'] ?? 0 ), (string) $a['n'] ) <=> array( (int) ( $a['r'] ?? 0 ), (string) $b['n'] )
	);
	return array_slice( $found, 0, $max );
}

/**
 * A territory's sentence: "8 languages in our archive are original to
 * Georgia. 3 of them have an oral history: Georgian, Mingrelian and Svan."
 * Plain text; the language names are linked by wt_linked_text().
 *
 * @param string $place The territory, as it reads mid-sentence ("the United States").
 * @param array  $share From wt_search_recorded_share().
 * @return string '' when no language is original to it.
 */
function wt_search_place_sentence( string $place, array $share ): string {
	$total = (int) $share['total'];
	if ( 0 === $total ) {
		return '';
	}
	$text     = sprintf(
		'%s %s in our archive %s original to %s.',
		wt_search_number( $total ),
		1 === $total ? 'language' : 'languages',
		1 === $total ? 'is' : 'are',
		$place
	);
	$recorded = (int) $share['recorded'];
	if ( 0 === $recorded ) {
		return $text . ' None has an oral history yet.';
	}
	$names = array_slice( $share['names'], 0, 3 );
	return $text . sprintf(
		' %s %s an oral history: %s%s.',
		wt_search_number( $recorded ) . ( $total > 1 ? ' of them' : '' ),
		1 === $recorded ? 'has' : 'have',
		wt_join_list( $names ),
		count( $share['names'] ) > 3 ? ', and more' : ''
	);
}

/**
 * A family's or region's sentence: "88 of the 1,262 Austronesian languages
 * in our archive have an oral history, among them Minangkabau, Indonesian
 * and Javanese." Plain text.
 *
 * @param string $subject "Austronesian languages" or "languages from Polynesia".
 * @param array  $share   From wt_search_recorded_share().
 * @return string '' when the set is empty.
 */
function wt_search_group_sentence( string $subject, array $share ): string {
	if ( 0 === (int) $share['total'] ) {
		return '';
	}
	return sprintf(
		'%s of the %s %s in our archive %s an oral history%s.',
		wt_search_number( (int) $share['recorded'] ),
		wt_search_number( (int) $share['total'] ),
		$subject,
		1 === (int) $share['recorded'] ? 'has' : 'have',
		$share['names'] ? ', among them ' . wt_join_list( array_slice( $share['names'], 0, 3 ) ) : ''
	);
}

/**
 * The post type a kind's gallery lists, or '' for kinds that are terms.
 *
 * @param string $kind Index kind.
 * @return string
 */
function wt_search_post_type( string $kind ): string {
	$types = array(
		'language'  => 'languages',
		'territory' => 'territories',
		'fellow'    => 'fellows',
		'video'     => 'videos',
	);
	return $types[ $kind ] ?? '';
}

/**
 * Every language in the index: total and recorded, for the gap card.
 *
 * @param array $rows Index rows.
 * @return array{total: int, recorded: int}
 */
function wt_search_archive_share( array $rows ): array {
	$total    = 0;
	$recorded = 0;
	foreach ( $rows as $row ) {
		if ( 'language' === $row['k'] ) {
			++$total;
			if ( ( $row['r'] ?? 0 ) > 0 ) {
				++$recorded;
			}
		}
	}
	return array(
		'total'    => $total,
		'recorded' => $recorded,
	);
}

/**
 * The `search_performed` data-layer event for a result. Parameters are
 * prefixed `search_` (plan 7.12: a parameter name is a GA4 dimension shared
 * by every event).
 *
 * @param array $result From WT_Search_Resolver::resolve().
 * @return array<string, string|int>
 */
function wt_search_event( array $result ): array {
	$answer = $result['answer'] ?? null;
	return array(
		'event'                => 'search_performed',
		'search_query'         => (string) ( $result['query'] ?? '' ),
		'search_results_count' => (int) ( $result['total'] ?? 0 ),
		'search_answer_kind'   => is_array( $answer ) ? (string) $answer['k'] : 'none',
		'search_match_level'   => (string) ( $result['level'] ?? 'none' ),
	);
}

/**
 * A number with thousands separators.
 *
 * @param int $n Number.
 * @return string
 */
function wt_search_number( int $n ): string {
	return number_format( $n );
}

// ---------------------------------------------------------------------------
// WordPress reads.
// ---------------------------------------------------------------------------

/**
 * The resolver's result for this request's query, resolved once.
 *
 * @return array|null Null when the resolver isn't loaded.
 */
function wt_search_result(): ?array {
	static $result = null;
	if ( null === $result ) {
		if ( ! class_exists( 'WT_Search_Resolver' ) ) {
			return null;
		}
		$result = WT_Search_Resolver::resolve( WT_Search_Index::current_rows(), (string) get_query_var( 's' ) );
	}
	return $result;
}

/**
 * Index rows of one kind, keyed by ID.
 *
 * @param string $kind Kind.
 * @return array<int, array>
 */
function wt_search_rows_of( string $kind ): array {
	static $by_kind = null;
	if ( null === $by_kind ) {
		$by_kind = array();
		foreach ( WT_Search_Index::current_rows() as $row ) {
			$by_kind[ $row['k'] ][ (int) $row['id'] ] = $row;
		}
	}
	return $by_kind[ $kind ] ?? array();
}

/**
 * This page's URL with other search parameters.
 *
 * @param string $query The query.
 * @param string $kind  Group to open ('' for the default).
 * @param int    $page  Page of the group.
 * @return string
 */
function wt_search_url( string $query, string $kind = '', int $page = 1 ): string {
	$args = array( 's' => $query );
	if ( '' !== $kind ) {
		$args['kind'] = $kind;
	}
	if ( $page > 1 ) {
		$args['pg'] = $page;
	}
	return add_query_arg( array_map( 'rawurlencode', $args ), home_url( '/' ) );
}

/**
 * Where a match links: its page, or for a family the filtered language
 * archive (families have no page of their own).
 *
 * @param array $row Index row.
 * @return string
 */
function wt_search_entity_url( array $row ): string {
	$id = (int) $row['id'];
	if ( 'family' === $row['k'] ) {
		$term = get_term( $id, 'linguistic-genealogy' );
		return $term instanceof WP_Term ? add_query_arg( 'genealogy', $term->slug, get_post_type_archive_link( 'languages' ) ) : '';
	}
	if ( 'region' === $row['k'] ) {
		$link = get_term_link( $id, 'region' );
		return is_string( $link ) ? $link : '';
	}
	$link = get_permalink( $id );
	return is_string( $link ) ? $link : '';
}

/**
 * Term names on a post, or [].
 *
 * @param int    $post_id  Post ID.
 * @param string $taxonomy Taxonomy.
 * @return string[]
 */
function wt_search_term_names( int $post_id, string $taxonomy ): array {
	$terms = get_the_terms( $post_id, $taxonomy );
	return is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
}

/**
 * Language IDs whose place of origin is one of these territories.
 *
 * @param int[] $territory_ids Territory post IDs.
 * @return int[]
 */
function wt_search_origin_language_ids( array $territory_ids ): array {
	if ( ! function_exists( 'wt_gallery_posts_by_meta_reference' ) ) {
		return array();
	}
	$by_territory = wt_gallery_posts_by_meta_reference( 'nations_of_origin', 'languages' );
	$ids          = array();
	foreach ( $territory_ids as $territory_id ) {
		foreach ( $by_territory[ (int) $territory_id ] ?? array() as $language_id ) {
			$ids[ (int) $language_id ] = true;
		}
	}
	return array_keys( $ids );
}

/**
 * Language IDs in a family, its sub-families included.
 *
 * @param int $term_id Family term ID.
 * @return int[]
 */
function wt_search_family_language_ids( int $term_id ): array {
	$children = get_term_children( $term_id, 'linguistic-genealogy' );
	$term_ids = array_merge( array( $term_id ), is_array( $children ) ? $children : array() );
	$ids      = get_objects_in_term( $term_ids, 'linguistic-genealogy' );
	return is_array( $ids ) ? array_values( array_unique( array_map( 'intval', $ids ) ) ) : array();
}

/**
 * A territory's sub-regions: its `region` terms that have a parent.
 *
 * @param int $territory_id Territory post ID.
 * @return WP_Term[]
 */
function wt_search_sub_regions( int $territory_id ): array {
	$terms = get_the_terms( $territory_id, 'region' );
	return is_array( $terms ) ? array_values( array_filter( $terms, static fn( $t ) => $t->parent > 0 ) ) : array();
}

/**
 * The "Keep exploring" row for an answer (plan 3.3 Display 4): neighbours
 * by place, never by family (2.3 rule 4).
 *
 * - Language: languages from its home territories, else from their
 *   sub-regions.
 * - Territory: its languages of origin.
 * - Region: its territories.
 * - Family, fellow, video: none.
 *
 * @param array $answer Index row.
 * @return array{title: string, rows: array}
 */
function wt_search_explore( array $answer ): array {
	$id    = (int) $answer['id'];
	$name  = (string) $answer['n'];
	$empty = array(
		'title' => '',
		'rows'  => array(),
	);
	if ( 'language' === $answer['k'] ) {
		$homes = function_exists( 'wt_language_origins' ) ? array_map( 'intval', wp_list_pluck( wt_language_origins( $id ), 'ID' ) ) : array();
		$rows  = wt_search_neighbours( wt_search_rows_of( 'language' ), wt_search_origin_language_ids( $homes ), $id );
		$where = $homes ? wt_prefix_the( get_the_title( $homes[0] ) ) : '';
		if ( ! $rows && $homes && function_exists( 'wt_region_territory_ids' ) ) {
			$territories = array();
			$regions     = array();
			foreach ( $homes as $home ) {
				foreach ( wt_search_sub_regions( $home ) as $region ) {
					$territories = array_merge( $territories, wt_region_territory_ids( $region ) );
					$regions[]   = $region->name;
				}
			}
			$rows  = wt_search_neighbours( wt_search_rows_of( 'language' ), wt_search_origin_language_ids( $territories ), $id );
			$where = $regions ? wt_prefix_the( $regions[0] ) : $where;
		}
		return $rows ? array(
			'title' => 'Other languages from ' . $where,
			'rows'  => $rows,
		) : $empty;
	}
	if ( 'territory' === $answer['k'] ) {
		$rows = wt_search_neighbours( wt_search_rows_of( 'language' ), wt_search_origin_language_ids( array( $id ) ), 0 );
		return $rows ? array(
			'title' => 'Languages from ' . wt_prefix_the( $name ),
			'rows'  => $rows,
		) : $empty;
	}
	if ( 'region' === $answer['k'] ) {
		$term = get_term( $id, 'region' );
		$ids  = ( $term instanceof WP_Term && function_exists( 'wt_region_territory_ids' ) ) ? wt_region_territory_ids( $term ) : array();
		$rows = wt_search_neighbours( wt_search_rows_of( 'territory' ), $ids, 0 );
		return $rows ? array(
			'title' => 'Places in ' . wt_prefix_the( $name ),
			'rows'  => $rows,
		) : $empty;
	}
	return $empty;
}

/**
 * A fellow's languages (the field holds one post or a list).
 *
 * @param int $fellow_id Fellow post ID.
 * @return WP_Post[]
 */
function wt_search_fellow_languages( int $fellow_id ): array {
	$ids   = WT_Search_Index::ids( get_post_meta( $fellow_id, 'fellow_language', true ) );
	$posts = array_map( 'get_post', $ids );
	return array_values( array_filter( $posts, static fn( $p ) => $p instanceof WP_Post && 'publish' === $p->post_status ) );
}

/**
 * A fellow's photo: the banner image, else the featured image; ''.
 *
 * @param int $fellow_id Fellow post ID.
 * @return string
 */
function wt_search_fellow_photo( int $fellow_id ): string {
	$image = (int) get_post_meta( $fellow_id, 'fellow_banner_banner_image', true ); // ACF group sub-field.
	$url   = $image ? wp_get_attachment_image_url( $image, 'medium_large' ) : get_the_post_thumbnail_url( $fellow_id, 'medium_large' );
	return is_string( $url ) ? $url : '';
}

/**
 * Label → URL for the languages a sentence names, for wt_linked_text().
 *
 * @param array $rows Index language rows.
 * @return array<string, string>
 */
function wt_search_links( array $rows ): array {
	$links = array();
	foreach ( $rows as $row ) {
		$links[ (string) $row['n'] ] = wt_search_entity_url( $row );
	}
	return $links;
}

/**
 * A language's featured video (2.3 rule 3): its newest Public one, as an
 * index row; null when none is Public yet.
 *
 * @param array $videos Index video rows of the language.
 * @return array|null
 */
function wt_search_featured_video( array $videos ): ?array {
	if ( ! $videos ) {
		return null;
	}
	$by_id = array();
	foreach ( $videos as $video ) {
		$by_id[ (int) $video['id'] ] = $video;
	}
	$newest = get_posts(
		array(
			'post_type'      => 'videos',
			'post__in'       => array_keys( $by_id ),
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => 'public_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => 'Public', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	$id     = $newest ? (int) $newest[0] : 0;
	return $by_id[ $id ] ?? null;
}

/**
 * A gallery (wt-gallery) of index rows of one kind, in the given order.
 *
 * @param string $kind      Index kind with a post type.
 * @param int[]  $ids       Post IDs, in order.
 * @param array  $overrides Gallery parameters to change.
 * @return string HTML; '' when there is nothing to show or no gallery plugin.
 */
function wt_search_gallery( string $kind, array $ids, array $overrides = array() ): string {
	$post_type = wt_search_post_type( $kind );
	if ( '' === $post_type || ! $ids || ! function_exists( 'create_gallery_instance' ) ) {
		return '';
	}
	return (string) create_gallery_instance(
		wt_gallery_params(
			array_merge(
				array(
					'post_type'      => $post_type,
					'selected_posts' => implode( ',', array_map( 'intval', $ids ) ),
					'orderby'        => 'post__in',
					'order'          => 'asc',
					'columns'        => 'language' === $kind ? 4 : 3,
					'posts_per_page' => WT_SEARCH_PER_PAGE,
					'show_total'     => 'false',
					'custom_class'   => 'language' === $kind ? 'tokens' : '',
				),
				$overrides
			)
		)
	);
}

/**
 * A video's thumbnail URL, or ''.
 *
 * @param int $video_id Video post ID.
 * @return string
 */
function wt_search_video_thumbnail( int $video_id ): string {
	$attachment = (int) get_post_meta( $video_id, 'video_thumbnail_v2', true );
	$url        = $attachment ? wp_get_attachment_url( $attachment ) : '';
	return is_string( $url ) ? $url : '';
}

/**
 * The second line of a list row: what the match is, briefly.
 *
 * @param array $row Index row.
 * @return string Plain text.
 */
function wt_search_row_meta( array $row ): string {
	$id = (int) $row['id'];
	switch ( $row['k'] ) {
		case 'language':
			$parts = wt_search_term_names( $id, 'linguistic-genealogy' );
			if ( function_exists( 'wt_language_origins' ) ) {
				$parts = array_merge( $parts, wp_list_pluck( wt_language_origins( $id ), 'post_title' ) );
			}
			return implode( ' · ', array_slice( $parts, 0, 3 ) );
		case 'territory':
			return implode( ' · ', wt_search_term_names( $id, 'region' ) );
		case 'family':
			$count = count( wt_search_family_language_ids( $id ) );
			return sprintf( '%s %s', wt_search_number( $count ), 1 === $count ? 'language' : 'languages' );
		case 'region':
			return wt_search_kind_label( 'region' );
		case 'fellow':
			$names = array_map( static fn( $p ) => (string) get_post_meta( $p->ID, 'standard_name', true ), wt_search_fellow_languages( $id ) );
			return implode( ' · ', array_filter( array_merge( $names, array( (string) get_post_meta( $id, 'fellow_year', true ) ) ) ) );
		case 'video':
			$languages = wt_search_rows_of( 'language' );
			$names     = array();
			foreach ( $row['l'] ?? array() as $language_id ) {
				if ( isset( $languages[ (int) $language_id ] ) ) {
					$names[] = (string) $languages[ (int) $language_id ]['n'];
				}
			}
			return implode( ' · ', $names );
	}
	return '';
}

/**
 * Prints the `search_performed` event into the data layer, before GTM loads.
 */
function wt_search_push_event(): void {
	if ( ! is_search() ) {
		return;
	}
	$result = wt_search_result();
	if ( null === $result || '' === $result['query'] ) {
		return;
	}
	echo '<script>window.dataLayer=window.dataLayer||[];window.dataLayer.push(' . wp_json_encode( wt_search_event( $result ) ) . ');</script>' . "\n";
}
add_action( 'wt_head_before_analytics', 'wt_search_push_event' );

/**
 * The click tracking script, on search pages only.
 */
function wt_search_enqueue(): void {
	if ( ! is_search() ) {
		return;
	}
	$version = filemtime( get_stylesheet_directory() . '/js/search.js' );
	wp_enqueue_script( 'wt-search', get_stylesheet_directory_uri() . '/js/search.js', array(), $version ? (string) $version : '1.0.0', true );
}
add_action( 'wp_enqueue_scripts', 'wt_search_enqueue' );

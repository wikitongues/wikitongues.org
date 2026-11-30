<?php
/**
 * The site search index: one JSON file of every public language, territory,
 * region, family, fellow and video, built from WordPress. Read by
 * WT_Search_Resolver. See plan.md 3.3.
 *
 * It sits beside the typeahead's language index (index.json), which the
 * typeahead app reads until it switches to this file (3.3 step 4).
 *
 * Absolute state: each rebuild writes the whole file from scratch (temp file,
 * then rename). Rows are sorted by kind, then id, so unchanged data gives a
 * byte-identical file.
 *
 * A row: k (kind), id (post or term ID), n (display name), c (code shown
 * beside the name: a language's ISO code), f (folded name), i (folded
 * identifiers), a (folded alternate names), r (videos recorded, languages
 * only), l (language post IDs, videos only).
 *
 * @package typeahead
 */

class WT_Search_Index {

	const FILE          = 'search.json';
	const REBUILD_HOOK  = 'wt_search_index_rebuild';
	const REBUILD_DELAY = 60;

	const POST_TYPES = array(
		'languages'   => 'language',
		'territories' => 'territory',
		'fellows'     => 'fellow',
		'videos'      => 'video',
	);

	const TAXONOMIES = array(
		'region'               => 'region',
		'linguistic-genealogy' => 'family',
	);

	/** Kind order: ties break in this order (plan 3.3, rule 4). */
	const KINDS = array( 'language', 'territory', 'family', 'region', 'fellow', 'video' );

	/**
	 * Request-level cache of the decoded file.
	 *
	 * @var array|null
	 */
	private static $rows = null;

	/**
	 * Hooks the scheduled rebuild and the triggers that schedule it.
	 */
	public static function init() {
		add_action( self::REBUILD_HOOK, array( __CLASS__, 'rebuild_scheduled' ) );
		foreach ( array_keys( self::POST_TYPES ) as $post_type ) {
			add_action( 'save_post_' . $post_type, array( __CLASS__, 'schedule' ) );
		}
		add_action( 'deleted_post', array( __CLASS__, 'on_deleted_post' ), 10, 2 );
		foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'on_term_change' ), 10, 3 );
		}
	}

	/**
	 * Schedules one rebuild a minute from now, unless one is already pending.
	 * A Make batch that saves hundreds of posts causes a single rebuild.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::REBUILD_HOOK ) ) {
			wp_schedule_single_event( time() + self::REBUILD_DELAY, self::REBUILD_HOOK );
		}
	}

	/**
	 * Schedules a rebuild when an indexed post is deleted outright.
	 *
	 * @param int          $post_id Post ID.
	 * @param WP_Post|null $post    Post.
	 */
	public static function on_deleted_post( $post_id, $post = null ) {
		if ( $post instanceof WP_Post && isset( self::POST_TYPES[ $post->post_type ] ) ) {
			self::schedule();
		}
	}

	/**
	 * Schedules a rebuild when a region or family term changes.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function on_term_change( $term_id, $tt_id = 0, $taxonomy = '' ) {
		if ( isset( self::TAXONOMIES[ $taxonomy ] ) ) {
			self::schedule();
		}
	}

	/**
	 * Cron callback.
	 */
	public static function rebuild_scheduled() {
		self::rebuild( true );
	}

	/**
	 * Reads every public post and term the index needs, keyed by kind.
	 *
	 * @return array<string, array<int, object>>
	 */
	public static function fetch_raw() {
		global $wpdb;

		// Meta keys are constants of this class, never input.
		$fields = array(
			'languages'   => array( 'standard_name', 'alternate_names', 'autonym', 'iso_code', 'glottocode', 'speakers_recorded' ),
			'territories' => array( 'endonym' ),
			'fellows'     => array( 'first_name', 'last_name' ),
			'videos'      => array( 'video_title', 'public_status', 'featured_languages' ),
		);

		$raw = array();
		foreach ( self::POST_TYPES as $post_type => $kind ) {
			$keys = $fields[ $post_type ];
			$cols = array();
			foreach ( $keys as $key ) {
				$cols[] = "MAX(CASE WHEN m.meta_key = '{$key}' THEN m.meta_value END) AS `{$key}`";
			}
			$cols = implode( ', ', $cols );
			$in   = "'" . implode( "', '", $keys ) . "'";
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- one bulk read per type; the interpolated parts are this class's constant meta keys.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT p.ID, p.post_name, p.post_title, {$cols}
					FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ({$in})
					WHERE p.post_type = %s AND p.post_status = 'publish'
					GROUP BY p.ID",
					$post_type
				)
			);
			// phpcs:enable
			$raw[ $kind ] = is_array( $rows ) ? $rows : array();
		}

		foreach ( self::TAXONOMIES as $taxonomy => $kind ) {
			$terms        = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			$raw[ $kind ] = is_array( $terms ) ? $terms : array();
		}

		return $raw;
	}

	/**
	 * Splits a comma-separated name list. A name with a bracketed part
	 * ("भोजपुरी (Bhōjpurī)") also yields each part on its own.
	 *
	 * @param mixed $value Raw field value.
	 * @return string[]
	 */
	public static function split_names( $value ) {
		$names = array();
		foreach ( explode( ',', (string) $value ) as $name ) {
			$name = trim( $name );
			if ( '' === $name ) {
				continue;
			}
			$names[] = $name;
			if ( preg_match( '/^(.*?)\s*\(([^)]*)\)\s*$/u', $name, $m ) ) {
				$names[] = trim( $m[1] );
				$names[] = trim( $m[2] );
			}
		}
		return $names;
	}

	/**
	 * Folds a list of strings, dropping empties, duplicates and $except.
	 *
	 * @param array  $values Strings.
	 * @param string $except A folded value to leave out (the row's own name).
	 * @return string[]
	 */
	private static function fold_all( array $values, $except = '' ) {
		$out = array();
		foreach ( $values as $value ) {
			$folded = WT_Search_Resolver::fold( (string) $value );
			if ( '' !== $folded && $folded !== $except ) {
				$out[ $folded ] = true;
			}
		}
		return array_keys( $out );
	}

	/**
	 * The post IDs an ACF relationship meta value holds.
	 *
	 * @param mixed $value Raw meta value.
	 * @return int[]
	 */
	public static function ids( $value ) {
		if ( null === $value || '' === $value ) {
			return array();
		}
		$data = maybe_unserialize( $value );
		$data = is_array( $data ) ? $data : array( $data );
		return array_values( array_filter( array_map( 'intval', $data ) ) );
	}

	/**
	 * One index row.
	 *
	 * @param string $kind  Kind.
	 * @param int    $id    Post or term ID.
	 * @param string $name  Display name.
	 * @param array  $ids   Identifiers.
	 * @param array  $alts  Alternate names.
	 * @param array  $extra Extra keys (c, r, l).
	 * @return array|null Null when the row has no name.
	 */
	private static function row( $kind, $id, $name, array $ids, array $alts, array $extra = array() ) {
		$name   = trim( html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ) );
		$folded = WT_Search_Resolver::fold( $name );
		if ( '' === $folded ) {
			return null;
		}
		return array_merge(
			array(
				'k'  => $kind,
				'id' => (int) $id,
				'n'  => $name,
				'f'  => $folded,
				'i'  => self::fold_all( $ids ),
				'a'  => self::fold_all( $alts, $folded ),
			),
			$extra
		);
	}

	/**
	 * Turns raw rows into index rows, sorted by kind order, then ID.
	 *
	 * @param array<string, array<int, object>> $raw From fetch_raw().
	 * @return array<int, array>
	 */
	public static function build_rows( array $raw ) {
		$rows = array();

		foreach ( $raw['language'] ?? array() as $r ) {
			$name   = trim( (string) ( $r->standard_name ?? '' ) );
			$rows[] = self::row(
				'language',
				$r->ID,
				'' !== $name ? $name : $r->post_title,
				array( $r->post_name, $r->post_title, $r->iso_code ?? '', $r->glottocode ?? '' ),
				array_merge( self::split_names( $r->alternate_names ?? '' ), self::split_names( $r->autonym ?? '' ) ),
				array(
					'c' => (string) $r->post_name,
					'r' => count( self::ids( $r->speakers_recorded ?? null ) ),
				)
			);
		}

		foreach ( $raw['territory'] ?? array() as $r ) {
			$rows[] = self::row( 'territory', $r->ID, $r->post_title, array(), self::split_names( $r->endonym ?? '' ) );
		}

		foreach ( array( 'family', 'region' ) as $kind ) {
			foreach ( $raw[ $kind ] ?? array() as $t ) {
				$rows[] = self::row( $kind, $t->term_id, $t->name, array(), array() );
			}
		}

		foreach ( $raw['fellow'] ?? array() as $r ) {
			$full   = trim( trim( (string) ( $r->first_name ?? '' ) ) . ' ' . trim( (string) ( $r->last_name ?? '' ) ) );
			$rows[] = self::row( 'fellow', $r->ID, '' !== $full ? $full : $r->post_title, array(), array( $r->post_title ) );
		}

		foreach ( $raw['video'] ?? array() as $r ) {
			if ( 'private' === strtolower( trim( (string) ( $r->public_status ?? '' ) ) ) ) {
				continue; // Rule 9.
			}
			$title  = trim( (string) ( $r->video_title ?? '' ) );
			$rows[] = self::row(
				'video',
				$r->ID,
				'' !== $title ? $title : $r->post_title,
				array( $r->post_name ),
				array(),
				array( 'l' => self::ids( $r->featured_languages ?? null ) )
			);
		}

		$rows  = array_values( array_filter( $rows ) );
		$order = array_flip( self::KINDS );
		usort(
			$rows,
			static function ( $a, $b ) use ( $order ) {
				return array( $order[ $a['k'] ], $a['id'] ) <=> array( $order[ $b['k'] ], $b['id'] );
			}
		);
		return $rows;
	}

	/**
	 * Encodes rows as the file's contents.
	 *
	 * @param array $rows Rows from build_rows().
	 * @return string
	 */
	public static function encode( array $rows ) {
		return (string) wp_json_encode( $rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Counts added, removed and changed rows between two indexes, by kind and ID.
	 *
	 * @param array $previous Rows before.
	 * @param array $next     Rows after.
	 * @return array{added:int,removed:int,changed:int}
	 */
	public static function diff( array $previous, array $next ) {
		$key     = static function ( array $rows ) {
			$out = array();
			foreach ( $rows as $row ) {
				$out[ $row['k'] . ':' . $row['id'] ] = $row;
			}
			return $out;
		};
		$old     = $key( $previous );
		$new     = $key( $next );
		$changed = 0;
		foreach ( array_intersect_key( $new, $old ) as $k => $row ) {
			if ( $row !== $old[ $k ] ) {
				++$changed;
			}
		}
		return array(
			'added'   => count( array_diff_key( $new, $old ) ),
			'removed' => count( array_diff_key( $old, $new ) ),
			'changed' => $changed,
		);
	}

	/**
	 * Absolute path of the index file, beside the typeahead's.
	 *
	 * @return string
	 */
	public static function path() {
		return dirname( WT_Typeahead_Index::path() ) . '/' . self::FILE;
	}

	/**
	 * Rows of the current index file, or [] if there is none. When there is
	 * none, a build is scheduled.
	 *
	 * @return array
	 */
	public static function current_rows() {
		if ( null !== self::$rows ) {
			return self::$rows;
		}
		$path = self::path();
		if ( ! file_exists( $path ) ) {
			self::schedule();
			return array();
		}
		$data       = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		self::$rows = is_array( $data ) ? $data : array();
		return self::$rows;
	}

	/**
	 * Replaces the rows current_rows() returns for this request; null reads
	 * the file again. For tests.
	 *
	 * @param array|null $rows Rows.
	 */
	public static function use_rows( $rows ) {
		self::$rows = $rows;
	}

	/**
	 * Builds the index from WordPress and, when $write is true, writes it.
	 *
	 * @param bool $write Write the file; false is a dry run.
	 * @return array{added:int,removed:int,changed:int,total:int,written:bool,kinds:array<string,int>}
	 */
	public static function rebuild( $write ) {
		$rows    = self::build_rows( self::fetch_raw() );
		$path    = self::path();
		$before  = file_exists( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$report  = self::diff( is_array( $before ) ? $before : array(), $rows );
		$json    = self::encode( $rows );
		$same    = file_exists( $path ) && file_get_contents( $path ) === $json; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$written = false;

		if ( $write && ! $same ) {
			$written = WT_Typeahead_Index::write_file( $path, $json );
			if ( ! $written ) {
				error_log( 'wt-search: could not write ' . $path ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			self::$rows = null;
		}

		$report['total']   = count( $rows );
		$report['written'] = $written;
		$report['kinds']   = array_count_values( array_column( $rows, 'k' ) );
		return $report;
	}
}

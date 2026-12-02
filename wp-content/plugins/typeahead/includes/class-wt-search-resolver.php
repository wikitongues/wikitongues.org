<?php
/**
 * Works out what a search names: the answer, the "Also" matches of other
 * kinds, and every match grouped by kind. Pure: it reads index rows from
 * WT_Search_Index and touches nothing else. The rules are plan.md 3.3, and
 * its example cases are the tests (tests/unit/SearchResolverTest.php).
 *
 * @package typeahead
 */

class WT_Search_Resolver {

	/** Match levels, strongest first (rule 2). */
	const LEVELS = array(
		6 => 'exact_identifier',
		5 => 'exact_name',
		4 => 'exact_alternate',
		3 => 'prefix',
		2 => 'all_words',
		1 => 'substring',
	);

	/** Levels at or above this are exact (rule 5). */
	const EXACT = 4;


	/** Shortest query that matches inside a name; shorter ones match only at the start. */
	const MIN_SUBSTRING = 3;

	/** Closest-name suggestions on zero results (rule 8). */
	const MAX_DISTANCE    = 2;
	const MAX_SUGGESTIONS = 5;

	/**
	 * Folds a string for comparison (rule 3): entities decoded, apostrophe
	 * variants and diacritics removed, lower case, spaces collapsed.
	 *
	 * @param string $value Text.
	 * @return string
	 */
	public static function fold( $value ) {
		$s = html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' );
		$s = str_replace( array( '’', '‘', "'", 'ʻ', 'ʼ', '`', '´' ), '', $s );
		if ( class_exists( 'Normalizer' ) ) {
			$decomposed = Normalizer::normalize( $s, Normalizer::FORM_D );
			if ( is_string( $decomposed ) ) {
				$s = (string) preg_replace( '/\p{Mn}+/u', '', $decomposed );
			}
		} elseif ( function_exists( 'remove_accents' ) ) {
			$s = remove_accents( $s );
		}
		$s = mb_strtolower( $s, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $s ) );
	}

	/**
	 * How strongly one row matches a folded query: a key of LEVELS, or 0.
	 *
	 * @param array    $row   Index row.
	 * @param string   $q     Folded query.
	 * @param string[] $words The query's words.
	 * @return int
	 */
	public static function level( array $row, $q, array $words ) {
		$ids  = $row['i'] ?? array();
		$alts = $row['a'] ?? array();
		$name = (string) $row['f'];

		if ( in_array( $q, $ids, true ) ) {
			return 6;
		}
		if ( $q === $name ) {
			return 5;
		}
		if ( in_array( $q, $alts, true ) ) {
			return 4;
		}

		$names = array_merge( array( $name ), $alts );
		foreach ( $names as $candidate ) {
			if ( 0 === strpos( $candidate, $q ) ) {
				return 3;
			}
		}
		if ( count( $words ) > 1 ) {
			foreach ( $names as $candidate ) {
				$all = true;
				foreach ( $words as $word ) {
					if ( false === strpos( $candidate, $word ) ) {
						$all = false;
						break;
					}
				}
				if ( $all ) {
					return 2;
				}
			}
		}
		if ( strlen( $q ) >= self::MIN_SUBSTRING ) {
			foreach ( $names as $candidate ) {
				if ( false !== strpos( $candidate, $q ) ) {
					return 1;
				}
			}
		}
		return 0;
	}

	/**
	 * Resolves a query against index rows.
	 *
	 * @param array  $rows  Index rows (WT_Search_Index::current_rows()).
	 * @param string $query The visitor's query.
	 * @return array{query:string,answer:array|null,level:string,also:array,groups:array<string,array>,suggestions:array,total:int}
	 */
	public static function resolve( array $rows, $query ) {
		$q      = self::fold( $query );
		$result = array(
			'query'       => (string) $query,
			'answer'      => null,
			'level'       => 'none',
			'also'        => array(),
			'groups'      => array(),
			'suggestions' => array(),
			'total'       => 0,
		);
		if ( '' === $q ) {
			return $result;
		}

		$words   = array_values( array_filter( explode( ' ', $q ), static fn( $w ) => '' !== $w ) );
		$matches = array();
		foreach ( $rows as $row ) {
			$level = self::level( $row, $q, $words );
			if ( $level > 0 ) {
				$row['level'] = $level;
				$matches[]    = $row;
			}
		}

		if ( ! $matches ) {
			$result['suggestions'] = self::suggestions( $rows, $q );
			return $result;
		}

		$order = array_flip( WT_Search_Index::KINDS );
		usort(
			$matches,
			static function ( $a, $b ) use ( $order ) {
				return array( $b['level'], $order[ $a['k'] ], ( $b['r'] ?? 0 ) > 0, $a['f'], $a['id'] )
					<=> array( $a['level'], $order[ $b['k'] ], ( $a['r'] ?? 0 ) > 0, $b['f'], $b['id'] );
			}
		);

		$answer = self::answer( $matches );
		if ( null !== $answer ) {
			$result['answer'] = $answer;
			$result['level']  = self::LEVELS[ $answer['level'] ];
			$kinds            = array(
				$answer['k'] => true,
				'video'      => true, // Never a chip: a language card lists its speakers.
			);
			foreach ( $matches as $m ) {
				if ( ! isset( $kinds[ $m['k'] ] ) && self::is_near( $m, $q ) ) {
					$kinds[ $m['k'] ] = true; // One chip per kind: its strongest match.
					$result['also'][] = $m;
				}
			}
		}

		foreach ( WT_Search_Index::KINDS as $kind ) {
			$group = array_values( array_filter( $matches, static fn( $m ) => $m['k'] === $kind ) );
			if ( $group ) {
				$result['groups'][ $kind ] = $group;
			}
		}
		$result['total'] = count( $matches );
		return $result;
	}

	/**
	 * Whether a match can be an "Also" chip (rule 6): exact, or its display
	 * name starts with the query. A prefix of an alternate name is too loose
	 * (`Austronesian` would offer Mor).
	 *
	 * @param array  $m Match.
	 * @param string $q Folded query.
	 * @return bool
	 */
	private static function is_near( array $m, $q ) {
		return $m['level'] >= self::EXACT || ( 3 === $m['level'] && 0 === strpos( (string) $m['f'], $q ) );
	}

	/**
	 * The answer among sorted matches (rule 5), or null.
	 *
	 * @param array $matches Matches, strongest first.
	 * @return array|null
	 */
	private static function answer( array $matches ) {
		$top = $matches[0];
		if ( $top['level'] >= self::EXACT ) {
			foreach ( array_slice( $matches, 1 ) as $m ) {
				if ( $m['k'] === $top['k'] && $m['level'] === $top['level'] ) {
					return null; // A tie of the same kind.
				}
			}
			return $top;
		}

		$all_words = array_values( array_filter( $matches, static fn( $m ) => 2 === $m['level'] ) );
		if ( 1 === count( $all_words ) && 'video' === $all_words[0]['k'] ) {
			return $all_words[0];
		}
		return null;
	}

	/**
	 * Closest names for a query that matched nothing (rule 8). Videos are
	 * left out: a title is too long to be a misspelling of the query.
	 *
	 * @param array  $rows Index rows.
	 * @param string $q    Folded query.
	 * @return array
	 */
	public static function suggestions( array $rows, $q ) {
		$len   = strlen( $q );
		$found = array();
		foreach ( $rows as $row ) {
			if ( 'video' === $row['k'] || abs( strlen( $row['f'] ) - $len ) > self::MAX_DISTANCE ) {
				continue;
			}
			$distance = levenshtein( $q, $row['f'] );
			if ( $distance <= self::MAX_DISTANCE ) {
				$row['distance'] = $distance;
				$found[]         = $row;
			}
		}
		$order = array_flip( WT_Search_Index::KINDS );
		usort(
			$found,
			static function ( $a, $b ) use ( $order ) {
				return array( $a['distance'], $order[ $a['k'] ], $a['f'] ) <=> array( $b['distance'], $order[ $b['k'] ], $b['f'] );
			}
		);
		return array_slice( $found, 0, self::MAX_SUGGESTIONS );
	}

	/**
	 * Post IDs of the given kinds in result order: the answer first, then
	 * each group in kind order. Used by today's results page (searchfilter()).
	 *
	 * @param array    $result From resolve().
	 * @param string[] $kinds  Kinds to include.
	 * @return int[]
	 */
	public static function post_ids( array $result, array $kinds ) {
		$ids = array();
		if ( $result['answer'] && in_array( $result['answer']['k'], $kinds, true ) ) {
			$ids[] = (int) $result['answer']['id'];
		}
		foreach ( $kinds as $kind ) {
			foreach ( $result['groups'][ $kind ] ?? array() as $row ) {
				$ids[] = (int) $row['id'];
			}
		}
		return array_values( array_unique( $ids ) );
	}
}

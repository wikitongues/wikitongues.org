<?php
/**
 * Document versions: helpers for the `document_files` post type.
 *
 * A document (`documents`) is the page; a version (`document_files`) is one
 * language at one semver number, holding any number of PDF files (one per
 * format) and/or a web text. Major numbers are editions, shared by every
 * language of the document. Spec: plan.md, "White paper as a document version".
 *
 * @package Wikitongues
 */

/**
 * A version number as `edition.minor`. Old whole numbers (`2`) read as `2.0`.
 *
 * @param mixed $version Stored value.
 * @return string|null Null when it isn't a version number.
 */
function wt_semver_normalize( $version ) {
	if ( is_int( $version ) ) {
		$version = (string) $version;
	}
	if ( ! is_string( $version ) ) {
		return null;
	}
	$version = trim( $version );
	if ( ! preg_match( '/^(\d+)(?:\.(\d+))?$/', $version, $m ) ) {
		return null;
	}
	return (int) $m[1] . '.' . ( isset( $m[2] ) ? (int) $m[2] : 0 );
}

/**
 * The edition (major number) of a version number, or 0 when it isn't one.
 *
 * @param mixed $version Stored value.
 * @return int
 */
function wt_semver_edition( $version ) {
	$normal = wt_semver_normalize( $version );
	return null === $normal ? 0 : (int) strtok( $normal, '.' );
}

/**
 * Why a version number can't be used, given the editions the document has.
 * A version joins an existing edition or opens the next one. A document's
 * first version may start at any edition: earlier editions aren't online
 * (the toolkit's first version here is 2.0). A saved version keeps its own
 * edition.
 *
 * @param string     $version  Submitted version number.
 * @param array<int> $editions Editions the document's other versions use.
 * @param int        $current  The edition this version is saved with; 0 for a new one.
 * @return string|null Error message, or null when it's fine.
 */
function wt_document_version_error( $version, array $editions, $current = 0 ) {
	$normal = wt_semver_normalize( $version );
	if ( null === $normal ) {
		return 'Use edition.minor, e.g. 2.0 or 2.1.';
	}
	$edition = wt_semver_edition( $normal );
	if ( $edition < 1 ) {
		return 'Editions start at 1.';
	}
	if ( ! $editions ) {
		return null;
	}
	$allowed = $editions;
	if ( $current > 0 ) {
		$allowed[] = (int) $current;
	}
	$next = max( $allowed ) + 1;
	if ( ! in_array( $edition, $allowed, true ) && $edition !== $next ) {
		$allowed = array_values( array_unique( $allowed ) );
		sort( $allowed );
		$label = 1 === count( $allowed ) ? 'edition ' : 'editions ';
		return 'This document has ' . $label . implode( ', ', $allowed ) . '. Use one of those, or ' . $next . ' for a new edition.';
	}
	return null;
}

/**
 * Sort version rows newest first: by semver, then by language name.
 * Rows may carry more keys (the post); they're kept.
 *
 * @template T of array{version:string,lang:string}
 * @param array<int,T> $rows Rows to sort.
 * @return array<int,T>
 */
function wt_document_versions_sort( array $rows ) {
	usort(
		$rows,
		function ( $a, $b ) {
			$by_version = version_compare( (string) $b['version'], (string) $a['version'] );
			return 0 !== $by_version ? $by_version : strcmp( (string) $a['lang'], (string) $b['lang'] );
		}
	);
	return $rows;
}

/**
 * The files of a version, in the editor's order: the first is its primary download.
 *
 * Accepts a version not yet migrated (a single `file` and `format`).
 *
 * @param int $version_id Version post ID.
 * @return array<int,array{format:string,url:string}>
 */
function wt_document_version_files( $version_id ) {
	$files = array();
	$rows  = get_field( 'files', $version_id );
	if ( is_array( $rows ) && $rows ) {
		foreach ( $rows as $row ) {
			$url = wt_document_file_url( $row['file'] ?? null );
			if ( $url ) {
				$files[] = array(
					'format' => (string) ( $row['format'] ?? '' ),
					'url'    => $url,
				);
			}
		}
		return $files;
	}

	$url = wt_document_file_url( get_post_meta( $version_id, 'file', true ) );
	if ( $url ) {
		$files[] = array(
			'format' => (string) get_post_meta( $version_id, 'format', true ),
			'url'    => $url,
		);
	}
	return $files;
}

/**
 * A file field value (URL, ACF array or attachment ID) as a URL.
 *
 * @param mixed $value Field value.
 * @return string
 */
function wt_document_file_url( $value ) {
	if ( is_array( $value ) ) {
		$value = $value['url'] ?? '';
	} elseif ( is_numeric( $value ) && (int) $value > 0 ) {
		$value = wp_get_attachment_url( (int) $value );
	}
	return is_string( $value ) ? $value : '';
}

/**
 * A version's web text, or '' when it has none.
 *
 * @param int $version_id Version post ID.
 * @return string
 */
function wt_document_version_text( $version_id ) {
	$text = get_field( 'text', $version_id );
	return is_string( $text ) && '' !== trim( wp_strip_all_tags( $text ) ) ? $text : '';
}

/**
 * The published versions of a document, newest first.
 *
 * @param int $document_id Document post ID.
 * @return array<int,WP_Post>
 */
function wt_document_versions( $document_id ) {
	$posts = get_posts(
		array(
			'post_type'      => 'document_files',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => 'parent_download',
					'value' => (int) $document_id,
				),
			),
		)
	);

	$rows = array();
	foreach ( $posts as $post ) {
		$rows[] = array(
			'version' => (string) wt_semver_normalize( get_post_meta( $post->ID, 'version', true ) ),
			'lang'    => wt_document_version_language_name( $post->ID ),
			'post'    => $post,
		);
	}

	return array_map(
		function ( $row ) {
			return $row['post'];
		},
		wt_document_versions_sort( $rows )
	);
}

/**
 * The editions a document's versions use, ascending.
 *
 * @param int $document_id Document post ID.
 * @param int $exclude_id  A version to leave out (the one being edited).
 * @return array<int>
 */
function wt_document_editions( $document_id, $exclude_id = 0 ) {
	$editions = array();
	foreach ( wt_document_versions( $document_id ) as $post ) {
		if ( (int) $post->ID === (int) $exclude_id ) {
			continue;
		}
		$edition = wt_semver_edition( get_post_meta( $post->ID, 'version', true ) );
		if ( $edition > 0 ) {
			$editions[ $edition ] = $edition;
		}
	}
	sort( $editions );
	return array_values( $editions );
}

/**
 * A version's language name, e.g. "English".
 *
 * @param int $version_id Version post ID.
 * @return string
 */
function wt_document_version_language_name( $version_id ) {
	$lang_id = (int) get_post_meta( $version_id, 'language', true );
	if ( ! $lang_id ) {
		return '';
	}
	$name = get_field( 'standard_name', $lang_id );
	return $name ? (string) $name : get_the_title( $lang_id );
}

/**
 * A version's reader-facing label, e.g. "English 2.0".
 *
 * @param int $version_id Version post ID.
 * @return string
 */
function wt_document_version_label( $version_id ) {
	return trim( wt_document_version_language_name( $version_id ) . ' ' . wt_semver_normalize( get_post_meta( $version_id, 'version', true ) ) );
}

/**
 * The URL of a version's first file (its primary download), or ''.
 *
 * @param int $version_id Version post ID.
 * @return string
 */
function wt_document_version_first_url( $version_id ) {
	$files = wt_document_version_files( $version_id );
	return $files ? $files[0]['url'] : '';
}

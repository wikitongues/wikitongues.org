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

/**
 * A version's key in the URL hash and the page: language code and number, `eng-2.0`.
 *
 * @param string $lang_code Language code (the language post's title).
 * @param string $version   Version number.
 * @return string
 */
function wt_document_version_key( $lang_code, $version ) {
	return sanitize_title( $lang_code ) . '-' . $version;
}

/**
 * The version whose text to point a reader at when the one they picked has none
 * (rule 1): the same language's closest edition (the newer on a tie), else the
 * same edition in another language, else the selected version.
 *
 * @param array<string,array{lang:string,version:string,has_text:bool}> $versions Keyed by version key.
 * @param string                                                        $key      The version picked.
 * @param string                                                        $selected The document's selected version.
 * @return string|null The key to point at; the version itself when it has text; null when nothing has text.
 */
function wt_document_nearest_text( array $versions, $key, $selected ) {
	if ( ! isset( $versions[ $key ] ) ) {
		return null;
	}
	$picked = $versions[ $key ];
	if ( $picked['has_text'] ) {
		return $key;
	}
	$edition = wt_semver_edition( $picked['version'] );

	$best       = null;
	$best_score = null;
	foreach ( $versions as $other_key => $other ) {
		if ( ! $other['has_text'] || $other['lang'] !== $picked['lang'] ) {
			continue;
		}
		// Closest edition first; on a tie, the newer version.
		$score = array( abs( wt_semver_edition( $other['version'] ) - $edition ), $other['version'] );
		if ( null === $best_score || $score[0] < $best_score[0] || ( $score[0] === $best_score[0] && version_compare( $score[1], $best_score[1], '>' ) ) ) {
			$best       = $other_key;
			$best_score = $score;
		}
	}
	if ( null !== $best ) {
		return (string) $best;
	}

	foreach ( $versions as $other_key => $other ) {
		if ( $other['has_text'] && wt_semver_edition( $other['version'] ) === $edition ) {
			return (string) $other_key;
		}
	}

	if ( isset( $versions[ $selected ] ) && $versions[ $selected ]['has_text'] ) {
		return $selected;
	}
	return null;
}

/**
 * Whether a document's page has the Document Text layout, which shows the text.
 *
 * @param int $document_id Document post ID.
 * @return bool
 */
function wt_document_has_text_layout( $document_id ) {
	$rows = get_field( 'main_content', $document_id );
	if ( ! is_array( $rows ) ) {
		return false;
	}
	foreach ( $rows as $row ) {
		if ( 'document_text_layout' === ( $row['acf_fc_layout'] ?? '' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Everything the document page needs about its versions, newest first.
 *
 * @param int $document_id Document post ID.
 * @return array{selected:string,newest_edition:int,has_text:bool,versions:array<string,array<string,mixed>>}
 */
function wt_document_reader( $document_id ) {
	// The header, the text module and the table all read this on one page.
	static $cache = array();
	if ( isset( $cache[ $document_id ] ) ) {
		return $cache[ $document_id ];
	}

	$selected_post = get_field( 'selected_file', $document_id );
	$selected_id   = $selected_post instanceof WP_Post ? (int) $selected_post->ID : (int) $selected_post;

	$versions = array();
	$newest   = 0;
	$selected = '';
	foreach ( wt_document_versions( $document_id ) as $post ) {
		$version   = (string) wt_semver_normalize( get_post_meta( $post->ID, 'version', true ) );
		$lang_id   = (int) get_post_meta( $post->ID, 'language', true );
		$lang_code = $lang_id ? get_the_title( $lang_id ) : 'und';
		$key       = wt_document_version_key( $lang_code, $version );
		$text      = wt_document_version_text( $post->ID );
		$edition   = wt_semver_edition( $version );
		$newest    = max( $newest, $edition );

		$versions[ $key ] = array(
			'id'        => (int) $post->ID,
			'key'       => $key,
			'lang'      => $lang_code,
			'lang_name' => wt_document_version_language_name( $post->ID ),
			'version'   => $version,
			'edition'   => $edition,
			'label'     => trim( wt_document_version_language_name( $post->ID ) . ' ' . $version ),
			'has_text'  => '' !== $text,
			'text'      => $text,
			'files'     => wt_document_version_files( $post->ID ),
		);
		if ( (int) $post->ID === $selected_id ) {
			$selected = $key;
		}
	}

	if ( '' === $selected && $versions ) {
		$selected = (string) array_key_first( $versions );
	}

	$has_text = false;
	foreach ( $versions as $key => $v ) {
		$versions[ $key ]['latest']  = $v['edition'] === $newest;
		$versions[ $key ]['nearest'] = wt_document_nearest_text( $versions, $key, $selected );
		$has_text                    = $has_text || $v['has_text'];
	}

	$cache[ $document_id ] = array(
		'selected'       => $selected,
		'newest_edition' => $newest,
		'has_text'       => $has_text,
		'versions'       => $versions,
	);
	return $cache[ $document_id ];
}

/**
 * A gateway download link's attributes for one file of a version, or a plain
 * link when the gateway is off. Null when the version's policy is disabled.
 *
 * @param int    $version_id Version post ID.
 * @param string $format     File format ('' for the first file).
 * @param string $url        The file's direct URL (used when the gateway is off).
 * @param string $source     GA4 download source (banner, resource-page…).
 * @return array<string,string>|null Attribute name => value.
 */
function wt_document_download_attrs( $version_id, $format, $url, $source ) {
	$gateway_active = shortcode_exists( 'gateway_download' ) && defined( 'GATEWAY_ENABLED' ) && GATEWAY_ENABLED;
	if ( ! $gateway_active ) {
		return array( 'href' => $url );
	}

	$policy = \WT\DownloadGateway\PolicyResolver::resolve( $version_id );
	if ( \WT\DownloadGateway\SettingsRepository::POLICY_DISABLED === $policy ) {
		return null;
	}
	$intake = \WT\DownloadGateway\IntakeResolver::resolve( $version_id );
	$href   = rest_url( GATEWAY_REST_NAMESPACE . '/download/' . $version_id );
	if ( '' !== $format ) {
		$href = add_query_arg( 'file', rawurlencode( $format ), $href );
	}

	return array(
		'href'                 => $href,
		'class'                => 'gateway-download-link',
		'data-post-id'         => (string) $version_id,
		'data-file-format'     => $format,
		'data-policy'          => (string) $policy,
		'data-post-type'       => 'document_files',
		'data-intake-set'      => is_array( $intake ) ? (string) $intake['set'] : '',
		'data-intake-always'   => ( is_array( $intake ) && $intake['always'] ) ? '1' : '0',
		'data-download-source' => $source,
	);
}

/**
 * Attributes as an HTML string, escaped.
 *
 * @param array<string,string> $attrs Attribute name => value.
 * @return string
 */
function wt_html_attrs( array $attrs ) {
	$out = '';
	foreach ( $attrs as $name => $value ) {
		$out .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
	}
	return $out;
}

/**
 * A media library file's size for display ("1.4 MB"), or '' when unknown.
 *
 * @param string $url File URL.
 * @return string
 */
function wt_document_file_size( $url ) {
	$attachment_id = attachment_url_to_postid( $url );
	$path          = $attachment_id ? get_attached_file( $attachment_id ) : '';
	if ( ! $path || ! file_exists( $path ) ) {
		return '';
	}
	return (string) size_format( (int) filesize( $path ), 1 );
}

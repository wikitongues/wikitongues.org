<?php
/**
 * DocumentFileResolver — resolves file URLs for document versions (document_files posts).
 *
 * A version holds its PDFs in the `files` repeater, one row per format
 * (A4, Letter, Mobile). A download names the version and, optionally, the
 * format; without a format, or with one the version doesn't have, it gets the
 * version's first file.
 *
 * Two older shapes are still accepted, so links keep working whichever order
 * the code and the migration (`wp wt migrate-document-versions`) land in:
 *   - a version not yet migrated keeps a single ACF `file` field;
 *   - a version merged away by the migration is trashed with `_merged_into`
 *     (the version that now holds its file) and `_merged_format`.
 *
 * @package WT\DownloadGateway
 */

namespace WT\DownloadGateway;

class DocumentFileResolver implements FileResolver {

	/** Meta key on a merged-away version: the version that now holds its file. */
	const MERGED_INTO_META = '_merged_into';

	/** Meta key on a merged-away version: the format its file had. */
	const MERGED_FORMAT_META = '_merged_format';

	public function resolve( int $post_id, ?string $file_format = null ): ?string {
		$merged_into = (int) get_post_meta( $post_id, self::MERGED_INTO_META, true );
		if ( $merged_into > 0 && $merged_into !== $post_id ) {
			$format = $file_format ?? (string) get_post_meta( $post_id, self::MERGED_FORMAT_META, true );
			return $this->resolve( $merged_into, '' === $format ? null : $format );
		}

		$rows = get_field( 'files', $post_id );
		if ( is_array( $rows ) && array() !== $rows ) {
			$url = self::pick( $rows, $file_format );
			if ( null === $url ) {
				Logger::error( "DocumentFileResolver: no usable file in the files of post {$post_id}." );
			}
			return $url;
		}

		// Not migrated yet: the single `file` field.
		$url = self::to_url( get_field( 'file', $post_id ) );
		if ( null === $url ) {
			Logger::debug( "DocumentFileResolver: no file for post {$post_id}." );
		}
		return $url;
	}

	/**
	 * Pick a file URL from a version's `files` rows.
	 *
	 * @param array<int,mixed> $rows        Repeater rows: each `format` and `file`.
	 * @param string|null      $file_format The format asked for, or null for the first file.
	 * @return string|null
	 */
	public static function pick( array $rows, ?string $file_format ): ?string {
		$first = null;
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$url = self::to_url( $row['file'] ?? null );
			if ( null === $url ) {
				continue;
			}
			if ( null === $file_format || '' === $file_format ) {
				return $url;
			}
			if ( null === $first ) {
				$first = $url;
			}
			if ( strcasecmp( (string) ( $row['format'] ?? '' ), $file_format ) === 0 ) {
				return $url;
			}
		}
		return $first;
	}

	/**
	 * A file field value as a URL: ACF returns a URL, an array, or (with no
	 * field definition loaded) the raw attachment ID.
	 *
	 * @param mixed $value Field value.
	 * @return string|null
	 */
	private static function to_url( $value ): ?string {
		if ( is_array( $value ) ) {
			$value = $value['url'] ?? null;
		} elseif ( is_numeric( $value ) && (int) $value > 0 ) {
			$value = wp_get_attachment_url( (int) $value );
		}
		if ( ! is_string( $value ) || '' === $value ) {
			return null;
		}
		return $value;
	}

	public function storage_type(): string {
		return 'media';
	}
}

<?php
/**
 * WP-CLI: move document versions to one post per version.
 *
 * Before: one `document_files` post per format, each with a single `file`,
 * and whole-number versions. After: one post per version, its PDFs in the
 * `files` repeater, numbered `edition.minor`. Planning is in
 * migrate-document-versions-helpers.php.
 *
 * Refresh from production first (CLAUDE.md, "Database changes"), then run
 * local → staging → production.
 *
 * @package Wikitongues
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Merge per-format version posts and renumber versions.
 *
 * Keyed on post IDs. Dry run by default; a second run makes 0 changes.
 * Merged-away posts are trashed (not deleted) with `_merged_into` and
 * `_merged_format`, so their download links and event history still resolve.
 *
 * ## OPTIONS
 *
 * [--execute]
 * : Write the changes. Without it the command only reports what it would do.
 *
 * ## EXAMPLES
 *
 *     wp wt migrate-document-versions --allow-root
 *     wp wt migrate-document-versions --execute --allow-root
 *
 * @param array<int,string>    $args       Positional arguments (unused).
 * @param array<string,string> $assoc_args Associative arguments.
 * @return void
 */
function wt_migrate_document_versions( $args, $assoc_args ) {
	$execute = isset( $assoc_args['execute'] );

	if ( ! function_exists( 'acf_get_field' ) || ! acf_get_field( WT_DOCUMENT_VERSION_FIELD_FILES ) ) {
		WP_CLI::error( 'Field `files` is not registered: sync the "Post type: Document Versions" field group first.' );
	}

	$posts = get_posts(
		array(
			'post_type'      => 'document_files',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	$versions = array();
	foreach ( $posts as $post ) {
		if ( get_post_meta( $post->ID, '_merged_into', true ) ) {
			continue;
		}
		$versions[] = array(
			'id'        => (int) $post->ID,
			'parent'    => (int) get_post_meta( $post->ID, 'parent_download', true ),
			'language'  => (int) get_post_meta( $post->ID, 'language', true ),
			'version'   => get_post_meta( $post->ID, 'version', true ),
			'format'    => (string) get_post_meta( $post->ID, 'format', true ),
			'file'      => (int) get_post_meta( $post->ID, 'file', true ),
			'has_files' => (int) get_post_meta( $post->ID, 'files', true ) > 0,
			'policy'    => (string) get_post_meta( $post->ID, '_gateway_gate_policy', true ),
		);
	}

	$selected = array();
	foreach ( get_posts(
		array(
			'post_type'      => 'documents',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	) as $doc_id ) {
		$selected[ (int) $doc_id ] = (int) get_post_meta( $doc_id, 'selected_file', true );
	}

	$plan = wt_document_versions_migration_plan( $versions, $selected );

	WP_CLI::log( $execute ? 'Migrating document versions.' : 'Dry run: pass --execute to write.' );

	foreach ( $plan['conflicts'] as $line ) {
		WP_CLI::warning( 'Skipped. ' . $line );
	}
	foreach ( $plan['warnings'] as $line ) {
		WP_CLI::warning( $line );
	}

	$changes = 0;

	foreach ( $plan['renumber'] as $id => $version ) {
		WP_CLI::log( "Post {$id}: version " . get_post_meta( $id, 'version', true ) . " → {$version}" );
		if ( $execute ) {
			update_field( 'field_67d59940af084', $version, $id );
		}
		++$changes;
	}

	foreach ( $plan['merge'] as $target => $merge ) {
		$formats = implode( ', ', array_column( $merge['files'], 'format' ) );
		$absorb  = $merge['absorb'] ? '; trash ' . implode( ', ', $merge['absorb'] ) . " (merged into {$target})" : '';
		WP_CLI::log( "Post {$target}: files [{$formats}]{$absorb}" );
		++$changes;
		if ( ! $execute ) {
			continue;
		}

		$rows = array();
		foreach ( $merge['files'] as $file ) {
			$rows[] = array(
				WT_DOCUMENT_VERSION_FIELD_FORMAT => $file['format'],
				'field_6016fe4c48d7'             => $file['file'],
			);
		}
		update_field( WT_DOCUMENT_VERSION_FIELD_FILES, $rows, $target );

		foreach ( $merge['absorb'] as $absorbed_id ) {
			update_post_meta( $absorbed_id, '_merged_into', $target );
			update_post_meta( $absorbed_id, '_merged_format', (string) get_post_meta( $absorbed_id, 'format', true ) );
			wp_trash_post( $absorbed_id );
		}

		// Re-save so the title drops the format (auto_generate_document_file_title).
		wp_update_post( array( 'ID' => $target ) );
	}

	foreach ( $plan['repoint'] as $doc_id => $target ) {
		WP_CLI::log( "Document {$doc_id}: selected_file → {$target}" );
		if ( $execute ) {
			update_field( 'field_67d9a23346fef', $target, $doc_id );
		}
		++$changes;
	}

	if ( 0 === $changes ) {
		WP_CLI::success( 'Nothing to change.' );
		return;
	}
	WP_CLI::success( ( $execute ? 'Made ' : 'Would make ' ) . $changes . ' change(s).' );
}

WP_CLI::add_command( 'wt migrate-document-versions', 'wt_migrate_document_versions' );

<?php
/**
 * WP-CLI: move posts from a replaced Airtable record to its replacement.
 *
 * @package Wikitongues
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Move `_airtable_record_id` from an old record ID to a new one.
 *
 * For a place whose Airtable record was replaced by a new one (plan 2.2: the
 * 15 coded places now in Nations). Matched by the old ID, never by title, on
 * any post type. Dry run by default; a second run reports every move done.
 * Pause the Make Territories sync while it runs: an edit to an old record
 * afterwards would create a new draft post for it.
 *
 * ## OPTIONS
 *
 * --file=<path>
 * : JSON array of moves: [{"from": "recOLD…", "to": "recNEW…", "name": "Guam"}, ...].
 *   The name is a label for the log; nothing matches on it.
 *
 * [--execute]
 * : Write the new IDs. Without it the command only reports what it would do.
 *
 * ## EXAMPLES
 *
 *     wp wt restamp-airtable-ids --file=coded-places.json --allow-root
 *     wp wt restamp-airtable-ids --file=coded-places.json --execute --allow-root
 *
 * @param array<int,string>    $args       Positional arguments (unused).
 * @param array<string,string> $assoc_args Associative arguments.
 * @return void
 */
function wt_restamp_airtable_ids( $args, $assoc_args ) {
	global $wpdb;
	$execute = isset( $assoc_args['execute'] );
	$file    = $assoc_args['file'] ?? '';

	if ( ! is_readable( $file ) ) {
		WP_CLI::error( "Cannot read {$file}." );
	}
	$decoded = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $decoded ) ) {
		WP_CLI::error( 'The file is not a JSON array.' );
	}

	$moves = array();
	foreach ( $decoded as $row ) {
		$from = trim( (string) ( $row['from'] ?? '' ) );
		$to   = trim( (string) ( $row['to'] ?? '' ) );
		if ( ! preg_match( '/^rec[A-Za-z0-9]{14}$/', $from ) || ! preg_match( '/^rec[A-Za-z0-9]{14}$/', $to ) || $from === $to ) {
			WP_CLI::error( 'Every move needs two different Airtable record IDs: ' . wp_json_encode( $row ) );
		}
		$moves[] = array(
			'from' => $from,
			'to'   => $to,
			'name' => trim( (string) ( $row['name'] ?? '' ) ),
		);
	}

	$ids     = array_merge( array_column( $moves, 'from' ), array_column( $moves, 'to' ) );
	$holders = array();
	foreach ( $ids as $id ) {
		$post_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT m.post_id FROM {$wpdb->postmeta} m
				JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = '_airtable_record_id' AND m.meta_value = %s
				AND p.post_status NOT IN ('trash', 'auto-draft', 'inherit')
				LIMIT 1",
				$id
			)
		);
		if ( $post_id ) {
			$holders[ $id ] = $post_id;
		}
	}

	$plan = wt_plan_airtable_id_restamps( $moves, $holders );

	foreach ( $plan['restamp'] as $post_id => $record_id ) {
		WP_CLI::log( sprintf( '%s post %d (%s) → %s', $execute ? 'Moved' : 'Would move', $post_id, get_the_title( $post_id ), $record_id ) );
		if ( $execute ) {
			update_post_meta( $post_id, '_airtable_record_id', $record_id );
		}
	}
	foreach ( array( 'conflicts', 'missing' ) as $kind ) {
		foreach ( $plan[ $kind ] as $line ) {
			WP_CLI::warning( "{$kind}: {$line}" );
		}
	}
	WP_CLI::success(
		sprintf(
			'%d %s, %d already moved, %d conflicts, %d missing.',
			count( $plan['restamp'] ),
			$execute ? 'moved' : 'to move (dry run)',
			$plan['already'],
			count( $plan['conflicts'] ),
			count( $plan['missing'] )
		)
	);
}

WP_CLI::add_command( 'wt restamp-airtable-ids', 'wt_restamp_airtable_ids' );

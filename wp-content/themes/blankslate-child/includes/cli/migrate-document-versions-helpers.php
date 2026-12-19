<?php
/**
 * Pure planning for `wp wt migrate-document-versions` (no WordPress calls),
 * so the plan is unit-tested and the command only applies it.
 *
 * @package Wikitongues
 */

/**
 * Plan the move to one post per version.
 *
 * Version posts that differ only by format (same document, language and
 * version number) merge into the lowest post ID: its `files` rows list every
 * member's file, in post ID order. The others are trashed with `_merged_into`.
 * Whole-number versions become `edition.minor` (`2` → `2.0`). Documents whose
 * `selected_file` points at a merged-away post move to the post it merged into.
 *
 * A group that can't merge cleanly (a member already has `files`, a member has
 * no file, or two members share a format) is reported and left alone.
 *
 * @param array<int,array{id:int,parent:int,language:int,version:mixed,format:string,file:int,has_files:bool,policy:string}> $versions Live (untrashed, unmerged) version posts.
 * @param array<int,int> $selected Document ID → its `selected_file` post ID.
 * @return array{renumber:array<int,string>,merge:array<int,array{files:array<int,array{format:string,file:int}>,absorb:array<int,int>}>,repoint:array<int,int>,conflicts:array<int,string>,warnings:array<int,string>}
 */
function wt_document_versions_migration_plan( array $versions, array $selected ) {
	$plan = array(
		'renumber'  => array(),
		'merge'     => array(),
		'repoint'   => array(),
		'conflicts' => array(),
		'warnings'  => array(),
	);

	$groups = array();
	foreach ( $versions as $v ) {
		$normal = wt_semver_normalize( $v['version'] );
		if ( null === $normal ) {
			$plan['conflicts'][] = "Post {$v['id']}: version '{$v['version']}' isn't a number; fix it by hand.";
			continue;
		}
		if ( (string) $v['version'] !== $normal ) {
			$plan['renumber'][ $v['id'] ] = $normal;
		}
		$groups[ $v['parent'] . '|' . $v['language'] . '|' . $normal ][] = $v;
	}

	foreach ( $groups as $members ) {
		usort(
			$members,
			function ( $a, $b ) {
				return $a['id'] <=> $b['id'];
			}
		);
		$ids    = array_column( $members, 'id' );
		$target = $ids[0];

		if ( count( $members ) === 1 ) {
			if ( ! $members[0]['has_files'] && $members[0]['file'] > 0 ) {
				$plan['merge'][ $target ] = array(
					'files'  => array(
						array(
							'format' => $members[0]['format'],
							'file'   => $members[0]['file'],
						),
					),
					'absorb' => array(),
				);
			}
			continue;
		}

		$label = 'Posts ' . implode( ', ', $ids );
		if ( in_array( true, array_column( $members, 'has_files' ), true ) ) {
			$plan['conflicts'][] = "{$label}: one already has files; merge by hand.";
			continue;
		}
		$formats = array_column( $members, 'format' );
		if ( count( array_unique( $formats ) ) !== count( $formats ) ) {
			$plan['conflicts'][] = "{$label}: two share a format; merge by hand.";
			continue;
		}
		if ( in_array( 0, array_column( $members, 'file' ), true ) ) {
			$plan['conflicts'][] = "{$label}: one has no file; merge by hand.";
			continue;
		}
		if ( count( array_unique( array_column( $members, 'policy' ) ) ) > 1 ) {
			$plan['warnings'][] = "{$label}: gate policies differ; post {$target}'s now covers every file.";
		}

		$files = array();
		foreach ( $members as $m ) {
			$files[] = array(
				'format' => $m['format'],
				'file'   => $m['file'],
			);
		}
		$absorb                   = array_slice( $ids, 1 );
		$plan['merge'][ $target ] = array(
			'files'  => $files,
			'absorb' => $absorb,
		);

		foreach ( $absorb as $absorbed_id ) {
			unset( $plan['renumber'][ $absorbed_id ] );
		}
		foreach ( $selected as $doc_id => $selected_id ) {
			if ( in_array( (int) $selected_id, $absorb, true ) ) {
				$plan['repoint'][ $doc_id ] = $target;
			}
		}
	}

	return $plan;
}

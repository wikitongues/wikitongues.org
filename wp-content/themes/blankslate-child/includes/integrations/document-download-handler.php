<?php
/**
 * Document versions in the admin: titles, the version number, validation.
 *
 * Helpers live in includes/template/document-versions.php.
 *
 * @package Wikitongues
 */

// ACF field keys of the "Post type: Document Versions" group.
const WT_DOCUMENT_VERSION_FIELD_PARENT   = 'field_67d59913af082';
const WT_DOCUMENT_VERSION_FIELD_LANGUAGE = 'field_67d59952af085';
const WT_DOCUMENT_VERSION_FIELD_FILES    = 'field_c251e71b14ff';
const WT_DOCUMENT_VERSION_FIELD_FORMAT   = 'field_f30c1204f25c';
const WT_DOCUMENT_VERSION_FIELD_TEXT     = 'field_a38edc5f4147';

/**
 * Title a version from its document, number and language: `Toolkit_v2.0_eng`.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @return void
 */
function auto_generate_document_file_title( $post_id, $post ) {
	if ( 'document_files' !== $post->post_type || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$parent   = (int) get_post_meta( $post_id, 'parent_download', true );
	$version  = wt_semver_normalize( get_post_meta( $post_id, 'version', true ) );
	$language = (int) get_post_meta( $post_id, 'language', true );
	if ( ! $parent || ! $version || ! $language ) {
		return;
	}

	$new_title = get_the_title( $parent ) . '_v' . $version . '_' . get_the_title( $language );
	if ( $new_title === $post->post_title ) {
		return;
	}

	remove_action( 'save_post', 'auto_generate_document_file_title', 20 );
	wp_update_post(
		array(
			'ID'         => $post_id,
			'post_title' => $new_title,
			'post_name'  => sanitize_title( $new_title ),
		)
	);
	add_action( 'save_post', 'auto_generate_document_file_title', 20, 2 );
}
// After ACF saves its fields (priority 10), so the title reads the new values.
add_action( 'save_post', 'auto_generate_document_file_title', 20, 2 );

/**
 * Store version numbers as `edition.minor`.
 *
 * @param mixed $value Submitted value.
 * @return mixed
 */
function wt_document_version_normalize_on_save( $value ) {
	$normal = wt_semver_normalize( $value );
	return null === $normal ? $value : $normal;
}
add_filter( 'acf/update_value/key=field_67d59940af084', 'wt_document_version_normalize_on_save' );

/**
 * Validate a version number: `edition.minor`, an existing edition or the next
 * one, and unique for its document and language.
 *
 * @param mixed  $valid      Current validity.
 * @param mixed  $value      Submitted value.
 * @param array  $field      Field settings.
 * @param string $input_name Input name.
 * @return mixed
 */
function validate_unique_document_file( $valid, $value, $field, $input_name ) {
	if ( true !== $valid || 'version' !== ( $field['name'] ?? '' ) || 'document_files' !== get_post_type( (int) ( $_POST['post_ID'] ?? 0 ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ACF verified the nonce.
		return $valid;
	}

	$post_id  = (int) ( $_POST['post_ID'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$parent   = (int) ( $_POST['acf'][ WT_DOCUMENT_VERSION_FIELD_PARENT ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$language = (int) ( $_POST['acf'][ WT_DOCUMENT_VERSION_FIELD_LANGUAGE ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! $parent ) {
		return $valid;
	}

	$current = $post_id ? wt_semver_edition( get_post_meta( $post_id, 'version', true ) ) : 0;
	$error   = wt_document_version_error( (string) $value, wt_document_editions( $parent, $post_id ), $current );
	if ( null !== $error ) {
		return $error;
	}

	$normal = wt_semver_normalize( $value );
	foreach ( wt_document_versions( $parent ) as $other ) {
		if ( (int) $other->ID === $post_id ) {
			continue;
		}
		if ( (int) get_post_meta( $other->ID, 'language', true ) === $language
			&& wt_semver_normalize( get_post_meta( $other->ID, 'version', true ) ) === $normal ) {
			return 'This document already has ' . wt_document_version_label( $other->ID ) . '. A correction is a minor bump on that version.';
		}
	}

	return $valid;
}
add_filter( 'acf/validate_value', 'validate_unique_document_file', 10, 4 );

/**
 * A version needs files, a text, or both.
 *
 * @return void
 */
function wt_document_version_require_content() {
	if ( 'document_files' !== get_post_type( (int) ( $_POST['post_ID'] ?? 0 ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ACF verified the nonce.
		return;
	}
	$files = $_POST['acf'][ WT_DOCUMENT_VERSION_FIELD_FILES ] ?? array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$text  = (string) ( $_POST['acf'][ WT_DOCUMENT_VERSION_FIELD_TEXT ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$files = is_array( $files ) ? $files : array();

	$formats = array();
	foreach ( $files as $row ) {
		$format = is_array( $row ) ? (string) ( $row[ WT_DOCUMENT_VERSION_FIELD_FORMAT ] ?? '' ) : '';
		if ( isset( $formats[ $format ] ) ) {
			acf_add_validation_error( '', 'Each format can appear once: ' . $format . ' is listed twice.' );
			return;
		}
		$formats[ $format ] = true;
	}

	if ( ! $files && '' === trim( wp_strip_all_tags( $text ) ) ) {
		acf_add_validation_error( '', 'Add at least one file or a text.' );
	}
}
add_action( 'acf/validate_save_post', 'wt_document_version_require_content' );

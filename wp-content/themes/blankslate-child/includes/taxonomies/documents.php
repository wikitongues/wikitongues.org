<?php
// Register Document Post Type
add_action( 'init', 'register_documents_post_type' );
function register_documents_post_type() {
	$args = array(
		'label'        => 'Documents',
		'public'       => true,
		'has_archive'  => true,
		'supports'     => array( 'title', 'thumbnail' ),
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-download',
	);

	register_post_type( 'documents', $args );
}

// Register the Document Versions post type (slug `document_files`, kept for history).
// One post per version: a language at a semver number, with its PDFs and/or text.
add_action( 'init', 'register_document_file_post_type' );
function register_document_file_post_type() {
	$args = array(
		'label'       => 'Document Versions',
		'labels'      => array(
			'name'          => 'Document Versions',
			'singular_name' => 'Document Version',
			'add_new_item'  => 'Add Document Version',
			'edit_item'     => 'Edit Document Version',
			'all_items'     => 'Document Versions',
		),
		'public'      => false,
		'show_ui'     => true,
		'has_archive' => false,
		// Revisions keep a corrected version's earlier text (a minor bump is edited in place).
		'supports'    => array( 'revisions' ),
		'menu_icon'   => 'dashicons-media-document',
	);

	register_post_type( 'document_files', $args );
}

// ====================
// Manage Custom Columns
// ====================
// Add custom columns to the 'document_files' post type
add_filter( 'manage_document_files_posts_columns', 'add_document_files_custom_columns' );
function add_document_files_custom_columns( $columns ) {
	unset( $columns['date'] );
	$columns['parent_download'] = __( 'Version of', 'document_files' );
	$columns['version']         = __( 'Version', 'document_files' );
	$columns['language']        = __( 'Language', 'document_files' );
	$columns['format']          = __( 'Files', 'document_files' );
	$columns['text']            = __( 'Text', 'document_files' );
	$columns['version_date']    = __( 'Version Date', 'document_files' );

	return $columns;
}

add_action( 'manage_document_files_posts_custom_column', 'fill_document_files_custom_columns', 10, 2 );
function fill_document_files_custom_columns( $column, $post_id ) {
	switch ( $column ) {
		case 'parent_download':
			$document_files = get_field( $column, $post_id );
			echo esc_html( $document_files ? $document_files->post_title : '' );
			break;

		case 'version':
			echo esc_html( (string) wt_semver_normalize( get_post_meta( $post_id, 'version', true ) ) );
			break;

		case 'version_date':
			$version_date = get_field( $column, $post_id );
			echo esc_html( $version_date );
			break;

		case 'language':
			$language = get_field( $column, $post_id );
			echo esc_html( $language ? $language->post_title : '' );
			break;

		case 'format':
			echo esc_html( implode( ' · ', wp_list_pluck( wt_document_version_files( $post_id ), 'format' ) ) );
			break;

		case 'text':
			echo '' !== wt_document_version_text( $post_id ) ? '✓' : '';
			break;
	}
}

add_filter( 'manage_edit-document_files_sortable_columns', 'make_document_files_columns_sortable' );
function make_document_files_columns_sortable( $columns ) {
	$columns['parent_download'] = 'parent_download';
	$columns['version']         = 'version';
	$columns['version_date']    = 'version_date';
	$columns['language']        = 'language';
	return $columns;
}

// ====================
// Handle Sorting by Custom Fields
// ====================
// // Modify the query to sort by custom fields
add_action( 'pre_get_posts', 'document_files_custom_column_orderby' );
function document_files_custom_column_orderby( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$orderby = $query->get( 'orderby' );
	$order   = $query->get( 'order' ) ? $query->get( 'order' ) : 'ASC';

	if ( in_array( $orderby, array( 'parent_download', 'version', 'version_date', 'language' ), true ) ) {
		$query->set( 'meta_key', $orderby );
		$query->set( 'orderby', 'meta_value' );
	}
}

add_filter( 'acf/fields/post_object/query/name=selected_file', 'filter_selected_file_options', 10, 3 );
function filter_selected_file_options( $args, $field, $post_id ) {
	// Ensure this only runs in admin
	if ( ! is_admin() ) {
		return $args;
	}

	// Current document post ID
	$current_document_id = $post_id;

	// Find document files associated with this document
	$associated_file_ids = get_posts(
		array(
			'post_type'      => 'document_files',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => 'parent_download', // the field in document_files relating to document
					'value'   => $current_document_id,
					'compare' => '=',
				),
			),
		)
	);

	// Modify the query to only show associated files
	if ( ! empty( $associated_file_ids ) ) {
		$args['post__in'] = $associated_file_ids;
	} else {
		// No files associated, return empty
		$args['post__in'] = array( 0 );
	}

	return $args;
}

<?php
/**
 * Document Text: the web text of the version a visitor is reading.
 *
 * The server renders the document's selected version. Each version's text
 * (or, for a version without one, a pointer to the nearest version that has
 * one) waits in a <template>; js/document-text.js swaps it in when the URL
 * hash or the versions table names another version. Browsers never send the
 * hash, so the server can't render it. Spec: plan.md, "White paper as a
 * document version", rules 1, 2 and 10.
 */

if ( ! is_singular( 'documents' ) ) {
	return;
}

$reader = wt_document_reader( get_the_ID() );
if ( ! $reader['has_text'] || '' === $reader['selected'] ) {
	return; // No version has text: the page is the header and the table.
}

$versions  = $reader['versions'];
$active    = $versions[ $reader['selected'] ];
$others    = count( $versions ) - 1;
$wt_doc_ui = function ( $v ) use ( $versions ) {
	if ( $v['has_text'] ) {
		return $v['text'];
	}
	$nearest = $v['nearest'] && isset( $versions[ $v['nearest'] ] ) ? $versions[ $v['nearest'] ] : null;
	$out     = '<p class="wt_document-text__none">This version has no web text.';
	if ( $nearest ) {
		$out .= ' <a href="#' . esc_attr( $nearest['key'] ) . '" data-read="' . esc_attr( $nearest['key'] ) . '">Read '
			. esc_html( $nearest['version'] ) . ' in ' . esc_html( $nearest['lang_name'] ) . ' →</a>';
	}
	return $out . '</p>';
};

wp_enqueue_script( 'wt-document-text', get_stylesheet_directory_uri() . '/js/document-text.js', array(), wp_get_theme()->get( 'Version' ), true );
?>
<section class="wt_document-text" id="document-text" data-selected="<?php echo esc_attr( $reader['selected'] ); ?>">
	<p class="wt_document-text__bar" aria-live="polite">
		Reading <strong data-bar-label><?php echo esc_html( $active['label'] ); ?></strong>
		· <span data-bar-edition>Edition <?php echo esc_html( (string) $active['edition'] ); ?></span>
		<span class="wt_document-chip" data-bar-latest<?php echo $active['latest'] ? '' : ' hidden'; ?>>Latest</span>
		<?php if ( $others > 0 ) : ?>
			· <a href="#document-versions" data-bar-others><?php echo esc_html( $others . ' other version' . ( 1 === $others ? '' : 's' ) ); ?> ↓</a>
		<?php endif; ?>
		<a href="#document-versions" data-bar-pdf hidden>· PDF of this version in the table ↓</a>
	</p>
	<div class="wt_prose wt_prose--lede wt_document-text__body" data-document-text>
		<?php echo wp_kses_post( $wt_doc_ui( $active ) ); ?>
	</div>
	<?php foreach ( $versions as $v ) : ?>
		<template
			data-version="<?php echo esc_attr( $v['key'] ); ?>"
			data-label="<?php echo esc_attr( $v['label'] ); ?>"
			data-edition="<?php echo esc_attr( (string) $v['edition'] ); ?>"
			data-latest="<?php echo $v['latest'] ? '1' : '0'; ?>"
			data-files="<?php echo $v['files'] ? '1' : '0'; ?>"><?php echo wp_kses_post( $wt_doc_ui( $v ) ); ?></template>
	<?php endforeach; ?>
</section>

<?php
get_header();

$description   = get_field( 'description' );
$selected_file = get_field( 'selected_file' );
if ( $selected_file ) {
	$file_field = wt_document_version_first_url( $selected_file->ID );
}
$file_cta = get_field( 'file_cta' );

require 'modules/editorial-content.php';

echo '<div class="main-content">';
render_download_ui( get_the_ID() );
echo '</div>';

/**
 * The versions table: one row per version, newest first (rule 4). It sits below
 * the text; Read and Show make a version active (js/document-text.js).
 *
 * @param int $document_id Document post ID.
 * @return void
 */
function render_download_ui( $document_id ) {
	$reader = wt_document_reader( $document_id );
	// Read links only where the page shows the text (the Document Text layout).
	$reader['has_text'] = $reader['has_text'] && wt_document_has_text_layout( $document_id );
	$versions           = $reader['versions'];

	if ( ! $versions ) {
		echo '<p>No files available for download.</p>';
		return;
	}

	// Languages in table order, and each language's newest version.
	$languages = array();
	foreach ( $versions as $v ) {
		if ( ! isset( $languages[ $v['lang'] ] ) ) {
			$languages[ $v['lang'] ] = array(
				'name'   => $v['lang_name'] ? $v['lang_name'] : $v['lang'],
				'newest' => $v['key'],
			);
		}
	}
	// Over about six languages, buttons give way to a picker, and the table
	// opens on each language's newest version (Display, "Many languages").
	$many = count( $languages ) > 6;
	?>
	<section class="wt_document-versions" id="document-versions" data-many="<?php echo $many ? '1' : '0'; ?>">
		<h2>Versions</h2>
		<p>Wikitongues releases updates and translations to our resources periodically. Every version of this document is here.</p>
		<div class="download-container">
			<?php if ( count( $languages ) > 1 ) : ?>
				<div class="language-selector">
					<?php if ( $many ) : ?>
						<label for="document-language">Language</label>
						<input id="document-language" type="search" list="document-languages" placeholder="Filter by language" autocomplete="off">
						<datalist id="document-languages">
							<?php foreach ( $languages as $code => $lang ) : ?>
								<option value="<?php echo esc_attr( $lang['name'] ); ?>" data-lang="<?php echo esc_attr( $code ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
						<button type="button" class="wt_document-versions__all" data-show-all>Show all versions</button>
					<?php else : ?>
						<span class="language-selector__label">Language</span>
						<button type="button" data-lang="" aria-pressed="true">All</button>
						<?php foreach ( $languages as $code => $lang ) : ?>
							<button type="button" data-lang="<?php echo esc_attr( $code ); ?>" aria-pressed="false"><?php echo esc_html( $lang['name'] ); ?></button>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="table-scroll">
				<table id="downloads-table">
					<thead>
						<tr>
							<th>Language</th>
							<th>Version</th>
							<th>Edition</th>
							<th>PDF</th>
							<?php if ( $reader['has_text'] ) : ?>
								<th>Text</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $versions as $v ) : ?>
							<?php $is_newest = $languages[ $v['lang'] ]['newest'] === $v['key']; ?>
							<tr data-version="<?php echo esc_attr( $v['key'] ); ?>" data-lang="<?php echo esc_attr( $v['lang'] ); ?>" data-newest="<?php echo $is_newest ? '1' : '0'; ?>"<?php echo ( $many && ! $is_newest ) ? ' hidden' : ''; ?><?php echo $v['key'] === $reader['selected'] && $reader['has_text'] ? ' aria-current="true"' : ''; ?>>
								<td><?php echo esc_html( $v['lang_name'] ? $v['lang_name'] : $v['lang'] ); ?></td>
								<td class="version"><?php echo esc_html( $v['version'] ); ?></td>
								<td>
									<?php echo esc_html( (string) $v['edition'] ); ?>
									<?php if ( $v['latest'] ) : ?>
										<span class="wt_document-chip">Latest</span>
									<?php endif; ?>
								</td>
								<td class="formats">
									<?php
									$links = array();
									foreach ( $v['files'] as $file ) {
										$attrs = wt_document_download_attrs( $v['id'], $file['format'], $file['url'], 'resource-page' );
										if ( null !== $attrs ) {
											$links[] = '<a' . wt_html_attrs( $attrs ) . '>' . esc_html( $file['format'] ? $file['format'] : 'Download' ) . '</a>';
										}
									}
									echo $links ? implode( ' ', $links ) : ( $v['files'] ? '<span>Unavailable</span>' : '<span>—</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
									?>
								</td>
								<?php if ( $reader['has_text'] ) : ?>
									<td>
										<a href="#<?php echo esc_attr( $v['key'] ); ?>" data-read="<?php echo esc_attr( $v['key'] ); ?>"><?php echo $v['has_text'] ? 'Read' : 'Show'; ?></a>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
		$translate_email     = 'hello@wikitongues.org';
		$translate_doc_title = get_the_title( $document_id );
		$translate_subject   = rawurlencode( 'Translating "' . $translate_doc_title . '"' );
		$translate_body      = rawurlencode( "Hi Wikitongues,\n\nI'd like to help translate \"" . $translate_doc_title . '" and would love to discuss how I can contribute.' );
		$translate_mailto    = 'mailto:' . $translate_email . '?subject=' . $translate_subject . '&body=' . $translate_body;
		?>
		<p class="translate-cta">Every translation helps another community use this resource in their own language.<br/> If you'd like to help, write to <a href="<?php echo esc_url( $translate_mailto ); ?>"><?php echo esc_html( $translate_email ); ?></a>.</p>
	</section>
	<?php
	wp_enqueue_script( 'wt-document-text', get_stylesheet_directory_uri() . '/js/document-text.js', array(), wp_get_theme()->get( 'Version' ), true );
}

require 'modules/newsletter.php';
get_footer();

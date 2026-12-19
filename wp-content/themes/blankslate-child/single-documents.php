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

function render_download_ui( $document_id ) {
	// One row per version, newest first; each lists its files by format.
	$files = wt_document_versions( $document_id );

	if ( ! $files ) {
			echo '<p>No files available for download.</p>';
			return;
	}

	// Determine gateway availability once for all rows.
	$gateway_active = shortcode_exists( 'gateway_download' ) && GATEWAY_ENABLED;

	// Build flat list of file data and collect unique languages for the selector.
	$file_rows       = array();
	$lang_index      = array(); // lang_id => ['name' => ..., 'iso' => ...]
	$default_lang_id = null;

	foreach ( $files as $file ) {
		$lang_obj  = get_field( 'language', $file->ID );
		$lang_id   = is_object( $lang_obj ) ? $lang_obj->ID : null;
		$iso_code  = $lang_id ? get_the_title( $lang_id ) : 'unknown';
		$lang_name = $lang_id ? ( get_field( 'standard_name', $lang_id ) ?: get_the_title( $lang_id ) ) : 'Unknown';
		$version   = wt_semver_normalize( get_post_meta( $file->ID, 'version', true ) );

		if ( $lang_id && ! isset( $lang_index[ $lang_id ] ) ) {
			$lang_index[ $lang_id ] = array(
				'name' => $lang_name,
				'iso'  => $iso_code,
			);
			if ( 'eng' === $iso_code ) {
				$default_lang_id = $lang_id;
			}
		}

		// Resolve a gateway link or a direct file URL for each format.
		$policy   = null;
		$disabled = false;
		$intake   = null;
		if ( $gateway_active ) {
			$policy   = \WT\DownloadGateway\PolicyResolver::resolve( $file->ID );
			$disabled = ( $policy === \WT\DownloadGateway\SettingsRepository::POLICY_DISABLED );
			$intake   = $disabled ? null : \WT\DownloadGateway\IntakeResolver::resolve( $file->ID );
		}
		$downloads = array();
		foreach ( wt_document_version_files( $file->ID ) as $version_file ) {
			$downloads[] = array(
				'format' => $version_file['format'],
				'url'    => $gateway_active
					? add_query_arg( 'file', rawurlencode( $version_file['format'] ), rest_url( GATEWAY_REST_NAMESPACE . '/download/' . $file->ID ) )
					: $version_file['url'],
			);
		}

		$file_rows[] = array(
			'file_id'   => $file->ID,
			'lang_id'   => $lang_id,
			'lang_name' => $lang_name,
			'version'   => $version,
			'policy'    => $policy,
			'disabled'  => $disabled,
			'intake'    => $intake,
			'downloads' => $downloads,
		);
	}

	// Fall back to first language if English not present.
	if ( null === $default_lang_id && ! empty( $lang_index ) ) {
		$default_lang_id = array_key_first( $lang_index );
	}

	?>
	<h3>Other available versions</h3>
	<p>Wikitongues releases updates and translations to our resources periodically.<br>Below you can see all available versions of this document.</p>
	<div class="download-container">
		<div class="language-selector">
			<label for="language-filter">Filter other downloads by language:</label>
			<select id="language-filter">
				<?php foreach ( $lang_index as $lid => $info ) : ?>
					<option value="<?php echo esc_attr( $lid ); ?>"<?php selected( $lid, $default_lang_id ); ?>>
						<?php echo esc_html( $info['name'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<table id="downloads-table">
			<thead>
				<tr>
					<th>Language</th>
					<th>Version</th>
					<th>Download</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $file_rows as $row ) : ?>
					<tr data-lang-id="<?php echo esc_attr( $row['lang_id'] ); ?>"<?php echo ( $row['lang_id'] !== $default_lang_id ) ? ' style="display:none"' : ''; ?>>
						<td><?php echo esc_html( $row['lang_name'] ); ?></td>
						<td class="version"><?php echo esc_html( $row['version'] ); ?></td>
						<td>
							<?php if ( $row['disabled'] || ! $row['downloads'] ) : ?>
								<span>Unavailable</span>
							<?php else : ?>
								<?php foreach ( $row['downloads'] as $download ) : ?>
									<?php if ( $gateway_active ) : ?>
										<a href="<?php echo esc_url( $download['url'] ); ?>"
											class="gateway-download-link"
											data-post-id="<?php echo esc_attr( (string) $row['file_id'] ); ?>"
											data-file-format="<?php echo esc_attr( $download['format'] ); ?>"
											data-policy="<?php echo esc_attr( $row['policy'] ?? '' ); ?>"
											data-post-type="document_files"
											data-intake-set="<?php echo esc_attr( is_array( $row['intake'] ) ? $row['intake']['set'] : '' ); ?>"
											data-intake-always="<?php echo ( is_array( $row['intake'] ) && $row['intake']['always'] ) ? '1' : '0'; ?>"
											data-download-source="resource-page"><?php echo esc_html( $download['format'] ?: 'Download' ); ?></a>
									<?php else : ?>
										<a href="<?php echo esc_url( $download['url'] ); ?>"><?php echo esc_html( $download['format'] ?: 'Download' ); ?></a>
									<?php endif; ?>
								<?php endforeach; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
	$translate_email     = 'hello@wikitongues.org';
	$translate_doc_title = get_the_title( $document_id );
	$translate_subject   = rawurlencode( 'Translating "' . $translate_doc_title . '"' );
	$translate_body      = rawurlencode( "Hi Wikitongues,\n\nI'd like to help translate \"" . $translate_doc_title . '" and would love to discuss how I can contribute.' );
	$translate_mailto    = 'mailto:' . $translate_email . '?subject=' . $translate_subject . '&body=' . $translate_body;
	?>
	<p class="translate-cta">Every translation helps another community use this resource in their own language.<br/> If you'd like to help, write to <a href="<?php echo esc_url( $translate_mailto ); ?>"><?php echo esc_html( $translate_email ); ?></a>.</p>
	<script>
	document.addEventListener("DOMContentLoaded", function () {
		const select = document.getElementById("language-filter");
		function filterTable(langId) {
			document.querySelectorAll("#downloads-table tbody tr").forEach(function (row) {
				row.style.display = row.dataset.langId === langId ? "" : "none";
			});
		}
		select.addEventListener("change", function () { filterTable(String(this.value)); });
	});
	</script>
	<?php
}

require 'modules/newsletter.php';
get_footer();

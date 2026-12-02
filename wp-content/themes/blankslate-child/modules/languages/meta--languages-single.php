<?php

	$endonym   = get_field( 'autonym' );
	$wikipedia = get_field( 'wikipedia_url' );
	// $wikipedia_description = get_field('wikipedia_description');
	$wikipedia_description = '';
	$olac                  = get_field( 'olac_url' );
	$glottocode            = get_field( 'glottocode' );
	$glottolog             = $glottocode ? 'https://glottolog.org/resource/languoid/id/' . $glottocode : '';
	$ethnologue            = 'https://www.ethnologue.com/language/' . get_the_title();
	$links                 = array();
	$origins               = wt_language_origins( get_the_ID() );
	$origin_ids            = wp_list_pluck( $origins, 'ID' );
	$territories           = get_field( 'territories' );
	$also_spoken           = array_values(
		array_filter(
			is_array( $territories ) ? $territories : array(),
			function ( $territory ) use ( $origin_ids ) {
				return $territory instanceof WP_Post && ! in_array( $territory->ID, $origin_ids, true );
			}
		)
	);

	if ( have_rows( 'wikipedia_editions' ) ) {
		while ( have_rows( 'wikipedia_editions' ) ) {
			the_row();
			$edition_name = get_sub_field( 'language_wikipedia_name' );
			$edition_url  = get_sub_field( 'language_wikipedia_url' );
			if ( ! empty( $edition_name ) && ! empty( $edition_url ) ) {
				$links[ $edition_name ] = $edition_url;
			}
		}
	}

	// Add additional links without overwriting existing ones
	$additional_links = array(
		'English Wikipedia Article'        => $wikipedia,
		'ethnologue'                       => $ethnologue,
		'glottolog'                        => $glottolog,
		'Open Language Archives Community' => $olac,
	);

	foreach ( $additional_links as $key => $value ) {
		if ( ! empty( $value ) && ! array_key_exists( $key, $links ) ) {
			$links[ $key ] = $value;
		}
	}

	$alternate_names            = get_field( 'alternate_names' );
	$iso_code                   = get_field( 'iso_code' );
	$glottocode                 = get_field( 'glottocode' );
	$writing_system_terms       = get_the_terms( get_the_ID(), 'writing-system' );
	$linguistic_genealogy_terms = get_the_terms( get_the_ID(), 'linguistic-genealogy' );
	$egids                      = get_field( 'egids_status' );
	$blurb                      = wt_language_blurb_html( wt_language_facts( get_the_ID() ) );
	?>
<div class="wt_meta--languages-single">
	<h1>
		<?php echo esc_html( $standard_name ); ?>
	</h1>
	<?php if ( $blurb ) : ?>
		<p class="blurb"><?php echo $blurb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wt_linked_text(). ?></p>
	<?php endif; ?>
	<?php if ( $wikipedia_description ) : ?>
		<p>
			<?php echo esc_html( $wikipedia_description ); ?> &nbsp;
			<a href="<?php echo esc_url( $wikipedia ); ?>">Read more on Wikipedia</a>
		</p>
	<?php endif; ?>
	<?php
	// Locator map from the wt-maps plugin (plan 3.2); empty when the language has none.
	$sidebar_map = function_exists( 'wt_maps_sidebar_map' ) ? wt_maps_sidebar_map( get_the_ID() ) : '';
	?>
	<?php if ( $origins || $also_spoken || $sidebar_map ) : ?>
		<?php // The map, then the places it shows: read together, so not an accordion on mobile. ?>
		<div class="metadata" id="geography">
			<strong class="wt_sectionHeader">Where it&rsquo;s spoken</strong>
			<?php echo $sidebar_map; // Built and escaped by the plugin. ?>
			<?php if ( $origins ) : ?>
				<strong>Territories of origin</strong>
				<p class="wt_text--label"><?php echo wt_territory_links( $origins ); ?></p>
			<?php endif; ?>

			<?php if ( $also_spoken ) : ?>
				<strong><?php echo $origins ? 'Also spoken in' : 'Spoken in'; ?></strong>
				<p class="wt_text--label territories"><?php echo wt_territory_links( $also_spoken ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( $iso_code || $glottocode ) : ?>
		<div class="metadata" id="identifiers">
			<strong class="wt_sectionHeader mobile-accordion-header">Identifiers</strong>
			<?php if ( $iso_code || $glottocode ) : ?>
				<div class="mobile-accordion-content">
				<?php if ( $iso_code ) : ?>
					<span>
						<strong>ISO code</strong>
						<p><?php echo esc_html( $iso_code ); ?></p>
					</span>
				<?php endif; ?>
				<?php if ( $glottocode ) : ?>
					<span>
						<strong>Glottocode</strong>
						<p><?php echo esc_html( $glottocode ); ?></p>
					</span>
				<?php endif; ?>
				</div>
			<?php endif; ?>

		</div>
	<?php endif; ?>
	<?php if ( $endonym ) : ?>
		<div class="metadata" id="endonym">
			<strong class="mobile-accordion-header">Endonyms</strong>
			<p class="mobile-accordion-content"><?php echo esc_html( $endonym ); ?></p>
		</div>
	<?php endif; ?>
	<?php if ( $alternate_names ) : ?>
		<div class="metadata" id="alternate-names">
			<strong class="mobile-accordion-header">Alternate Names</strong>
			<p class="mobile-accordion-content"><?php echo esc_html( $alternate_names ); ?></p>
		</div>
	<?php endif; ?>
	<?php if ( ( $writing_system_terms && ! is_wp_error( $writing_system_terms ) ) || ( $linguistic_genealogy_terms && ! is_wp_error( $linguistic_genealogy_terms ) ) || $egids ) : ?>
		<div class="metadata" id="metadata">
			<strong class="wt_sectionHeader mobile-accordion-header">Metadata</strong>
			<div class="mobile-accordion-content">
				<?php if ( $writing_system_terms && ! is_wp_error( $writing_system_terms ) ) : ?>
					<strong>Writing systems</strong>
					<p class="wt_text--label">
						<?php
						$ws_links = array();
						foreach ( $writing_system_terms as $ws_term ) {
							$ws_links[] = '<a href="' . esc_url( add_query_arg( 'writing_system', $ws_term->slug, get_post_type_archive_link( 'languages' ) ) ) . '">' . esc_html( $ws_term->name ) . '</a>';
						}
						echo implode( ', ', $ws_links );
						?>
					</p>
				<?php endif; ?>

				<?php if ( $linguistic_genealogy_terms && ! is_wp_error( $linguistic_genealogy_terms ) ) : ?>
					<strong>Linguistic genealogy</strong>
					<p class="wt_text--label">
						<?php
						$lg_links = array();
						foreach ( $linguistic_genealogy_terms as $lg_term ) {
							$lg_links[] = '<a href="' . esc_url( add_query_arg( 'genealogy', $lg_term->slug, get_post_type_archive_link( 'languages' ) ) ) . '">' . esc_html( $lg_term->name ) . '</a>';
						}
						echo implode( ', ', $lg_links );
						?>
					</p>
				<?php endif; ?>

				<?php if ( $egids ) : ?>
					<strong>EGIDS Status</strong>
					<p class="wt_text--label"><?php echo esc_html( $egids ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	<div class="metadata" id="external-links">
		<strong class="mobile-accordion-header">Learn more about <?php echo esc_html( $standard_name ); ?></strong>
		<ul class="mobile-accordion-content">
		<?php
		foreach ( $links as $key => $value ) {
			if ( ! empty( $value ) ) {
				echo '<li><a class="official-link" href="' . esc_url( $value ) . '" target="_blank">' . esc_html( ucfirst( $key ) ) . '</a></li>';
			}
		}
		?>
		</ul>
	</div>
	<a href="https://wikitongues.donorsupport.co/-/XTRAFEBU" class="donate-cta" data-cta-location="language-meta">Support Language Revitalization</a>
</div>
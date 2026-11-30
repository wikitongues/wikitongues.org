<?php
/**
 * The search results page (plan.md 3.3, step 2): the search box, the answer
 * card, "Also" chips, the speakers gallery, All results (one gallery per
 * kind behind tabs) and Keep exploring. Data comes from
 * includes/template/search-page.php.
 *
 * Every region a result can be clicked in carries data-search-section (and
 * data-search-kind); js/search.js sends search_result_click and switches the
 * All results tabs in place.
 *
 * @package blankslate-child
 *
 * @var array $result From wt_search_result().
 */

$query  = (string) $result['query'];
$rows   = WT_Search_Index::current_rows();
$answer = $result['answer'];
$active = wt_search_active_kind( $result, isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view parameter.
$total  = (int) $result['total'];
?>
<main class="wt_search">

	<div class="wt_search__box" role="search">
		<?php
		echo function_exists( 'react_typeahead_shortcode' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin escapes its markup.
			? react_typeahead_shortcode(
				array(
					'id'            => 'typeahead_search',
					'custom_class'  => 'body-style',
					'initial_value' => $query,
				)
			)
			: '';
		?>
		<noscript>
			<form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label for="wt-search-q">Search languages, places, families, fellows and videos</label>
				<input id="wt-search-q" type="search" name="s" value="<?php echo esc_attr( $query ); ?>">
				<button type="submit">Search</button>
			</form>
		</noscript>
	</div>

	<?php if ( $total > 0 ) : ?>
		<p class="wt_search__count"><?php echo esc_html( sprintf( '%s %s for “%s”', wt_search_number( $total ), 1 === $total ? 'result' : 'results', $query ) ); ?></p>
	<?php endif; ?>

	<?php
	if ( is_array( $answer ) ) {
		require __DIR__ . '/search-answer.php';
	}
	?>

	<?php if ( $result['also'] ) : ?>
		<nav class="wt_search__also" aria-label="Also matching" data-search-section="also">
			<span>Also:</span>
			<?php foreach ( $result['also'] as $wt_also ) : ?>
				<a href="<?php echo esc_url( wt_search_entity_url( $wt_also ) ); ?>" data-search-kind="<?php echo esc_attr( $wt_also['k'] ); ?>">
					<?php echo esc_html( $wt_also['n'] ); ?>
					<span class="wt_search__also-kind"><?php echo esc_html( strtolower( wt_search_kind_label( $wt_also['k'] ) ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php
	// Hear {language}: one video per speaker, replacing the speaker pills.
	if ( is_array( $answer ) && 'language' === $answer['k'] ) :
		$wt_speakers = wt_search_unique_speakers( wt_search_speakers( $rows, (int) $answer['id'] ) );
		$wt_gallery  = wt_search_gallery(
			'video',
			array_column( $wt_speakers, 'id' ),
			array(
				'title'          => esc_html( 'Hear ' . $answer['n'] ),
				'posts_per_page' => 6,
			)
		);
		if ( '' !== $wt_gallery ) :
			?>
			<section class="wt_search__gallery" data-search-section="speakers" data-search-kind="video">
				<?php echo $wt_gallery; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by wt-gallery. ?>
			</section>
			<?php
		endif;
	endif;
	?>

	<?php if ( 0 === $total ) : ?>
		<?php $wt_email = (string) get_option( 'options_wikitongues_email' ); // ACF options field. ?>
		<section class="wt_search__zero" data-search-section="suggestion">
			<h1>
				<?php
				echo '' === $query
					? 'Search the archive'
					: esc_html( sprintf( 'We don’t have “%s” yet.', $query ) );
				?>
			</h1>
			<?php if ( $result['suggestions'] ) : ?>
				<p class="wt_search__suggestions">
					Did you mean
					<?php
					$wt_links = array();
					foreach ( $result['suggestions'] as $wt_suggestion ) {
						$wt_links[] = '<a href="' . esc_url( wt_search_url( $wt_suggestion['n'] ) ) . '" data-search-kind="' . esc_attr( $wt_suggestion['k'] ) . '">' . esc_html( $wt_suggestion['n'] ) . '</a>';
					}
					echo wt_join_list( $wt_links, 'or' ) . '?'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each link escaped above.
					?>
				</p>
			<?php endif; ?>
			<?php if ( '' !== $query && '' !== $wt_email ) : ?>
				<p>It may be spelled differently in our archive. If it’s a language we’re missing, tell us at <a href="mailto:<?php echo esc_attr( $wt_email ); ?>"><?php echo esc_html( $wt_email ); ?></a>.</p>
			<?php endif; ?>
			<p><a class="wt_search__button" href="<?php echo esc_url( (string) get_post_type_archive_link( 'languages' ) ); ?>">Browse the archive</a></p>
		</section>
	<?php endif; ?>

	<?php if ( '' !== $active ) : ?>
		<section class="wt_search__results" aria-labelledby="wt-search-results-title">
			<h2 id="wt-search-results-title"><?php echo $answer ? 'All results' : esc_html( 'Results for “' . $query . '”' ); ?></h2>
			<div class="wt_search__tabs" role="tablist" aria-label="Kinds of result">
				<?php foreach ( $result['groups'] as $wt_kind => $wt_group ) : ?>
					<a role="tab" id="wt-search-tab-<?php echo esc_attr( $wt_kind ); ?>" href="<?php echo esc_url( wt_search_url( $query, $wt_kind ) ); ?>" aria-controls="wt-search-panel-<?php echo esc_attr( $wt_kind ); ?>" aria-selected="<?php echo $wt_kind === $active ? 'true' : 'false'; ?>" data-search-tab="<?php echo esc_attr( $wt_kind ); ?>">
						<?php echo esc_html( wt_search_kind_label( $wt_kind, 2 ) ); ?>
						<span><?php echo esc_html( wt_search_number( count( $wt_group ) ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
			<?php foreach ( $result['groups'] as $wt_kind => $wt_group ) : ?>
				<div class="wt_search__panel" role="tabpanel" id="wt-search-panel-<?php echo esc_attr( $wt_kind ); ?>" aria-labelledby="wt-search-tab-<?php echo esc_attr( $wt_kind ); ?>" data-search-section="list" data-search-kind="<?php echo esc_attr( $wt_kind ); ?>"<?php echo $wt_kind === $active ? '' : ' hidden'; ?>>
					<?php
					$wt_gallery = wt_search_gallery( $wt_kind, array_column( $wt_group, 'id' ) );
					if ( '' !== $wt_gallery ) :
						echo $wt_gallery; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by wt-gallery.
					else :
						// Families and regions are terms: plain links.
						?>
						<ul class="wt_search__terms">
							<?php foreach ( $wt_group as $wt_row ) : ?>
								<li>
									<a href="<?php echo esc_url( wt_search_entity_url( $wt_row ) ); ?>">
										<strong><?php echo esc_html( $wt_row['n'] ); ?></strong>
										<span><?php echo esc_html( wt_search_row_meta( $wt_row ) ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php
	$wt_explore = is_array( $answer ) ? wt_search_explore( $answer ) : array( 'rows' => array() );
	if ( $wt_explore['rows'] ) :
		$wt_explore_kind = (string) $wt_explore['rows'][0]['k'];
		$wt_gallery      = wt_search_gallery(
			$wt_explore_kind,
			array_column( $wt_explore['rows'], 'id' ),
			array(
				'title'          => esc_html( $wt_explore['title'] ),
				'custom_class'   => '', // Cards, not tokens: Keep exploring is visual.
				'columns'        => 3,
				'posts_per_page' => WT_SEARCH_MAX_EXPLORE,
				'pagination'     => 'false',
			)
		);
		if ( '' !== $wt_gallery ) :
			?>
			<section class="wt_search__gallery" data-search-section="explore" data-search-kind="<?php echo esc_attr( $wt_explore_kind ); ?>">
				<?php echo $wt_gallery; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by wt-gallery. ?>
			</section>
			<?php
		endif;
	endif;
	?>

</main>

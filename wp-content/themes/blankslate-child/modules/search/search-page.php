<?php
/**
 * The search results page (plan.md 3.3, step 2): the search box, the answer
 * card, "Also" chips and the grouped list. Data comes from
 * includes/template/search-page.php.
 *
 * Links that count as a result click carry data-search-section (answer, also,
 * list, suggestion) and data-search-kind; js/search.js sends them.
 *
 * @package blankslate-child
 *
 * @var array $result From wt_search_result().
 */

$query     = (string) $result['query'];
$rows      = WT_Search_Index::current_rows();
$answer    = $result['answer'];
$active    = wt_search_active_kind( $result, isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view parameter.
$page      = isset( $_GET['pg'] ) ? absint( $_GET['pg'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view parameter.
$total     = (int) $result['total'];
$result_ln = 0 === $total
	? ''
	: sprintf( '%s %s for “%s”', wt_search_number( $total ), 1 === $total ? 'result' : 'results', $query );
?>
<main class="wt_search">

	<form class="wt_search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="wt_search__label" for="wt-search-q">Search languages, places, families, fellows and videos</label>
		<input id="wt-search-q" type="search" name="s" value="<?php echo esc_attr( $query ); ?>" placeholder="Search a language, code, place, family or fellow">
		<button type="submit">Search</button>
	</form>

	<?php if ( '' !== $result_ln ) : ?>
		<p class="wt_search__count"><?php echo esc_html( $result_ln ); ?></p>
	<?php endif; ?>

	<?php
	if ( is_array( $answer ) ) {
		require __DIR__ . '/search-answer.php';
	}
	?>

	<?php if ( $result['also'] ) : ?>
		<nav class="wt_search__also" aria-label="Also matching">
			<span>Also:</span>
			<?php foreach ( $result['also'] as $wt_also ) : ?>
				<a href="<?php echo esc_url( wt_search_entity_url( $wt_also ) ); ?>" data-search-section="also" data-search-kind="<?php echo esc_attr( $wt_also['k'] ); ?>">
					<?php echo esc_html( $wt_also['n'] ); ?>
					<span class="wt_search__also-kind"><?php echo esc_html( strtolower( wt_search_kind_label( $wt_also['k'] ) ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( 0 === $total ) : ?>
		<?php $wt_email = (string) get_option( 'options_wikitongues_email' ); // ACF options field. ?>
		<section class="wt_search__zero">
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
						$wt_links[] = '<a href="' . esc_url( wt_search_url( $wt_suggestion['n'] ) ) . '" data-search-section="suggestion" data-search-kind="' . esc_attr( $wt_suggestion['k'] ) . '">' . esc_html( $wt_suggestion['n'] ) . '</a>';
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
		<?php $wt_page = wt_search_paginate( $result['groups'][ $active ], $page ); ?>
		<section class="wt_search__results" aria-labelledby="wt-search-results-title">
			<h2 id="wt-search-results-title"><?php echo $answer ? 'All results' : esc_html( 'Results for “' . $query . '”' ); ?></h2>
			<nav class="wt_search__tabs" aria-label="Kinds of result">
				<?php foreach ( $result['groups'] as $wt_kind => $wt_group ) : ?>
					<a href="<?php echo esc_url( wt_search_url( $query, $wt_kind ) ); ?>" <?php echo $wt_kind === $active ? 'aria-current="page"' : ''; ?>>
						<?php echo esc_html( wt_search_kind_label( $wt_kind, 2 ) ); ?>
						<span><?php echo esc_html( wt_search_number( count( $wt_group ) ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
			<ol class="wt_search__list" start="<?php echo esc_attr( (string) ( $wt_page['offset'] + 1 ) ); ?>">
				<?php foreach ( $wt_page['rows'] as $wt_row ) : ?>
					<?php $wt_meta = wt_search_row_meta( $wt_row ); ?>
					<li>
						<a href="<?php echo esc_url( wt_search_entity_url( $wt_row ) ); ?>" data-search-section="list" data-search-kind="<?php echo esc_attr( $wt_row['k'] ); ?>">
							<span class="wt_search__name">
								<strong><?php echo esc_html( $wt_row['n'] ); ?></strong>
								<?php if ( ! empty( $wt_row['c'] ) ) : ?>
									<code><?php echo esc_html( $wt_row['c'] ); ?></code>
								<?php endif; ?>
								<?php if ( '' !== $wt_meta ) : ?>
									<span class="wt_search__meta"><?php echo esc_html( $wt_meta ); ?></span>
								<?php endif; ?>
							</span>
							<?php if ( 'language' === $wt_row['k'] ) : ?>
								<?php if ( ( $wt_row['r'] ?? 0 ) > 0 ) : ?>
									<span class="wt_search__badge wt_search__badge--recorded">Recorded</span>
								<?php else : ?>
									<span class="wt_search__badge">Not yet recorded</span>
								<?php endif; ?>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $wt_page['pages'] > 1 ) : ?>
				<nav class="wt_search__pages" aria-label="Pages">
					<?php if ( $wt_page['page'] > 1 ) : ?>
						<a href="<?php echo esc_url( wt_search_url( $query, $active, $wt_page['page'] - 1 ) ); ?>" rel="prev">Previous</a>
					<?php endif; ?>
					<span>Page <?php echo esc_html( $wt_page['page'] . ' of ' . $wt_page['pages'] ); ?></span>
					<?php if ( $wt_page['page'] < $wt_page['pages'] ) : ?>
						<a href="<?php echo esc_url( wt_search_url( $query, $active, $wt_page['page'] + 1 ) ); ?>" rel="next">Next</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php $wt_explore = is_array( $answer ) ? wt_search_explore( $answer ) : array( 'rows' => array() ); ?>
	<?php if ( $wt_explore['rows'] ) : ?>
		<section class="wt_search__explore" aria-labelledby="wt-search-explore-title">
			<h2 id="wt-search-explore-title"><?php echo esc_html( $wt_explore['title'] ); ?></h2>
			<ul>
				<?php foreach ( $wt_explore['rows'] as $wt_row ) : ?>
					<li>
						<a href="<?php echo esc_url( wt_search_entity_url( $wt_row ) ); ?>" data-search-section="explore" data-search-kind="<?php echo esc_attr( $wt_row['k'] ); ?>">
							<strong><?php echo esc_html( $wt_row['n'] ); ?></strong>
							<span>
								<?php
								if ( 'language' === $wt_row['k'] ) {
									$wt_videos = (int) ( $wt_row['r'] ?? 0 );
									echo esc_html( $wt_videos > 0 ? sprintf( '%s %s', wt_search_number( $wt_videos ), 1 === $wt_videos ? 'oral history' : 'oral histories' ) : 'Not yet recorded' );
								} else {
									$wt_place_share = wt_search_recorded_share( $rows, wt_search_origin_language_ids( array( (int) $wt_row['id'] ) ) );
									echo esc_html(
										0 === $wt_place_share['total']
											? 'No languages of origin listed'
											: sprintf( '%s of %s recorded', wt_search_number( $wt_place_share['recorded'] ), wt_search_number( $wt_place_share['total'] ) )
									);
								}
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

</main>

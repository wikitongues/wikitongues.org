<?php
/**
 * The answer card (plan.md 3.3, Display 1), by kind. Included by
 * search-page.php with $answer (an index row), $rows (the index) and $result.
 *
 * Descriptions are linked descriptions (wt_linked_text()); maps are drawn
 * without links (the map interactivity switch); the gap card's copy comes
 * from the Fundraising admin page (wt_gap_ask_copy()).
 *
 * @package blankslate-child
 *
 * @var array $answer Index row.
 * @var array $rows   Index rows.
 * @var array $result From wt_search_result().
 */

$wt_id    = (int) $answer['id'];
$wt_kind  = (string) $answer['k'];
$wt_name  = (string) $answer['n'];
$wt_url   = wt_search_entity_url( $answer );
$wt_label = wt_search_kind_label( $wt_kind );
$wt_map   = '';
$wt_media = '';
$wt_open  = '<a class="wt_search__open" href="' . esc_url( $wt_url ) . '" data-search-section="answer" data-search-kind="' . esc_attr( $wt_kind ) . '">Open ' . esc_html( $wt_name ) . ' →</a>';
?>
<article class="wt_search__answer wt_search__answer--<?php echo esc_attr( $wt_kind ); ?>" aria-label="Best match" data-search-section="answer" data-search-kind="<?php echo esc_attr( $wt_kind ); ?>">
	<div class="wt_search__answer-text">

	<?php if ( 'language' === $wt_kind ) : ?>
		<?php
		$wt_autonym  = (string) get_post_meta( $wt_id, 'autonym', true );
		$wt_blurb    = function_exists( 'wt_language_blurb_html' ) ? wt_language_blurb_html( wt_language_facts( $wt_id ) ) : '';
		$wt_families = get_the_terms( $wt_id, 'linguistic-genealogy' );
		$wt_origins  = function_exists( 'wt_language_origins' ) ? wt_language_origins( $wt_id ) : array();
		$wt_featured = wt_search_featured_video( wt_search_speakers( $rows, $wt_id ) );
		$wt_recorded = (int) ( $answer['r'] ?? 0 );
		$wt_map      = function_exists( 'wt_maps_sidebar_map' ) ? wt_maps_sidebar_map( $wt_id, false ) : '';
		?>
		<p class="wt_search__eyebrow"><?php echo esc_html( $wt_label ); ?></p>
		<h1><?php echo esc_html( $wt_name ); ?></h1>
		<p class="wt_search__names">
			<?php if ( '' !== $wt_autonym && $wt_autonym !== $wt_name ) : ?>
				<span><?php echo esc_html( $wt_autonym ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $answer['c'] ) ) : ?>
				<code><?php echo esc_html( $answer['c'] ); ?></code>
			<?php endif; ?>
		</p>
		<?php if ( '' !== $wt_blurb ) : ?>
			<p class="wt_search__blurb"><?php echo $wt_blurb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wt_linked_text(). ?></p>
		<?php endif; ?>
		<p class="wt_search__chips">
			<?php foreach ( is_array( $wt_families ) ? $wt_families : array() as $wt_term ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'genealogy', $wt_term->slug, get_post_type_archive_link( 'languages' ) ) ); ?>"><?php echo esc_html( $wt_term->name ); ?></a>
			<?php endforeach; ?>
			<?php foreach ( $wt_origins as $wt_origin ) : ?>
				<a href="<?php echo esc_url( (string) get_permalink( $wt_origin ) ); ?>"><?php echo esc_html( get_the_title( $wt_origin ) ); ?></a>
			<?php endforeach; ?>
		</p>
		<?php echo $wt_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	</div>
	<div class="wt_search__answer-media">
		<?php if ( $wt_featured ) : ?>
			<?php $wt_thumb = wt_search_video_thumbnail( (int) $wt_featured['id'] ); ?>
			<a class="wt_search__video" href="<?php echo esc_url( wt_search_entity_url( $wt_featured ) ); ?>" data-search-kind="video">
				<?php if ( '' !== $wt_thumb ) : ?>
					<img src="<?php echo esc_url( $wt_thumb ); ?>" alt="" loading="lazy">
				<?php endif; ?>
				<span><?php echo esc_html( $wt_featured['n'] ); ?></span>
			</a>
		<?php elseif ( 0 === $wt_recorded ) : ?>
			<?php
			$wt_share = wt_search_archive_share( $rows );
			$wt_ask   = wt_fill_placeholders(
				wt_gap_ask_copy(),
				array(
					'language' => $wt_name,
					'recorded' => wt_search_number( $wt_share['recorded'] ),
					'total'    => wt_search_number( $wt_share['total'] ),
				)
			);
			$wt_href  = wt_fundraising_href( $wt_ask['link'], wt_search_url( (string) $result['query'] ) );
			?>
			<div class="wt_search__gap">
				<h2><?php echo esc_html( $wt_ask['header'] ); ?></h2>
				<p><?php echo esc_html( $wt_ask['body'] ); ?></p>
				<?php if ( '' !== $wt_href ) : ?>
					<p><a class="wt_search__donate" href="<?php echo esc_url( $wt_href ); ?>" data-cta-location="search-gap" data-language-slug="<?php echo esc_attr( (string) get_post_field( 'post_name', $wt_id ) ); ?>"><?php echo esc_html( $wt_ask['button'] ); ?></a></p>
				<?php endif; ?>
				<p class="wt_search__note"><?php echo esc_html( $wt_ask['note'] ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $wt_map ) : ?>
			<div class="wt_search__map"><?php echo $wt_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by wt-maps. ?></div>
		<?php endif; ?>
	</div>

	<?php elseif ( 'territory' === $wt_kind ) : ?>
		<?php
		$wt_regions  = wt_search_term_names( $wt_id, 'region' );
		$wt_share    = wt_search_recorded_share( $rows, wt_search_origin_language_ids( array( $wt_id ) ) );
		$wt_sentence = wt_search_place_sentence( wt_prefix_the( $wt_name ), $wt_share );
		$wt_map      = function_exists( 'wt_territory_map' ) ? wt_territory_map( $wt_id, false ) : '';
		?>
		<p class="wt_search__eyebrow"><?php echo esc_html( implode( ' · ', array_merge( array( $wt_label ), $wt_regions ) ) ); ?></p>
		<h1><?php echo esc_html( $wt_name ); ?></h1>
		<?php if ( '' !== $wt_sentence ) : ?>
			<p class="wt_search__blurb"><?php echo wt_linked_text( $wt_sentence, wt_search_links( array_slice( $wt_share['rows'], 0, 3 ) ), array( $wt_name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wt_linked_text(). ?></p>
			<?php get_template_part( 'modules/share-bar', null, array( 'share' => $wt_share ) ); ?>
		<?php endif; ?>
		<?php echo $wt_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	</div>
	<div class="wt_search__answer-media">
		<?php if ( '' !== $wt_map ) : ?>
			<div class="wt_search__map"><?php echo $wt_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by wt-maps. ?></div>
		<?php endif; ?>
	</div>

	<?php elseif ( 'family' === $wt_kind || 'region' === $wt_kind ) : ?>
		<?php
		if ( 'family' === $wt_kind ) {
			$wt_language_ids = wt_search_family_language_ids( $wt_id );
			$wt_subject      = $wt_name . ' languages';
		} else {
			$wt_term         = get_term( $wt_id, 'region' );
			$wt_territories  = ( $wt_term instanceof WP_Term && function_exists( 'wt_region_territory_ids' ) ) ? wt_region_territory_ids( $wt_term ) : array();
			$wt_language_ids = wt_search_origin_language_ids( $wt_territories );
			$wt_subject      = 'languages from ' . wt_prefix_the( $wt_name );
			$wt_map          = ( $wt_term instanceof WP_Term && function_exists( 'wt_region_map' ) ) ? wt_region_map( $wt_term, null, false ) : '';
		}
		$wt_share    = wt_search_recorded_share( $rows, $wt_language_ids );
		$wt_sentence = wt_search_group_sentence( $wt_subject, $wt_share );
		?>
		<p class="wt_search__eyebrow"><?php echo esc_html( $wt_label ); ?></p>
		<h1><?php echo esc_html( $wt_name ); ?></h1>
		<?php if ( '' !== $wt_sentence ) : ?>
			<p class="wt_search__blurb"><?php echo wt_linked_text( $wt_sentence, wt_search_links( array_slice( $wt_share['rows'], 0, 3 ) ), array( $wt_name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wt_linked_text(). ?></p>
			<?php get_template_part( 'modules/share-bar', null, array( 'share' => $wt_share ) ); ?>
		<?php endif; ?>
		<?php echo $wt_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	</div>
	<div class="wt_search__answer-media">
		<?php if ( '' !== $wt_map ) : ?>
			<div class="wt_search__map"><?php echo $wt_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by wt-maps. ?></div>
		<?php endif; ?>
	</div>

	<?php elseif ( 'fellow' === $wt_kind ) : ?>
		<?php
		$wt_fellow_languages = wt_search_fellow_languages( $wt_id );
		$wt_year             = (string) get_post_meta( $wt_id, 'fellow_year', true );
		$wt_photo            = wt_search_fellow_photo( $wt_id );
		?>
		<p class="wt_search__eyebrow"><?php echo esc_html( trim( 'Revitalization fellow ' . $wt_year ) ); ?></p>
		<h1><?php echo esc_html( $wt_name ); ?></h1>
		<?php if ( $wt_fellow_languages ) : ?>
			<p class="wt_search__chips">
				<?php foreach ( $wt_fellow_languages as $wt_language ) : ?>
					<a href="<?php echo esc_url( (string) get_permalink( $wt_language ) ); ?>" data-search-kind="language"><?php echo esc_html( (string) get_post_meta( $wt_language->ID, 'standard_name', true ) ); ?></a>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
		<?php echo $wt_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
	</div>
	<div class="wt_search__answer-media">
		<?php if ( '' !== $wt_photo ) : ?>
			<img class="wt_search__photo" src="<?php echo esc_url( $wt_photo ); ?>" alt="<?php echo esc_attr( $wt_name ); ?>" loading="lazy">
		<?php endif; ?>
	</div>

	<?php elseif ( 'video' === $wt_kind ) : ?>
		<?php
		$wt_languages = wt_search_rows_of( 'language' );
		$wt_thumb     = wt_search_video_thumbnail( $wt_id );
		?>
		<p class="wt_search__eyebrow"><?php echo esc_html( $wt_label ); ?></p>
		<h1><?php echo esc_html( $wt_name ); ?></h1>
		<p class="wt_search__chips">
			<?php foreach ( $answer['l'] ?? array() as $wt_language_id ) : ?>
				<?php
				if ( ! isset( $wt_languages[ (int) $wt_language_id ] ) ) {
					continue;
				}
				?>
				<a href="<?php echo esc_url( wt_search_entity_url( $wt_languages[ (int) $wt_language_id ] ) ); ?>" data-search-kind="language"><?php echo esc_html( $wt_languages[ (int) $wt_language_id ]['n'] ); ?></a>
			<?php endforeach; ?>
		</p>
		<a class="wt_search__open" href="<?php echo esc_url( $wt_url ); ?>" data-search-kind="video">Watch →</a>
	</div>
	<div class="wt_search__answer-media">
		<a class="wt_search__video" href="<?php echo esc_url( $wt_url ); ?>" data-search-kind="video">
			<?php if ( '' !== $wt_thumb ) : ?>
				<img src="<?php echo esc_url( $wt_thumb ); ?>" alt="" loading="lazy">
			<?php endif; ?>
			<span><?php echo esc_html( wt_search_speaker( $wt_name ) ); ?></span>
		</a>
	</div>
	<?php else : ?>
	</div>
	<?php endif; ?>

</article>

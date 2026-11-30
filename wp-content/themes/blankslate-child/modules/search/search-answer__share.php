<?php
/**
 * A recorded-share bar: how many of a set of languages have an oral history.
 *
 * @package blankslate-child
 *
 * @var array{total: int, recorded: int, names: string[]} $wt_share
 */

$wt_percent = $wt_share['total'] > 0 ? (int) round( 100 * $wt_share['recorded'] / $wt_share['total'] ) : 0;
?>
<div class="wt_search__share">
	<div class="wt_search__share-bar" role="img" aria-label="<?php echo esc_attr( wt_search_number( $wt_share['recorded'] ) . ' of ' . wt_search_number( $wt_share['total'] ) . ' recorded' ); ?>">
		<span style="width: <?php echo esc_attr( (string) max( $wt_percent, $wt_share['recorded'] > 0 ? 1 : 0 ) ); ?>%"></span>
	</div>
	<p><?php echo esc_html( $wt_percent . '% recorded' ); ?></p>
</div>

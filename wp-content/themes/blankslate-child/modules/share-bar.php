<?php
/**
 * Share bar: how many of a set of languages are recorded, as a bar and a
 * percentage. A shared component (plan 3.3): the search results' answer
 * cards, and 2.3's family line and territory ledger.
 *
 *     get_template_part( 'modules/share-bar', null, array( 'share' => array( 'recorded' => 88, 'total' => 1262 ) ) );
 *
 * @package blankslate-child
 *
 * @var array{share?: array{recorded: int, total: int}} $args
 */

$wt_share_bar = $args['share'] ?? array();
$wt_recorded  = (int) ( $wt_share_bar['recorded'] ?? 0 );
$wt_total     = (int) ( $wt_share_bar['total'] ?? 0 );
if ( $wt_total <= 0 ) {
	return;
}
$wt_percent = (int) round( 100 * $wt_recorded / $wt_total );
$wt_label   = number_format( $wt_recorded ) . ' of ' . number_format( $wt_total ) . ' recorded';
?>
<div class="wt_share-bar">
	<div class="wt_share-bar__track" role="img" aria-label="<?php echo esc_attr( $wt_label ); ?>">
		<span style="width: <?php echo esc_attr( (string) max( $wt_percent, $wt_recorded > 0 ? 1 : 0 ) ); ?>%"></span>
	</div>
	<p class="wt_share-bar__label"><?php echo esc_html( $wt_percent . '% recorded' ); ?></p>
</div>

<?php
/**
 * Site banner (plans 1.4 and 1.5). Expects $site_banner, the row
 * wt_site_banner() picked; header.php places a strip inside the masthead and
 * an appeal above it.
 *
 * Text before the message's first colon ("Giving Tuesday:") is set bold as
 * its lead-in. An appeal adds its body under the message, which is then the
 * headline; on phones the body sits behind "Read more". A dismissed banner is
 * hidden before paint by the class wt_site_banner_head_script() puts on <html>.
 *
 * @package blankslate-child
 */

if ( empty( $site_banner ) || ! is_array( $site_banner ) ) {
	return;
}
$wt_sb_type   = 'form' === ( $site_banner['cta_type'] ?? '' ) ? 'form' : 'link';
$wt_sb_parts  = wt_site_banner_message_parts( (string) $site_banner['message'] );
$wt_sb_appeal = 'appeal' === wt_site_banner_template( $site_banner );
$wt_sb_body   = $wt_sb_appeal ? wt_site_banner_paragraphs( (string) ( $site_banner['body'] ?? '' ) ) : array();
?>
<aside class="wt_site-banner<?php echo $wt_sb_appeal ? ' wt_site-banner--appeal' : ''; ?>" aria-label="Announcement" data-site-banner="<?php echo esc_attr( (string) ( $site_banner['banner_id'] ?? '' ) ); ?>" data-site-banner-cta="<?php echo esc_attr( $wt_sb_type ); ?>">
	<div class="wt_site-banner__inner">
		<?php if ( $wt_sb_appeal ) : ?>
			<div class="wt_site-banner__text">
		<?php endif; ?>
		<p class="wt_site-banner__message">
			<?php if ( '' !== $wt_sb_parts['lead'] ) : ?>
				<strong><?php echo esc_html( $wt_sb_parts['lead'] ); ?></strong>
			<?php endif; ?>
			<?php echo esc_html( $wt_sb_parts['rest'] ); ?>
		</p>
		<?php if ( $wt_sb_appeal ) : ?>
				<div class="wt_site-banner__body" id="wt-site-banner-body">
					<?php foreach ( $wt_sb_body as $wt_sb_paragraph ) : ?>
						<p><?php echo nl2br( esc_html( $wt_sb_paragraph ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped, then line breaks added. ?></p>
					<?php endforeach; ?>
				</div>
				<button type="button" class="wt_site-banner__more" aria-expanded="false" aria-controls="wt-site-banner-body">Read more</button>
			</div>
		<?php endif; ?>
		<a class="wt_site-banner__button" href="<?php echo esc_url( wt_site_banner_href( $site_banner ) ); ?>"<?php echo 'form' === $wt_sb_type ? ' data-cta-location="site-banner"' : ''; ?>>
			<?php echo esc_html( (string) ( $site_banner['cta_label'] ?? '' ) ); ?>
			<?php echo wt_icon( 'arrow-right-long' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</div>
	<button type="button" class="wt_site-banner__close" aria-label="Dismiss announcement">
		<?php echo wt_icon( 'xmark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</button>
</aside>

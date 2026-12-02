<?php
/**
 * Linked description: prose whose named records link to their pages.
 *
 * A description is written as plain text, as it is for meta tags and search
 * results, plus a map of the records it names (label → URL). wt_linked_text()
 * escapes the text and links the first whole-word occurrence of each label,
 * longest labels first, so "French Polynesia" wins over "French" and
 * "Georgia" never matches inside "Georgian".
 *
 * Used by the language blurb (wt_language_blurb_html()) and the search
 * results page's place and family sentences (plan 3.3).
 *
 * @package blankslate-child
 */

/**
 * Escaped HTML of a text with its labels linked.
 *
 * @param string                $text     Plain text.
 * @param array<string, string> $links    Label → URL. Empty labels or URLs are skipped.
 * @param string[]              $reserved Phrases whose first occurrence is never linked: the
 *                                        subject's own name, so "Cherokee, … written with the
 *                                        Cherokee script" links the second Cherokee, not the first.
 * @return string HTML.
 */
function wt_linked_text( string $text, array $links, array $reserved = array() ): string {
	$links = array_filter(
		$links,
		static fn( $url, $label ) => '' !== trim( (string) $label ) && '' !== (string) $url,
		ARRAY_FILTER_USE_BOTH
	);
	if ( ! $links ) {
		return esc_html( $text );
	}
	uksort( $links, static fn( $a, $b ) => mb_strlen( (string) $b ) <=> mb_strlen( (string) $a ) );

	// Reserved phrases take their first occurrence, unlinked: [start, end, ''].
	$spans = array();
	foreach ( $reserved as $phrase ) {
		$at = '' === $phrase ? false : strpos( $text, $phrase );
		if ( false !== $at ) {
			$spans[] = array( $at, $at + strlen( $phrase ), '' );
		}
	}

	// Each label's first free occurrence: [start, end, url].
	foreach ( $links as $label => $url ) {
		$pattern = '/(?<![\p{L}\p{N}])' . preg_quote( (string) $label, '/' ) . '(?![\p{L}\p{N}])/u';
		if ( ! preg_match_all( $pattern, $text, $found, PREG_OFFSET_CAPTURE ) ) {
			continue;
		}
		foreach ( $found[0] as $match ) {
			$start = (int) $match[1];
			$end   = $start + strlen( (string) $match[0] );
			$free  = true;
			foreach ( $spans as $span ) {
				if ( $start < $span[1] && $end > $span[0] ) {
					$free = false;
					break;
				}
			}
			if ( $free ) {
				$spans[] = array( $start, $end, (string) $url );
				break;
			}
		}
	}
	$spans = array_filter( $spans, static fn( $span ) => '' !== $span[2] );
	usort( $spans, static fn( $a, $b ) => $a[0] <=> $b[0] );

	$html = '';
	$at   = 0;
	foreach ( $spans as $span ) {
		$html .= esc_html( substr( $text, $at, $span[0] - $at ) );
		$html .= '<a href="' . esc_url( $span[2] ) . '">' . esc_html( substr( $text, $span[0], $span[1] - $span[0] ) ) . '</a>';
		$at    = $span[1];
	}
	return $html . esc_html( substr( $text, $at ) );
}

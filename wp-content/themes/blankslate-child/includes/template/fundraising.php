<?php
/**
 * Fundraising settings: the Fundraising admin page (plan 1.1), the home of
 * every fundraising concern on the site. Today it holds the gap ask, shown on
 * search results for a language with no recording (plan 3.3); FundraiseUp's
 * campaign IDs move here with 1.1.
 *
 * The page and its fields are ACF JSON (acf-json/ui_options_page_wt_fundraising.json,
 * group_wt_fundraising.json), stored as options: `options_{name}`.
 *
 * @package blankslate-child
 */

/**
 * The gap ask's copy before anyone edits it.
 *
 * @return array{header: string, body: string, button: string, link: string, note: string}
 */
function wt_gap_ask_defaults(): array {
	return array(
		'header' => 'No one has recorded {language} yet.',
		'body'   => 'Only {recorded} of the {total} languages in our archive have an oral history. Gifts fund the work that records languages like {language}.',
		'button' => 'Donate',
		'link'   => 'FUNFLYUUBYT', // The General Fund campaign.
		'note'   => 'Gifts support all of Wikitongues’ work.',
	);
}

/**
 * The saved gap ask, each empty field falling back to its default.
 *
 * @return array{header: string, body: string, button: string, link: string, note: string}
 */
function wt_gap_ask_copy(): array {
	$copy = wt_gap_ask_defaults();
	foreach ( array_keys( $copy ) as $field ) {
		$saved = trim( (string) get_option( 'options_gap_ask_' . $field, '' ) );
		if ( '' !== $saved ) {
			$copy[ $field ] = $saved;
		}
	}
	return $copy;
}

/**
 * Fills {placeholders} in each piece of copy.
 *
 * @param array<string, string> $copy Copy, by field.
 * @param array<string, string> $vars Placeholder name → value.
 * @return array<string, string>
 */
function wt_fill_placeholders( array $copy, array $vars ): array {
	$search  = array_map( static fn( $name ) => '{' . $name . '}', array_keys( $vars ) );
	$replace = array_values( $vars );
	return array_map( static fn( $text ) => str_replace( $search, $replace, $text ), $copy );
}

/**
 * Where a fundraising button goes. A FundraiseUp campaign key opens its form
 * over the page it is on (`?form=KEY` added to $page_url); a URL is used as
 * it is.
 *
 * @param string $link     A campaign key (FUN…) or a URL.
 * @param string $page_url The page the button is on.
 * @return string
 */
function wt_fundraising_href( string $link, string $page_url ): string {
	$link = trim( $link );
	if ( '' === $link ) {
		return '';
	}
	if ( preg_match( '#^(https?:)?//|^/#', $link ) ) {
		return $link;
	}
	$separator = false === strpos( $page_url, '?' ) ? '?' : '&';
	return $page_url . $separator . 'form=' . rawurlencode( $link );
}

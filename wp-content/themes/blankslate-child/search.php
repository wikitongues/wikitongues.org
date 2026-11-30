<?php
/**
 * Search results (plan.md 3.3). The resolver's page when the typeahead
 * plugin is active; the old results loop otherwise.
 *
 * @package blankslate-child
 */

get_header();

$result = function_exists( 'wt_search_result' ) ? wt_search_result() : null;
if ( null !== $result ) {
	require 'modules/search/search-page.php';
} else {
	require 'modules/banners/banner--searchbar.php';
	require 'modules/search/search-results.php';
}

require 'modules/newsletter.php';

get_footer();

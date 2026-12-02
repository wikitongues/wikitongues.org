<?php
/**
 * Site search (`?s=`): the results page lists languages and videos in the
 * order the search resolver gives (plan.md 3.3, step 1). The resolver lives
 * in the typeahead plugin (WT_Search_Resolver); a territory or family match
 * never pulls in its languages (#379).
 *
 * @package blankslate-child
 */

add_filter( 'pre_get_posts', 'searchfilter' );
add_filter( 'posts_search', 'wt_search_skip_text_search', 10, 2 );

/**
 * Points the main search query at the resolver's results, in its order.
 *
 * @param WP_Query|object $query The query (an object with WP_Query's is_search, query_vars and set()).
 * @return WP_Query|object
 */
function searchfilter( $query ) {
	if ( ! $query->is_search || is_admin() || ! empty( $query->query_vars['post_type'] ) ) {
		return $query;
	}
	$term = (string) get_query_var( 's' );
	if ( '' === trim( $term ) || ! class_exists( 'WT_Search_Resolver' ) ) {
		return $query;
	}

	$result = WT_Search_Resolver::resolve( WT_Search_Index::current_rows(), $term );
	$ids    = WT_Search_Resolver::post_ids( $result, array( 'language', 'video' ) );

	$query->set( 'post_type', array( 'languages', 'videos' ) );
	$query->set( 'wt_resolved', true ); // The resolver chose the posts; see wt_search_skip_text_search().
	$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	$query->set( 'orderby', 'post__in' );
	return $query;
}

/**
 * Drops WordPress's own text search from a query searchfilter() resolved, so
 * `s` stays set for the page, its title and get_search_query().
 *
 * @param string          $search The search SQL.
 * @param WP_Query|object $query  The query.
 * @return string
 */
function wt_search_skip_text_search( $search, $query ) {
	return method_exists( $query, 'get' ) && $query->get( 'wt_resolved' ) ? '' : $search;
}

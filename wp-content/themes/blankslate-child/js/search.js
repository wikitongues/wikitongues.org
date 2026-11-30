/**
 * Search results page (plan.md 3.3): sends search_result_click when a result
 * link is followed. search_performed is pushed by the page itself
 * (wt_search_push_event()). Parameters are prefixed search_ (plan 7.12).
 */
( function () {
	var page = document.querySelector( '.wt_search' );
	if ( ! page ) {
		return;
	}
	var input = page.querySelector( 'input[name="s"]' );
	var query = input ? input.defaultValue : '';

	page.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( 'a[data-search-section]' ) : null;
		if ( ! link ) {
			return;
		}
		var section = link.getAttribute( 'data-search-section' );
		var peers = page.querySelectorAll( 'a[data-search-section="' + section + '"]' );
		var position = Array.prototype.indexOf.call( peers, link ) + 1;
		var list = link.closest( 'ol' );
		if ( list && list.start > 1 ) {
			position += list.start - 1; // Later pages of the list.
		}
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( {
			event: 'search_result_click',
			search_query: query,
			search_section: section,
			search_result_kind: link.getAttribute( 'data-search-kind' ) || '',
			search_result_position: position,
		} );
	} );
}() );

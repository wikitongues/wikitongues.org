/**
 * Search results page (plan.md 3.3).
 *
 * - All results tabs switch in place, with no page load; each tab is still a
 *   link (?kind=), so the page works without JavaScript.
 * - search_result_click, when a link inside a [data-search-section] region
 *   is followed. search_performed is pushed by the page itself
 *   (wt_search_push_event()). Parameters are prefixed search_ (plan 7.12).
 */
( function () {
	var page = document.querySelector( '.wt_search' );
	if ( ! page ) {
		return;
	}
	var input = page.querySelector( '.wt_search__box input' );
	var params = new URLSearchParams( window.location.search );
	var query = params.get( 's' ) || ( input ? input.value : '' );

	// Tabs.
	var tabs = page.querySelectorAll( '[data-search-tab]' );
	function select( tab ) {
		Array.prototype.forEach.call( tabs, function ( other ) {
			var panel = document.getElementById( other.getAttribute( 'aria-controls' ) );
			var on = other === tab;
			other.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			if ( panel ) {
				panel.hidden = ! on;
			}
		} );
		if ( window.history && window.history.replaceState ) {
			params.set( 'kind', tab.getAttribute( 'data-search-tab' ) );
			window.history.replaceState( null, '', '?' + params.toString() );
		}
	}
	Array.prototype.forEach.call( tabs, function ( tab, index ) {
		tab.addEventListener( 'click', function ( event ) {
			if ( event.metaKey || event.ctrlKey || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			select( tab );
		} );
		tab.addEventListener( 'keydown', function ( event ) {
			var step = 'ArrowRight' === event.key ? 1 : 'ArrowLeft' === event.key ? -1 : 0;
			if ( step ) {
				var next = tabs[ ( index + step + tabs.length ) % tabs.length ];
				next.focus();
				select( next );
			}
		} );
	} );

	// Clicks.
	page.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( 'a' ) : null;
		var region = link ? link.closest( '[data-search-section]' ) : null;
		if ( ! region || link.hasAttribute( 'data-search-tab' ) || link.closest( '.gallery-pagination' ) ) {
			return;
		}
		// In a gallery, a result is a card or token: position among this page's items.
		var items = region.querySelectorAll( '.gallery-item a' );
		var links = Array.prototype.slice.call( items.length ? items : region.querySelectorAll( 'a' ) );
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( {
			event: 'search_result_click',
			search_query: query,
			search_section: region.getAttribute( 'data-search-section' ),
			search_result_kind: link.getAttribute( 'data-search-kind' ) || region.getAttribute( 'data-search-kind' ) || '',
			search_result_position: links.indexOf( link ) + 1,
		} );
	} );
}() );

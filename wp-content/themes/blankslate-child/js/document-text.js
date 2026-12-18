/**
 * Document page: the versions table drives the text.
 *
 * The server renders the selected version. Browsers never send the URL hash,
 * so on load this reads it (#spa-1.0) and swaps in that version's text and
 * reading bar. Read and Show in the table do the same and write the hash, so
 * a shared link opens that version. The header never changes (rule 10).
 * Spec: plan.md, "White paper as a document version".
 */
( function () {
	'use strict';

	var section = document.getElementById( 'document-text' );
	var table   = document.getElementById( 'document-versions' );

	// -------------------------------------------------------------------------
	// Text: swap the active version
	// -------------------------------------------------------------------------

	function template( key ) {
		if ( ! section || ! key ) {
			return null;
		}
		var templates = section.querySelectorAll( 'template[data-version]' );
		for ( var i = 0; i < templates.length; i++ ) {
			if ( templates[ i ].dataset.version === key ) {
				return templates[ i ];
			}
		}
		return null;
	}

	function activate( key, scroll ) {
		var tpl = template( key );
		if ( ! tpl ) {
			key = section.dataset.selected; // An unknown hash falls back to the selected version.
			tpl = template( key );
		}
		if ( ! tpl ) {
			return;
		}

		section.querySelector( '[data-document-text]' ).innerHTML = tpl.innerHTML;
		section.querySelector( '[data-bar-label]' ).textContent   = tpl.dataset.label;
		section.querySelector( '[data-bar-edition]' ).textContent = 'Edition ' + tpl.dataset.edition;
		section.querySelector( '[data-bar-latest]' ).hidden       = tpl.dataset.latest !== '1';
		// Other versions' PDFs are only in the table (rule 10).
		section.querySelector( '[data-bar-pdf]' ).hidden = key === section.dataset.selected || tpl.dataset.files !== '1';

		if ( table ) {
			table.querySelectorAll( 'tr[data-version]' ).forEach( function ( row ) {
				if ( row.dataset.version === key ) {
					row.setAttribute( 'aria-current', 'true' );
				} else {
					row.removeAttribute( 'aria-current' );
				}
			} );
		}

		if ( scroll ) {
			section.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	}

	function fromHash() {
		var key = decodeURIComponent( window.location.hash.replace( /^#/, '' ) );
		if ( template( key ) ) {
			activate( key, false );
		}
	}

	if ( section ) {
		fromHash();
		window.addEventListener( 'hashchange', fromHash );

		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '[data-read]' );
			if ( ! link ) {
				return;
			}
			e.preventDefault();
			var key = link.dataset.read;
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + key );
			}
			activate( key, true );
		} );
	}

	// -------------------------------------------------------------------------
	// Table: filter by language
	// -------------------------------------------------------------------------

	if ( ! table ) {
		return;
	}

	var rows = table.querySelectorAll( 'tr[data-version]' );
	var many = table.dataset.many === '1';

	function filter( lang, showAll ) {
		rows.forEach( function ( row ) {
			if ( lang ) {
				row.hidden = row.dataset.lang !== lang;
			} else {
				// Many languages open on each language's newest version.
				row.hidden = many && ! showAll && row.dataset.newest !== '1';
			}
		} );
	}

	// A few languages: buttons.
	table.querySelectorAll( '.language-selector button[data-lang]' ).forEach( function ( button, _, all ) {
		button.addEventListener( 'click', function () {
			all.forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b === button ? 'true' : 'false' );
			} );
			filter( button.dataset.lang, true );
		} );
	} );

	// Many languages: a picker and "Show all versions".
	var picker  = table.querySelector( '#document-language' );
	var showAll = table.querySelector( '[data-show-all]' );
	if ( picker ) {
		var codes = {};
		table.querySelectorAll( '#document-languages option' ).forEach( function ( option ) {
			codes[ option.value.toLowerCase() ] = option.dataset.lang;
		} );
		picker.addEventListener( 'input', function () {
			var lang = codes[ picker.value.trim().toLowerCase() ] || '';
			if ( lang || '' === picker.value.trim() ) {
				filter( lang, false );
			}
		} );
	}
	if ( showAll ) {
		showAll.addEventListener( 'click', function () {
			if ( picker ) {
				picker.value = '';
			}
			filter( '', true );
		} );
	}
}() );

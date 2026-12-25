/**
 * Import Offers: show the offers a page at a time, with a search. Every row stays in the form, so
 * offers ticked on other pages are sent too. Without this script the whole list shows.
 */
( function () {
	'use strict';

	var box = document.querySelector( '.wtbp-offers' );
	if ( ! box ) {
		return;
	}
	var PER_PAGE = parseInt( box.getAttribute( 'data-per-page' ), 10 ) || 25;
	var STORE    = 'wtbp-offers';
	var STORE_FOR = 10 * 60 * 1000; // Come back to the same page if the import finishes within ten minutes.
	var text     = window.wtbpOffers || {};
	var form     = box.closest( 'form' );
	var rows     = Array.prototype.slice.call( box.querySelectorAll( 'tbody tr' ) ).map( function ( row ) {
		return { row: row, check: row.querySelector( '.wtbp-offer' ), text: row.textContent.toLowerCase() };
	} );
	var search   = box.querySelector( '.wtbp-offers__search input' );
	var all      = box.querySelector( '.wtbp-offers__all input' );
	var none     = box.querySelector( '.wtbp-offers__none' );
	var bars     = Array.prototype.slice.call( box.querySelectorAll( '.wtbp-offers__bar' ) );
	var page     = 1;
	var pages    = 1;
	var found    = rows;

	function fill( string, values ) {
		return ( string || '' ).replace( /%(\d)\$[sd]/g, function ( match, n ) {
			return values[ n - 1 ];
		} );
	}

	function shown() {
		return found.slice( ( page - 1 ) * PER_PAGE, page * PER_PAGE );
	}

	function counts() {
		var chosen = rows.filter( function ( r ) {
			return r.check.checked;
		} ).length;
		var free = shown().filter( function ( r ) {
			return ! r.check.disabled;
		} );
		var on = free.filter( function ( r ) {
			return r.check.checked;
		} ).length;
		all.disabled      = ! free.length;
		all.checked       = free.length > 0 && on === free.length;
		all.indeterminate = on > 0 && on < free.length;
		bars.forEach( function ( bar ) {
			bar.querySelector( '.wtbp-offers__chosen' ).hidden = ! chosen;
			bar.querySelector( '.wtbp-offers__chosen-count' ).textContent = fill( text.chosen, [ chosen ] );
		} );
	}

	function show() {
		pages = Math.max( 1, Math.ceil( found.length / PER_PAGE ) );
		page  = Math.min( Math.max( 1, page ), pages );
		var now = shown();
		rows.forEach( function ( r ) {
			r.row.hidden = true;
		} );
		now.forEach( function ( r, i ) {
			r.row.hidden = false;
			r.row.classList.toggle( 'alternate', 0 === i % 2 );
		} );
		none.hidden = found.length > 0;
		bars.forEach( function ( bar ) {
			bar.hidden = false;
			var first = ( page - 1 ) * PER_PAGE;
			bar.querySelector( '.wtbp-offers__count' ).textContent = found.length ? fill( text.range, [ first + 1, first + now.length, found.length ] ) : '';
			bar.querySelector( '.wtbp-offers__pages' ).hidden = pages < 2;
			bar.querySelector( '.wtbp-offers__page' ).textContent = fill( text.page, [ page, pages ] );
			bar.querySelectorAll( '[data-go]' ).forEach( function ( button ) {
				var back = 'first' === button.getAttribute( 'data-go' ) || 'prev' === button.getAttribute( 'data-go' );
				button.disabled = back ? page <= 1 : page >= pages;
			} );
		} );
		counts();
	}

	function filter() {
		var words = search.value.toLowerCase().split( /\s+/ ).filter( Boolean );
		found = words.length ? rows.filter( function ( r ) {
			return words.every( function ( word ) {
				return r.text.indexOf( word ) !== -1;
			} );
		} ) : rows;
	}

	bars.forEach( function ( bar, i ) {
		bar.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.wtbp-offers__clear' ) ) {
				rows.forEach( function ( r ) {
					r.check.checked = false;
				} );
				counts();
				search.focus();
				return;
			}
			var button = e.target.closest( '[data-go]' );
			if ( ! button ) {
				return;
			}
			page = { first: 1, prev: page - 1, next: page + 1, last: pages }[ button.getAttribute( 'data-go' ) ];
			show();
			if ( button.disabled ) { // The first or last page: keep keyboard focus in the buttons.
				var other = bar.querySelector( '[data-go]:not(:disabled)' );
				if ( other ) {
					other.focus();
				}
			}
			if ( i > 0 ) { // The buttons under the list: start the next page from its top.
				box.scrollIntoView( { block: 'start' } );
				window.scrollBy( 0, -46 ); // Below the admin bar.
			}
		} );
	} );

	search.addEventListener( 'input', function () {
		page = 1;
		filter();
		show();
	} );
	search.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault(); // Searching isn't creating items.
		}
	} );

	all.addEventListener( 'click', function () {
		var on = all.checked;
		shown().forEach( function ( r ) {
			if ( ! r.check.disabled ) {
				r.check.checked = on;
			}
		} );
		counts();
	} );
	box.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'wtbp-offer' ) ) {
			counts();
		}
	} );

	// Creating items reloads the page: come back to where you were in the list.
	form.addEventListener( 'submit', function () {
		try {
			window.sessionStorage.setItem( STORE, JSON.stringify( { page: page, search: search.value, at: Date.now() } ) );
		} catch ( e ) {}
	} );
	try {
		var saved = JSON.parse( window.sessionStorage.getItem( STORE ) || 'null' );
		window.sessionStorage.removeItem( STORE );
		if ( saved && Date.now() - saved.at < STORE_FOR ) {
			search.value = saved.search;
			page         = saved.page;
		}
	} catch ( e ) {}

	box.querySelector( '.wtbp-offers__search' ).hidden = false;
	box.querySelector( 'table' ).classList.remove( 'striped' ); // Hidden rows would upset the stripes.
	filter();
	show();
	// The browser may put ticks back when you use the Back button, after this has run.
	window.addEventListener( 'pageshow', counts );
} )();

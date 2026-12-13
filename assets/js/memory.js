/** Translation memory screen. Plain JavaScript, no build step. */
( function () {
	'use strict';

	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var apiFetch = wp.apiFetch;
	var NS = '/lingobridge/v1/memory';
	var SVG = 'http://www.w3.org/2000/svg';

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			var value = attrs[ key ];
			if ( key === 'text' ) {
				node.textContent = value;
			} else if ( key === 'className' ) {
				node.className = value;
			} else if ( key.indexOf( 'on' ) === 0 ) {
				node.addEventListener( key.substring( 2 ).toLowerCase(), value );
			} else {
				node.setAttribute( key, String( value ) );
			}
		} );
		( children || [] ).forEach( function ( child ) { node.appendChild( child ); } );
		return node;
	}

	function clear( node ) {
		while ( node.firstChild ) {
			node.removeChild( node.firstChild );
		}
	}

	function icon( name ) {
		var svg = document.createElementNS( SVG, 'svg' );
		svg.setAttribute( 'class', 'lb-icon' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		var use = document.createElementNS( SVG, 'use' );
		use.setAttribute( 'href', '#lingobridge-i-' + name );
		svg.appendChild( use );
		return svg;
	}

	function button( name, text, action, primary ) {
		var children = [ el( 'span', { text: text } ) ];
		if ( name ) {
			children.unshift( icon( name ) );
		}
		return el( 'button', { type: 'button', className: 'lb-btn' + ( primary ? ' lb-btn--primary' : '' ), onClick: action }, children );
	}

	function errorText( error ) {
		return error && error.message ? error.message : __( 'Something went wrong. Please try again.', 'lingobridge' );
	}

	wp.domReady( function () {
		var root = document.getElementById( 'lingobridge-memory' );
		if ( ! root ) {
			return;
		}
		clear( root );
		var page = 1;
		var pages = 1;
		var total = 0;
		var sequence = 0;
		var timer;
		var search = el( 'input', { id: 'lb-memory-search', type: 'search', className: 'lb-input' } );
		var pair = el( 'select', { id: 'lb-memory-pair', className: 'lb-input' } );
		var count = el( 'span', { className: 'lb-memory-count' } );
		var status = el( 'p', { className: 'lb-memory-status', 'aria-live': 'polite', 'aria-atomic': 'true' } );
		var list = el( 'ul', { className: 'lb-memory-list', 'aria-label': __( 'Translation memory entries', 'lingobridge' ), tabindex: '-1' } );
		var pager = el( 'nav', { className: 'lb-memory-pagination', 'aria-label': __( 'Translation memory pagination', 'lingobridge' ) } );
		root.appendChild( el( 'p', { className: 'lb-memory-note', text: __( 'Tags like <x1/> stand for links and formatting: keep them. Changes here are used by later translations; pages that are already translated do not change until you translate them again.', 'lingobridge' ) } ) );
		root.appendChild( el( 'div', { className: 'lb-memory-toolbar' }, [
			el( 'div', { className: 'lb-memory-field' }, [ el( 'label', { for: 'lb-memory-search', text: __( 'Search', 'lingobridge' ) } ), search ] ),
			el( 'div', { className: 'lb-memory-field' }, [ el( 'label', { for: 'lb-memory-pair', text: __( 'Language pair', 'lingobridge' ) } ), pair ] ),
			count
		] ) );
		root.appendChild( status );
		root.appendChild( list );
		root.appendChild( pager );

		function pairs( values ) {
			var selected = pair.value;
			clear( pair );
			pair.appendChild( el( 'option', { value: '', text: __( 'All languages', 'lingobridge' ) } ) );
			var found = false;
			values.forEach( function ( value ) {
				var key = value.source_lang + '|' + value.target_lang;
				found = found || key === selected;
				pair.appendChild( el( 'option', { value: key, text: value.source_lang.toUpperCase() + ' → ' + value.target_lang.toUpperCase() + ' (' + value.count + ')' } ) );
			} );
			// Retain an active pair after deleting its final entry.
			if ( selected && ! found ) {
				pair.appendChild( el( 'option', { value: selected, text: selected.split( '|' ).join( ' → ' ).toUpperCase() + ' (0)' } ) );
			}
			pair.value = selected;
		}

		function row( item ) {
			var entry = el( 'li', { className: 'lb-memory-row' } );
			var target = el( 'div', { className: 'lb-memory-translation' } );
			var actions = el( 'div', { className: 'lb-memory-actions' } );
			var rowStatus = el( 'p', { className: 'lb-memory-status', 'aria-live': 'polite', 'aria-atomic': 'true' } );
			var provider = el( 'span', { text: item.provider } );
			var edit;
			entry.appendChild( el( 'h2', { className: 'lb-memory-languages', text: item.source_lang.toUpperCase() + ' → ' + item.target_lang.toUpperCase() } ) );
			entry.appendChild( el( 'div', { className: 'lb-memory-texts' }, [
				el( 'div', {}, [ el( 'h3', { text: __( 'Source text', 'lingobridge' ) } ), el( 'p', { className: 'lb-memory-text', dir: 'auto', text: item.source_text } ) ] ),
				el( 'div', {}, [ el( 'h3', { text: __( 'Translated text', 'lingobridge' ) } ), target ] )
			] ) );
			var date = new Date( item.created_at.replace( ' ', 'T' ) + 'Z' );
			entry.appendChild( el( 'div', { className: 'lb-memory-meta' }, [
				el( 'span', {}, [ el( 'span', { text: __( 'Provider:', 'lingobridge' ) + ' ' } ), provider ] ),
				el( 'span', {}, [ el( 'span', { text: __( 'Created:', 'lingobridge' ) + ' ' } ), el( 'time', { datetime: item.created_at.replace( ' ', 'T' ) + 'Z', text: isNaN( date.getTime() ) ? item.created_at : date.toLocaleString() } ) ] )
			] ) );
			entry.appendChild( actions );
			entry.appendChild( rowStatus );

			function display( focus ) {
				clear( target );
				target.appendChild( el( 'p', { className: 'lb-memory-text', dir: 'auto', text: item.target_text } ) );
				clear( actions );
				edit = button( 'edit', __( 'Edit', 'lingobridge' ), editing );
				actions.appendChild( edit );
				actions.appendChild( button( 'trash', __( 'Delete', 'lingobridge' ), confirmDelete ) );
				if ( focus ) {
					edit.focus();
				}
			}

			function editing() {
				rowStatus.textContent = '';
				clear( target );
				var id = 'lb-memory-target-' + item.id;
				var input = el( 'textarea', { id: id, className: 'lb-input', rows: '5', dir: 'auto', 'aria-describedby': id + '-status' } );
				rowStatus.id = id + '-status';
				input.value = item.target_text;
				target.appendChild( el( 'label', { for: id, className: 'screen-reader-text', text: __( 'Translated text', 'lingobridge' ) } ) );
				target.appendChild( input );
				clear( actions );
				var cancel = button( null, __( 'Cancel', 'lingobridge' ), function () { rowStatus.textContent = ''; display( true ); } );
				var save = button( 'save', __( 'Save', 'lingobridge' ), function () {
					save.disabled = true;
					cancel.disabled = true;
					input.disabled = true;
					rowStatus.textContent = __( 'Saving…', 'lingobridge' );
					apiFetch( { path: NS + '/' + item.id, method: 'POST', data: { target_text: input.value } } ).then( function ( updated ) {
						item = updated;
						provider.textContent = item.provider;
						display( true );
						rowStatus.textContent = __( 'Entry saved.', 'lingobridge' );
					}, function ( error ) {
						save.disabled = false;
						cancel.disabled = false;
						input.disabled = false;
						rowStatus.textContent = errorText( error );
						input.focus();
					} );
				}, true );
				actions.appendChild( save );
				actions.appendChild( cancel );
				input.focus();
			}

			function confirmDelete() {
				clear( actions );
				rowStatus.textContent = '';
				var yes = button( 'trash', __( 'Yes', 'lingobridge' ), function () {
					yes.disabled = true;
					no.disabled = true;
					rowStatus.textContent = __( 'Deleting…', 'lingobridge' );
					apiFetch( { path: NS + '/' + item.id, method: 'DELETE' } ).then( function () {
						status.textContent = __( 'Entry deleted.', 'lingobridge' );
						if ( entry.parentNode ) {
							entry.parentNode.removeChild( entry );
							total = Math.max( 0, total - 1 );
						}
						page = Math.min( page, Math.max( 1, Math.ceil( total / 20 ) ) );
						load( true, true );
					}, function ( error ) {
						yes.disabled = false;
						no.disabled = false;
						rowStatus.textContent = errorText( error );
					} );
				} );
				var no = button( null, __( 'No', 'lingobridge' ), function () { display( true ); } );
				actions.appendChild( el( 'span', { text: __( 'Delete this entry?', 'lingobridge' ) } ) );
				actions.appendChild( yes );
				actions.appendChild( no );
				no.focus();
			}
			display( false );
			return entry;
		}

		function pagination() {
			clear( pager );
			var prev = button( 'prev', __( 'Previous', 'lingobridge' ), function () { page -= 1; load( true ); } );
			var next = button( 'next', __( 'Next', 'lingobridge' ), function () { page += 1; load( true ); } );
			prev.disabled = page <= 1;
			next.disabled = page >= pages;
			pager.appendChild( prev );
			/* translators: 1: current page, 2: number of pages. */
			pager.appendChild( el( 'span', { text: sprintf( __( 'Page %1$d of %2$d', 'lingobridge' ), page, pages ) } ) );
			pager.appendChild( next );
			/* translators: %d: number of entries matching the filters. */
			count.textContent = sprintf( __( '%d entries', 'lingobridge' ), total );
		}

		function load( focus, keepMessage ) {
			clearTimeout( timer );
			var current = ++sequence;
			var codes = pair.value ? pair.value.split( '|' ) : [ '', '' ];
			var path = NS + '?page=' + page + '&per_page=20&search=' + encodeURIComponent( search.value ) + '&source=' + encodeURIComponent( codes[ 0 ] ) + '&target=' + encodeURIComponent( codes[ 1 ] );
			clear( list );
			clear( pager );
			count.textContent = '';
			list.setAttribute( 'aria-busy', 'true' );
			if ( ! keepMessage ) {
				status.textContent = __( 'Loading…', 'lingobridge' );
			}
			apiFetch( { path: path } ).then( function ( data ) {
				if ( current !== sequence ) {
					return;
				}
				total = data.total;
				pages = Math.max( 1, data.pages );
				if ( page > pages ) {
					page = pages;
					load( focus, keepMessage );
					return;
				}
				pairs( data.pairs );
				list.setAttribute( 'aria-busy', 'false' );
				if ( ! keepMessage ) {
					status.textContent = '';
				}
				data.items.forEach( function ( item ) { list.appendChild( row( item ) ); } );
				if ( ! data.items.length ) {
					list.appendChild( el( 'li', { className: 'lb-memory-empty', text: __( 'No entries found.', 'lingobridge' ) } ) );
				}
				pagination();
				if ( focus ) {
					list.focus();
				}
			}, function ( error ) {
				if ( current !== sequence ) {
					return;
				}
				list.setAttribute( 'aria-busy', 'false' );
				status.textContent = errorText( error );
				pager.appendChild( button( null, __( 'Try again', 'lingobridge' ), function () { load( true ); } ) );
			} );
		}

		search.addEventListener( 'input', function () {
			++sequence;
			clearTimeout( timer );
			page = 1;
			timer = setTimeout( function () { load( false ); }, 300 );
		} );
		pair.addEventListener( 'change', function () { page = 1; load( false ); } );
		pairs( [] );
		load( false );
	} );
}() );

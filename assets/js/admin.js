/**
 * Lingobridge admin screens: wizard, progress, jobs report, settings helpers.
 * Plain JavaScript, no build step. All text goes through wp.i18n and is inserted with textContent.
 */
( function () {
	'use strict';

	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var apiFetch = wp.apiFetch;
	var cfg = window.lingobridgeAdmin || {};
	var NS = '/lingobridge/v1';
	var SVG = 'http://www.w3.org/2000/svg';
	var PER_PAGE = 50;

	/* ---------- tiny DOM helpers ---------- */

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( key ) {
			var value = attrs[ key ];
			if ( value === null || value === undefined || value === false ) {
				return;
			}
			if ( key === 'text' ) {
				node.textContent = value;
			} else if ( key === 'className' ) {
				node.className = value;
			} else if ( key.indexOf( 'on' ) === 0 && typeof value === 'function' ) {
				node.addEventListener( key.substring( 2 ).toLowerCase(), value );
			} else if ( value === true ) {
				node.setAttribute( key, '' );
			} else {
				node.setAttribute( key, String( value ) );
			}
		} );
		add( node, children );
		return node;
	}

	function add( node, children ) {
		( Array.isArray( children ) ? children : children ? [ children ] : [] ).forEach( function ( child ) {
			if ( child === null || child === undefined || child === false ) {
				return;
			}
			node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
		} );
		return node;
	}

	function clear( node ) {
		while ( node.firstChild ) {
			node.removeChild( node.firstChild );
		}
		return node;
	}

	// Icons come from the sprite in views/icons.php. They are decoration; the text next to them has the meaning.
	function icon( name, flip ) {
		var svg = document.createElementNS( SVG, 'svg' );
		svg.setAttribute( 'class', 'lb-icon' + ( flip ? ' lb-flip' : '' ) );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		var use = document.createElementNS( SVG, 'use' );
		use.setAttribute( 'href', '#lingobridge-i-' + name );
		svg.appendChild( use );
		return svg;
	}

	function tile( name, tone, small ) {
		return el( 'span', { className: 'lb-tile lb-tone-' + tone + ( small ? ' lb-tile--small' : '' ) }, icon( name ) );
	}

	function button( iconName, label, onClick, variant, extra ) {
		var attrs = extra || {};
		attrs.type = 'button';
		attrs.className = 'lb-btn' + ( variant ? ' lb-btn--' + variant.split( ' ' ).join( ' lb-btn--' ) : '' );
		attrs.onClick = onClick;
		return el( 'button', attrs, [ iconName ? icon( iconName ) : null, el( 'span', { text: label } ) ] );
	}

	function linkButton( iconName, label, href, variant, newTab ) {
		return el( 'a', {
			className: 'lb-btn' + ( variant ? ' lb-btn--' + variant : '' ),
			href: href,
			target: newTab ? '_blank' : null,
			rel: newTab ? 'noopener noreferrer' : null,
		}, [ iconName ? icon( iconName ) : null, el( 'span', { text: label } ) ] );
	}

	function errorText( err ) {
		return ( err && err.message ) ? err.message : __( 'Something went wrong. Please try again.', 'lingobridge' );
	}

	var TONES = { success: [ 'mint', 'ok' ], info: [ 'sky', 'info' ], warning: [ 'butter', 'warning' ], error: [ 'rose', 'error' ] };

	function callout( type, text, actions ) {
		return el( 'div', { className: 'lb-callout lb-tone-' + TONES[ type ][ 0 ] }, [
			icon( TONES[ type ][ 1 ] ),
			el( 'span', { className: 'lb-callout__text', text: text } ),
		].concat( actions || [] ) );
	}

	function busy( text ) {
		return el( 'div', { className: 'lb-callout lb-tone-iris' }, [
			el( 'span', { className: 'lb-spinner', 'aria-hidden': 'true' } ),
			el( 'span', { className: 'lb-callout__text', text: text } ),
		] );
	}

	function skeleton() {
		return el( 'div', { className: 'lb-card lb-loading', role: 'status' }, [
			el( 'span', { className: 'lb-skeleton' } ),
			el( 'span', { className: 'lb-skeleton' } ),
			el( 'span', { className: 'lb-skeleton' } ),
			el( 'span', { className: 'screen-reader-text', text: __( 'Loading…', 'lingobridge' ) } ),
		] );
	}

	function safeUrl( url ) {
		return /^https?:\/\//i.test( url || '' ) ? url : null;
	}

	/* ---------- toast and dialog ---------- */

	var toasts = null;

	function wrap() {
		return document.querySelector( '.lingobridge-wrap' ) || document.body;
	}

	function toast( type, text ) {
		var card = callout( type, text );
		toasts.appendChild( card );
		setTimeout( function () {
			card.remove();
		}, 6000 );
	}

	/**
	 * Ask before an action that cannot be taken back. Calls `yes` when confirmed.
	 */
	function confirmBox( options, yes ) {
		if ( typeof window.HTMLDialogElement !== 'function' ) {
			if ( window.confirm( options.title + '\n\n' + options.text ) ) {
				yes();
			}
			return;
		}
		var dialog = el( 'dialog', { className: 'lb-dialog', 'aria-labelledby': 'lb-dialog-title', 'aria-describedby': 'lb-dialog-text' } );
		add( dialog, [
			tile( options.icon, options.tone ),
			el( 'h2', { id: 'lb-dialog-title', text: options.title } ),
			el( 'p', { id: 'lb-dialog-text', text: options.text } ),
			el( 'div', { className: 'lb-actions' }, [
				button( null, __( 'Cancel', 'lingobridge' ), function () {
					dialog.close();
				} ),
				button( options.icon, options.ok, function () {
					dialog.close();
					yes();
				}, options.tone === 'rose' ? 'rose' : 'primary' ),
			] ),
		] );
		dialog.addEventListener( 'close', function () {
			dialog.remove();
		} );
		wrap().appendChild( dialog );
		dialog.showModal();
	}

	/* ---------- labels ---------- */

	var STATUS = {
		running: [ __( 'Running', 'lingobridge' ), 'iris', 'timer' ],
		paused: [ __( 'Paused', 'lingobridge' ), 'butter', 'pause' ],
		cancelled: [ __( 'Stopped', 'lingobridge' ), 'peach', 'stop' ],
		done: [ __( 'Finished', 'lingobridge' ), 'mint', 'ok' ],
		pending: [ __( 'Waiting', 'lingobridge' ), 'sky', 'clock' ],
		skipped: [ __( 'Skipped', 'lingobridge' ), 'iris', 'skip' ],
		error: [ __( 'Failed', 'lingobridge' ), 'rose', 'error' ],
	};

	function badge( status, label, problems ) {
		var s = STATUS[ status ] || [ status, 'iris', 'info' ];
		if ( status === 'done' && problems ) {
			s = [ s[ 0 ], 'butter', 'warning' ];
		}
		return el( 'span', { className: 'lb-badge lb-tone-' + s[ 1 ] }, [ icon( s[ 2 ] ), label || s[ 0 ] ] );
	}

	var POST_ICONS = { page: [ 'page', 'sky' ], post: [ 'post', 'peach' ], elementor_library: [ 'template', 'lilac' ], wp_block: [ 'template', 'lilac' ], product: [ 'product', 'rose' ] };
	var TAX_ICONS = { category: [ 'category', 'mint' ], product_cat: [ 'category', 'mint' ], post_tag: [ 'tag', 'butter' ], product_tag: [ 'tag', 'butter' ] };

	function itemIcon( item ) {
		if ( item.type === 'term' ) {
			return TAX_ICONS[ item.sub ] || [ 'taxonomy', 'aqua' ];
		}
		if ( item.type === 'strings' ) {
			return [ 'chars', 'lilac' ];
		}
		if ( item.type === 'media' ) {
			return [ 'image', 'sky' ];
		}
		return item.type === 'menu' ? [ 'menu', 'aqua' ] : POST_ICONS[ item.sub ] || [ 'type', 'iris' ];
	}

	function typeLabel( type ) {
		return { post: __( 'Page/post', 'lingobridge' ), term: __( 'Category/tag', 'lingobridge' ), menu: __( 'Menu', 'lingobridge' ), strings: __( 'Site texts', 'lingobridge' ), media: __( 'Image', 'lingobridge' ) }[ type ] || type;
	}

	function langNames( job ) {
		return job.langs.map( function ( l ) {
			return l.name;
		} ).join( ', ' );
	}

	function segments( counts ) {
		var total = counts.total || 1;
		return [ 'done', 'skipped', 'error' ].map( function ( key ) {
			return el( 'span', { className: 'lb-bar__' + key, style: 'inline-size:' + ( 100 * counts[ key ] / total ) + '%' } );
		} );
	}

	/* ---------- donation ---------- */

	function dismissDonation( card ) {
		apiFetch( { path: NS + '/donation/dismiss', method: 'POST' } ).catch( function () {} );
		// On the settings screen the card has a column of its own: remove the column too.
		var aside = card.closest( '.lb-settings__aside' );
		if ( aside ) {
			aside.closest( '.lb-settings' ).classList.remove( 'lb-settings--aside' );
			aside.remove();
		} else {
			card.remove();
		}
	}

	function byline( url ) {
		/* translators: %s: author name */
		var parts = __( 'Made by %s', 'lingobridge' ).split( '%s' );
		var name = /^https:\/\//i.test( url || '' )
			? el( 'a', { href: url, target: '_blank', rel: 'noopener noreferrer', text: 'Mehmet Aksoy' } )
			: 'Mehmet Aksoy';
		return el( 'span', { className: 'lb-donate__eyebrow' }, [ parts[ 0 ], name, parts.slice( 1 ).join( 'Mehmet Aksoy' ) ] );
	}

	function donationCard( donate ) {
		// The jobs screen already has the card in the page.
		if ( ! donate || ! donate.visible || ! safeUrl( donate.url ) || document.getElementById( 'lingobridge-donate' ) ) {
			return null;
		}
		var card = el( 'aside', { className: 'lingobridge-donate lb-donate', 'aria-label': __( 'Support Lingobridge', 'lingobridge' ) }, [
			el( 'span', { className: 'lb-donate__art', 'aria-hidden': 'true' }, [ tile( 'heart', 'rose' ), tile( 'language', 'lilac' ), tile( 'coffee', 'peach' ) ] ),
			el( 'div', { className: 'lb-donate__text' }, [
				byline( donate.author ),
				el( 'strong', { text: __( 'Your site is ready in new languages.', 'lingobridge' ) } ),
				el( 'span', { text: __( 'This plugin is free and open source. If it saved you time, you can support its development.', 'lingobridge' ) } ),
			] ),
			el( 'div', { className: 'lb-donate__actions' }, [
				linkButton( 'coffee', __( 'Support the project', 'lingobridge' ), donate.url, 'rose', true ),
				button( null, __( 'Don’t show again', 'lingobridge' ), function () {
					dismissDonation( card );
				}, 'quiet' ),
			] ),
		] );
		return card;
	}

	function bindStaticDonation() {
		document.querySelectorAll( '.lingobridge-donate-dismiss' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				dismissDonation( btn.closest( '.lingobridge-donate' ) );
			} );
		} );
	}

	/* ---------- progress view (shared by wizard and jobs) ---------- */

	/**
	 * @param {Element}  root   Where to draw.
	 * @param {Object}   job    Job payload, or only { id } while it is still unknown.
	 * @param {Object}   links  { report: bool, back: function|string }
	 * @param {Function} onJob  Called with every new payload.
	 */
	function ProgressView( root, job, links, onJob, onMissing ) {
		this.root = root;
		this.jobId = job.id;
		this.links = links || {};
		this.onJob = onJob;
		this.onMissing = onMissing;
		this.timer = null;
		this.stopped = false;
		this.request = 0;
		this.parts = null;
		if ( job.status ) {
			this.render( job );
		} else {
			add( root, skeleton() );
		}
		this.poll( ! job.status ? false : true );
		// A hidden tab looks only every few seconds; coming back shows the current state at once.
		var self = this;
		this.onVisible = function () {
			if ( ! document.hidden && ! self.stopped && self.parts && self.lastStatus === 'running' ) {
				self.poll( true );
			}
		};
		document.addEventListener( 'visibilitychange', this.onVisible );
	}

	ProgressView.prototype.destroy = function () {
		this.stopped = true;
		clearTimeout( this.timer );
		document.removeEventListener( 'visibilitychange', this.onVisible );
	};

	ProgressView.prototype.poll = function ( tick ) {
		var self = this;
		if ( self.stopped ) {
			return;
		}
		clearTimeout( self.timer );
		// Only the newest answer counts: a slow "tick" must not undo a pause that was shown meanwhile.
		var request = ++self.request;
		apiFetch( { path: NS + '/jobs/' + self.jobId + ( tick ? '?tick=1' : '' ) } ).then( function ( job ) {
			if ( self.stopped || request !== self.request ) {
				return;
			}
			self.failures = 0;
			self.lastStatus = job.status;
			self.render( job );
			if ( job.status === 'running' ) {
				// Right after the first look the job is pushed on at once; a hidden tab only checks now and then.
				self.timer = setTimeout( function () {
					self.poll( ! document.hidden );
				}, document.hidden ? 10000 : tick ? 1500 : 200 );
			}
		} ).catch( function ( err ) {
			if ( self.stopped || request !== self.request ) {
				return;
			}
			// A deleted job, or one that belongs to somebody else: asking again cannot help.
			if ( err && err.code === 'lingobridge_no_job' ) {
				self.stopped = true;
				self.parts = null;
				add( clear( self.root ), callout( 'error', errorText( err ) ) );
				if ( self.onMissing ) {
					self.onMissing();
				}
				return;
			}
			// A short network or server hiccup does not stop the job, so keep looking.
			self.failures = ( self.failures || 0 ) + 1;
			if ( self.parts && self.failures < 5 ) {
				self.timer = setTimeout( function () {
					self.poll( false );
				}, 4000 * self.failures );
				return;
			}
			self.parts = null;
			add( clear( self.root ), callout( 'error', errorText( err ), [ button( 'retry', __( 'Try again', 'lingobridge' ), function () {
				self.failures = 0;
				clear( self.root );
				self.poll( false );
			} ) ] ) );
		} );
	};

	ProgressView.prototype.action = function ( action, btn ) {
		var self = this;
		if ( btn ) {
			btn.disabled = true;
		}
		apiFetch( { path: NS + '/jobs/' + self.jobId + '/action', method: 'POST', data: { action: action } } ).then( function ( res ) {
			if ( action === 'publish' ) {
				toast( 'success', sprintf( /* translators: %d: number of translations */ _n( '%d translation published.', '%d translations published.', res.published, 'lingobridge' ), res.published ) );
			}
			self.actionsKey = '';
			self.poll( false );
		} ).catch( function ( err ) {
			toast( 'error', errorText( err ) );
			self.actionsKey = '';
			self.poll( false );
		} );
	};

	ProgressView.prototype.build = function () {
		var p = {
			title: el( 'h2' ),
			meta: el( 'p', { className: 'lb-hint' } ),
			icon: el( 'span' ),
			badge: el( 'span' ),
			value: el( 'strong' ),
			items: el( 'span' ),
			bar: el( 'div', { className: 'lb-bar', role: 'progressbar', 'aria-valuemin': 0, 'aria-valuemax': 100, 'aria-label': __( 'Progress', 'lingobridge' ) }, segments( { total: 1, done: 0, skipped: 0, error: 0 } ) ),
			stats: {},
			live: el( 'p', { className: 'screen-reader-text', 'aria-live': 'polite' } ),
			message: el( 'div', { className: 'lb-messages' } ),
			actions: el( 'div', { className: 'lb-actions' } ),
			problems: el( 'div' ),
			donate: el( 'div' ),
		};
		var stats = el( 'ul', { className: 'lb-stats' }, [
			[ 'done', 'mint', 'ok', __( 'translated', 'lingobridge' ) ],
			[ 'skipped', 'iris', 'skip', __( 'skipped', 'lingobridge' ) ],
			[ 'error', 'rose', 'error', __( 'failed', 'lingobridge' ) ],
			[ 'waiting', 'sky', 'clock', __( 'waiting', 'lingobridge' ) ],
		].map( function ( s ) {
			p.stats[ s[ 0 ] ] = el( 'strong' );
			return el( 'li', { className: 'lb-stat lb-tone-' + s[ 1 ] }, [ icon( s[ 2 ] ), el( 'div', {}, [ p.stats[ s[ 0 ] ], el( 'span', { text: s[ 3 ] } ) ] ) ] );
		} ) );
		add( clear( this.root ), [
			el( 'div', { className: 'lb-card__head' }, [ p.icon, el( 'div', {}, [ p.title, p.meta ] ), p.badge ] ),
			el( 'div', { className: 'lb-progress__value' }, [ p.value, p.items ] ),
			p.bar, stats, p.live, p.message, p.actions, p.problems, p.donate,
		] );
		this.parts = p;
		this.actionsKey = '';
		this.problemsKey = '';
	};

	ProgressView.prototype.render = function ( job ) {
		var self = this;
		var c = job.counts;
		if ( ! self.parts ) {
			self.build();
		}
		var p = self.parts;
		p.title.textContent = sprintf( /* translators: %s: list of languages */ __( 'Translation into %s', 'lingobridge' ), langNames( job ) );
		p.meta.textContent = ( job.trial ? __( 'Trial of one page', 'lingobridge' ) + ' · ' : '' ) + job.created_at;
		p.value.textContent = job.progress + '%';
		p.items.textContent = sprintf( /* translators: 1: finished items, 2: all items */ __( '%1$d of %2$d items', 'lingobridge' ), c.done + c.skipped + c.error, c.total );
		p.bar.setAttribute( 'aria-valuenow', job.progress );
		segments( c ).forEach( function ( s, i ) {
			p.bar.children[ i ].setAttribute( 'style', s.getAttribute( 'style' ) );
		} );
		p.stats.done.textContent = c.done;
		p.stats.skipped.textContent = c.skipped;
		p.stats.error.textContent = c.error;
		p.stats.waiting.textContent = c.pending + c.running;

		// Buttons are only drawn again when they change, so keyboard focus stays where it is.
		var key = [ job.status, job.message, c.error > 0, c.done > 0 ].join( '|' );
		if ( key !== self.actionsKey ) {
			self.actionsKey = key;
			var head = job.status === 'done' ? ( c.error ? [ 'warning', 'butter' ] : [ 'party', 'mint' ] ) : { running: [ 'rocket', 'iris' ], paused: [ 'pause', 'butter' ], cancelled: [ 'stop', 'peach' ] }[ job.status ];
			add( clear( p.icon ), tile( head[ 0 ], head[ 1 ] ) );
			add( clear( p.badge ), badge( job.status, null, c.error ) );
			self.renderMessage( job );
			self.renderActions( job );
			p.live.textContent = STATUS[ job.status ][ 0 ];
		}
		var problems = JSON.stringify( job.errors || [] );
		if ( problems !== self.problemsKey ) {
			self.problemsKey = problems;
			clear( p.problems );
			if ( job.errors && job.errors.length && self.links.report ) {
				add( p.problems, el( 'div', { className: 'lb-problems' }, [ el( 'h3', { text: __( 'Latest problems', 'lingobridge' ) } ), itemsTable( job.errors ) ] ) );
			}
		}
		if ( job.status === 'done' && ! c.error && ! p.donate.firstChild && ! job.trial ) {
			add( p.donate, donationCard( job.donate ) );
		}
		if ( self.onJob ) {
			self.onJob( job );
		}
	};

	ProgressView.prototype.renderMessage = function ( job ) {
		var c = job.counts;
		var box = clear( this.parts.message );
		if ( job.message ) {
			add( box, callout( job.status === 'paused' ? 'warning' : 'info', job.message ) );
		}
		if ( job.status === 'running' ) {
			add( box, el( 'p', { className: 'lb-note' }, [ icon( 'cloud' ), __( 'You can leave this screen; translation continues in the background.', 'lingobridge' ) ] ) );
		}
		if ( job.status === 'done' ) {
			add( box, c.error
				? callout( 'warning', sprintf( /* translators: %d: number of failed items */ _n( 'Finished with %d failed item. Nothing was written for failed items; you can try them again.', 'Finished with %d failed items. Nothing was written for failed items; you can try them again.', c.error, 'lingobridge' ), c.error ) )
				: callout( 'success', c.done ? __( 'All done. Review the drafts, then publish them in one step.', 'lingobridge' ) : __( 'Everything was already translated, so nothing had to be done.', 'lingobridge' ) ) );
		}
	};

	ProgressView.prototype.renderActions = function ( job ) {
		var self = this;
		var c = job.counts;
		var box = clear( self.parts.actions );
		function act( iconName, label, action, variant ) {
			var btn = button( iconName, label, function () {
				self.action( action, btn );
			}, variant );
			return btn;
		}
		if ( job.status === 'running' ) {
			add( box, act( 'pause', __( 'Pause', 'lingobridge' ), 'pause' ) );
		}
		if ( job.status === 'paused' ) {
			add( box, act( 'play', __( 'Continue', 'lingobridge' ), 'resume', 'primary' ) );
		}
		if ( job.status === 'done' && c.done > 0 ) {
			add( box, button( 'publish', __( 'Publish all drafts', 'lingobridge' ), function () {
				confirmBox( {
					icon: 'publish',
					tone: 'iris',
					title: __( 'Publish all drafts?', 'lingobridge' ),
					text: __( 'Publish every draft translation from this job whose original is published?', 'lingobridge' ),
					ok: __( 'Publish', 'lingobridge' ),
				}, function () {
					self.action( 'publish' );
				} );
			}, 'primary' ) );
		}
		if ( c.error > 0 && ( job.status === 'done' || job.status === 'paused' ) ) {
			add( box, act( 'retry', __( 'Try failed items again', 'lingobridge' ), 'retry' ) );
		}
		if ( job.status === 'running' || job.status === 'paused' ) {
			add( box, button( 'stop', __( 'Stop', 'lingobridge' ), function () {
				confirmBox( {
					icon: 'stop',
					tone: 'rose',
					title: __( 'Stop this translation?', 'lingobridge' ),
					text: __( 'Finished items stay translated. A stopped job cannot be continued; use Pause for a break.', 'lingobridge' ),
					ok: __( 'Stop', 'lingobridge' ),
				}, function () {
					self.action( 'cancel' );
				} );
			} ) );
		}
		if ( self.links.report ) {
			add( box, linkButton( 'summary', __( 'Open full report', 'lingobridge' ), cfg.jobsUrl + '&job=' + job.id ) );
		}
		if ( typeof self.links.back === 'function' && job.status !== 'running' ) {
			add( box, button( 'rocket', __( 'New translation', 'lingobridge' ), self.links.back, 'quiet' ) );
		}
	};

	function itemsTable( items ) {
		var rows = items.map( function ( item ) {
			var look = itemIcon( item );
			var links = [];
			if ( safeUrl( item.view_url ) ) {
				links.push( linkButton( 'eye', __( 'View', 'lingobridge' ), item.view_url, 'quiet', true ) );
			}
			if ( safeUrl( item.edit_url ) ) {
				links.push( linkButton( 'edit', __( 'Edit', 'lingobridge' ), item.edit_url, 'quiet' ) );
			}
			return el( 'tr', {}, [
				el( 'td', {}, el( 'div', { className: 'lb-item' }, [
					tile( look[ 0 ], look[ 1 ], true ),
					el( 'span', {}, [ el( 'strong', { text: item.title || '#' } ), el( 'span', { text: typeLabel( item.type ) } ) ] ),
				] ) ),
				el( 'td', {}, el( 'span', { className: 'lb-badge lb-tone-iris', text: item.lang.toUpperCase() } ) ),
				el( 'td', {}, badge( item.status, item.status === 'done' ? __( 'Translated', 'lingobridge' ) : null ) ),
				el( 'td', { className: 'lb-table__note', text: item.message || '' } ),
				el( 'td', { className: 'lb-table__links' }, links ),
			] );
		} );
		return el( 'table', { className: 'lb-table' }, [
			el( 'thead', {}, el( 'tr', {}, [
				el( 'th', { scope: 'col', text: __( 'Item', 'lingobridge' ) } ),
				el( 'th', { scope: 'col', text: __( 'Language', 'lingobridge' ) } ),
				el( 'th', { scope: 'col', text: __( 'Status', 'lingobridge' ) } ),
				el( 'th', { scope: 'col', text: __( 'Note', 'lingobridge' ) } ),
				el( 'th', { scope: 'col' }, el( 'span', { className: 'screen-reader-text', text: __( 'Links', 'lingobridge' ) } ) ),
			] ) ),
			el( 'tbody', {}, rows ),
		] );
	}

	/* ---------- wizard ---------- */

	function Wizard( root ) {
		this.root = root;
		this.env = null;
		this.progress = null;
		this.start();
	}

	Wizard.prototype.start = function () {
		var self = this;
		Promise.all( [ apiFetch( { path: NS + '/environment' } ), apiFetch( { path: NS + '/jobs' } ) ] ).then( function ( res ) {
			self.env = res[ 0 ];
			var running = ( res[ 1 ] || [] ).filter( function ( j ) {
				return ! j.trial && ( j.status === 'running' || j.status === 'paused' );
			} );
			if ( running.length ) {
				self.showProgress( running[ 0 ] );
			} else {
				self.renderForm();
			}
		} ).catch( function ( err ) {
			add( clear( self.root ), callout( 'error', errorText( err ), [ button( 'retry', __( 'Try again', 'lingobridge' ), function () {
				add( clear( self.root ), skeleton() );
				self.start();
			} ) ] ) );
		} );
	};

	Wizard.prototype.showProgress = function ( job ) {
		var self = this;
		clear( self.root );
		var box = el( 'section', { className: 'lb-card' } );
		self.root.appendChild( box );
		window.scrollTo( 0, 0 );
		self.progress = new ProgressView( box, job, { report: true, back: function () {
			self.progress.destroy();
			self.renderForm();
		} } );
	};

	function cardHead( iconName, tone, title, text, optional ) {
		return el( 'div', { className: 'lb-card__head' }, [
			tile( iconName, tone ),
			el( 'div', {}, [
				el( 'h2', {}, [ title, optional ? el( 'span', { className: 'lb-optional', text: __( 'optional', 'lingobridge' ) } ) : null ] ),
				text ? el( 'p', { className: 'lb-hint', text: text } ) : null,
			] ),
		] );
	}

	/**
	 * Checkbox or radio drawn as a card.
	 */
	var choiceId = 0;

	function choice( type, name, value, checked, lead, label, hint, inlineHint ) {
		var hintId = hint && ! inlineHint ? 'lb-choice-hint-js-' + ( ++choiceId ) : null;
		var card = el( 'label', { className: 'lb-choice' }, [
			el( 'input', { type: type, name: name, value: value, checked: checked, 'aria-describedby': hintId } ),
			el( 'span', { className: 'lb-choice__box' }, [
				lead,
				el( 'span', { className: 'lb-choice__text' }, [ label, hint && inlineHint ? el( 'small', { text: hint } ) : null ] ),
				el( 'span', { className: 'lb-choice__mark', 'aria-hidden': 'true' }, icon( 'check' ) ),
			] ),
		] );
		return el( 'div', { className: 'lb-choice-wrap' + ( hintId ? ' lb-choice-wrap--hint' : '' ) }, [
			card,
			hintId ? el( 'button', {
				type: 'button', className: 'lb-choice__info',
				/* translators: %s: choice card title. */
				'aria-label': sprintf( __( 'More about: %s', 'lingobridge' ), label ),
				'aria-expanded': 'false', 'aria-controls': hintId,
			}, icon( 'info' ) ) : null,
			hintId ? el( 'div', { className: 'lb-choice__popover', id: hintId, role: 'tooltip', hidden: true, text: hint } ) : null,
		] );
	}

	// One delegated handler serves static settings cards and cards added by the wizard.
	function bindChoicePopovers() {
		var active = null;
		var hover = window.matchMedia( '(hover: hover)' );
		var restoringFocus = false;
		// Opened by a click or tap: stays open until clicked again, Escape or a click elsewhere.
		var pinned = false;
		function close() {
			pinned = false;
			if ( active ) {
				var panel = document.getElementById( active.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = true;
				}
				active.setAttribute( 'aria-expanded', 'false' );
				active = null;
			}
		}
		function open( btn ) {
			if ( active === btn ) {
				return;
			}
			close();
			active = btn;
			var panel = document.getElementById( btn.getAttribute( 'aria-controls' ) );
			panel.hidden = false;
			btn.setAttribute( 'aria-expanded', 'true' );
			var anchor = btn.getBoundingClientRect();
			var bounds = panel.getBoundingClientRect();
			var width = document.documentElement.clientWidth;
			var rtl = window.getComputedStyle( btn ).direction === 'rtl';
			var left = Math.max( 8, Math.min( rtl ? anchor.left : anchor.right - bounds.width, width - bounds.width - 8 ) );
			panel.style.insetInlineStart = ( rtl ? width - left - bounds.width : left ) + 'px';
			panel.style.insetBlockStart = Math.max( 8, Math.min( anchor.bottom, window.innerHeight - bounds.height - 8 ) ) + 'px';
		}
		function handle( event ) {
			var btn = event.target.closest ? event.target.closest( '.lb-choice__info' ) : null;
			var wrap = active ? active.closest( '.lb-choice-wrap' ) : null;
			if ( event.type === 'keydown' && event.key === 'Escape' && active ) {
				event.preventDefault();
				var previous = active;
				close();
				restoringFocus = true;
				previous.focus();
				restoringFocus = false;
			} else if ( event.type === 'click' ) {
				if ( btn ) {
					// A hover may have opened it just before the click: the click pins it instead of closing it.
					if ( active === btn && pinned ) {
						close();
					} else {
						open( btn );
						pinned = true;
					}
				} else if ( wrap && ! wrap.querySelector( '.lb-choice__popover' ).contains( event.target ) ) {
					close();
				}
			} else if ( event.type === 'focusin' && btn && btn.matches( ':focus-visible' ) && ! restoringFocus ) {
				open( btn );
			} else if ( event.type === 'focusout' && ! pinned && wrap && ! wrap.contains( event.relatedTarget ) ) {
				close();
			} else if ( event.type === 'pointerover' && hover.matches && event.pointerType !== 'touch' && btn && ! btn.contains( event.relatedTarget ) ) {
				open( btn );
			} else if ( event.type === 'pointerout' && ! pinned && hover.matches && wrap && wrap.contains( event.target ) && ! wrap.contains( event.relatedTarget ) && document.activeElement !== active ) {
				close();
			}
		}
		[ 'click', 'keydown', 'focusin', 'focusout', 'pointerover', 'pointerout' ].forEach( function ( type ) {
			document.addEventListener( type, handle );
		} );
		window.addEventListener( 'resize', close );
		document.addEventListener( 'scroll', close, true );
	}

	function group( iconName, tone, title, choices, stacked ) {
		return el( 'fieldset', { className: 'lb-group' }, [
			el( 'legend', { className: 'lb-legend lb-tone-' + tone }, [ icon( iconName ), title ] ),
			el( 'div', { className: 'lb-choices' + ( stacked ? ' lb-choices--stack' : '' ) }, choices ),
		] );
	}

	var LANG_TONES = [ 'sky', 'mint', 'peach', 'lilac', 'butter', 'rose', 'aqua', 'iris' ];

	function langTile( code, index ) {
		return el( 'span', { className: 'lb-tile lb-tone-' + LANG_TONES[ index % LANG_TONES.length ], 'aria-hidden': 'true' }, el( 'span', { className: 'lb-code', text: code.split( /[-_]/ )[ 0 ].substring( 0, 3 ) } ) );
	}

	var CHECK_ICONS = [ [ /provider|key/, 'model', 'lilac' ], [ /lang/, 'global', 'sky' ], [ /wpml/, 'brand', 'iris' ], [ /cron|background|schedul/, 'timer', 'peach' ], [ /elementor/, 'template', 'rose' ], [ /acf/, 'advanced', 'aqua' ], [ /yoast|aioseo|rank|seo/, 'seo', 'butter' ] ];

	function checkRow( c ) {
		var look = CHECK_ICONS.filter( function ( i ) {
			return i[ 0 ].test( c.id );
		} )[ 0 ] || [ null, 'info', 'aqua' ];
		var word = { ok: __( 'Ready', 'lingobridge' ), warning: __( 'Please note', 'lingobridge' ), error: __( 'Must be fixed', 'lingobridge' ) }[ c.status ];
		return el( 'li', { className: 'lb-check lb-check--' + c.status }, [
			tile( look[ 1 ], look[ 2 ] ),
			el( 'span', { className: 'lb-check__text' }, [ el( 'strong', { text: c.label } ), c.detail ? el( 'span', { text: c.detail } ) : null ] ),
			el( 'span', { className: 'lb-check__state' }, [ icon( c.status ), el( 'span', { className: 'screen-reader-text', text: word } ) ] ),
		] );
	}

	Wizard.prototype.renderForm = function () {
		var self = this;
		var env = self.env;
		clear( self.root );

		var checks = el( 'section', { className: 'lb-card' }, [
			cardHead( 'checklist', env.ready ? 'mint' : 'rose', __( 'Check', 'lingobridge' ), env.ready ? __( 'Everything needed for a translation is in place.', 'lingobridge' ) : __( 'Something is missing before a translation can start.', 'lingobridge' ) ),
			el( 'ul', { className: 'lb-checks' }, env.checks.map( checkRow ) ),
		] );

		if ( ! env.ready ) {
			add( self.root, [
				callout( 'error', __( 'Fix the items marked in red, then reload this page.', 'lingobridge' ), [
					button( 'retry', __( 'Check again', 'lingobridge' ), function () {
						window.location.reload();
					} ),
					linkButton( 'settings', __( 'Open settings', 'lingobridge' ), cfg.settingsUrl, 'primary' ),
				] ),
				checks,
			] );
			return;
		}

		var targets = env.languages.filter( function ( l ) {
			return l.code !== env.source;
		} );
		var sourceLang = env.languages.filter( function ( l ) {
			return l.code === env.source;
		} )[ 0 ];
		var d = cfg.defaults || {};

		// Choose.
		var form = el( 'form', { onSubmit: function ( e ) {
			e.preventDefault();
		} } );

		function radios( name, options ) {
			return options.map( function ( o ) {
				return choice( 'radio', name, o[ 0 ], o[ 0 ] === d[ name ], el( 'span', { className: 'lb-tile lb-tile--small lb-tone-' + o[ 2 ] }, icon( o[ 1 ] ) ), o[ 3 ], o[ 4 ] );
			} );
		}

		add( form, [
			group( 'global', 'sky', __( 'Languages', 'lingobridge' ), targets.map( function ( l, i ) {
				return choice( 'checkbox', 'langs', l.code, true, langTile( l.code, i ), l.native_name );
			} ) ),
			group( 'page', 'peach', __( 'Content', 'lingobridge' ), env.post_types.map( function ( t ) {
				var look = POST_ICONS[ t.name ] || [ 'type', 'iris' ];
				return choice( 'checkbox', 'post_types', t.name, true, tile( look[ 0 ], look[ 1 ] ), t.label );
			} ).concat( env.taxonomies.map( function ( t ) {
				var look = TAX_ICONS[ t.name ] || [ 'taxonomy', 'aqua' ];
				return choice( 'checkbox', 'taxonomies', t.name, true, tile( look[ 0 ], look[ 1 ] ), t.label );
			} ), [ choice( 'checkbox', 'menus', '1', true, tile( 'menu', 'aqua' ), __( 'Menus', 'lingobridge' ) ) ] ).concat( env.strings ? [
				choice( 'checkbox', 'strings', '1', true, tile( 'chars', 'lilac' ), __( 'Site texts', 'lingobridge' ), __( 'SEO title templates, breadcrumbs, field labels, widget titles, the tagline, form texts and shop emails (WPML String Translation)', 'lingobridge' ) ),
			] : [] ).concat( env.media ? [
				choice( 'checkbox', 'media', '1', true, tile( 'image', 'sky' ), __( 'Images', 'lingobridge' ), __( 'Title, alternative text and caption of the images these pages use (WPML Media Translation)', 'lingobridge' ) ),
			] : [] ) ),
			el( 'div', { className: 'lb-options' }, [
				group( 'draft', 'butter', __( 'Save translations as', 'lingobridge' ), radios( 'post_status', [
					[ 'draft', 'draft', 'butter', __( 'Drafts', 'lingobridge' ), __( 'Review first, then publish in one step', 'lingobridge' ) ],
					[ 'source', 'copy', 'sky', __( 'Like the original', 'lingobridge' ), __( 'Published pages go live at once', 'lingobridge' ) ],
					[ 'publish', 'publish', 'mint', __( 'Published', 'lingobridge' ), __( 'Everything goes live at once', 'lingobridge' ) ],
				] ), true ),
				group( 'copy', 'lilac', __( 'Existing translations', 'lingobridge' ), radios( 'existing', [
					[ 'skip', 'keep', 'mint', __( 'Keep them', 'lingobridge' ), __( 'Only translate what is missing', 'lingobridge' ) ],
					[ 'outdated', 'outdated', 'lilac', __( 'Update outdated ones', 'lingobridge' ), __( 'Hand-edited pages and menus are kept', 'lingobridge' ) ],
					[ 'overwrite', 'again', 'peach', __( 'Translate again', 'lingobridge' ), __( 'Replaces texts, also edited ones', 'lingobridge' ) ],
				] ), true ),
				group( 'link', 'aqua', __( 'URL slugs', 'lingobridge' ), radios( 'slug_mode', [
					[ 'translate', 'link', 'aqua', __( 'Translated slug', 'lingobridge' ), __( 'From the translated title', 'lingobridge' ) ],
					[ 'transliterate', 'latin', 'iris', __( 'Translated, Latin letters', 'lingobridge' ), __( 'For Russian, Arabic, Chinese…', 'lingobridge' ) ],
					[ 'keep', 'lock', 'rose', __( 'Original', 'lingobridge' ), __( 'Keep the slug of the original', 'lingobridge' ) ],
				] ), true ),
			] ),
		] );

		function values() {
			var data = { langs: [], post_types: [], taxonomies: [], menus: false, strings: false, media: false };
			form.querySelectorAll( 'input:checked' ).forEach( function ( input ) {
				if ( input.name === 'menus' || input.name === 'strings' || input.name === 'media' ) {
					data[ input.name ] = true;
				} else if ( input.type === 'radio' ) {
					data[ input.name ] = input.value;
				} else {
					data[ input.name ].push( input.value );
				}
			} );
			return data;
		}

		var chooseCard = el( 'section', { className: 'lb-card' }, [
			cardHead( 'choose', 'peach', __( 'Choose', 'lingobridge' ), sprintf( /* translators: %s: language name */ __( 'Original language: %s', 'lingobridge' ), sourceLang ? sourceLang.native_name : env.source ) ),
			form,
		] );

		// Summary and start.
		var facts = {};
		function fact( key, iconName, tone, label ) {
			facts[ key ] = el( 'strong', { text: '–' } );
			return el( 'li', { className: 'lb-fact' }, [ tile( iconName, tone, true ), el( 'span', { className: 'lb-fact__label', text: label } ), facts[ key ] ] );
		}
		var startResult = el( 'div', { 'aria-live': 'polite' } );
		var numbers = el( 'div', { 'aria-live': 'polite' }, [
			el( 'ul', { className: 'lb-facts' }, [
				fact( 'langs', 'global', 'sky', __( 'Languages', 'lingobridge' ) ),
				fact( 'posts', 'page', 'peach', __( 'Pages and posts', 'lingobridge' ) ),
				fact( 'terms', 'category', 'mint', __( 'Categories and tags', 'lingobridge' ) ),
				fact( 'menus', 'menu', 'aqua', __( 'Menus', 'lingobridge' ) ),
			].concat( env.strings ? [ fact( 'strings', 'chars', 'lilac', __( 'Site texts', 'lingobridge' ) ) ] : [], env.media ? [ fact( 'media', 'image', 'sky', __( 'Images', 'lingobridge' ) ) ] : [], [
				fact( 'chars', 'chars', 'butter', __( 'Characters per language', 'lingobridge' ) ),
			] ) ),
			el( 'div', { className: 'lb-total' }, [ el( 'span', { text: __( 'Characters in total', 'lingobridge' ) } ), facts.total = el( 'strong', { text: '–' } ) ] ),
		] );
		var startBtn = button( 'rocket', __( 'Translate the site', 'lingobridge' ), function () {
			var data = values();
			clear( startResult );
			if ( ! data.langs.length ) {
				add( startResult, callout( 'error', __( 'Choose at least one language.', 'lingobridge' ) ) );
				return;
			}
			startBtn.disabled = true;
			apiFetch( { path: NS + '/jobs', method: 'POST', data: data } ).then( function ( job ) {
				self.showProgress( job );
			} ).catch( function ( err ) {
				startBtn.disabled = false;
				add( startResult, callout( 'error', errorText( err ) ) );
			} );
		}, 'primary big' );

		var timer = null;
		var estimateRequest = 0;
		function refreshEstimate() {
			clearTimeout( timer );
			numbers.classList.add( 'is-loading' );
			timer = setTimeout( function () {
				var data = values();
				var request = ++estimateRequest;
				apiFetch( { path: NS + '/inventory', method: 'POST', data: data } ).then( function ( s ) {
					if ( request !== estimateRequest ) {
						return;
					}
					clear( startResult );
					facts.langs.textContent = data.langs.length;
					facts.posts.textContent = s.posts.toLocaleString();
					facts.terms.textContent = s.terms.toLocaleString();
					facts.menus.textContent = s.menus.toLocaleString();
					if ( facts.strings ) {
						facts.strings.textContent = ( s.strings || 0 ).toLocaleString();
					}
					if ( facts.media ) {
						facts.media.textContent = ( s.media || 0 ).toLocaleString();
					}
					facts.chars.textContent = s.chars.toLocaleString();
					facts.total.textContent = s.total_chars.toLocaleString();
					numbers.classList.remove( 'is-loading' );
				} ).catch( function ( err ) {
					if ( request === estimateRequest ) {
						numbers.classList.remove( 'is-loading' );
						add( clear( startResult ), callout( 'warning', errorText( err ) ) );
					}
				} );
			}, 400 );
		}
		form.addEventListener( 'change', refreshEstimate );
		refreshEstimate();

		var aside = el( 'aside', { className: 'lb-card lb-aside' }, [
			cardHead( 'summary', 'iris', __( 'Summary', 'lingobridge' ) ),
			numbers,
			startBtn,
			el( 'p', { className: 'lb-hint', text: __( 'Your translation service bills by characters or tokens. An item is written only when every part of it translated correctly.', 'lingobridge' ) } ),
			startResult,
		] );
		startResult.className = 'lb-trial-result';

		add( self.root, el( 'div', { className: 'lb-layout' }, [
			el( 'div', {}, [ checks, chooseCard, self.trialCard( targets, values ) ] ),
			aside,
		] ) );
	};

	Wizard.prototype.trialCard = function ( targets, values ) {
		var result = el( 'div', { className: 'lb-trial-result', 'aria-live': 'polite' } );
		var search = el( 'input', { type: 'search', id: 'lb-trial-search', className: 'lb-input', placeholder: __( 'Search a page…', 'lingobridge' ) } );
		var list = el( 'div', { className: 'lb-results', role: 'group', 'aria-label': __( 'Pages', 'lingobridge' ) } );
		var langSelect = el( 'select', { className: 'lb-input', id: 'lb-trial-lang' }, targets.map( function ( l ) {
			return el( 'option', { value: l.code, text: l.native_name } );
		} ) );
		var request = 0;
		function loadPosts() {
			var mine = ++request;
			apiFetch( { path: NS + '/posts?search=' + encodeURIComponent( search.value ) } ).then( function ( posts ) {
				if ( mine !== request ) {
					return;
				}
				clear( list );
				posts.forEach( function ( p, i ) {
					var look = itemIcon( { type: 'post', sub: p.post_type } );
					list.appendChild( choice( 'radio', 'trial_post', p.id, i === 0, tile( look[ 0 ], look[ 1 ], true ), p.title, p.type, true ) );
				} );
				if ( ! posts.length ) {
					list.appendChild( el( 'p', { text: __( 'No page found. Try another word.', 'lingobridge' ) } ) );
				}
			} ).catch( function ( err ) {
				if ( mine === request ) {
					add( clear( list ), callout( 'error', errorText( err ) ) );
				}
			} );
		}
		var searchTimer = null;
		search.addEventListener( 'input', function () {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( loadPosts, 300 );
		} );
		loadPosts();

		var trialBtn = button( 'trial', __( 'Translate this page now', 'lingobridge' ), function () {
			var picked = list.querySelector( 'input:checked' );
			clear( result );
			if ( ! picked ) {
				add( result, callout( 'error', __( 'Choose a page first.', 'lingobridge' ) ) );
				return;
			}
			trialBtn.disabled = true;
			add( result, busy( __( 'Translating… this can take a minute.', 'lingobridge' ) ) );
			var data = values();
			apiFetch( { path: NS + '/trial', method: 'POST', data: { post_id: parseInt( picked.value, 10 ), lang: langSelect.value, post_status: 'draft', existing: data.existing, slug_mode: data.slug_mode } } ).then( function ( item ) {
				clear( result );
				var links = [];
				if ( safeUrl( item.view_url ) ) {
					links.push( linkButton( 'eye', __( 'Preview the translation', 'lingobridge' ), item.view_url, '', true ) );
				}
				if ( safeUrl( item.edit_url ) ) {
					links.push( linkButton( 'edit', __( 'Edit it', 'lingobridge' ), item.edit_url, '', true ) );
				}
				if ( item.status === 'done' ) {
					add( result, callout( 'success', __( 'The page was translated.', 'lingobridge' ) + ( item.message ? ' ' + item.message : '' ), links ) );
				} else if ( item.status === 'skipped' ) {
					add( result, callout( 'info', item.message || __( 'Skipped.', 'lingobridge' ), links ) );
				} else if ( item.status === 'error' ) {
					add( result, callout( 'error', item.message ) );
				} else {
					add( result, callout( 'warning', item.message || __( 'The service is busy; the page will be finished in the background.', 'lingobridge' ) ) );
				}
			} ).catch( function ( err ) {
				add( clear( result ), callout( 'error', errorText( err ) ) );
			} ).finally( function () {
				trialBtn.disabled = false;
			} );
		} );

		return el( 'section', { className: 'lb-card' }, [
			cardHead( 'trial', 'lilac', __( 'Try one page', 'lingobridge' ), __( 'Translate a single page as a draft to check quality and cost before translating the whole site.', 'lingobridge' ), true ),
			el( 'div', { className: 'lb-search' }, [ el( 'label', { className: 'screen-reader-text', for: 'lb-trial-search', text: __( 'Search a page…', 'lingobridge' ) } ), icon( 'search' ), search ] ),
			list,
			el( 'div', { className: 'lb-trial-row' }, [
				el( 'div', { className: 'lb-field' }, [ el( 'label', { className: 'lb-field__label', for: 'lb-trial-lang', text: __( 'Language', 'lingobridge' ) } ), langSelect ] ),
				trialBtn,
			] ),
			result,
		] );
	};

	/* ---------- jobs screen ---------- */

	function Jobs( root ) {
		this.root = root;
		var match = /[?&]job=(\d+)/.exec( window.location.search );
		if ( match ) {
			this.detail( parseInt( match[ 1 ], 10 ) );
		} else {
			this.list();
		}
	}

	function jobRow( job ) {
		var c = job.counts;
		function count( iconName, text ) {
			return el( 'span', {}, [ icon( iconName ), text ] );
		}
		return el( 'li', {}, el( 'a', { className: 'lb-job', href: cfg.jobsUrl + '&job=' + job.id }, [
			job.trial ? tile( 'trial', 'lilac' ) : tile( 'rocket', 'iris' ),
			el( 'span', {}, [
				el( 'span', { className: 'lb-job__title', text: langNames( job ) } ),
				el( 'span', { className: 'lb-job__meta', text: ( job.trial ? __( 'Trial of one page', 'lingobridge' ) + ' · ' : '' ) + job.created_at } ),
			] ),
			el( 'span', { className: 'lb-job__progress' }, [
				el( 'span', { className: 'lb-bar', 'aria-hidden': 'true' }, segments( c ) ),
				el( 'span', { className: 'lb-job__meta' }, [
					count( 'ok', sprintf( /* translators: %d: number of items */ __( '%d translated', 'lingobridge' ), c.done ) ),
					c.skipped ? count( 'skip', sprintf( /* translators: %d: number of items */ __( '%d skipped', 'lingobridge' ), c.skipped ) ) : null,
					c.error ? count( 'error', sprintf( /* translators: %d: number of items */ __( '%d failed', 'lingobridge' ), c.error ) ) : null,
				] ),
			] ),
			el( 'span', { className: 'lb-job__state' }, badge( job.status, null, c.error ) ),
			icon( 'next', true ),
		] ) );
	}

	Jobs.prototype.list = function () {
		var self = this;
		apiFetch( { path: NS + '/jobs' } ).then( function ( jobs ) {
			clear( self.root );
			if ( ! jobs.length ) {
				add( self.root, el( 'div', { className: 'lb-card lb-empty' }, [
					el( 'div', { className: 'lb-empty__art' }, [ tile( 'page', 'sky' ), tile( 'brand', 'iris' ), tile( 'global', 'mint' ) ] ),
					el( 'h2', { text: __( 'No translation jobs yet.', 'lingobridge' ) } ),
					el( 'p', { text: __( 'Each translation you start appears here with its progress and a report for every item.', 'lingobridge' ) } ),
					linkButton( 'rocket', __( 'Translate your site', 'lingobridge' ), cfg.wizardUrl, 'primary' ),
				] ) );
				return;
			}
			add( self.root, el( 'ul', { className: 'lb-jobs' }, jobs.map( jobRow ) ) );
		} ).catch( function ( err ) {
			add( clear( self.root ), callout( 'error', errorText( err ) ) );
		} );
	};

	Jobs.prototype.detail = function ( jobId ) {
		var self = this;
		clear( self.root );
		var head = el( 'section', { className: 'lb-card' } );
		var toolbar = el( 'div', { className: 'lb-toolbar', role: 'group', 'aria-label': __( 'Filter by status', 'lingobridge' ) } );
		var tableBox = el( 'div', { 'aria-live': 'polite' } );
		var pager = el( 'div', { className: 'lb-pager' } );
		var state = { status: '', page: 1 };
		var counts = null;
		var loaded = '';
		var request = 0;

		var chips = [
			[ '', __( 'All', 'lingobridge' ), 'iris', 'summary' ],
			[ 'done', __( 'Translated', 'lingobridge' ), 'mint', 'ok' ],
			[ 'skipped', __( 'Skipped', 'lingobridge' ), 'iris', 'skip' ],
			[ 'error', __( 'Failed', 'lingobridge' ), 'rose', 'error' ],
			[ 'pending', __( 'Waiting', 'lingobridge' ), 'sky', 'clock' ],
		].map( function ( f ) {
			var number = el( 'b' );
			var chip = el( 'button', { type: 'button', className: 'lb-chip lb-tone-' + f[ 2 ], 'aria-pressed': 'false', onClick: function () {
				state.status = f[ 0 ];
				state.page = 1;
				load();
			} }, [ icon( f[ 3 ] ), el( 'span', { text: f[ 1 ] } ), number ] );
			toolbar.appendChild( chip );
			return { key: f[ 0 ], node: chip, number: number };
		} );
		var deleteBtn = button( 'trash', __( 'Delete this report', 'lingobridge' ), function () {
			confirmBox( {
				icon: 'trash',
				tone: 'rose',
				title: __( 'Delete this report?', 'lingobridge' ),
				text: __( 'Only the report is deleted. Translated pages stay.', 'lingobridge' ),
				ok: __( 'Delete', 'lingobridge' ),
			}, function () {
				apiFetch( { path: NS + '/jobs/' + jobId + '/action', method: 'POST', data: { action: 'delete' } } ).then( function () {
					window.location.href = cfg.jobsUrl;
				} ).catch( function ( err ) {
					toast( 'error', errorText( err ) );
				} );
			} );
		}, 'quiet danger' );
		deleteBtn.classList.add( 'lb-push' );
		toolbar.appendChild( deleteBtn );

		var itemsCard = el( 'section', { className: 'lb-card' }, [ toolbar, tableBox, pager ] );
		add( self.root, [
			el( 'p', { className: 'lb-actions' }, el( 'a', { className: 'lb-btn lb-btn--quiet', href: cfg.jobsUrl }, [ icon( 'prev', true ), el( 'span', { text: __( 'All jobs', 'lingobridge' ) } ) ] ) ),
			head,
			itemsCard,
		] );

		function total() {
			return ! counts ? 0 : state.status === '' ? counts.total : state.status === 'pending' ? counts.pending + counts.running : counts[ state.status ];
		}

		function load() {
			var mine = ++request;
			chips.forEach( function ( chip ) {
				chip.node.setAttribute( 'aria-pressed', chip.key === state.status ? 'true' : 'false' );
			} );
			apiFetch( { path: NS + '/jobs/' + jobId + '/items?status=' + state.status + '&page=' + state.page } ).then( function ( items ) {
				if ( mine !== request ) {
					return;
				}
				clear( pager );
				add( clear( tableBox ), items.length ? itemsTable( items ) : el( 'div', { className: 'lb-empty' }, [ el( 'div', { className: 'lb-empty__art' }, tile( 'summary', 'iris' ) ), el( 'p', { text: __( 'Nothing here.', 'lingobridge' ) } ) ] ) );
				var pages = Math.ceil( total() / PER_PAGE );
				if ( pages > 1 ) {
					add( pager, [
						button( 'prev', __( 'Previous', 'lingobridge' ), function () {
							state.page--;
							load();
						}, '', { disabled: state.page <= 1 } ),
						el( 'span', { text: sprintf( /* translators: 1: current page, 2: number of pages */ __( 'Page %1$d of %2$d', 'lingobridge' ), state.page, pages ) } ),
						button( 'next', __( 'Next', 'lingobridge' ), function () {
							state.page++;
							load();
						}, '', { disabled: state.page >= pages } ),
					] );
					pager.querySelectorAll( '.lb-icon' ).forEach( function ( i ) {
						i.classList.add( 'lb-flip' );
					} );
				}
			} ).catch( function ( err ) {
				if ( mine === request ) {
					add( clear( tableBox ), callout( 'error', errorText( err ) ) );
				}
			} );
		}

		new ProgressView( head, { id: jobId }, {}, function ( job ) { // eslint-disable-line no-new
			counts = job.counts;
			chips.forEach( function ( chip ) {
				chip.number.textContent = chip.key === '' ? counts.total : chip.key === 'pending' ? counts.pending + counts.running : counts[ chip.key ];
			} );
			// A running job may not be deleted under the worker's feet.
			deleteBtn.disabled = job.status === 'running';
			var now = job.status + JSON.stringify( counts );
			if ( now !== loaded ) {
				loaded = now;
				load();
			}
		}, function () {
			// No job: no item list, filters or delete button either.
			itemsCard.hidden = true;
		} );
	};

	/* ---------- settings ---------- */

	function settings() {
		var form = document.querySelector( '.lingobridge-settings' );
		if ( ! form ) {
			return;
		}
		var context = document.getElementById( 'lingobridge-context' );
		var counter = document.getElementById( 'lingobridge-context-count' );
		function countContext() {
			/* translators: %1$s: current character count, %2$s: character limit. */
			counter.textContent = sprintf( __( '%1$s / %2$s characters', 'lingobridge' ), Array.from( context.value ).length.toLocaleString(), context.maxLength.toLocaleString() );
		}
		context.addEventListener( 'input', countContext );
		countContext();
		var rows = document.querySelectorAll( '.lingobridge-provider-row' );
		function toggle() {
			var picked = form.querySelector( '.lingobridge-provider:checked' );
			rows.forEach( function ( row ) {
				row.hidden = ! picked || row.getAttribute( 'data-provider' ) !== picked.value;
			} );
		}

		var testBtn = document.getElementById( 'lingobridge-test-provider' );
		var result = document.getElementById( 'lingobridge-test-result' );
		var hint = document.getElementById( 'lingobridge-save-hint' );
		form.addEventListener( 'change', function () {
			toggle();
			// The test uses the saved settings, so it would mislead while something is unsaved.
			testBtn.disabled = true;
			clear( result );
			hint.textContent = __( 'You have unsaved changes.', 'lingobridge' );
		} );
		toggle();

		testBtn.addEventListener( 'click', function () {
			testBtn.disabled = true;
			add( clear( result ), busy( __( 'Testing…', 'lingobridge' ) ) );
			apiFetch( { path: NS + '/provider/test', method: 'POST' } ).then( function () {
				add( clear( result ), callout( 'success', __( 'Connection works.', 'lingobridge' ) ) );
			} ).catch( function ( err ) {
				add( clear( result ), callout( 'error', errorText( err ) ) );
			} ).finally( function () {
				testBtn.disabled = false;
			} );
		} );

		document.querySelectorAll( '.lingobridge-confirm' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				confirmBox( {
					icon: 'trash',
					tone: 'rose',
					title: link.getAttribute( 'data-confirm' ),
					text: link.getAttribute( 'data-text' ),
					ok: link.textContent.trim(),
				}, function () {
					window.location.href = link.href;
				} );
			} );
		} );
	}

	wp.domReady( function () {
		toasts = el( 'div', { className: 'lb-toasts', role: 'status', 'aria-live': 'polite' } );
		wrap().appendChild( toasts );
		var wizard = document.getElementById( 'lingobridge-wizard' );
		if ( wizard ) {
			new Wizard( wizard ); // eslint-disable-line no-new
		}
		var jobs = document.getElementById( 'lingobridge-jobs' );
		if ( jobs ) {
			new Jobs( jobs ); // eslint-disable-line no-new
		}
		bindChoicePopovers();
		settings();
		bindStaticDonation();
	} );
}() );

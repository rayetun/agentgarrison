/**
 * Two readers.
 *
 * The Human / Agent switch: "Agent" replaces the page with the response an
 * AI agent gets from this address. It fetches the Markdown copy that
 * AgentGarrison announces in <link rel="alternate" type="text/markdown">
 * (the ?rayetun_ag_md=1 address, so no cache ever stores Markdown under the
 * page's own address). Pages without one show /llms.txt, where an agent
 * starts. Every figure shown is read from the real response.
 *
 * Also: tabs for [data-ag-tabs] (all panels stay visible without JS).
 */
( function () {
	'use strict';

	var root = document.documentElement;
	root.classList.add( 'ag-js' );

	/* ---------- tabs ---------- */
	document.querySelectorAll( '[data-ag-tabs]' ).forEach( function ( box ) {
		var tabs = Array.prototype.slice.call( box.querySelectorAll( '[role="tab"]' ) );
		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', String( on ) );
				t.tabIndex = on ? 0 : -1;
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = ! on;
				}
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				select( tab, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var next = null;
				if ( 'ArrowDown' === e.key || 'ArrowRight' === e.key ) {
					next = tabs[ ( i + 1 ) % tabs.length ];
				} else if ( 'ArrowUp' === e.key || 'ArrowLeft' === e.key ) {
					next = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
				} else if ( 'Home' === e.key ) {
					next = tabs[ 0 ];
				} else if ( 'End' === e.key ) {
					next = tabs[ tabs.length - 1 ];
				}
				if ( next ) {
					e.preventDefault();
					select( next, true );
				}
			} );
		} );
		if ( tabs.length ) {
			box.classList.add( 'is-tabbed' );
			select( tabs[ 0 ], false );
		}
	} );

	/* ---------- the switch ---------- */
	var buttons = Array.prototype.slice.call( document.querySelectorAll( '[data-ag-view]' ) );
	if ( ! buttons.length ) {
		return;
	}
	var mdLink = document.querySelector( 'link[rel="alternate"][type="text/markdown"]' );
	var panel = null;
	var loaded = false;

	function htmlBytes() {
		var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType( 'navigation' )[ 0 ] : null;
		if ( nav && nav.decodedBodySize ) {
			return nav.decodedBodySize;
		}
		return new Blob( [ document.documentElement.outerHTML ] ).size;
	}

	function size( n ) {
		if ( n < 1024 ) {
			return n.toLocaleString() + ' bytes';
		}
		var kb = n / 1024;
		return ( kb >= 10 ? Math.round( kb ) : kb.toFixed( 1 ) ) + ' KB';
	}

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function build() {
		panel = el( 'section', 'ag-agent' );
		panel.id = 'ag-agent';
		panel.tabIndex = -1;
		panel.setAttribute( 'aria-labelledby', 'ag-agent-title' );
		var wrap = el( 'div', 'ag-agent__in' );
		var title = el( 'h1', 'ag-agent__title', 'This page, as an AI agent receives it' );
		title.id = 'ag-agent-title';
		var head = el( 'div', 'ag-agent__head' );
		var req = el( 'p', 'ag-agent__req' );
		var res = el( 'p', 'ag-agent__res', 'Asking this site for its Markdown copy…' );
		res.setAttribute( 'aria-live', 'polite' );
		var cmp = el( 'p', 'ag-agent__cmp' );
		head.appendChild( req );
		head.appendChild( res );
		head.appendChild( cmp );
		var back = el( 'button', 'ag-agent__back', 'Back to the human view' );
		back.type = 'button';
		back.addEventListener( 'click', function () {
			set( 'human', true );
		} );
		var body = el( 'pre', 'ag-agent__body' );
		body.tabIndex = 0;
		wrap.appendChild( title );
		wrap.appendChild( head );
		wrap.appendChild( body );
		wrap.appendChild( back );
		panel.appendChild( wrap );
		var header = document.querySelector( '.ag-header' );
		( header || document.body.firstChild ).insertAdjacentElement( header ? 'afterend' : 'beforebegin', panel );
	}

	// Markdown as text, with its links clickable and its headings marked.
	function render( pre, text ) {
		pre.textContent = '';
		var url = /(https?:\/\/[^\s<>"')\]]+)/g;
		text.split( '\n' ).forEach( function ( line, n ) {
			if ( n ) {
				pre.appendChild( document.createTextNode( '\n' ) );
			}
			var host = pre;
			if ( /^#{1,6}\s/.test( line ) ) {
				host = el( 'span', 'md-h' );
				pre.appendChild( host );
			} else if ( /^---\s*$/.test( line ) || /^[a-z_]+:\s/.test( line ) ) {
				host = el( 'span', 'md-meta' );
				pre.appendChild( host );
			}
			var last = 0;
			line.replace( url, function ( m, u, at ) {
				host.appendChild( document.createTextNode( line.slice( last, at ) ) );
				var a = el( 'a', '', u );
				a.href = u;
				host.appendChild( a );
				last = at + u.length;
				return m;
			} );
			host.appendChild( document.createTextNode( line.slice( last ) ) );
		} );
	}

	function load() {
		var url = mdLink ? mdLink.href : '/llms.txt';
		var path = url.replace( location.origin, '' );
		var req = panel.querySelector( '.ag-agent__req' );
		var res = panel.querySelector( '.ag-agent__res' );
		var cmp = panel.querySelector( '.ag-agent__cmp' );
		var body = panel.querySelector( '.ag-agent__body' );
		req.textContent = 'GET ' + path + ' · Accept: text/markdown';
		fetch( url, { headers: { Accept: 'text/markdown, text/plain;q=0.9' }, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.text().then( function ( text ) {
					return { r: r, text: text };
				} );
			} )
			.then( function ( out ) {
				var type = ( out.r.headers.get( 'content-type' ) || '' ).split( ';' )[ 0 ];
				var tokens = out.r.headers.get( 'x-markdown-tokens' );
				var bytes = new Blob( [ out.text ] ).size;
				var page = htmlBytes();
				if ( ! /markdown|plain/.test( type ) ) {
					res.textContent = 'This page has no Markdown copy.';
					return;
				}
				res.textContent = out.r.status + ' · content-type: ' + type + ( tokens ? ' · x-markdown-tokens: ' + tokens : '' );
				if ( mdLink ) {
					cmp.textContent = size( bytes ) + ' instead of ' + size( page ) + ' of HTML' + ( page > bytes ? ' · ' + Math.round( page / bytes ) + '× smaller' : '' ) + ' · measured just now';
				} else {
					cmp.textContent = 'This page is a list, so it has no Markdown copy of its own. An agent starts at /llms.txt, the map of the site that AgentGarrison writes.';
				}
				render( body, out.text );
			} )
			.catch( function () {
				res.textContent = 'The Markdown copy could not be loaded just now.';
			} );
	}

	function set( view, focus ) {
		var agent = 'agent' === view;
		root.classList.toggle( 'is-agent-view', agent );
		buttons.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', String( b.getAttribute( 'data-ag-view' ) === view ) );
		} );
		if ( agent ) {
			if ( ! panel ) {
				build();
			}
			if ( ! loaded ) {
				loaded = true;
				load();
			}
			window.scrollTo( 0, 0 );
			if ( focus ) {
				panel.focus( { preventScroll: true } );
			}
		} else if ( focus ) {
			var human = document.querySelector( '[data-ag-view="human"]' );
			if ( human ) {
				human.focus();
			}
		}
		try {
			sessionStorage.setItem( 'agView', view );
		} catch ( e ) {}
	}

	buttons.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			set( b.getAttribute( 'data-ag-view' ), true );
		} );
	} );
	document.querySelectorAll( '[data-ag-view-set], .ag-to-agent a' ).forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			set( a.getAttribute( 'data-ag-view-set' ) || 'agent', true );
		} );
	} );

	// Keep the chosen view while the visitor moves between pages.
	try {
		if ( 'agent' === sessionStorage.getItem( 'agView' ) ) {
			set( 'agent', false );
		}
	} catch ( e ) {}
} )();

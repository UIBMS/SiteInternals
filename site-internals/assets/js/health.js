/* Site Health evidence. Leave the server-rendered text intact without JavaScript. */
( function () {
	'use strict';
	const selector = '#wpi-dashboard .wpi-health-view .wpi-health-json';
	const sources = new WeakMap();

	function render( box, compact ) {
		const pre = box.querySelector( 'pre' );
		const raw = sources.get( box );
		let text;
		try {
			text = JSON.stringify( JSON.parse( raw ), null, compact ? 0 : 2 );
		} catch ( error ) {
			return; // Preserve unreadable evidence verbatim.
		}
		const fragment = document.createDocumentFragment();
		const tokens = /"(?:\\.|[^"\\])*"|true|false|null|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?/g;
		let match, offset = 0;
		while ( ( match = tokens.exec( text ) ) ) {
			fragment.append( text.slice( offset, match.index ) );
			const token = document.createElement( 'span' );
			token.textContent = match[0];
			token.className = text[tokens.lastIndex] === ':' ? 'key' :
				( /^[-\d]/.test( match[0] ) ? 'number' : 'literal' );
			fragment.append( token );
			offset = tokens.lastIndex;
		}
		fragment.append( text.slice( offset ) );
		pre.replaceChildren( fragment );
		box.querySelectorAll( '[aria-pressed]' ).forEach( button => {
			button.setAttribute( 'aria-pressed', String( ( button.dataset.format === 'compact' ) === compact ) );
		} );
		box.querySelector( 'div > span' ).hidden = false;
	}

	const root = document.getElementById( 'wpi-dashboard' );
	if ( ! root ) return;

	const checks = {
		health_local: [ 'health.scheduled_events', 'health.ssl_support' ],
		health_rest: [ 'health.rest_availability' ],
		health_loopback: [ 'health.loopback_requests' ],
		health_dotorg: [ 'health.dotorg_communication' ]
	};
	let current, pending;
	function evidence( dev ) {
		const selected = dev.querySelector( 'select' ).value;
		dev.querySelectorAll( '[data-source-check]' ).forEach( block => {
			block.hidden = block.dataset.sourceCheck !== selected;
			if ( block.hidden || ! dev.open ) return;
			const box = block.querySelector( '.wpi-health-json' );
			if ( sources.has( box ) ) return;
			sources.set( box, box.querySelector( 'pre' ).textContent );
			render( box, false );
		} );
	}
	function setup() {
		const view = root.querySelector( '.wpi-health-view' );
		if ( ! view || view === current ) return;
		const previous = current?.querySelector( '.wpi-health-dev select' )?.value;
		current = view;
		const icons = [ 'M5 4h14v16H5zM8 11l3 3 5-6', 'M12 7v6m0 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0', 'M12 2L3 6v6q1 7 9 10 8-3 9-10V6zM9 12l2 2 4-5', 'M12 6v6l4 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0' ];
		view.querySelectorAll( '.wpi-diagnostic-stats dt' ).forEach( ( label, i ) => {
			const svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
			const path = document.createElementNS( svg.namespaceURI, 'path' );
			svg.setAttribute( 'aria-hidden', 'true' );
			svg.setAttribute( 'viewBox', '0 0 24 24' );
			path.setAttribute( 'd', icons[i] );
			path.setAttribute( 'fill', 'none' );
			path.setAttribute( 'stroke', 'currentColor' );
			path.setAttribute( 'stroke-width', '1.8' );
			svg.append( path );
			label.append( svg );
		} );
		const controls = view.querySelector( '.sh-controls' );
		if ( controls ) {
			controls.hidden = false;
			controls.onclick = event => {
				const action = event.target.dataset.expand;
				if ( action ) view.querySelectorAll( '.sh-check' ).forEach( item => item.open = action === 'all' );
			};
		}
		const dev = view.querySelector( '.wpi-health-dev' );
		if ( dev ) {
			const select = dev.querySelector( 'select' );
			if ( Array.from( select.options ).some( item => item.value === previous ) ) select.value = previous;
			dev.querySelector( 'label' ).hidden = false;
			select.onchange = dev.ontoggle = () => evidence( dev );
			evidence( dev );
		}
	}
	setup();
	new MutationObserver( setup ).observe( root, { childList: true } );

	function showDialog( dialog, button ) {
		dialog.querySelectorAll( '[data-dismiss]' ).forEach( close => close.onclick = () => dialog.close() );
		dialog.onclose = () => {
			if ( pending?.dialog === dialog ) pending.dismissed = true;
			if ( button?.isConnected && ! dialog.dataset.jump ) button.focus( { preventScroll: true } );
		};
		delete dialog.dataset.jump;
		if ( ! dialog.open ) dialog.showModal();
	}
	root.addEventListener( 'wpi:health-run', event => {
		const { group, outcome } = event.detail;
		if ( ! Object.prototype.hasOwnProperty.call( checks, group ) ) return;
		setup();
		const dialog = root.querySelector( '.sh-dialog' );
		const button = Array.from( root.querySelectorAll( '.wpi-health-actions button' ) ).find( el => el.value === group );
		if ( outcome === 'cancel' || ! dialog?.showModal || ! button ) {
			pending?.dialog.close();
			pending = null;
			return;
		}
		const body = dialog.querySelector( '.sh-message' );
		const footer = dialog.querySelector( 'footer' );
		const title = button.closest( '.panel' ).querySelector( 'h3' ).textContent;
		dialog.querySelector( 'h2' ).textContent = title;
		if ( outcome === 'start' ) {
			pending = { dialog, dismissed: false };
			dialog.querySelector( '.sh-error' ).hidden = true;
			body.hidden = false;
			footer.hidden = true;
			showDialog( dialog, button );
			return;
		}
		const run = pending;
		pending = null;
		if ( ! run ) return;
		const notice = current.previousElementSibling?.matches( '.wpi-notice' ) ? current.previousElementSibling : null;
		if ( run.dismissed ) {
			if ( outcome === 'saved' && notice?.hasAttribute( 'data-wpi-success' ) ) notice.remove();
			return;
		}
		const found = Array.from( current.querySelectorAll( '.sh-check' ) );
		const results = checks[group].map( id => found.find( el => el.dataset.check === id ) );
		footer.hidden = false;
		if ( outcome !== 'saved' || results.some( item => ! item ) ) {
			body.hidden = true;
			const error = dialog.querySelector( '.sh-error' );
			if ( [ 'busy', 'restricted' ].includes( outcome ) && notice ) {
				error.textContent = notice.textContent.trim();
				notice.remove();
			}
			error.hidden = false;
		} else {
			if ( notice?.hasAttribute( 'data-wpi-success' ) ) notice.remove();
			body.replaceChildren();
			for ( const item of results ) {
				const section = document.createElement( 'section' );
				const heading = document.createElement( 'h3' );
				heading.textContent = item.querySelector( 'summary strong' ).textContent;
				section.append( item.querySelector( '.wpi-status' ).cloneNode( true ) );
				if ( results.length > 1 ) section.append( heading );
				section.append( item.querySelector( '.sh-description' ).cloneNode( true ) );
				const requests = item.querySelector( '.sh-measures section:nth-child(2)' );
				if ( requests && results.length === 1 ) {
					const details = document.createElement( 'details' );
					const summary = document.createElement( 'summary' );
					summary.textContent = requests.querySelector( 'h4' ).textContent;
					details.append( summary, requests.querySelector( 'dl' ).cloneNode( true ) );
					section.append( details );
				}
				body.append( section );
				const jump = dialog.querySelector( 'template' ).content.firstElementChild.cloneNode( true );
				if ( results.length > 1 ) jump.textContent = heading.textContent;
				jump.onclick = () => {
					dialog.dataset.jump = '1';
					dialog.close();
					item.open = true;
					item.querySelector( 'summary' ).focus( { preventScroll: true } );
					item.scrollIntoView( { block: 'start' } );
				};
				footer.insertBefore( jump, footer.lastElementChild );
			}
		}
		showDialog( dialog, button );
	} );

	document.addEventListener( 'click', async event => {
		const button = event.target.closest( selector + ' button[data-format]' );
		if ( ! button ) return;
		const box = button.closest( selector );
		if ( button.dataset.format !== 'copy' ) {
			render( box, button.dataset.format === 'compact' );
			return;
		}
		const pre = box.querySelector( 'pre' );
		const label = button.textContent;
		button.disabled = true;
		try {
			await navigator.clipboard.writeText( pre.textContent );
			button.textContent = button.dataset.done;
		} catch ( error ) {
			window.getSelection().selectAllChildren( pre );
			button.textContent = button.dataset.selected;
		}
		setTimeout( () => {
			button.textContent = label;
			button.disabled = false;
		}, 1600 );
	} );
} )();

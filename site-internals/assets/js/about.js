/* Bind once to the dashboard. AJAX navigation replaces the About subtree. */
( function () {
	'use strict';

	const dashboard = document.getElementById( 'wpi-dashboard' );
	if ( ! dashboard ) {
		return;
	}

	function filter( page, selected ) {
		const groups = page.querySelectorAll( '.group' );
		const output = page.querySelector( 'output' );
		const query = page.querySelector( 'input' ).value.trim().toLowerCase();
		const category = selected || page.querySelector( '[aria-pressed="true"]' ).dataset.cat;
		const matches = node => node.textContent.toLowerCase().includes( query );
		let count = 0;

		page.querySelectorAll( '.tabs button' ).forEach( button => {
			button.setAttribute( 'aria-pressed', String( button.dataset.cat === category ) );
		} );
		groups.forEach( group => {
			// Search headings and descriptions without indexing full license texts.
			const whole = matches( group.firstElementChild ) ||
				Array.from( group.querySelectorAll( ':scope > div > p' ) ).some( matches );
			let found = whole;
			group.querySelectorAll( '.item' ).forEach( item => {
				item.hidden = ! whole && ! matches( item.querySelector( 'summary' ) || item );
				found = found || ! item.hidden;
			} );
			group.hidden = ! found || ( category !== 'All' && group.dataset.cat !== category );
			if ( ! group.hidden ) {
				count++;
			}
			if ( query ) {
				if ( ! group.hasAttribute( 'data-before-search' ) ) {
					group.dataset.beforeSearch = String( group.open );
				}
				group.open = ! group.hidden;
			} else if ( group.hasAttribute( 'data-before-search' ) ) {
				group.open = group.dataset.beforeSearch === 'true';
				delete group.dataset.beforeSearch;
			}
			if ( selected && selected !== 'All' && ! group.hidden ) {
				group.open = true;
			}
		} );
		page.querySelector( '#wpi-about-empty' ).hidden = count > 0;
		output.textContent = output.dataset.pattern.replace( '%1$d', count ).replace( '%2$d', groups.length );
	}

	dashboard.addEventListener( 'input', event => {
		if ( event.target.matches( '.wpi-about input[type="search"]' ) ) {
			filter( event.target.closest( '.wpi-about' ) );
		}
	} );
	dashboard.addEventListener( 'click', event => {
		const button = event.target.closest( '.wpi-about button' );
		if ( ! button ) {
			return;
		}
		const page = button.closest( '.wpi-about' );
		if ( button.dataset.cat ) {
			filter( page, button.dataset.cat );
		} else if ( button.closest( '#wpi-about-empty' ) ) {
			const field = page.querySelector( 'input' );
			field.value = '';
			filter( page, 'All' );
			field.focus();
		} else {
			const expand = button.id === 'wpi-about-expand';
			page.querySelectorAll( 'details' ).forEach( detail => {
				if ( ! expand || ! detail.closest( '[hidden]' ) ) {
					detail.open = expand;
				}
			} );
		}
	} );
}() );

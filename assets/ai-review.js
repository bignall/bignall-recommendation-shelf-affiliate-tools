/* Affiliate Tools: "Write with AI" in the item editor's Review tab. Nothing is saved here; you save the item. */
( function () {
	const cfg = window.wtbpAiReview || {};
	const t = cfg.text || {};
	const box = document.querySelector( '.wtb-ai-review' );
	const area = document.getElementById( 'bignall_rs_review' );
	const links = document.getElementById( 'wtb-review-links' );
	const button = box && box.querySelector( '.wtb-ai-review__write' );
	if ( ! button || ! area || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	const undo = box.querySelector( '.wtb-ai-review__undo' );
	const status = box.querySelector( '.wtb-ai__status' );
	let before = null;

	function say( text, kind ) {
		status.textContent = text;
		status.className = 'wtb-ai__status' + ( kind ? ' wtb-ai__status--' + kind : '' );
	}

	// The visual editor, when that's the one showing; otherwise the field itself is up to date.
	function visual() {
		const editor = window.tinymce && window.tinymce.get( area.id );
		return editor && ! editor.isHidden() ? editor : null;
	}

	function get() {
		const editor = visual();
		return editor ? editor.getContent() : area.value;
	}

	function set( html ) {
		const editor = visual();
		if ( editor ) {
			editor.undoManager.transact( () => editor.setContent( html ) );
			editor.fire( 'change' );
		} else {
			area.value = html;
			area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
		( document.getElementById( 'wp-' + area.id + '-wrap' ) || area ).scrollIntoView( { block: 'center' } );
	}

	button.addEventListener( 'click', () => {
		const draft = document.getElementById( 'auto_draft' );
		if ( ! cfg.item || ( draft && '1' === draft.value ) ) {
			say( t.saveFirst, 'error' );
			return;
		}
		const review = get();
		const others = links ? links.value : '';
		if ( '' === review.replace( /<[^>]*>|&nbsp;/g, '' ).trim() && ! /https?:\/\//i.test( others ) ) {
			say( t.empty, 'error' );
			return;
		}
		button.disabled = true;
		undo.hidden = true;
		box.classList.add( 'wtb-ai--busy' );
		say( t.working, 'busy' );

		window.wp
			.apiFetch( { path: cfg.path, method: 'POST', data: { item: cfg.item, review, links: others } } )
			.then( ( r ) => {
				before = get(); // As it is now, in case it was edited while waiting.
				set( r.review );
				undo.hidden = '' === before.trim();
				say( t.done + ( r.comment ? ' — ' + r.comment : '' ), 'ok' );
			} )
			.catch( ( e ) => say( t.failed + ' ' + ( ( e && e.message ) || '' ), 'error' ) )
			.finally( () => {
				button.disabled = false;
				box.classList.remove( 'wtb-ai--busy' );
			} );
	} );

	undo.addEventListener( 'click', () => {
		set( before );
		undo.hidden = true;
		say( t.putBack, 'ok' );
		button.focus( { preventScroll: true } );
	} );
} )();

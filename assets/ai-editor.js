/* Affiliate Tools: the item editor's "Write with AI" tab. Nothing is saved here; you save the item. */
( function () {
	const cfg = window.wtbpAi || {};
	const t = cfg.text || {};
	const ns = '/' + ( cfg.ns || 'wtbp/v1' );

	const box = document.querySelector( '.wtb-ai' );
	const button = box && box.querySelector( '.wtb-ai__write' );
	if ( ! button || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	const status = box.querySelector( '.wtb-ai__status' );
	const undoRow = box.querySelector( '.wtb-ai__undo-row' );
	const undo = box.querySelector( '.wtb-ai__undo' );
	const imageBox = box.querySelector( '.wtb-ai__image' );
	const tip = box.querySelector( '.wtb-ai__tip-wrap' );
	let before = []; // What the last run replaced: [ field, value ].

	function say( lines, kind ) {
		status.textContent = [].concat( lines ).filter( Boolean ).join( '\n' );
		status.className = 'wtb-ai__status' + ( kind ? ' wtb-ai__status--' + kind : '' );
	}

	// Have the tabs look again at which of them have changes, and mark those with a dot.
	function checkTabs() {
		const tabs = box.closest( '[data-wpf-tabs]' );
		if ( tabs ) {
			tabs.dispatchEvent( new CustomEvent( 'wpf-tabs:check' ) );
		}
	}

	function hidden( name, value ) {
		const form = document.getElementById( 'post' );
		let input = form && form.querySelector( 'input[name="' + name + '"]' );
		if ( form && ! input ) {
			input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = name;
			form.appendChild( input );
		}
		if ( input ) {
			input.value = value;
		}
	}

	// A plain field.
	function field( id ) {
		const el = document.getElementById( id );
		return {
			get: () => ( el ? el.value : '' ),
			empty: () => ! el || '' === el.value.trim(),
			set( value ) {
				if ( el ) {
					el.value = value;
					el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				}
			},
		};
	}

	// A field with the visual editor. When that isn't the one showing, the field itself is up to date.
	function rich( id ) {
		const el = document.getElementById( id );
		const visual = () => {
			const editor = window.tinymce && window.tinymce.get( id );
			return editor && ! editor.isHidden() ? editor : null;
		};
		const get = () => {
			const editor = visual();
			return editor ? editor.getContent() : ( el && el.value ) || '';
		};
		return {
			get,
			empty: () => '' === get().replace( /<(?!img)[^>]*>|&nbsp;/gi, '' ).trim(),
			set( html ) {
				const editor = visual();
				if ( editor ) {
					editor.undoManager.transact( () => editor.setContent( html ) );
					editor.fire( 'change' );
				} else if ( el ) {
					el.value = html;
					el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				}
			},
		};
	}

	const fields = {
		description: field( 'excerpt' ),
		notes: rich( 'content' ),
		short: field( 'wtb-social-short' ),
		long: field( 'wtb-social-long' ),
		tags: field( 'wtb-social-tags' ),
		review: rich( 'bignall_rs_review' ),
	};
	const reviewed = document.querySelector( 'input[name="bignall_rs_social[reviewed]"]' );

	// Fill a field, keeping what was there for "Put back what I had". False when it's left alone.
	function fill( name, value, replace ) {
		if ( ! value || ( ! replace && ! fields[ name ].empty() ) ) {
			return false;
		}
		before.push( [ fields[ name ], fields[ name ].get() ] );
		fields[ name ].set( value );
		return true;
	}

	function labelOf( value ) {
		return box.querySelector( '.wtb-ai__fill[value="' + value + '"]' ).parentElement.textContent.trim();
	}

	function why( error ) {
		return ( error && error.message ) || '';
	}

	function post( path, data ) {
		return window.wp.apiFetch( { path: ns + path, method: 'POST', data: { item: cfg.item, ...data } } );
	}

	// The descriptions and posts. Resolves to the lines to show.
	async function write( parts, replace, source ) {
		const r = await post( '/ai/write', {
			parts,
			source,
			description: fields.description.get(),
			notes: fields.notes.get(),
			social_short: fields.short.get(),
			social_long: fields.long.get(),
			read_page: ( document.getElementById( 'wtb-read-page' ) || {} ).value || '',
		} );
		const filled = [];
		if ( parts.includes( 'description' ) && fill( 'description', r.description, replace ) ) {
			filled.push( labelOf( 'description' ) );
		}
		if ( parts.includes( 'notes' ) && fill( 'notes', r.notes_html, replace ) ) {
			filled.push( labelOf( 'notes' ) );
		}
		if ( parts.includes( 'social' ) ) {
			const short = fill( 'short', r.social_short, replace );
			const long = fill( 'long', r.social_long, replace );
			fill( 'tags', ( r.hashtags || [] ).join( ' ' ), replace );
			if ( short || long ) {
				filled.push( labelOf( 'social' ) );
				// You're looking at it: tick Reviewed so saving puts it in the rotation (untick to hold it back).
				if ( reviewed && ! reviewed.checked ) {
					before.push( [ { set: ( v ) => ( reviewed.checked = v ) }, false ] );
					reviewed.checked = true;
				}
			}
		}
		if ( filled.length ) {
			hidden( 'bignall_rs_social[ai_at]', '1' );
			hidden( 'bignall_rs_social[ai_source]', r.read_page ? 'page' : 'item' );
		}
		if ( r.image_url && ! document.querySelector( '#postimagediv img' ) ) {
			imageBox.querySelector( 'img' ).src = r.image_url;
			imageBox.dataset.url = r.image_url;
			imageBox.hidden = false;
		}
		return { filled, lines: [ t.pagesRead + ' ' + r.pages, r.comment && t.noteWrite + ' ' + r.comment ] };
	}

	async function review( links ) {
		const r = await post( '/ai/review', { review: fields.review.get(), links } );
		const done = fill( 'review', r.review, true );
		return {
			filled: done ? [ t.review ] : [],
			lines: [ t.reviewsRead + ' ' + r.pages, t.reviewCheck, r.comment && t.noteReview + ' ' + r.comment ],
		};
	}

	button.addEventListener( 'click', async () => {
		const draft = document.getElementById( 'auto_draft' );
		if ( ! cfg.item || ( draft && '1' === draft.value ) ) {
			say( t.saveFirst, 'error' );
			return;
		}
		const ticked = [ ...box.querySelectorAll( '.wtb-ai__fill:checked' ) ].map( ( c ) => c.value );
		if ( ! ticked.length ) {
			say( t.nothing, 'error' );
			return;
		}
		const replace = box.querySelector( '.wtb-ai__replace' ).checked;
		const source = box.querySelector( '.wtb-ai__source' ).checked;
		const notes = [];

		// Don't pay for writing that would only be thrown away.
		const full = {
			description: () => ! fields.description.empty(),
			notes: () => ! fields.notes.empty(),
			social: () => ! fields.short.empty() && ! fields.long.empty(),
		};
		const wanted = ticked.filter( ( p ) => full[ p ] );
		const parts = wanted.filter( ( p ) => replace || ! full[ p ]() );
		if ( parts.length < wanted.length ) {
			notes.push( t.kept );
		}
		const links = ( document.getElementById( 'wtb-review-links' ) || {} ).value || '';
		let wantsReview = ticked.includes( 'review' );
		if ( wantsReview && fields.review.empty() && ! /https?:\/\//i.test( links ) ) {
			wantsReview = false;
			notes.push( t.reviewEmpty );
		}
		if ( ! parts.length && ! wantsReview ) {
			say( notes, 'error' );
			return;
		}

		button.disabled = true;
		undoRow.hidden = true;
		imageBox.hidden = true;
		before = [];
		box.classList.add( 'wtb-ai--busy' );
		say( t.working, 'busy' );

		// Two requests at once, so one long wait doesn't hold up the other and one can fail alone.
		const jobs = [];
		if ( parts.length ) {
			jobs.push( write( parts, replace, source ).catch( ( e ) => ( { error: t.failed + ' ' + why( e ) } ) ) );
		}
		if ( wantsReview ) {
			jobs.push( review( links ).catch( ( e ) => ( { error: t.failedReview + ' ' + why( e ) } ) ) );
		}
		const results = await Promise.all( jobs );
		const filled = results.flatMap( ( r ) => r.filled || [] );
		const errors = results.map( ( r ) => r.error ).filter( Boolean );
		say(
			[
				...( filled.length ? [ t.done, t.filled.replace( '%s', () => filled.join( ', ' ) ) ] : [] ),
				...errors,
				...results.flatMap( ( r ) => r.lines || [] ),
				...notes,
			],
			errors.length ? 'error' : 'ok'
		);
		checkTabs();
		undoRow.hidden = ! before.length;
		button.disabled = false;
		box.classList.remove( 'wtb-ai--busy' );
	} );

	undo.addEventListener( 'click', () => {
		before.forEach( ( [ target, value ] ) => target.set( value ) );
		before = [];
		hidden( 'bignall_rs_social[ai_at]', '' );
		checkTabs();
		undoRow.hidden = true;
		say( t.putBack, 'ok' );
		button.focus( { preventScroll: true } );
	} );

	// Escape puts the cost note away until the pointer or focus comes back.
	document.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key ) {
			tip.classList.add( 'is-dismissed' );
		}
	} );
	[ 'mouseleave', 'focusout' ].forEach( ( type ) => tip.addEventListener( type, () => tip.classList.remove( 'is-dismissed' ) ) );

	const useImage = box.querySelector( '.wtb-ai__use-image' );
	useImage.addEventListener( 'click', () => {
		useImage.disabled = true;
		post( '/ai/image', { url: imageBox.dataset.url } )
			.then( ( r ) => {
				const inside = document.querySelector( '#postimagediv .inside' );
				if ( inside && r.html ) {
					inside.innerHTML = r.html;
				}
				const thumb = document.getElementById( '_thumbnail_id' );
				if ( thumb ) {
					thumb.value = r.id;
				}
				imageBox.hidden = true;
				say( t.imageDone, 'ok' );
			} )
			.catch( ( e ) => say( t.failed + ' ' + why( e ), 'error' ) )
			.finally( () => {
				useImage.disabled = false;
			} );
	} );
} )();

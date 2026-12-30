/* Al Anfal Doc: menu, sliders, event calendar and forms. No libraries. */
( function () {
	'use strict';
	var d = document;
	function all( s, c ) {
		return Array.prototype.slice.call( ( c || d ).querySelectorAll( s ) );
	}

	/* menu on small screens: a panel from the side; the page behind it rests */
	var root = d.documentElement, nav = d.getElementById( 'menu' ), menuBtn = d.querySelector( '.menu-btn' );
	function menu( on ) {
		if ( ! nav || ! menuBtn || on === root.classList.contains( 'menu-open' ) ) {
			return;
		}
		root.classList.toggle( 'menu-open', on );
		menuBtn.setAttribute( 'aria-expanded', on );
		all( 'main,.topbar,.site-footer,.dock,.wa,.skip,.nav>:not(.menu)' ).forEach( function ( x ) {
			x.inert = on;
		} );
		if ( on ) {
			nav.querySelector( '.menu-close' ).focus( { preventScroll: true } );
		} else {
			menuBtn.focus( { preventScroll: true } );
		}
	}
	d.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.sub-btn' ), was;
		if ( e.target.closest( '.menu-btn' ) ) {
			menu( true );
		} else if ( e.target === nav || e.target.closest( '.menu-close' ) ) {
			menu( false );
		} else if ( b ) {
			was = b.getAttribute( 'aria-expanded' ) === 'true';
			all( '.sub-btn', nav ).forEach( function ( x ) {
				x.setAttribute( 'aria-expanded', x === b && ! was );
			} );
			if ( ! was ) {
				b.parentNode.scrollIntoView( { block: 'start', behavior: 'smooth' } );
			}
		}
	} );
	d.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			if ( root.classList.contains( 'menu-open' ) ) {
				menu( false );
			} else if ( d.activeElement && d.activeElement.closest( '.menu' ) ) {
				d.activeElement.blur();
			}
		}
	} );
	window.matchMedia( '(min-width:1121px)' ).addEventListener( 'change', function ( e ) {
		if ( e.matches ) {
			menu( false );
		}
	} );

	/* pictures that are still loading show a moving placeholder; the first picture of the page is never held back */
	all( 'main :is(.cover,.split figure,.connect-pic) img[loading=lazy]:not(.flag)' ).forEach( function ( img ) {
		var box = img.parentNode;
		function done() {
			box.classList.remove( 'sk' );
		}
		if ( ! img.complete || ! img.naturalWidth ) {
			box.classList.add( 'sk' );
			img.addEventListener( 'load', done );
			img.addEventListener( 'error', done );
		}
	} );

	/* going to the next page: a thin bar at once, and the outline of a page if it takes longer */
	var bar, shape, slow, stop;
	function arrived() {
		clearTimeout( slow );
		clearTimeout( stop );
		[ bar, shape ].forEach( function ( x ) {
			if ( x ) {
				x.remove();
			}
		} );
		bar = shape = 0;
	}
	function leaving() {
		arrived();
		bar = d.createElement( 'div' );
		bar.className = 'load-bar';
		d.body.appendChild( bar );
		slow = setTimeout( function () {
			var h = d.querySelector( '.site-header' );
			menu( false );
			shape = d.createElement( 'div' );
			shape.className = 'sk-page';
			shape.setAttribute( 'aria-hidden', 'true' );
			shape.style.top = ( h ? Math.max( 0, h.getBoundingClientRect().bottom ) : 0 ) + 'px';
			shape.innerHTML = '<div class="wrap"><i></i><i></i><i></i><p><i></i><i></i><i></i></p></div>';
			d.body.appendChild( shape );
		}, 600 );
		stop = setTimeout( arrived, 12000 );
	}
	d.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href]' );
		if ( a && ! e.defaultPrevented && ! e.button && ! e.metaKey && ! e.ctrlKey && ! e.shiftKey && ! e.altKey && ( ! a.target || a.target === '_self' ) && ! a.hasAttribute( 'download' ) && a.origin === location.origin && ! /\.\w{2,4}$/.test( a.pathname ) && a.pathname.indexOf( '/wp-' ) !== 0 && ( a.pathname !== location.pathname || a.search !== location.search ) ) {
			leaving();
		}
	} );
	window.addEventListener( 'pageshow', arrived );
	window.addEventListener( 'pagehide', arrived );

	/* sliders (delegated, so they also work inside the Elementor editor) */
	function ends( track ) {
		var nav = all( '[data-slide]', track.closest( '.slider' ) ), x = Math.abs( track.scrollLeft );
		if ( nav.length === 2 ) {
			nav[ 0 ].disabled = x < 4;
			nav[ 1 ].disabled = x + track.clientWidth > track.scrollWidth - 8;
		}
	}
	d.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-slide],[data-filter]' ), track;
		if ( ! b ) {
			return;
		}
		track = b.closest( '.slider' ).querySelector( '.track' );
		if ( b.hasAttribute( 'data-slide' ) ) {
			track.scrollBy( { left: track.clientWidth * b.getAttribute( 'data-slide' ) * ( getComputedStyle( track ).direction === 'rtl' ? -1 : 1 ), behavior: 'smooth' } );
			return;
		}
		all( '[data-filter]', b.parentNode ).forEach( function ( x ) {
			x.classList.toggle( 'on', x === b );
			x.setAttribute( 'aria-pressed', x === b );
		} );
		all( 'li', track ).forEach( function ( li ) {
			li.hidden = !! b.getAttribute( 'data-filter' ) && li.getAttribute( 'data-g' ) !== b.getAttribute( 'data-filter' );
		} );
		track.scrollLeft = 0;
		ends( track );
	} );
	d.addEventListener( 'scroll', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'track' ) ) {
			ends( e.target );
		}
	}, true );

	/* month calendar */
	function calendar( box, shift ) {
		var today = box.getAttribute( 'data-today' ).split( '-' ), days = JSON.parse( box.getAttribute( 'data-cal' ) ) || {}, grid = box.querySelector( '.cal-grid' );
		box.m = ( box.m || 0 ) + shift;
		var first = new Date( +today[ 0 ], today[ 1 ] - 1 + box.m, 1 ), y = first.getFullYear(), m = first.getMonth(), n = new Date( y, m + 1, 0 ).getDate(), i, key, el;
		try {
			box.querySelector( 'strong' ).textContent = first.toLocaleDateString( box.getAttribute( 'data-locale' ), { month: 'long', year: 'numeric' } );
		} catch ( err ) {
			box.querySelector( 'strong' ).textContent = ( m + 1 ) + ' / ' + y;
		}
		grid.textContent = '';
		box.querySelector( '.cal-info' ).textContent = '';
		JSON.parse( box.getAttribute( 'data-days' ) ).forEach( function ( t ) {
			el = d.createElement( 'b' );
			el.textContent = t;
			grid.appendChild( el );
		} );
		for ( i = 0; i < first.getDay(); i++ ) {
			grid.appendChild( d.createElement( 'span' ) );
		}
		for ( i = 1; i <= n; i++ ) {
			key = y + '-' + ( '0' + ( m + 1 ) ).slice( -2 ) + '-' + ( '0' + i ).slice( -2 );
			el = d.createElement( days[ key ] ? 'button' : 'span' );
			el.textContent = i;
			if ( days[ key ] ) {
				el.type = 'button';
				el.setAttribute( 'data-key', key );
				el.setAttribute( 'aria-label', i + ': ' + days[ key ].map( function ( x ) {
					return x.t;
				} ).join( ', ' ) );
			}
			if ( key === box.getAttribute( 'data-today' ) ) {
				el.className = 'now';
			}
			grid.appendChild( el );
		}
	}
	d.addEventListener( 'click', function ( e ) {
		var nav = e.target.closest( '[data-m]' ), day = e.target.closest( '[data-key]' ), box, info;
		if ( nav ) {
			calendar( nav.closest( '.cal' ), +nav.getAttribute( 'data-m' ) );
		} else if ( day ) {
			box = day.closest( '.cal' );
			info = box.querySelector( '.cal-info' );
			info.textContent = '';
			JSON.parse( box.getAttribute( 'data-cal' ) )[ day.getAttribute( 'data-key' ) ].forEach( function ( x ) {
				var a = d.createElement( 'a' );
				a.href = x.u;
				a.textContent = x.t;
				info.appendChild( a );
			} );
		}
	} );

	/* service list in the forms: drawn in the style of the site; the real <select> keeps the value */
	var picks = 0;
	function pick( sel ) {
		var box = d.createElement( 'div' ), btn = d.createElement( 'button' ), txt = d.createElement( 'span' ), list = d.createElement( 'ul' ), label = sel.id && d.querySelector( 'label[for="' + sel.id + '"]' ), opts = [], at = -1, typed = '', timer, id = 'pick' + ( ++picks );
		box.className = 'pick';
		sel.parentNode.insertBefore( box, sel );
		box.appendChild( btn );
		box.appendChild( list );
		box.appendChild( sel );
		btn.type = 'button';
		btn.appendChild( txt );
		btn.setAttribute( 'role', 'combobox' );
		btn.setAttribute( 'aria-haspopup', 'listbox' );
		btn.setAttribute( 'aria-controls', id );
		btn.setAttribute( 'aria-expanded', 'false' );
		list.className = 'pick-list';
		list.id = id;
		list.hidden = true;
		list.setAttribute( 'role', 'listbox' );
		if ( label ) {
			label.id = id + 'l';
			btn.id = sel.id;
			sel.removeAttribute( 'id' );
			btn.setAttribute( 'aria-labelledby', id + 'l ' + id + 'v' );
			list.setAttribute( 'aria-labelledby', id + 'l' );
		}
		txt.id = id + 'v';
		sel.tabIndex = -1;
		sel.setAttribute( 'aria-hidden', 'true' );
		all( 'optgroup,option', sel ).forEach( function ( o ) {
			var li = d.createElement( 'li' );
			li.textContent = o.label;
			if ( o.tagName === 'OPTGROUP' ) {
				li.setAttribute( 'role', 'presentation' );
			} else {
				li.id = id + '-' + opts.length;
				li.setAttribute( 'role', 'option' );
				opts.push( li );
			}
			list.appendChild( li );
		} );
		function show() {
			txt.textContent = opts[ sel.selectedIndex ].textContent;
			btn.className = 'pick-btn' + ( sel.value ? '' : ' none' );
			opts.forEach( function ( li, i ) {
				li.setAttribute( 'aria-selected', !! sel.value && i === sel.selectedIndex );
			} );
		}
		function mark( i, scroll ) {
			if ( opts[ at ] ) {
				opts[ at ].classList.remove( 'at' );
			}
			at = Math.max( 0, Math.min( opts.length - 1, i ) );
			opts[ at ].classList.add( 'at' );
			btn.setAttribute( 'aria-activedescendant', opts[ at ].id );
			if ( scroll ) {
				list.scrollTop = opts[ at ].offsetTop - list.clientHeight / 2;
			}
		}
		function open( on ) {
			var r = btn.getBoundingClientRect(), below = window.innerHeight - r.bottom;
			list.hidden = ! on;
			btn.setAttribute( 'aria-expanded', on );
			if ( on ) {
				list.classList.toggle( 'up', below < 350 && r.top > below );
				mark( sel.selectedIndex, true );
			} else {
				btn.removeAttribute( 'aria-activedescendant' );
			}
		}
		function choose( i ) {
			sel.selectedIndex = i;
			sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			open( false );
		}
		btn.addEventListener( 'click', function () {
			open( list.hidden );
		} );
		btn.addEventListener( 'blur', function () {
			open( false );
		} );
		list.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		list.addEventListener( 'mousemove', function ( e ) {
			var i = opts.indexOf( e.target );
			if ( i > -1 && i !== at ) {
				mark( i );
			}
		} );
		list.addEventListener( 'click', function ( e ) {
			var i = opts.indexOf( e.target );
			if ( i > -1 ) {
				choose( i );
			}
		} );
		btn.addEventListener( 'keydown', function ( e ) {
			var k = e.key, i;
			if ( list.hidden ) {
				if ( k === 'ArrowDown' || k === 'ArrowUp' ) {
					e.preventDefault();
					open( true );
				}
				return;
			}
			if ( k === 'Escape' || k === 'Tab' ) {
				open( false );
			} else if ( k === 'Enter' || ( k === ' ' && ! typed ) ) {
				e.preventDefault();
				choose( at );
			} else if ( k === 'ArrowDown' || k === 'ArrowUp' || k === 'Home' || k === 'End' ) {
				e.preventDefault();
				mark( k === 'Home' ? 0 : k === 'End' ? opts.length - 1 : at + ( k === 'ArrowDown' ? 1 : -1 ), true );
			} else if ( k.length === 1 && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				typed += k.toLowerCase();
				clearTimeout( timer );
				timer = setTimeout( function () {
					typed = '';
				}, 700 );
				for ( i = 1; i < opts.length; i++ ) {
					if ( opts[ i ].textContent.toLowerCase().indexOf( typed ) === 0 ) {
						mark( i, true );
						break;
					}
				}
			}
		} );
		sel.addEventListener( 'change', show );
		if ( sel.form ) {
			sel.form.addEventListener( 'reset', function () {
				setTimeout( show );
			} );
		}
		show();
	}

	/* forms: each field says what is missing, right below it */
	var opened = Date.now();
	function check( el ) {
		var f = el.form, say = f.getAttribute( 'data-say' ), v = el.validity, id, err;
		if ( ! say || ! v || el.type === 'hidden' || el.name === 'website' || el.name === 'service' || ! el.name ) {
			return true;
		}
		say = JSON.parse( say );
		el.setAttribute( 'aria-invalid', ! v.valid );
		id = el.id + '-e';
		err = d.getElementById( id );
		if ( v.valid ) {
			if ( err ) {
				err.remove();
				el.removeAttribute( 'aria-describedby' );
			}
			return true;
		}
		if ( ! err ) {
			err = d.createElement( 'span' );
			err.id = id;
			err.className = 'f-err';
			el.parentNode.appendChild( err );
			el.setAttribute( 'aria-describedby', id );
		}
		err.textContent = v.valueMissing ? say.req : v.typeMismatch ? say.email : el.validationMessage;
		return false;
	}
	d.addEventListener( 'focusout', function ( e ) {
		if ( e.target.form && e.target.form.classList.contains( 'aad-form' ) && ( e.target.value || e.target.getAttribute( 'aria-invalid' ) ) ) {
			check( e.target );
		}
	} );
	d.addEventListener( 'input', function ( e ) {
		if ( e.target.getAttribute( 'aria-invalid' ) === 'true' ) {
			check( e.target );
		}
	} );
	d.addEventListener( 'submit', function ( e ) {
		var f = e.target, note, btn, label, say, bad;
		if ( ! f.classList.contains( 'aad-form' ) ) {
			if ( ! e.defaultPrevented && f.classList.contains( 'search' ) ) {
				leaving();
			}
			return;
		}
		e.preventDefault();
		bad = all( 'input,textarea', f ).filter( function ( x ) {
			return ! check( x );
		} )[ 0 ];
		note = f.querySelector( '.form-note' );
		btn = f.querySelector( '[type=submit]' );
		if ( bad || btn.disabled ) {
			if ( bad ) {
				bad.focus();
			}
			return;
		}
		say = JSON.parse( f.getAttribute( 'data-say' ) || '{}' );
		label = btn.firstChild;
		btn.text0 = label.textContent;
		f.elements.t.value = Math.round( ( Date.now() - opened ) / 1000 );
		btn.disabled = true;
		btn.classList.add( 'busy' );
		label.textContent = say.wait || btn.text0;
		f.setAttribute( 'aria-busy', 'true' );
		note.className = 'form-note f-wide';
		note.textContent = '';
		fetch( f.getAttribute( 'data-rest' ), { method: 'POST', body: new FormData( f ) } ).then( function ( r ) {
			return r.json().then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( j.message );
				}
				note.classList.add( 'ok' );
				note.textContent = j.message;
				f.reset();
				all( '[aria-invalid]', f ).forEach( function ( x ) {
					x.removeAttribute( 'aria-invalid' );
				} );
				if ( window.gtag ) {
					window.gtag( 'event', 'generate_lead' );
				}
			} );
		} ).catch( function ( err ) {
			note.classList.add( 'bad' );
			note.textContent = err instanceof TypeError || err instanceof SyntaxError ? say.net : err.message;
		} ).then( function () {
			btn.disabled = false;
			btn.classList.remove( 'busy' );
			label.textContent = btn.text0;
			f.removeAttribute( 'aria-busy' );
			note.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
		} );
	} );

	function start( root ) {
		all( '.aad-form', root ).forEach( function ( f ) {
			f.noValidate = true;
		} );
		all( '.f > select', root ).forEach( pick );
		all( '.slider .track', root ).forEach( ends );
		all( '.cal', root ).forEach( function ( c ) {
			var now = c.getAttribute( 'data-today' ), next = Object.keys( JSON.parse( c.getAttribute( 'data-cal' ) ) || {} ).sort().filter( function ( k ) {
				return k >= now;
			} )[ 0 ];
			/* open on the month of the next event */
			calendar( c, next ? ( next.slice( 0, 4 ) - now.slice( 0, 4 ) ) * 12 + ( next.slice( 5, 7 ) - now.slice( 5, 7 ) ) : 0 );
		} );
	}
	start( d );

	/* motion: what lies below the first screen comes in as it is reached. Without this script everything is simply visible. */
	function motion() {
		var h = window.innerHeight, still = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches, seen, raf, items;
		if ( still || ! d.body.classList.contains( 'mo' ) || ! window.IntersectionObserver ) {
			return;
		}
		function count( el ) {
			var full = el.textContent, m = full.match( /^(\D*)(\d[\d,]*)([^\d.]*)$/ ), end, t0;
			if ( ! m ) {
				return;
			}
			end = +m[ 2 ].replace( /,/g, '' );
			requestAnimationFrame( function step( t ) {
				var p = Math.min( 1, ( t - ( t0 = t0 || t ) ) / 1300 ), n = Math.round( end * ( 1 - Math.pow( 1 - p, 3 ) ) );
				el.textContent = p < 1 ? m[ 1 ] + ( m[ 2 ].indexOf( ',' ) > 0 ? n.toLocaleString( 'en-US' ) : n ) + m[ 3 ] : full;
				if ( p < 1 ) {
					requestAnimationFrame( step );
				}
			} );
		}
		function show( el ) {
			seen.unobserve( el );
			el.classList.add( 'in' );
			if ( el.closest( '.stats' ) ) {
				all( 'strong', el ).forEach( count );
			}
		}
		seen = new IntersectionObserver( function ( list ) {
			var n = 0;
			list.forEach( function ( x ) {
				/* the area reaches far up, so what was jumped over (End key, anchor link) counts as seen */
				if ( x.isIntersecting ) {
					x.target.style.setProperty( '--d', Math.min( n++, 5 ) * 0.08 + 's' );
					show( x.target );
				}
			} );
		}, { rootMargin: '99999px 0px -6% 0px' } );
		items = all( 'main :is(.sec-head,.group-title,.grid>*,.track,.pic-cards,.split>*,.method,.duo-head,.duo>*,.steps>li,.form-split>*,.acc,.event-row,.stats li),.connect-card,.footer-box' ).filter( function ( el ) {
			return ! el.parentNode.closest( '.track,.acc,.side,.method' );
		} );
		/* measure first, then change: one layout only */
		items.filter( function ( el ) {
			return el.getBoundingClientRect().top > h;
		} ).forEach( function ( el ) {
			var p = el.parentNode.classList, first = el === el.parentNode.firstElementChild;
			el.classList.add( 'rv' );
			if ( window.innerWidth > 1000 && ( p.contains( 'split' ) || p.contains( 'form-split' ) || p.contains( 'connect-grid' ) ) ) {
				el.classList.add( first ? 'rv-l' : 'rv-r' );
			}
			seen.observe( el );
		} );
		d.addEventListener( 'animationend', function ( e ) {
			if ( e.target.classList.contains( 'rv' ) ) {
				e.target.classList.remove( 'rv', 'in', 'rv-l', 'rv-r' );
				e.target.style.removeProperty( '--d' );
			}
		} );
		/* keyboard users never land on something that is still hidden */
		d.addEventListener( 'focusin', function ( e ) {
			var el = e.target.closest( '.rv:not(.in)' );
			if ( el ) {
				show( el );
			}
		} );

		/* cards lean a little towards the mouse */
		if ( window.matchMedia( '(hover:hover) and (pointer:fine)' ).matches ) {
			d.addEventListener( 'pointermove', function ( e ) {
				var c = e.target.closest && e.target.closest( '.card,.feature,.country-card,.flag-card,.duo a,.pic-cards a' );
				if ( ! c || raf ) {
					return;
				}
				raf = requestAnimationFrame( function () {
					var r = c.getBoundingClientRect();
					raf = 0;
					c.style.setProperty( '--ry', ( ( e.clientX - r.left ) / r.width - 0.5 ) * 6 + 'deg' );
					c.style.setProperty( '--rx', ( 0.5 - ( e.clientY - r.top ) / r.height ) * 6 + 'deg' );
				} );
			}, { passive: true } );
		}
	}
	motion();

	/* sections that are re-drawn while editing in Elementor */
	if ( d.body.classList.contains( 'elementor-editor-active' ) && window.MutationObserver ) {
		var wait;
		new MutationObserver( function () {
			clearTimeout( wait );
			wait = setTimeout( function () {
				all( '.f > select' ).forEach( pick );
				all( '.cal' ).forEach( function ( c ) {
					if ( ! c.querySelector( '.cal-grid' ).children.length ) {
						calendar( c, 0 );
					}
				} );
				all( '.slider .track' ).forEach( ends );
			}, 300 );
		} ).observe( d.body, { childList: true, subtree: true } );
	}
}() );

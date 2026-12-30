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

	/* header: the search stretches open at the first click and searches at the second; the list of languages */
	var hs = d.querySelector( '.hs' ), langBtn = d.querySelector( '.lang-btn' );
	function hunt( on ) {
		if ( hs ) {
			hs.classList.toggle( 'on', on );
			hs.elements.s.tabIndex = on ? 0 : -1;
			if ( on ) {
				hs.elements.s.focus();
			}
		}
	}
	hunt( false );
	d.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.hs button' );
		if ( b && ! hs.classList.contains( 'on' ) ) {
			e.preventDefault();
			hunt( true );
		} else if ( hs && ! hs.contains( e.target ) ) {
			hunt( false );
		}
		if ( langBtn ) {
			langBtn.setAttribute( 'aria-expanded', !! e.target.closest( '.lang-btn' ) && langBtn.getAttribute( 'aria-expanded' ) !== 'true' );
		}
	} );
	d.addEventListener( 'keydown', function ( e ) {
		var a = d.activeElement;
		if ( e.key !== 'Escape' || ! a ) {
			return;
		}
		if ( hs && hs.contains( a ) ) {
			hunt( false );
			hs.querySelector( 'button' ).focus();
		} else if ( langBtn && langBtn.parentNode.contains( a ) ) {
			langBtn.setAttribute( 'aria-expanded', false );
			langBtn.focus();
		}
	} );
	d.addEventListener( 'focusin', function ( e ) {
		if ( hs && ! hs.contains( e.target ) ) {
			hunt( false );
		}
		if ( langBtn && ! langBtn.parentNode.contains( e.target ) ) {
			langBtn.setAttribute( 'aria-expanded', false );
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

	/* phone field: flag and country code. The names of the countries come from the browser, in the language of the page. */
	var CODES = 'AD376 AE971 AF93 AG1 AI1 AL355 AM374 AO244 AR54 AS1 AT43 AU61 AW297 AX358 AZ994 BA387 BB1 BD880 BE32 BF226 BG359 BH973 BI257 BJ229 BL590 BM1 BN673 BO591 BQ599 BR55 BS1 BT975 BW267 BY375 BZ501 CA1 CC61 CD243 CF236 CG242 CH41 CI225 CK682 CL56 CM237 CN86 CO57 CR506 CU53 CV238 CW599 CX61 CY357 CZ420 DE49 DJ253 DK45 DM1 DO1 DZ213 EC593 EE372 EG20 EH212 ER291 ES34 ET251 FI358 FJ679 FK500 FM691 FO298 FR33 GA241 GB44 GD1 GE995 GF594 GG44 GH233 GI350 GL299 GM220 GN224 GP590 GQ240 GR30 GT502 GU1 GW245 GY592 HK852 HN504 HR385 HT509 HU36 ID62 IE353 IL972 IM44 IN91 IO246 IQ964 IR98 IS354 IT39 JE44 JM1 JO962 JP81 KE254 KG996 KH855 KI686 KM269 KN1 KP850 KR82 KW965 KY1 KZ7 LA856 LB961 LC1 LI423 LK94 LR231 LS266 LT370 LU352 LV371 LY218 MA212 MC377 MD373 ME382 MF590 MG261 MH692 MK389 ML223 MM95 MN976 MO853 MP1 MQ596 MR222 MS1 MT356 MU230 MV960 MW265 MX52 MY60 MZ258 NA264 NC687 NE227 NF672 NG234 NI505 NL31 NO47 NP977 NR674 NU683 NZ64 OM968 PA507 PE51 PF689 PG675 PH63 PK92 PL48 PM508 PR1 PS970 PT351 PW680 PY595 QA974 RE262 RO40 RS381 RU7 RW250 SA966 SB677 SC248 SD249 SE46 SG65 SH290 SI386 SJ47 SK421 SL232 SM378 SN221 SO252 SR597 SS211 ST239 SV503 SX1 SY963 SZ268 TC1 TD235 TG228 TH66 TJ992 TK690 TL670 TM993 TN216 TO676 TR90 TT1 TV688 TW886 TZ255 UA380 UG256 US1 UY598 UZ998 VA39 VC1 VE58 VG1 VI1 VN84 VU678 WF681 WS685 XK383 YE967 YT262 ZA27 ZM260 ZW263';
	function dial( inp ) {
		var f = inp.form, say = JSON.parse( f.getAttribute( 'data-say' ) || '{}' ), art = f.getAttribute( 'data-art' ), box = d.createElement( 'span' ), btn = d.createElement( 'button' ), pop = d.createElement( 'div' ), find = d.createElement( 'input' ), list = d.createElement( 'ul' ), val = d.createElement( 'input' ), rows = [], cur = 0, at = -1, names, region, id = 'cc' + ( ++picks );
		try {
			names = new Intl.DisplayNames( [ root.getAttribute( 'data-lang' ) || 'en' ], { type: 'region' } );
		} catch ( err ) {
			names = { of: function ( x ) {
				return x;
			} };
		}
		region = ( ( navigator.language || '' ).split( '-' )[ 1 ] || '' ).toUpperCase();
		/* many browsers say US without being there */
		region = region && region !== 'US' && CODES.indexOf( region ) > -1 ? region : 'AE';
		box.className = 'tel';
		inp.parentNode.insertBefore( box, inp );
		val.type = 'hidden';
		val.name = 'phone_cc';
		btn.type = 'button';
		btn.className = 'cc';
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-haspopup', 'listbox' );
		pop.className = 'cc-box';
		pop.hidden = true;
		find.type = 'text';
		find.placeholder = say.find || '';
		find.setAttribute( 'aria-label', say.find || '' );
		find.setAttribute( 'role', 'combobox' );
		find.setAttribute( 'aria-expanded', 'true' );
		find.setAttribute( 'aria-controls', id );
		find.autocomplete = 'off';
		list.className = 'cc-list';
		list.id = id;
		list.setAttribute( 'role', 'listbox' );
		list.setAttribute( 'aria-label', say.code || '' );
		pop.appendChild( find );
		pop.appendChild( list );
		[ btn, inp, pop, val ].forEach( function ( x ) {
			box.appendChild( x );
		} );
		function flag( k ) {
			var i = new Image( 26, 20 );
			i.loading = 'lazy';
			i.alt = '';
			i.src = art + 'cc/' + k.toLowerCase() + '.webp';
			return i;
		}
		function code( n ) {
			var b = d.createElement( 'bdi' );
			b.dir = 'ltr';
			b.textContent = '+' + n;
			return b;
		}
		function set( k, n ) {
			btn.textContent = '';
			btn.appendChild( flag( k ) );
			btn.appendChild( code( n ) );
			btn.setAttribute( 'aria-label', ( say.code || '' ) + ': ' + names.of( k ) + ' +' + n );
			val.value = '+' + n;
			val.k = k;
		}
		function shown() {
			return rows.filter( function ( x ) {
				return ! x.hidden;
			} );
		}
		function mark( i ) {
			var on = shown();
			if ( cur ) {
				cur.classList.remove( 'at' );
			}
			at = Math.max( 0, Math.min( on.length - 1, i ) );
			cur = on[ at ];
			if ( cur ) {
				cur.classList.add( 'at' );
				find.setAttribute( 'aria-activedescendant', cur.id );
				list.scrollTop = cur.offsetTop - list.offsetTop - list.clientHeight / 2 + 22;
			}
		}
		function build() {
			CODES.split( ' ' ).map( function ( x ) {
				return { k: x.slice( 0, 2 ), n: x.slice( 2 ), t: names.of( x.slice( 0, 2 ) ) || x };
			} ).sort( function ( a, b ) {
				return a.t.localeCompare( b.t );
			} ).forEach( function ( c ) {
				var li = d.createElement( 'li' ), s = d.createElement( 'span' );
				li.id = id + c.k;
				li.k = c.k;
				li.n = c.n;
				li.q = ( c.t + ' ' + c.k + ' +' + c.n ).toLowerCase();
				li.setAttribute( 'role', 'option' );
				s.textContent = c.t;
				li.appendChild( flag( c.k ) );
				li.appendChild( s );
				li.appendChild( code( c.n ) );
				rows.push( li );
				list.appendChild( li );
			} );
		}
		function open( on ) {
			var r = btn.getBoundingClientRect();
			if ( on && ! rows.length ) {
				build();
			}
			pop.hidden = ! on;
			btn.setAttribute( 'aria-expanded', on );
			if ( on ) {
				pop.classList.toggle( 'up', window.innerHeight - r.bottom < 340 && r.top > window.innerHeight - r.bottom );
				find.value = '';
				rows.forEach( function ( x ) {
					x.hidden = false;
					x.setAttribute( 'aria-selected', x.k === val.k );
				} );
				find.focus( { preventScroll: true } );
				mark( rows.findIndex( function ( x ) {
					return x.k === val.k;
				} ) );
			}
		}
		function choose( li ) {
			if ( li ) {
				set( li.k, li.n );
				open( false );
				inp.focus();
			}
		}
		btn.addEventListener( 'click', function () {
			open( pop.hidden );
		} );
		find.addEventListener( 'input', function () {
			var q = find.value.trim().toLowerCase();
			rows.forEach( function ( x ) {
				x.hidden = x.q.indexOf( q ) < 0;
			} );
			mark( 0 );
		} );
		find.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				choose( cur );
			} else if ( e.key === 'Escape' ) {
				open( false );
				btn.focus();
			} else if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				mark( at + ( e.key === 'ArrowDown' ? 1 : -1 ) );
			}
		} );
		list.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		list.addEventListener( 'click', function ( e ) {
			choose( e.target.closest( 'li' ) );
		} );
		box.addEventListener( 'focusout', function ( e ) {
			if ( ! pop.hidden && ! box.contains( e.relatedTarget ) ) {
				open( false );
			}
		} );
		set( region, CODES.split( region )[ 1 ].split( ' ' )[ 0 ] );
	}

	/* a sent form gets its stamp */
	function stamped( f, text ) {
		var x = d.createElement( 'div' ), i = new Image( 190, 211 ), b = d.createElement( 'b' );
		x.className = 'stamped';
		x.setAttribute( 'aria-hidden', 'true' );
		i.alt = '';
		i.src = f.getAttribute( 'data-art' ) + '3d/stamp.webp';
		b.textContent = text;
		x.appendChild( b );
		x.appendChild( i );
		f.appendChild( x );
		setTimeout( function () {
			x.remove();
		}, 3600 );
	}

	/* forms: each field says what is missing, right below it */
	var opened = Date.now();
	function check( el ) {
		var f = el.form, say = f.getAttribute( 'data-say' ), v = el.validity, host = /^(radio|checkbox)$/.test( el.type ) ? el.closest( '.f' ) : el.parentNode, id, err;
		if ( ! say || ! v || el.type === 'hidden' || el.name === 'website' || el.name === 'service' || ! el.name || el.name === 'phone_cc' ) {
			return true;
		}
		say = JSON.parse( say );
		el.setAttribute( 'aria-invalid', ! v.valid );
		id = ( el.id || host.id ) + '-e';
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
			host.appendChild( err );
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
			if ( ! e.defaultPrevented && f.matches( '.search,.hs' ) ) {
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
				stamped( f, say.done || '' );
				all( '[aria-invalid]', f ).forEach( function ( x ) {
					x.removeAttribute( 'aria-invalid' );
				} );
				if ( window.gtag ) {
					window.gtag( 'event', f.getAttribute( 'data-event' ) || 'generate_lead' );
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

	/* globe: land drawn as dots, lines from every country to Dubai. Turns by itself, by hand, and to the country under the mouse. */
	var LAND = 'AAAABJCQEBICAkLICYk6AAdgZEDMHJEhMfNsZp3Ft732tv/+yt9ffzv/f+XtvL21tf/3Vt7Oylv5Oytj5+Wk3J2VnTNzWmZOyMu5OSE7Z+7kzJyQm3Nzem7Oy825OT03p+b23Jyak3Nzcm5Ozc2pOT0np+bm3Iyek1MzOm5Ozcm4GTUnp2ZEnIye03Mzak5GzagYGTGnJ+ZUnJyYUzNiYk5MyKkYMTGjpuREjJiYUzMyakZOyMgZMTWjJmTUjJiS0RNiakZPyKgJMSWjpuTUnJqSUxNiSk5NyakpMSWnoOTUlJKSU1JiSk5JySgpJSWnpMSUnJKSU1BKSkpJiSgpJQWnpNQUlJICU1JKCkpJoagpJQWmpNRUkJoCQ0JKKkhJoSAoJRWGhFQQkJqKQ0JqCghJoSAgNQWEoFQUEJJCQkBqCAhFISEgNIWEoBQQEIrCQkAKCghFISEgBISEoBQQEIrCQkBKKAgBJaEgJBSFgpRQFALKQkFKKAgFJaEgBBSEgJJQEAJKQkEJKggAJamoABSEgIJQEAAKQlEBKggABamgABQEogJUEAAKQlEBKApEBaggABSEogJUEIgKQEEBKAhERaCoABSAogJUUAgKQEERKCAEBaCoGBSQgiJUQAwKSEERKCAGBeCgGBWQggJQQIwKSEERKCAEBaCgEBSQogJQQAgKQEEBOCAEBaCgEBSBggJQQAiKQEERKCIFBaCAEBSFggJQQAgKQEERKAoFBaDIABSBgiJQVAKKQJERKAoFRaCIABSBIiJQFAKKQBERKAJFRKAoABWBIiJQFIqKQBERKgJFRKAoCBWBIiBQBIqIQBEQKgJFQKAIGBGBIiBUBIqAQBEQIgJFQKAIGAGBIiBUBIqAQBEwIgJFQKAIEAGBAiBEBAqAAAEgAgIEQIAAEAABAkAAAAiAAAAgAAIEQAAAEAgBAkAAAAgAAAAgAAAAgAAAEAABAEAgAACAAAAgAAAAgEAAAAAAAEAAAAAAgQAAAAAAgAAAAAAAAEAAAAAAAQAAAAAAgAAAAAACAAAAAAAAAQAAAAAAgAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
	function globe( box ) {
		var cv = box.querySelector( 'canvas' ), c = cv.getContext( '2d' ), S = 520, C = S / 2, R = 214, N = 7000, G = Math.PI * ( 3 - Math.sqrt( 5 ) ), raw = atob( LAND ), pts = [], spots, dxb = at( 25.2, 55.3 ), lon = -0.75, lat = 0.42, aim, hold, raf = 0, seen = false, t = 0, i, y, r, still = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		function at( la, lo ) {
			la *= Math.PI / 180;
			lo *= Math.PI / 180;
			return [ Math.cos( la ) * Math.sin( lo ), Math.sin( la ), Math.cos( la ) * Math.cos( lo ) ];
		}
		for ( i = 0; i < N; i++ ) {
			if ( raw.charCodeAt( i >> 3 ) >> ( i & 7 ) & 1 ) {
				y = 1 - 2 * ( i + 0.5 ) / N;
				r = Math.sqrt( 1 - y * y );
				pts.push( [ r * Math.sin( i * G ), y, r * Math.cos( i * G ) ] );
			}
		}
		spots = box.getAttribute( 'data-globe' ).split( ' ' ).filter( Boolean ).map( function ( x ) {
			return at( +x.split( ',' )[ 0 ], +x.split( ',' )[ 1 ] );
		} );
		cv.width = cv.height = S * Math.min( 2, window.devicePixelRatio || 1 );
		c.scale( cv.width / S, cv.width / S );
		function turn( p, k ) {
			var a = Math.cos( lon ), b = Math.sin( lon ), x = p[ 0 ] * a + p[ 2 ] * b, z = p[ 2 ] * a - p[ 0 ] * b, e = Math.cos( lat ), f = Math.sin( lat );
			return [ C + x * R * k, C - ( p[ 1 ] * e - z * f ) * R * k, z * e + p[ 1 ] * f ];
		}
		function draw() {
			var g = c.createRadialGradient( C - 70, C - 90, 20, C, C, R ), q, k;
			c.clearRect( 0, 0, S, S );
			g.addColorStop( 0, '#2fbf86' );
			g.addColorStop( 0.55, '#0f8a54' );
			g.addColorStop( 1, '#053f25' );
			c.fillStyle = '#7fe0b01f';
			c.beginPath();
			c.arc( C, C, R + 22, 0, 7 );
			c.fill();
			c.fillStyle = g;
			c.beginPath();
			c.arc( C, C, R, 0, 7 );
			c.fill();
			c.fillStyle = '#e9fff4';
			pts.forEach( function ( p ) {
				q = turn( p, 1 );
				if ( q[ 2 ] > 0.02 ) {
					c.globalAlpha = 0.25 + q[ 2 ] * 0.7;
					k = 1.3 + q[ 2 ] * 1.5;
					c.fillRect( q[ 0 ] - k / 2, q[ 1 ] - k / 2, k, k );
				}
			} );
			c.globalAlpha = 1;
			spots.forEach( function ( p, n ) {
				var w = Math.acos( Math.max( -1, Math.min( 1, p[ 0 ] * dxb[ 0 ] + p[ 1 ] * dxb[ 1 ] + p[ 2 ] * dxb[ 2 ] ) ) ), m, a, b, on = false, head = ( t / 160 + n * 0.37 ) % 1.4;
				if ( w > 0.05 ) {
					c.beginPath();
					for ( m = 0; m <= 40; m++ ) {
						a = Math.sin( ( 1 - m / 40 ) * w ) / Math.sin( w );
						b = Math.sin( m / 40 * w ) / Math.sin( w );
						q = turn( [ p[ 0 ] * a + dxb[ 0 ] * b, p[ 1 ] * a + dxb[ 1 ] * b, p[ 2 ] * a + dxb[ 2 ] * b ], 1 + Math.sin( m / 40 * Math.PI ) * w * 0.13 );
						if ( q[ 2 ] > 0 ) {
							c[ on ? 'lineTo' : 'moveTo' ]( q[ 0 ], q[ 1 ] );
							on = true;
							if ( ! still && Math.round( head * 40 ) === m ) {
								k = q;
							}
						} else {
							on = false;
						}
					}
					c.strokeStyle = '#ffd27acc';
					c.lineWidth = 1.6;
					c.stroke();
					if ( k && k.length ) {
						dot( k, 3.4, '#fff' );
						k = 0;
					}
				}
				q = turn( p, 1.01 );
				if ( q[ 2 ] > 0 ) {
					dot( q, 4.2, '#ffd27a' );
				}
			} );
			q = turn( dxb, 1.01 );
			if ( q[ 2 ] > 0 ) {
				dot( q, 10 + ( still ? 0 : Math.sin( t / 14 ) * 3 ), '#ffffff59' );
				dot( q, 6, '#fff' );
			}
		}
		function dot( q, size, color ) {
			c.fillStyle = color;
			c.beginPath();
			c.arc( q[ 0 ], q[ 1 ], size, 0, 7 );
			c.fill();
		}
		function step() {
			raf = 0;
			if ( ! seen || ! box.isConnected ) {
				return;
			}
			t++;
			if ( aim ) {
				r = aim[ 0 ] - lon;
				lon += Math.atan2( Math.sin( r ), Math.cos( r ) ) * 0.08;
				lat += ( aim[ 1 ] - lat ) * 0.08;
			} else if ( ! hold ) {
				lon -= 0.0022;
				lat += ( 0.42 - lat ) * 0.02;
			}
			draw();
			raf = requestAnimationFrame( step );
		}
		function go() {
			if ( still ) {
				draw();
			} else if ( ! raf ) {
				raf = requestAnimationFrame( step );
			}
		}
		new IntersectionObserver( function ( x ) {
			seen = x[ x.length - 1 ].isIntersecting;
			if ( seen ) {
				go();
			}
		} ).observe( cv );
		cv.addEventListener( 'pointerdown', function ( e ) {
			hold = [ e.clientX, e.clientY ];
			aim = 0;
			cv.setPointerCapture( e.pointerId );
		} );
		cv.addEventListener( 'pointermove', function ( e ) {
			if ( hold ) {
				lon += ( e.clientX - hold[ 0 ] ) * 0.007;
				lat = Math.max( -1.2, Math.min( 1.2, lat + ( e.clientY - hold[ 1 ] ) * 0.007 ) );
				hold = [ e.clientX, e.clientY ];
				if ( still ) {
					draw();
				}
			}
		} );
		[ 'pointerup', 'pointercancel' ].forEach( function ( x ) {
			cv.addEventListener( x, function () {
				hold = 0;
			} );
		} );
		all( '[data-spot]', box.parentNode ).forEach( function ( a ) {
			function to() {
				var s = a.getAttribute( 'data-spot' ).split( ',' );
				if ( s[ 1 ] ) {
					aim = [ -s[ 1 ] * Math.PI / 180, s[ 0 ] * Math.PI / 180 * 0.8 ];
				}
			}
			function off() {
				aim = 0;
			}
			a.addEventListener( 'pointerenter', to );
			a.addEventListener( 'focus', to );
			a.addEventListener( 'pointerleave', off );
			a.addEventListener( 'blur', off );
		} );
	}

	function start( root ) {
		all( '.aad-form', root ).forEach( function ( f ) {
			f.noValidate = true;
		} );
		all( '.f > select', root ).forEach( pick );
		all( '.aad-form .f > input[type=tel]', root ).forEach( dial );
		all( '.globe', root ).forEach( globe );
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
		items = all( 'main :is(.sec-head,.group-title,.grid>*,.track,.pic-cards,.split>*,.method,.duo-head,.duo>*,.steps>li,.form-split>*,.acc,.event-row,.stats li,.globe,.flag-grid li),.connect-card,.footer-box' ).filter( function ( el ) {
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

		/* the 3D scenes follow the mouse */
		all( '.scene,.art3' ).forEach( function ( s ) {
			var area = s.closest( 'section,header' ) || s, box = s.firstElementChild, wait;
			area.addEventListener( 'pointermove', function ( e ) {
				if ( wait || e.pointerType === 'touch' ) {
					return;
				}
				wait = requestAnimationFrame( function () {
					var r = area.getBoundingClientRect();
					wait = 0;
					box.style.setProperty( '--px', ( ( e.clientX - r.left ) / r.width * 2 - 1 ).toFixed( 3 ) );
					box.style.setProperty( '--py', ( ( e.clientY - r.top ) / r.height * 2 - 1 ).toFixed( 3 ) );
				} );
			}, { passive: true } );
		} );

		/* cards lean a little towards the mouse */
		if ( window.matchMedia( '(hover:hover) and (pointer:fine)' ).matches ) {
			d.addEventListener( 'pointermove', function ( e ) {
				var c = e.target.closest && e.target.closest( '.card,.feature,.country-card,.duo a,.pic-cards a' );
				if ( ! c || raf ) {
					return;
				}
				raf = requestAnimationFrame( function () {
					var r = c.getBoundingClientRect();
					raf = 0;
					c.style.setProperty( '--ry', ( ( e.clientX - r.left ) / r.width - 0.5 ) * 14 + 'deg' );
					c.style.setProperty( '--rx', ( 0.5 - ( e.clientY - r.top ) / r.height ) * 14 + 'deg' );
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

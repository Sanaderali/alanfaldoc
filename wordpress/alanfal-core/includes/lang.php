<?php
/**
 * The website in 11 languages: /ar/services/ shows /services/ in Arabic, and so on. English pages keep their addresses.
 *
 * The page is built once in English and its texts are swapped before it is sent (lang-text.php). Translations come from the files
 * in data/lang (shipped) and from the table aad_tr (made later). A text without a translation stays English and is noted in the
 * table; with a Groq key in Al Anfal > Settings the server translates the noted texts in the background, a few every 5 minutes.
 * Search engines are only told about a translated page when practically all of it is translated.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

require_once AAD_DIR . 'includes/lang-text.php';

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- own table, fixed name.

/** Code => own name, English name, direction, flag. */
function aad_langs() {
	return array(
		'en' => array( 'English', 'English', 'ltr' ),
		'ar' => array( 'العربية', 'Arabic', 'rtl' ),
		'zh' => array( '中文', 'Chinese (Simplified)', 'ltr' ),
		'hi' => array( 'हिन्दी', 'Hindi', 'ltr' ),
		'de' => array( 'Deutsch', 'German', 'ltr' ),
		'fr' => array( 'Français', 'French', 'ltr' ),
		'es' => array( 'Español', 'Spanish', 'ltr' ),
		'it' => array( 'Italiano', 'Italian', 'ltr' ),
		'nl' => array( 'Nederlands', 'Dutch', 'ltr' ),
		'ja' => array( '日本語', 'Japanese', 'ltr' ),
		'ko' => array( '한국어', 'Korean', 'ltr' ),
	);
}

/** Language of this request. The language part is taken out of the address before WordPress reads it. */
function aad_lang() {
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	$lang = 'en';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared and cut.
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( ! is_admin() && preg_match( '#^' . preg_quote( $base, '#' ) . '(' . implode( '|', array_keys( aad_langs() ) ) . ')(?=/|\?|$)/?#', $uri, $m ) && 'en' !== $m[1] ) {
		$rest = substr( $uri, strlen( $m[0] ) );
		if ( ! preg_match( '#^(wp-|xmlrpc|feed\b)#', $rest ) ) {
			$lang                   = $m[1];
			$_SERVER['REQUEST_URI'] = $base . $rest;
		}
	}
	return $lang;
}
aad_lang();

/** Address of a page of this website in a language. */
function aad_lang_url( $url, $lang ) {
	$home = home_url( '/' );
	return 'en' !== $lang && 0 === strpos( $url . '/', $home ) ? $home . $lang . '/' . ltrim( substr( $url, strlen( rtrim( $home, '/' ) ) ), '/' ) : $url;
}

function aad_lang_table() {
	return $GLOBALS['wpdb']->prefix . 'aad_tr';
}

add_action(
	'init',
	function () {
		if ( '2' === get_option( 'aad_tr_db' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . aad_lang_table() . ' (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			lang char(2) NOT NULL,
			k char(14) NOT NULL,
			en text NOT NULL,
			tr text NULL,
			tries tinyint(3) unsigned NOT NULL DEFAULT 0,
			prio tinyint(3) unsigned NOT NULL DEFAULT 6,
			PRIMARY KEY  (id),
			UNIQUE KEY lang_k (lang,k),
			KEY todo (tries,id),
			KEY turn (prio,tries,id)
			) ' . $GLOBALS['wpdb']->get_charset_collate() . ';'
		);
		update_option( 'aad_tr_db', '2' );
	}
);

/** Shipped translations of one language: key => text. */
function aad_lang_file( $lang ) {
	static $all = array();
	if ( ! isset( $all[ $lang ] ) ) {
		$f            = AAD_DIR . 'data/lang/' . $lang . '.php';
		$all[ $lang ] = isset( aad_langs()[ $lang ] ) && file_exists( $f ) ? require $f : array();
	}
	return $all[ $lang ];
}

/** Date in a language. $en: "30 December 2026" or "December 2026". */
function aad_lang_date( $en, $lang ) {
	$t = strtotime( ( preg_match( '/^\d/', $en ) ? '' : '1 ' ) . $en . ' 12:00 UTC' );
	if ( ! $t || ! class_exists( 'IntlDatePatternGenerator' ) ) {
		return null;
	}
	$f = new IntlDatePatternGenerator( $lang );
	$p = $f->getBestPattern( preg_match( '/^\d/', $en ) ? 'dMMMMy' : 'MMMMy' );
	return IntlDateFormatter::formatObject( new DateTime( '@' . $t ), $p, 'ar' === $lang ? 'ar-AE@numbers=latn' : $lang );
}

/** Sentences with a changing part. The part itself is looked up too. */
function aad_lang_patterns() {
	return array(
		'Questions about {1}',
		'{1} for investors from your country',
		'Our services for investors from {1}',
		'{1}: frequently asked questions',
		'{1}: useful facts',
		'Regions of {1}',
		'Need help with {1}?',
		'Written by {1} <1>·</1> Updated {2}',
		'Written by {1}',
		'Updated {1}',
		'{1} min read',
		'Results for "{1}"',
		'{1} ({2})',
		'{1}, page {2}',
		'{1} - Page {2}',
		'Page {2}: {1}',
		'Search Results for "{1}" - Al Anfal Doc',
		'Business in Dubai from {1}',
		'Show the list: {1}',
		'WhatsApp {1}',
		'Thank you! We have received your request (reference #{1}) and will reply as soon as possible.',
	);
}

/** A sentence about one country without the country, and that country. */
function aad_lang_place( $t ) {
	static $all = null, $adj = array(), $rx = '', $ry = '';
	if ( null === $all ) {
		$all = require AAD_DIR . 'data/lang/places.php';
		foreach ( $all as $name => $p ) {
			$adj[ $p[0] ] = $name;
		}
		$by = function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		};
		$x  = array_keys( $adj );
		$y  = array_merge( array_keys( $all ), array( 'United States', 'UK', 'US' ) );
		usort( $x, $by );
		usort( $y, $by );
		$rx = '/\b(?:([Aa])n? )?(' . implode( '|', $x ) . ')\b/';
		$ry = '/\b(?:the )?(' . implode( '|', $y ) . ')\b/';
	}
	$who = array();
	$q   = preg_replace_callback(
		$rx,
		function ( $m ) use ( &$who, $adj ) {
			$who[ $adj[ $m[2] ] ] = 1;
			return ( '' === $m[1] ? '' : $m[1] . ' ' ) . '{f}';
		},
		$t
	);
	$q   = preg_replace_callback(
		$ry,
		function ( $m ) use ( &$who ) {
			$n         = 'UK' === $m[1] ? 'United Kingdom' : ( 'US' === $m[1] || 'United States' === $m[1] ? 'United States of America' : $m[1] );
			$who[ $n ] = 1;
			return '{c}';
		},
		$q
	);
	return array( $q, 1 === count( $who ) ? $all[ key( $who ) ] : null );
}

/** Find a text: directly, as a date, as a sentence with a changing part, or as parts joined by a separator. */
function aad_lang_find( $t, $get, $lang, $deep = 0 ) {
	$r = $get( aad_tx_key( $t ) );
	if ( null !== $r || $deep > 2 ) {
		return $r;
	}
	$month = '(?:January|February|March|April|May|June|July|August|September|October|November|December)';
	if ( preg_match( "/^(\d{1,2} )?$month \d{4}$/", $t ) ) {
		return aad_lang_date( $t, $lang );
	}
	if ( preg_match( '/^(Facebook|Instagram|LinkedIn|WhatsApp|YouTube|TikTok|X|Al Anfal Doc|Sanader)$/', $t ) ) {
		return $t;
	}
	if ( preg_match( '/^(© \d{4} )(.+)$/u', $t, $m ) ) {
		$x = $get( aad_tx_key( $m[2] ) );
		return $m[1] . ( null === $x ? $m[2] : $x );
	}
	foreach ( array( ' · ', ' | ' ) as $sep ) {
		if ( false !== strpos( $t, $sep ) ) {
			$out = array();
			foreach ( explode( $sep, $t ) as $part ) {
				$x = aad_lang_find( $part, $get, $lang, $deep + 1 );
				if ( null === $x && aad_tx_words( $part ) ) {
					return null;
				}
				$out[] = null === $x ? $part : $x;
			}
			return implode( $sep, $out );
		}
	}
	if ( ' - Al Anfal Doc' === substr( $t, -15 ) ) {
		$x = aad_lang_find( substr( $t, 0, -15 ), $get, $lang, $deep + 1 );
		return null === $x ? null : $x . ' - Al Anfal Doc';
	}
	if ( 0 === strpos( $t, 'Al Anfal Doc - ' ) ) {
		$x = aad_lang_find( substr( $t, 15 ), $get, $lang, $deep + 1 );
		return null === $x ? null : 'Al Anfal Doc - ' . $x;
	}
	// The same sentence for another country: stored once with {f} (from there) and {c} (name).
	list( $q, $place ) = aad_lang_place( $t );
	if ( $place ) {
		$r = $get( aad_tx_key( $q ) );
		if ( null !== $r ) {
			return isset( $place[ $lang ] ) ? strtr(
				$r,
				array(
					'{c}' => $place[ $lang ][0],
					'{f}' => $place[ $lang ][1],
				)
			) : null;
		}
	}
	if ( strlen( $t ) > 200 ) {
		return null;
	}
	static $rx = null;
	if ( null === $rx ) {
		foreach ( aad_lang_patterns() as $p ) {
			$rx[ $p ] = '/^' . str_replace( array( '\{1\}', '\{2\}' ), array( '(.+)', '(\d+|\d+ \w+ \d{4})' ), preg_quote( $p, '/' ) ) . '$/u';
		}
	}
	foreach ( $rx as $p => $x ) {
		if ( preg_match( $x, $t, $m ) ) {
			$r = $get( aad_tx_key( $p ) );
			if ( null === $r ) {
				return null;
			}
			$in = array();
			if ( 0 === strpos( $p, 'Page {2}' ) ) {
				$m = array( $m[0], $m[2], $m[1] );
			}
			foreach ( array_slice( $m, 1 ) as $i => $v ) {
				$w = aad_lang_find( $v, $get, $lang, $deep + 1 );
				// Only what the visitor typed, names and numbers may stay as they are.
				if ( null === $w && aad_tx_words( $v ) && ! preg_match( '/^(Results|Search|Written|WhatsApp|Business in)/', $p ) ) {
					return null;
				}
				$in[ '{' . ( $i + 1 ) . '}' ] = null === $w ? $v : $w;
			}
			return strtr( $r, $in );
		}
	}
	return null;
}

/** One text of the website, for answers of forms. */
function aad_lang_say( $text, $lang ) {
	if ( ! $lang || 'en' === $lang || ! isset( aad_langs()[ $lang ] ) ) {
		return $text;
	}
	$file = aad_lang_file( $lang );
	$r    = aad_lang_find(
		aad_tx_norm( $text ),
		function ( $k ) use ( $file ) {
			return isset( $file[ $k ] ) ? $file[ $k ] : null;
		},
		$lang
	);
	return null === $r ? $text : $r;
}

/** Texts from the table for a list of keys. */
function aad_lang_rows( $lang, $keys ) {
	global $wpdb;
	$out = array();
	foreach ( array_chunk( $keys, 300 ) as $c ) {
		$in = implode( ',', array_fill( 0, count( $c ), '%s' ) );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT k, tr FROM ' . aad_lang_table() . " WHERE lang = %s AND tr IS NOT NULL AND k IN ($in)", array_merge( array( $lang ), $c ) ) ) as $r ) {
			$out[ $r->k ] = $r->tr;
		}
	}
	return $out;
}

/** Languages in which this English page can be offered to search engines. */
function aad_lang_ready( $html ) {
	$keys = file_exists( AAD_DIR . 'data/lang/keys.php' ) ? require AAD_DIR . 'data/lang/keys.php' : array();
	$bits = array();
	$list = array_values( array_diff( array_keys( aad_langs() ), array( 'en' ) ) );
	$rows = array();
	$need = array();
	$seen = array();
	$n    = 0;
	aad_tx_page(
		$html,
		function ( $t ) use ( $keys, &$seen ) {
			// "Found" with every language bit both ways: parts of a sentence count as found only where both are.
			$seen[] = $t;
			return $t;
		}
	);
	$seen = array_unique( $seen );
	foreach ( $list as $i => $l ) {
		$bits[ $l ] = 0;
	}
	foreach ( $seen as $t ) {
		++$n;
		$k    = aad_tx_key( $t );
		$mask = isset( $keys[ $k ] ) ? $keys[ $k ] : 0;
		foreach ( $list as $i => $l ) {
			if ( ! ( $mask >> $i & 1 ) ) {
				$hit = null;
				if ( ! $mask ) {
					$hit = aad_lang_find(
						$t,
						function ( $k ) use ( $keys, $i ) {
							return isset( $keys[ $k ] ) && $keys[ $k ] >> $i & 1 ? 'x' : null;
						},
						$l
					);
				}
				if ( null === $hit ) {
					$need[ $l ][] = $k;
				}
			}
		}
	}
	$ready = array();
	foreach ( $list as $l ) {
		$miss = isset( $need[ $l ] ) ? count( $need[ $l ] ) : 0;
		if ( $miss > $n * 0.03 ) {
			$miss -= count( aad_lang_rows( $l, $need[ $l ] ) );
		}
		if ( $miss <= $n * 0.03 ) {
			$ready[] = $l;
		}
	}
	return $ready;
}

/** The finished page. */
function aad_lang_page( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '</html>' ) || strlen( $html ) > 3000000 ) {
		return $html;
	}
	try {
		$out = aad_lang_make( $html );
		return is_string( $out ) && strlen( $out ) > 1000 ? $out : $html;
	} catch ( Throwable $e ) {
		return $html;
	}
}

function aad_lang_make( $html ) {
	$lang = aad_lang();
	$home = home_url( '/' );
	$q    = preg_quote( $home, '#' );
	$url  = preg_match( '#<link rel="canonical" href="([^"]+)"#', $html, $m ) ? $m[1] : '';
	if ( 'en' !== $lang ) {
		$miss = array();
		$n    = 0;
		$file = aad_lang_file( $lang );
		$find = function ( $extra ) use ( $file, $lang ) {
			return function ( $t ) use ( $file, $lang, $extra ) {
				return aad_lang_find(
					$t,
					function ( $k ) use ( $file, $extra ) {
						return isset( $file[ $k ] ) ? $file[ $k ] : ( isset( $extra[ $k ] ) ? $extra[ $k ] : null );
					},
					$lang
				);
			};
		};
		// Links stay in the language; files, the login and the language list itself are left alone.
		$in  = preg_replace_callback(
			'#(<(?:a|form)\b(?![^>]*\bdata-l\b)[^>]*\s(?:href|action)=")' . $q . '([^"]*)"#',
			function ( $m ) use ( $home, $lang ) {
				return preg_match( '#^(wp-|feed/|[^?]*\.\w{2,4}(\?|$))#', $m[2] ) ? $m[0] : $m[1] . $home . $lang . '/' . $m[2] . '"';
			},
			$html
		);
		$out = aad_tx_page( $in, $find( array() ), $miss, $n );
		if ( $miss ) {
			$keys = array();
			foreach ( array_keys( $miss ) as $t ) {
				$keys[ aad_tx_key( (string) $t ) ] = (string) $t;
			}
			$rows = aad_lang_rows( $lang, array_keys( $keys ) );
			if ( $rows ) {
				$miss = array();
				$n    = 0;
				$out  = aad_tx_page( $in, $find( $rows ), $miss, $n );
			}
			if ( $miss && ! is_search() && ! is_404() && ! is_user_logged_in() ) {
				aad_lang_note( $lang, array_diff_key( $keys, $rows ) );
			}
		}
		$l    = aad_langs()[ $lang ];
		$done = count( $miss ) <= $n * 0.03;
		$tag  = array(
			'zh' => 'zh-Hans',
		);
		$out  = preg_replace( '#<html\b[^>]*?(\sclass="[^"]*")?>#', '<html lang="' . ( isset( $tag[ $lang ] ) ? $tag[ $lang ] : $lang ) . '" dir="' . $l[2] . '" data-lang="' . $lang . '"$1>', $out, 1 );
		$out  = str_replace( 'name="lang" value="en"', 'name="lang" value="' . $lang . '"', $out );
		$out  = preg_replace( '#(<link rel="canonical" href="|<meta property="og:url" content=")' . $q . '#', '${1}' . $home . $lang . '/', $out );
		$out  = preg_replace( '#(<meta property="og:locale" content=")[^"]*#', '${1}' . $lang, $out );
		$out  = preg_replace( '#(data-locale=")[^"]*#', '${1}' . $lang . ( 'ar' === $lang ? '-AE-u-nu-latn' : '' ), $out );
		// Facts for search engines: page text in the language of the page.
		$get = $find( isset( $rows ) ? $rows : array() );
		$out = preg_replace_callback(
			'#(<script type="application/ld\+json"[^>]*>)(.*?)(</script>)#s',
			function ( $m ) use ( $get, $home, $lang ) {
				$j = json_decode( $m[2], true );
				if ( ! is_array( $j ) ) {
					return $m[0];
				}
				array_walk_recursive(
					$j,
					function ( &$v, $k ) use ( $get, $home, $lang ) {
						if ( in_array( $k, array( 'name', 'headline', 'description', 'text', 'serviceType' ), true ) && is_string( $v ) ) {
							$t = $get( aad_tx_norm( wp_strip_all_tags( $v ) ) );
							$v = null === $t ? $v : wp_strip_all_tags( $t );
						} elseif ( 'inLanguage' === $k ) {
							$v = $lang;
						} elseif ( in_array( $k, array( 'item', 'url', 'mainEntityOfPage' ), true ) && is_string( $v ) && $home !== $v && 0 === strpos( $v, $home ) && ! preg_match( '/\.\w{2,4}$|#/', $v ) ) {
							$v = $home . $lang . '/' . substr( $v, strlen( $home ) );
						}
					}
				);
				return $m[1] . wp_json_encode( $j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . $m[3];
			},
			$out
		);
		if ( ! $done ) {
			$out = preg_replace( '#<meta name=["\']robots["\'][^>]*>#', '', $out );
			$out = str_replace( '</head>', "<meta name=\"robots\" content=\"noindex, follow\">\n</head>", $out );
			$say = aad_lang_say( 'Parts of this page are still in English. The translation is in progress.', $lang );
			$out = str_replace( '<main id="main">', '<main id="main"><p class="lang-note" translate="no"><span>' . esc_html( $say ) . '</span></p>', $out );
		}
		$html = $out;
		$ready = $done ? null : array();
	}
	// Which languages the page exists in. Asked once for each version of the page; both sides must name each other.
	if ( $url && ! is_search() && ! is_404() && ! is_paged() && false === strpos( $url, '?' ) ) {
		$ready = isset( $ready ) ? $ready : aad_lang_ready( isset( $in ) ? $GLOBALS['aad_lang_en'] : $html );
		if ( $ready ) {
			$h = '<link rel="alternate" hreflang="en" href="' . esc_url( $url ) . "\">\n<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $url ) . "\">\n";
			foreach ( $ready as $l ) {
				$h .= '<link rel="alternate" hreflang="' . ( 'zh' === $l ? 'zh-Hans' : $l ) . '" href="' . esc_url( aad_lang_url( $url, $l ) ) . "\">\n";
			}
			$html = str_replace( '</head>', $h . '</head>', $html );
		}
	}
	return $html;
}

/** Remember texts that have no translation yet. $prio: 1 is translated first; 6 = only seen by a visitor so far. */
function aad_lang_note( $lang, $keys, $prio = 6 ) {
	global $wpdb;
	if ( (int) get_transient( 'aad_tr_full' ) ) {
		return;
	}
	foreach ( array_chunk( $keys, 100, true ) as $c ) {
		$v = array();
		foreach ( $c as $k => $t ) {
			$v[] = $wpdb->prepare( '(%s,%s,%s,%d)', $lang, $k, $t, $prio );
		}
		$wpdb->query( 'INSERT INTO ' . aad_lang_table() . ' (lang,k,en,prio) VALUES ' . implode( ',', $v ) . ' ON DUPLICATE KEY UPDATE prio = LEAST(prio, VALUES(prio))' );
	}
	// Never let the list grow without end.
	if ( (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . aad_lang_table() . ' WHERE tr IS NULL' ) > 200000 ) {
		set_transient( 'aad_tr_full', 1, DAY_IN_SECONDS );
	}
}

add_action(
	'template_redirect',
	function () {
		if ( is_feed() || is_robots() || isset( $_GET['elementor-preview'] ) || isset( $_GET['ics'] ) || is_customize_preview() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only read.
			return;
		}
		ob_start(
			function ( $html ) {
				$GLOBALS['aad_lang_en'] = $html;
				return aad_lang_page( $html );
			}
		);
	},
	-5
);

/** Redirects stay in the language. */
add_filter(
	'wp_redirect',
	function ( $to ) {
		$l = aad_lang();
		return 'en' === $l || preg_match( '#/wp-(admin|login)#', $to ) || false !== strpos( $to, home_url( '/' . $l . '/' ) ) ? $to : aad_lang_url( $to, $l );
	}
);

/** The list of languages. $class for the place it stands in. */
function aad_lang_menu( $class = '' ) {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) : '/';
	$url = home_url( '/' ) . ltrim( substr( $uri, strlen( rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ) ) ), '/' );
	$url = is_404() ? home_url( '/' ) : ( is_search() ? add_query_arg( 's', rawurlencode( get_search_query( false ) ), home_url( '/' ) ) : $url );
	$cur = aad_lang();
	$h   = '<div class="lang ' . esc_attr( $class ) . '"><button class="lang-btn" type="button" aria-expanded="false" aria-label="' . esc_attr__( 'Choose a language', 'alanfal-core' ) . '">' . aad_icon( 'globe' ) . '<b translate="no">' . esc_html( strtoupper( $cur ) ) . '</b></button><ul class="lang-list" translate="no">';
	foreach ( aad_langs() as $k => $l ) {
		$h .= '<li><a data-l href="' . esc_url( aad_lang_url( $url, $k ) ) . '" lang="' . esc_attr( $k ) . '" dir="' . esc_attr( $l[2] ) . '"' . ( $k === $cur ? ' aria-current="true"' : '' ) . '><span>' . esc_html( $l[0] ) . '</span><small>' . esc_html( strtoupper( $k ) ) . '</small></a></li>';
	}
	return $h . '</ul></div>';
}

/**
 * Reads a few English pages and puts their missing texts in line, so nobody has to open a page in every language first.
 * Order: main pages and services, countries and regions, articles, service pages by country in Arabic, then the same in the other languages.
 * A page is read again when it was changed; main pages every day, because they show the newest articles.
 */
function aad_lang_scan( $max = 10 ) {
	global $wpdb;
	$turn = array(
		'page'        => 1,
		'aad_service' => 1,
		'aad_country' => 2,
		'aad_region'  => 2,
		'post'        => 3,
		'aad_landing' => 5,
	);
	$done = get_option( 'aad_tr_scan', array() );
	$done = is_array( $done ) ? $done : array();
	$in   = implode( ',', array_fill( 0, count( $turn ), '%s' ) );
	$all  = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_modified_gmt FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY FIELD(post_type, $in), ID", array_merge( array_keys( $turn ), array_keys( $turn ) ) ) );
	$n    = 0;
	foreach ( (array) $all as $p ) {
		$sign = $p->post_modified_gmt . ( 'page' === $p->post_type ? gmdate( ' Ymd' ) : '' );
		if ( isset( $done[ $p->ID ] ) && in_array( $done[ $p->ID ], array( $sign, gmdate( 'Ymd' ) ), true ) ) {
			continue;
		}
		if ( $n >= $max ) {
			break;
		}
		++$n;
		$res  = wp_remote_get( get_permalink( $p->ID ), array( 'timeout' => 20 ) );
		$html = 200 === (int) wp_remote_retrieve_response_code( $res ) ? wp_remote_retrieve_body( $res ) : '';
		if ( false === stripos( $html, '</html>' ) ) {
			// Tried again tomorrow, so one broken page never holds up the rest.
			$done[ $p->ID ] = gmdate( 'Ymd' );
			continue;
		}
		$text = array();
		aad_tx_page(
			$html,
			function ( $t ) use ( &$text ) {
				$text[ aad_tx_key( $t ) ] = $t;
				return null;
			}
		);
		foreach ( array_diff( array_keys( aad_langs() ), array( 'en' ) ) as $lang ) {
			$file = aad_lang_file( $lang );
			$get  = function ( $k ) use ( $file ) {
				return isset( $file[ $k ] ) ? $file[ $k ] : null;
			};
			$miss = array();
			foreach ( $text as $k => $t ) {
				if ( null === aad_lang_find( $t, $get, $lang ) ) {
					$miss[ $k ] = $t;
				}
			}
			if ( $miss ) {
				aad_lang_note( $lang, $miss, 'aad_landing' === $p->post_type && 'ar' === $lang ? 4 : $turn[ $p->post_type ] );
			}
		}
		$done[ $p->ID ] = $sign;
	}
	if ( $n ) {
		update_option( 'aad_tr_scan', $done, false );
	}
	return $n;
}

/** The saved Groq key; anything that does not look like one is never sent. */
function aad_lang_key() {
	$key = defined( 'AAD_GROQ_KEY' ) ? AAD_GROQ_KEY : aad_opt( 'groq_key' );
	return 0 === strpos( $key, 'gsk_' ) ? $key : '';
}

/** How far the translation is: one line for each step. */
function aad_lang_status() {
	global $wpdb;
	$name = array(
		1 => __( 'Main pages and services', 'alanfal-core' ),
		2 => __( 'Countries and regions', 'alanfal-core' ),
		3 => __( 'Articles', 'alanfal-core' ),
		4 => __( 'Services by country, Arabic', 'alanfal-core' ),
		5 => __( 'Services by country, other languages', 'alanfal-core' ),
		6 => __( 'Other', 'alanfal-core' ),
	);
	$out  = array();
	$key  = aad_lang_key();
	if ( ! $key ) {
		$out[] = __( 'Off: no Groq key has been saved yet.', 'alanfal-core' );
	} elseif ( 401 === (int) get_option( 'aad_tr_code' ) ) {
		$out[] = __( 'Stopped: Groq does not accept this key. Please make a new one and save it here.', 'alanfal-core' );
	} elseif ( 429 === (int) get_option( 'aad_tr_code' ) ) {
		$out[] = __( 'Groq limit reached: it goes on by itself.', 'alanfal-core' );
	}
	foreach ( (array) $wpdb->get_results( 'SELECT prio, COUNT(*) n, SUM(tr IS NOT NULL) d, SUM(tr IS NULL AND tries >= 3) f FROM ' . aad_lang_table() . ' GROUP BY prio ORDER BY prio' ) as $r ) {
		/* translators: 1: step, 2: done, 3: all */
		$out[] = sprintf( __( '%1$s: %2$s of %3$s texts', 'alanfal-core' ), isset( $name[ $r->prio ] ) ? $name[ $r->prio ] : $r->prio, number_format_i18n( $r->d ), number_format_i18n( $r->n ) ) . ( $r->f ? ' (' . number_format_i18n( $r->f ) . ' ' . __( 'could not be translated', 'alanfal-core' ) . ')' : '' );
	}
	return $out;
}

/** Translate noted texts with the company's own Groq key. Returns how many were done. */
function aad_lang_work() {
	global $wpdb;
	$key = aad_lang_key();
	if ( ! $key || get_transient( 'aad_tr_rest' ) ) {
		return 0;
	}
	$t    = aad_lang_table();
	$lang = $wpdb->get_var( "SELECT lang FROM $t WHERE tr IS NULL AND tries < 3 ORDER BY prio, tries, id LIMIT 1" );
	if ( ! $lang ) {
		return 0;
	}
	$rows = array();
	$size = 0;
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, k, en FROM $t WHERE lang = %s AND tr IS NULL AND tries < 3 ORDER BY prio, tries, id LIMIT 60", $lang ) ) as $r ) {
		if ( $rows && $size + strlen( $r->en ) > ( in_array( $lang, array( 'ar', 'hi' ), true ) ? 3000 : 4200 ) ) {
			break;
		}
		$rows[] = $r;
		$size  += strlen( $r->en );
	}
	$wpdb->query( "UPDATE $t SET tries = tries + 1 WHERE id IN (" . implode( ',', array_map( 'intval', wp_list_pluck( $rows, 'id' ) ) ) . ')' );
	$res = wp_remote_post(
		'https://api.groq.com/openai/v1/chat/completions',
		array(
			'timeout' => 45,
			'headers' => array(
				'Authorization' => 'Bearer ' . $key,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'model'            => 'openai/gpt-oss-120b',
					'reasoning_effort' => 'low',
					'temperature'      => 0.2,
					'max_tokens'       => 6000,
					'response_format'  => array( 'type' => 'json_object' ),
					'messages'         => array(
						array(
							'role'    => 'system',
							'content' => 'Translate website text of Al Anfal Doc, a Dubai company that prepares and submits documents, into ' . aad_langs()[ $lang ][1] . ' (formal). Sound like a native professional; translate meaning, not word by word. Keep numbers, AED, emails, URLs, "Al Anfal Doc", "Ejari" and abbreviations (DET, MOHRE, GDRFA, ICP, MOFA, PRO, VAT) exactly. Never make a legal statement stronger or weaker; add nothing, omit nothing. Tags like <1>...</1> mark links: keep every tag around the matching words. Input: JSON object {"0":"text"}. Reply ONLY with a JSON object with the same keys and the translations.',
						),
						array(
							'role'    => 'user',
							'content' => wp_json_encode( (object) wp_list_pluck( $rows, 'en' ), JSON_UNESCAPED_UNICODE ),
						),
					),
				)
			),
		)
	);
	$code = (int) wp_remote_retrieve_response_code( $res );
	update_option( 'aad_tr_code', $code, false );
	if ( 200 !== $code ) {
		// Limit reached or key refused: rest, and do not count it against the texts.
		$wpdb->query( "UPDATE $t SET tries = GREATEST(0, CAST(tries AS SIGNED) - 1) WHERE id IN (" . implode( ',', array_map( 'intval', wp_list_pluck( $rows, 'id' ) ) ) . ')' );
		set_transient( 'aad_tr_rest', 1, 429 === $code ? 30 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
		return 0;
	}
	$j  = json_decode( wp_remote_retrieve_body( $res ), true );
	$j  = json_decode( isset( $j['choices'][0]['message']['content'] ) ? $j['choices'][0]['message']['content'] : '', true );
	$ok = 0;
	foreach ( $rows as $i => $r ) {
		$x = is_array( $j ) && isset( $j[ $i ] ) && is_string( $j[ $i ] ) ? trim( $j[ $i ] ) : '';
		if ( '' !== $x && aad_lang_same( $r->en, $x ) ) {
			$ok += (int) $wpdb->update( $t, array( 'tr' => $x ), array( 'id' => $r->id ) );
		}
	}
	return $ok;
}

/** A translation must keep every number and every tag. */
function aad_lang_same( $a, $b ) {
	$get = function ( $s ) {
		preg_match_all( '#</?\d+>|<br>#', $s, $t );
		$s = strtr( preg_replace( '#<[^>]*>#', ' ', $s ), array_combine( preg_split( '//u', '٠١٢٣٤٥٦٧٨٩०१२३४५६७८९', -1, PREG_SPLIT_NO_EMPTY ), array_merge( range( '0', '9' ), range( '0', '9' ) ) ) );
		preg_match_all( '/\d[\d,.]*/', $s, $n );
		$n = array_map(
			function ( $v ) {
				return preg_replace( '/\D/', '', $v );
			},
			$n[0]
		);
		sort( $t[0] );
		sort( $n );
		return array( $t[0], $n );
	};
	return $get( $a ) === $get( $b ) && ! preg_match( '#<(?!/?\d+>|br>)#', $b );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'alanfal translate',
		function ( $args ) {
			if ( isset( $args[0] ) && 'status' === $args[0] ) {
				WP_CLI::log( implode( "\n", aad_lang_status() ) );
				return;
			}
			if ( isset( $args[0] ) && 'scan' === $args[0] ) {
				WP_CLI::log( aad_lang_scan( isset( $args[1] ) ? (int) $args[1] : 10 ) . ' pages read' );
				return;
			}
			aad_lang_scan();
			$n = aad_lang_work();
			if ( $n ) {
				// Pages with new texts are built again, once a day.
				if ( ! get_transient( 'aad_tr_purge' ) ) {
					set_transient( 'aad_tr_purge', 1, DAY_IN_SECONDS );
					do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- LiteSpeed Cache.
					WP_CLI::log( 'cache emptied' );
				}
				WP_CLI::log( $n . ' texts translated' );
			}
		}
	);
}

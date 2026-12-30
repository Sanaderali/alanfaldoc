<?php
/**
 * Translating a finished page: finds the texts in the HTML and swaps them. Knows nothing about WordPress.
 *
 * A text is looked up by its key. Small differences that do not change the meaning (capital letters, curly quotes, spaces)
 * give the same key. A sentence with links or bold words is one text: its tags are numbered (<1>...</1>), so the translation
 * can put them where its own word order needs them and the real links always come from the page.
 *
 * @package AlAnfalCore
 */

/** Text as it is compared: plain characters, single spaces. */
function aad_tx_norm( $t ) {
	$t = html_entity_decode( (string) $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$t = strtr(
		$t,
		array(
			"\xE2\x80\x98" => "'",
			"\xE2\x80\x99" => "'",
			"\xE2\x80\x9C" => '"',
			"\xE2\x80\x9D" => '"',
			"\xE2\x80\xA6" => '...',
			"\xE2\x80\x93" => '-',
			"\xE2\x80\x94" => '-',
			"\xC2\xA0"     => ' ',
		)
	);
	return trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
}

function aad_tx_key( $norm ) {
	return substr( md5( mb_strtolower( $norm, 'UTF-8' ) ), 0, 14 );
}

/** Sentence with tags -> array( text with numbered tags, the real opening tags by number ). */
function aad_tx_number( $html ) {
	$open = array();
	$list = array();
	$n    = 0;
	$out  = preg_replace_callback(
		'#<(/?)([a-z][a-z0-9]*)\b[^>]*>#i',
		function ( $m ) use ( &$open, &$list, &$n ) {
			$name = strtolower( $m[2] );
			if ( 'br' === $name ) {
				return '<br>';
			}
			if ( '' === $m[1] ) {
				++$n;
				$open[]     = $n;
				$list[ $n ] = array( $m[0], $name );
				return "\x03$n\x04";
			}
			$i = array_pop( $open );
			return "\x03/$i\x04";
		},
		$html
	);
	$out = aad_tx_norm( str_replace( '<br>', "\x05", $out ) );
	return array( str_replace( array( "\x03", "\x04", "\x05" ), array( '<', '>', '<br>' ), $out ), $list );
}

/** Numbered text -> HTML with the real tags of the page. */
function aad_tx_restore( $t, $list ) {
	return preg_replace_callback(
		'#<(/?)(\d+)>|<br>|[<>&]|[^<>&]+#',
		function ( $m ) use ( $list ) {
			if ( isset( $m[2] ) && '' !== $m[2] ) {
				return isset( $list[ $m[2] ] ) ? ( $m[1] ? '</' . $list[ $m[2] ][1] . '>' : $list[ $m[2] ][0] ) : '';
			}
			return '<br>' === $m[0] || strlen( $m[0] ) > 1 ? $m[0] : htmlspecialchars( $m[0], ENT_NOQUOTES, 'UTF-8' );
		},
		$t
	);
}

/** Is there anything to translate? Numbers, addresses and names of single letters are not. */
function aad_tx_words( $norm ) {
	return mb_strlen( $norm ) > 1 && preg_match( '/\p{L}{2}/u', $norm ) && ! preg_match( '#^(https?://\S+|\S+@\S+\.\S+|www\.\S+)$#i', $norm );
}

/**
 * Translate a page. $look( text ) gives the translation or null. Everything that has none is reported in $missing.
 */
function aad_tx_page( $html, $look, &$missing = array(), &$count = 0 ) {
	$safe = array();
	$hide = function ( $m ) use ( &$safe ) {
		$safe[] = $m[0];
		return "\x01" . ( count( $safe ) - 1 ) . "\x02";
	};
	$one  = function ( $raw ) use ( $look, &$missing, &$count ) {
		$t = aad_tx_norm( $raw );
		if ( ! aad_tx_words( $t ) ) {
			return null;
		}
		++$count;
		$r = $look( $t );
		if ( null === $r ) {
			$missing[ $t ] = 1;
		}
		return $r;
	};
	$html = preg_replace_callback( '#<!--.*?-->|<(script|style|svg|textarea|noscript|template|code|pre)\b[^>]*>.*?</\1>|<(\w+)\b[^>]*\btranslate="no"[^>]*>.*?</\2>#is', $hide, $html );

	// 1. Whole sentences that contain links or bold words.
	$html = preg_replace_callback(
		'#(<(p|li|h[1-6]|blockquote|td|th|dd|figcaption|span|strong|div)\b[^>]*>)((?:[^<\x01]|</?(?:a|strong|em|b|i|u|br|span|sup|sub|bdi)\b[^>]*>)*+)(</\2>)#i',
		function ( $m ) use ( $look, $one, $hide, &$missing, &$count ) {
			if ( false === strpos( $m[3], '<' ) ) {
				return $m[0];
			}
			// Tags without words of their own between them are read one by one in the next step.
			$loose = aad_tx_norm( preg_replace( '#<(a|strong|em|b|i|u|span|sup|sub|bdi)\b[^>]*>(?:(?!<\1\b).)*?</\1>|<br[^>]*>#is', ' ', $m[3] ) );
			if ( ! preg_match( '/\p{L}/u', $loose ) ) {
				return $m[0];
			}
			list( $t, $list ) = aad_tx_number( $m[3] );
			++$count;
			$r = $look( $t );
			if ( null === $r ) {
				$missing[ $t ] = 1;
				return $m[1] . $hide( array( $m[3] ) ) . $m[4];
			}
			return $m[1] . $hide( array( aad_tx_restore( $r, $list ) ) ) . $m[4];
		},
		$html
	);

	// 2. Single texts.
	$html = preg_replace_callback(
		'#(?<=[>\x02])[^<>\x01\x02]+(?=[<\x01])#',
		function ( $m ) use ( $one ) {
			$r = $one( $m[0] );
			if ( null === $r ) {
				return $m[0];
			}
			preg_match( '/^(\s*).*?(\s*)$/s', $m[0], $s );
			return $s[1] . htmlspecialchars( $r, ENT_NOQUOTES, 'UTF-8' ) . $s[2];
		},
		$html
	);

	// 3. Texts inside tags: descriptions of pictures, hints in fields, names for screen readers, page description.
	$html = preg_replace_callback(
		'#<(?:img|input|button|a|nav|ul|ol|section|div|span|textarea|label|form|meta|figure|i|optgroup)\b[^>]*>#i',
		function ( $m ) use ( $one ) {
			$meta = 0 === stripos( $m[0], '<meta' );
			if ( $meta && ! preg_match( '#(?:name|property)="(?:description|og:title|og:description|og:image:alt|twitter:title|twitter:description)"#i', $m[0] ) ) {
				return $m[0];
			}
			return preg_replace_callback(
				$meta ? '#\b(content)="([^"]+)"#i' : '#\b(placeholder|alt|aria-label|title|label)="([^"]+)"#i',
				function ( $a ) use ( $one ) {
					$r = $one( $a[2] );
					return null === $r ? $a[0] : $a[1] . '="' . htmlspecialchars( $r, ENT_QUOTES, 'UTF-8' ) . '"';
				},
				$m[0]
			);
		},
		$html
	);

	// 4. Texts the scripts use.
	$html = preg_replace_callback(
		'#\b(data-say)="([^"]+)"#',
		function ( $m ) use ( $one ) {
			$j = json_decode( html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true );
			if ( ! is_array( $j ) ) {
				return $m[0];
			}
			foreach ( $j as $k => $v ) {
				$r       = $one( $v );
				$j[ $k ] = null === $r ? $v : $r;
			}
			return $m[1] . '="' . htmlspecialchars( json_encode( $j, JSON_UNESCAPED_UNICODE ), ENT_QUOTES, 'UTF-8' ) . '"';
		},
		$html
	);

	// Hidden parts can hold other hidden parts.
	for ( $i = 0; $i < 3 && false !== strpos( $html, "\x01" ); $i++ ) {
		$html = preg_replace_callback(
			"#\x01(\\d+)\x02#",
			function ( $m ) use ( &$safe ) {
				return $safe[ (int) $m[1] ];
			},
			$html
		);
	}
	return $html;
}

<?php
/**
 * Content import: the bundled Al Anfal content, or an export file from the previous website's dashboard
 * (Dashboard > Import / Export > Export). Safe to run again: existing items are kept unless "update" is ticked.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Order matters: services and countries come before the pages that refer to them. */
function aad_import_labels() {
	return array(
		'services'  => __( 'Services', 'alanfal-core' ),
		'countries' => __( 'Countries and regions', 'alanfal-core' ),
		'landings'  => __( 'Service × Country pages', 'alanfal-core' ),
		'faqs'      => __( 'FAQs', 'alanfal-core' ),
		'posts'     => __( 'Blog posts', 'alanfal-core' ),
		'reviews'   => __( 'Reviews', 'alanfal-core' ),
	);
}

/** Rows of one kind from the bundled files or from an uploaded job file. */
function aad_import_rows( $kind, $job = '' ) {
	static $cache = array();
	$file = $job ? aad_job_file( $job ) : AAD_DIR . 'data/' . $kind . '.json';
	if ( ! isset( $cache[ $file ] ) ) {
		$cache[ $file ] = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return isset( $cache[ $file ][ $kind ] ) && is_array( $cache[ $file ][ $kind ] ) ? $cache[ $file ][ $kind ] : array();
}

function aad_job_file( $job ) {
	$dir = wp_upload_dir();
	return trailingslashit( $dir['basedir'] ) . 'aad-import-' . preg_replace( '/[^a-zA-Z0-9]/', '', $job ) . '.json';
}

/** Stored article HTML => WordPress blocks, so it opens cleanly in the block editor. */
function aad_to_blocks( $html ) {
	$html = trim( wp_kses_post( (string) $html ) );
	if ( '' === $html || ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}
	$doc = new DOMDocument();
	$old = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $old );
	$inner = function ( $n ) use ( $doc ) {
		$h = '';
		foreach ( $n->childNodes as $c ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			$h .= $doc->saveHTML( $c );
		}
		return trim( $h );
	};
	$body  = $doc->getElementsByTagName( 'body' )->item( 0 );
	$out   = array();
	$block = function ( $name, $markup, $attrs = '' ) {
		return "<!-- wp:$name" . ( $attrs ? " $attrs" : '' ) . " -->\n$markup\n<!-- /wp:$name -->";
	};
	foreach ( $body->childNodes as $n ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$tag = strtolower( $n->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( '#text' === $tag ) {
			if ( '' !== trim( $n->textContent ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				$out[] = $block( 'paragraph', '<p>' . esc_html( trim( $n->textContent ) ) . '</p>' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			}
			continue;
		}
		if ( 'p' === $tag ) {
			$out[] = $block( 'paragraph', '<p>' . $inner( $n ) . '</p>' );
		} elseif ( preg_match( '/^h([2-6])$/', $tag, $m ) ) {
			$out[] = $block( 'heading', "<$tag class=\"wp-block-heading\">" . $inner( $n ) . "</$tag>", '2' === $m[1] ? '' : '{"level":' . $m[1] . '}' );
		} elseif ( ( 'ul' === $tag || 'ol' === $tag ) && ! $n->getElementsByTagName( 'ul' )->length && ! $n->getElementsByTagName( 'ol' )->length ) {
			$items = '';
			foreach ( $n->childNodes as $li ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				if ( 'li' === strtolower( $li->nodeName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
					$items .= $block( 'list-item', '<li>' . $inner( $li ) . '</li>' );
				}
			}
			$out[] = $block( 'list', "<$tag class=\"wp-block-list\">$items</$tag>", 'ol' === $tag ? '{"ordered":true}' : '' );
		} elseif ( '#comment' !== $tag ) {
			$out[] = $block( 'html', $doc->saveHTML( $n ) );
		}
	}
	return implode( "\n\n", $out );
}

/** Older items keep their text in "intro / highlights / sections / body" instead of ready HTML. */
function aad_row_html( $r ) {
	if ( ! empty( $r['contentHtml'] ) ) {
		return $r['contentHtml'];
	}
	$list = function ( $items ) {
		return '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $items ) ) . '</li></ul>';
	};
	$h    = empty( $r['intro'] ) ? '' : '<p>' . esc_html( $r['intro'] ) . '</p>';
	$h   .= empty( $r['highlights'] ) ? '' : $list( $r['highlights'] );
	foreach ( isset( $r['sections'] ) ? $r['sections'] : array() as $s ) {
		$t  = empty( $s['minor'] ) ? 'h2' : 'h3';
		$h .= "<$t>" . esc_html( $s['heading'] ) . "</$t>";
		foreach ( isset( $s['paragraphs'] ) ? $s['paragraphs'] : array() as $p ) {
			$h .= '<p>' . esc_html( $p ) . '</p>';
		}
		$h .= empty( $s['list'] ) ? '' : $list( $s['list'] );
	}
	foreach ( isset( $r['body'] ) ? $r['body'] : array() as $p ) {
		if ( 0 === strpos( $p, '## ' ) ) {
			$h .= '<h2>' . esc_html( substr( $p, 3 ) ) . '</h2>';
		} elseif ( 0 === strpos( $p, '- ' ) ) {
			$h .= $list( array_map( function ( $l ) { return preg_replace( '/^- /', '', $l ); }, explode( "\n", $p ) ) ); // phpcs:ignore
		} else {
			$h .= '<p>' . esc_html( $p ) . '</p>';
		}
	}
	return $h;
}

/**
 * Create or update one item. $meta uses the field names from aad_fields().
 * Returns array( post ID, created | updated | kept ).
 */
function aad_upsert( $type, $slug, $post, $meta, $update ) {
	$found = get_posts(
		array(
			'post_type'   => $type,
			'name'        => $slug,
			'post_status' => array( 'publish', 'draft', 'future', 'pending', 'private' ),
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $found && ! $update ) {
		return array( $found[0], 'kept' );
	}
	$post = array_merge(
		array(
			'post_type'   => $type,
			'post_name'   => $slug,
			'post_status' => 'publish',
		),
		$post
	);
	if ( $found ) {
		$post['ID'] = $found[0];
		// An update changes the text, not the place in the list or the day it went live.
		$old                = get_post( $found[0] );
		$post['menu_order'] = $old->menu_order;
		if ( 'publish' === $old->post_status ) {
			$post['post_date']     = $old->post_date;
			$post['post_date_gmt'] = $old->post_date_gmt;
			$post['post_status']   = 'future' === $post['post_status'] ? 'publish' : $post['post_status'];
		}
	}
	$id = wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $id ) ) {
		return array( 0, 'kept' );
	}
	$fields = aad_fields( $type );
	foreach ( $meta as $k => $v ) {
		if ( isset( $fields[ $k ] ) ) {
			$v = aad_clean( $fields[ $k ], $v );
			if ( '' !== $v && array() !== $v ) {
				update_post_meta( $id, $k, wp_slash( $v ) );
			}
		}
	}
	// Ready for Yoast SEO and Rank Math, if one of them is installed later.
	foreach ( array(
		'_aad_seo_title' => array( '_yoast_wpseo_title', 'rank_math_title' ),
		'_aad_seo_desc'  => array( '_yoast_wpseo_metadesc', 'rank_math_description' ),
	) as $k => $keys ) {
		if ( ! empty( $meta[ $k ] ) ) {
			foreach ( $keys as $x ) {
				update_post_meta( $id, $x, wp_slash( sanitize_text_field( $meta[ $k ] ) ) );
			}
		}
	}
	return array( $id, $found ? 'updated' : 'created' );
}

/** Fields every kind of page shares. */
function aad_row_meta( $r ) {
	$g = function ( $k ) use ( $r ) {
		return isset( $r[ $k ] ) ? $r[ $k ] : '';
	};
	return array(
		'_aad_answer'    => $g( 'answer' ),
		'_aad_takeaways' => $g( 'takeaways' ) ? $g( 'takeaways' ) : array(),
		'_aad_table'     => $g( 'summaryTable' ) ? $g( 'summaryTable' ) : array(),
		'_aad_faqs'      => $g( 'faqs' ) ? $g( 'faqs' ) : array(),
		'_aad_sources'   => $g( 'sources' ) ? $g( 'sources' ) : array(),
		'_aad_facts'     => $g( 'facts' ) ? $g( 'facts' ) : array(),
		'_aad_author'    => $g( 'author' ),
		'_aad_headline'  => $g( 'headline' ),
		'_aad_featured'  => ! empty( $r['featured'] ),
		'_aad_seo_title' => isset( $r['seo']['title'] ) ? $r['seo']['title'] : '',
		'_aad_seo_desc'  => isset( $r['seo']['description'] ) ? $r['seo']['description'] : '',
		'_aad_noindex'   => ! empty( $r['seo']['noindex'] ),
	);
}

function aad_row_status( $r ) {
	return isset( $r['status'] ) && 'published' !== $r['status'] ? 'draft' : 'publish';
}

/** Dates in the old website are UTC or carry an offset; WordPress stores local time. */
function aad_row_date( $iso ) {
	try {
		$d = new DateTimeImmutable( $iso, new DateTimeZone( 'UTC' ) );
	} catch ( Exception $e ) {
		return array();
	}
	return array(
		'post_date'     => $d->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' ),
		'post_date_gmt' => $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
	);
}

/** Copy a picture of the old website into the media library and use it as the featured image. */
function aad_row_image( $post_id, $r, $site ) {
	$src = isset( $r['image'] ) ? (string) $r['image'] : '';
	if ( ! $src || ! $post_id || has_post_thumbnail( $post_id ) ) {
		return;
	}
	if ( '/' === $src[0] ) {
		$src = untrailingslashit( $site ? $site : 'https://alanfaldoc.com' ) . $src;
	}
	if ( ! wp_http_validate_url( $src ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$path  = (string) wp_parse_url( $src, PHP_URL_PATH );
	$local = ABSPATH . ltrim( $path, '/' );
	if ( 0 === strpos( $path, '/uploads/' ) && false === strpos( $path, '..' ) && is_file( $local ) ) {
		$tmp = wp_tempnam( basename( $path ) );
		copy( $local, $tmp );
		$img = media_handle_sideload(
			array(
				'name'     => basename( $path ),
				'tmp_name' => $tmp,
			),
			$post_id
		);
		if ( ! is_wp_error( $img ) ) {
			update_post_meta( $img, '_wp_attachment_image_alt', isset( $r['imageAlt'] ) ? sanitize_text_field( $r['imageAlt'] ) : '' );
			set_post_thumbnail( $post_id, $img );
			return;
		}
	}
	$img = media_sideload_image( esc_url_raw( $src ), $post_id, isset( $r['imageAlt'] ) ? sanitize_text_field( $r['imageAlt'] ) : null, 'id' );
	if ( ! is_wp_error( $img ) ) {
		set_post_thumbnail( $post_id, $img );
	}
}

function aad_flag_code( $r ) {
	if ( ! empty( $r['flagImage'] ) && preg_match( '#/flags/([a-z]{2})\.svg$#', $r['flagImage'], $m ) ) {
		return $m[1];
	}
	$code = '';
	// A flag emoji is two "regional indicator" letters.
	if ( ! empty( $r['flag'] ) && preg_match_all( '/\xF0\x9F\x87([\xA6-\xBF])/', $r['flag'], $m ) ) {
		foreach ( $m[1] as $ch ) {
			$code .= chr( ord( $ch ) - 0xA6 + 97 );
		}
	}
	return $code;
}

/** Service groups used by the filter on the home page. New services can be put in any group later. */
function aad_default_group( $slug ) {
	$map = array(
		'Business Setup'          => array( 'company-formation', 'trade-license', 'det-services', 'virtual-office-ejari-registration', 'bank-account-opening', 'moa-drafting-amendments', 'business-consulting' ),
		'Government Approvals'    => array( 'pro-services', 'document-clearing', 'dubai-municipality-approvals', 'official-government-approvals-clearances', 'amer-tasheel-tadbeer-services' ),
		'Visas & Residency'       => array( 'visa-processing', 'family-visit-visa-documentation', 'emirates-id-medical-fitness', 'corporate-medical-insurance-processing', 'business-immigration' ),
		'Documents & Attestation' => array( 'notary-public-legal-attestations', 'online-poa-drafting-attestation', 'legal-typing-form-drafting', 'legal-translation' ),
	);
	foreach ( $map as $g => $slugs ) {
		if ( in_array( $slug, $slugs, true ) ) {
			return $g;
		}
	}
	return '';
}

/** Import one row. Returns created | updated | kept. */
function aad_import_row( $kind, $r, $i, $update, $site = '' ) {
	$slug = isset( $r['slug'] ) ? sanitize_title( str_replace( '/', '-', $r['slug'] ) ) : '';
	$meta = aad_row_meta( $r );
	$post = array(
		'post_title'   => sanitize_text_field( isset( $r['title'] ) ? $r['title'] : ( isset( $r['name'] ) ? $r['name'] : '' ) ),
		'post_excerpt' => sanitize_textarea_field( isset( $r['summary'] ) ? $r['summary'] : ( isset( $r['excerpt'] ) ? $r['excerpt'] : '' ) ),
		'post_status'  => aad_row_status( $r ),
		'menu_order'   => $i + 1,
	);
	if ( isset( $r['status'] ) && 'trash' === $r['status'] ) {
		return 'kept';
	}
	if ( 'publish' === $post['post_status'] && ! empty( $r['publishAt'] ) && strtotime( $r['publishAt'] ) > time() ) {
		$post                = array_merge( $post, aad_row_date( $r['publishAt'] ) );
		$post['post_status'] = 'future';
	}
	switch ( $kind ) {
		case 'services':
			$post['post_content']  = aad_to_blocks( aad_row_html( $r ) );
			$meta['_aad_icon']     = isset( $r['icon'] ) ? preg_replace( '/^.*fa-/', '', $r['icon'] ) : '';
			$meta['_aad_related']  = isset( $r['relatedSlugs'] ) ? $r['relatedSlugs'] : array();
			list( $id, $did )      = aad_upsert( 'aad_service', $slug, $post, $meta, $update );
			$group                 = aad_default_group( $slug );
			if ( 'created' === $did && $group ) {
				wp_set_object_terms( $id, $group, 'aad_service_group' );
			}
			break;

		case 'countries':
			$post['post_content']  = aad_to_blocks( aad_row_html( $r ) );
			$meta['_aad_flag']     = aad_flag_code( $r );
			$meta['_aad_tagline']  = isset( $r['tagline'] ) ? $r['tagline'] : '';
			$meta['_aad_services'] = isset( $r['serviceSlugs'] ) ? $r['serviceSlugs'] : array();
			$meta['_aad_stats']    = isset( $r['stats'] ) ? $r['stats'] : array();
			$meta['_aad_states']   = array();
			foreach ( isset( $r['regions'] ) ? $r['regions'] : array() as $n => $g ) {
				if ( empty( $g['contentHtml'] ) ) {
					$meta['_aad_states'][] = $g;
					continue;
				}
				$gm                 = aad_row_meta( $g );
				$gm['_aad_country'] = $slug;
				$gm['_aad_cities']  = isset( $g['cities'] ) ? $g['cities'] : '';
				aad_upsert(
					'aad_region',
					$slug . '-' . sanitize_title( ! empty( $g['slug'] ) ? $g['slug'] : $g['name'] ),
					array(
						'post_title'   => sanitize_text_field( $g['name'] ),
						'post_excerpt' => sanitize_textarea_field( isset( $g['summary'] ) ? $g['summary'] : '' ),
						'post_content' => aad_to_blocks( $g['contentHtml'] ),
						'post_status'  => isset( $g['page'] ) && 'published' === $g['page'] ? 'publish' : 'draft',
					),
					$gm,
					$update
				);
			}
			list( $id, $did ) = aad_upsert( 'aad_country', $slug, $post, $meta, $update );
			break;

		case 'landings':
			$post['post_content'] = aad_to_blocks( aad_row_html( $r ) );
			$meta['_aad_service'] = $r['service'];
			$meta['_aad_country'] = $r['country'];
			list( $id, $did )     = aad_upsert( 'aad_landing', sanitize_title( $r['service'] . '-' . $r['country'] ), $post, $meta, $update );
			break;

		case 'posts':
			$post['post_content'] = aad_to_blocks( aad_row_html( $r ) );
			$date                 = ! empty( $r['publishAt'] ) ? $r['publishAt'] : ( isset( $r['date'] ) ? $r['date'] : '' );
			$post                 = array_merge( $post, $date ? aad_row_date( $date ) : array() );
			if ( 'publish' === $post['post_status'] && isset( $post['post_date_gmt'] ) && strtotime( $post['post_date_gmt'] . ' UTC' ) > time() ) {
				$post['post_status'] = 'future';
			}
			list( $id, $did ) = aad_upsert( 'post', $slug, $post, $meta, $update );
			if ( $id && 'kept' !== $did ) {
				if ( ! empty( $r['category'] ) ) {
					$t = term_exists( $r['category'], 'category' );
					$t = $t ? $t : wp_insert_term( $r['category'], 'category' );
					if ( ! is_wp_error( $t ) ) {
						wp_set_post_categories( $id, array( (int) $t['term_id'] ) );
					}
				}
				wp_set_post_tags( $id, isset( $r['tags'] ) ? $r['tags'] : array() );
			}
			break;

		case 'faqs':
			$did = 'kept';
			$id  = 0;
			foreach ( isset( $r['faqs'] ) ? $r['faqs'] : array() as $n => $f ) {
				list( $id, $one ) = aad_upsert(
					'aad_faq',
					substr( sanitize_title( $f['question'] ), 0, 150 ),
					array(
						'post_title'   => sanitize_text_field( $f['question'] ),
						'post_content' => sanitize_textarea_field( $f['answer'] ),
						'menu_order'   => $n + 1,
						'post_status'  => aad_row_status( $r ),
					),
					array(),
					$update
				);
				if ( 'created' === $one ) {
					wp_set_object_terms( $id, $r['title'], 'aad_faq_group' );
				}
				$did = 'kept' === $one ? $did : $one;
			}
			return $did;

		case 'reviews':
			$post['post_title']   = sanitize_text_field( $r['name'] );
			$post['post_content'] = sanitize_textarea_field( $r['text'] );
			list( $id, $did )     = aad_upsert(
				'aad_review',
				sanitize_title( $r['name'] . '-' . substr( md5( $r['text'] ), 0, 6 ) ),
				$post,
				array(
					'_aad_role'   => isset( $r['role'] ) ? $r['role'] : '',
					'_aad_rating' => isset( $r['rating'] ) ? $r['rating'] : 5,
				),
				$update
			);
			break;

		default:
			return 'kept';
	}
	if ( 'kept' !== $did ) {
		aad_row_image( $id, $r, $site );
	}
	return $did;
}

/** The fixed pages with their sections. */
function aad_pages() {
	return array(
		'home'      => array(
			'Home',
			'Al Anfal Doc - Document Clearing & Business Setup in Dubai',
			'Dubai company formation, trade licence renewal, government approvals, document attestation and visa application support for business owners, investors and expatriates.',
			array(
				array( 'hero' ),
				array( 'cards' ),
				array( 'events' ),
				array( 'services_tabs' ),
				array( 'story' ),
				array( 'process' ),
				array( 'countries' ),
				array( 'features' ),
				array( 'duo' ),
				array( 'posts' ),
				array( 'reviews' ),
				array( 'faqs', array( 'bg' => 'cream' ) ),
				array( 'form', array( 'mode' => 'quick', 'contact' => '', 'bg' => 'white' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'connect' ),
			),
		),
		'services'  => array(
			'Services',
			'Dubai PRO, Visa & Business Setup Services | Al Anfal Doc',
			'Company formation, trade licences, PRO services, visa application support, attestation and document clearing in Dubai. See what we handle and get a free quote.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'What we do', 'title' => 'Our Services', 'text' => 'Everything you need to set up, run and grow your business in the UAE.', 'btn1' => 'Get a Free Quote', 'btn1_url' => '/contact/', 'icon' => 'landmark' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'cards', array( 'title' => 'Who is it for?', 'bg' => 'cream' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'services', array( 'eyebrow' => '', 'grouped' => 'yes' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'process' ),
				array( 'connect' ),
			),
		),
		'countries' => array(
			'Countries',
			'Setting Up in Dubai: Guides by Country | Al Anfal Doc',
			'Explore the countries we support with company setup, visas and document services.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'Country guides', 'title' => "Setting Up in Dubai:\nGuides by Country", 'text' => 'Choose your country to see how company setup, document attestation and residence support work for investors coming to Dubai: documents, currency, tax points and the services you are likely to need.', 'icon' => 'earth-americas' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'countries', array( 'title' => 'Choose your country', 'text' => '', 'layout' => 'grid', 'bg' => 'white' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'connect' ),
			),
		),
		'events'    => array(
			'Events',
			'Events and Information Sessions in Dubai | Al Anfal Doc',
			'Upcoming events and information sessions from Al Anfal Doc about company setup, licences, visas and documents in Dubai.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'Meet our team', 'title' => 'Upcoming Events', 'text' => 'Information sessions about company setup, licences, visas and documents in Dubai.', 'icon' => 'calendar-days' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'events', array( 'title' => "What's coming next", 'text' => '', 'count' => 0, 'calendar' => 'yes', 'link' => '', 'empty' => 'No dates are open right now. Tell us the topic you are interested in and we will contact you when a session is planned.' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'events', array( 'title' => 'Past events', 'text' => '', 'count' => 6, 'when' => 'past', 'btn' => '', 'link' => '', 'bg' => 'cream' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'connect' ),
			),
		),
		'about'     => array(
			'About Us',
			'About Us: Dubai PRO & Document Clearing Team',
			'Learn about Al Anfal Doc: a Dubai team for company formation, licence renewals, government approvals, attestation and visa application support.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'About Al Anfal Doc', 'title' => "Dubai Paperwork,\nHandled End to End", 'text' => 'Al Anfal Doc (Al Anfal Documents Clearing Services LLC) helps business owners, investors and expatriates with company formation, licence renewals, government approvals, notary and attestation, Ejari, insurance, Emirates ID and residence file support in Dubai.', 'btn1' => 'Contact us', 'btn1_url' => '/contact/', 'image' => array( 'url' => AAD_URL . 'assets/img/hero-team.webp' ), 'image_alt' => 'The Al Anfal Doc team' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'stats' ),
				array(
					'features',
					array(
						'eyebrow' => '',
						'title'   => 'Why clients choose us',
						'text'    => 'The principles behind every file we handle.',
						'btn'     => '',
						'columns' => '4',
						'bg'      => 'white',
						'items'   => array(
							array( 'icon' => 'bullseye', 'label' => 'Accuracy', 'text' => 'Every document is checked before submission so applications are right the first time.' ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
							array( 'icon' => 'bolt', 'label' => 'Speed', 'text' => "We know each authority's forms, portals and order of steps, so files are prepared and submitted correctly the first time." ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
							array( 'icon' => 'handshake', 'label' => 'Transparency', 'text' => 'Government fees are shown separately from our fee, and you get a clear status at every step.' ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
							array( 'icon' => 'lock', 'label' => 'Confidentiality', 'text' => 'Your personal and business documents are handled with strict care.' ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
						),
					),
				),
				array( 'process' ),
				array( 'services_tabs', array( 'title' => 'What we do', 'text' => 'We prepare each file, submit it in the right order and follow it until the authority has decided. Our visa services are document preparation, processing and application support: the UAE authorities make every decision.' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'connect' ),
			),
		),
		'faqs'      => array(
			'FAQs',
			'FAQs: Dubai Company Setup, Visas & Attestation',
			'Answers to common questions about company formation, visas, document attestation and our process in Dubai & the UAE.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'Help', 'title' => 'Frequently Asked Questions', 'text' => 'Straight answers about company formation, visas, attestation and how we work.', 'btn1' => 'Ask your question', 'btn1_url' => '/contact/', 'icon' => 'comments' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'faqs', array( 'title' => 'General questions', 'text' => '', 'source' => 'all' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'faqs', array( 'title' => 'Questions by service', 'text' => '', 'source' => 'services', 'bg' => 'cream' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'connect' ),
			),
		),
		'contact'   => array(
			'Contact Us',
			'Contact Us: Free Quote for Dubai Business Setup',
			'Message us on WhatsApp, call or send a request for a free consultation on company formation, visas, attestation and document services in Dubai.',
			array(
				array( 'page_hero', array( 'eyebrow' => 'Contact', 'title' => "Have Questions?\nGet in Touch", 'text' => 'Tell us what you need help with and our team will reply by email or phone as soon as possible. You can also message us on WhatsApp or call during office hours.', 'btn1' => 'Chat on WhatsApp', 'btn1_url' => 'whatsapp', 'icon' => 'headset' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'form' ),
				array( 'faqs' ),
			),
		),
		'sitemap'   => array(
			'Sitemap',
			'Sitemap | Al Anfal Doc',
			'Every page on our website in one place: services, countries, articles and company information.',
			array(
				array( 'page_hero', array( 'title' => 'Sitemap', 'text' => 'Every page on our website in one place.', 'icon' => 'list-check' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				array( 'sitemap' ),
			),
		),
		'blog'      => array(
			'Blog',
			'Dubai Business Setup, Visa & Attestation Guides',
			'Practical guides on Dubai company setup, trade licences, Ejari, document attestation and visa paperwork, written for investors and business owners.',
			array(),
		),
	);
}

/** Pages, menus, logo and site settings. */
function aad_import_setup( $update ) {
	$did = array(
		'created' => 0,
		'updated' => 0,
		'kept'    => 0,
	);
	foreach ( array(
		'timezone_string' => 'Asia/Dubai',
		'date_format'     => 'j F Y',
		'time_format'     => 'g:i A',
		'posts_per_page'  => 10,
	) as $k => $v ) {
		update_option( $k, $v );
	}
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/blog/%postname%/' );
	$wp_rewrite->set_category_base( 'blog/category' );
	$wp_rewrite->set_tag_base( 'blog/tag' );
	if ( ! get_option( 'aad_setup_done' ) ) {
		update_option( 'blogname', 'Al Anfal Doc' );
		update_option( 'blogdescription', 'Document Clearing & Business Setup in Dubai' );
		foreach ( array(
			'hello-world' => 'post',
			'sample-page' => 'page',
		) as $slug => $type ) {
			$p = get_page_by_path( $slug, OBJECT, $type );
			if ( $p && $p->ID <= 2 ) {
				wp_trash_post( $p->ID );
			}
		}
	}

	$ids = array();
	foreach ( aad_pages() as $slug => $p ) {
		$els = array();
		$txt = '';
		foreach ( $p[3] as $s ) {
			$els[] = aad_el( $s[0], isset( $s[1] ) ? $s[1] : array() );
		}
		list( $id, $one ) = aad_upsert(
			'page',
			$slug,
			array(
				'post_title'   => $p[0],
				'post_content' => $txt,
				'post_excerpt' => $p[2],
			),
			array(
				'_aad_seo_title' => $p[1],
				'_aad_seo_desc'  => $p[2],
			),
			$update
		);
		$ids[ $slug ]     = $id;
		++$did[ $one ];
		if ( $id && 'kept' !== $one && $els ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $els ) ) );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-page' );
			update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
		}
	}
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home'] );
	update_option( 'page_for_posts', $ids['blog'] );

	$loc  = (array) get_theme_mod( 'nav_menu_locations', array() );
	$item = function ( $menu, $title, $page, $parent = 0 ) {
		return wp_update_nav_menu_item(
			$menu,
			0,
			array(
				'menu-item-title'     => $title,
				'menu-item-object-id' => $page,
				'menu-item-object'    => get_post_type( $page ),
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent,
			)
		);
	};
	$menu = function ( $name, $place ) use ( &$loc ) {
		if ( ! empty( $loc[ $place ] ) && wp_get_nav_menu_object( $loc[ $place ] ) ) {
			return 0;
		}
		$old = wp_get_nav_menu_object( $name );
		if ( $old ) {
			$loc[ $place ] = $old->term_id;
			return 0;
		}
		$id = wp_create_nav_menu( $name );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$loc[ $place ] = $id;
		return $id;
	};
	$top  = array_slice( aad_featured( 'aad_service', 7 ), 0, 7 );
	$m    = $menu( 'Main menu', 'primary' );
	if ( $m ) {
		$item( $m, 'Home', $ids['home'] );
		$sv = $item( $m, 'Services', $ids['services'] );
		foreach ( $top as $s ) {
			$item( $m, html_entity_decode( $s->post_title, ENT_QUOTES, 'UTF-8' ), $s->ID, $sv );
		}
		$item( $m, 'All services', $ids['services'], $sv );
		$item( $m, 'Countries', $ids['countries'] );
		$item( $m, 'Events', $ids['events'] );
		$item( $m, 'Blog', $ids['blog'] );
		$item( $m, 'About', $ids['about'] );
		$item( $m, 'Contact', $ids['contact'] );
		aad_menu_countries( $m );
	}
	$m = $menu( 'Useful Links', 'footer' );
	if ( $m ) {
		foreach ( array(
			'about'     => 'About Us',
			'services'  => 'Our Services',
			'countries' => 'Countries',
			'events'    => 'Events',
			'blog'      => 'Blog',
			'faqs'      => 'FAQs',
			'contact'   => 'Contact Us',
			'sitemap'   => 'Sitemap',
		) as $k => $title ) {
			$item( $m, $title, $ids[ $k ] );
		}
	}
	$m = $menu( 'Services', 'footer-services' );
	if ( $m ) {
		foreach ( $top as $s ) {
			$item( $m, html_entity_decode( $s->post_title, ENT_QUOTES, 'UTF-8' ), $s->ID );
		}
	}
	set_theme_mod( 'nav_menu_locations', $loc );

	foreach ( array(
		'custom_logo' => 'logo.webp',
		'site_icon'   => 'icon.png',
	) as $what => $file ) {
		if ( 'site_icon' === $what ? get_option( 'site_icon' ) : get_theme_mod( 'custom_logo' ) ) {
			continue;
		}
		$up = wp_upload_bits( 'al-anfal-' . $file, null, file_get_contents( AAD_DIR . 'assets/img/' . $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( empty( $up['error'] ) ) {
			$type = wp_check_filetype( $up['file'] );
			$att  = wp_insert_attachment(
				array(
					'post_title'     => 'Al Anfal Doc',
					'post_mime_type' => $type['type'],
					'post_status'    => 'inherit',
				),
				$up['file']
			);
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
			update_post_meta( $att, '_wp_attachment_image_alt', 'Al Anfal Doc' );
			if ( 'site_icon' === $what ) {
				update_option( 'site_icon', $att );
			} else {
				set_theme_mod( 'custom_logo', $att );
			}
		}
	}
	aad_elementor_setup();
	update_option( 'aad_setup_done', 1 );
	aad_register_types();
	aad_rewrite_rules();
	flush_rewrite_rules();
	return $did;
}

/** SEO texts of the fixed pages from an export file. */
function aad_import_page_seo( $rows ) {
	foreach ( $rows as $r ) {
		$p = isset( $r['key'] ) ? get_page_by_path( sanitize_title( $r['key'] ) ) : null;
		if ( $p ) {
			if ( ! empty( $r['seo']['title'] ) ) {
				update_post_meta( $p->ID, '_aad_seo_title', wp_slash( sanitize_text_field( $r['seo']['title'] ) ) );
			}
			if ( ! empty( $r['seo']['description'] ) ) {
				update_post_meta( $p->ID, '_aad_seo_desc', wp_slash( sanitize_textarea_field( $r['seo']['description'] ) ) );
			}
		}
	}
}

/** Work through one kind for a few seconds. Returns counts, how many were done and where to go on (null = finished). */
function aad_import_step( $kind, $offset, $update, $job = '', $seconds = 8 ) {
	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	$res = array(
		'created' => 0,
		'updated' => 0,
		'kept'    => 0,
		'done'    => 0,
		'next'    => null,
	);
	if ( 'setup' === $kind ) {
		$res         = array_merge( $res, aad_import_setup( $update ) );
		$res['done'] = 1;
		if ( $job ) {
			aad_import_page_seo( aad_import_rows( 'pages', $job ) );
			wp_delete_file( aad_job_file( $job ) );
		}
		return $res;
	}
	$rows = aad_import_rows( $kind, $job );
	$site = '';
	if ( $job ) {
		$raw  = json_decode( file_get_contents( aad_job_file( $job ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$site = isset( $raw['site'] ) ? esc_url_raw( $raw['site'] ) : '';
		unset( $raw );
	}
	$start = microtime( true );
	add_filter( 'wp_revisions_to_keep', '__return_zero' );
	wp_defer_term_counting( true );
	$total = count( $rows );
	for ( $i = $offset; $i < $total && microtime( true ) - $start < $seconds; $i++ ) {
		++$res[ aad_import_row( $kind, $rows[ $i ], $i, $update, $site ) ];
		++$res['done'];
	}
	wp_defer_term_counting( false );
	$res['next'] = $i < $total ? $i : null;
	return $res;
}

function aad_import_guard() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'aad_import', 'nonce', false ) ) {
		wp_send_json_error( __( 'Please reload the page and try again.', 'alanfal-core' ), 403 );
	}
}

add_action(
	'wp_ajax_aad_import_start',
	function () {
		aad_import_guard();
		$job = '';
		foreach ( (array) glob( aad_job_file( '' ) ? str_replace( '.json', '*.json', aad_job_file( '' ) ) : '' ) as $left ) {
			wp_delete_file( $left ); // Left over from an import that was interrupted.
		}
		if ( ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security
			$data = json_decode( file_get_contents( $_FILES['file']['tmp_name'] ), true ); // phpcs:ignore WordPress.Security, WordPress.WP.AlternativeFunctions
			if ( ! is_array( $data ) || ! array_intersect_key( $data, aad_import_labels() ) ) {
				wp_send_json_error( __( 'This file has no content that can be imported. Use the export from your old dashboard (Import / Export > Export).', 'alanfal-core' ) );
			}
			$job = wp_generate_password( 32, false );
			if ( false === file_put_contents( aad_job_file( $job ), wp_json_encode( $data ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				wp_send_json_error( __( 'The uploads folder is not writable.', 'alanfal-core' ) );
			}
		} elseif ( ! empty( $_FILES['file']['name'] ) ) {
			wp_send_json_error( __( 'The file could not be uploaded. It may be larger than the upload limit of your hosting.', 'alanfal-core' ) );
		}
		$tasks = array();
		$total = 0;
		foreach ( aad_import_labels() as $k => $l ) {
			$n = count( aad_import_rows( $k, $job ) );
			if ( $n ) {
				$tasks[] = array(
					'key'   => $k,
					'label' => $l,
					'count' => $n,
				);
				$total  += $n;
			}
		}
		$tasks[] = array(
			'key'   => 'setup',
			'label' => __( 'Pages, menus and settings', 'alanfal-core' ),
			'count' => 1,
		);
		wp_send_json_success(
			array(
				'job'   => $job,
				'tasks' => $tasks,
				'total' => $total + 1,
				'home'  => home_url( '/' ),
			)
		);
	}
);

add_action(
	'wp_ajax_aad_import_step',
	function () {
		aad_import_guard();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in aad_import_guard().
		$kind = isset( $_POST['task'] ) ? sanitize_key( $_POST['task'] ) : '';
		if ( 'setup' !== $kind && ! isset( aad_import_labels()[ $kind ] ) ) {
			wp_send_json_error( 'task' );
		}
		wp_send_json_success( aad_import_step( $kind, absint( isset( $_POST['offset'] ) ? $_POST['offset'] : 0 ), ! empty( $_POST['update'] ), sanitize_text_field( wp_unslash( isset( $_POST['job'] ) ? $_POST['job'] : '' ) ) ) );
		// phpcs:enable
	}
);

function aad_import_page() {
	echo '<div class="wrap"><h1>' . esc_html__( 'Import content', 'alanfal-core' ) . '</h1>';
	if ( ! did_action( 'elementor/loaded' ) ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Elementor is not active yet. The website works without it, but install and activate the free Elementor plugin first if you want to edit the pages visually.', 'alanfal-core' ) . ' <a href="' . esc_url( admin_url( 'plugin-install.php?s=elementor&tab=search&type=term' ) ) . '">' . esc_html__( 'Install Elementor', 'alanfal-core' ) . '</a></p></div>';
	}
	echo '<form id="aad-import" class="aad-card" enctype="multipart/form-data"><h2>' . esc_html__( 'Fill the website', 'alanfal-core' ) . '</h2>';
	echo '<p>' . esc_html__( 'Creates all services, countries, service × country pages, regions, FAQs and blog posts, the fixed pages, the menus and the logo. It also sets the web addresses, so they stay the same as on the previous website.', 'alanfal-core' ) . '</p>';
	echo '<p><label><strong>' . esc_html__( 'Optional: your own export file', 'alanfal-core' ) . '</strong><br><input type="file" name="file" accept=".json,application/json"></label><br><span class="description">' . esc_html__( 'Old dashboard > Import / Export > Export. It carries your latest edits, reviews and pictures. Without a file the built-in content is used.', 'alanfal-core' ) . '</span></p>';
	echo '<p><label><input type="checkbox" name="update" value="1"> ' . esc_html__( 'Overwrite items that already exist (your changes in WordPress to those items are replaced)', 'alanfal-core' ) . '</label></p>';
	echo '<p><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Start import', 'alanfal-core' ) . '</button></p><div class="aad-bar" hidden><i></i></div><p class="aad-msg" role="status"></p></form></div>';
}

/** Puts every published country under "Countries" in a menu. Links that are already there stay as they are. */
function aad_menu_countries( $menu ) {
	$parent = null;
	$have   = array();
	$items  = (array) wp_get_nav_menu_items( $menu );
	$page   = get_page_by_path( 'countries' );
	foreach ( $items as $it ) {
		if ( ! $parent && $page && (int) $it->object_id === $page->ID && 'page' === $it->object && ! $it->menu_item_parent ) {
			$parent = $it;
		}
	}
	if ( ! $parent ) {
		return 0;
	}
	foreach ( $items as $it ) {
		if ( (int) $it->menu_item_parent === $parent->ID ) {
			$have[] = (int) $it->object_id;
		}
	}
	$add = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'aad_country',
			'numberposts' => -1,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	) as $c ) {
		if ( ! in_array( $c->ID, $have, true ) ) {
			$add[] = array( html_entity_decode( $c->post_title, ENT_QUOTES, 'UTF-8' ), $c->ID, 'aad_country' );
		}
	}
	if ( $add && ! in_array( $page->ID, $have, true ) ) {
		$add[] = array( 'All countries', $page->ID, 'page' );
	}
	// Make room directly below "Countries", so the order is also right in Appearance > Menus.
	$pos = $parent->menu_order + count( $have );
	foreach ( $items as $it ) {
		if ( $add && $it->menu_order > $pos ) {
			wp_update_post(
				array(
					'ID'         => $it->ID,
					'menu_order' => $it->menu_order + count( $add ),
				)
			);
		}
	}
	foreach ( $add as $n => $row ) {
		wp_update_nav_menu_item(
			$menu,
			0,
			array(
				'menu-item-title'     => $row[0],
				'menu-item-object-id' => $row[1],
				'menu-item-object'    => $row[2],
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent->ID,
				'menu-item-position'  => $pos + $n + 1,
			)
		);
	}
	return count( $add );
}

/** Contact links and verification codes kept in the old dashboard. */
function aad_import_options( $dir ) {
	$read = function ( $name ) use ( $dir ) {
		$d = is_readable( "$dir/$name.json" ) ? json_decode( file_get_contents( "$dir/$name.json" ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_array( $d ) ? $d : array();
	};
	$opts = (array) get_option( 'aad_settings', array() );
	foreach ( $read( 'social' ) as $s ) {
		$k = strtolower( isset( $s['platform'] ) ? $s['platform'] : '' );
		$k = 0 === strpos( $k, 'x' ) || 'twitter' === $k ? 'x' : $k;
		if ( ! empty( $s['active'] ) && ! empty( $s['url'] ) && in_array( $k, array( 'facebook', 'instagram', 'linkedin', 'x', 'youtube', 'tiktok' ), true ) ) {
			$opts[ $k ] = esc_url_raw( $s['url'] );
		}
	}
	foreach ( $read( 'whatsapp' ) as $w ) {
		if ( ! empty( $w['active'] ) && ! empty( $w['number'] ) ) {
			$opts['whatsapp'] = preg_replace( '/\D/', '', $w['number'] );
			if ( ! empty( $w['message'] ) ) {
				$opts['wa_message'] = sanitize_text_field( $w['message'] );
			}
			break;
		}
	}
	foreach ( $read( 'settings' ) as $s ) {
		foreach ( array(
			'googleVerification' => 'google_code',
			'bingVerification'   => 'bing_code',
		) as $from => $to ) {
			if ( ! empty( $s[ $from ] ) ) {
				$opts[ $to ] = sanitize_text_field( $s[ $from ] );
			}
		}
	}
	update_option( 'aad_settings', $opts );
}

/** Terminal: wp alanfal import [--file=export.json | --dir=/path/to/old/content] [--update] */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'alanfal menu-countries',
		function () {
			$loc = (array) get_theme_mod( 'nav_menu_locations', array() );
			WP_CLI::success( sprintf( '%d links added under Countries.', empty( $loc['primary'] ) ? 0 : aad_menu_countries( $loc['primary'] ) ) );
		}
	);
	WP_CLI::add_command(
		'alanfal import',
		function ( $args, $flags ) {
			$job = '';
			if ( ! empty( $flags['dir'] ) ) {
				// The data folder of the previous website: the same lists as in an export file, one file each.
				$dir  = untrailingslashit( $flags['dir'] );
				$pack = array( 'site' => home_url() );
				foreach ( array_merge( array_keys( aad_import_labels() ), array( 'pages' ) ) as $k ) {
					$rows       = is_readable( "$dir/$k.json" ) ? json_decode( file_get_contents( "$dir/$k.json" ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
					$pack[ $k ] = is_array( $rows ) && $rows ? $rows : ( 'pages' === $k ? array() : aad_import_rows( $k ) );
					WP_CLI::log( sprintf( '%-10s %d %s', $k, count( $pack[ $k ] ), is_array( $rows ) && $rows ? 'from the old website' : 'built-in' ) );
				}
				$job = wp_generate_password( 32, false );
				file_put_contents( aad_job_file( $job ), wp_json_encode( $pack ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				aad_import_options( $dir );
			} elseif ( ! empty( $flags['file'] ) ) {
				$job = wp_generate_password( 32, false );
				if ( ! copy( $flags['file'], aad_job_file( $job ) ) ) {
					WP_CLI::error( 'Cannot read the file.' );
				}
			}
			foreach ( array_merge( array_keys( aad_import_labels() ), array( 'setup' ) ) as $k ) {
				$r = aad_import_step( $k, 0, ! empty( $flags['update'] ), $job, 3600 );
				WP_CLI::log( sprintf( '%-10s created %d, updated %d, kept %d', $k, $r['created'], $r['updated'], $r['kept'] ) );
			}
			WP_CLI::success( 'Import finished.' );
		}
	);
}

<?php
/**
 * Search engines: titles, descriptions, social tags, structured data, llms.txt.
 * Steps back when Yoast SEO, Rank Math or another SEO plugin is active (structured data for FAQs, services and events stays).
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

function aad_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

function aad_seo_title() {
	if ( is_singular() ) {
		return get_post_meta( get_queried_object_id(), '_aad_seo_title', true );
	}
	$t = '';
	if ( is_home() ) {
		$t = get_post_meta( get_queried_object_id(), '_aad_seo_title', true );
		$t = $t ? $t : __( 'Dubai Business Setup & Visa Guides', 'alanfal-core' );
	} elseif ( is_category() || is_tag() ) {
		$n = html_entity_decode( single_term_title( '', false ), ENT_QUOTES, 'UTF-8' );
		/* translators: %s: topic. */
		$t = sprintf( false === stripos( $n, 'dubai' ) ? __( '%s in Dubai: Guides & Articles', 'alanfal-core' ) : __( '%s: Guides & Articles', 'alanfal-core' ), $n );
	}
	if ( $t && is_paged() ) {
		/* translators: %d: page number. */
		$t .= ' - ' . sprintf( __( 'Page %d', 'alanfal-core' ), (int) get_query_var( 'paged' ) );
	}
	// Longer titles are cut in the results, so the name is only added where it fits.
	$own = ' | ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	return $t && false === strpos( $t, '|' ) && mb_strlen( $t . $own ) <= 60 ? $t . $own : $t;
}

/** Cut a description at the end of a word. */
function aad_seo_cut( $d, $max = 158 ) {
	$d = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $d ) ) );
	if ( mb_strlen( $d ) <= $max ) {
		return $d;
	}
	return rtrim( preg_replace( '/\s+\S*$/u', '', mb_substr( $d, 0, $max - 2 ) ), ' ,;:-' ) . '...';
}

/** Description with the page number, so that page 2 of a list does not repeat page 1. */
function aad_seo_desc() {
	$d = aad_seo_desc_text();
	if ( $d && is_paged() && ! is_singular() ) {
		/* translators: 1: page number, 2: description. */
		$d = aad_seo_cut( sprintf( __( 'Page %1$d: %2$s', 'alanfal-core' ), (int) get_query_var( 'paged' ), $d ) );
	}
	return $d;
}

function aad_seo_desc_text() {
	if ( is_singular() || is_home() ) {
		$id = get_queried_object_id();
		$d  = get_post_meta( $id, '_aad_seo_desc', true );
		if ( ! $d && $id && 'aad_event' !== get_post_type( $id ) ) {
			$d = get_post_meta( $id, '_aad_answer', true );
		}
		if ( ! $d && $id && has_excerpt( $id ) ) {
			$d = get_the_excerpt( $id );
		}
		return $d ? aad_seo_cut( $d ) : '';
	}
	if ( is_category() || is_tag() ) {
		$d = wp_strip_all_tags( term_description() );
		/* translators: 1: topic, 2: site name. */
		return $d ? $d : sprintf( __( '%1$s: practical guides on Dubai and the UAE from %2$s, with the steps, the documents to prepare and answers to common questions.', 'alanfal-core' ), html_entity_decode( single_term_title( '', false ), ENT_QUOTES, 'UTF-8' ), get_bloginfo( 'name' ) );
	}
	return '';
}

add_filter(
	'pre_get_document_title',
	function ( $t ) {
		if ( aad_seo_plugin() ) {
			return $t;
		}
		$own = aad_seo_title();
		return $own ? $own : $t;
	},
	20
);

add_filter(
	'wp_robots',
	function ( $r ) {
		// Tags repeat the categories, and a category with one or two articles is a thin page: visitors keep them, search engines get the articles.
		if ( ! aad_seo_plugin() && ( is_tag() || ( is_category() && get_queried_object()->count < 3 ) ) ) {
			$r['noindex'] = true;
			$r['follow']  = true;
			return $r;
		}
		if ( is_singular() && get_post_meta( get_queried_object_id(), '_aad_noindex', true ) ) {
			return array(
				'noindex' => true,
				'follow'  => true,
			);
		}
		return $r;
	}
);

/** Hidden pages are left out of the sitemap as well. */
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $a ) {
		$a['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_aad_noindex',
				'compare' => 'NOT EXISTS',
			),
		);
		return $a;
	}
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $t ) {
		unset( $t['post_tag'] );
		return $t;
	}
);
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	function ( $a, $tax ) {
		if ( 'category' === $tax ) {
			$a['exclude'] = aad_thin_categories(); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		}
		return $a;
	},
	10,
	2
);

/** The same rules when Yoast SEO makes the sitemap and the robots tag. */
function aad_thin_categories() {
	$thin = array();
	foreach ( get_terms( array( 'taxonomy' => 'category' ) ) as $c ) {
		if ( $c->count < 3 ) {
			$thin[] = $c->term_id;
		}
	}
	return $thin;
}
add_filter(
	'wpseo_robots',
	function ( $r ) {
		return is_tag() || ( is_category() && get_queried_object()->count < 3 ) ? 'noindex, follow' : $r;
	}
);
add_filter(
	'wpseo_sitemap_exclude_taxonomy',
	function ( $no, $tax ) {
		return 'post_tag' === $tax ? true : $no;
	},
	10,
	2
);
add_filter(
	'wpseo_exclude_from_sitemap_by_term_ids',
	function ( $ids ) {
		return array_merge( (array) $ids, aad_thin_categories() );
	}
);
add_filter(
	'wpseo_exclude_from_sitemap_by_post_ids',
	function ( $ids ) {
		$hidden = get_posts(
			array(
				'post_type'   => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => '_aad_noindex', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		return array_merge( (array) $ids, $hidden );
	}
);

/** Shared links show the card of their subject; a picture chosen in the Yoast box of a page comes first. */
add_filter(
	'wpseo_add_opengraph_images',
	function ( $images ) {
		if ( is_singular() && get_post_meta( get_queried_object_id(), '_yoast_wpseo_opengraph-image', true ) ) {
			return $images;
		}
		$u = aad_share_image();
		$images->add_image( 0 === strpos( $u, AAD_URL ) ? array( 'url' => $u, 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg' ) : array( 'url' => $u ) );
		return $images;
	}
);

/** People also write the name in other ways, so Yoast's own data names them too. What is filled in there stays. */
$aad_yoast_names = function ( $d ) {
	$d['alternateName'] = array_values( array_unique( array_filter( array_merge( (array) ( $d['alternateName'] ?? array() ), aad_brand_names() ) ) ) );
	if ( 'wpseo_schema_organization' === current_filter() && empty( $d['logo'] ) ) {
		$d['logo'] = array(
			'@type'      => 'ImageObject',
			'@id'        => home_url( '/#/schema/logo/image/' ),
			'url'        => AAD_URL . 'assets/img/logo.webp',
			'contentUrl' => AAD_URL . 'assets/img/logo.webp',
			'caption'    => get_bloginfo( 'name' ),
		);
	}
	return $d;
};
add_filter( 'wpseo_schema_organization', $aad_yoast_names );
add_filter( 'wpseo_schema_website', $aad_yoast_names );

/** /page/2/ would show the home page again under a second address. */
add_action(
	'template_redirect',
	function () {
		if ( is_front_page() && ! is_home() && ( get_query_var( 'paged' ) > 1 || get_query_var( 'page' ) > 1 ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

/**
 * Articles that were merged into a page about the same subject: old address, new address.
 * Only used while the article itself is not published, so publishing it again brings it back.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_404() ) {
			$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
			foreach ( array(
				'attest-([a-z-]+)-documents-uae-steps'         => '/services/notary-public-legal-attestations/%s',
				'ejari-rules-dubai-([a-z-]+)-business-owners'  => '/services/virtual-office-ejari-registration/%s',
				'dubai-licence-types-([a-z-]+)-founders'       => '/services/det-services/%s',
				'set-up-business-dubai-from-([a-z-]+)'         => '/countries/%s',
			) as $old => $new ) {
				if ( preg_match( '#/blog/' . $old . '/?$#', $path, $m ) && aad_by_slug( 'aad_country', $m[1] ) ) {
					// An article that is waiting for its day comes back to this address, so the browser must not remember the detour.
					$wait = get_posts(
						array(
							'name'        => basename( $path ),
							'post_status' => 'future',
							'numberposts' => 1,
							'fields'      => 'ids',
						)
					);
					if ( $wait ) {
						nocache_headers();
					}
					wp_safe_redirect( home_url( user_trailingslashit( sprintf( $new, $m[1] ) ) ), $wait ? 302 : 301 );
					exit;
				}
			}
		} elseif ( ( is_category() || is_tag() ) && ! have_posts() ) {
			wp_safe_redirect( home_url( user_trailingslashit( '/blog' ) ), 302 );
			exit;
		}
	},
	1
);

/** Login names are nobody's business: the public user list is only for signed-in staff. */
add_filter(
	'rest_endpoints',
	function ( $e ) {
		if ( ! is_user_logged_in() ) {
			unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $e;
	}
);
add_filter(
	'wp_sitemaps_add_provider',
	function ( $p, $name ) {
		return 'users' === $name ? false : $p;
	},
	10,
	2
);

/** Picture for social networks and structured data: the featured image, else the card made for this subject. */
function aad_share_image() {
	if ( is_singular() ) {
		$id = get_queried_object_id();
		// Placeholder photos (_aad_dummy) are for the page only; the card below says more when shared.
		if ( has_post_thumbnail( $id ) && ! get_post_meta( get_post_thumbnail_id( $id ), '_aad_dummy', true ) ) {
			return get_the_post_thumbnail_url( $id, 'large' );
		}
		$type = get_post_type( $id );
		$slug = get_post_field( 'post_name', $id );
		if ( 'aad_landing' === $type ) {
			$slug = get_post_meta( $id, '_aad_service', true );
		} elseif ( 'aad_country' === $type ) {
			$slug = 'country-' . $slug;
		} elseif ( 'aad_region' === $type ) {
			$slug = 'country-' . get_post_meta( $id, '_aad_country', true );
		} elseif ( preg_match( '/^(?:fdi-routes-dubai|holding-company-uae)-(.+)-(?:investors|owners)$/', $slug, $m ) ) {
			$slug = 'country-' . $m[1];
		}
		$file = 'assets/img/share/' . sanitize_file_name( $slug ) . '.jpg';
		if ( $slug && file_exists( AAD_DIR . $file ) ) {
			return AAD_URL . $file;
		}
	}
	return AAD_URL . 'assets/img/share.jpg';
}

add_action(
	'wp_head',
	function () {
		foreach ( array(
			'google_code' => 'google-site-verification',
			'bing_code'   => 'msvalidate.01',
		) as $k => $n ) {
			if ( aad_opt( $k ) ) {
				echo '<meta name="' . esc_attr( $n ) . '" content="' . esc_attr( aad_opt( $k ) ) . '">' . "\n";
			}
		}
		if ( aad_seo_plugin() ) {
			return;
		}
		$desc  = aad_seo_desc();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink( get_queried_object_id() ) : aad_current_url();
		$img   = aad_share_image();
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( is_home() || is_category() || is_tag() ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		}
		foreach ( array(
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $img,
			'og:image:alt'   => $title,
			'og:locale'      => str_replace( '-', '_', get_locale() ),
		) as $p => $v ) {
			if ( $v ) {
				echo '<meta property="' . esc_attr( $p ) . '" content="' . esc_attr( $v ) . '">' . "\n";
			}
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	2
);

/** Breadcrumb trail of the current page: list of array( name, url ). */
function aad_trail() {
	$t = array( array( __( 'Home', 'alanfal-core' ), home_url( '/' ) ) );
	$p = function ( $slug, $name ) {
		return array( $name, home_url( user_trailingslashit( "/$slug" ) ) );
	};
	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$type = get_post_type( $id );
		if ( 'aad_service' === $type || 'aad_landing' === $type ) {
			$t[] = $p( 'services', __( 'Services', 'alanfal-core' ) );
		} elseif ( 'aad_country' === $type || 'aad_region' === $type ) {
			$t[] = $p( 'countries', __( 'Countries', 'alanfal-core' ) );
		} elseif ( 'aad_event' === $type ) {
			$t[] = $p( 'events', __( 'Events', 'alanfal-core' ) );
		} elseif ( 'post' === $type ) {
			$t[] = $p( 'blog', __( 'Blog', 'alanfal-core' ) );
		}
		$up = 'aad_landing' === $type ? aad_by_slug( 'aad_service', get_post_meta( $id, '_aad_service', true ) ) : ( 'aad_region' === $type ? aad_by_slug( 'aad_country', get_post_meta( $id, '_aad_country', true ) ) : null );
		if ( $up ) {
			$t[] = array( get_the_title( $up ), get_permalink( $up ) );
		}
		$t[] = array( get_the_title( $id ), get_permalink( $id ) );
	} elseif ( is_category() || is_tag() ) {
		$t[] = $p( 'blog', __( 'Blog', 'alanfal-core' ) );
		$t[] = array( single_term_title( '', false ), '' );
	} elseif ( is_search() ) {
		$t[] = array( __( 'Search', 'alanfal-core' ), '' );
	} elseif ( is_home() ) {
		$t[] = array( __( 'Blog', 'alanfal-core' ), '' );
	}
	return $t;
}

/** Questions shown on the current page. */
function aad_page_faqs() {
	$id   = get_queried_object_id();
	$rows = aad_list( $id, '_aad_faqs' );
	if ( is_page() && ( aad_fast_page() || aad_is_built( $id ) ) ) {
		$walk = function ( $els ) use ( &$walk, &$rows ) {
			foreach ( $els as $e ) {
				if ( isset( $e['widgetType'] ) && 'aad-faqs' === $e['widgetType'] ) {
					foreach ( aad_faq_sets( array_merge( aad_section_defaults( 'faqs' ), (array) $e['settings'] ) ) as $set ) {
						$rows = array_merge( $rows, $set );
					}
				}
				$walk( isset( $e['elements'] ) ? $e['elements'] : array() );
			}
		};
		$walk( aad_el_data( $id ) );
	}
	return $rows;
}

/** "Mon-Fri: 9:00AM - 6:30PM" lines of the settings as structured data. Lines that cannot be read are left out. */
function aad_hours_schema() {
	$days = array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' );
	$keys = array_keys( $days );
	$out  = array();
	foreach ( preg_split( '/\R/', (string) aad_opt( 'hours' ) ) as $line ) {
		if ( ! preg_match( '/^\s*([a-z]+)(?:\s*-\s*([a-z]+))?\s*:\s*(\d{1,2}(?::\d\d)?\s*[ap]m)\s*-\s*(\d{1,2}(?::\d\d)?\s*[ap]m)\s*$/i', $line, $m ) ) {
			continue;
		}
		$a = array_search( strtolower( substr( $m[1], 0, 3 ) ), $keys, true );
		$b = $m[2] ? array_search( strtolower( substr( $m[2], 0, 3 ) ), $keys, true ) : $a;
		if ( false === $a || false === $b || $b < $a ) {
			continue;
		}
		$out[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array_values( array_slice( $days, $a, $b - $a + 1 ) ),
			'opens'     => gmdate( 'H:i', strtotime( $m[3] . ' UTC' ) ),
			'closes'    => gmdate( 'H:i', strtotime( $m[4] . ' UTC' ) ),
		);
	}
	return $out;
}

/**
 * Other ways people write the name: without the space, in Arabic (as in the logo) and as the domain.
 * Search engines use them to tell the company apart from other things called Al Anfal.
 */
function aad_brand_names() {
	return array( 'AlAnfal Doc', 'Al Anfal Documents', 'الأنفال دوك', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

function aad_schema() {
	$org  = home_url( '/#organization' );
	$out  = array();
	$plug = aad_seo_plugin();
	$biz  = array_filter(
		array(
			'@type'       => 'ProfessionalService',
			'@id'         => $org,
			'name'        => get_bloginfo( 'name' ),
			'legalName'   => aad_opt( 'legal_name' ),
			'alternateName' => aad_brand_names(),
			'url'         => home_url( '/' ),
			'logo'        => AAD_URL . 'assets/img/logo.webp',
			'image'       => AAD_URL . 'assets/img/hero-team.webp',
			'description' => aad_opt( 'about' ),
			'contactPoint' => aad_wa_link() ? array(
				'@type'       => 'ContactPoint',
				'contactType' => 'customer service',
				'name'        => 'WhatsApp',
				'url'         => 'https://wa.me/' . preg_replace( '/\D+/', '', aad_opt( 'whatsapp' ) ),
			) : null,
			'email'       => aad_opt( 'email' ),
			'address'     => array_filter(
				array(
					'@type'           => 'PostalAddress',
					// "Dubai, UAE" is a city, not a street: left out until the settings hold the real office address.
					'streetAddress'   => preg_match( '/^\s*dubai\s*,?\s*(?:uae|u\.a\.e\.|united arab emirates)?\s*$/i', (string) aad_opt( 'address' ) ) ? '' : aad_opt( 'address' ),
					'addressLocality' => 'Dubai',
					'addressCountry'  => 'AE',
				)
			),
			'areaServed'  => array( 'United Arab Emirates', 'Dubai', 'Abu Dhabi', 'Sharjah' ),
			'openingHoursSpecification' => aad_hours_schema(),
			'sameAs'      => wp_list_pluck( aad_social_links(), 'url' ),
		)
	);
	if ( ! $plug || is_front_page() ) {
		$out[] = $biz;
	}
	if ( ! $plug ) {
		$out[] = array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => get_bloginfo( 'name' ),
			'alternateName' => aad_brand_names(),
			'publisher' => array( '@id' => $org ),
		);
		if ( ! is_front_page() && ! is_404() ) {
			$items = array();
			foreach ( aad_trail() as $i => $c ) {
				$items[] = array_filter(
					array(
						'@type'    => 'ListItem',
						'position' => $i + 1,
						'name'     => wp_strip_all_tags( html_entity_decode( $c[0], ENT_QUOTES, 'UTF-8' ) ),
						'item'     => $c[1],
					)
				);
			}
			$out[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $items,
			);
		}
	}
	if ( is_singular() ) {
		$id    = get_queried_object_id();
		$type  = get_post_type( $id );
		$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		if ( 'aad_service' === $type || 'aad_landing' === $type ) {
			$c     = 'aad_landing' === $type ? aad_by_slug( 'aad_country', get_post_meta( $id, '_aad_country', true ) ) : null;
			$out[] = array_filter(
				array(
					'@type'       => 'Service',
					'name'        => $title,
					'description' => wp_strip_all_tags( get_the_excerpt( $id ) ),
					'url'         => get_permalink( $id ),
					'provider'    => array( '@id' => $org ),
					'areaServed'  => 'Dubai, United Arab Emirates',
					'audience'    => $c ? array(
						'@type'          => 'Audience',
						'geographicArea' => $c->post_title,
					) : null,
				)
			);
		}
		if ( 'post' === $type && ! $plug ) {
			$out[] = array(
				'@type'            => 'BlogPosting',
				'headline'         => $title,
				'description'      => aad_seo_desc(),
				'datePublished'    => get_the_date( 'c', $id ),
				'dateModified'     => get_the_modified_date( 'c', $id ),
				'mainEntityOfPage' => get_permalink( $id ),
				'image'            => aad_share_image(),
				'author'           => array(
					'@type' => 'Organization',
					'name'  => get_post_meta( $id, '_aad_author', true ) ? get_post_meta( $id, '_aad_author', true ) : get_bloginfo( 'name' ),
				),
				'publisher'        => array( '@id' => $org ),
			);
		}
		if ( 'aad_event' === $type && aad_event_time( $id ) ) {
			$venue  = get_post_meta( $id, '_aad_venue', true );
			$online = false !== stripos( $venue, 'online' );
			$out[]  = array_filter(
				array(
					'@type'               => 'Event',
					'name'                => $title,
					'description'         => wp_strip_all_tags( get_the_excerpt( $id ) ),
					'startDate'           => wp_date( 'c', aad_event_time( $id ) ),
					'endDate'             => aad_event_time( $id, true ) ? wp_date( 'c', aad_event_time( $id, true ) ) : '',
					'eventStatus'         => 'https://schema.org/EventScheduled',
					'eventAttendanceMode' => 'https://schema.org/' . ( $online ? 'Online' : 'Offline' ) . 'EventAttendanceMode',
					'location'            => $online ? array(
						'@type' => 'VirtualLocation',
						'url'   => get_permalink( $id ),
					) : array(
						'@type'   => 'Place',
						'name'    => $venue ? $venue : 'Dubai',
						'address' => get_post_meta( $id, '_aad_address', true ) ? get_post_meta( $id, '_aad_address', true ) : 'Dubai, UAE',
					),
					'image'               => has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'large' ) : '',
					'organizer'           => array( '@id' => $org ),
				)
			);
		}
		$faqs = aad_page_faqs();
		if ( $faqs ) {
			$out[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => array_map(
					function ( $f ) {
						return array(
							'@type'          => 'Question',
							'name'           => $f['question'],
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => wp_strip_all_tags( $f['answer'] ),
							),
						);
					},
					$faqs
				),
			);
		}
	}
	return $out;
}

add_action(
	'wp_footer',
	function () {
		$g = aad_schema();
		if ( $g ) {
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $g,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			) . "</script>\n";
		}
		$ga = aad_opt( 'ga_id' );
		if ( $ga && ! current_user_can( 'edit_posts' ) ) {
			// Loaded after the first interaction or 4 seconds, so it never slows the first view.
			echo "<script>(function(){var d=0;function g(){if(d)return;d=1;var s=document.createElement('script');s.async=1;s.src='https://www.googletagmanager.com/gtag/js?id=" . esc_js( $ga ) . "';document.head.appendChild(s);window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','" . esc_js( $ga ) . "')}['pointerdown','keydown','scroll'].forEach(function(e){addEventListener(e,g,{once:true,passive:true})});setTimeout(g,4000)})();</script>\n";
		}
	},
	50
);

/** /llms.txt: a short overview for AI assistants, always up to date. */
add_action(
	'template_redirect',
	function () {
		if ( ! get_query_var( 'aad_llms' ) ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		$o = '# ' . get_bloginfo( 'name' ) . "\n\n> " . aad_opt( 'about' ) . "\n\nWhatsApp: " . aad_wa_show() . "\nEmail: " . aad_opt( 'email' ) . "\n";
		foreach ( array(
			'aad_service' => 'Services',
			'aad_country' => 'Countries',
			'aad_event'   => 'Events',
		) as $type => $name ) {
			$items = 'aad_event' === $type ? aad_events() : aad_posts( $type );
			$o    .= $items ? "\n## $name\n\n" : '';
			foreach ( $items as $p ) {
				$o .= '- [' . $p->post_title . '](' . get_permalink( $p ) . '): ' . wp_strip_all_tags( get_the_excerpt( $p ) ) . "\n";
			}
		}
		$o .= "\n## Articles\n\n";
		foreach ( get_posts( array( 'numberposts' => 300 ) ) as $p ) {
			$o .= '- [' . $p->post_title . '](' . get_permalink( $p ) . ")\n";
		}
		echo wp_strip_all_tags( html_entity_decode( $o, ENT_QUOTES, 'UTF-8' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text.
		exit;
	}
);
add_filter(
	'redirect_canonical',
	function ( $to ) {
		return get_query_var( 'aad_llms' ) ? false : $to;
	}
);

<?php
/**
 * wp alanfal articles <file>: puts new articles from content/daily/articles.json into WordPress, each planned for its own time.
 * An article is brought in once. What the team changes or deletes afterwards stays that way.
 *
 * @package alanfal-core
 */

defined( 'ABSPATH' ) || exit;

function aad_articles_import( $file ) {
	$list = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
	if ( ! is_array( $list ) ) {
		return new WP_Error( 'aad_articles', 'The file cannot be read.' );
	}
	$done   = (array) get_option( 'aad_articles_done', array() );
	$tz     = wp_timezone();
	$fields = aad_fields( 'post' );
	$admin  = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	$new    = array();
	foreach ( $list as $p ) {
		if ( in_array( $p['slug'], $done, true ) ) {
			continue;
		}
		$have = get_posts( array( 'name' => $p['slug'], 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( ! $have ) {
			$cat = get_term_by( 'name', esc_html( $p['cat'] ), 'category' );
			$at  = new DateTimeImmutable( $p['date'], $tz );
			$id  = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => 'post',
						'post_name'     => $p['slug'],
						'post_title'    => $p['title'],
						'post_excerpt'  => $p['excerpt'],
						'post_content'  => $p['content'],
						'post_category' => $cat ? array( $cat->term_id ) : array(),
						'post_author'   => $admin ? (int) $admin[0] : 0,
						'post_status'   => 'future',
						'post_date'     => $at->format( 'Y-m-d H:i:s' ),
						'post_date_gmt' => $at->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
					)
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$meta = array(
				'_aad_answer'    => $p['answer'],
				'_aad_takeaways' => $p['takeaways'],
				'_aad_faqs'      => $p['faqs'],
				'_aad_sources'   => $p['sources'],
				'_aad_author'    => 'Al Anfal Doc Team',
				'_aad_seo_title' => $p['seotitle'],
				'_aad_seo_desc'  => $p['desc'],
			);
			foreach ( $meta as $k => $v ) {
				update_post_meta( $id, $k, wp_slash( aad_clean( $fields[ $k ], $v ) ) );
			}
			foreach ( array( '_yoast_wpseo_title' => 'seotitle', 'rank_math_title' => 'seotitle', '_yoast_wpseo_metadesc' => 'desc', 'rank_math_description' => 'desc' ) as $k => $v ) {
				update_post_meta( $id, $k, wp_slash( $p[ $v ] ) );
			}
			$new[] = $p['slug'];
		}
		$done[] = $p['slug'];
		update_option( 'aad_articles_done', $done, false );
	}
	return $new;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'alanfal articles',
		function ( $args ) {
			$r = aad_articles_import( $args[0] );
			if ( is_wp_error( $r ) ) {
				WP_CLI::error( $r->get_error_message() );
			}
			WP_CLI::log( count( $r ) . ' new articles planned' . ( $r ? ': ' . implode( ', ', $r ) : '' ) );
		}
	);
}

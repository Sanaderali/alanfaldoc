<?php // wp eval-file imp15.php <dir> : creates or updates the articles; plan.json holds slug => local time.
$dir = $args[0]; $P = json_decode( file_get_contents( "$dir/posts15.json" ), true ); $plan = json_decode( file_get_contents( "$dir/plan.json" ), true );
$im = array(); foreach ( (array) json_decode( @file_get_contents( "$dir/list.json" ), true ) as $i ) { $im[ $i['slug'] ] = $i['alt']; }
require_once ABSPATH . 'wp-admin/includes/image.php';
$old = get_posts( array( 'numberposts' => 1 ) ); $tz = wp_timezone(); $fields = aad_fields( 'post' ); $n = 0;
foreach ( $P as $p ) {
	$f = get_posts( array( 'name' => $p['slug'], 'post_status' => array( 'draft', 'future', 'publish' ), 'numberposts' => 1, 'fields' => 'ids' ) );
	$cat = get_term_by( 'name', esc_html( $p['cat'] ), 'category' );
	if ( ! $cat && 'Customs & Tax' === $p['cat'] ) { $c = wp_insert_term( 'Customs & Tax', 'category', array( 'slug' => 'customs-tax' ) ); $cat = is_wp_error( $c ) ? null : get_term( $c['term_id'] ); }
	if ( ! $cat ) { echo "category? {$p['cat']}\n"; continue; }
	$at = new DateTimeImmutable( $plan[ $p['slug'] ], $tz );
	$d = array( 'post_title' => $p['title'], 'post_excerpt' => $p['excerpt'], 'post_content' => $p['content'], 'post_category' => array( $cat->term_id ) );
	if ( $f ) { $d['ID'] = $f[0]; } else {
		$d += array( 'post_type' => 'post', 'post_name' => $p['slug'], 'post_author' => $old[0]->post_author, 'post_status' => 'future', 'post_date' => $at->format( 'Y-m-d H:i:s' ), 'post_date_gmt' => $at->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) );
	}
	$id = $f ? wp_update_post( wp_slash( $d ), true ) : wp_insert_post( wp_slash( $d ), true );
	if ( is_wp_error( $id ) ) { echo $id->get_error_message(), "\n"; continue; }
	foreach ( array( '_aad_answer' => $p['answer'], '_aad_takeaways' => $p['takeaways'], '_aad_faqs' => $p['faqs'], '_aad_sources' => $p['sources'], '_aad_author' => 'Al Anfal Doc Team', '_aad_seo_title' => $p['seotitle'], '_aad_seo_desc' => $p['desc'] ) as $k => $v ) { update_post_meta( $id, $k, wp_slash( aad_clean( $fields[ $k ], $v ) ) ); }
	foreach ( array( '_yoast_wpseo_title' => 'seotitle', 'rank_math_title' => 'seotitle', '_yoast_wpseo_metadesc' => 'desc', 'rank_math_description' => 'desc' ) as $k => $v ) { update_post_meta( $id, $k, wp_slash( $p[ $v ] ) ); }
	$file = "$dir/{$p['slug']}.webp";
	if ( isset( $im[ $p['slug'] ] ) && file_exists( $file ) && ! has_post_thumbnail( $id ) ) {
		$up = wp_upload_bits( "blog-{$p['slug']}.webp", null, file_get_contents( $file ) );
		if ( empty( $up['error'] ) ) {
			$a = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $p['title'], 'post_status' => 'inherit' ), $up['file'], $id );
			wp_update_attachment_metadata( $a, wp_generate_attachment_metadata( $a, $up['file'] ) );
			update_post_meta( $a, '_wp_attachment_image_alt', wp_slash( $im[ $p['slug'] ] ) ); update_post_meta( $a, '_aad_dummy', 1 ); set_post_thumbnail( $id, $a );
		}
	}
	++$n; echo get_post_field( 'post_date', $id ), ' ', get_post_status( $id ), ' ', $p['slug'], "\n";
}
echo "$n done\n";

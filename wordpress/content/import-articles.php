<?php // wp eval-file imp.php <dir> : 80 rewritten articles; the first four go live now, then four a day.
$dir = $args[0]; $P = json_decode( file_get_contents( "$dir/posts80.json" ), true ); $img = json_decode( @file_get_contents( "$dir/list.json" ), true ) ?: array();
$by = array(); foreach ( $P as $p ) { $by[ $p['kind'] ][ $p['country'] ] = $p; }
$im = array(); foreach ( $img as $i ) { $im[ $i['slug'] ] = $i; }
$co = array( 'united-kingdom', 'india', 'united-states', 'china', 'germany', 'saudi-arabia', 'france', 'canada', 'italy', 'australia', 'singapore', 'south-africa', 'netherlands', 'kuwait', 'spain', 'qatar', 'switzerland', 'oman', 'japan', 'south-korea' );
$slot = array( array( 'setup', 0, 9 ), array( 'attest', 5, 12 ), array( 'ejari', 10, 15 ), array( 'licence', 15, 18 ) );
$tz = wp_timezone(); $now = new DateTimeImmutable( 'now', $tz ); $n = 0;
require_once ABSPATH . 'wp-admin/includes/image.php';
for ( $d = 0; $d < 20; $d++ ) {
	foreach ( $slot as $s ) {
		$p = $by[ $s[0] ][ $co[ ( $d + $s[1] ) % 20 ] ];
		$f = get_posts( array( 'name' => $p['slug'], 'post_status' => array( 'draft', 'future', 'publish' ), 'numberposts' => 1, 'fields' => 'ids' ) );
		$f = array_map( 'get_post', $f );
		if ( ! $f ) { echo "MISSING {$p['slug']}\n"; continue; }
		$id = $f[0]->ID;
		$at = 0 === $d ? $now->modify( '-' . ( 20 - $s[2] ) . ' minutes' ) : $now->modify( "+$d days" )->setTime( $s[2], 7 );
		$r = 'publish' === $f[0]->post_status || 'future' === $f[0]->post_status ? array() : array( 'post_status' => 0 === $d ? 'publish' : 'future', 'post_date' => $at->format( 'Y-m-d H:i:s' ), 'post_date_gmt' => $at->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ), 'edit_date' => true );
		$m = array( '_aad_answer' => $p['answer'], '_aad_takeaways' => $p['takeaways'], '_aad_faqs' => $p['faqs'], '_aad_sources' => $p['sources'], '_aad_author' => 'Al Anfal Doc Team', '_aad_seo_title' => $p['seotitle'], '_aad_seo_desc' => $p['desc'] );
		$fields = aad_fields( 'post' );
		foreach ( $m as $k => $v ) { if ( ! isset( $fields[ $k ] ) ) { echo "field? $k\n"; continue; } update_post_meta( $id, $k, wp_slash( aad_clean( $fields[ $k ], $v ) ) ); }
		foreach ( array( '_yoast_wpseo_title', 'rank_math_title' ) as $k ) { update_post_meta( $id, $k, wp_slash( $p['seotitle'] ) ); }
		foreach ( array( '_yoast_wpseo_metadesc', 'rank_math_description' ) as $k ) { update_post_meta( $id, $k, wp_slash( $p['desc'] ) ); }
		foreach ( array( '_aad_table', '_aad_facts', '_aad_noindex', '_aad_headline' ) as $k ) { delete_post_meta( $id, $k ); }
		$file = "$dir/{$p['slug']}.webp";
		if ( isset( $im[ $p['slug'] ] ) && file_exists( $file ) && ! has_post_thumbnail( $id ) ) {
			$up = wp_upload_bits( "blog-{$p['slug']}.webp", null, file_get_contents( $file ) );
			if ( empty( $up['error'] ) ) {
				$a = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $p['title'], 'post_status' => 'inherit' ), $up['file'], $id );
				wp_update_attachment_metadata( $a, wp_generate_attachment_metadata( $a, $up['file'] ) );
				update_post_meta( $a, '_wp_attachment_image_alt', wp_slash( $im[ $p['slug'] ]['alt'] ) ); update_post_meta( $a, '_aad_dummy', 1 ); set_post_thumbnail( $id, $a );
			} else { echo $up['error'], "\n"; }
		}
		$e = wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $p['title'], 'post_excerpt' => $p['excerpt'], 'post_content' => $p['content'] ) + $r ), true );
		if ( is_wp_error( $e ) ) { echo $p['slug'], ' ', $e->get_error_message(), "\n"; continue; }
		++$n;
	}
}
echo "$n done\n";
foreach ( array( 'publish', 'future', 'draft' ) as $s ) { echo $s, ' ', (int) wp_count_posts()->$s, "\n"; }

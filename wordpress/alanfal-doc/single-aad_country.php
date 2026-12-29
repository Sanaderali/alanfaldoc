<?php
/**
 * One country.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id   = get_the_ID();
$aadt_slug = get_post_field( 'post_name', $aadt_id );
$aadt_name = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
$aadt_h    = get_post_meta( $aadt_id, '_aad_headline', true );
aadt_hero(
	array(
		'eyebrow' => get_post_meta( $aadt_id, '_aad_tagline', true ),
		'title'   => $aadt_h ? $aadt_h : $aadt_name,
		'text'    => get_the_excerpt(),
		'buttons' => aadt_cta_buttons(),
		'art'     => has_post_thumbnail() ? aad_cover( get_post(), 'large' ) : '<div class="cover cover-flag">' . aad_flag( $aadt_id, 220 ) . '</div>',
	)
);
$aadt_stats = aad_list( $aadt_id, '_aad_stats' );
if ( $aadt_stats ) {
	echo '<section class="stats"><div class="wrap"><ul>';
	foreach ( $aadt_stats as $aadt_s ) {
		echo '<li><strong>' . esc_html( $aadt_s['value'] ) . '</strong><span>' . esc_html( $aadt_s['label'] ) . '</span><small>' . esc_html( $aadt_s['note'] ) . '</small></li>';
	}
	echo '</ul></div></section>';
}
?>
<div class="wrap page-body with-side">
	<article>
		<?php
		aadt_byline( $aadt_id );
		aadt_summary( $aadt_id );
		/* translators: %s: country. */
		aadt_table( aad_list( $aadt_id, '_aad_facts' ), sprintf( __( '%s: useful facts', 'alanfal-doc' ), $aadt_name ) );
		echo '<div class="prose">';
		the_content();
		echo '</div>';

		$aadt_items = array();
		foreach ( aadt_landings( 'country', $aadt_slug ) as $aadt_l ) {
			$aadt_v = aad_by_slug( 'aad_service', get_post_meta( $aadt_l->ID, '_aad_service', true ) );
			if ( $aadt_v ) {
				$aadt_items[] = array(
					'url'   => get_permalink( $aadt_l ),
					'label' => $aadt_v->post_title,
				);
			}
		}
		if ( ! $aadt_items ) {
			foreach ( aad_list( $aadt_id, '_aad_services' ) as $aadt_x ) {
				$aadt_v = aad_by_slug( 'aad_service', $aadt_x );
				if ( $aadt_v ) {
					$aadt_items[] = array(
						'url'   => get_permalink( $aadt_v ),
						'label' => $aadt_v->post_title,
					);
				}
			}
		}
		/* translators: %s: country. */
		aadt_chips( sprintf( __( 'Our services for investors from %s', 'alanfal-doc' ), $aadt_name ), '', $aadt_items );

		$aadt_regions = get_posts(
			array(
				'post_type'   => 'aad_region',
				'numberposts' => 60,
				'orderby'     => 'title',
				'order'       => 'ASC',
				'meta_key'    => '_aad_country', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $aadt_slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$aadt_states  = aad_list( $aadt_id, '_aad_states' );
		if ( $aadt_regions || $aadt_states ) {
			/* translators: %s: country. */
			echo '<section class="states"><h2>' . esc_html( sprintf( __( 'Regions of %s', 'alanfal-doc' ), $aadt_name ) ) . '</h2><div class="grid grid-2">';
			foreach ( $aadt_regions as $aadt_r ) {
				echo '<a class="state state-link" href="' . esc_url( get_permalink( $aadt_r ) ) . '"><h3>' . esc_html( get_the_title( $aadt_r ) ) . '</h3><p>' . esc_html( get_the_excerpt( $aadt_r ) ) . '</p><span class="text-link">' . esc_html__( 'Open the guide', 'alanfal-doc' ) . '<i class="arr" aria-hidden="true"></i></span></a>';
			}
			foreach ( $aadt_states as $aadt_r ) {
				echo '<div class="state"><h3>' . esc_html( $aadt_r['name'] ) . '</h3>' . ( $aadt_r['cities'] ? '<p class="kicker">' . esc_html( $aadt_r['cities'] ) . '</p>' : '' ) . '<p>' . esc_html( $aadt_r['summary'] ) . '</p></div>';
			}
			echo '</div></section>';
		}
		/* translators: %s: country. */
		aadt_faqs( $aadt_id, sprintf( __( '%s: frequently asked questions', 'alanfal-doc' ), $aadt_name ) );
		aadt_sources( $aadt_id );
		?>
	</article>
	<?php aadt_side(); ?>
</div>
<?php
aad_section( 'countries', array( 'title' => __( 'Other countries', 'alanfal-doc' ), 'text' => '' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
aad_section( 'form', array( 'bg' => 'white' ) );
get_footer();

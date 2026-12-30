<?php
/**
 * Blog, categories, tags and search results.
 *
 * @package AlAnfalDoc
 */

get_header();
if ( is_search() ) {
	/* translators: %s: search words. */
	$aadt_title = sprintf( __( 'Results for "%s"', 'alanfal-doc' ), get_search_query( false ) );
	$aadt_text  = '';
} elseif ( is_home() ) {
	$aadt_page  = (int) get_option( 'page_for_posts' );
	$aadt_title = $aadt_page ? get_the_title( $aadt_page ) : __( 'Blog', 'alanfal-doc' );
	$aadt_text  = $aadt_page ? get_post_field( 'post_excerpt', $aadt_page ) : '';
} else {
	$aadt_title = wp_strip_all_tags( is_category() || is_tag() ? single_term_title( '', false ) : get_the_archive_title() );
	$aadt_text  = wp_strip_all_tags( get_the_archive_description() );
}
if ( is_paged() ) {
	/* translators: 1: title, 2: page number. */
	$aadt_title = sprintf( __( '%1$s, page %2$d', 'alanfal-doc' ), $aadt_title, (int) get_query_var( 'paged' ) );
}
aadt_hero(
	array(
		'title' => $aadt_title,
		'text'  => $aadt_text,
		'art'   => aadt_core() ? aad_cover_art( is_search() ? 'magnifying-glass' : 'newspaper', 2 ) : '',
	)
);
?>
<div class="wrap page-body with-side">
	<div>
		<?php
		if ( have_posts() ) {
			if ( aadt_core() ) {
				aad_prime_covers( $GLOBALS['wp_query']->posts );
			}
			echo '<div class="grid grid-2">';
			while ( have_posts() ) {
				the_post();
				$aadt_cats = get_the_category();
				$aadt_type = get_post_type_object( get_post_type() );
				?>
				<article <?php post_class( 'card' ); ?>><a href="<?php the_permalink(); ?>">
					<?php echo aadt_core() ? aad_cover( get_post() ) : get_the_post_thumbnail( null, 'medium_large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="card-body">
						<p class="kicker"><?php echo esc_html( $aadt_cats ? $aadt_cats[0]->name . ' · ' . get_the_date() : $aadt_type->labels->singular_name ); ?></p>
						<h2><?php the_title(); ?></h2>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
						<span class="text-link"><?php esc_html_e( 'Read more', 'alanfal-doc' ); ?><i class="arr" aria-hidden="true"></i></span>
					</div>
				</a></article>
				<?php
			}
			echo '</div>';
			the_posts_pagination(
				array(
					'prev_text' => __( 'Previous', 'alanfal-doc' ),
					'next_text' => __( 'Next', 'alanfal-doc' ),
				)
			);
		} else {
			echo '<p class="empty">' . esc_html__( 'Nothing found. Try another word.', 'alanfal-doc' ) . '</p>';
			get_search_form();
		}
		?>
	</div>
	<?php get_sidebar(); ?>
</div>
<?php
get_footer();

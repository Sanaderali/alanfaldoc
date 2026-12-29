<?php
/**
 * One blog article.
 *
 * @package AlAnfalDoc
 */

get_header();
the_post();
$aadt_id   = get_the_ID();
$aadt_cats = get_the_category();
aadt_hero(
	array(
		'eyebrow' => $aadt_cats ? $aadt_cats[0]->name : '',
		'title'   => get_the_title(),
		'text'    => has_excerpt() ? get_the_excerpt() : '',
		'art'     => aadt_core() ? aad_cover( get_post(), 'large' ) : get_the_post_thumbnail( null, 'large' ),
	)
);
?>
<div class="wrap page-body with-side">
	<article <?php post_class(); ?>>
		<p class="byline"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time> <span aria-hidden="true">·</span>
		<?php
		/* translators: %d: minutes. */
		echo esc_html( sprintf( __( '%d min read', 'alanfal-doc' ), max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) ) ) );
		?>
		</p>
		<?php
		aadt_summary( $aadt_id );
		echo '<div class="prose">';
		the_content();
		wp_link_pages();
		echo '</div>';
		aadt_faqs( $aadt_id, __( 'Frequently asked questions', 'alanfal-doc' ) );
		aadt_sources( $aadt_id );
		the_tags( '<ul class="chips"><li>', '</li><li>', '</li></ul>' );
		the_post_navigation(
			array(
				'prev_text' => '<small>' . esc_html__( 'Previous', 'alanfal-doc' ) . '</small>%title',
				'next_text' => '<small>' . esc_html__( 'Next', 'alanfal-doc' ) . '</small>%title',
			)
		);
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php get_sidebar(); ?>
</div>
<?php
if ( $aadt_cats && aadt_core() ) {
	aad_section( 'posts', array( 'eyebrow' => '', 'title' => __( 'More articles', 'alanfal-doc' ), 'category' => $aadt_cats[0]->slug, 'bg' => 'pale' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
}
get_footer();

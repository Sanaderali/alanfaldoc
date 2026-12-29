<?php
/**
 * Comments.
 *
 * @package AlAnfalDoc
 */

if ( post_password_required() ) {
	return;
}
echo '<section id="comments" class="comments">';
if ( have_comments() ) {
	/* translators: %s: number of comments. */
	echo '<h2>' . esc_html( sprintf( _n( '%s comment', '%s comments', get_comments_number(), 'alanfal-doc' ), number_format_i18n( get_comments_number() ) ) ) . '</h2><ol class="comment-list">';
	wp_list_comments( array( 'avatar_size' => 40 ) );
	echo '</ol>';
	the_comments_navigation();
}
comment_form( array( 'class_submit' => 'btn btn-primary' ) );
echo '</section>';

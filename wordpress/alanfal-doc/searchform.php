<?php
/**
 * Search box.
 *
 * @package AlAnfalDoc
 */

$aadt_uid = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr" for="<?php echo esc_attr( $aadt_uid ); ?>"><?php esc_html_e( 'Search', 'alanfal-doc' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $aadt_uid ); ?>" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Search...', 'alanfal-doc' ); ?>">
	<button class="btn btn-primary" type="submit"><?php esc_html_e( 'Search', 'alanfal-doc' ); ?></button>
</form>

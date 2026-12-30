<?php
/**
 * Top of every page.
 *
 * @package AlAnfalDoc
 */

?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.className='js'</script>
<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'alanfal-doc' ); ?></a>
<?php
if ( ! aadt_elementor_part( 'header_tpl' ) ) {
	get_template_part( 'template-parts/site-header' );
}
?>
<main id="main">

<?php
/**
 * The "Details" box under every service, country, event... One list of fields drives the form, saving and the REST API.
 *
 * @package AlAnfalCore
 */

defined( 'ABSPATH' ) || exit;

/** Field list per content type: key => array( label, type, extra ). */
function aad_fields( $type ) {
	$pair = array(
		'label' => __( 'Label', 'alanfal-core' ),
		'value' => __( 'Value', 'alanfal-core' ),
	);
	$geo  = array(
		'_aad_answer'    => array( __( 'Quick answer (shown first; good for Google and AI answers)', 'alanfal-core' ), 'textarea' ),
		'_aad_takeaways' => array( __( 'Key takeaways (one per line)', 'alanfal-core' ), 'lines' ),
		'_aad_table'     => array( __( 'At a glance table', 'alanfal-core' ), 'rows', $pair ),
		'_aad_faqs'      => array(
			__( 'Frequently asked questions', 'alanfal-core' ),
			'rows',
			array(
				'question' => __( 'Question', 'alanfal-core' ),
				'answer'   => __( 'Answer', 'alanfal-core' ),
			),
		),
		'_aad_sources'   => array(
			__( 'Sources', 'alanfal-core' ),
			'rows',
			array(
				'title' => __( 'Title', 'alanfal-core' ),
				'url'   => __( 'Link', 'alanfal-core' ),
			),
		),
		'_aad_author'    => array( __( 'Written by', 'alanfal-core' ), 'text' ),
	);
	$seo  = array(
		'_aad_seo_title' => array( __( 'Search title (about 60 characters)', 'alanfal-core' ), 'text' ),
		'_aad_seo_desc'  => array( __( 'Search description (about 155 characters)', 'alanfal-core' ), 'textarea' ),
		'_aad_noindex'   => array( __( 'Hide this page from search engines', 'alanfal-core' ), 'check' ),
	);
	$star = array( '_aad_featured' => array( __( 'Featured: show first on the home page', 'alanfal-core' ), 'check' ) );

	switch ( $type ) {
		case 'aad_service':
			return array_merge( $star, array( '_aad_icon' => array( __( 'Icon', 'alanfal-core' ), 'icon' ) ), $geo, array( '_aad_related' => array( __( 'Related services', 'alanfal-core' ), 'slugs', 'aad_service' ) ), $seo );
		case 'aad_country':
			return array_merge(
				$star,
				array(
					'_aad_flag'     => array( __( 'Flag: two-letter country code, e.g. in, us, gb', 'alanfal-core' ), 'text' ),
					'_aad_headline' => array( __( 'Page headline', 'alanfal-core' ), 'text' ),
					'_aad_tagline'  => array( __( 'Small line above the headline', 'alanfal-core' ), 'text' ),
					'_aad_facts'    => array( __( 'Facts', 'alanfal-core' ), 'rows', $pair ),
					'_aad_stats'    => array( __( 'Key statistics', 'alanfal-core' ), 'rows', array_merge( $pair, array( 'note' => __( 'Note / source', 'alanfal-core' ) ) ) ),
					'_aad_services' => array( __( 'Services for this country', 'alanfal-core' ), 'slugs', 'aad_service' ),
					'_aad_states'   => array(
						__( 'States / regions shown as cards (regions with their own page are added automatically)', 'alanfal-core' ),
						'rows',
						array(
							'name'    => __( 'Name', 'alanfal-core' ),
							'cities'  => __( 'Cities', 'alanfal-core' ),
							'summary' => __( 'Text', 'alanfal-core' ),
						),
					),
				),
				$geo,
				$seo
			);
		case 'aad_landing':
			return array_merge(
				array(
					'_aad_service'  => array( __( 'Service', 'alanfal-core' ), 'slug', 'aad_service' ),
					'_aad_country'  => array( __( 'Country', 'alanfal-core' ), 'slug', 'aad_country' ),
					'_aad_headline' => array( __( 'Page headline', 'alanfal-core' ), 'text' ),
				),
				$geo,
				$seo
			);
		case 'aad_region':
			return array_merge(
				array(
					'_aad_country'  => array( __( 'Country', 'alanfal-core' ), 'slug', 'aad_country' ),
					'_aad_headline' => array( __( 'Page headline', 'alanfal-core' ), 'text' ),
					'_aad_cities'   => array( __( 'Main cities', 'alanfal-core' ), 'text' ),
					'_aad_facts'    => array( __( 'Facts', 'alanfal-core' ), 'rows', $pair ),
				),
				$geo,
				$seo
			);
		case 'aad_event':
			return array_merge(
				$star,
				array(
					'_aad_start'    => array( __( 'Starts (leave empty for "Date to be announced")', 'alanfal-core' ), 'datetime' ),
					'_aad_end'      => array( __( 'Ends', 'alanfal-core' ), 'datetime' ),
					'_aad_venue'    => array( __( 'Venue or "Online"', 'alanfal-core' ), 'text' ),
					'_aad_address'  => array( __( 'Address', 'alanfal-core' ), 'text' ),
					'_aad_join'     => array( __( 'Online meeting link (sent only in the registration email)', 'alanfal-core' ), 'text' ),
					'_aad_price'    => array( __( 'Price text, e.g. Free', 'alanfal-core' ), 'text' ),
					'_aad_capacity' => array( __( 'Seats (0 = no limit)', 'alanfal-core' ), 'number' ),
					'_aad_speaker'  => array( __( 'Speaker / host', 'alanfal-core' ), 'text' ),
					'_aad_closed'   => array( __( 'Close registration', 'alanfal-core' ), 'check' ),
					'_aad_icon'     => array( __( 'Icon (used when there is no picture)', 'alanfal-core' ), 'icon' ),
				),
				$seo
			);
		case 'aad_review':
			return array(
				'_aad_role'   => array( __( 'Service or company', 'alanfal-core' ), 'text' ),
				'_aad_rating' => array( __( 'Stars (1 to 5)', 'alanfal-core' ), 'number' ),
				'_aad_email'  => array( __( 'Email of the client (never shown on the website)', 'alanfal-core' ), 'text' ),
			);
		case 'post':
			return array_merge( $geo, $seo );
		case 'page':
			return $seo;
	}
	return array();
}

/** Clean one value according to its field type. Used by the form and by the importer. */
function aad_clean( $field, $v ) {
	switch ( $field[1] ) {
		case 'textarea':
			return sanitize_textarea_field( (string) $v );
		case 'lines':
			$v = is_array( $v ) ? $v : preg_split( '/\R/', (string) $v );
			return array_values( array_filter( array_map( 'sanitize_text_field', $v ), 'strlen' ) );
		case 'rows':
			$out = array();
			foreach ( (array) $v as $row ) {
				$r = array();
				foreach ( array_keys( $field[2] ) as $k ) {
					$x       = isset( $row[ $k ] ) && is_scalar( $row[ $k ] ) ? (string) $row[ $k ] : '';
					$r[ $k ] = 'url' === $k ? esc_url_raw( $x ) : sanitize_textarea_field( $x );
				}
				if ( '' !== trim( implode( '', $r ) ) ) {
					$out[] = $r;
				}
			}
			return $out;
		case 'slugs':
			return array_values( array_filter( array_map( 'sanitize_title', (array) $v ) ) );
		case 'slug':
			return sanitize_title( (string) $v );
		case 'icon':
			return sanitize_key( (string) $v );
		case 'number':
			return '' === $v ? '' : (string) absint( $v );
		case 'check':
			return $v ? '1' : '';
		case 'datetime':
			return preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', (string) $v ) ? str_replace( ' ', 'T', substr( $v, 0, 16 ) ) : '';
	}
	return sanitize_text_field( (string) $v );
}

add_action(
	'add_meta_boxes',
	function ( $type ) {
		if ( aad_fields( $type ) ) {
			add_meta_box( 'aad-details', 'page' === $type ? __( 'Search engines (SEO)', 'alanfal-core' ) : __( 'Details', 'alanfal-core' ), 'aad_meta_box', $type, 'normal', 'high' );
		}
	}
);

function aad_meta_box( $post ) {
	wp_nonce_field( 'aad_meta', 'aad_meta_nonce' );
	echo '<div class="aad-fields">';
	foreach ( aad_fields( $post->post_type ) as $key => $f ) {
		aad_field_html( $key, $f, get_post_meta( $post->ID, $key, true ) );
	}
	echo '</div>';
}

function aad_field_html( $key, $f, $v ) {
	$id = esc_attr( ltrim( $key, '_' ) );
	$n  = 'aad[' . esc_attr( $key ) . ']';
	echo '<div class="aad-field aad-field-' . esc_attr( $f[1] ) . '">';
	if ( 'check' === $f[1] ) {
		printf( '<label><input type="checkbox" name="%s" value="1"%s> %s</label></div>', esc_attr( $n ), checked( $v, '1', false ), esc_html( $f[0] ) );
		return;
	}
	printf( '<label for="%s"><strong>%s</strong></label>', esc_attr( $id ), esc_html( $f[0] ) );
	switch ( $f[1] ) {
		case 'textarea':
			printf( '<textarea id="%s" name="%s" rows="3">%s</textarea>', esc_attr( $id ), esc_attr( $n ), esc_textarea( $v ) );
			break;
		case 'lines':
			printf( '<textarea id="%s" name="%s" rows="4">%s</textarea>', esc_attr( $id ), esc_attr( $n ), esc_textarea( implode( "\n", (array) $v ) ) );
			break;
		case 'rows':
			echo '<div class="aad-rows" data-name="' . esc_attr( $n ) . '">';
			$rows = is_array( $v ) ? $v : array();
			foreach ( array_merge( $rows, array( '__tpl__' => array() ) ) as $i => $row ) {
				$tpl = '__tpl__' === $i;
				echo $tpl ? '<template>' : '';
				echo '<div class="aad-row">';
				foreach ( $f[2] as $k => $label ) {
					$name = $n . '[' . ( $tpl ? '__i__' : (int) $i ) . '][' . $k . ']';
					$val  = isset( $row[ $k ] ) ? $row[ $k ] : '';
					if ( in_array( $k, array( 'answer', 'summary' ), true ) ) {
						printf( '<textarea name="%s" rows="2" placeholder="%s" aria-label="%s">%s</textarea>', esc_attr( $name ), esc_attr( $label ), esc_attr( $label ), esc_textarea( $val ) );
					} else {
						printf( '<input type="text" name="%s" value="%s" placeholder="%s" aria-label="%s">', esc_attr( $name ), esc_attr( $val ), esc_attr( $label ), esc_attr( $label ) );
					}
				}
				echo '<button type="button" class="button-link aad-del" aria-label="' . esc_attr__( 'Remove', 'alanfal-core' ) . '">&times;</button></div>';
				echo $tpl ? '</template>' : '';
			}
			echo '</div><button type="button" class="button aad-add">' . esc_html__( 'Add row', 'alanfal-core' ) . '</button>';
			break;
		case 'icon':
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $n ) );
			foreach ( aad_icon_choices() as $k => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $v, $k, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;
		case 'slug':
		case 'slugs':
			$multi = 'slugs' === $f[1];
			printf( '<select id="%s" name="%s"%s>', esc_attr( $id ), esc_attr( $n . ( $multi ? '[]' : '' ) ), $multi ? ' multiple size="6"' : '' );
			echo $multi ? '' : '<option value="">-</option>';
			foreach ( aad_posts( $f[2] ) as $p ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $p->post_name ), selected( in_array( $p->post_name, (array) $v, true ), true, false ), esc_html( $p->post_title ) );
			}
			echo '</select>';
			break;
		default:
			$t = array(
				'number'   => 'number',
				'datetime' => 'datetime-local',
			);
			printf( '<input id="%s" type="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( isset( $t[ $f[1] ] ) ? $t[ $f[1] ] : 'text' ), esc_attr( $n ), esc_attr( $v ) );
	}
	echo '</div>';
}

add_action(
	'save_post',
	function ( $id, $post ) {
		static $busy = false;
		if ( $busy || ! isset( $_POST['aad_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['aad_meta_nonce'] ), 'aad_meta' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		// The box belongs to the post that is being edited, not to others saved in the same request.
		if ( ! isset( $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value goes through aad_clean().
		$in = isset( $_POST['aad'] ) ? wp_unslash( (array) $_POST['aad'] ) : array();
		foreach ( aad_fields( $post->post_type ) as $key => $f ) {
			$v = aad_clean( $f, isset( $in[ $key ] ) ? $in[ $key ] : ( in_array( $f[1], array( 'rows', 'slugs', 'lines' ), true ) ? array() : '' ) );
			if ( '' === $v || array() === $v ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $v ) );
			}
		}
		$busy = true;
		aad_sync_slug( $id );
		$busy = false;
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function () {
		$s = get_current_screen();
		if ( $s && ( 'post' === $s->base || false !== strpos( $s->id, 'aad' ) || false !== strpos( $s->id, 'alanfal' ) ) ) {
			wp_enqueue_style( 'aad-admin', AAD_URL . 'assets/admin.css', array(), AAD_VERSION );
			wp_enqueue_script( 'aad-admin', AAD_URL . 'assets/admin.js', array(), AAD_VERSION, true );
			wp_localize_script(
				'aad-admin',
				'aadAdmin',
				array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'aad_import' ),
				)
			);
		}
	}
);

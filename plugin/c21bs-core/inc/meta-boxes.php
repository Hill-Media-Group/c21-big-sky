<?php
/**
 * Classic meta boxes for agent and community details, plus a per-page SEO description.
 */
defined( 'ABSPATH' ) || exit;

function c21bs_agent_fields() {
	return array(
		'title'       => array( 'Job title', 'text', 'e.g. Broker/Owner, REALTOR®' ),
		'office'      => array( 'Office', 'select', '', array( 'polson' => 'Polson', 'plains' => 'Plains' ) ),
		'email'       => array( 'Lead email (contact form routes here)', 'email', '' ),
		'phone'       => array( 'Office phone', 'text', '' ),
		'mobile'      => array( 'Mobile phone', 'text', '' ),
		'license'     => array( 'Montana license #', 'text', '' ),
		'specialties' => array( 'Specialties (comma separated)', 'text', 'Waterfront, Ranch & Land, First-time Buyers' ),
		'languages'   => array( 'Languages (comma separated)', 'text', 'English' ),
		'areas'       => array( 'Areas served (comma separated)', 'text', 'Polson, Ronan, Big Arm' ),
		'website'     => array( 'Personal website', 'url', '' ),
		'facebook'    => array( 'Facebook URL', 'url', '' ),
		'instagram'   => array( 'Instagram URL', 'url', '' ),
		'linkedin'    => array( 'LinkedIn URL', 'url', '' ),
		'youtube'     => array( 'YouTube URL', 'url', '' ),
	);
}

function c21bs_community_fields() {
	return array(
		'quick_answer' => array( 'Quick answer (40–60 words, shown at the top and used for AI/answer engines)', 'textarea', 'What is it like to live in this town? Answer in two or three plain sentences.' ),
		'county'       => array( 'County', 'text', 'Lake County' ),
		'region'       => array( 'Region', 'text', 'Flathead Lake / Mission Valley' ),
		'population'   => array( 'Population (with source year)', 'text', '' ),
		'lat'          => array( 'Latitude', 'text', '' ),
		'lng'          => array( 'Longitude', 'text', '' ),
		'mls_url'      => array( 'MLS search link for this town', 'url', '' ),
		'highlights'   => array( 'At-a-glance facts (one per line, "Label: value")', 'textarea', "Schools: Polson School District\nNearest airport: Glacier Park International (FCA)" ),
		'faqs'         => array( 'FAQs (blank line between each. Format: Q: question / A: answer)', 'textarea', "Q: Is Polson a good place to live?\nA: ...\n\nQ: How far is Polson from Kalispell?\nA: ..." ),
	);
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'c21bs_agent', 'Agent Details', 'c21bs_render_fields_box', 'c21_agent', 'normal', 'high', array( 'fields' => c21bs_agent_fields() ) );
	add_meta_box( 'c21bs_community', 'Community Details', 'c21bs_render_fields_box', 'c21_community', 'normal', 'high', array( 'fields' => c21bs_community_fields() ) );
	if ( ! c21bs_seo_plugin_active() ) {
		add_meta_box( 'c21bs_seo', 'Search Appearance', 'c21bs_render_seo_box', array( 'page', 'post', 'c21_agent', 'c21_community' ), 'side', 'default' );
	}
} );

function c21bs_render_fields_box( $post, $box ) {
	wp_nonce_field( 'c21bs_save', 'c21bs_nonce' );
	echo '<table class="form-table" role="presentation">';
	foreach ( $box['args']['fields'] as $key => $f ) {
		$label = $f[0];
		$type  = $f[1];
		$ph    = $f[2] ?? '';
		$value = c21bs_meta( $post->ID, $key );
		$name  = 'c21bs[' . $key . ']';
		echo '<tr><th scope="row"><label for="c21bs_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			printf( '<textarea id="c21bs_%1$s" name="%2$s" rows="6" class="large-text" placeholder="%3$s">%4$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_attr( $ph ), esc_textarea( $value ) );
		} elseif ( 'select' === $type ) {
			printf( '<select id="c21bs_%1$s" name="%2$s"><option value="">Select</option>', esc_attr( $key ), esc_attr( $name ) );
			foreach ( $f[3] as $opt => $opt_label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $opt_label ) );
			}
			echo '</select>';
		} else {
			printf( '<input type="%1$s" id="c21bs_%2$s" name="%3$s" value="%4$s" class="regular-text" placeholder="%5$s">', esc_attr( $type ), esc_attr( $key ), esc_attr( $name ), esc_attr( $value ), esc_attr( $ph ) );
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

function c21bs_render_seo_box( $post ) {
	wp_nonce_field( 'c21bs_save', 'c21bs_nonce' );
	$title = c21bs_meta( $post->ID, 'seo_title' );
	$desc  = c21bs_meta( $post->ID, 'meta_description' );
	echo '<p><label for="c21bs_seo_title"><strong>SEO title</strong></label><input type="text" id="c21bs_seo_title" name="c21bs[seo_title]" value="' . esc_attr( $title ) . '" class="widefat" maxlength="70"></p>';
	echo '<p><label for="c21bs_meta_description"><strong>Meta description</strong> (150–160 characters)</label><textarea id="c21bs_meta_description" name="c21bs[meta_description]" rows="4" class="widefat" maxlength="200">' . esc_textarea( $desc ) . '</textarea></p>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['c21bs_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['c21bs_nonce'] ), 'c21bs_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$data   = isset( $_POST['c21bs'] ) && is_array( $_POST['c21bs'] ) ? wp_unslash( $_POST['c21bs'] ) : array();
	$fields = array();
	if ( 'c21_agent' === $post->post_type ) {
		$fields = c21bs_agent_fields();
	} elseif ( 'c21_community' === $post->post_type ) {
		$fields = c21bs_community_fields();
	}
	$fields['seo_title']        = array( '', 'text' );
	$fields['meta_description'] = array( '', 'textarea' );

	foreach ( $fields as $key => $f ) {
		if ( ! array_key_exists( $key, $data ) ) {
			continue;
		}
		$raw = $data[ $key ];
		switch ( $f[1] ) {
			case 'email':
				$val = sanitize_email( $raw );
				break;
			case 'url':
				$val = esc_url_raw( $raw );
				break;
			case 'textarea':
				$val = sanitize_textarea_field( $raw );
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, '_c21_' . $key, $val );
	}
}, 10, 2 );

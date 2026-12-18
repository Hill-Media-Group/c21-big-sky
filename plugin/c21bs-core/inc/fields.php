<?php
/**
 * Custom fields for agents, communities and per-page SEO, registered with ACF Pro.
 *
 * Values are stored as post meta named c21_{key}; c21bs_meta() reads them.
 */
defined( 'ABSPATH' ) || exit;

function c21bs_agent_fields() {
	return array(
		'title'       => array( 'Job title', 'text', 'e.g. Broker/Owner, REALTOR®' ),
		'intro'          => array( 'Short intro under the name (one or two sentences in their own words)', 'textarea', '' ),
		'about_headline' => array( 'About section headline (in their voice)', 'text', '' ),
		'years'          => array( 'Years figure (e.g. 30+)', 'text', '' ),
		'years_label'    => array( 'Years label', 'text', 'Years in real estate' ),
		'office'      => array( 'Office', 'post_object', '', 'c21_office' ),
		'email'       => array( 'Lead email (contact form routes here)', 'email', '' ),
		'phone'       => array( 'Office phone', 'text', '' ),
		'mobile'      => array( 'Mobile phone', 'text', '' ),
		'license'     => array( 'Montana license #', 'text', '' ),
		'specialties' => array( 'Specialties (comma separated)', 'text', 'Waterfront, Ranch & Land, First-time Buyers' ),
		'languages'   => array( 'Languages (comma separated)', 'text', 'English' ),
		'areas'       => array( 'Areas served (comma separated)', 'text', 'Polson, Ronan, Big Arm' ),
		'interests'   => array( 'Interests and local activities (comma separated, optional)', 'text', 'Fly fishing, Hunting, Boating on Flathead Lake' ),
		'designations' => array( 'Designations and certifications (comma separated, optional)', 'text', 'e.g. ABR, GRI, CRS' ),
		'approach'    => array( 'How they work with clients (optional, 3 or 4 points, one per line, "Title: one or two sentences")', 'textarea', "Straight answers: I will tell you what I would want to know about a property, including the parts that are not in the listing." ),
		'involvement' => array( 'Community involvement (optional; blank line between each. First line: organization or event. Second line: their role and years. Then a sentence or two.)', 'textarea', "Polson Youth Hockey\nVolunteer coach since 2015\nCoaches the under-12 team every winter." ),
		'involvement_photos' => array( 'Community involvement photos (optional, up to 6)', 'gallery', '' ),
		'community'   => array( 'Community ties (optional: years in the area, local groups, what they love about living here)', 'textarea', 'Raised in Polson, coaches youth hockey, has fished the Flathead for 30 years.' ),
		'agent_faqs'       => array( 'Questions they hear most from people moving here (blank line between each. Format: Q: question / A: answer)', 'textarea', "Q: Is lakefront worth the premium?\nA: ..." ),
		'listings_url'     => array( 'Link to all of their listings (MLS/IDX search)', 'url', '' ),
		'listings_embed'   => array( 'Their listings: Optima Express shortcode for this agent (build it under Optima Express > Shortcodes: listing gallery, agent listings) or other IDX embed code', 'textarea', '' ),
		'reviews'          => array( 'Client reviews (blank line between each. Review text, then a last line starting with a dash for the name, e.g. - Sarah, moved from Denver)', 'textarea', '' ),
		'reviews_url'      => array( 'Link to all reviews (leave empty to use the office Google Business Profile)', 'url', '' ),
		'contact_headline' => array( 'Contact section headline', 'text', 'Thinking about Polson or the lake? Start with a question.' ),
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
		'elevation'    => array( 'Elevation', 'text', 'e.g. 3,000 ft' ),
		'distances'    => array( 'Drive times (one per line, "Town: miles · minutes")', 'textarea', "Kalispell: [#] mi · [#] min\nMissoula: [#] mi · [#] min" ),
		'town_office'  => array( 'Office for this town (blank: the closest office)', 'post_object', '', 'c21_office' ),
		'lat'          => array( 'Latitude', 'text', '' ),
		'lng'          => array( 'Longitude', 'text', '' ),
		'mls_url'      => array( 'MLS search link for this town', 'url', '' ),
		'highlights'   => array( 'At-a-glance facts (one per line, "Label: value")', 'textarea', "Schools: Polson School District\nNearest airport: Glacier Park International (FCA)" ),
		'resources'    => array( 'Key local resources (one per line, "Label | https://official-site"). Official sites only: city, schools, hospital, chamber, county, parks.', 'textarea', 'City of Polson | https://www.cityofpolson.com/' ),
		'season_spring' => array( 'A year here: spring', 'textarea', '' ),
		'season_summer' => array( 'A year here: summer', 'textarea', '' ),
		'season_fall'   => array( 'A year here: fall', 'textarea', '' ),
		'season_winter' => array( 'A year here: winter', 'textarea', '' ),
		'market_summary' => array( 'Housing market summary (dated, updated monthly)', 'textarea', '' ),
		'market_median'  => array( 'Median sale price', 'text', '$' ),
		'market_dom'     => array( 'Days on market', 'text', '' ),
		'market_active'  => array( 'Homes for sale now', 'text', '' ),
		'market_source'  => array( 'Market data source', 'text', 'e.g. the MLS name' ),
		'market_date'    => array( 'Market data month', 'text', 'Month Year' ),
		'faqs'         => array( 'FAQs (blank line between each. Format: Q: question / A: answer)', 'textarea', "Q: Is Polson a good place to live?\nA: ...\n\nQ: How far is Polson from Kalispell?\nA: ..." ),
	);
}

function c21bs_seo_fields() {
	return array(
		'seo_title'        => array( 'SEO title', 'text', '', null, 70 ),
		'meta_description' => array( 'Meta description (150–160 characters)', 'textarea', '', null, 200 ),
	);
}

/**
 * Convert the plugin's field definitions to ACF field arrays.
 */
function c21bs_acf_fields( $defs ) {
	$out = array();
	foreach ( $defs as $key => $f ) {
		$field = array(
			'key'         => 'field_c21_' . $key,
			'name'        => 'c21_' . $key,
			'label'       => $f[0],
			'type'        => $f[1],
			'placeholder' => $f[2] ?? '',
		);
		if ( 'select' === $f[1] ) {
			$field['choices']       = $f[3];
			$field['allow_null']    = 1;
			$field['return_format'] = 'value';
			unset( $field['placeholder'] );
		}
		if ( 'post_object' === $f[1] ) {
			$field['post_type']     = array( $f[3] );
			$field['allow_null']    = 1;
			$field['multiple']      = 0;
			$field['ui']            = 1;
			$field['return_format'] = 'id';
			unset( $field['placeholder'] );
		}
		if ( 'gallery' === $f[1] ) {
			$field['return_format'] = 'id';
			$field['max']           = 6;
			$field['preview_size']  = 'medium';
			unset( $field['placeholder'] );
		}
		if ( 'textarea' === $f[1] ) {
			$field['rows']      = 6;
			$field['new_lines'] = '';
		}
		if ( ! empty( $f[4] ) ) {
			$field['maxlength'] = $f[4];
		}
		$out[] = $field;
	}
	return $out;
}

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( array(
		'key'        => 'group_c21_agent',
		'title'      => 'Agent Details',
		'fields'     => c21bs_acf_fields( c21bs_agent_fields() ),
		'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_agent' ) ) ),
		'position'   => 'normal',
		'menu_order' => 0,
	) );
	acf_add_local_field_group( array(
		'key'        => 'group_c21_community',
		'title'      => 'Community Details',
		'fields'     => c21bs_acf_fields( c21bs_community_fields() ),
		'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_community' ) ) ),
		'position'   => 'normal',
		'menu_order' => 0,
	) );
	acf_add_local_field_group( array(
		'key'        => 'group_c21_page',
		'title'      => 'Page FAQs',
		'fields'     => c21bs_acf_fields( array(
			'page_faqs' => array( 'FAQs (blank line between each. Format: Q: question / A: answer). Shown in the page’s questions section and marked up for Google.', 'textarea', "Q: How far is the nearest airport?\nA: ..." ),
		) ),
		'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ) ),
		'position'   => 'normal',
		'menu_order' => 5,
	) );
	if ( ! c21bs_seo_plugin_active() ) {
		$location = array();
		foreach ( array( 'page', 'post', 'c21_agent', 'c21_community', 'c21_office' ) as $type ) {
			$location[] = array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $type ) );
		}
		acf_add_local_field_group( array(
			'key'      => 'group_c21_seo',
			'title'    => 'Search Appearance',
			'fields'   => c21bs_acf_fields( c21bs_seo_fields() ),
			'location' => $location,
			'position' => 'side',
		) );
	}
} );

/**
 * Save a field value; uses ACF when active so the field reference is stored too.
 */
function c21bs_update_meta( $post_id, $key, $value ) {
	if ( function_exists( 'update_field' ) ) {
		return update_field( 'field_c21_' . $key, $value, $post_id );
	}
	return update_post_meta( $post_id, 'c21_' . $key, $value );
}

/**
 * One-time move of values saved by the old meta boxes (_c21_{key}) to ACF storage.
 */
add_action( 'init', function () {
	if ( (int) get_option( 'c21bs_meta_version', 1 ) >= 2 ) {
		return;
	}
	global $wpdb;
	$keys = array_keys( c21bs_agent_fields() + c21bs_community_fields() + c21bs_seo_fields() );
	foreach ( $keys as $key ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", '_c21_' . $key ) );
		foreach ( $rows as $row ) {
			if ( 0 === strpos( (string) $row->meta_value, 'field_c21_' ) ) {
				continue;
			}
			update_post_meta( $row->post_id, 'c21_' . $key, $row->meta_value );
			update_post_meta( $row->post_id, '_c21_' . $key, 'field_c21_' . $key );
		}
	}
	update_option( 'c21bs_meta_version', 2 );
}, 5 );

add_action( 'admin_notices', function () {
	if ( defined( 'ACF_PRO' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>Century 21 Big Sky:</strong> Advanced Custom Fields Pro is not active. Agent, community and SEO fields will not show in the editor until it is.</p></div>';
} );

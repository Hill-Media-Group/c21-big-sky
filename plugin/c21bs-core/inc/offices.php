<?php
/**
 * Offices (/offices/polson-office/). Each office is its own post with its own page.
 * Agents link to an office through their Office field (stores the office post ID).
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'c21_office', array(
		'labels'        => array(
			'name'          => 'Offices',
			'singular_name' => 'Office',
			'add_new_item'  => 'Add New Office',
			'edit_item'     => 'Edit Office',
			'all_items'     => 'All Offices',
			'menu_name'     => 'Offices',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => 'offices',
		'rewrite'       => array( 'slug' => 'offices', 'with_front' => false ),
		'menu_icon'     => 'dashicons-building',
		'menu_position' => 19,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ),
	) );
} );

function c21bs_office_fields() {
	return array(
		'business_name' => array( 'Business name (as it appears on the Google Business Profile)', 'text', 'Century 21 Big Sky Real Estate' ),
		'street'        => array( 'Street address', 'text', '' ),
		'city'          => array( 'City', 'text', 'Polson' ),
		'state'         => array( 'State', 'text', 'MT' ),
		'zip'           => array( 'ZIP', 'text', '' ),
		'phone'         => array( 'Phone', 'text', '' ),
		'email'         => array( 'Email', 'email', '' ),
		'hours'         => array( 'Hours (one rule per line, e.g. Mo-Fr 09:00-17:00)', 'textarea', 'Mo-Fr 09:00-17:00' ),
		'lat'           => array( 'Latitude', 'text', '' ),
		'lng'           => array( 'Longitude', 'text', '' ),
		'map_url'       => array( 'Directions link (Google Maps)', 'url', '' ),
		'gbp_url'       => array( 'Google Business Profile link', 'url', '' ),
	);
}

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( array(
		'key'        => 'group_c21_office',
		'title'      => 'Office Details',
		'fields'     => c21bs_acf_fields( c21bs_office_fields() ),
		'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_office' ) ) ),
		'position'   => 'normal',
		'menu_order' => 0,
	) );
} );

/**
 * Published offices, keyed by city slug (polson, plains), in menu order.
 * Falls back to the office details in Settings > Big Sky Site until office posts exist.
 *
 * @return array<string, array>
 */
function c21bs_offices( $refresh = false ) {
	static $cache = null;
	if ( null !== $cache && ! $refresh ) {
		return $cache;
	}
	$cache = array();
	$posts = get_posts( array(
		'post_type'        => 'c21_office',
		'post_status'      => 'publish',
		'numberposts'      => 20,
		'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'suppress_filters' => false,
	) );
	foreach ( $posts as $p ) {
		$o = array();
		foreach ( array_keys( c21bs_office_fields() ) as $k ) {
			$o[ $k ] = (string) c21bs_meta( $p->ID, $k );
		}
		$o['state'] = $o['state'] ?: 'MT';
		$o['name']  = $o['business_name'] ?: $p->post_title;
		$o['title'] = $p->post_title;
		$o['id']    = $p->ID;
		$o['url']   = get_permalink( $p );
		$o['key']   = sanitize_title( $o['city'] ?: preg_replace( '/-office$/', '', $p->post_name ) );
		$cache[ $o['key'] ] = $o;
	}
	if ( ! $cache ) {
		$opts = c21bs_settings();
		foreach ( array( 'polson', 'plains' ) as $key ) {
			$o = $opts['offices'][ $key ] ?? array();
			if ( empty( $o['name'] ) ) {
				continue;
			}
			$cache[ $key ] = $o + array( 'business_name' => $o['name'], 'gbp_url' => '', 'title' => $o['city'] . ' Office', 'id' => 0, 'url' => '', 'key' => $key );
		}
	}
	return $cache;
}

/**
 * Find an office by post ID or city slug. Accepts old agent values ("polson") too.
 */
function c21bs_office_for( $value ) {
	if ( '' === (string) $value || null === $value ) {
		return null;
	}
	foreach ( c21bs_offices() as $key => $o ) {
		if ( ( is_numeric( $value ) && $o['id'] && (int) $value === (int) $o['id'] ) || sanitize_key( (string) $value ) === $key ) {
			return $o;
		}
	}
	return null;
}

function c21bs_agent_office( $agent_id ) {
	return c21bs_office_for( c21bs_meta( $agent_id, 'office' ) );
}

/**
 * Agent meta values that mean "this office": its post ID and its old slug.
 */
function c21bs_office_match_values( $o ) {
	return array_values( array_filter( array( $o['id'] ? (string) $o['id'] : '', $o['key'] ) ) );
}

// Admin list: city and number of agents.
add_filter( 'manage_c21_office_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['c21_phone']  = 'Phone';
			$new['c21_agents'] = 'Agents';
		}
	}
	return $new;
} );
add_action( 'manage_c21_office_posts_custom_column', function ( $col, $post_id ) {
	if ( 'c21_phone' === $col ) {
		echo esc_html( c21bs_meta( $post_id, 'phone' ) );
	}
	if ( 'c21_agents' === $col ) {
		$o = c21bs_office_for( $post_id );
		if ( $o ) {
			$q = new WP_Query( array(
				'post_type'      => 'c21_agent',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( array( 'key' => 'c21_office', 'value' => c21bs_office_match_values( $o ), 'compare' => 'IN' ) ),
			) );
			printf( '<a href="%s">%d</a>', esc_url( admin_url( 'edit.php?post_type=c21_agent' ) ), count( $q->posts ) );
		}
	}
}, 10, 2 );

/**
 * [c21_office_agents]: on an office page, the agents linked to that office.
 */
add_action( 'init', function () {
	add_shortcode( 'c21_office_agents', function () {
		$o = c21bs_office_for( c21bs_current_id() );
		if ( ! $o ) {
			return '';
		}
		$grid = c21bs_sc_agents( array( 'office' => $o['id'] ? $o['id'] : $o['key'] ) );
		if ( ! $grid ) {
			return current_user_can( 'edit_posts' ) ? '<p class="c21-admin-note">Editor note: no agents are linked to this office yet. Set the Office field on each agent.</p>' : '';
		}
		return '<h2 class="wp-block-heading">Agents in our ' . esc_html( $o['city'] ) . ' office</h2>' . $grid;
	} );
	add_shortcode( 'c21_office_map', function () {
		$o = c21bs_office_for( c21bs_current_id() );
		if ( ! $o || ! $o['lat'] || ! $o['lng'] ) {
			return '';
		}
		$lat  = (float) $o['lat'];
		$lng  = (float) $o['lng'];
		$bbox = implode( ',', array( $lng - 0.02, $lat - 0.01, $lng + 0.02, $lat + 0.01 ) );
		$src  = add_query_arg( array( 'bbox' => $bbox, 'layer' => 'mapnik', 'marker' => $lat . ',' . $lng ), 'https://www.openstreetmap.org/export/embed.html' );
		return '<div class="c21-map"><iframe title="' . esc_attr( 'Map of the ' . $o['title'] ) . '" src="' . esc_url( $src ) . '" loading="lazy" referrerpolicy="no-referrer"></iframe></div>';
	} );
} );

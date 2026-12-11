<?php
/**
 * Agents (/agents/name/) and Communities (/communities/town-mt/).
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'c21bs_register_post_types' );

function c21bs_register_post_types() {
	register_post_type( 'c21_agent', array(
		'labels'        => array(
			'name'          => 'Agents',
			'singular_name' => 'Agent',
			'add_new_item'  => 'Add New Agent',
			'edit_item'     => 'Edit Agent',
			'all_items'     => 'All Agents',
			'menu_name'     => 'Agents',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => 'agents',
		'rewrite'       => array( 'slug' => 'agents', 'with_front' => false ),
		'menu_icon'     => 'dashicons-businessperson',
		'menu_position' => 20,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ),
	) );

	register_post_type( 'c21_community', array(
		'labels'        => array(
			'name'          => 'Communities',
			'singular_name' => 'Community',
			'add_new_item'  => 'Add New Community',
			'edit_item'     => 'Edit Community',
			'all_items'     => 'All Communities',
			'menu_name'     => 'Communities',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => 'communities',
		'rewrite'       => array( 'slug' => 'communities', 'with_front' => false ),
		'menu_icon'     => 'dashicons-location-alt',
		'menu_position' => 21,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ),
	) );
}

// Archives list in menu order, then title.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( array( 'c21_agent', 'c21_community', 'c21_office' ) ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		$q->set( 'posts_per_page', 100 );
	}
} );

// Admin list columns.
add_filter( 'manage_c21_agent_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['c21_office'] = 'Office';
			$new['c21_email']  = 'Lead email';
		}
	}
	return $new;
} );
add_action( 'manage_c21_agent_posts_custom_column', function ( $col, $post_id ) {
	if ( 'c21_office' === $col ) {
		$o = c21bs_agent_office( $post_id );
		echo $o ? ( $o['id'] ? '<a href="' . esc_url( get_edit_post_link( $o['id'] ) ) . '">' . esc_html( $o['title'] ) . '</a>' : esc_html( $o['title'] ) ) : '&mdash;';
	}
	if ( 'c21_email' === $col ) {
		$email = c21bs_meta( $post_id, 'email' );
		echo $email ? esc_html( $email ) : '<strong style="color:#b32d2e">Missing: leads go to office</strong>';
	}
}, 10, 2 );

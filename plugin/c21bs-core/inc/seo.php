<?php
/**
 * Lightweight SEO output when no SEO plugin is active, plus /llms.txt for answer engines.
 */
defined( 'ABSPATH' ) || exit;

function c21bs_meta_description( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_queried_object_id();
	$desc    = $post_id ? c21bs_meta( $post_id, 'meta_description' ) : '';
	if ( ! $desc && $post_id && is_singular() ) {
		$desc = c21bs_meta( $post_id, 'quick_answer' );
		if ( ! $desc ) {
			$post = get_post( $post_id );
			$desc = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		}
	}
	if ( ! $desc && is_post_type_archive( 'c21_community' ) ) {
		$desc = 'Explore Polson, Plains, Hot Springs, Ronan and nearby Northwest Montana communities with local guides from Century 21 Big Sky.';
	}
	if ( ! $desc && is_post_type_archive( 'c21_agent' ) ) {
		$desc = 'Meet the Century 21 Big Sky real estate agents serving Polson, Plains and Northwest Montana.';
	}
	if ( ! $desc ) {
		$desc = get_bloginfo( 'description' );
	}
	$desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) );
	return mb_strlen( $desc ) > 160 ? rtrim( mb_substr( $desc, 0, 157 ), " ,.;:" ) . '…' : $desc;
}

// Custom SEO title.
add_filter( 'pre_get_document_title', function ( $title ) {
	if ( c21bs_seo_plugin_active() || ! is_singular() ) {
		return $title;
	}
	$custom = c21bs_meta( get_queried_object_id(), 'seo_title' );
	return $custom ? $custom : $title;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	if ( c21bs_seo_plugin_active() ) {
		return $parts;
	}
	if ( is_singular( 'c21_community' ) ) {
		$parts['title'] = get_the_title() . ' Real Estate & Community Guide';
	} elseif ( is_singular( 'c21_agent' ) ) {
		$title          = c21bs_meta( get_queried_object_id(), 'title' );
		$parts['title'] = get_the_title() . ( $title ? ', ' . $title : '' );
	} elseif ( is_post_type_archive( 'c21_community' ) ) {
		$parts['title'] = 'Northwest Montana Communities';
	} elseif ( is_post_type_archive( 'c21_agent' ) ) {
		$parts['title'] = 'Our Agents';
	}
	return $parts;
} );

add_action( 'wp_head', function () {
	if ( c21bs_seo_plugin_active() ) {
		return;
	}
	$desc  = c21bs_meta_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : ( is_post_type_archive() ? get_post_type_archive_link( get_query_var( 'post_type' ) ) : home_url( add_query_arg( array() ) ) );
	$image = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : get_site_icon_url( 512 );

	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( is_post_type_archive() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 2 );

// Keep thin utility URLs out of the index.
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_search() || is_author() || is_date() || is_attachment() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

// Agents and communities in the core sitemap get priority ordering by menu order.
add_filter( 'wp_sitemaps_users_pre_url_list', '__return_empty_array' );
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/* --------------------------------------------------------------------------
 * /llms.txt: a plain-text map of the site for AI answer engines.
 * ------------------------------------------------------------------------ */
add_action( 'init', function () {
	add_rewrite_rule( '^llms\.txt$', 'index.php?c21bs_llms=1', 'top' );
} );
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'c21bs_llms';
	return $vars;
} );
add_filter( 'redirect_canonical', function ( $redirect ) {
	return get_query_var( 'c21bs_llms' ) ? false : $redirect;
} );
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'c21bs_llms' ) ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo c21bs_llms_txt(); // phpcs:ignore
	exit;
} );

function c21bs_llms_txt() {
	$lines   = array();
	$lines[] = '# ' . get_bloginfo( 'name' );
	$lines[] = '';
	$lines[] = '> ' . wp_strip_all_tags( get_bloginfo( 'description' ) );
	$lines[] = '';
	$offices = c21bs_offices();
	if ( $offices ) {
		$lines[] = '## Offices';
		foreach ( $offices as $o ) {
			$lines[] = '- ' . $o['name'] . ': ' . trim( $o['street'] . ', ' . $o['city'] . ', ' . $o['state'] . ' ' . $o['zip'], ', ' ) . ( $o['phone'] ? ' | ' . $o['phone'] : '' );
		}
		$lines[] = '';
	}
	$sections = array(
		'Key pages'   => array( 'post_type' => 'page' ),
		'Communities' => array( 'post_type' => 'c21_community' ),
		'Agents'      => array( 'post_type' => 'c21_agent' ),
	);
	foreach ( $sections as $label => $args ) {
		$posts = get_posts( array_merge( $args, array( 'posts_per_page' => 100, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) );
		if ( ! $posts ) {
			continue;
		}
		$lines[] = '## ' . $label;
		foreach ( $posts as $p ) {
			if ( get_post_meta( $p->ID, '_c21_noindex', true ) ) {
				continue;
			}
			$desc    = c21bs_meta_description( $p->ID );
			$lines[] = '- [' . $p->post_title . '](' . get_permalink( $p ) . ')' . ( $desc ? ': ' . $desc : '' );
		}
		$lines[] = '';
	}
	return implode( "\n", $lines );
}

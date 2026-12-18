<?php
/**
 * Sections for the Plan Your Move, Move to Montana, Search Homes, Sell and Agents pages.
 *
 * [c21_plan_steps]          Three ways to start: guide, community, agent
 * [c21_community_links]     Community cards (published towns) and the other towns by name
 * [c21_next_steps]          What happens after you send the form
 * [c21_toc]                 "In this guide" contents from the page's H2s
 * [c21_page_faq]            The page's FAQs (Page FAQs field), with FAQPage schema
 * [c21_guide_nav]           Previous / next chapter links on relocation guide chapters
 * [c21_search_categories]   Photo tiles for the main kinds of property
 * [c21_sell_steps]          How a listing works, step by step
 * [c21_agents_offices]      Agents grouped by office, with the office card beside them
 */
defined( 'ABSPATH' ) || exit;

/**
 * URL of a page by path, or a fallback.
 */
function c21bs_page_url( $path, $fallback = '' ) {
	$p = get_page_by_path( $path );
	return ( $p && 'publish' === $p->post_status ) ? get_permalink( $p ) : ( $fallback ? $fallback : home_url( '/' . trim( $path, '/' ) . '/' ) );
}

function c21bs_numbered_cards( $items, $class = '' ) {
	$out = '<ol class="c21-steps ' . esc_attr( $class ) . '">';
	foreach ( array_values( $items ) as $i => $it ) {
		$tag  = ! empty( $it['url'] ) ? 'a' : 'div';
		$href = ! empty( $it['url'] ) ? ' href="' . esc_url( $it['url'] ) . '"' : '';
		$out .= '<li class="c21-steps__item"><' . $tag . ' class="c21-steps__card"' . $href . '>'
			. '<span class="c21-steps__num">' . sprintf( '%02d', $i + 1 ) . '</span>'
			. '<span class="c21-h3">' . esc_html( $it['title'] ) . '</span>'
			. '<span class="c21-steps__text">' . esc_html( $it['text'] ) . '</span>'
			. ( ! empty( $it['cta'] ) ? '<span class="c21-link">' . esc_html( $it['cta'] ) . '</span>' : '' )
			. '</' . $tag . '></li>';
	}
	return $out . '</ol>';
}

function c21bs_sc_plan_steps() {
	return c21bs_numbered_cards( array(
		array( 'title' => 'Read the relocation guide', 'text' => 'Wells, winter, property taxes, schools and land rules. The questions people ask before they move, answered straight.', 'cta' => 'Move to Montana guide', 'url' => c21bs_page_url( 'move-to-montana' ) ),
		array( 'title' => 'Pick a community', 'text' => 'Lake towns, river valleys and ranch country each live differently. See what daily life looks like in each one.', 'cta' => 'Explore communities', 'url' => get_post_type_archive_link( 'c21_community' ) ),
		array( 'title' => 'Talk to a local agent', 'text' => 'Tell us where you are coming from and what you are after. An agent who lives here writes back with real answers.', 'cta' => 'Send us a note', 'url' => '#plan' ),
	), 'c21-steps--three' );
}

function c21bs_sc_next_steps() {
	return c21bs_numbered_cards( array(
		array( 'title' => 'You tell us where you are coming from', 'text' => 'Your timeline, the kind of place you want and any questions. A few lines is plenty.' ),
		array( 'title' => 'A local agent writes back', 'text' => 'Someone from the Polson or Plains office, matched to the area you are looking at. No automated drip.' ),
		array( 'title' => 'We plan a visit or a video tour', 'text' => 'Tour homes in person, or walk them on video before you book a flight.' ),
		array( 'title' => 'You find the right place', 'text' => 'From the first showing to closing, with the local knowledge out-of-state buyers need.' ),
	), 'c21-steps--four' );
}

function c21bs_sc_community_links( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => 8 ), $atts );
	$posts = get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => (int) $atts['limit'], 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true ) );
	$out   = '<div class="c21-community-links">';
	foreach ( $posts as $p ) {
		$town   = function_exists( 'c21bs_community_town' ) ? c21bs_community_town( $p->ID ) : $p->post_title;
		$county = c21bs_meta( $p->ID, 'county' );
		$out   .= '<a class="c21-community-link" href="' . esc_url( get_permalink( $p ) ) . '">'
			. c21bs_card_photo( $p, $town, 'medium_large', $town . ', Montana', 'town-' . sanitize_title( $town ) )
			. '<span class="c21-community-link__body"><span class="c21-h3">' . esc_html( $town ) . '</span>'
			. ( $county ? '<span class="c21-eyebrow">' . esc_html( $county ) . '</span>' : '' ) . '</span></a>';
	}
	$out .= '</div>';
	return $out . '<p class="c21-meta c21-community-links__all"><a class="c21-link" href="' . esc_url( get_post_type_archive_link( 'c21_community' ) ) . '">All communities we serve</a></p>';
}

/* ---------------------------------------------------------------------
 * Contents and FAQs for any page
 * ------------------------------------------------------------------- */

// H2s on pages get ids so the contents can link to them (communities already do this).
add_filter( 'render_block_core/heading', function ( $html ) {
	if ( ! is_page() || ! preg_match( '/^\s*<h2\b/i', $html ) || preg_match( '/^\s*<h2\b[^>]*\bid=/i', $html ) ) {
		return $html;
	}
	if ( ! preg_match( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $m ) ) {
		return $html;
	}
	$slug = sanitize_title( wp_strip_all_tags( $m[1] ) );
	return $slug ? preg_replace( '/<h2\b/i', '<h2 id="' . esc_attr( $slug ) . '"', $html, 1 ) : $html;
} );

function c21bs_sc_toc( $atts ) {
	$atts = shortcode_atts( array( 'label' => 'In this guide' ), $atts );
	$id   = get_queried_object_id();
	if ( ! $id ) {
		return '';
	}
	$html  = do_blocks( (string) get_post_field( 'post_content', $id ) );
	$items = array();
	if ( preg_match_all( '/<h2\b[^>]*\bid="([^"]+)"[^>]*>(.*?)<\/h2>/is', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $h ) {
			$items[ $h[1] ] = wp_strip_all_tags( $h[2] );
		}
	}
	if ( c21bs_page_faqs( $id ) ) {
		$items['faq'] = 'Questions';
	}
	if ( count( $items ) < 2 ) {
		return '';
	}
	$out = '<nav class="c21-toc" aria-label="' . esc_attr( $atts['label'] ) . '"><p class="c21-eyebrow">' . esc_html( $atts['label'] ) . '</p><ul>';
	foreach ( $items as $anchor => $label ) {
		$out .= '<li><a href="#' . esc_attr( $anchor ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $out . '</ul></nav>';
}

/**
 * FAQs saved on a page (not the front page), placeholders held back.
 */
function c21bs_page_faqs( $id ) {
	$all = c21bs_parse_faqs( c21bs_meta( $id, 'page_faqs' ) );
	return array_values( array_filter( $all, fn( $f ) => false === strpos( $f['q'] . $f['a'], '[' ) ) );
}

function c21bs_sc_page_faq( $atts ) {
	$atts = shortcode_atts( array( 'title' => 'Questions people ask' ), $atts );
	$id   = get_queried_object_id();
	$faqs = $id ? c21bs_page_faqs( $id ) : array();
	if ( ! $faqs ) {
		return c21bs_editor_note( 'add questions and answers in this page’s FAQs field to show a questions section here.' );
	}
	$out = '<section id="faq" class="c21-page-faq" aria-labelledby="faq-h"><h2 id="faq-h" class="c21-h1">' . esc_html( $atts['title'] ) . '</h2><div class="c21-qa">';
	foreach ( $faqs as $f ) {
		$out .= '<div class="c21-qa__item"><h3 class="c21-h3">' . esc_html( $f['q'] ) . '</h3><p>' . esc_html( $f['a'] ) . '</p></div>';
	}
	return $out . '</div></section>';
}

add_filter( 'c21bs_schema_graph', function ( $graph ) {
	if ( ! is_page() || is_front_page() ) {
		return $graph;
	}
	$id   = get_queried_object_id();
	$faqs = c21bs_page_faqs( $id );
	if ( $faqs ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink( $id ) . '#faq',
			'mainEntity' => array_map( fn( $f ) => array(
				'@type'          => 'Question',
				'name'           => $f['q'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
			), $faqs ),
		);
	}
	// Guide chapters are articles with a modified date, so answer engines can tell how fresh they are.
	$parent = (int) wp_get_post_parent_id( $id );
	if ( $parent && 'move-to-montana' === get_post_field( 'post_name', $parent ) ) {
		$graph[] = array(
			'@type'         => 'Article',
			'@id'           => get_permalink( $id ) . '#article',
			'headline'      => get_the_title( $id ),
			'datePublished' => get_the_date( 'c', $id ),
			'dateModified'  => get_the_modified_date( 'c', $id ),
			'author'        => array( '@id' => home_url( '/#organization' ) ),
			'publisher'     => array( '@id' => home_url( '/#organization' ) ),
			'mainEntityOfPage' => get_permalink( $id ),
		);
	}
	return $graph;
} );

/**
 * [c21_guide_nav]: chapter number, and previous / next chapter on guide chapter pages.
 */
function c21bs_guide_position() {
	$id   = get_queried_object_id();
	$slug = get_post_field( 'post_name', $id );
	$keys = array_keys( c21bs_guide_chapters() );
	$i    = array_search( $slug, $keys, true );
	return false === $i ? null : array( $i, $keys );
}

function c21bs_sc_guide_eyebrow() {
	$pos = c21bs_guide_position();
	return '<p class="c21-eyebrow c21-hero__eyebrow">Move to Montana' . ( $pos ? ' · Chapter ' . sprintf( '%02d', $pos[0] + 1 ) . ' of ' . count( $pos[1] ) : '' ) . '</p>';
}

function c21bs_sc_guide_nav() {
	$pos = c21bs_guide_position();
	if ( ! $pos ) {
		return '';
	}
	list( $i, $keys ) = $pos;
	$ch   = c21bs_guide_chapters();
	$link = function ( $j, $dir ) use ( $keys, $ch ) {
		if ( ! isset( $keys[ $j ] ) ) {
			return '<span></span>';
		}
		return '<a class="c21-guide-nav__link c21-guide-nav__link--' . $dir . '" href="' . esc_url( c21bs_page_url( 'move-to-montana/' . $keys[ $j ] ) ) . '">'
			. '<span class="c21-eyebrow">' . ( 'prev' === $dir ? 'Previous chapter' : 'Next chapter' ) . '</span>'
			. '<span class="c21-h3">' . esc_html( $ch[ $keys[ $j ] ][0] ) . '</span></a>';
	};
	return '<nav class="c21-guide-nav" aria-label="Guide chapters">' . $link( $i - 1, 'prev' )
		. '<a class="c21-guide-nav__all c21-link" href="' . esc_url( c21bs_page_url( 'move-to-montana' ) ) . '">All chapters</a>'
		. $link( $i + 1, 'next' ) . '</nav>';
}

/* ---------------------------------------------------------------------
 * Search homes and sell
 * ------------------------------------------------------------------- */

function c21bs_sc_search_categories() {
	$s     = function_exists( 'c21bs_settings' ) ? c21bs_settings() : array();
	$base  = c21bs_page_url( 'search-homes' );
	$tiles = array(
		array( 'Waterfront', 'Lake and river frontage', 'town-polson' ),
		array( 'Farms and ranches', 'Acreage, pasture and outbuildings', 'town-ronan' ),
		array( 'Land', 'Build sites and raw acreage', 'guide' ),
		array( 'Homes in town', 'Walk to coffee, school and Main Street', 'town-hot-springs' ),
		array( 'Cabins and recreation', 'Weekend places near the water and trails', 'town-bigfork' ),
		array( 'New on the market', 'The latest listings, updated from the MLS', 'page-search-homes' ),
	);
	$out = '<div class="c21-tiles">';
	foreach ( $tiles as $t ) {
		$key  = 'idx_url_' . sanitize_key( str_replace( ' ', '_', strtolower( $t[0] ) ) );
		$url  = ! empty( $s[ $key ] ) ? $s[ $key ] : $base . '#search';
		$img  = c21bs_photo_id( $t[2] );
		$out .= '<a class="c21-tile" href="' . esc_url( $url ) . '"><span class="c21-photo">'
			. ( $img ? wp_get_attachment_image( $img, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '' )
			. '</span><span class="c21-tile__body"><span class="c21-h3">' . esc_html( $t[0] ) . '</span><span class="c21-tile__text">' . esc_html( $t[1] ) . '</span></span></a>';
	}
	return $out . '</div>';
}

function c21bs_sc_sell_steps() {
	return c21bs_numbered_cards( array(
		array( 'title' => 'A pricing opinion from local sales', 'text' => 'We walk the property, then price it against what has actually sold nearby: acreage, frontage, outbuildings, wells and all.' ),
		array( 'title' => 'Get it ready to show', 'text' => 'What is worth fixing, what is not, and the paperwork rural buyers ask for up front: well logs, septic records, water rights.' ),
		array( 'title' => 'Market it to the right buyers', 'text' => 'Professional photos, the MLS and the CENTURY 21 network, written for local buyers and the out-of-state buyers who are moving here.' ),
		array( 'title' => 'Negotiate and close', 'text' => 'Offers, inspections, appraisal and title, handled by someone who has done it here many times.' ),
	), 'c21-steps--four' );
}

/* ---------------------------------------------------------------------
 * Agents directory
 * ------------------------------------------------------------------- */

function c21bs_sc_agents_offices() {
	$out = '';
	foreach ( c21bs_offices() as $o ) {
		$grid = c21bs_sc_agents( array( 'office' => $o['key'] ) );
		if ( '' === trim( wp_strip_all_tags( $grid, true ) ) && false === strpos( $grid, '<img' ) ) {
			continue;
		}
		$addr  = trim( ( $o['street'] ?? '' ) . ', ' . ( $o['city'] ?? '' ) . ', ' . ( $o['state'] ?? '' ) . ' ' . ( $o['zip'] ?? '' ), ', ' );
		$out  .= '<section class="c21-agents-office" id="' . esc_attr( $o['key'] ) . '-office"><div class="c21-agents-office__head">'
			. '<p class="c21-eyebrow c21-eyebrow--rule">' . esc_html( $o['city'] ) . ' office</p>'
			. '<h2 class="c21-h1">Agents in ' . esc_html( $o['city'] ) . '</h2>'
			. ( $addr ? '<p class="c21-muted">' . esc_html( $addr ) . '</p>' : '' )
			. ( ! empty( $o['phone'] ) ? '<p><a class="c21-agents-office__phone" href="tel:' . esc_attr( c21bs_tel( $o['phone'] ) ) . '">' . esc_html( c21bs_phone_display( $o['phone'] ) ) . '</a></p>' : '' )
			. ( ! empty( $o['url'] ) ? '<p><a class="c21-link" href="' . esc_url( $o['url'] ) . '">About the ' . esc_html( $o['city'] ) . ' office</a></p>' : '' )
			. '</div><div class="c21-agents-office__grid">' . $grid . '</div></section>';
	}
	return $out ? $out : c21bs_sc_agents( array() );
}

add_action( 'init', function () {
	add_post_type_support( 'page', 'excerpt' );
	foreach ( array( 'plan_steps', 'next_steps', 'community_links', 'toc', 'page_faq', 'guide_eyebrow', 'guide_nav', 'search_categories', 'sell_steps', 'agents_offices' ) as $s ) {
		add_shortcode( 'c21_' . $s, 'c21bs_sc_' . $s );
	}
} );

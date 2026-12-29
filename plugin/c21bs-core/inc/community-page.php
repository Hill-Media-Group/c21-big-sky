<?php
/**
 * Community guide page sections. Each section shows only when the community has the data for it.
 * Editors see a note where a section is waiting on content.
 *
 * [c21_community_eyebrow]   "Community guide · {County}, Montana"
 * [c21_community_title]     Town name as the H1
 * [c21_community_lead]      Excerpt under the name
 * [c21_community_glance]    At-a-glance answer beside the facts table
 * [c21_community_toc]       "In this guide" contents, built from the guide's H2s
 * [c21_community_seasons]   A year in {Town}: spring, summer, fall, winter
 * [c21_community_market]    Dated market summary and stat band with its source
 * [c21_community_listings]  Homes for sale band
 * [c21_community_talk]      Local agents and the office that serves the town
 * [c21_community_faq]       Questions about moving to {Town}
 * [c21_community_nearby]    Nearby communities
 *
 * Seasons and market can also be placed inside the guide content with the shortcode block.
 * When they are, the template's copy is skipped so they show once.
 */
defined( 'ABSPATH' ) || exit;

function c21bs_community_id() {
	$id = c21bs_current_id();
	return 'c21_community' === get_post_type( $id ) ? (int) $id : 0;
}

/**
 * True when the guide content places the shortcode itself.
 */
function c21bs_community_in_content( $id, $code ) {
	return has_shortcode( (string) get_post_field( 'post_content', $id ), $code );
}

/**
 * The office that serves this town: the one picked on the community, else one in the same
 * town, else the closest by distance, else the first.
 */
function c21bs_community_office( $id ) {
	$picked = c21bs_meta( $id, 'town_office' );
	if ( $picked ) {
		$o = c21bs_office_for( $picked );
		if ( $o ) {
			return $o;
		}
	}
	$offices = c21bs_offices();
	if ( ! $offices ) {
		return null;
	}
	$town = strtolower( c21bs_community_town( $id ) );
	foreach ( $offices as $o ) {
		if ( strtolower( (string) $o['city'] ) === $town ) {
			return $o;
		}
	}
	$lat  = (float) c21bs_meta( $id, 'lat' );
	$lng  = (float) c21bs_meta( $id, 'lng' );
	$best = null;
	$min  = PHP_INT_MAX;
	if ( $lat && $lng ) {
		foreach ( $offices as $o ) {
			list( $olat, $olng ) = c21bs_office_coords( $o );
			if ( $olat && $olng ) {
				$d = c21bs_miles( $lat, $lng, $olat, $olng );
				if ( $d < $min ) {
					$min  = $d;
					$best = $o;
				}
			}
		}
	}
	return $best ? $best : reset( $offices );
}

/**
 * Office coordinates: the office's own, else those of the community page for the office's town.
 *
 * @return float[] [lat, lng], zeros when unknown.
 */
function c21bs_office_coords( $o ) {
	$lat = $o['id'] ? (float) c21bs_meta( $o['id'], 'lat' ) : 0;
	$lng = $o['id'] ? (float) c21bs_meta( $o['id'], 'lng' ) : 0;
	if ( $lat && $lng ) {
		return array( $lat, $lng );
	}
	foreach ( get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true ) ) as $cid ) {
		if ( strtolower( c21bs_community_town( $cid ) ) === strtolower( (string) $o['city'] ) ) {
			return array( (float) c21bs_meta( $cid, 'lat' ), (float) c21bs_meta( $cid, 'lng' ) );
		}
	}
	return array( 0, 0 );
}

function c21bs_sc_community_eyebrow() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$county = c21bs_meta( $id, 'county' );
	return '<p class="c21-eyebrow c21-hero__eyebrow">Community guide' . ( $county ? ' · ' . esc_html( $county ) . ', Montana' : '' ) . '</p>';
}

function c21bs_sc_community_title() {
	$id = c21bs_community_id();
	return $id ? '<h1 class="c21-display">' . esc_html( c21bs_community_town( $id ) ) . '</h1>' : '';
}

function c21bs_sc_community_lead() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$lead = has_excerpt( $id ) ? get_the_excerpt( $id ) : '';
	return $lead ? '<p class="c21-lead c21-hero__lead">' . esc_html( $lead ) . '</p>' : c21bs_editor_note( 'add a one-sentence excerpt. It shows under the town name.' );
}

/**
 * Facts table rows, in the design's order.
 *
 * @return array<string,string>
 */
function c21bs_community_fact_rows( $id ) {
	$rows = array();
	foreach ( array( 'population' => 'Population', 'elevation' => 'Elevation', 'county' => 'County', 'region' => 'Region' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$rows[ $label ] = 'county' === $k ? preg_replace( '/\s+County$/i', '', $v ) : $v;
		}
	}
	foreach ( preg_split( '/\r?\n/', (string) c21bs_meta( $id, 'distances' ) ) as $line ) {
		if ( false !== strpos( $line, ':' ) ) {
			list( $to, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( $to && $value ) {
				$rows[ 'To ' . $to ] = $value;
			}
		}
	}
	$median = c21bs_meta( $id, 'market_median' );
	if ( $median ) {
		$date                        = c21bs_meta( $id, 'market_date' );
		$rows['Median home price'] = $median . ( $date ? ' · ' . $date : '' );
	}
	foreach ( preg_split( '/\r?\n/', (string) c21bs_meta( $id, 'highlights' ) ) as $line ) {
		if ( false !== strpos( $line, ':' ) ) {
			list( $label, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( $label && $value ) {
				$rows[ $label ] = $value;
			}
		}
	}
	return $rows;
}

function c21bs_sc_community_glance() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$town = c21bs_community_town( $id );
	$qa   = c21bs_meta( $id, 'quick_answer' );
	$rows = c21bs_community_fact_rows( $id );
	if ( ! $qa && ! $rows ) {
		return c21bs_editor_note( 'add the quick answer and the at-a-glance facts.' );
	}
	$out  = '<section class="c21-community-glance" aria-label="' . esc_attr( $town . ' at a glance' ) . '"><div class="c21-wrap c21-community-glance__grid">';
	$out .= '<div class="c21-community-glance__answer"><p class="c21-eyebrow c21-eyebrow--rule">' . esc_html( $town ) . ' at a glance</p>';
	$out .= $qa ? '<p class="c21-community-glance__text">' . esc_html( $qa ) . '</p>' : c21bs_editor_note( 'add the 40 to 60 word quick answer.' );
	$out .= '</div>';
	if ( $rows ) {
		$out .= '<dl class="c21-community-facts">';
		foreach ( $rows as $label => $value ) {
			$out .= '<div class="c21-community-facts__row"><dt class="c21-eyebrow">' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		$out .= '</dl>';
	}
	return $out . '</div></section>';
}

/* ---------------------------------------------------------------------
 * Guide article: question H2s get ids so the contents can link to them.
 * ------------------------------------------------------------------- */

add_filter( 'render_block_core/heading', function ( $html ) {
	if ( ! is_singular( 'c21_community' ) || ! preg_match( '/^\s*<h2\b/i', $html ) || preg_match( '/^\s*<h2\b[^>]*\bid=/i', $html ) ) {
		return $html;
	}
	if ( ! preg_match( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $m ) ) {
		return $html;
	}
	$slug = sanitize_title( wp_strip_all_tags( $m[1] ) );
	return $slug ? preg_replace( '/<h2\b/i', '<h2 id="' . esc_attr( $slug ) . '"', $html, 1 ) : $html;
} );

function c21bs_sc_community_toc() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$items = array();
	$html  = do_shortcode( do_blocks( (string) get_post_field( 'post_content', $id ) ) );
	if ( preg_match_all( '/<h2\b[^>]*\bid="([^"]+)"[^>]*>(.*?)<\/h2>/is', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $h ) {
			$items[ $h[1] ] = wp_strip_all_tags( $h[2] );
		}
	}
	$town = c21bs_community_town( $id );
	if ( ! c21bs_community_in_content( $id, 'c21_community_seasons' ) && c21bs_community_seasons( $id ) ) {
		$items['year'] = 'A year in ' . $town;
	}
	if ( ! c21bs_community_in_content( $id, 'c21_community_market' ) && c21bs_community_has_market( $id ) ) {
		$items['market'] = 'The housing market';
	}
	$items['homes'] = 'Homes for sale';
	if ( c21bs_parse_faqs( c21bs_meta( $id, 'faqs' ) ) ) {
		$items['faq'] = 'Questions';
	}
	$out = '<nav class="c21-toc" aria-label="In this guide"><p class="c21-eyebrow">In this guide</p><ul>';
	foreach ( $items as $anchor => $label ) {
		$out .= '<li><a href="#' . esc_attr( $anchor ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $out . '</ul></nav>';
}

/**
 * @return array<string,string> Season => text, only the ones filled in.
 */
function c21bs_community_seasons( $id ) {
	$out = array();
	foreach ( array( 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall', 'winter' => 'Winter' ) as $k => $label ) {
		$v = c21bs_meta( $id, 'season_' . $k );
		if ( $v ) {
			$out[ $label ] = $v;
		}
	}
	return $out;
}

function c21bs_sc_community_seasons( $atts ) {
	$atts = shortcode_atts( array( 'auto' => '' ), $atts );
	$id   = c21bs_community_id();
	if ( ! $id || ( $atts['auto'] && c21bs_community_in_content( $id, 'c21_community_seasons' ) ) ) {
		return '';
	}
	$seasons = c21bs_community_seasons( $id );
	if ( ! $seasons ) {
		return c21bs_editor_note( 'add a line for each season under "A year here" to show the seasons section.' );
	}
	$out = '<div id="year" class="c21-guide-section c21-seasons"><h2>What is a year in ' . esc_html( c21bs_community_town( $id ) ) . ' like?</h2><div class="c21-seasons__grid">';
	foreach ( $seasons as $label => $text ) {
		$out .= '<div class="c21-seasons__item"><h3 class="c21-eyebrow">' . esc_html( $label ) . '</h3><p>' . esc_html( $text ) . '</p></div>';
	}
	return $out . '</div></div>';
}

function c21bs_community_has_market( $id ) {
	foreach ( array( 'market_summary', 'market_median', 'market_dom', 'market_active' ) as $k ) {
		if ( c21bs_meta( $id, $k ) ) {
			return true;
		}
	}
	return false;
}

function c21bs_sc_community_market( $atts ) {
	$atts = shortcode_atts( array( 'auto' => '' ), $atts );
	$id   = c21bs_community_id();
	if ( ! $id || ( $atts['auto'] && c21bs_community_in_content( $id, 'c21_community_market' ) ) ) {
		return '';
	}
	if ( ! c21bs_community_has_market( $id ) ) {
		return c21bs_editor_note( 'add the housing market summary and figures, with the month and source, to show the market section.' );
	}
	$summary = c21bs_meta( $id, 'market_summary' );
	$source  = c21bs_meta( $id, 'market_source' );
	$date    = c21bs_meta( $id, 'market_date' );
	$stats   = array();
	foreach ( array( 'market_median' => 'Median sale price', 'market_dom' => 'Days on market', 'market_active' => 'Homes for sale now' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$stats[ $label ] = $v;
		}
	}
	$out  = '<div id="market" class="c21-guide-section c21-market"><h2>What’s the housing market like in ' . esc_html( c21bs_community_town( $id ) ) . '?</h2>';
	$out .= $summary ? wpautop( esc_html( $summary ) ) : '';
	if ( $stats ) {
		$out .= '<div class="c21-market__stats">';
		foreach ( $stats as $label => $v ) {
			$out .= '<div class="c21-market__stat"><span class="c21-market__num">' . esc_html( $v ) . '</span><span class="c21-eyebrow">' . esc_html( $label ) . '</span></div>';
		}
		$out .= '</div>';
	}
	if ( $source || $date ) {
		$out .= '<p class="c21-market__source">Source: ' . esc_html( implode( ', ', array_filter( array( $source, $date ) ) ) ) . '</p>';
	} elseif ( $stats ) {
		$out .= c21bs_editor_note( 'add the source and month for these figures.' );
	}
	return $out . '</div>';
}

function c21bs_sc_community_listings() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$town = c21bs_community_town( $id );
	$link = c21bs_sc_community_listings_link();
	preg_match( '/href="([^"]+)"/', $link, $m );
	$url  = $m ? html_entity_decode( $m[1] ) : home_url( '/search-homes/' );
	$out  = '<section id="homes" class="c21-community-listings c21-band" aria-labelledby="homes-h"><div class="c21-wrap">';
	$out .= '<div class="c21-section-head"><div class="c21-section-intro"><p class="c21-eyebrow">Homes for sale</p><h2 id="homes-h" class="c21-h1">Homes for sale in ' . esc_html( $town ) . '</h2></div>';
	$out .= '<a class="c21-btn c21-btn--dark" href="' . esc_url( $url ) . '">Search all ' . esc_html( $town ) . ' homes</a></div>';
	$out .= c21bs_sc_idx_search( array( 'mode' => 'quick' ) );
	return $out . '</div></section>';
}

/**
 * Everyone who serves a town: agents who list it in their areas plus every agent in the
 * town's office. Falls back to all agents.
 *
 * @return WP_Post[]
 */
function c21bs_community_agent_pool( $id, $office ) {
	$args  = array( 'post_type' => 'c21_agent', 'posts_per_page' => -1, 'no_found_rows' => true );
	$pool  = get_posts( $args + array( 'meta_query' => array( array( 'key' => 'c21_areas', 'value' => c21bs_community_town( $id ), 'compare' => 'LIKE' ) ) ) );
	if ( $office ) {
		$pool = array_merge( $pool, get_posts( $args + array( 'meta_query' => array( array( 'key' => 'c21_office', 'value' => c21bs_office_match_values( $office ), 'compare' => 'IN' ) ) ) ) );
	}
	$out = array();
	foreach ( $pool ? $pool : get_posts( $args ) as $p ) {
		$out[ $p->ID ] = $p;
	}
	return array_values( $out );
}

function c21bs_sc_community_talk() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$town   = c21bs_community_town( $id );
	$office = c21bs_community_office( $id );
	$local  = $office && strtolower( (string) $office['city'] ) === strtolower( $town );
	$text   = '';
	if ( $office ) {
		$where = $office['street'] ? ', at ' . $office['street'] : '';
		$text  = $local
			? 'The ' . $town . ' office is' . ( $office['street'] ? ' at ' . $office['street'] : ' here in town' ) . '.'
			: 'Our closest office is in ' . $office['city'] . $where . '.';
		$text .= $office['phone'] ? ' Call ' . c21bs_phone_display( $office['phone'] ) . ' or reach an agent directly.' : ' Reach an agent directly.';
	}
	$out  = '<section id="talk" class="c21-community-talk c21-band" aria-labelledby="talk-h"><div class="c21-wrap c21-community-talk__grid">';
	$out .= '<div class="c21-community-talk__head"><p class="c21-eyebrow c21-eyebrow--rule">Your ' . esc_html( $town ) . ' agents</p><h2 id="talk-h" class="c21-h1">Ask someone who lives here</h2>';
	$out .= $text ? '<p class="c21-muted">' . esc_html( $text ) . '</p>' : '';
	$out .= '<p><a class="c21-btn" href="#plan">Ask ' . esc_html( c21bs_a_an( $town ) ) . ' agent</a></p></div>';
	$out .= '<div class="c21-community-talk__side"><div class="c21-community-talk__agents">';
	// Every agent serving the town is rendered and shuffled; CSS shows three. A small script
	// reshuffles on each visit so the pick stays fair when the page is cached.
	$agents = c21bs_community_agent_pool( $id, $office );
	shuffle( $agents );
	foreach ( $agents as $p ) {
		$role = c21bs_meta( $p->ID, 'title' );
		$img  = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
		$out .= '<a class="c21-agent" href="' . esc_url( get_permalink( $p ) ) . '"><span class="c21-photo">' . $img . '</span>'
			. '<span class="c21-h3">' . esc_html( $p->post_title ) . '</span>'
			. ( $role ? '<span class="c21-agent__role">' . esc_html( $role ) . '</span>' : '' ) . '</a>';
	}
	$out .= '</div>';
	if ( count( $agents ) > 3 ) {
		$out .= '<script>(function(g){if(!g)return;var a=[].slice.call(g.children);for(var i=a.length-1;i>0;i--){var j=Math.floor(Math.random()*(i+1));var t=a[i];a[i]=a[j];a[j]=t;}a.forEach(function(n){g.appendChild(n);});})(document.currentScript.previousElementSibling);</script>';
	}
	$out .= c21bs_community_all_agents_link( $office ) . '</div>';
	return $out . '</div></section>';
}

/**
 * "Meet all N agents" link under the talk section: the office's group on the agents page,
 * or the whole directory when no office is known.
 */
function c21bs_community_all_agents_link( $office ) {
	$url = get_post_type_archive_link( 'c21_agent' );
	if ( ! $url ) {
		return '';
	}
	$label = 'Meet all our agents';
	if ( $office && ! empty( $office['key'] ) ) {
		$count = count( get_posts( array(
			'post_type'      => 'c21_agent',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => 'c21_office', 'value' => c21bs_office_match_values( $office ), 'compare' => 'IN' ) ),
		) ) );
		if ( $count ) {
			$url  .= '#' . $office['key'] . '-office';
			$label = 'Meet all ' . $count . ' ' . $office['city'] . ' office agents';
		}
	}
	return '<p class="c21-community-talk__all"><a class="c21-link" href="' . esc_url( $url ) . '">' . esc_html( $label ) . ' <span aria-hidden="true">→</span></a></p>';
}

function c21bs_sc_community_faq() {
	$id   = c21bs_community_id();
	$faqs = $id ? c21bs_parse_faqs( c21bs_meta( $id, 'faqs' ) ) : array();
	if ( ! $faqs ) {
		return $id ? c21bs_editor_note( 'add FAQs to show the questions section.' ) : '';
	}
	$out  = '<section id="faq" class="c21-community-faq c21-band" aria-labelledby="faq-h"><div class="c21-wrap c21-community-faq__grid">';
	$out .= '<h2 id="faq-h" class="c21-h1">Questions about moving to ' . esc_html( c21bs_community_town( $id ) ) . '</h2><div class="c21-community-faq__list">';
	foreach ( $faqs as $f ) {
		$out .= '<div class="c21-community-faq__item"><h3>' . esc_html( $f['q'] ) . '</h3>' . wpautop( esc_html( $f['a'] ) ) . '</div>';
	}
	return $out . '</div></div></section>';
}

function c21bs_sc_community_nearby( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 3 ), $atts );
	$id   = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$lat  = (float) c21bs_meta( $id, 'lat' );
	$lng  = (float) c21bs_meta( $id, 'lng' );
	$rows = array();
	foreach ( get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 100, 'exclude' => array( $id ), 'no_found_rows' => true ) ) as $p ) {
		$plat   = (float) c21bs_meta( $p->ID, 'lat' );
		$plng   = (float) c21bs_meta( $p->ID, 'lng' );
		$rows[] = array( 'post' => $p, 'dist' => ( $lat && $plat ) ? c21bs_miles( $lat, $lng, $plat, $plng ) : null );
	}
	if ( ! $rows ) {
		return '';
	}
	usort( $rows, fn( $a, $b ) => ( $a['dist'] ?? PHP_INT_MAX ) <=> ( $b['dist'] ?? PHP_INT_MAX ) );
	$out  = '<section id="nearby" class="c21-community-nearby c21-band c21-on-dark" aria-labelledby="nearby-h"><div class="c21-wrap">';
	$out .= '<div class="c21-section-head"><h2 id="nearby-h" class="c21-h1">Nearby communities</h2><a class="c21-link" href="' . esc_url( get_post_type_archive_link( 'c21_community' ) ) . '">All communities</a></div>';
	$out .= '<div class="c21-community-nearby__grid">';
	foreach ( array_slice( $rows, 0, (int) $atts['limit'] ) as $r ) {
		$p    = $r['post'];
		$name = c21bs_community_town( $p->ID );
		$img  = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
		$out .= '<a class="c21-community-nearby__card" href="' . esc_url( get_permalink( $p ) ) . '"><span class="c21-photo">'
			. ( $img ? $img : '<span class="c21-photo__label">' . esc_html( $name ) . '</span>' ) . '</span>'
			. '<span class="c21-h3">' . esc_html( $name ) . '</span></a>';
	}
	return $out . '</div></div></section>';
}

/**
 * [c21_community_resources]: a strip of links to the town's official sites.
 */
function c21bs_sc_community_resources() {
	$id = c21bs_community_id();
	if ( ! $id ) {
		return '';
	}
	$links = array();
	foreach ( preg_split( '/\r?\n/', (string) c21bs_meta( $id, 'resources' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) && $parts[0] && wp_http_validate_url( $parts[1] ) ) {
			$links[] = '<li><a href="' . esc_url( $parts[1] ) . '" target="_blank" rel="noopener">' . esc_html( $parts[0] ) . '</a></li>';
		}
	}
	if ( ! $links ) {
		return '';
	}
	$town = c21bs_community_town( $id );
	return '<section class="c21-community-resources" aria-label="' . esc_attr( $town . ' resources' ) . '"><div class="c21-wrap c21-community-resources__inner">'
		. '<p class="c21-eyebrow">Official ' . esc_html( $town ) . ' resources</p><ul>' . implode( '', $links ) . '</ul></div></section>';
}

add_action( 'init', function () {
	foreach ( array( 'eyebrow', 'title', 'lead', 'glance', 'resources', 'toc', 'seasons', 'market', 'listings', 'talk', 'faq', 'nearby' ) as $s ) {
		add_shortcode( 'c21_community_' . $s, 'c21bs_sc_community_' . $s );
	}
} );

<?php
/**
 * Homepage pieces that pull live data: community cards, the stat band,
 * featured agents, listings teaser and the homepage FAQ (with FAQPage schema).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Published community post for a town name ("Polson" matches "Polson, MT").
 */
function c21bs_community_post( $town ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = get_posts( array( 'post_type' => 'c21_community', 'post_status' => 'publish', 'posts_per_page' => 200, 'no_found_rows' => true ) );
	}
	foreach ( $cache as $p ) {
		if ( 0 === stripos( $p->post_title, $town ) ) {
			return $p;
		}
	}
	return null;
}

/**
 * Photo for a card: the post's featured image, or a labeled placeholder.
 */
function c21bs_card_photo( $post, $label, $size = 'large', $alt = '', $fallback = '' ) {
	if ( $post && has_post_thumbnail( $post ) ) {
		$tid = (int) get_post_thumbnail_id( $post );
		$own = c21bs_photo_credit( $tid ) ? (string) get_post_meta( $tid, '_wp_attachment_image_alt', true ) : '';
		$own = $own ? $own : ( $alt ? $alt : $label );
		return '<div class="c21-photo">' . get_the_post_thumbnail( $post, $size, array( 'loading' => 'lazy', 'alt' => $own ) ) . '</div>';
	}
	$id = $fallback ? c21bs_photo_id( $fallback ) : 0;
	if ( $id ) {
		return '<div class="c21-photo">' . wp_get_attachment_image( $id, $size, false, array( 'loading' => 'lazy', 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) . '</div>';
	}
	return '<div class="c21-photo"><span class="c21-photo__label">' . esc_html( $label ) . '</span></div>';
}

/**
 * [c21_home_communities]: Polson feature card, four towns, then the rest by name.
 */
function c21bs_sc_home_communities() {
	$feature = array( 'Polson', 'Lake County · South shore of Flathead Lake', 'Polson waterfront and the bridge over the Flathead River' );
	$grid    = array(
		array( 'Plains', 'Sanders County · Clark Fork Valley', 'Clark Fork River near Plains' ),
		array( 'Hot Springs', 'Sanders County · Little Bitterroot Valley', 'Hot Springs main street' ),
		array( 'Ronan', 'Lake County · Mission Valley', 'Mission Mountains above Ronan farmland' ),
		array( 'Bigfork', 'Flathead County · North shore', 'Bigfork harbor' ),
	);
	$also    = array( 'Thompson Falls', 'St. Ignatius', 'Big Arm', 'Charlo', 'Arlee', 'Elmo', 'Dayton', 'Paradise', 'Trout Creek', 'Kalispell', 'Whitefish', 'Missoula', 'St. Regis' );

	$card = function ( $c, $wide ) {
		$p     = c21bs_community_post( $c[0] );
		$url   = $p ? get_permalink( $p ) : '';
		$tag   = $url ? 'a' : 'div';
		$href  = $url ? ' href="' . esc_url( $url ) . '"' : '';
		$name  = $wide ? '<span class="c21-display-sm">' . esc_html( $c[0] ) . '</span>' : '<span class="c21-h3">' . esc_html( $c[0] ) . '</span>';
		return '<' . $tag . ' class="c21-community' . ( $wide ? ' c21-community--feature' : ' c21-community--wide' ) . '"' . $href . '>'
			. c21bs_card_photo( $p, $c[2], 'large', $c[2] . ', Montana', 'town-' . sanitize_title( $c[0] ) )
			. '<span class="c21-community__body"><span class="c21-eyebrow">' . esc_html( $c[1] ) . '</span>' . $name . '</span></' . $tag . '>';
	};

	$out = '<div class="c21-home-communities">' . $card( $feature, true ) . '<div class="c21-home-communities__grid">';
	foreach ( $grid as $c ) {
		$out .= $card( $c, false );
	}
	$out .= '</div></div>';

	$names = array();
	foreach ( $also as $town ) {
		$p       = c21bs_community_post( $town );
		$names[] = $p ? '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $town ) . '</a>' : esc_html( $town );
	}
	return $out . '<p class="c21-meta c21-home-communities__also">Also: ' . implode( ' · ', $names ) . '</p>';
}

/**
 * [c21_stats]: the stat band. Agent and office counts are live.
 */
function c21bs_sc_stats() {
	$agents  = (int) wp_count_posts( 'c21_agent' )->publish;
	$offices = c21bs_offices();
	$cities  = implode( ' and ', wp_list_pluck( $offices, 'city' ) );
	$stats   = array(
		array( '30+', 'Years selling northwest Montana' ),
		array( (string) count( $offices ), 'Offices' . ( $cities ? ' · ' . $cities : '' ) ),
		array( (string) $agents, 'Local agents' ),
		array( (string) (int) wp_count_posts( 'c21_community' )->publish, 'Communities we serve' ),
	);
	$out = '<div class="c21-stats">';
	foreach ( $stats as $s ) {
		$out .= '<div class="c21-stat"><span class="c21-stat__num">' . esc_html( $s[0] ) . '</span><span class="c21-stat__label">' . esc_html( $s[1] ) . '</span></div>';
	}
	return $out . '</div>';
}

/**
 * [c21_agent_count]: number of published agents, for "Meet all 14 agents".
 */
function c21bs_sc_agent_count() {
	return (string) (int) wp_count_posts( 'c21_agent' )->publish;
}

/**
 * [c21_featured_listings]: listing cards once the IDX feed is connected.
 * Until then, visitors see nothing and editors see a note.
 */
function c21bs_sc_featured_listings() {
	$feed = c21bs_setting( 'idx_featured' );
	if ( $feed ) {
		return do_shortcode( $feed );
	}
	if ( current_user_can( 'edit_pages' ) ) {
		return '<p class="c21-admin-note">Editors only: three featured listings show here once the IDX featured-listings shortcode is added in Settings → Big Sky Site.</p>';
	}
	return '';
}

/**
 * Homepage FAQs, stored on the front page as c21_page_faqs.
 * Answers still holding [placeholders] stay hidden from visitors and schema.
 */
function c21bs_home_faqs() {
	$id = (int) get_option( 'page_on_front' );
	if ( ! $id ) {
		return array( array(), array() );
	}
	$all  = c21bs_parse_faqs( c21bs_meta( $id, 'page_faqs' ) );
	$live = array_values( array_filter( $all, fn( $f ) => false === strpos( $f['q'] . $f['a'], '[' ) ) );
	return array( $live, $all );
}

/**
 * [c21_home_faqs]
 */
function c21bs_sc_home_faqs() {
	list( $live, $all ) = c21bs_home_faqs();
	$out = '<div class="c21-qa">';
	foreach ( $live as $f ) {
		$out .= '<div class="c21-qa__item"><h3 class="c21-h3">' . esc_html( $f['q'] ) . '</h3><p>' . esc_html( $f['a'] ) . '</p></div>';
	}
	$out .= '</div>';
	$held = count( $all ) - count( $live );
	if ( $held && current_user_can( 'edit_pages' ) ) {
		$out .= '<p class="c21-admin-note">Editors only: ' . $held . ' question(s) are hidden until their [placeholders] are filled in on the Home page, under Page FAQs.</p>';
	}
	return $out;
}

/**
 * Relocation guide chapters: path => [title, summary]. Paths sit under /move-to-montana/.
 */
function c21bs_guide_chapters() {
	return array(
		'wells-septic-water-rights'               => array( 'Wells, septic and water rights', 'What rural property means before you make an offer' ),
		'zoning-covenants-flathead-reservation'   => array( 'Zoning, covenants and the Flathead Reservation', 'Land rules that surprise people moving in' ),
		'winter-in-northwest-montana'             => array( 'What winter is really like', 'Snow, roads, heating and what locals plan for' ),
		'cost-of-living-property-taxes'           => array( 'Cost of living and property taxes', 'How Montana compares with where you live now' ),
		'schools-health-care-internet'            => array( 'Schools, health care and internet', 'The services families ask about first' ),
		'buying-land-vs-buying-a-home'            => array( 'Buying land vs. buying a home', 'Building out here, from perc tests to power' ),
	);
}

/**
 * [c21_guide_chapters]: numbered chapter rows. A row links once its page is published.
 */
function c21bs_sc_guide_chapters() {
	$out = '<div class="c21-guides">';
	$n   = 0;
	foreach ( c21bs_guide_chapters() as $slug => $c ) {
		++$n;
		$page = get_page_by_path( 'move-to-montana/' . $slug );
		$live = $page && 'publish' === $page->post_status;
		$tag  = $live ? 'a' : 'div';
		$href = $live ? ' href="' . esc_url( get_permalink( $page ) ) . '"' : '';
		$out .= '<' . $tag . ' class="c21-guide"' . $href . '><span class="c21-guide__num">' . sprintf( '%02d', $n ) . '</span><span class="c21-guide__body"><span class="c21-h3">' . esc_html( $c[0] ) . '</span><span class="c21-meta">' . esc_html( $c[1] ) . '</span></span></' . $tag . '>';
	}
	return $out . '</div>';
}

add_filter( 'c21bs_schema_graph', function ( $graph ) {
	if ( ! is_front_page() ) {
		return $graph;
	}
	list( $live ) = c21bs_home_faqs();
	if ( $live ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => home_url( '/#faq' ),
			'mainEntity' => array_map( fn( $f ) => array(
				'@type'          => 'Question',
				'name'           => $f['q'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
			), $live ),
		);
	}
	return $graph;
} );

add_action( 'init', function () {
	foreach ( array( 'c21_home_communities', 'c21_guide_chapters', 'c21_stats', 'c21_agent_count', 'c21_featured_listings', 'c21_home_faqs' ) as $code ) {
		add_shortcode( $code, 'c21bs_sc_' . substr( $code, 4 ) );
	}
} );

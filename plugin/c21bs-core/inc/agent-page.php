<?php
/**
 * Agent profile page sections. Each section shows only when the agent has the data for it.
 *
 * [c21_agent_profile]    Headshot, title and office, name (H1), intro, phones, email, buttons
 * [c21_agent_facts]      Dark band: years, specialties, areas served
 * [c21_agent_about_head] "About {first name}" eyebrow and headline (bio is the post content)
 * [c21_agent_local]      Community ties and interests
 * [c21_agent_questions]  Questions they hear most (also FAQPage schema)
 * [c21_agent_listings]   Their listings: IDX embed and/or link
 * [c21_agent_reviews]    Client reviews
 * [c21_agent_contact_head] Contact section heading
 * [c21_agent_more]       More agents in the same office
 */
defined( 'ABSPATH' ) || exit;

function c21bs_first_name( $id ) {
	return (string) strtok( get_the_title( $id ), ' ' );
}

function c21bs_possessive( $name ) {
	return $name . ( 's' === strtolower( substr( $name, -1 ) ) ? '’' : '’s' );
}

function c21bs_agent_id() {
	$id = c21bs_current_id();
	return 'c21_agent' === get_post_type( $id ) ? (int) $id : 0;
}

function c21bs_agent_has_listings( $id ) {
	return (bool) ( c21bs_meta( $id, 'listings_url' ) || c21bs_meta( $id, 'listings_embed' ) );
}

function c21bs_editor_note( $text ) {
	return current_user_can( 'edit_posts' ) ? '<p class="c21-admin-note">Editor note: ' . esc_html( $text ) . '</p>' : '';
}

function c21bs_sc_agent_profile() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$name   = get_the_title( $id );
	$first  = c21bs_first_name( $id );
	$title  = c21bs_meta( $id, 'title' );
	$office = c21bs_agent_office( $id );
	$intro  = c21bs_meta( $id, 'intro' );
	$mobile = c21bs_meta( $id, 'mobile' );
	$phone  = c21bs_meta( $id, 'phone', $office ? $office['phone'] : '' );
	$email  = c21bs_meta( $id, 'email' );
	$img    = get_the_post_thumbnail( $id, 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => $name . ', ' . ( $title ? $title . ', ' : '' ) . 'Century 21 Big Sky Real Estate' ) );

	$role = array();
	if ( $title ) {
		$role[] = esc_html( $title );
	}
	if ( $office ) {
		$label  = esc_html( $office['city'] . ' office' );
		$role[] = $office['url'] ? '<a href="' . esc_url( $office['url'] ) . '">' . $label . '</a>' : $label;
	}

	$cells = '';
	foreach ( array( 'Mobile' => $mobile, 'Office' => $phone ) as $label => $num ) {
		if ( $num ) {
			$cells .= '<div class="c21-agent-hero__cell"><span class="c21-eyebrow">' . $label . '</span><a class="c21-agent-hero__phone" href="tel:' . esc_attr( c21bs_tel( $num ) ) . '">' . esc_html( c21bs_phone_display( $num ) ) . '</a></div>';
		}
	}
	if ( $email ) {
		$cells .= '<div class="c21-agent-hero__cell c21-agent-hero__cell--wide"><span class="c21-eyebrow">Email</span><a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a></div>';
	}

	$meta = array();
	$lic  = c21bs_meta( $id, 'license' );
	if ( $lic ) {
		$meta[] = 'MT License #' . esc_html( $lic );
	}
	foreach ( array( 'website' => 'Website', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$meta[] = '<a href="' . esc_url( $v ) . '" rel="noopener me" target="_blank">' . $label . '</a>';
		}
	}

	$out  = '<section class="c21-agent-hero c21-band"><div class="c21-wrap c21-agent-hero__grid">';
	$out .= '<div class="c21-photo c21-agent-hero__photo">' . ( $img ? $img : '<span class="c21-photo__label">Headshot coming soon</span>' ) . '</div>';
	$out .= '<div class="c21-agent-hero__copy">';
	$out .= $role ? '<p class="c21-eyebrow c21-eyebrow--rule">' . implode( ' · ', $role ) . '</p>' : '';
	$out .= '<h1 class="c21-display c21-agent-hero__name">' . esc_html( $name ) . '</h1>';
	$out .= $intro ? '<p class="c21-lead">' . esc_html( $intro ) . '</p>' : c21bs_editor_note( 'add a one or two sentence intro in the agent’s Short intro field.' );
	$out .= $cells ? '<div class="c21-agent-hero__contact">' . $cells . '</div>' : '';
	$out .= '<div class="wp-block-buttons c21-agent-hero__buttons">'
		. '<a class="c21-btn" href="#contact">Ask ' . esc_html( $first ) . ' a question</a>'
		. ( c21bs_agent_has_listings( $id ) ? '<a class="c21-btn c21-btn--outline" href="#listings">See ' . esc_html( c21bs_possessive( $first ) ) . ' listings</a>' : '' )
		. '</div>';
	$out .= $meta ? '<p class="c21-agent-hero__meta">' . implode( ' · ', $meta ) . '</p>' : '';
	return $out . '</div></div></section>';
}

function c21bs_sc_agent_facts() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$items = array();
	$years = c21bs_meta( $id, 'years' );
	if ( $years ) {
		$items[] = array( $years, c21bs_meta( $id, 'years_label', 'Years in real estate' ), true );
	}
	foreach ( array( 'specialties' => 'Specialties', 'areas' => 'Areas served' ) as $k => $label ) {
		$list = array_filter( array_map( 'trim', explode( ',', c21bs_meta( $id, $k ) ) ) );
		if ( $list ) {
			$items[] = array( implode( ' · ', $list ), $label, false );
		}
	}
	if ( ! $items ) {
		return '';
	}
	$out = '<section class="c21-agent-facts" aria-label="At a glance"><div class="c21-agent-facts__grid">';
	foreach ( $items as $i ) {
		$out .= '<div class="c21-agent-facts__item"><span class="' . ( $i[2] ? 'c21-agent-facts__num' : 'c21-agent-facts__text' ) . '">' . esc_html( $i[0] ) . '</span><span class="c21-eyebrow">' . esc_html( $i[1] ) . '</span></div>';
	}
	return $out . '</div></section>';
}

function c21bs_sc_agent_about_head() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$first = c21bs_first_name( $id );
	$head  = c21bs_meta( $id, 'about_headline' );
	if ( ! $head ) {
		return '<h2 class="c21-h1">About ' . esc_html( $first ) . '</h2>' . c21bs_editor_note( 'add an About section headline in the agent’s voice.' );
	}
	return '<p class="c21-eyebrow">About ' . esc_html( $first ) . '</p><h2 class="c21-h1">' . esc_html( $head ) . '</h2>';
}

function c21bs_sc_agent_local() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$interests = array_filter( array_map( 'trim', explode( ',', c21bs_meta( $id, 'interests' ) ) ) );
	$ties      = c21bs_meta( $id, 'community' );
	if ( ! $interests && ! $ties ) {
		return '';
	}
	$out = '<div class="c21-agent-local">' . ( $ties ? '<p class="c21-muted">' . esc_html( $ties ) . '</p>' : '' );
	if ( $interests ) {
		$out .= '<ul class="c21-tags">';
		foreach ( $interests as $i ) {
			$out .= '<li>' . esc_html( $i ) . '</li>';
		}
		$out .= '</ul>';
	}
	return $out . '</div>';
}

function c21bs_sc_agent_questions() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$faqs  = c21bs_parse_faqs( c21bs_meta( $id, 'agent_faqs' ) );
	$first = c21bs_first_name( $id );
	if ( ! $faqs ) {
		return c21bs_editor_note( 'add the questions ' . $first . ' hears most in the agent’s Questions field. This section is hidden until then.' );
	}
	$out  = '<section id="questions" class="c21-agent-questions c21-band" aria-labelledby="questions-h"><div class="c21-wrap">';
	$out .= '<div class="c21-section-intro"><p class="c21-eyebrow c21-eyebrow--rule">Ask ' . esc_html( $first ) . '</p>';
	$out .= '<h2 id="questions-h" class="c21-h1">Questions ' . esc_html( $first ) . ' hears most from people moving here</h2></div>';
	$out .= '<div class="c21-agent-questions__grid">';
	foreach ( $faqs as $i => $f ) {
		$out .= '<div class="c21-agent-questions__card"><span class="c21-agent-questions__num">' . sprintf( '%02d', $i + 1 ) . '</span>'
			. '<h3 class="c21-h3">' . esc_html( $f['q'] ) . '</h3><p>' . esc_html( $f['a'] ) . '</p></div>';
	}
	return $out . '</div></div></section>';
}

function c21bs_sc_agent_listings() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$first = c21bs_first_name( $id );
	$url   = c21bs_meta( $id, 'listings_url' );
	$embed = c21bs_meta( $id, 'listings_embed' );
	if ( ! $url && ! $embed ) {
		return c21bs_editor_note( 'add a listings link or IDX embed for ' . $first . '. The listings section is hidden until then.' );
	}
	// The embed can be an IDX shortcode (Optima Express listing gallery for this agent) or raw embed code.
	$embed = $embed ? trim( do_shortcode( $embed ) ) : '';
	if ( ! $url && '' === trim( wp_strip_all_tags( $embed, true ) ) && false === stripos( $embed, '<img' ) && false === stripos( $embed, '<iframe' ) && false === stripos( $embed, '<script' ) ) {
		return c21bs_editor_note( 'the IDX listings for ' . $first . ' returned nothing (no active listings, or the shortcode needs checking). The listings section is hidden until then.' );
	}
	$out  = '<section id="listings" class="c21-agent-listings c21-band" aria-labelledby="listings-h"><div class="c21-wrap">';
	$out .= '<div class="c21-section-head"><h2 id="listings-h" class="c21-h1">' . esc_html( c21bs_possessive( $first ) ) . ' current listings</h2>';
	$out .= $url ? '<a class="c21-link" href="' . esc_url( $url ) . '">See all of ' . esc_html( c21bs_possessive( $first ) ) . ' listings</a>' : '';
	$out .= '</div>';
	$out .= '' !== $embed ? '<div class="c21-idx c21-agent-listings__embed">' . $embed . '</div>' : ''; // phpcs:ignore -- saved raw only by users with unfiltered_html (see filter below).
	return $out . '</div></section>';
}

// Listings embed codes are vendor scripts: keep them raw only for users allowed to post unfiltered HTML.
add_filter( 'acf/update_value/name=c21_listings_embed', function ( $value ) {
	return current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value );
} );

/**
 * Reviews are stored as blocks separated by blank lines; a last line starting with a dash is the attribution.
 */
function c21bs_parse_reviews( $raw ) {
	$out = array();
	foreach ( preg_split( "/\n\s*\n/", trim( str_replace( "\r", '', (string) $raw ) ) ) as $block ) {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $block ) ) ) );
		if ( ! $lines ) {
			continue;
		}
		$by = '';
		if ( count( $lines ) > 1 && preg_match( '/^[-–—]\s*(.+)$/u', end( $lines ), $m ) ) {
			$by = $m[1];
			array_pop( $lines );
		}
		$out[] = array( 'text' => implode( ' ', $lines ), 'by' => $by );
	}
	return $out;
}

function c21bs_sc_agent_reviews() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$reviews = c21bs_parse_reviews( c21bs_meta( $id, 'reviews' ) );
	if ( ! $reviews ) {
		return '';
	}
	$office = c21bs_agent_office( $id );
	$link   = c21bs_meta( $id, 'reviews_url', $office ? $office['gbp_url'] : '' );
	$out    = '<section class="c21-agent-reviews c21-band" aria-labelledby="reviews-h"><div class="c21-wrap c21-agent-reviews__grid">';
	$out   .= '<div class="c21-section-intro"><p class="c21-eyebrow">Client reviews</p><h2 id="reviews-h" class="c21-h1">What clients say</h2>';
	$out   .= $link ? '<p><a class="c21-link" href="' . esc_url( $link ) . '" target="_blank" rel="noopener">Read all reviews on Google</a></p>' : '';
	$out   .= '</div><div class="c21-agent-reviews__list">';
	foreach ( $reviews as $r ) {
		$out .= '<blockquote class="c21-agent-review"><p>' . esc_html( $r['text'] ) . '</p>' . ( $r['by'] ? '<footer class="c21-eyebrow">' . esc_html( $r['by'] ) . '</footer>' : '' ) . '</blockquote>';
	}
	return $out . '</div></div></section>';
}

function c21bs_sc_agent_contact_head() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$first  = c21bs_first_name( $id );
	$office = c21bs_agent_office( $id );
	$head   = c21bs_meta( $id, 'contact_headline' );
	if ( ! $head ) {
		$head = $office ? 'Thinking about ' . $office['city'] . '? Start with a question.' : 'Thinking about a move to Montana? Start with a question.';
	}
	return '<p class="c21-eyebrow c21-plan__eyebrow">Contact ' . esc_html( $first ) . '</p>'
		. '<h2 class="c21-h1">' . esc_html( $head ) . '</h2>'
		. '<p class="c21-body c21-muted-on-dark">Your message goes straight to ' . esc_html( $first ) . '.</p>';
}

function c21bs_sc_agent_more() {
	$id = c21bs_agent_id();
	if ( ! $id ) {
		return '';
	}
	$office = c21bs_agent_office( $id );
	$args   = array(
		'post_type'      => 'c21_agent',
		'posts_per_page' => 4,
		'post__not_in'   => array( $id ),
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	);
	if ( $office ) {
		$args['meta_query'] = array( array( 'key' => 'c21_office', 'value' => c21bs_office_match_values( $office ), 'compare' => 'IN' ) );
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '';
	}
	$out  = '<section class="c21-agent-more c21-band" aria-labelledby="more-h"><div class="c21-wrap">';
	$out .= '<div class="c21-section-head"><h2 id="more-h" class="c21-h2">More agents' . ( $office ? ' in the ' . esc_html( $office['city'] ) . ' office' : '' ) . '</h2>';
	$out .= '<a class="c21-link" href="' . esc_url( get_post_type_archive_link( 'c21_agent' ) ) . '">All agents</a></div><div class="c21-agent-more__grid">';
	foreach ( $posts as $p ) {
		$img   = get_the_post_thumbnail( $p, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) );
		$role  = c21bs_meta( $p->ID, 'title' );
		$o     = c21bs_agent_office( $p->ID );
		$role  = $role ? $role : ( $o ? $o['city'] . ' office' : '' );
		$out  .= '<a class="c21-agent-mini" href="' . esc_url( get_permalink( $p ) ) . '"><span class="c21-photo c21-agent-mini__photo">' . $img . '</span>'
			. '<span class="c21-agent-mini__text"><span class="c21-agent-mini__name">' . esc_html( $p->post_title ) . '</span>'
			. ( $role ? '<span class="c21-agent__role">' . esc_html( $role ) . '</span>' : '' ) . '</span></a>';
	}
	return $out . '</div></div></section>';
}

add_action( 'init', function () {
	foreach ( array( 'profile', 'facts', 'about_head', 'local', 'questions', 'listings', 'reviews', 'contact_head', 'more' ) as $s ) {
		add_shortcode( 'c21_agent_' . $s, 'c21bs_sc_agent_' . $s );
	}
} );

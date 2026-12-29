<?php
/**
 * Shortcodes used by the block theme templates and patterns.
 *
 * [c21_idx_search mode="quick|full"]   MLS search embed (placeholder until provider is set)
 * [c21_lead_form]                      Sitewide realtor/newsletter form
 * [c21_seller_form]                    Pricing opinion request (Sell page)
 * [c21_agent_form]                     Routed agent contact form (agent pages)
 * [c21_agents office="" area="" limit=""]
 * [c21_communities limit=""]
 * [c21_agent_details]                  Contact card for the current agent
 * [c21_community_quick_answer]         Answer-first summary for the current community
 * [c21_community_facts]                At-a-glance facts table
 * [c21_faqs]                           FAQ accordion for the current post
 * [c21_community_agents]               Agents who serve the current community
 * [c21_community_listings_link]        "View homes for sale in X" button
 * [c21_community_nav]                  Jump links for the community page sections
 * [c21_community_homes]                "Homes for sale in X" section with MLS search
 * [c21_community_map]                  Map of the community (OpenStreetMap, no API key)
 * [c21_nearby_communities limit=""]    Closest other communities, by distance
 * [c21_office office="polson|plains|ID"]  Office NAP block (no attribute: the current office page)
 * [c21_offices]                        All offices
 * [c21_breadcrumbs]
 * [c21_year]
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	$codes = array(
		'c21_idx_search', 'c21_lead_form', 'c21_agent_form', 'c21_seller_form', 'c21_agents', 'c21_communities',
		'c21_agent_details', 'c21_community_quick_answer', 'c21_community_facts', 'c21_faqs',
		'c21_community_agents', 'c21_community_listings_link', 'c21_office', 'c21_offices',
		'c21_breadcrumbs', 'c21_year', 'c21_mls_disclaimer', 'c21_community_nav', 'c21_community_homes',
		'c21_community_map', 'c21_nearby_communities',
	);
	foreach ( $codes as $code ) {
		add_shortcode( $code, 'c21bs_sc_' . substr( $code, 4 ) );
	}
} );

function c21bs_current_id() {
	$id = get_the_ID();
	return $id ? $id : get_queried_object_id();
}

function c21bs_sc_year() {
	return esc_html( wp_date( 'Y' ) );
}

function c21bs_sc_idx_search( $atts ) {
	$atts = shortcode_atts( array( 'mode' => 'quick' ), $atts );
	$key  = 'full' === $atts['mode'] ? 'idx_full_search' : 'idx_quick_search';
	$code = c21bs_setting( $key );
	if ( $code ) {
		return '<div class="c21-idx c21-idx--' . esc_attr( $atts['mode'] ) . '">' . $code . '</div>';
	}
	// Placeholder until the MLS/IDX provider is confirmed.
	$search_page = get_page_by_path( 'search-homes' );
	$action      = $search_page ? get_permalink( $search_page ) : home_url( '/search-homes/' );
	ob_start();
	?>
	<form class="c21-idx c21-idx--placeholder" action="<?php echo esc_url( $action ); ?>" method="get" role="search" aria-label="Search homes for sale">
		<label class="screen-reader-text" for="c21-idx-q">City, address, or MLS #</label>
		<input id="c21-idx-q" type="search" name="q" placeholder="City, address, or MLS #">
		<button type="submit" class="c21-btn">Search Homes</button>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<p class="c21-admin-note">Admin note: MLS search placeholder. Paste the IDX embed code in Settings &rarr; Big Sky Site.</p>
		<?php endif; ?>
	</form>
	<?php
	return ob_get_clean();
}

function c21bs_render_fluent_form( $setting_key, $label ) {
	$id = (int) c21bs_setting( $setting_key );
	if ( ! $id || ! shortcode_exists( 'fluentform' ) ) {
		return current_user_can( 'manage_options' ) ? '<p class="c21-admin-note">Admin note: set the ' . esc_html( $label ) . ' ID in Settings &rarr; Big Sky Site.</p>' : '';
	}
	return '<div class="c21-form">' . do_shortcode( '[fluentform id="' . $id . '"]' ) . '</div>';
}

function c21bs_sc_lead_form() {
	return c21bs_render_fluent_form( 'lead_form_id', 'sitewide form' );
}

function c21bs_sc_seller_form() {
	return c21bs_render_fluent_form( 'seller_form_id', 'seller form' );
}

function c21bs_sc_agent_form() {
	return c21bs_render_fluent_form( 'agent_form_id', 'agent contact form' );
}

function c21bs_agent_card( $post, $contact = true ) {
	$title  = c21bs_meta( $post->ID, 'title' );
	$phone  = c21bs_meta( $post->ID, 'mobile', c21bs_meta( $post->ID, 'phone' ) );
	$email  = c21bs_meta( $post->ID, 'email' );
	$office = c21bs_agent_office( $post->ID );
	$url    = get_permalink( $post );
	$role   = implode( ' · ', array_filter( array( $title, $office ? $office['city'] : '' ) ) );
	$img    = get_the_post_thumbnail( $post, 'medium_large', array( 'loading' => 'lazy', 'alt' => $post->post_title . ', Century 21 Big Sky Real Estate agent' ) );
	ob_start();
	?>
	<article class="c21-agent">
		<a class="c21-photo" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $img ? $img : '<span class="c21-photo__label">Headshot coming soon</span>'; // phpcs:ignore ?>
		</a>
		<h3 class="c21-h3 c21-agent__name"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $post->post_title ); ?></a></h3>
		<?php if ( $role ) : ?><p class="c21-agent__role"><?php echo esc_html( $role ); ?></p><?php endif; ?>
		<?php if ( $contact && ( $phone || $email ) ) : ?>
			<p class="c21-agent__contact">
				<?php if ( $phone ) : ?><a href="tel:<?php echo esc_attr( c21bs_tel( $phone ) ); ?>"><?php echo esc_html( c21bs_phone_display( $phone ) ); ?></a><?php endif; ?>
				<?php if ( $email ) : ?><a href="<?php echo esc_url( c21bs_agent_message_url( $post->ID ) ); ?>">Message<span class="screen-reader-text"> <?php echo esc_html( $post->post_title ); ?></span></a><?php endif; ?>
			</p>
		<?php endif; ?>
	</article>
	<?php
	return ob_get_clean();
}

function c21bs_sc_agents( $atts ) {
	$atts = shortcode_atts( array( 'office' => '', 'area' => '', 'limit' => -1, 'names' => '', 'contact' => '1' ), $atts );
	$args = array(
		'post_type'      => 'c21_agent',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	);
	$meta = array();
	if ( $atts['office'] ) {
		$o = c21bs_office_for( $atts['office'] );
		if ( ! $o ) {
			return '';
		}
		$meta[] = array( 'key' => 'c21_office', 'value' => c21bs_office_match_values( $o ), 'compare' => 'IN' );
	}
	if ( $atts['area'] ) {
		$meta[] = array( 'key' => 'c21_areas', 'value' => sanitize_text_field( $atts['area'] ), 'compare' => 'LIKE' );
	}
	if ( $meta ) {
		$args['meta_query'] = $meta;
	}
	if ( $atts['names'] ) {
		// Hand-picked agents, in the order given. Names not found are skipped.
		$posts = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $atts['names'] ) ) ) as $name ) {
			$found = get_posts( array( 'post_type' => 'c21_agent', 'title' => $name, 'posts_per_page' => 1, 'no_found_rows' => true ) );
			if ( $found ) {
				$posts[] = $found[0];
			}
		}
	} else {
		$posts = get_posts( $args );
	}
	if ( ! $posts ) {
		return '';
	}
	$out = '<div class="c21-grid c21-grid--agents">';
	foreach ( $posts as $p ) {
		$out .= c21bs_agent_card( $p, '0' !== $atts['contact'] );
	}
	return $out . '</div>';
}

function c21bs_sc_communities( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts );
	$posts = get_posts( array(
		'post_type'      => 'c21_community',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	) );
	if ( ! $posts ) {
		return '';
	}
	$out = '<div class="c21-grid c21-grid--communities">';
	foreach ( $posts as $p ) {
		$tid     = (int) get_post_thumbnail_id( $p );
		$own_alt = c21bs_photo_credit( $tid ) ? (string) get_post_meta( $tid, '_wp_attachment_image_alt', true ) : '';
		$img     = get_the_post_thumbnail( $p, 'large', array( 'loading' => 'lazy', 'alt' => $own_alt ? $own_alt : $p->post_title . ' Montana' ) );
		$county  = c21bs_meta( $p->ID, 'county' );
		$excerpt = has_excerpt( $p ) ? get_the_excerpt( $p ) : '';
		$out    .= '<article class="c21-card c21-community-card"><a class="c21-card__media" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">'
			. ( $img ? $img : '<span class="c21-card__placeholder">Photo coming soon</span>' )
			. '</a><div class="c21-card__body"><h3 class="c21-card__title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></h3>'
			. ( $county ? '<p class="c21-card__meta">' . esc_html( $county ) . '</p>' : '' )
			. ( $excerpt ? '<p>' . esc_html( $excerpt ) . '</p>' : '' )
			. '<a class="c21-link" href="' . esc_url( get_permalink( $p ) ) . '">Explore ' . esc_html( $p->post_title ) . '</a></div></article>';
	}
	return $out . '</div>';
}

function c21bs_sc_agent_details() {
	$id = c21bs_current_id();
	if ( 'c21_agent' !== get_post_type( $id ) ) {
		return '';
	}
	$rows   = array();
	$title  = c21bs_meta( $id, 'title' );
	$office = c21bs_agent_office( $id );
	foreach ( array( 'mobile' => 'Mobile', 'phone' => 'Office' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$rows[] = '<li><span>' . esc_html( $label ) . '</span> <a href="tel:' . esc_attr( c21bs_tel( $v ) ) . '">' . esc_html( $v ) . '</a></li>';
		}
	}
	$email = c21bs_meta( $id, 'email' );
	if ( $email ) {
		$rows[] = '<li><span>Email</span> ' . c21bs_agent_message_link( $id ) . '</li>';
	}
	foreach ( array( 'areas' => 'Areas served', 'specialties' => 'Specialties', 'languages' => 'Languages', 'license' => 'MT License #' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$rows[] = '<li><span>' . esc_html( $label ) . '</span> ' . esc_html( $v ) . '</li>';
		}
	}
	$social = array();
	foreach ( array( 'website' => 'Website', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$social[] = '<a href="' . esc_url( $v ) . '" rel="noopener me" target="_blank">' . esc_html( $label ) . '</a>';
		}
	}
	$out  = '<div class="c21-agent-details">';
	$out .= $title ? '<p class="c21-agent-details__title">' . esc_html( $title ) . ( $office ? ' &middot; ' . ( $office['url'] ? '<a href="' . esc_url( $office['url'] ) . '">' . esc_html( $office['title'] ) . '</a>' : esc_html( $office['title'] ) ) : '' ) . '</p>' : '';
	$out .= '<ul class="c21-list">' . implode( '', $rows ) . '</ul>';
	$out .= $social ? '<p class="c21-social">' . implode( ' ', $social ) . '</p>' : '';

	// Personal side of the profile: only shown when the agent supplied it.
	$interests = array_filter( array_map( 'trim', explode( ',', c21bs_meta( $id, 'interests' ) ) ) );
	$ties      = c21bs_meta( $id, 'community' );
	if ( $interests || $ties ) {
		$first = strtok( get_the_title( $id ), ' ' );
		$out  .= '<div class="c21-agent-local"><h2 class="c21-agent-local__title">Get to know ' . esc_html( $first ) . '</h2>';
		$out  .= $ties ? wpautop( esc_html( $ties ) ) : '';
		if ( $interests ) {
			$out .= '<ul class="c21-tags">';
			foreach ( $interests as $i ) {
				$out .= '<li>' . esc_html( $i ) . '</li>';
			}
			$out .= '</ul>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

function c21bs_sc_community_quick_answer() {
	$id = c21bs_current_id();
	$qa = c21bs_meta( $id, 'quick_answer' );
	if ( ! $qa ) {
		return '';
	}
	return '<div class="c21-quick-answer"><p class="c21-eyebrow">Quick answer</p><p>' . esc_html( $qa ) . '</p></div>';
}

function c21bs_sc_community_facts() {
	$id    = c21bs_current_id();
	$rows  = array();
	foreach ( array( 'county' => 'County', 'region' => 'Region', 'population' => 'Population' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$rows[ $label ] = $v;
		}
	}
	foreach ( preg_split( '/\r?\n/', c21bs_meta( $id, 'highlights' ) ) as $line ) {
		if ( strpos( $line, ':' ) !== false ) {
			list( $label, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( $label && $value ) {
				$rows[ $label ] = $value;
			}
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$out = '<table class="c21-facts"><caption>' . esc_html( get_the_title( $id ) ) . ' at a glance</caption><tbody>';
	foreach ( $rows as $label => $value ) {
		$out .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}
	return $out . '</tbody></table>';
}

function c21bs_sc_faqs( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0, 'heading' => '' ), $atts );
	$id   = $atts['id'] ? (int) $atts['id'] : c21bs_current_id();
	$faqs = c21bs_parse_faqs( c21bs_meta( $id, 'faqs' ) );
	if ( ! $faqs ) {
		return '';
	}
	$heading = $atts['heading'] ? $atts['heading'] : 'Frequently asked questions about ' . get_the_title( $id );
	$out     = '<section class="c21-faqs" aria-labelledby="c21-faqs-h"><h2 id="c21-faqs-h">' . esc_html( $heading ) . '</h2>';
	foreach ( $faqs as $f ) {
		$out .= '<details class="c21-faq"><summary><h3>' . esc_html( $f['q'] ) . '</h3></summary><div class="c21-faq__a">' . wpautop( esc_html( $f['a'] ) ) . '</div></details>';
	}
	return $out . '</section>';
}

function c21bs_sc_community_agents() {
	$id    = c21bs_current_id();
	$town  = trim( preg_replace( '/,.*$/', '', get_the_title( $id ) ) );
	$grid  = c21bs_sc_agents( array( 'area' => $town ) );
	if ( ! $grid ) {
		$grid = c21bs_sc_agents( array( 'limit' => 4 ) );
	}
	return $grid;
}

function c21bs_sc_community_listings_link() {
	$id   = c21bs_current_id();
	$url  = c21bs_meta( $id, 'mls_url' );
	if ( ! $url ) {
		$base = c21bs_setting( 'idx_search_url' );
		$page = get_page_by_path( 'search-homes' );
		$url  = $base ? $base : ( $page ? get_permalink( $page ) : home_url( '/search-homes/' ) );
	}
	$town = trim( preg_replace( '/,.*$/', '', get_the_title( $id ) ) );
	return '<a class="c21-btn" href="' . esc_url( $url ) . '">View homes for sale in ' . esc_html( $town ) . '</a>';
}

function c21bs_office_block( $o ) {
	$out  = '<div class="c21-office" itemscope>';
	$here = $o['id'] && is_singular( 'c21_office' ) && (int) get_queried_object_id() === (int) $o['id'];
	$name = esc_html( $here ? $o['name'] : $o['title'] );
	$out .= '<h3>' . ( $o['url'] && ! $here ? '<a href="' . esc_url( $o['url'] ) . '">' . $name . '</a>' : $name ) . '</h3>';
	$out .= $here ? '' : '<p class="c21-office__name">' . esc_html( $o['name'] ) . '</p>';
	$out .= '<address>';
	$out .= $o['street'] ? esc_html( $o['street'] ) . '<br>' : '';
	$out .= esc_html( trim( $o['city'] . ', ' . $o['state'] . ' ' . $o['zip'], ', ' ) ) . '</address>';
	$out .= $o['phone'] ? '<p><a href="tel:' . esc_attr( c21bs_tel( $o['phone'] ) ) . '">' . esc_html( $o['phone'] ) . '</a></p>' : '';
	$out .= $o['email'] ? '<p><a href="' . esc_url( c21bs_page_url( 'plan-your-move' ) . '#plan' ) . '">Send the office a message <span aria-hidden="true">→</span></a></p>' : '';
	$out .= $o['hours'] ? '<p class="c21-office__hours">' . nl2br( esc_html( $o['hours'] ) ) . '</p>' : '';
	$out .= $o['map_url'] ? '<p><a class="c21-link" href="' . esc_url( $o['map_url'] ) . '" target="_blank" rel="noopener">Get directions</a></p>' : '';
	$out .= ! empty( $o['gbp_url'] ) && $here ? '<p><a class="c21-link" href="' . esc_url( $o['gbp_url'] ) . '" target="_blank" rel="noopener">Reviews on Google</a></p>' : '';
	return $out . '</div>';
}

function c21bs_sc_office( $atts ) {
	$atts = shortcode_atts( array( 'office' => '' ), $atts );
	$o    = c21bs_office_for( '' !== $atts['office'] ? $atts['office'] : c21bs_current_id() );
	if ( ! $o ) {
		return current_user_can( 'manage_options' ) ? '<p class="c21-admin-note">Admin note: add the office under Offices.</p>' : '';
	}
	return c21bs_office_block( $o );
}

function c21bs_sc_offices() {
	$offices = c21bs_offices();
	if ( ! $offices ) {
		return current_user_can( 'manage_options' ) ? '<p class="c21-admin-note">Admin note: add the offices under Offices.</p>' : '';
	}
	$out = '<div class="c21-grid c21-grid--offices">';
	foreach ( $offices as $o ) {
		$out .= c21bs_office_block( $o );
	}
	return $out . '</div>';
}

function c21bs_sc_mls_disclaimer() {
	$d = c21bs_setting( 'mls_disclaimer' );
	return $d ? '<div class="c21-mls-disclaimer">' . wp_kses_post( wpautop( $d ) ) . '</div>' : '';
}

/**
 * Breadcrumb trail. Also feeds BreadcrumbList schema.
 *
 * @return array<int, array{name:string,url:string}>
 */
function c21bs_breadcrumb_items() {
	$items = array( array( 'name' => 'Home', 'url' => home_url( '/' ) ) );
	if ( is_front_page() ) {
		return $items;
	}
	if ( is_singular( array( 'c21_agent', 'c21_community', 'c21_office' ) ) ) {
		$pt      = get_post_type();
		$obj     = get_post_type_object( $pt );
		$items[] = array( 'name' => $obj->labels->name, 'url' => get_post_type_archive_link( $pt ) );
		$items[] = array( 'name' => get_the_title(), 'url' => get_permalink() );
	} elseif ( is_post_type_archive() ) {
		$obj     = get_queried_object();
		$items[] = array( 'name' => $obj->labels->name, 'url' => get_post_type_archive_link( $obj->name ) );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $anc ) {
			$items[] = array( 'name' => get_the_title( $anc ), 'url' => get_permalink( $anc ) );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => get_permalink() );
	} elseif ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array( 'name' => get_the_title( $blog ), 'url' => get_permalink( $blog ) );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => get_permalink() );
	}
	return $items;
}

function c21bs_sc_breadcrumbs() {
	$items = c21bs_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		return '';
	}
	$out  = '<nav class="c21-breadcrumbs" aria-label="Breadcrumb"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		$out .= $i === $last
			? '<li aria-current="page">' . esc_html( $item['name'] ) . '</li>'
			: '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
	}
	return $out . '</ol></nav>';
}

// Allow [c21_*] shortcodes inside paragraph blocks in templates and template parts (e.g. footer year).
add_filter( 'render_block_core/paragraph', function ( $html ) {
	return false !== strpos( $html, '[c21_' ) ? do_shortcode( $html ) : $html;
} );

// Shortcode blocks: output the shortcode result as is. Core runs wpautop over it, which wraps
// links and inline markup in stray <p> tags inside our sections.
add_filter( 'pre_render_block', function ( $pre, $block ) {
	if ( null !== $pre || 'core/shortcode' !== ( $block['blockName'] ?? '' ) ) {
		return $pre;
	}
	return do_shortcode( trim( (string) $block['innerHTML'] ) );
}, 10, 2 );

// Shortcode blocks inside patterns used in templates are not run through do_shortcode by core.
add_filter( 'render_block_core/shortcode', function ( $html ) {
	// shortcode_unautop drops the <p> that core wraps around a standalone shortcode.
	return false !== strpos( $html, '[' ) ? do_shortcode( shortcode_unautop( $html ) ) : $html;
} );

/* ---------------------------------------------------------------------
 * Community page sections
 * ------------------------------------------------------------------- */

function c21bs_community_town( $id ) {
	return trim( preg_replace( '/,.*$/', '', get_the_title( $id ) ) );
}

function c21bs_sc_community_nav() {
	$id    = c21bs_current_id();
	$town  = c21bs_community_town( $id );
	$links = array( 'homes' => 'Homes for Sale', 'guide' => 'Living in ' . $town );
	if ( c21bs_meta( $id, 'lat' ) && c21bs_meta( $id, 'lng' ) ) {
		$links['map'] = 'Map';
	}
	if ( c21bs_parse_faqs( c21bs_meta( $id, 'faqs' ) ) ) {
		$links['c21-faqs-h'] = 'FAQs';
	}
	$links['agents'] = 'Local Agents';
	$links['nearby'] = 'Nearby Towns';
	$out = '<nav class="c21-section-nav" aria-label="On this page"><ul>';
	foreach ( $links as $anchor => $label ) {
		$out .= '<li><a href="#' . esc_attr( $anchor ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $out . '</ul></nav>';
}

function c21bs_sc_community_homes() {
	$id   = c21bs_current_id();
	$town = c21bs_community_town( $id );
	return '<section id="homes" class="c21-community-homes" aria-labelledby="homes-h">'
		. '<h2 id="homes-h">Homes for sale in ' . esc_html( $town ) . ', MT</h2>'
		. c21bs_sc_idx_search( array( 'mode' => 'quick' ) )
		. '<p class="c21-community-homes__more">' . c21bs_sc_community_listings_link() . '</p>'
		. '</section>';
}

function c21bs_sc_community_map() {
	$id  = c21bs_current_id();
	$lat = (float) c21bs_meta( $id, 'lat' );
	$lng = (float) c21bs_meta( $id, 'lng' );
	if ( ! $lat || ! $lng ) {
		return '';
	}
	$town = c21bs_community_town( $id );
	$bbox = implode( ',', array( $lng - 0.12, $lat - 0.06, $lng + 0.12, $lat + 0.06 ) );
	$src  = add_query_arg( array( 'bbox' => $bbox, 'layer' => 'mapnik', 'marker' => $lat . ',' . $lng ), 'https://www.openstreetmap.org/export/embed.html' );
	$big  = 'https://www.openstreetmap.org/?mlat=' . $lat . '&mlon=' . $lng . '#map=12/' . $lat . '/' . $lng;
	return '<section id="map" class="c21-community-map" aria-labelledby="map-h">'
		. '<h2 id="map-h">Map of ' . esc_html( $town ) . ', Montana</h2>'
		. '<div class="c21-map"><iframe title="' . esc_attr( 'Map of ' . $town . ', Montana' ) . '" src="' . esc_url( $src ) . '" loading="lazy" referrerpolicy="no-referrer"></iframe></div>'
		. '<p><a class="c21-link" href="' . esc_url( $big ) . '" target="_blank" rel="noopener">View larger map</a></p>'
		. '</section>';
}

function c21bs_sc_nearby_communities( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 4 ), $atts );
	$id   = c21bs_current_id();
	$lat  = (float) c21bs_meta( $id, 'lat' );
	$lng  = (float) c21bs_meta( $id, 'lng' );
	$rows = array();
	foreach ( get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 100, 'exclude' => array( $id ), 'no_found_rows' => true ) ) as $p ) {
		$plat = (float) c21bs_meta( $p->ID, 'lat' );
		$plng = (float) c21bs_meta( $p->ID, 'lng' );
		$dist = ( $lat && $plat ) ? c21bs_miles( $lat, $lng, $plat, $plng ) : null;
		$rows[] = array( 'post' => $p, 'dist' => $dist );
	}
	if ( ! $rows ) {
		return '';
	}
	usort( $rows, fn( $a, $b ) => ( $a['dist'] ?? PHP_INT_MAX ) <=> ( $b['dist'] ?? PHP_INT_MAX ) );
	$rows = array_slice( $rows, 0, (int) $atts['limit'] );
	$out  = '<section id="nearby" class="c21-nearby" aria-labelledby="nearby-h"><h2 id="nearby-h">Towns near ' . esc_html( c21bs_community_town( $id ) ) . '</h2><ul class="c21-nearby__list">';
	foreach ( $rows as $r ) {
		$p      = $r['post'];
		$county = c21bs_meta( $p->ID, 'county' );
		$meta   = array_filter( array( $county, null !== $r['dist'] ? 'About ' . round( $r['dist'] ) . ' miles as the crow flies' : '' ) );
		$out   .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '"><strong>' . esc_html( $p->post_title ) . '</strong>'
			. ( $meta ? '<span>' . esc_html( implode( ' · ', $meta ) ) . '</span>' : '' ) . '</a></li>';
	}
	return $out . '</ul></section>';
}

/**
 * Straight-line distance in miles.
 */
function c21bs_miles( $lat1, $lng1, $lat2, $lng2 ) {
	$r    = 3958.8;
	$dlat = deg2rad( $lat2 - $lat1 );
	$dlng = deg2rad( $lng2 - $lng1 );
	$a    = sin( $dlat / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $dlng / 2 ) ** 2;
	return $r * 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
}

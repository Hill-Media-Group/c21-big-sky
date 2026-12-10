<?php
/**
 * Shortcodes used by the block theme templates and patterns.
 *
 * [c21_idx_search mode="quick|full"]   MLS search embed (placeholder until provider is set)
 * [c21_lead_form]                      Sitewide realtor/newsletter form
 * [c21_agent_form]                     Routed agent contact form (agent pages)
 * [c21_agents office="" area="" limit=""]
 * [c21_communities limit=""]
 * [c21_agent_details]                  Contact card for the current agent
 * [c21_community_quick_answer]         Answer-first summary for the current community
 * [c21_community_facts]                At-a-glance facts table
 * [c21_faqs]                           FAQ accordion for the current post
 * [c21_community_agents]               Agents who serve the current community
 * [c21_community_listings_link]        "View homes for sale in X" button
 * [c21_office office="polson|plains"]  Office NAP block
 * [c21_offices]                        All offices
 * [c21_breadcrumbs]
 * [c21_year]
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	$codes = array(
		'c21_idx_search', 'c21_lead_form', 'c21_agent_form', 'c21_agents', 'c21_communities',
		'c21_agent_details', 'c21_community_quick_answer', 'c21_community_facts', 'c21_faqs',
		'c21_community_agents', 'c21_community_listings_link', 'c21_office', 'c21_offices',
		'c21_breadcrumbs', 'c21_year', 'c21_mls_disclaimer',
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

function c21bs_sc_agent_form() {
	return c21bs_render_fluent_form( 'agent_form_id', 'agent contact form' );
}

function c21bs_agent_card( $post ) {
	$title  = c21bs_meta( $post->ID, 'title' );
	$phone  = c21bs_meta( $post->ID, 'mobile', c21bs_meta( $post->ID, 'phone' ) );
	$office = c21bs_meta( $post->ID, 'office' );
	$img    = get_the_post_thumbnail( $post, 'medium_large', array( 'loading' => 'lazy', 'alt' => $post->post_title . ', Century 21 Big Sky' ) );
	ob_start();
	?>
	<article class="c21-card c21-agent-card">
		<a class="c21-card__media" href="<?php echo esc_url( get_permalink( $post ) ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $img ? $img : '<span class="c21-card__placeholder">Photo coming soon</span>'; // phpcs:ignore ?>
		</a>
		<div class="c21-card__body">
			<h3 class="c21-card__title"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a></h3>
			<?php if ( $title ) : ?><p class="c21-card__meta"><?php echo esc_html( $title ); ?></p><?php endif; ?>
			<?php if ( $office ) : ?><p class="c21-card__meta"><?php echo esc_html( ucfirst( $office ) ); ?> Office</p><?php endif; ?>
			<?php if ( $phone ) : ?><p class="c21-card__meta"><a href="tel:<?php echo esc_attr( c21bs_tel( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></p><?php endif; ?>
			<a class="c21-link" href="<?php echo esc_url( get_permalink( $post ) ); ?>">View profile<span class="screen-reader-text"> of <?php echo esc_html( $post->post_title ); ?></span></a>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

function c21bs_sc_agents( $atts ) {
	$atts = shortcode_atts( array( 'office' => '', 'area' => '', 'limit' => -1 ), $atts );
	$args = array(
		'post_type'      => 'c21_agent',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	);
	$meta = array();
	if ( $atts['office'] ) {
		$meta[] = array( 'key' => 'c21_office', 'value' => sanitize_key( $atts['office'] ) );
	}
	if ( $atts['area'] ) {
		$meta[] = array( 'key' => 'c21_areas', 'value' => sanitize_text_field( $atts['area'] ), 'compare' => 'LIKE' );
	}
	if ( $meta ) {
		$args['meta_query'] = $meta;
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '';
	}
	$out = '<div class="c21-grid c21-grid--agents">';
	foreach ( $posts as $p ) {
		$out .= c21bs_agent_card( $p );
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
		$img     = get_the_post_thumbnail( $p, 'large', array( 'loading' => 'lazy', 'alt' => $p->post_title . ' Montana' ) );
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
	$office = c21bs_meta( $id, 'office' );
	foreach ( array( 'mobile' => 'Mobile', 'phone' => 'Office' ) as $k => $label ) {
		$v = c21bs_meta( $id, $k );
		if ( $v ) {
			$rows[] = '<li><span>' . esc_html( $label ) . '</span> <a href="tel:' . esc_attr( c21bs_tel( $v ) ) . '">' . esc_html( $v ) . '</a></li>';
		}
	}
	$email = c21bs_meta( $id, 'email' );
	if ( $email ) {
		$rows[] = '<li><span>Email</span> <a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a></li>';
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
	$out .= $title ? '<p class="c21-agent-details__title">' . esc_html( $title ) . ( $office ? ' &middot; ' . esc_html( ucfirst( $office ) ) . ' Office' : '' ) . '</p>' : '';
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
	$out .= '<h3>' . esc_html( $o['name'] ) . '</h3><address>';
	$out .= $o['street'] ? esc_html( $o['street'] ) . '<br>' : '';
	$out .= esc_html( trim( $o['city'] . ', ' . $o['state'] . ' ' . $o['zip'], ', ' ) ) . '</address>';
	$out .= $o['phone'] ? '<p><a href="tel:' . esc_attr( c21bs_tel( $o['phone'] ) ) . '">' . esc_html( $o['phone'] ) . '</a></p>' : '';
	$out .= $o['email'] ? '<p><a href="mailto:' . esc_attr( antispambot( $o['email'] ) ) . '">' . esc_html( antispambot( $o['email'] ) ) . '</a></p>' : '';
	$out .= $o['hours'] ? '<p class="c21-office__hours">' . nl2br( esc_html( $o['hours'] ) ) . '</p>' : '';
	$out .= $o['map_url'] ? '<p><a class="c21-link" href="' . esc_url( $o['map_url'] ) . '" target="_blank" rel="noopener">Get directions</a></p>' : '';
	return $out . '</div>';
}

function c21bs_sc_office( $atts ) {
	$atts    = shortcode_atts( array( 'office' => 'polson' ), $atts );
	$offices = c21bs_offices();
	$o       = $offices[ sanitize_key( $atts['office'] ) ] ?? null;
	if ( ! $o ) {
		return current_user_can( 'manage_options' ) ? '<p class="c21-admin-note">Admin note: add office details in Settings &rarr; Big Sky Site.</p>' : '';
	}
	return c21bs_office_block( $o );
}

function c21bs_sc_offices() {
	$offices = c21bs_offices();
	if ( ! $offices ) {
		return current_user_can( 'manage_options' ) ? '<p class="c21-admin-note">Admin note: add office details in Settings &rarr; Big Sky Site.</p>' : '';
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
	if ( is_singular( array( 'c21_agent', 'c21_community' ) ) ) {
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

// Shortcode blocks inside patterns used in templates are not run through do_shortcode by core.
add_filter( 'render_block_core/shortcode', function ( $html ) {
	return false !== strpos( $html, '[' ) ? do_shortcode( $html ) : $html;
} );

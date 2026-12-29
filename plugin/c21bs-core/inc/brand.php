<?php
/**
 * Brand assets and sitewide chrome: logo lockups, utility bar, the Plan your move
 * button and the footer.
 *
 * Logo files ship with the theme (assets/images/brand/) and are imported into the
 * media library by `wp c21 brand`. Output always prefers the media library copy.
 *
 * Franchise rules (CENTURY 21 Masterbrand Guidelines): use the supplied Wordmark + DBA
 * lockup only, never retyped; min 140px wide on screen; the Seal is never locked up
 * with the Wordmark.
 */
defined( 'ABSPATH' ) || exit;

const C21BS_BRAND_OPTION = 'c21bs_brand';

/**
 * Brand files shipped with the theme. key => [file, alt text].
 *
 * @return array<string, array{0:string,1:string}>
 */
function c21bs_brand_files() {
	return array(
		'wordmark-grey'  => array( 'c21-big-sky-wordmark-grey.png', 'Century 21 Big Sky Real Estate' ),
		'wordmark-gold'  => array( 'c21-big-sky-wordmark-gold.png', 'Century 21 Big Sky Real Estate' ),
		'wordmark-white' => array( 'c21-big-sky-wordmark-white.png', 'Century 21 Big Sky Real Estate' ),
		'seal-gold'      => array( 'c21-seal-gold.png', 'Century 21 Seal' ),
		'seal-grey'      => array( 'c21-seal-obsessed-grey.png', 'Century 21 Seal' ),
		'seal-white'     => array( 'c21-seal-white.png', 'Century 21 Seal' ),
		'site-icon'      => array( 'c21-site-icon.png', 'Century 21 Seal' ),
		'equal-housing'  => array( 'equal-housing-opportunity.png', 'Equal Housing Opportunity' ),
		'realtor'        => array( 'realtor-mark.png', 'REALTOR®' ),
	);
}

/**
 * Attachment ID of a brand asset in the media library, or 0.
 */
function c21bs_brand_id( $key ) {
	$ids = get_option( C21BS_BRAND_OPTION, array() );
	$id  = isset( $ids[ $key ] ) ? (int) $ids[ $key ] : 0;
	return ( $id && get_post( $id ) ) ? $id : 0;
}

/**
 * <img> for a brand asset: media library copy first, theme file as fallback.
 */
function c21bs_brand_img( $key, $width, $attrs = array() ) {
	$files = c21bs_brand_files();
	if ( ! isset( $files[ $key ] ) ) {
		return '';
	}
	$alt   = $attrs['alt'] ?? $files[ $key ][1];
	$class = trim( 'c21-brand c21-brand--' . $key . ' ' . ( $attrs['class'] ?? '' ) );
	$id    = c21bs_brand_id( $key );
	$extra = array(
		'alt'      => $alt,
		'class'    => $class,
		'loading'  => $attrs['loading'] ?? 'eager',
		'decoding' => 'async',
		'style'    => 'width:' . (int) $width . 'px;height:auto',
	);
	if ( $id ) {
		return wp_get_attachment_image( $id, 'medium_large', false, $extra );
	}
	$url = get_theme_file_uri( 'assets/images/brand/' . $files[ $key ][0] );
	$out = '<img src="' . esc_url( $url ) . '"';
	foreach ( $extra as $k => $v ) {
		$out .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}
	return $out . ' width="' . (int) $width . '">';
}

/**
 * [c21_logo variant="grey|gold|white" link="1" width="220"]
 */
function c21bs_sc_logo( $atts ) {
	$atts    = shortcode_atts( array( 'variant' => 'grey', 'link' => '1', 'width' => '220', 'class' => '' ), $atts );
	$variant = in_array( $atts['variant'], array( 'grey', 'gold', 'white' ), true ) ? $atts['variant'] : 'grey';
	$width   = max( 140, (int) $atts['width'] ); // Franchise minimum on screen.
	$img     = c21bs_brand_img( 'wordmark-' . $variant, $width );
	$class   = trim( 'c21-logo ' . $atts['class'] );
	if ( '1' !== (string) $atts['link'] ) {
		return '<span class="' . esc_attr( $class ) . '">' . $img . '</span>';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="Century 21 Big Sky Real Estate home">' . $img . '</a>';
}

/**
 * Display phone as 406-883-5387.
 */
function c21bs_phone_display( $phone ) {
	$d = preg_replace( '/\D/', '', (string) $phone );
	if ( 11 === strlen( $d ) && '1' === $d[0] ) {
		$d = substr( $d, 1 );
	}
	return 10 === strlen( $d ) ? substr( $d, 0, 3 ) . '-' . substr( $d, 3, 3 ) . '-' . substr( $d, 6 ) : (string) $phone;
}

/**
 * [c21_utility_bar]: service area on the left, both office phones on the right.
 */
function c21bs_sc_utility_bar() {
	$out = '<div class="c21-utility__inner"><span class="c21-utility__area">Real estate in Lake and Sanders County, Montana</span><span class="c21-utility__phones">';
	foreach ( c21bs_offices() as $o ) {
		if ( empty( $o['phone'] ) ) {
			continue;
		}
		$out .= '<a href="tel:' . esc_attr( c21bs_tel( $o['phone'] ) ) . '">' . esc_html( $o['city'] . ' ' . c21bs_phone_display( $o['phone'] ) ) . '</a>';
	}
	return $out . '</span></div>';
}

/** "a Polson", "an Arlee". */
function c21bs_a_an( $word ) {
	return ( preg_match( '/^[aeiou]/i', $word ) ? 'an ' : 'a ' ) . $word;
}

/**
 * [c21_plan_button class="c21-btn--dark"]: the one header action. Opens the Plan Your Move
 * page (or jumps to its form when already there). Agent and community pages jump to their own form.
 */
function c21bs_sc_plan_button( $atts ) {
	$atts = shortcode_atts( array( 'class' => '', 'label' => 'Plan your move' ), $atts );
	$plan = get_page_by_path( 'plan-your-move' );
	$href = ( $plan && 'publish' === $plan->post_status && ! is_page( $plan->ID ) ) ? get_permalink( $plan ) : '#plan';
	if ( is_singular( 'c21_agent' ) ) {
		$atts['label'] = 'Contact ' . c21bs_first_name( get_queried_object_id() );
		$href          = '#contact';
	} elseif ( is_page( 'sell' ) ) {
		$atts['label'] = 'Get a pricing opinion';
		$href          = '#pricing';
	} elseif ( is_singular( 'c21_community' ) ) {
		$atts['label'] = 'Talk to ' . c21bs_a_an( c21bs_community_town( get_queried_object_id() ) ) . ' agent';
		$href          = '#talk';
	}
	return '<a class="' . esc_attr( trim( 'c21-btn ' . $atts['class'] ) ) . '" href="' . esc_attr( $href ) . '">' . esc_html( $atts['label'] ) . '</a>';
}

/**
 * [c21_site_footer]: lockup, both offices, links and the required franchise lines.
 */
function c21bs_sc_site_footer() {
	$links = array(
		'Relocation guide' => '/move-to-montana/',
		'Communities'      => '/communities/',
		'Search homes'     => '/search-homes/',
		'Agents'           => '/agents/',
		'Sell'             => '/sell/',
		'Careers'          => '/careers/',
	);
	ob_start();
	?>
	<div class="c21-footer__grid">
		<div class="c21-footer__brand">
			<?php echo c21bs_sc_logo( array( 'variant' => 'white', 'link' => '1', 'width' => '200' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p>Local guides for people moving to northwest Montana.</p>
		</div>
		<?php foreach ( c21bs_offices() as $o ) : ?>
			<div class="c21-footer__office">
				<h2 class="c21-footer__h"><?php if ( ! empty( $o['url'] ) ) : ?><a href="<?php echo esc_url( $o['url'] ); ?>"><?php echo esc_html( $o['city'] . ' office' ); ?></a><?php else : ?><?php echo esc_html( $o['city'] . ' office' ); ?><?php endif; ?></h2>
				<address>
					<?php if ( $o['street'] ) : ?>
						<?php echo esc_html( $o['street'] ); ?><br>
					<?php endif; ?>
					<?php echo esc_html( trim( $o['city'] . ', ' . $o['state'] . ' ' . $o['zip'], ', ' ) ); ?>
					<?php if ( $o['phone'] ) : ?>
						<br><a href="tel:<?php echo esc_attr( c21bs_tel( $o['phone'] ) ); ?>"><?php echo esc_html( c21bs_phone_display( $o['phone'] ) ); ?></a>
					<?php endif; ?>
				</address>
			</div>
		<?php endforeach; ?>
		<nav class="c21-footer__links" aria-label="Footer">
			<h2 class="c21-footer__h">Explore</h2>
			<ul>
				<?php foreach ( $links as $label => $path ) : ?>
					<li><a href="<?php echo esc_url( home_url( $path ) ); ?>"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
	<?php echo c21bs_sc_mls_disclaimer(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="c21-footer__legal">
		<p class="c21-footer__marks">
			<?php echo c21bs_brand_img( 'equal-housing', 34, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo c21bs_brand_img( 'realtor', 30, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span>Each office is independently owned and operated. Equal Housing Opportunity. REALTOR®</span>
		</p>
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Century 21 Big Sky Real Estate · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a> · <a href="<?php echo esc_url( home_url( '/photo-credits/' ) ); ?>">Photo Credits</a></p>
	</div>
	<?php
	return ob_get_clean();
}

add_action( 'init', function () {
	foreach ( array( 'c21_logo', 'c21_utility_bar', 'c21_plan_button', 'c21_site_footer' ) as $code ) {
		add_shortcode( $code, 'c21bs_sc_' . substr( $code, 4 ) );
	}
} );

// Seal as favicon when no site icon has been set in the Customizer.
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	$id  = c21bs_brand_id( 'site-icon' );
	$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : get_theme_file_uri( 'assets/images/brand/c21-site-icon.png' );
	echo '<link rel="icon" href="' . esc_url( $url ) . '" sizes="512x512">' . "\n";
}, 5 );

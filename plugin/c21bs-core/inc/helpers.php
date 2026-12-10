<?php
defined( 'ABSPATH' ) || exit;

/**
 * Read a post meta value with the plugin prefix.
 */
function c21bs_meta( $post_id, $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_c21_' . $key, true );
	return ( '' === $value || null === $value ) ? $default : $value;
}

/**
 * Format a phone number for a tel: link.
 */
function c21bs_tel( $phone ) {
	return preg_replace( '/[^0-9+]/', '', (string) $phone );
}

/**
 * Parse FAQ text stored as blocks of "Q: ...\nA: ..." separated by blank lines.
 *
 * @return array<int, array{q:string,a:string}>
 */
function c21bs_parse_faqs( $raw ) {
	$faqs  = array();
	$raw   = str_replace( "\r", '', (string) $raw );
	$items = preg_split( "/\n\s*\n/", trim( $raw ) );
	foreach ( $items as $item ) {
		if ( preg_match( '/^Q:\s*(.+?)\nA:\s*(.+)$/s', trim( $item ), $m ) ) {
			$faqs[] = array(
				'q' => trim( $m[1] ),
				'a' => trim( $m[2] ),
			);
		}
	}
	return $faqs;
}

/**
 * Offices configured in settings, keyed by slug.
 *
 * @return array<string, array>
 */
function c21bs_offices() {
	$opts    = c21bs_settings();
	$offices = array();
	foreach ( array( 'polson', 'plains' ) as $slug ) {
		$o = $opts['offices'][ $slug ] ?? array();
		if ( empty( $o['name'] ) ) {
			continue;
		}
		$offices[ $slug ] = $o;
	}
	return $offices;
}

/**
 * True when a dedicated SEO plugin handles meta tags.
 */
function c21bs_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'SlimSEO\\Plugin' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

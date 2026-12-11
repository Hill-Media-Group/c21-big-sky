<?php
/**
 * Century 21 Big Sky block theme.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/components.css', 'assets/css/theme.css' ) );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 400, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'c21-components', get_theme_file_uri( 'assets/css/components.css' ), array(), $ver );
	wp_enqueue_style( 'c21-big-sky', get_theme_file_uri( 'assets/css/theme.css' ), array( 'c21-components' ), $ver );
} );

add_action( 'init', function () {
	register_block_pattern_category( 'c21-big-sky', array( 'label' => 'Century 21 Big Sky' ) );
	register_block_style( 'core/button', array( 'name' => 'c21-dark', 'label' => 'Dark' ) );
	register_block_style( 'core/button', array( 'name' => 'c21-ghost-light', 'label' => 'Ghost on photo' ) );
} );

// Preload the two fonts used above the fold.
add_action( 'wp_head', function () {
	foreach ( array( 'montserrat-variable.woff2', 'barlow-semi-condensed-500.woff2' ) as $file ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( 'assets/fonts/' . $file ) ) );
	}
}, 1 );

// Do not load emoji scripts; small win for page speed.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

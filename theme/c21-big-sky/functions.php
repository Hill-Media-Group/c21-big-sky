<?php
/**
 * Century 21 Big Sky block theme.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/theme.css' );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 400, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'c21-big-sky', get_theme_file_uri( 'assets/css/theme.css' ), array(), $ver );
} );

add_action( 'init', function () {
	register_block_pattern_category( 'c21-big-sky', array( 'label' => 'Century 21 Big Sky' ) );
} );

// Do not load emoji scripts; small win for page speed.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

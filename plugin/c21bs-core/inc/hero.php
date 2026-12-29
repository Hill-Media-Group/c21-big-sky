<?php
/**
 * Hero media: a photo or a looping video behind any hero group with the class "c21-hero"
 * (homepage, community pages, office pages).
 *
 * Fields (Hero Media box): photo, video (MP4 or WebM from the media library) and caption.
 * The video uses the photo as its poster. With no hero photo, the featured image is used.
 * Video plays muted and looped, never for visitors who ask for reduced motion, and has a
 * pause button.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( array(
		'key'        => 'group_c21_hero',
		'title'      => 'Hero Media',
		'fields'     => array(
			array(
				'key'           => 'field_c21_hero_image',
				'name'          => 'c21_hero_image',
				'label'         => 'Hero photo',
				'type'          => 'image',
				'return_format' => 'id',
				'preview_size'  => 'medium',
				'library'       => 'all',
				'instructions'  => 'Wide landscape photo, at least 2400px wide. Also used as the video poster. Agents: a photo that shows their personality (fishing, on the lake, at a local event). Leave empty to use the featured image (agents: their office photo).',
			),
			array(
				'key'           => 'field_c21_hero_video',
				'name'          => 'c21_hero_video',
				'label'         => 'Hero video (optional)',
				'type'          => 'file',
				'return_format' => 'id',
				'library'       => 'all',
				'mime_types'    => 'mp4,webm',
				'instructions'  => 'MP4 (H.264) or WebM, no sound, 10–30 seconds, under 10 MB. Plays muted on a loop behind the headline. When set, it replaces the photo; the photo shows while it loads.',
			),
			array(
				'key'          => 'field_c21_hero_caption',
				'name'         => 'c21_hero_caption',
				'label'        => 'Hero caption',
				'type'         => 'text',
				'maxlength'    => 80,
				'instructions' => 'Where the photo or video was taken, e.g. Flathead Lake from Polson Bay.',
			),
		),
		'location'   => array(
			array( array( 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_community' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_office' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'c21_agent' ) ),
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ),
		),
		'position'   => 'acf_after_title',
		'menu_order' => -10,
	) );
} );

/**
 * The post whose hero fields apply on this request.
 */
function c21bs_hero_post_id() {
	if ( is_front_page() ) {
		return (int) get_option( 'page_on_front' );
	}
	return is_singular() ? (int) get_queried_object_id() : 0;
}

/**
 * @return array{image:int,video:string,type:string,caption:string}
 */
function c21bs_hero_media( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : c21bs_hero_post_id();
	$empty   = array( 'image' => 0, 'video' => '', 'type' => '', 'caption' => '' );
	if ( ! $post_id ) {
		$ph = function_exists( 'c21bs_placeholder_hero_key' ) ? c21bs_photo_id( c21bs_placeholder_hero_key() ) : 0;
		return $ph ? array( 'image' => $ph, 'video' => '', 'type' => '', 'caption' => '' ) : $empty;
	}
	$image = (int) c21bs_meta( $post_id, 'hero_image' );
	if ( ! $image && 'c21_agent' === get_post_type( $post_id ) ) {
		// An agent's featured image is the headshot, never a hero. Fall back to their office's photo.
		$office = function_exists( 'c21bs_agent_office' ) ? c21bs_agent_office( $post_id ) : null;
		if ( $office && ! empty( $office['id'] ) ) {
			$image = (int) c21bs_meta( $office['id'], 'hero_image' );
			$image = $image ? $image : (int) get_post_thumbnail_id( $office['id'] );
		}
	} elseif ( ! $image ) {
		$image = (int) get_post_thumbnail_id( $post_id );
	}
	if ( ! $image && function_exists( 'c21bs_placeholder_hero_key' ) && is_singular() ) {
		$image = c21bs_photo_id( c21bs_placeholder_hero_key() );
	}
	$vid   = (int) c21bs_meta( $post_id, 'hero_video' );
	$video = $vid ? (string) wp_get_attachment_url( $vid ) : '';
	if ( ! $image && ! $video ) {
		return $empty;
	}
	return array(
		'image'   => $image,
		'video'   => $video,
		'type'    => $video ? (string) get_post_mime_type( $vid ) : '',
		'caption' => (string) c21bs_meta( $post_id, 'hero_caption' ),
	);
}

function c21bs_hero_media_html( $m ) {
	$out = '<div class="c21-hero__media" aria-hidden="true">';
	if ( $m['video'] ) {
		$poster = $m['image'] ? wp_get_attachment_image_url( $m['image'], 'full' ) : '';
		$out   .= '<video class="c21-hero__video" muted loop playsinline preload="metadata"' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . '>'
			. '<source src="' . esc_url( $m['video'] ) . '"' . ( $m['type'] ? ' type="' . esc_attr( $m['type'] ) . '"' : '' ) . '></video>';
	} else {
		$pos  = (string) get_post_meta( $m['image'], '_c21_position', true );
		$out .= wp_get_attachment_image( $m['image'], 'full', false, array(
			'class'         => 'c21-hero__img',
			'style'         => $pos ? 'object-position:' . $pos : '',
			'alt'           => '',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
			'sizes'         => '100vw',
		) );
	}
	$out .= '</div>';
	if ( $m['video'] ) {
		$out .= '<button type="button" class="c21-hero__toggle" aria-label="Pause background video"></button>';
		wp_enqueue_script( 'c21bs-hero', C21BS_URL . 'assets/hero.js', array(), C21BS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	return $out;
}

// Put the media inside the hero group, behind the scrim.
add_filter( 'render_block_core/group', function ( $html, $block ) {
	$classes = preg_split( '/\s+/', (string) ( $block['attrs']['className'] ?? '' ) );
	if ( ! in_array( 'c21-hero', $classes, true ) ) {
		return $html;
	}
	$m = c21bs_hero_media();
	if ( ! $m['image'] && ! $m['video'] ) {
		return $html;
	}
	$html = preg_replace( '/class="/', 'class="c21-hero--media ' . ( $m['video'] ? 'c21-hero--video ' : '' ), $html, 1 );
	$pos  = strpos( $html, '>' );
	return false === $pos ? $html : substr( $html, 0, $pos + 1 ) . c21bs_hero_media_html( $m ) . substr( $html, $pos + 1 );
}, 10, 2 );

// [c21_hero_caption]: the caption text, plus the photo credit when the photo's license asks for one.
add_action( 'init', function () {
	add_shortcode( 'c21_hero_caption', function () {
		$m = c21bs_hero_media();
		if ( ! $m['image'] && ! $m['video'] ) {
			return '';
		}
		$credit = $m['video'] ? null : c21bs_photo_credit( $m['image'] );
		if ( ! $credit ) {
			return esc_html( $m['caption'] );
		}
		$caption = $m['caption'] ? $m['caption'] : (string) wp_get_attachment_caption( $m['image'] );
		return '<span class="c21-hero__place">' . esc_html( $caption ) . '</span> <span class="c21-hero__credit">' . c21bs_photo_credit_html( $credit ) . '</span>';
	} );
} );

// The homepage hero photo is the LCP image: preload it.
add_action( 'wp_head', function () {
	if ( ! is_front_page() && ! is_singular( array( 'c21_community', 'c21_office' ) ) ) {
		return;
	}
	$m = c21bs_hero_media();
	if ( $m['video'] || ! $m['image'] ) {
		return;
	}
	$src    = wp_get_attachment_image_url( $m['image'], 'full' );
	$srcset = wp_get_attachment_image_srcset( $m['image'], 'full' );
	if ( $src ) {
		printf( '<link rel="preload" as="image" href="%s"%s imagesizes="100vw" fetchpriority="high">' . "\n", esc_url( $src ), $srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '' );
	}
}, 2 );

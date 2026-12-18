<?php
/**
 * Placeholder photography for client previews.
 *
 * Licensed stock photos (Unsplash) fill the photo slots until the client's own photos are ready.
 * `wp c21 photos` imports them and assigns them only where a slot is empty. Every import is
 * flagged `_c21_placeholder`, so `wp c21 photos --remove` takes them all back out, and a real
 * photo set by an editor is never replaced.
 *
 * [c21_photo key="guide" label="..." class="c21-photo--tall"]  A pattern photo slot.
 */
defined( 'ABSPATH' ) || exit;

const C21BS_PHOTOS_OPTION = 'c21bs_placeholder_photos';

/**
 * Manifest: key => source, alt text, caption, photographer, photo page, SEO file name (no extension).
 * Alt text and captions describe what is in the frame. None of these photos claim a specific town.
 */
function c21bs_placeholder_manifest() {
	$u = 'https://images.unsplash.com/';
	return array(
		'hero'          => array( $u . 'photo-1602347615074-470b2dd82bcb', 'Mission Mountains at sunset above the water, western Montana', 'Mission Mountains at sunset', 'Colter Olmstead', 'https://unsplash.com/photos/C0j7xkbi7zQ', 'mission-mountains-sunset-western-montana' ),
		'guide'         => array( $u . 'photo-1679087660651-996cea368dd7', 'Fenced pasture below the mountains in western Montana', 'Fenced pasture and open country', 'Steven Cordes', 'https://unsplash.com/photos/xmMTBTSH2m0', 'fenced-pasture-mountains-montana-acreage' ),
		'plan'          => array( $u . 'photo-1619802853759-a90b1473770a', 'Snow on the mountains of western Montana in winter', 'Snow on the mountains, winter', 'Colter Olmstead', 'https://unsplash.com/photos/d_bnuD2go9k', 'snow-mountains-winter-western-montana' ),
		'town-polson'   => array( $u . 'photo-1718992560064-9fbb68ad90d3', 'Lake surrounded by forested mountains in northwest Montana', 'Lake and mountains', 'Alek Newton', 'https://unsplash.com/photos/XVntOdjqeNk', 'lake-mountains-northwest-montana' ),
		'town-plains'   => array( $u . 'photo-1733517593898-552698ed8f77', 'River valley with mountains behind it in western Montana', 'Valley and mountains', 'Joss Woodhead', 'https://unsplash.com/photos/FWCJBInaANs', 'river-valley-mountains-western-montana' ),
		'town-hot-springs' => array( $u . 'photo-1779397144136-72e790df7cdd', 'Small-town street with old brick buildings in Montana', 'Main street, small-town Montana', 'Steven Cordes', 'https://unsplash.com/photos/vWcfKNBJM_I', 'small-town-main-street-montana' ),
		'town-ronan'    => array( $u . 'photo-1646628043840-167275853952', 'Cattle grazing in a valley below snow-capped mountains, Montana', 'Valley ranch land below the mountains', 'Nic Y-C', 'https://unsplash.com/photos/cjl20-gMEMA', 'cattle-ranch-valley-mountains-montana' ),
		'town-bigfork'  => array( $u . 'photo-1771224117872-3f7545096bcf', 'Boats docked in a calm bay with mountains behind', 'Boats in a calm bay', 'Veronica Dudarev', 'https://unsplash.com/photos/3v_hPoVjhFo', 'boats-bay-mountains-montana-lake' ),
		'office-polson' => array( $u . 'photo-1659402461988-2e609c8713fd', 'Open lake water with the far shore in the distance', 'Lake view', 'Alek Newton', 'https://unsplash.com/photos/vj-LB5gJEEU', 'lake-view-northwest-montana' ),
		'office-plains' => array( $u . 'photo-1608768557474-d4c5651d3230', 'Open field below mountains under white clouds, Montana', 'Open country below the mountains', 'Matthew Lancaster', 'https://unsplash.com/photos/cWFlYyJp2PE', 'open-country-mountains-montana' ),
		'lake-dock'     => array( $u . 'photo-1597514947758-d64b6386d2e0', 'Jumping off a dock into the lake in summer', 'Summer afternoons on the dock', 'Anna Hill', 'https://unsplash.com/photos/KHLWstDQnSc', 'summer-dock-lake-montana' ),
		'lake-steps'    => array( $u . 'photo-1560019333-101c1f0d144a', 'Wooden steps down to a rocky lakeshore', 'Steps down to the shoreline', 'Ashe Walker', 'https://unsplash.com/photos/UXaDv5VUG88', 'steps-rocky-lakeshore-montana' ),
		'page-search-homes'     => array( $u . 'photo-1641574147722-b9f73e3cc836', 'Small house in an open field below the mountains, Montana', 'Room to breathe', 'Charles Moll', 'https://unsplash.com/photos/EfwwembdTAI', 'house-open-field-mountains-montana' ),
		'page-sell'             => array( $u . 'photo-1780147618668-d04caf9b32c5', 'Covered wood patio with a dining table looking out on sunlit forest', 'Home in the trees', 'Clay Banks', 'https://unsplash.com/photos/ZkKy2cG92YY', 'rustic-patio-forest-view-home' ),
		'page-plan-your-move'   => array( $u . 'photo-1649197372763-a896e8ff7043', 'Empty two-lane road leading toward the mountains', 'The road in', 'Autumn Stone', 'https://unsplash.com/photos/VwtBWkugXuI', 'open-road-mountains-moving-to-montana' ),
		'page-move-to-montana'  => array( $u . 'photo-1611437204174-15ccda5a330d', 'Two-lane country road across open Montana prairie', 'Big Sky Country', 'Thomas Bush IV', 'https://unsplash.com/photos/Yg5hhpstoFY', 'big-sky-country-road-montana' ),
	);
}

/**
 * Hero photo key for pages and archives that have no hero photo of their own.
 */
function c21bs_placeholder_hero_key() {
	if ( is_post_type_archive( 'c21_agent' ) ) {
		return 'office-polson';
	}
	if ( is_page() ) {
		$slug   = get_post_field( 'post_name', get_queried_object_id() );
		$parent = (int) wp_get_post_parent_id( get_queried_object_id() );
		if ( $parent && 'move-to-montana' === get_post_field( 'post_name', $parent ) ) {
			$chapters = array(
				'wells-septic-water-rights'             => 'guide',
				'zoning-covenants-flathead-reservation' => 'town-polson',
				'winter-in-northwest-montana'           => 'plan',
				'cost-of-living-property-taxes'         => 'town-hot-springs',
				'schools-health-care-internet'          => 'office-plains',
				'buying-land-vs-buying-a-home'          => 'town-ronan',
			);
			return $chapters[ $slug ] ?? 'page-move-to-montana';
		}
		return isset( c21bs_placeholder_manifest()[ 'page-' . $slug ] ) ? 'page-' . $slug : '';
	}
	return '';
}

/**
 * Where each photo goes. Communities and offices by post slug; the front page hero by key.
 */
function c21bs_placeholder_targets() {
	return array(
		'c21_community' => array(
			'polson-mt'      => 'town-polson',
			'plains-mt'      => 'town-plains',
			'hot-springs-mt' => 'town-hot-springs',
			'ronan-mt'       => 'town-ronan',
			'bigfork-mt'     => 'town-bigfork',
			'big-arm-mt'        => 'lake-dock',
			'st-ignatius-mt'    => 'plan',
			'charlo-mt'         => 'office-plains',
			'thompson-falls-mt' => 'town-plains',
			'arlee-mt'          => 'guide',
			'elmo-mt'           => 'lake-steps',
			'dayton-mt'         => 'town-polson',
			'paradise-mt'       => 'page-plan-your-move',
			'trout-creek-mt'    => 'office-plains',
			'kalispell-mt'      => 'hero',
			'whitefish-mt'      => 'plan',
			'columbia-falls-mt' => 'page-move-to-montana',
			'kila-mt'           => 'guide',
			'missoula-mt'       => 'page-plan-your-move',
			'lolo-mt'           => 'town-ronan',
			'florence-mt'       => 'office-plains',
			'huson-mt'          => 'town-plains',
			'alberton-mt'       => 'page-search-homes',
			'bonner-mt'         => 'lake-steps',
			'st-regis-mt'       => 'town-hot-springs',
		),
		'c21_office'    => array(
			'polson-office' => 'office-polson',
			'plains-office' => 'office-plains',
		),
	);
}

/**
 * Attachment ID for a placeholder key, or 0.
 */
function c21bs_photo_id( $key ) {
	$ids = get_option( C21BS_PHOTOS_OPTION, array() );
	$id  = is_array( $ids ) ? (int) ( $ids[ $key ] ?? 0 ) : 0;
	return ( $id && 'attachment' === get_post_type( $id ) ) ? $id : 0;
}

function c21bs_is_placeholder( $attachment_id ) {
	return $attachment_id && get_post_meta( $attachment_id, '_c21_placeholder', true );
}

/**
 * [c21_photo key="" label="" class="" size="large"]: a photo slot in a pattern.
 * Shows the placeholder photo when imported, otherwise the labeled grey box.
 */
function c21bs_sc_photo( $atts ) {
	$a   = shortcode_atts( array( 'key' => '', 'label' => '', 'class' => '', 'size' => 'large' ), $atts );
	$cls = trim( 'c21-photo ' . $a['class'] );
	$id  = c21bs_photo_id( sanitize_key( $a['key'] ) );
	if ( $id ) {
		$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		return '<div class="' . esc_attr( $cls . ' c21-photo--has-img' ) . '">'
			. wp_get_attachment_image( $id, $a['size'], false, array( 'loading' => 'lazy', 'alt' => $alt ) ) . '</div>';
	}
	return '<div class="' . esc_attr( $cls ) . '"><span class="c21-photo__label">' . esc_html( $a['label'] ) . '</span></div>';
}

add_action( 'init', function () {
	add_shortcode( 'c21_photo', 'c21bs_sc_photo' );
} );

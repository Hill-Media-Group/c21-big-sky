<?php
/**
 * Town photos: one real, licensed photo per community page.
 *
 * `wp c21 town-photos` downloads each original, crops it where the manifest says to, imports it with
 * alt text, caption and credit, and sets it as the community's featured image (the page hero and
 * every card). A photo an editor picked by hand is never replaced.
 *
 * Licenses: public domain, CC BY and CC BY-SA only. The credit shows in the page hero, and
 * [c21_photo_credits] lists every photo with its author, source and license.
 */
defined( 'ABSPATH' ) || exit;

/**
 * slug => file, page, author, license, license_url, caption, alt, name (SEO file name), crop, pos.
 * crop: left, top, width, height as fractions of the original. pos: CSS object-position for heroes.
 */
function c21bs_town_photo_manifest() {
	$wm = 'https://upload.wikimedia.org/wikipedia/commons/';
	$cp = 'https://commons.wikimedia.org/wiki/File:';
	$by = 'https://creativecommons.org/licenses/';
	$rows = array(
		'polson-mt'         => array( $wm . '6/63/Polson4.JPG', $cp . 'Polson4.JPG', 'Montanabw', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Polson and Flathead Lake, looking southeast', 'Polson shoreline across Flathead Lake with the Mission Mountains behind it', 'polson-montana-flathead-lake-shoreline', null, '50% 45%' ),
		'big-arm-mt'        => array( $wm . 'f/fd/Flathead_Lake_from_Big_Arm.jpg', $cp . 'Flathead_Lake_from_Big_Arm.jpg', 'Natecation', 'CC BY-SA 4.0', 'by-sa/4.0/', 'Flathead Lake from Big Arm', 'Dock on clear blue Flathead Lake at Big Arm, with golden hills across the water', 'big-arm-montana-flathead-lake-dock', null, '50% 45%' ),
		'elmo-mt'           => array( $wm . 'c/c6/A_view_of_Flathead_lake%2C_Montana.jpg', $cp . 'A_view_of_Flathead_lake,_Montana.jpg', 'Bobjgalindo', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Flathead Lake and the Mission Mountains near Elmo', 'Golden grassland and a fence line running down to Flathead Lake, snow-dusted mountains beyond', 'elmo-montana-flathead-lake-mission-mountains', null, '50% 50%' ),
		'dayton-mt'         => array( $wm . '8/8a/WIld_Horse_Island_Grasslands.JPG', $cp . 'WIld_Horse_Island_Grasslands.JPG', 'Aneil Lutchman', 'CC BY-SA 2.0', 'by-sa/2.0/', 'Wild Horse Island on Flathead Lake, near Dayton', 'Golden hills and pines on Wild Horse Island above Flathead Lake', 'wild-horse-island-flathead-lake-dayton-montana', array( 0, 0.22, 0.5, 0.52 ), '50% 40%' ),
		'bigfork-mt'        => array( $wm . '7/72/Bigfork%2C_Montana.jpg', $cp . 'Bigfork,_Montana.jpg', 'Katie Brady', 'CC BY-SA 2.0', 'by-sa/2.0/', 'Downtown Bigfork from the air on the Fourth of July, 2007', 'Aerial view of downtown Bigfork with boat docks on the bay and forest behind the village', 'bigfork-montana-downtown-aerial', null, '50% 60%' ),
		'kalispell-mt'      => array( $wm . 'f/fc/Kalispell%2C_Montana.jpg', $cp . 'Kalispell,_Montana.jpg', 'Quintin Soloviev', 'CC BY 4.0', 'by/4.0/', 'Downtown Kalispell from the air', 'Aerial view straight down Main Street in downtown Kalispell with mountains on the horizon', 'kalispell-montana-downtown-aerial', null, '50% 40%' ),
		'whitefish-mt'      => array( $wm . '2/29/Whitefish_Lake_from_Big_Mountain_%2848050090152%29.jpg', $cp . 'Whitefish_Lake_from_Big_Mountain_(48050090152).jpg', 'Erika Williams, U.S. Forest Service', 'Public domain', '', 'Whitefish Lake from the top of Big Mountain', 'View from Big Mountain past tall firs to Whitefish Lake and the valley below', 'whitefish-lake-from-big-mountain-montana', null, '50% 50%' ),
		'columbia-falls-mt' => array( $wm . 'f/f3/Flathead_River_Bridge.jpg', $cp . 'Flathead_River_Bridge.jpg', 'Andy Merrill', 'CC BY-SA 4.0', 'by-sa/4.0/', 'The old Flathead River bridge at Columbia Falls', 'Steel truss bridge over the green Flathead River at Columbia Falls with fall color and mountains behind', 'columbia-falls-montana-flathead-river-bridge', null, '50% 50%' ),
		'kila-mt'           => array( $wm . 'f/fa/Moody_skies_threatening_snow_over_Ashley_Lake_%2850744458181%29.jpg', $cp . 'Moody_skies_threatening_snow_over_Ashley_Lake_(50744458181).jpg', 'Geneva Thompson, U.S. Forest Service', 'Public domain', '', 'Ashley Lake, northwest of Kila', 'Conifers on a hillside above Ashley Lake with a forested ridge and dramatic clouds beyond', 'ashley-lake-near-kila-montana', null, '50% 50%' ),
		'ronan-mt'          => array( 'https://www.fws.gov/sites/default/files/banner_images/2021-10/PabloNWR2011_May11%20%288%29.jpg', 'https://www.fws.gov/media/pablo-nwr', 'U.S. Fish and Wildlife Service', 'Public domain', '', 'Pablo National Wildlife Refuge, north of Ronan', 'Aerial view of Pablo Reservoir and farmland with the snow-capped Mission Mountains behind', 'pablo-refuge-mission-mountains-ronan-montana', array( .12, .06, .88, .62 ), '50% 50%' ),
		'st-ignatius-mt'    => array( $wm . 'b/b1/Mission_Mountain_range_viewed_from_the_NBR.JPG', $cp . 'Mission_Mountain_range_viewed_from_the_NBR.JPG', 'Henry Mulligan', 'CC BY-SA 3.0', 'by-sa/3.0/', 'The Mission Mountains and farmland near St. Ignatius', 'Steep rocky Mission Mountains rising above green and gold farm fields near St. Ignatius', 'st-ignatius-montana-mission-mountains', null, '50% 45%' ),
		'charlo-mt'         => array( $wm . '1/16/The_Lake_of_The_Missions.jpg', $cp . 'The_Lake_of_The_Missions.jpg', 'TJW1012', 'CC BY-SA 4.0', 'by-sa/4.0/', 'The Mission Range from Ninepipe refuge, near Charlo', 'Snowy Mission Range peaks in golden light reflected in a still pond at Ninepipe refuge', 'ninepipe-mission-range-charlo-montana', null, '50% 50%' ),
		'arlee-mt'          => array( $wm . '3/3c/McCleod_Peak_-_Arlee_-_MT.jpg', $cp . 'McCleod_Peak_-_Arlee_-_MT.jpg', 'Ricroz', 'CC BY-SA 4.0', 'by-sa/4.0/', 'Rainbow over McLeod Peak from Arlee', 'Full rainbow in a pink sunset sky over the mountains east of Arlee', 'arlee-montana-rainbow-mcleod-peak', null, '50% 80%' ),
		'plains-mt'         => array( $wm . '5/50/HISTORIC_SCHOOLHOUSE%2C_PLAINS%2C_SANDERS_COUNTY.jpg', $cp . 'HISTORIC_SCHOOLHOUSE,_PLAINS,_SANDERS_COUNTY.jpg', 'Jerrye and Roy Klotz MD', 'CC BY-SA 3.0', 'by-sa/3.0/', 'The Wild Horse Plains log schoolhouse in Plains', 'Small log schoolhouse with flower boxes on a green lawn under shade trees in Plains', 'plains-montana-historic-log-schoolhouse', null, '50% 50%' ),
		'paradise-mt'       => array( $wm . '8/83/Sanders_County%2C_MT%2C_USA_-_panoramio.jpg', $cp . 'Sanders_County,_MT,_USA_-_panoramio.jpg', 'Scott Thompson', 'CC BY 3.0', 'by/3.0/', 'River valley south of Paradise', 'Wide river below forested hills and blue mountains in Sanders County near Paradise', 'paradise-montana-river-valley', null, '50% 55%' ),
		'hot-springs-mt'    => array( $wm . '3/32/Montana_Countryside.JPG', $cp . 'Montana_Countryside.JPG', 'Tgv8925', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Highway 28 country between Hot Springs and Plains', 'Fence line and dry grass in front of a wide green valley and low mountains near Hot Springs', 'hot-springs-montana-highway-28-valley', array( 0, .28, 1, .5 ), '50% 50%' ),
		'thompson-falls-mt' => array( $wm . '4/47/THOMPSON_FALLS_HYDROELECTRIC_DAM_HISTORIC_DISTRICT%3B_SANDERS_COUNTY.jpg', $cp . 'THOMPSON_FALLS_HYDROELECTRIC_DAM_HISTORIC_DISTRICT;_SANDERS_COUNTY.jpg', 'Jerrye and Roy Klotz MD', 'CC BY-SA 3.0', 'by-sa/3.0/', 'The Clark Fork River at Thompson Falls', 'Walkway over the green Clark Fork River at Thompson Falls with pines and hills beyond', 'thompson-falls-montana-clark-fork-river', null, '50% 50%' ),
		'trout-creek-mt'    => array( $wm . 'c/cb/Noxon_Reservoir.JPG', $cp . 'Noxon_Reservoir.JPG', 'P199', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Noxon Reservoir, downstream of Trout Creek', 'Aerial view of Noxon Reservoir in a forested valley with snowy mountains', 'noxon-reservoir-trout-creek-montana', null, '50% 60%' ),
		'missoula-mt'       => array( $wm . 'b/bd/University_Mountain_view_of_Missoula_-_panoramio.jpg', $cp . 'University_Mountain_view_of_Missoula_-_panoramio.jpg', 'nklette', 'CC BY 3.0', 'by/3.0/', 'Missoula from University Mountain', 'Missoula and the Clark Fork River seen from a hillside, framed by two pines', 'missoula-montana-from-university-mountain', null, '50% 55%' ),
		'lolo-mt'           => array( $wm . '0/08/Lolo_montana_01.jpg', $cp . 'Lolo_montana_01.jpg', 'Djembayz', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Lolo, looking across town to the hills', 'Homes and trees in Lolo below bare hills and a mountain with patchy snow', 'lolo-montana-town-view', null, '50% 60%' ),
		'florence-mt'       => array( $wm . 'c/c8/Npnht-chief-looking-glass-state-park-near-florence-montana-october-2011-rogermpeterson-019_%286819423200%29.jpg', $cp . 'Npnht-chief-looking-glass-state-park-near-florence-montana-october-2011-rogermpeterson-019_(6819423200).jpg', 'Roger Peterson, U.S. Forest Service', 'Public domain', '', 'Fall at Chief Looking Glass, near Florence', 'Gold cottonwoods reflected in calm water on a frosty fall morning near Florence', 'florence-montana-fall-chief-looking-glass', null, '50% 50%' ),
		'huson-mt'          => array( $wm . 'a/a2/Ninemile_stock_%26_Cha-paa-qn_Peak_03_%2838772426481%29.jpg', $cp . 'Ninemile_stock_%26_Cha-paa-qn_Peak_03_(38772426481).jpg', 'Aubree Benson, U.S. Forest Service', 'Public domain', '', 'Ninemile pasture and Ch-paa-qn Peak, near Huson', 'Stock grazing a wide pasture below snow-covered Ch-paa-qn Peak in the Ninemile near Huson', 'huson-montana-ninemile-ch-paa-qn-peak', null, '50% 45%' ),
		'alberton-mt'       => array( $wm . '4/43/Natural_Pier_Bridge_%282013%29.jpg', $cp . 'Natural_Pier_Bridge_(2013).jpg', 'Ltvine', 'CC BY-SA 3.0', 'by-sa/3.0/', 'Natural Pier Bridge on the Clark Fork near Alberton', 'Rust-red truss bridge resting on a boulder in the Clark Fork River near Alberton', 'alberton-montana-natural-pier-bridge', null, '50% 50%' ),
		'bonner-mt'         => array( $wm . 'c/c4/Blackfoot-Clark_Fork_River_%2852941116391%29.jpg', $cp . 'Blackfoot-Clark_Fork_River_(52941116391).jpg', 'Bureau of Land Management', 'Public domain', '', 'The Blackfoot River canyon, east of Bonner', 'Bend in the Blackfoot River with yellow fall willows below a rocky hillside', 'blackfoot-river-bonner-montana', null, '50% 60%' ),
		'st-regis-mt'       => array( $wm . '4/44/StRegisRiverMT.jpg', $cp . 'StRegisRiverMT.jpg', 'Ken Gallager', 'CC BY-SA 4.0', 'by-sa/4.0/', 'The St. Regis River near its mouth at St. Regis', 'St. Regis River in low sunlight, lined with tall poplars, with hills beyond', 'st-regis-montana-river', null, '50% 35%' ),
	);
	$out = array();
	foreach ( $rows as $slug => $r ) {
		$out[ $slug ] = array(
			'file'        => $r[0],
			'page'        => $r[1],
			'author'      => $r[2],
			'license'     => $r[3],
			'license_url' => $r[4] ? $by . $r[4] : '',
			'caption'     => $r[5],
			'alt'         => $r[6],
			'name'        => $r[7],
			'crop'        => $r[8],
			'pos'         => $r[9],
		);
	}
	return $out;
}

/**
 * Credit data saved on an attachment, or null when the photo carries none.
 */
function c21bs_photo_credit( $attachment_id ) {
	$c = $attachment_id ? get_post_meta( $attachment_id, '_c21_license', true ) : '';
	return is_array( $c ) && ! empty( $c['author'] ) ? $c : null;
}

/**
 * "Photo: Name, CC BY-SA 4.0" with links to the source and the license.
 */
function c21bs_photo_credit_html( $c ) {
	$out = 'Photo: <a href="' . esc_url( $c['page'] ) . '" target="_blank" rel="noopener">' . esc_html( $c['author'] ) . '</a>';
	if ( ! empty( $c['license_url'] ) ) {
		$out .= ', <a href="' . esc_url( $c['license_url'] ) . '" target="_blank" rel="noopener license">' . esc_html( $c['license'] ) . '</a>';
	}
	return $out;
}

/**
 * [c21_photo_credits]: every town photo in use, with author, source and license.
 */
function c21bs_sc_photo_credits() {
	$posts = get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	$rows  = '';
	foreach ( $posts as $p ) {
		$c = c21bs_photo_credit( (int) get_post_thumbnail_id( $p ) );
		if ( ! $c ) {
			continue;
		}
		$town  = function_exists( 'c21bs_community_town' ) ? c21bs_community_town( $p->ID ) : $p->post_title;
		$lic   = ! empty( $c['license_url'] ) ? '<a href="' . esc_url( $c['license_url'] ) . '" target="_blank" rel="noopener license">' . esc_html( $c['license'] ) . '</a>' : esc_html( $c['license'] );
		$rows .= '<tr><td><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $town ) . '</a></td>'
			. '<td><a href="' . esc_url( $c['page'] ) . '" target="_blank" rel="noopener">' . esc_html( wp_get_attachment_caption( get_post_thumbnail_id( $p ) ) ) . '</a></td>'
			. '<td>' . esc_html( $c['author'] ) . '</td><td>' . $lic . '</td></tr>';
	}
	return $rows ? '<div class="wp-block-table c21-table c21-credits"><table><thead><tr><th>Community</th><th>Photo</th><th>Photographer</th><th>License</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : '';
}

add_action( 'init', function () {
	add_shortcode( 'c21_photo_credits', 'c21bs_sc_photo_credits' );
} );

/**
 * Import one town photo. Returns the attachment ID or WP_Error.
 */
function c21bs_import_town_photo( $slug, $m ) {
	$tmp = wp_tempnam( $m['name'] . '.jpg' );
	// The image host limits how fast files can be fetched. When it says "slow down", wait as long as it asks and try again.
	for ( $try = 1; $try <= 5; $try++ ) {
		$res = wp_safe_remote_get( $m['file'], array( 'timeout' => 180, 'stream' => true, 'filename' => $tmp, 'user-agent' => 'site-image-import/1.0' ) );
		if ( 5 === $try || is_wp_error( $res ) || 429 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			break;
		}
		sleep( min( 900, 15 + max( 45, (int) wp_remote_retrieve_header( $res, 'retry-after' ) ) ) );
	}
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return is_wp_error( $res ) ? $res : new WP_Error( 'c21_http', 'HTTP ' . wp_remote_retrieve_response_code( $res ) );
	}
	$ed = wp_get_image_editor( $tmp );
	if ( is_wp_error( $ed ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return $ed;
	}
	$ed->maybe_exif_rotate();
	if ( $m['crop'] ) {
		$s = $ed->get_size();
		list( $l, $t, $w, $h ) = $m['crop'];
		$ed->crop( (int) round( $l * $s['width'] ), (int) round( $t * $s['height'] ), (int) round( $w * $s['width'] ), (int) round( $h * $s['height'] ) );
	}
	$s = $ed->get_size();
	if ( $s['width'] > 2400 ) {
		$ed->resize( 2400, null );
	}
	$ed->set_quality( 82 );
	$saved = $ed->save( $tmp . '-web.jpg', 'image/jpeg' );
	@unlink( $tmp ); // phpcs:ignore
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$id = media_handle_sideload(
		array( 'name' => $m['name'] . '.jpg', 'tmp_name' => $saved['path'] ),
		0,
		null,
		array(
			'post_title'   => ucfirst( str_replace( '-', ' ', $m['name'] ) ),
			'post_excerpt' => $m['caption'],
			'post_content' => "Photo by {$m['author']} ({$m['page']}). License: {$m['license']}" . ( $m['license_url'] ? " ({$m['license_url']})" : '' ) . '. Resized' . ( $m['crop'] ? ' and cropped' : '' ) . ' for this site.',
		)
	);
	if ( is_wp_error( $id ) ) {
		@unlink( $saved['path'] ); // phpcs:ignore
		return $id;
	}
	c21bs_save_town_photo_meta( $id, $slug, $m );
	return $id;
}

function c21bs_save_town_photo_meta( $id, $slug, $m ) {
	update_post_meta( $id, '_wp_attachment_image_alt', $m['alt'] );
	update_post_meta( $id, '_c21_town_photo', $slug );
	update_post_meta( $id, '_c21_position', $m['pos'] );
	update_post_meta( $id, '_c21_license', array( 'author' => $m['author'], 'page' => $m['page'], 'license' => $m['license'], 'license_url' => $m['license_url'] ) );
	wp_update_post( array( 'ID' => $id, 'post_excerpt' => $m['caption'] ) );
}

/**
 * Attachment already imported for a town, or 0.
 */
function c21bs_town_photo_id( $slug ) {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_c21_town_photo', 'meta_value' => $slug ) );
	return $ids ? (int) $ids[0] : 0;
}

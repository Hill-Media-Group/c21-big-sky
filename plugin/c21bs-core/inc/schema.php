<?php
/**
 * JSON-LD graph: RealEstateAgent organization + offices, WebSite, WebPage, BreadcrumbList,
 * Person (agents), Place (communities), FAQPage.
 *
 * Runs even when an SEO plugin is active, but uses its own @id namespace so graphs do not collide.
 */
defined( 'ABSPATH' ) || exit;

function c21bs_org_id() {
	return home_url( '/#organization' );
}

function c21bs_office_schema( $slug, $o ) {
	$node = array(
		'@type'              => 'RealEstateAgent',
		'@id'                => home_url( '/#office-' . $slug ),
		'name'               => $o['name'],
		'url'                => ! empty( $o['url'] ) ? $o['url'] : home_url( '/' ),
		'parentOrganization' => array( '@id' => c21bs_org_id() ),
		'address'            => array_filter( array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $o['street'],
			'addressLocality' => $o['city'],
			'addressRegion'   => $o['state'],
			'postalCode'      => $o['zip'],
			'addressCountry'  => 'US',
		) ),
	);
	if ( $o['phone'] ) {
		$node['telephone'] = $o['phone'];
	}
	if ( $o['email'] ) {
		$node['email'] = $o['email'];
	}
	if ( $o['lat'] && $o['lng'] ) {
		$node['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $o['lat'], 'longitude' => (float) $o['lng'] );
	}
	if ( $o['hours'] ) {
		$node['openingHours'] = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $o['hours'] ) ) ) );
	}
	if ( $o['map_url'] ) {
		$node['hasMap'] = $o['map_url'];
	}
	if ( ! empty( $o['gbp_url'] ) ) {
		$node['sameAs'] = array( $o['gbp_url'] );
	}
	$logo = get_site_icon_url( 512 );
	if ( $logo ) {
		$node['image'] = $logo;
	}
	return $node;
}

function c21bs_schema_graph() {
	$graph   = array();
	$s       = c21bs_settings();
	$offices = c21bs_offices();

	// Organization.
	$org = array(
		'@type'      => 'RealEstateAgent',
		'@id'        => c21bs_org_id(),
		'name'       => get_bloginfo( 'name' ),
		'url'        => home_url( '/' ),
		'areaServed' => array(),
	);
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$org['logo'] = wp_get_attachment_image_url( $logo_id, 'full' );
	} elseif ( get_site_icon_url( 512 ) ) {
		$org['logo'] = get_site_icon_url( 512 );
	}
	$same_as = array_values( array_filter( $s['social'] ) );
	if ( $same_as ) {
		$org['sameAs'] = $same_as;
	}
	foreach ( get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 50, 'fields' => 'ids' ) ) as $cid ) {
		$org['areaServed'][] = array( '@id' => get_permalink( $cid ) . '#place' );
	}
	if ( $offices ) {
		$org['department'] = array();
		foreach ( $offices as $slug => $o ) {
			$org['department'][] = array( '@id' => home_url( '/#office-' . $slug ) );
			$graph[]             = c21bs_office_schema( $slug, $o );
		}
		// Use the first office address on the organization so it is eligible as a LocalBusiness.
		$first          = reset( $graph );
		$org['address'] = $first['address'];
		if ( ! empty( $first['telephone'] ) ) {
			$org['telephone'] = $first['telephone'];
		}
	}
	if ( empty( $org['areaServed'] ) ) {
		unset( $org['areaServed'] );
	}
	$graph[] = $org;

	// WebSite.
	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => home_url( '/#website' ),
		'url'       => home_url( '/' ),
		'name'      => get_bloginfo( 'name' ),
		'publisher' => array( '@id' => c21bs_org_id() ),
	);

	// WebPage + breadcrumbs.
	$crumbs = c21bs_breadcrumb_items();
	$url    = end( $crumbs )['url'];
	$page   = array(
		'@type'    => 'WebPage',
		'@id'      => $url . '#webpage',
		'url'      => $url,
		'name'     => wp_get_document_title(),
		'isPartOf' => array( '@id' => home_url( '/#website' ) ),
		'about'    => array( '@id' => c21bs_org_id() ),
	);
	$desc = c21bs_meta_description();
	if ( $desc ) {
		$page['description'] = $desc;
	}
	if ( count( $crumbs ) > 1 ) {
		$list = array();
		foreach ( $crumbs as $i => $c ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url'] );
		}
		$graph[]              = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list );
		$page['breadcrumb']   = array( '@id' => $url . '#breadcrumb' );
	}

	if ( is_singular() ) {
		$id = get_queried_object_id();
		if ( is_singular( 'c21_agent' ) ) {
			$page['@type'] = array( 'WebPage', 'ProfilePage' );
			$person        = array(
				'@type'    => 'Person',
				'@id'      => get_permalink( $id ) . '#person',
				'name'     => get_the_title( $id ),
				'url'      => get_permalink( $id ),
				'worksFor' => array( '@id' => c21bs_org_id() ),
			);
			$office = c21bs_agent_office( $id );
			if ( $office ) {
				$person['worksFor'] = array( '@id' => home_url( '/#office-' . $office['key'] ) );
			}
			$agent_faqs = c21bs_parse_faqs( c21bs_meta( $id, 'agent_faqs' ) );
			if ( $agent_faqs ) {
				$graph[] = array(
					'@type'      => 'FAQPage',
					'@id'        => get_permalink( $id ) . '#questions',
					'mainEntity' => array_map( fn( $f ) => array(
						'@type'          => 'Question',
						'name'           => $f['q'],
						'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
					), $agent_faqs ),
				);
			}
			$title = c21bs_meta( $id, 'title' );
			if ( $title ) {
				$person['jobTitle'] = $title;
			}
			$phone = c21bs_meta( $id, 'mobile', c21bs_meta( $id, 'phone' ) );
			if ( $phone ) {
				$person['telephone'] = $phone;
			}
			if ( has_post_thumbnail( $id ) ) {
				$person['image'] = get_the_post_thumbnail_url( $id, 'large' );
			}
			$areas = array_filter( array_map( 'trim', explode( ',', c21bs_meta( $id, 'areas' ) ) ) );
			if ( $areas ) {
				$person['areaServed'] = array_map( fn( $a ) => array( '@type' => 'City', 'name' => $a . ', Montana' ), $areas );
			}
			$langs = array_filter( array_map( 'trim', explode( ',', c21bs_meta( $id, 'languages' ) ) ) );
			if ( $langs ) {
				$person['knowsLanguage'] = $langs;
			}
			$same = array_values( array_filter( array_map( fn( $k ) => c21bs_meta( $id, $k ), array( 'website', 'facebook', 'instagram', 'linkedin', 'youtube' ) ) ) );
			if ( $same ) {
				$person['sameAs'] = $same;
			}
			$license = c21bs_meta( $id, 'license' );
			if ( $license ) {
				$person['hasCredential'] = array(
					'@type'              => 'EducationalOccupationalCredential',
					'credentialCategory' => 'Montana Real Estate License',
					'identifier'         => $license,
				);
			}
			$graph[]           = $person;
			$page['mainEntity'] = array( '@id' => $person['@id'] );
		}

		if ( is_singular( 'c21_community' ) ) {
			$town  = trim( preg_replace( '/,.*$/', '', get_the_title( $id ) ) );
			$place = array(
				'@type'   => array( 'Place', 'City' ),
				'@id'     => get_permalink( $id ) . '#place',
				'name'    => $town . ', Montana',
				'url'     => get_permalink( $id ),
				'address' => array( '@type' => 'PostalAddress', 'addressLocality' => $town, 'addressRegion' => 'MT', 'addressCountry' => 'US' ),
			);
			$county = c21bs_meta( $id, 'county' );
			if ( $county ) {
				$place['containedInPlace'] = array( '@type' => 'AdministrativeArea', 'name' => $county . ', Montana' );
			}
			$lat = c21bs_meta( $id, 'lat' );
			$lng = c21bs_meta( $id, 'lng' );
			if ( $lat && $lng ) {
				$place['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng );
			}
			if ( has_post_thumbnail( $id ) ) {
				$place['photo'] = get_the_post_thumbnail_url( $id, 'large' );
			}
			$qa = c21bs_meta( $id, 'quick_answer' );
			if ( $qa ) {
				$place['description'] = $qa;
			}
			$graph[]       = $place;
			$page['about'] = array( array( '@id' => $place['@id'] ), array( '@id' => c21bs_org_id() ) );
		}

		$faqs = c21bs_parse_faqs( c21bs_meta( $id, 'faqs' ) );
		if ( $faqs ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => get_permalink( $id ) . '#faq',
				'isPartOf'   => array( '@id' => $url . '#webpage' ),
				'mainEntity' => array_map( fn( $f ) => array(
					'@type'          => 'Question',
					'name'           => $f['q'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
				), $faqs ),
			);
		}
		if ( has_post_thumbnail( $id ) ) {
			$page['primaryImageOfPage'] = get_the_post_thumbnail_url( $id, 'large' );
		}
		$page['dateModified'] = get_post_modified_time( 'c', true, $id );
	}

	$graph[] = $page;
	return apply_filters( 'c21bs_schema_graph', $graph );
}

add_action( 'wp_head', function () {
	if ( is_404() || is_search() ) {
		return;
	}
	$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => c21bs_schema_graph() ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	echo '<script type="application/ld+json" class="c21bs-schema">' . str_replace( '</', '<\/', $json ) . '</script>' . "\n"; // phpcs:ignore
}, 20 );

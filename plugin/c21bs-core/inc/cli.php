<?php
/**
 * wp c21 seed      Build pages, communities, forms, CRM list/tags and settings. Safe to re-run.
 * wp c21 status    Show what is configured.
 * wp c21 community <slug> [--force-content]   Rebuild one community page from the seed outline.
 */
defined( 'ABSPATH' ) || exit;

class C21BS_CLI {

	/**
	 * Seed the staging site structure. Existing items (matched by slug) are left alone.
	 *
	 * ## OPTIONS
	 *
	 * [--force-content]
	 * : Overwrite content of seeded pages that already exist.
	 */
	public function seed( $args, $assoc ) {
		$force = ! empty( $assoc['force-content'] );
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( $admin ) {
			wp_set_current_user( $admin[0]->ID );
		}

		update_option( 'blogdescription', 'Polson & Plains, Montana Real Estate' );
		update_option( 'timezone_string', 'America/Denver' );

		// Communities first, so pages and forms can list them.
		$communities = $this->communities();
		$titles      = array();
		foreach ( $communities as $slug => $c ) {
			$id = $this->upsert( 'c21_community', $slug, $c['title'], $c['content'], $force, $c['menu_order'], $c['excerpt'] );
			foreach ( $c['meta'] as $k => $v ) {
				if ( $force || '' === c21bs_meta( $id, $k ) ) {
					c21bs_update_meta( $id, $k, $v );
				}
			}
			$titles[] = $c['title'];
			WP_CLI::log( "Community: {$c['title']} (#{$id})" );
		}

		// Sample agent kept in draft so layouts can be checked without publishing fake people.
		$agent_id = $this->upsert( 'c21_agent', 'sample-agent', 'Sample Agent', $this->agent_placeholder(), $force, 0, '', 'draft' );
		foreach ( array( 'title' => 'REALTOR®', 'office' => 'polson', 'areas' => 'Polson, Ronan', 'languages' => 'English' ) as $k => $v ) {
			if ( '' === c21bs_meta( $agent_id, $k ) ) {
				c21bs_update_meta( $agent_id, $k, $v );
			}
		}
		WP_CLI::log( "Sample agent (draft) #{$agent_id}" );

		// Pages.
		$page_ids = array();
		foreach ( $this->pages() as $slug => $p ) {
			$page_ids[ $slug ] = $this->upsert( 'page', $slug, $p['title'], $p['content'], $force, $p['order'] );
			if ( ! empty( $p['desc'] ) && '' === c21bs_meta( $page_ids[ $slug ], 'meta_description' ) ) {
				c21bs_update_meta( $page_ids[ $slug ], 'meta_description', $p['desc'] );
			}
			WP_CLI::log( "Page: {$p['title']} (#{$page_ids[ $slug ]})" );
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids['home'] );

		// Retire WordPress sample content (trash, not delete).
		foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
			$p = get_page_by_path( $slug, OBJECT, $type );
			if ( $p && 'trash' !== $p->post_status ) {
				wp_trash_post( $p->ID );
				WP_CLI::log( "Trashed sample {$type}: {$slug}" );
			}
		}

		// Settings + forms.
		$s = get_option( C21BS_OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		$s['offices']['polson']['name'] = $s['offices']['polson']['name'] ?? '' ?: 'Century 21 Big Sky, Polson';
		$s['offices']['polson']['city'] = $s['offices']['polson']['city'] ?? '' ?: 'Polson';
		$s['offices']['plains']['name'] = $s['offices']['plains']['name'] ?? '' ?: 'Century 21 Big Sky, Plains';
		$s['offices']['plains']['city'] = $s['offices']['plains']['city'] ?? '' ?: 'Plains';
		foreach ( array( 'polson', 'plains' ) as $o ) {
			$s['offices'][ $o ]['state'] = $s['offices'][ $o ]['state'] ?? '' ?: 'MT';
		}

		$defs = c21bs_form_definitions( $titles );
		foreach ( array( 'lead' => 'lead_form_id', 'agent' => 'agent_form_id' ) as $key => $setting ) {
			$existing = (int) ( $s[ $setting ] ?? 0 );
			if ( $existing && class_exists( '\\FluentForm\\App\\Models\\Form' ) && \FluentForm\App\Models\Form::find( $existing ) ) {
				WP_CLI::log( "Form exists: {$defs[ $key ]['title']} (#{$existing})" );
				continue;
			}
			$new = c21bs_create_fluent_form( $defs[ $key ] );
			if ( $new ) {
				$s[ $setting ] = $new;
				WP_CLI::success( "Created form: {$defs[ $key ]['title']} (#{$new})" );
			} else {
				WP_CLI::warning( "Could not create form {$defs[ $key ]['title']}. Is Fluent Forms active?" );
			}
		}
		update_option( C21BS_OPTION, $s );

		// FluentCRM list and tags.
		if ( function_exists( 'FluentCrmApi' ) ) {
			c21bs_crm_list_id( 'Newsletter' );
			foreach ( array( 'Source: Website', 'Lead: Wants Realtor', 'Lead: Agent Inquiry' ) as $t ) {
				c21bs_crm_tag_id( $t );
			}
			WP_CLI::log( 'FluentCRM list "Newsletter" and lead tags are in place.' );
		}

		flush_rewrite_rules();
		WP_CLI::success( 'Seed complete.' );
	}

	/**
	 * Rebuild one community from the seed outline. Content and meta are only replaced with --force-content.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Community slug, e.g. polson-mt.
	 *
	 * [--force-content]
	 * : Overwrite the existing content, excerpt and seeded fields.
	 */
	public function community( $args, $assoc ) {
		$all  = $this->communities();
		$slug = $args[0];
		if ( empty( $all[ $slug ] ) ) {
			WP_CLI::error( 'Unknown community: ' . $slug . '. Known: ' . implode( ', ', array_keys( $all ) ) );
		}
		$force = ! empty( $assoc['force-content'] );
		$c     = $all[ $slug ];
		$id    = $this->upsert( 'c21_community', $slug, $c['title'], $c['content'], $force, $c['menu_order'], $c['excerpt'] );
		if ( $force && '' !== $c['excerpt'] ) {
			wp_update_post( array( 'ID' => $id, 'post_excerpt' => $c['excerpt'] ) );
		}
		foreach ( $c['meta'] as $k => $v ) {
			if ( ( $force && '' !== $v ) || '' === c21bs_meta( $id, $k ) ) {
				c21bs_update_meta( $id, $k, $v );
			}
		}
		WP_CLI::success( "{$c['title']} (#{$id}) " . ( $force ? 'rebuilt.' : 'checked; existing content kept.' ) );
	}

	public function status() {
		$s = c21bs_settings();
		WP_CLI::log( 'Lead form ID: ' . $s['lead_form_id'] );
		WP_CLI::log( 'Agent form ID: ' . $s['agent_form_id'] );
		WP_CLI::log( 'Lead email: ' . $s['lead_email'] );
		WP_CLI::log( 'IDX quick search: ' . ( $s['idx_quick_search'] ? 'set' : 'placeholder' ) );
		WP_CLI::log( 'Communities: ' . wp_count_posts( 'c21_community' )->publish );
		WP_CLI::log( 'Agents (published): ' . wp_count_posts( 'c21_agent' )->publish );
	}

	private function upsert( $type, $slug, $title, $content, $force, $order = 0, $excerpt = '', $status = 'publish' ) {
		$existing = get_page_by_path( $slug, OBJECT, $type );
		if ( $existing && 'trash' !== $existing->post_status ) {
			if ( $force ) {
				wp_update_post( array( 'ID' => $existing->ID, 'post_content' => $content, 'post_title' => $title ) );
			}
			return $existing->ID;
		}
		return wp_insert_post( array(
			'post_type'    => $type,
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $content,
			'post_excerpt' => $excerpt,
			'post_status'  => $status,
			'menu_order'   => $order,
		) );
	}

	/* ------------------------------------------------------------------ */

	private function draft_note( $text ) {
		return '<!-- wp:paragraph {"className":"c21-draft-note"} --><p class="c21-draft-note">' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
	}

	private function h( $level, $text ) {
		return '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . ' --><h' . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . '><!-- /wp:heading -->';
	}

	private function p( $text ) {
		return '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
	}

	private function sc( $code ) {
		return '<!-- wp:shortcode -->' . $code . '<!-- /wp:shortcode -->';
	}

	private function pattern( $slug ) {
		return '<!-- wp:pattern {"slug":"c21-big-sky/' . $slug . '"} /-->';
	}

	private function communities() {
		$base = array(
			'polson'      => array( 'Polson, MT', 'Lake County', 'Flathead Lake', '47.6930', '-114.1630', 1 ),
			'plains'      => array( 'Plains, MT', 'Sanders County', 'Clark Fork River Valley', '47.4605', '-114.8829', 2 ),
			'hot-springs' => array( 'Hot Springs, MT', 'Sanders County', '', '47.6105', '-114.6698', 3 ),
			'ronan'       => array( 'Ronan, MT', 'Lake County', 'Mission Valley', '47.5288', '-114.1012', 4 ),
		);
		$out = array();
		foreach ( $base as $slug => $b ) {
			list( $title, $county, $region, $lat, $lng, $order ) = $b;
			$town    = preg_replace( '/,.*$/', '', $title );
			$content = implode( "\n\n", array(
				$this->draft_note( 'Draft structure. Replace each section with client-approved, locally written copy before launch.' ),
				$this->h( 2, "Living in {$town}, Montana" ),
				$this->p( "[Two or three paragraphs on daily life in {$town}: the setting, the pace, the people, and who tends to move here.]" ),
				$this->h( 2, "{$town} real estate: what buyers should know" ),
				$this->p( "[Typical property types, neighborhoods, acreage and waterfront notes, and what the agents see in the {$town} market. Avoid stating prices that will go stale.]" ),
				$this->h( 2, "Things to do in and around {$town}" ),
				$this->p( '[Recreation, events, dining, and outdoor access, in the agents\' own words.]' ),
				$this->h( 2, 'Schools, services, and getting around' ),
				$this->p( '[School district, healthcare, shopping, and drive times to nearby towns and the nearest airport.]' ),
			) );
			$extra = 'polson' === $slug ? $this->polson() : array();
			$out[ "{$slug}-mt" ] = array(
				'title'      => $title,
				'menu_order' => $order,
				'excerpt'    => $extra['excerpt'] ?? '',
				'content'    => $extra['content'] ?? $content,
				'meta'       => array(
					'county'       => $county,
					'region'       => $region,
					'lat'          => $lat,
					'lng'          => $lng,
					'quick_answer' => '',
					'faqs'         => '',
				) + ( $extra['meta'] ?? array() ),
			);
		}
		return $out;
	}

	/**
	 * Polson page outline. Headings follow docs/keyword-plan.md. Bracketed text is a brief for the
	 * client-written copy that replaces it.
	 */
	private function polson() {
		$brief = function ( $text ) {
			return $this->p( '[' . $text . ']' );
		};
		$content = implode( "\n\n", array(
			$this->draft_note( 'Draft outline. Each bracketed brief is replaced with client-approved copy written by our Polson agents. Headings target the searches in the keyword plan.' ),
			$this->h( 2, 'Polson real estate: what buyers should know' ),
			$brief( 'Targets: polson mt real estate, homes for sale in polson mt. The kinds of homes in and around Polson: in-town homes, Flathead Lake waterfront, lake-view and acreage. Which neighborhoods and areas buyers ask about, how the lakefront market differs from in town, and anything specific to buying here (wells and septic, lake frontage, land on the Flathead Reservation). No prices that will go stale.' ),
			$this->h( 2, 'Living in Polson, Montana' ),
			$brief( 'Targets: polson montana, polson mt, is polson mt a good place to live. Two or three paragraphs: the setting at the south end of Flathead Lake, the pace of life through the seasons, the people, and who is moving here, including people relocating from out of state.' ),
			$this->h( 2, 'Life on Flathead Lake' ),
			$brief( 'Targets: flathead lake, flathead lake montana. What having the lake next door means day to day: boating, swimming, fishing, public access and state park units near Polson. Link to the Flathead Lake page once it is built.' ),
			$this->h( 2, 'Things to do in Polson' ),
			$brief( 'Targets: things to do in polson mt, things to do in polson. Short intro, then one section per item below in the agents\' own words. Add or remove items to match what they recommend.' ),
			$this->h( 3, 'Wild Horse Island' ),
			$brief( 'Target: wild horse island. How to get there and what to expect.' ),
			$this->h( 3, 'Kerr Dam' ),
			$brief( 'Target: kerr dam. The overlook and the drive.' ),
			$this->h( 3, 'Polson Bay Golf Course' ),
			$brief( 'Target: polson bay golf course.' ),
			$this->h( 3, 'Flathead cherries' ),
			$brief( 'Target: flathead cherries. Cherry season and the orchards along the east shore.' ),
			$this->h( 3, 'The Mission Mountains' ),
			$brief( 'Target: mission mountains. Hiking and views.' ),
			$this->h( 3, 'Boating and fishing' ),
			$brief( 'Targets: flathead lake boat rentals, flathead lake fishing.' ),
			$this->h( 2, 'Where to eat in Polson' ),
			$brief( 'Targets: polson mt restaurants, restaurants in polson mt. The agents\' favorite local restaurants, coffee and bakeries, with one line on each.' ),
			$this->h( 2, 'Schools, healthcare and services' ),
			$brief( 'School district, hospital and clinics, shopping and everyday services.' ),
			$this->h( 2, 'Getting to Polson' ),
			$brief( 'Drive times to Kalispell, Missoula, Ronan and Plains; the nearest airports; winter driving notes.' ),
		) );
		return array(
			'excerpt' => '',
			'content' => $content,
			'meta'    => array(
				'seo_title'        => 'Polson, MT Real Estate & Homes for Sale | Century 21 Big Sky',
				'meta_description' => 'Search homes for sale in Polson, MT on Flathead Lake, and get the local guide to living in Polson from the Century 21 Big Sky agents who live here.',
			),
		);
	}

	private function agent_placeholder() {
		return implode( "\n\n", array(
			$this->draft_note( 'Sample agent for layout review only. Stays in draft.' ),
			$this->p( '[Agent bio supplied by the client: background, how long they have lived and worked in the area, specialties, and what clients can expect working with them.]' ),
		) );
	}

	private function pages() {
		return array(
			'home'         => array(
				'title'   => 'Home',
				'order'   => 0,
				'desc'    => 'Century 21 Big Sky helps buyers and sellers in Polson, Plains, Hot Springs, Ronan and Northwest Montana. Search homes and talk with a local agent.',
				'content' => implode( "\n\n", array(
					$this->pattern( 'hero-search' ),
					$this->pattern( 'montana-living' ),
					$this->pattern( 'communities-grid' ),
					$this->pattern( 'local-expertise' ),
					$this->pattern( 'agents-featured' ),
					$this->pattern( 'lead-cta' ),
				) ),
			),
			'search-homes' => array(
				'title'   => 'Search Homes for Sale',
				'order'   => 1,
				'desc'    => 'Search every MLS listing in Polson, Plains, Hot Springs, Ronan and Northwest Montana, updated from the MLS.',
				'content' => implode( "\n\n", array(
					$this->p( 'Search homes, land, and waterfront property across Northwest Montana. Save searches and get alerts when new listings hit the market.' ),
					$this->sc( '[c21_idx_search mode="full"]' ),
					$this->sc( '[c21_mls_disclaimer]' ),
				) ),
			),
			'buy'          => array(
				'title'   => 'Buy a Home in Northwest Montana',
				'order'   => 2,
				'desc'    => 'How buying a home in Polson, Plains and Northwest Montana works, and how a local Century 21 Big Sky agent helps from search to closing.',
				'content' => implode( "\n\n", array(
					$this->draft_note( 'Draft structure. Replace bracketed text with client-approved copy.' ),
					$this->h( 2, 'How buying a home here works' ),
					$this->p( '[Answer-first summary of the buying process, written for out-of-area and local buyers.]' ),
					$this->h( 2, 'What to know about rural, acreage, and waterfront property' ),
					$this->p( '[Wells, septic, easements, water rights, shoreline rules, and other local considerations, per the agents.]' ),
					$this->h( 2, 'Start your search' ),
					$this->sc( '[c21_idx_search]' ),
					$this->pattern( 'lead-cta' ),
				) ),
			),
			'sell'         => array(
				'title'   => 'Sell Your Home',
				'order'   => 3,
				'desc'    => 'Selling a home in Polson, Plains or Northwest Montana? See how Century 21 Big Sky prices, markets and sells local property.',
				'content' => implode( "\n\n", array(
					$this->draft_note( 'Draft structure. Replace bracketed text with client-approved copy.' ),
					$this->h( 2, 'How we sell homes in Northwest Montana' ),
					$this->p( '[Answer-first summary of the listing process and Century 21 marketing reach.]' ),
					$this->h( 2, 'What is my home worth?' ),
					$this->p( '[How the office prepares a pricing opinion. Use the form below to request one.]' ),
					$this->pattern( 'lead-cta' ),
				) ),
			),
			'about'        => array(
				'title'   => 'About Century 21 Big Sky',
				'order'   => 6,
				'desc'    => 'Century 21 Big Sky is a local real estate office in Polson and Plains, Montana. Meet the team and learn how we work.',
				'content' => implode( "\n\n", array(
					$this->draft_note( 'Draft structure. Replace bracketed text with client-approved copy.' ),
					$this->h( 2, 'Local roots in Polson and Plains' ),
					$this->p( '[Office history, ownership, and years serving the area.]' ),
					$this->h( 2, 'Our offices' ),
					$this->sc( '[c21_offices]' ),
					$this->h( 2, 'Meet the team' ),
					$this->sc( '[c21_agents]' ),
				) ),
			),
			'contact'      => array(
				'title'   => 'Contact Us',
				'order'   => 7,
				'desc'    => 'Contact Century 21 Big Sky in Polson or Plains, Montana. Talk with a local agent or join the Montana living newsletter.',
				'content' => implode( "\n\n", array(
					$this->sc( '[c21_offices]' ),
					$this->h( 2, 'Send us a message' ),
					$this->sc( '[c21_lead_form]' ),
				) ),
			),
		);
	}
}

WP_CLI::add_command( 'c21', 'C21BS_CLI' );

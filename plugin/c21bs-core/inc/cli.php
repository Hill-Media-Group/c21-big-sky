<?php
/**
 * wp c21 seed      Build pages, communities, forms, CRM list/tags and settings. Safe to re-run.
 * wp c21 status    Show what is configured.
 * wp c21 content [--force] [--only=slugs]   Load the guide, page and community content from content/.
 * wp c21 photos [--force|--remove]   Placeholder photos in empty photo slots.
 * wp c21 town-photos [--force] [--only=slugs]   One real, licensed photo per community.
 * wp c21 forms     Create any contact form that is missing.
 * wp c21 community <slug> [--force-content]   Rebuild one community page from the seed outline.
 * wp c21 import-agents [--dry-run] [--force-content]   Import agents from the current century21bigsky.com site.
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

		$s = $this->ensure_forms( $s, $titles );
		update_option( C21BS_OPTION, $s );

		// FluentCRM list and tags.
		if ( function_exists( 'FluentCrmApi' ) ) {
			c21bs_crm_list_id( 'Newsletter' );
			foreach ( array( 'Source: Website', 'Lead: Wants Realtor', 'Lead: Agent Inquiry', 'Lead: Seller' ) as $t ) {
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

	/**
	 * Import agents from the current century21bigsky.com agents page: name, office, bio, email,
	 * phones, website, social links and headshot. Headshots go into the media library and are set
	 * as the featured image. Matches existing agents by slug; safe to re-run.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Show what would be imported without saving.
	 *
	 * [--force-content]
	 * : Overwrite bios and fields on agents that already exist.
	 *
	 * [--source=<url>]
	 * : Agents index page.
	 * ---
	 * default: https://www.century21bigsky.com/agents/
	 * ---
	 *
	 * @subcommand import-agents
	 */
	public function import_agents( $args, $assoc ) {
		$dry   = ! empty( $assoc['dry-run'] );
		$force = ! empty( $assoc['force-content'] );
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( $admin ) {
			wp_set_current_user( $admin[0]->ID );
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$index = $this->fetch_dom( $assoc['source'] );
		if ( ! $index ) {
			WP_CLI::error( 'Could not load ' . $assoc['source'] );
		}
		// Walk the page in order: an "X Office" heading sets the office for the agent links after it.
		$xp     = new DOMXPath( $index );
		$office = '';
		$agents = array();
		foreach ( $xp->query( '//h1|//h2|//h3|//h4|//a[@href]' ) as $node ) {
			$text = trim( preg_replace( '/\s+/', ' ', $node->textContent ) );
			if ( 'a' !== $node->nodeName ) {
				if ( preg_match( '/^(Polson|Plains) Office$/i', $text, $m ) ) {
					$office = strtolower( $m[1] );
				}
				continue;
			}
			$href = $node->getAttribute( 'href' );
			if ( preg_match( '#/agents/([a-z0-9-]+)/?$#', $href, $m ) && empty( $agents[ $m[1] ] ) ) {
				$agents[ $m[1] ] = array( 'url' => $href, 'office' => $office, 'order' => count( $agents ) + 1 );
			}
		}
		if ( ! $agents ) {
			WP_CLI::error( 'No agent links found.' );
		}
		WP_CLI::log( count( $agents ) . ' agents found.' );

		foreach ( $agents as $slug => $a ) {
			$d = $this->parse_agent( $a['url'] );
			if ( ! $d ) {
				WP_CLI::warning( "Skipped {$slug}: page did not load." );
				continue;
			}
			$d['office'] = $a['office'];
			// No office heading on the index: use the office line's exchange (883 Polson, 826 Plains).
			if ( ! $d['office'] && preg_match( '/406\D*(883|826)/', $d['phone'], $m ) ) {
				$d['office'] = '826' === $m[1] ? 'plains' : 'polson';
			}
			$summary     = sprintf( '%s | %s | %s | mobile %s | office %s | %d bio paragraphs | %s', $d['name'], $d['office'] ?: '?', $d['email'] ?: '-', $d['mobile'] ?: '-', $d['phone'] ?: '-', count( $d['bio'] ), $d['image'] ? basename( $d['image'] ) : 'no photo' );
			if ( $dry ) {
				WP_CLI::log( '[dry run] ' . $summary );
				continue;
			}

			$content = implode( "\n\n", array_map( array( $this, 'p' ), array_map( 'esc_html', $d['bio'] ) ) );
			$id      = $this->upsert( 'c21_agent', $slug, $d['name'], $content, $force, $a['order'] );
			if ( is_wp_error( $id ) || ! $id ) {
				WP_CLI::warning( "Could not save {$slug}." );
				continue;
			}
			update_post_meta( $id, '_c21_source_url', esc_url_raw( $a['url'] ) );
			$fields = array(
				'office'    => ( $d['office'] && c21bs_office_for( $d['office'] ) && c21bs_office_for( $d['office'] )['id'] ) ? c21bs_office_for( $d['office'] )['id'] : $d['office'],
				'email'     => $d['email'],
				'phone'     => $d['phone'],
				'mobile'    => $d['mobile'],
				'website'   => $d['website'],
				'facebook'  => $d['social']['facebook'] ?? '',
				'instagram' => $d['social']['instagram'] ?? '',
				'linkedin'  => $d['social']['linkedin'] ?? '',
				'youtube'   => $d['social']['youtube'] ?? '',
			);
			foreach ( $fields as $k => $v ) {
				if ( '' !== $v && ( $force || '' === c21bs_meta( $id, $k ) ) ) {
					c21bs_update_meta( $id, $k, $v );
				}
			}
			// Headshot: into the media library once, then set as the featured image.
			if ( $d['image'] && get_post_meta( $id, '_c21_source_image', true ) !== $d['image'] ) {
				$att = media_sideload_image( $d['image'], $id, $d['name'] . ', Century 21 Big Sky', 'id' );
				if ( is_wp_error( $att ) ) {
					WP_CLI::warning( "{$slug}: headshot failed: " . $att->get_error_message() );
				} else {
					update_post_meta( $att, '_wp_attachment_image_alt', $d['name'] . ', Century 21 Big Sky real estate agent' );
					set_post_thumbnail( $id, $att );
					update_post_meta( $id, '_c21_source_image', $d['image'] );
				}
			}
			WP_CLI::log( "#{$id} " . $summary );
		}
		WP_CLI::success( $dry ? 'Dry run complete. Nothing saved.' : 'Agents imported.' );
	}

	private function fetch_dom( $url ) {
		$res = wp_remote_get( $url, array( 'timeout' => 30, 'user-agent' => 'Mozilla/5.0 (compatible; C21BigSkyMigration/1.0)' ) );
		if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . wp_remote_retrieve_body( $res ) );
		libxml_clear_errors();
		return $dom;
	}

	/**
	 * Read one agent profile (iHomefinder "rep" agent template on the current site).
	 */
	private function parse_agent( $url ) {
		$dom = $this->fetch_dom( $url );
		if ( ! $dom ) {
			return null;
		}
		$xp   = new DOMXPath( $dom );
		$text = function ( $node ) {
			return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $node->textContent, ENT_QUOTES, 'UTF-8' ) ) );
		};
		$cls  = function ( $c ) {
			return "contains(concat(' ', normalize-space(@class), ' '), ' {$c} ')";
		};
		$d = array( 'name' => '', 'image' => '', 'email' => '', 'phone' => '', 'mobile' => '', 'website' => '', 'social' => array(), 'bio' => array() );

		$og = $xp->query( '//meta[@property="og:title"]/@content' );
		if ( $og->length ) {
			$d['name'] = trim( preg_replace( '/\s+[-–|].*$/u', '', $og->item( 0 )->nodeValue ) );
		}
		$img = $xp->query( '//*[' . $cls( 'single-agent-thumbnail' ) . ']//img' );
		if ( $img->length ) {
			$src = $img->item( 0 )->getAttribute( 'data-src' ) ?: $img->item( 0 )->getAttribute( 'src' );
			// Drop the WordPress size suffix to get the uploaded original.
			$d['image'] = preg_replace( '/-\d+x\d+(\.[a-z]+)$/i', '$1', $src );
		}
		$mail = $xp->query( '//*[' . $cls( 'rep-agent-contact-information' ) . ']//a[starts-with(@href,"mailto:")]' );
		if ( $mail->length ) {
			$d['email'] = sanitize_email( substr( $mail->item( 0 )->getAttribute( 'href' ), 7 ) );
		}
		$phones = $xp->query( '//*[' . $cls( 'rep-agent-phones' ) . ']' );
		if ( $phones->length ) {
			$t = $text( $phones->item( 0 ) );
			if ( preg_match_all( '/(Mobile|Cell|Office|Direct|Phone|Fax)\s*:?\s*(\(?\d{3}\)?[\s.-]*\d{3}[\s.-]*\d{4})/i', $t, $m, PREG_SET_ORDER ) ) {
				foreach ( $m as $row ) {
					$label = strtolower( $row[1] );
					if ( in_array( $label, array( 'mobile', 'cell' ), true ) && ! $d['mobile'] ) {
						$d['mobile'] = $row[2];
					} elseif ( in_array( $label, array( 'office', 'direct', 'phone' ), true ) && ! $d['phone'] ) {
						$d['phone'] = $row[2];
					}
				}
			}
		}
		$web = $xp->query( '//*[' . $cls( 'rep-agent-website' ) . ']//a[@href]' );
		if ( $web->length ) {
			$d['website'] = esc_url_raw( $web->item( 0 )->getAttribute( 'href' ) );
		}
		foreach ( $xp->query( '//*[' . $cls( 'rep-agent-social-networks' ) . ']//a[@href]' ) as $a ) {
			$h = $a->getAttribute( 'href' );
			foreach ( array( 'facebook', 'instagram', 'linkedin', 'youtube' ) as $net ) {
				if ( false !== stripos( $h, $net . '.com' ) && empty( $d['social'][ $net ] ) ) {
					$d['social'][ $net ] = esc_url_raw( $h );
				}
			}
		}
		// Bio: paragraphs that come after the contact block and before the "<Name>'s Listings" heading.
		$contact = $xp->query( '//*[' . $cls( 'rep-agent-contact-information' ) . ']' )->item( 0 );
		$after   = false;
		foreach ( $xp->query( '//p|//h2|//h3|//h4|//*[' . $cls( 'rep-agent-contact-information' ) . ']' ) as $node ) {
			if ( $contact && $node->isSameNode( $contact ) ) {
				$after = true;
				continue;
			}
			if ( ! $after || ( $contact && $this->is_inside( $node, $contact ) ) ) {
				continue;
			}
			$t = $text( $node );
			if ( 'p' !== $node->nodeName ) {
				if ( preg_match( "/'s Listings$/u", $t ) || preg_match( '/’s Listings$/u', $t ) ) {
					break;
				}
				continue;
			}
			if ( mb_strlen( $t ) > 1 ) {
				$d['bio'][] = $t;
			}
		}
		return $d['name'] ? $d : null;
	}

	private function is_inside( $node, $ancestor ) {
		for ( $n = $node->parentNode; $n; $n = $n->parentNode ) {
			if ( $n->isSameNode( $ancestor ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Import the brand files into the media library, set the site logo and icon,
	 * and fill empty office details from the approved page designs. Safe to re-run.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Re-import files that are already in the media library.
	 *
	 * @subcommand brand
	 */
	public function brand( $args, $assoc ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$force = ! empty( $assoc['force'] );
		$ids   = get_option( C21BS_BRAND_OPTION, array() );
		$ids   = is_array( $ids ) ? $ids : array();
		$dir   = get_theme_file_path( 'assets/images/brand/' );

		foreach ( c21bs_brand_files() as $key => $file ) {
			list( $name, $alt ) = $file;
			if ( ! $force && ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) {
				WP_CLI::log( "Kept {$key} (#{$ids[ $key ]})" );
				continue;
			}
			if ( ! file_exists( $dir . $name ) ) {
				WP_CLI::warning( "Missing theme file {$name}" );
				continue;
			}
			$tmp = wp_tempnam( $name );
			copy( $dir . $name, $tmp );
			$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $alt );
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( "{$key}: " . $id->get_error_message() );
				continue;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			$ids[ $key ] = $id;
			WP_CLI::log( "Imported {$key} (#{$id})" );
		}
		update_option( C21BS_BRAND_OPTION, $ids, false );

		if ( ! empty( $ids['wordmark-grey'] ) ) {
			set_theme_mod( 'custom_logo', $ids['wordmark-grey'] );
		}
		if ( ! empty( $ids['site-icon'] ) ) {
			update_option( 'site_icon', $ids['site-icon'] );
		}

		// Office NAP from the page designs. Only empty fields are filled.
		$nap = array(
			'polson' => array( 'name' => 'Century 21 Big Sky Real Estate', 'street' => '119 Anchor Way', 'city' => 'Polson', 'state' => 'MT', 'zip' => '59860', 'phone' => '406-883-5387' ),
			'plains' => array( 'name' => 'Century 21 Big Sky Real Estate', 'street' => '200 W. Railroad Avenue, Lower Level', 'city' => 'Plains', 'state' => 'MT', 'zip' => '59859', 'phone' => '406-826-2800' ),
		);
		$saved = get_option( C21BS_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$s     = c21bs_settings();
		foreach ( $nap as $office => $fields ) {
			foreach ( $fields as $field => $value ) {
				if ( '' === (string) ( $saved['offices'][ $office ][ $field ] ?? '' ) ) {
					$s['offices'][ $office ][ $field ] = $value;
				}
			}
		}
		update_option( C21BS_OPTION, $s );
		WP_CLI::success( 'Brand assets and office details are set.' );
	}

	/**
	 * Create the Polson and Plains office pages from the saved office details, then link
	 * every agent to its office page. Only empty office fields are filled. Safe to re-run.
	 *
	 * @subcommand offices
	 */
	public function offices( $args, $assoc ) {
		$s     = c21bs_settings();
		$order = 0;
		foreach ( array( 'polson' => 'Polson Office', 'plains' => 'Plains Office' ) as $key => $title ) {
			$order++;
			$id = $this->upsert( 'c21_office', $key . '-office', $title, '', false, $order );
			if ( is_wp_error( $id ) || ! $id ) {
				WP_CLI::warning( "Could not save {$title}." );
				continue;
			}
			$o = $s['offices'][ $key ] ?? array();
			$o['business_name'] = $o['name'] ?? '';
			foreach ( array_keys( c21bs_office_fields() ) as $f ) {
				$v = (string) ( $o[ $f ] ?? '' );
				if ( '' !== $v && '' === (string) c21bs_meta( $id, $f ) ) {
					c21bs_update_meta( $id, $f, $v );
				}
			}
			WP_CLI::log( "{$title} (#{$id}) " . get_permalink( $id ) );
		}
		c21bs_offices( true );

		$agents = get_posts( array( 'post_type' => 'c21_agent', 'post_status' => 'any', 'numberposts' => -1 ) );
		foreach ( $agents as $a ) {
			$raw = c21bs_meta( $a->ID, 'office' );
			$o   = c21bs_office_for( $raw );
			if ( ! $o || ! $o['id'] ) {
				WP_CLI::log( "{$a->post_title}: no office" );
				continue;
			}
			if ( (string) $raw !== (string) $o['id'] ) {
				c21bs_update_meta( $a->ID, 'office', $o['id'] );
			}
			WP_CLI::log( "{$a->post_title}: {$o['title']}" );
		}
		flush_rewrite_rules( false );
		WP_CLI::success( 'Offices are set and agents are linked.' );
	}

	/**
	 * Load the written content: the Move to Montana guide (hub and six chapters), Plan Your Move,
	 * Search Homes, Sell, and community guides from plugin/c21bs-core/content/. Pages that do not
	 * exist are created. Existing content is only replaced with --force.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Replace the content, excerpt and FAQs of pages and communities that already exist.
	 *
	 * @subcommand content
	 *
	 * [--only=<slugs>]
	 * : Comma-separated page or community slugs, to load just those.
	 */
	public function content( $args, $assoc ) {
		$force = ! empty( $assoc['force'] );
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( $admin ) {
			wp_set_current_user( $admin[0]->ID );
		}
		$only = ! empty( $assoc['only'] ) ? array_map( 'trim', explode( ',', $assoc['only'] ) ) : array();
		$dir  = C21BS_DIR . 'content/';
		$read = function ( $path ) {
			return file_exists( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore
		};

		if ( ! $only || in_array( 'move-to-montana', $only, true ) ) {
			// Guide hub, then its chapters as child pages using the chapter template.
			$hub_meta = json_decode( $read( $dir . 'guide/hub.json' ), true ) ?: array();
			$hub      = $this->content_page( 'move-to-montana', 'Move to Montana', $read( $dir . 'guide/hub.html' ), $hub_meta, $force, 0, 4 );
			$order    = 0;
			foreach ( c21bs_guide_chapters() as $slug => $c ) {
				$meta = json_decode( $read( $dir . 'guide/' . $slug . '.json' ), true ) ?: array();
				$this->content_page( $slug, $meta['title'] ?? $c[0], $read( $dir . 'guide/' . $slug . '.html' ), $meta, $force, $hub, ++$order, 'page-guide' );
			}
		}

		$pages = array(
			'plan-your-move' => array( 'Plan your move to northwest Montana', '', array( 'excerpt' => 'Tell us where you’re coming from. We’ll take it from there.', 'desc' => 'Planning a move to Polson, Plains or northwest Montana? Start with the relocation guide, explore communities, or talk with a local Century 21 Big Sky agent.' ), 5 ),
			'search-homes'   => array( 'Search homes for sale', $this->sc( '[c21_idx_search mode="full"]' ), array( 'excerpt' => 'Lakefront, acreage, ranches and in-town homes across Lake and Sanders counties, straight from the MLS.' ), 1 ),
		);
		foreach ( $pages as $slug => $pg ) {
			list( $title, $content, $meta, $menu ) = $pg;
			if ( ! $only || in_array( $slug, $only, true ) ) {
				$this->content_page( $slug, $title, $content, $meta, $force, 0, $menu );
			}
		}

		// Pages with their copy in content/pages/. slug => menu order, template.
		foreach ( array( 'sell' => array( 3, '' ), 'careers' => array( 8, '' ), 'privacy-policy' => array( 20, 'page-plain' ), 'photo-credits' => array( 21, 'page-plain' ) ) as $slug => $pg ) {
			if ( $only && ! in_array( $slug, $only, true ) ) {
				continue;
			}
			$meta = json_decode( $read( $dir . 'pages/' . $slug . '.json' ), true ) ?: array();
			// WordPress ships an unpublished sample privacy page: replace that one even without --force.
			$found  = get_page_by_path( $slug );
			$sample = $found && 'draft' === $found->post_status && 'privacy-policy' === $slug;
			$this->content_page( $slug, $meta['title'] ?? $slug, $read( $dir . 'pages/' . $slug . '.html' ), $meta, $force || $sample, 0, $pg[0], $pg[1] );
		}

		// Community guides.
		foreach ( glob( $dir . 'communities/*.html' ) as $file ) {
			$slug = basename( $file, '.html' );
			if ( $only && ! in_array( $slug, $only, true ) ) {
				continue;
			}
			$post = get_page_by_path( $slug, OBJECT, 'c21_community' );
			if ( ! $post ) {
				WP_CLI::warning( "Community {$slug} not found." );
				continue;
			}
			$meta = json_decode( $read( $dir . 'communities/' . $slug . '.json' ), true ) ?: array();
			if ( $force ) {
				wp_update_post( array( 'ID' => $post->ID, 'post_content' => $read( $file ), 'post_excerpt' => $meta['excerpt'] ?? $post->post_excerpt ) );
			}
			foreach ( $meta as $k => $v ) {
				if ( 'excerpt' === $k ) {
					continue;
				}
				if ( $force || '' === (string) c21bs_meta( $post->ID, $k ) ) {
					c21bs_update_meta( $post->ID, $k, $v );
				}
			}
			WP_CLI::log( "Community: {$post->post_title}" . ( $force ? ' (content replaced)' : ' (empty fields filled)' ) );
		}
		flush_rewrite_rules( false );
		WP_CLI::success( 'Content loaded. Run `wp c21 photos` to put the Polson photo pair back if the Polson content was replaced.' );
	}

	private function content_page( $slug, $title, $content, $meta, $force, $parent = 0, $order = 0, $template = '' ) {
		$existing = get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_parent' => $parent, 'post_status' => 'any', 'numberposts' => 1 ) );
		$data     = array( 'post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_status' => 'publish', 'post_parent' => $parent, 'menu_order' => $order );
		if ( $existing ) {
			$id = $existing[0]->ID;
			if ( $force ) {
				wp_update_post( $data + array( 'ID' => $id, 'post_content' => $content, 'post_excerpt' => $meta['excerpt'] ?? '' ) );
			}
		} else {
			$id = wp_insert_post( $data + array( 'post_content' => $content, 'post_excerpt' => $meta['excerpt'] ?? '' ), true );
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( "{$slug}: " . $id->get_error_message() );
				return 0;
			}
		}
		if ( $template ) {
			update_post_meta( $id, '_wp_page_template', $template );
		}
		if ( ! empty( $meta['faqs'] ) && ( $force || '' === (string) c21bs_meta( $id, 'page_faqs' ) ) ) {
			c21bs_update_meta( $id, 'page_faqs', $meta['faqs'] );
		}
		if ( ! empty( $meta['desc'] ) && ( $force || '' === (string) c21bs_meta( $id, 'meta_description' ) ) ) {
			c21bs_update_meta( $id, 'meta_description', $meta['desc'] );
		}
		if ( ! empty( $meta['seo_title'] ) && ( $force || '' === (string) c21bs_meta( $id, 'seo_title' ) ) ) {
			c21bs_update_meta( $id, 'seo_title', $meta['seo_title'] );
		}
		WP_CLI::log( ( $existing ? ( $force ? 'Updated' : 'Kept' ) : 'Created' ) . " page: {$title} " . get_permalink( $id ) );
		return (int) $id;
	}

	/**
	 * Import placeholder photos (Unsplash) into the media library with SEO file names, alt text,
	 * captions and photographer credit, then fill empty photo slots: the homepage hero, community
	 * and office featured images, and a photo pair in the Polson guide. Real photos are never replaced.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Download the files again even if they are already in the media library.
	 *
	 * [--remove]
	 * : Delete every placeholder photo and clear the slots it filled.
	 *
	 * [--only=<keys>]
	 * : Comma-separated photo keys to import (with --force, to replace just those photos).
	 *
	 * @subcommand photos
	 */
	public function photos( $args, $assoc ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		if ( ! empty( $assoc['remove'] ) ) {
			$this->remove_photos();
			return;
		}

		$force = ! empty( $assoc['force'] );
		$ids   = get_option( C21BS_PHOTOS_OPTION, array() );
		$ids   = is_array( $ids ) ? $ids : array();

		$only = ! empty( $assoc['only'] ) ? array_map( 'trim', explode( ',', $assoc['only'] ) ) : array();
		foreach ( c21bs_placeholder_manifest() as $key => $m ) {
			list( $src, $alt, $caption, $by, $page, $file ) = $m;
			if ( $only && ! in_array( $key, $only, true ) ) {
				continue;
			}
			if ( ! $force && c21bs_photo_id( $key ) ) {
				WP_CLI::log( "Kept {$key} (#{$ids[ $key ]})" );
				continue;
			}
			$tmp = download_url( $src . '?w=2400&q=80&fm=jpg&fit=max', 120 );
			if ( is_wp_error( $tmp ) ) {
				WP_CLI::warning( "{$key}: " . $tmp->get_error_message() );
				continue;
			}
			$id = media_handle_sideload(
				array( 'name' => $file . '.jpg', 'tmp_name' => $tmp ),
				0,
				null,
				array(
					'post_title'   => ucfirst( str_replace( '-', ' ', $file ) ),
					'post_excerpt' => $caption,
					'post_content' => "Placeholder photo by {$by} on Unsplash ({$page}). Replace with the client's own photo before launch.",
				)
			);
			if ( is_wp_error( $id ) ) {
				@unlink( $tmp ); // phpcs:ignore
				WP_CLI::warning( "{$key}: " . $id->get_error_message() );
				continue;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			update_post_meta( $id, '_c21_placeholder', 1 );
			update_post_meta( $id, '_c21_credit', $by . ' / Unsplash, ' . $page );
			if ( ! empty( $ids[ $key ] ) && $ids[ $key ] !== $id && c21bs_is_placeholder( $ids[ $key ] ) ) {
				wp_delete_attachment( $ids[ $key ], true );
			}
			$ids[ $key ] = $id;
			update_option( C21BS_PHOTOS_OPTION, $ids, false );
			WP_CLI::log( "Imported {$key} as {$file}.jpg (#{$id})" );
		}

		// Featured images for communities and offices, only where the slot is empty or a placeholder.
		foreach ( c21bs_placeholder_targets() as $type => $map ) {
			foreach ( $map as $slug => $key ) {
				$p     = get_page_by_path( $slug, OBJECT, $type );
				$photo = c21bs_photo_id( $key );
				if ( ! $p || ! $photo ) {
					continue;
				}
				$cur = (int) get_post_thumbnail_id( $p );
				if ( ! $cur || ( c21bs_is_placeholder( $cur ) && $cur !== $photo ) ) {
					set_post_thumbnail( $p, $photo );
					WP_CLI::log( "Featured image set: {$p->post_title}" );
				} elseif ( $cur !== $photo ) {
					WP_CLI::log( "Kept the real photo on {$p->post_title}" );
				}
			}
		}

		// Homepage hero photo and caption.
		$front = (int) get_option( 'page_on_front' );
		$hero  = c21bs_photo_id( 'hero' );
		if ( $front && $hero ) {
			$cur = (int) c21bs_meta( $front, 'hero_image' );
			if ( ! $cur || ( c21bs_is_placeholder( $cur ) && $cur !== $hero ) ) {
				c21bs_update_meta( $front, 'hero_image', $hero );
				WP_CLI::log( 'Homepage hero photo set.' );
			}
			if ( '' === (string) c21bs_meta( $front, 'hero_caption' ) ) {
				c21bs_update_meta( $front, 'hero_caption', c21bs_placeholder_manifest()['hero'][2] );
				update_post_meta( $front, '_c21_placeholder_caption', 1 );
			}
		}

		$this->polson_gallery();
		WP_CLI::success( 'Placeholder photos are in place. Run `wp c21 photos --remove` to take them out.' );
	}

	/**
	 * Import the licensed town photos (inc/town-photos.php) and set each as its community's
	 * featured image. Photos chosen by an editor are never replaced. Pauses between downloads.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Download again and replace the town photos already imported.
	 *
	 * [--only=<slugs>]
	 * : Comma-separated community slugs.
	 *
	 * @subcommand town-photos
	 */
	public function town_photos( $args, $assoc ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$force  = ! empty( $assoc['force'] );
		$only   = ! empty( $assoc['only'] ) ? array_map( 'trim', explode( ',', $assoc['only'] ) ) : array();
		$failed = array();
		foreach ( c21bs_town_photo_manifest() as $slug => $m ) {
			if ( $only && ! in_array( $slug, $only, true ) ) {
				continue;
			}
			$p = get_page_by_path( $slug, OBJECT, 'c21_community' );
			if ( ! $p ) {
				WP_CLI::warning( "{$slug}: no community page." );
				continue;
			}
			$id  = c21bs_town_photo_id( $slug );
			$old = $id;
			if ( ! $id || $force ) {
				$new = c21bs_import_town_photo( $slug, $m );
				sleep( 15 );
				if ( is_wp_error( $new ) ) {
					$failed[] = $slug;
					WP_CLI::warning( "{$slug}: " . $new->get_error_message() );
					continue;
				}
				$id = (int) $new;
			} else {
				c21bs_save_town_photo_meta( $id, $slug, $m );
			}
			$cur = (int) get_post_thumbnail_id( $p );
			if ( ! $cur || c21bs_is_placeholder( $cur ) || get_post_meta( $cur, '_c21_town_photo', true ) ) {
				set_post_thumbnail( $p, $id );
				WP_CLI::log( "{$p->post_title}: photo #{$id}" );
			} else {
				WP_CLI::log( "{$p->post_title}: kept the photo an editor picked" );
			}
			if ( $old && $old !== $id ) {
				wp_delete_attachment( $old, true );
			}
		}
		if ( $failed ) {
			WP_CLI::error( 'Not imported: ' . implode( ', ', $failed ) . '. Run again with --only.' );
		}
		WP_CLI::success( 'Town photos are in place.' );
	}

	/**
	 * Create any contact form (sitewide, agent, seller) that does not exist yet.
	 */
	public function forms() {
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( $admin ) {
			wp_set_current_user( $admin[0]->ID );
		}
		$s = get_option( C21BS_OPTION, array() );
		update_option( C21BS_OPTION, $this->ensure_forms( is_array( $s ) ? $s : array(), wp_list_pluck( get_posts( array( 'post_type' => 'c21_community', 'posts_per_page' => 100, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ), 'post_title' ) ) );
	}

	private function ensure_forms( $s, $titles ) {
		$defs = c21bs_form_definitions( $titles );
		foreach ( array( 'lead' => 'lead_form_id', 'agent' => 'agent_form_id', 'seller' => 'seller_form_id' ) as $key => $setting ) {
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
		return $s;
	}

	/**
	 * Photo pair (with captions) under "Life on Flathead Lake" in the Polson guide.
	 */
	private function polson_gallery() {
		$p = get_page_by_path( 'polson-mt', OBJECT, 'c21_community' );
		$a = c21bs_photo_id( 'lake-dock' );
		$b = c21bs_photo_id( 'lake-steps' );
		if ( ! $p || ! $a || ! $b || false !== strpos( $p->post_content, 'c21-placeholder-gallery' ) ) {
			return;
		}
		$h = strpos( $p->post_content, 'Life on Flathead Lake' );
		$e = false === $h ? false : strpos( $p->post_content, '<!-- /wp:paragraph -->', $h );
		if ( false === $e ) {
			WP_CLI::log( 'Polson guide: no "Life on Flathead Lake" section found, photo pair skipped.' );
			return;
		}
		$img = function ( $id ) {
			$alt = esc_attr( get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			$cap = esc_html( wp_get_attachment_caption( $id ) );
			$url = esc_url( wp_get_attachment_image_url( $id, 'large' ) );
			return '<!-- wp:image {"id":' . $id . ',"sizeSlug":"large","linkDestination":"none"} -->' . "\n"
				. '<figure class="wp-block-image size-large"><img src="' . $url . '" alt="' . $alt . '" class="wp-image-' . $id . '"/><figcaption class="wp-element-caption">' . $cap . '</figcaption></figure>' . "\n"
				. '<!-- /wp:image -->';
		};
		$gallery = "\n\n" . '<!-- wp:gallery {"linkTo":"none","className":"c21-placeholder-gallery"} -->' . "\n"
			. '<figure class="wp-block-gallery has-nested-images columns-default is-cropped c21-placeholder-gallery">' . $img( $a ) . "\n" . $img( $b ) . '</figure>' . "\n"
			. '<!-- /wp:gallery -->';
		$pos     = $e + strlen( '<!-- /wp:paragraph -->' );
		$content = substr( $p->post_content, 0, $pos ) . $gallery . substr( $p->post_content, $pos );
		wp_update_post( array( 'ID' => $p->ID, 'post_content' => $content ) );
		WP_CLI::log( 'Polson guide: photo pair added under "Life on Flathead Lake".' );
	}

	private function remove_photos() {
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			if ( c21bs_is_placeholder( (int) c21bs_meta( $front, 'hero_image' ) ) ) {
				c21bs_update_meta( $front, 'hero_image', '' );
			}
			if ( get_post_meta( $front, '_c21_placeholder_caption', true ) ) {
				c21bs_update_meta( $front, 'hero_caption', '' );
				delete_post_meta( $front, '_c21_placeholder_caption' );
			}
		}
		$p = get_page_by_path( 'polson-mt', OBJECT, 'c21_community' );
		if ( $p && false !== strpos( $p->post_content, 'c21-placeholder-gallery' ) ) {
			$content = preg_replace( '/\s*<!-- wp:gallery \{[^}]*c21-placeholder-gallery[^}]*\} -->.*?<!-- \/wp:gallery -->/s', '', $p->post_content );
			wp_update_post( array( 'ID' => $p->ID, 'post_content' => $content ) );
		}
		$atts = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_c21_placeholder', 'meta_value' => 1 ) );
		foreach ( $atts as $id ) {
			wp_delete_attachment( $id, true ); // Also clears any featured image that used it.
		}
		delete_option( C21BS_PHOTOS_OPTION );
		WP_CLI::success( count( $atts ) . ' placeholder photos removed.' );
	}

	public function status() {
		$s = c21bs_settings();
		WP_CLI::log( 'Lead form ID: ' . $s['lead_form_id'] );
		WP_CLI::log( 'Agent form ID: ' . $s['agent_form_id'] );
		WP_CLI::log( 'Seller form ID: ' . $s['seller_form_id'] );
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
			'bigfork'        => array( 'Bigfork, MT', 'Flathead County', 'Flathead Lake', '48.0633', '-114.0726', 5 ),
			'big-arm'        => array( 'Big Arm, MT', 'Lake County', 'Flathead Lake', '47.7966', '-114.3110', 6 ),
			'st-ignatius'    => array( 'St. Ignatius, MT', 'Lake County', 'Mission Valley', '47.3197', '-114.0937', 7 ),
			'charlo'         => array( 'Charlo, MT', 'Lake County', 'Mission Valley', '47.4383', '-114.1726', 8 ),
			'thompson-falls' => array( 'Thompson Falls, MT', 'Sanders County', 'Clark Fork River Valley', '47.5949', '-115.3433', 9 ),
			'arlee'          => array( 'Arlee, MT', 'Lake County', 'Jocko Valley', '47.1660', '-114.0826', 10 ),
			'elmo'           => array( 'Elmo, MT', 'Lake County', 'Flathead Lake', '47.8360', '-114.3490', 11 ),
			'dayton'         => array( 'Dayton, MT', 'Lake County', 'Flathead Lake', '47.8605', '-114.2807', 12 ),
			'paradise'       => array( 'Paradise, MT', 'Sanders County', 'Clark Fork River Valley', '47.3880', '-114.8000', 13 ),
			'trout-creek'    => array( 'Trout Creek, MT', 'Sanders County', 'Clark Fork River Valley', '47.8360', '-115.5960', 14 ),
			'kalispell'      => array( 'Kalispell, MT', 'Flathead County', 'Flathead Valley', '48.1958', '-114.3129', 15 ),
			'whitefish'      => array( 'Whitefish, MT', 'Flathead County', 'Flathead Valley', '48.4111', '-114.3376', 16 ),
			'columbia-falls' => array( 'Columbia Falls, MT', 'Flathead County', 'Flathead Valley', '48.3725', '-114.1814', 17 ),
			'kila'           => array( 'Kila, MT', 'Flathead County', 'Flathead Valley', '48.1083', '-114.4436', 18 ),
			'missoula'       => array( 'Missoula, MT', 'Missoula County', 'Missoula Valley', '46.8721', '-113.9940', 19 ),
			'lolo'           => array( 'Lolo, MT', 'Missoula County', 'Bitterroot Valley', '46.7588', '-114.0800', 20 ),
			'florence'       => array( 'Florence, MT', 'Ravalli County', 'Bitterroot Valley', '46.6316', '-114.0790', 21 ),
			'huson'          => array( 'Huson, MT', 'Missoula County', 'Clark Fork River Valley', '47.0285', '-114.3401', 22 ),
			'alberton'       => array( 'Alberton, MT', 'Mineral County', 'Clark Fork River Valley', '47.0021', '-114.4790', 23 ),
			'bonner'         => array( 'Bonner, MT', 'Missoula County', 'Blackfoot River Valley', '46.8771', '-113.8640', 24 ),
			'st-regis'       => array( 'St. Regis, MT', 'Mineral County', 'Clark Fork River Valley', '47.2999', '-115.1000', 25 ),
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

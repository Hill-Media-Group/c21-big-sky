<?php
/**
 * Settings > Big Sky Site: office details, MLS/IDX embed codes, form IDs, lead routing.
 */
defined( 'ABSPATH' ) || exit;

const C21BS_OPTION = 'c21bs_settings';

function c21bs_settings_defaults() {
	$office = array(
		'name'    => '',
		'street'  => '',
		'city'    => '',
		'state'   => 'MT',
		'zip'     => '',
		'phone'   => '',
		'email'   => '',
		'hours'   => '',
		'lat'     => '',
		'lng'     => '',
		'map_url' => '',
	);
	return array(
		'offices'            => array(
			'polson' => array_merge( $office, array( 'city' => 'Polson' ) ),
			'plains' => array_merge( $office, array( 'city' => 'Plains' ) ),
		),
		'lead_email'         => get_option( 'admin_email' ),
		'agent_cc_email'     => '',
		'lead_form_id'       => 0,
		'agent_form_id'      => 0,
		'double_optin'       => 1,
		'idx_quick_search'   => '',
		'idx_full_search'    => '',
		'idx_featured'       => '',
		'idx_search_url'     => '',
		'mls_disclaimer'     => '',
		'social'             => array(
			'facebook'  => '',
			'instagram' => '',
			'youtube'   => '',
			'linkedin'  => '',
		),
	);
}

function c21bs_settings() {
	$saved = get_option( C21BS_OPTION, array() );
	return array_replace_recursive( c21bs_settings_defaults(), is_array( $saved ) ? $saved : array() );
}

function c21bs_setting( $key, $default = '' ) {
	$s = c21bs_settings();
	return $s[ $key ] ?? $default;
}

add_action( 'admin_menu', function () {
	add_options_page( 'Big Sky Site', 'Big Sky Site', 'manage_options', 'c21bs-settings', 'c21bs_render_settings' );
} );

add_action( 'admin_init', function () {
	register_setting( 'c21bs', C21BS_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'c21bs_sanitize_settings',
	) );
} );

function c21bs_sanitize_settings( $input ) {
	$clean = c21bs_settings_defaults();
	$input = is_array( $input ) ? $input : array();

	foreach ( array( 'polson', 'plains' ) as $slug ) {
		foreach ( array_keys( $clean['offices'][ $slug ] ) as $field ) {
			$val = $input['offices'][ $slug ][ $field ] ?? '';
			if ( 'email' === $field ) {
				$val = sanitize_email( $val );
			} elseif ( 'map_url' === $field ) {
				$val = esc_url_raw( $val );
			} elseif ( 'hours' === $field ) {
				$val = sanitize_textarea_field( $val );
			} else {
				$val = sanitize_text_field( $val );
			}
			$clean['offices'][ $slug ][ $field ] = $val;
		}
	}

	$clean['lead_email']     = sanitize_email( $input['lead_email'] ?? '' );
	$clean['agent_cc_email'] = sanitize_email( $input['agent_cc_email'] ?? '' );
	$clean['lead_form_id']   = absint( $input['lead_form_id'] ?? 0 );
	$clean['agent_form_id']  = absint( $input['agent_form_id'] ?? 0 );
	$clean['double_optin']   = empty( $input['double_optin'] ) ? 0 : 1;
	$clean['idx_search_url'] = esc_url_raw( $input['idx_search_url'] ?? '' );
	$clean['mls_disclaimer'] = wp_kses_post( $input['mls_disclaimer'] ?? '' );

	// IDX embed codes are vendor scripts. Only administrators with unfiltered_html may save raw markup.
	foreach ( array( 'idx_quick_search', 'idx_full_search', 'idx_featured' ) as $field ) {
		$raw             = $input[ $field ] ?? '';
		$clean[ $field ] = current_user_can( 'unfiltered_html' ) ? $raw : wp_kses_post( $raw );
	}

	foreach ( array_keys( $clean['social'] ) as $net ) {
		$clean['social'][ $net ] = esc_url_raw( $input['social'][ $net ] ?? '' );
	}
	return $clean;
}

function c21bs_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = c21bs_settings();
	$name = C21BS_OPTION;
	$text = function ( $key, $value, $type = 'text' ) {
		printf( '<input type="%s" class="regular-text" name="%s" value="%s">', esc_attr( $type ), esc_attr( $key ), esc_attr( $value ) );
	};
	?>
	<div class="wrap">
		<h1>Century 21 Big Sky Site Settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'c21bs' ); ?>

			<?php foreach ( array( 'polson' => 'Polson Office', 'plains' => 'Plains Office' ) as $slug => $label ) : ?>
				<h2><?php echo esc_html( $label ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$fields = array(
						'name'    => 'Office name',
						'street'  => 'Street address',
						'city'    => 'City',
						'state'   => 'State',
						'zip'     => 'ZIP',
						'phone'   => 'Phone',
						'email'   => 'Email',
						'lat'     => 'Latitude',
						'lng'     => 'Longitude',
						'map_url' => 'Google Maps / Business Profile URL',
					);
					foreach ( $fields as $f => $flabel ) :
						?>
						<tr><th scope="row"><?php echo esc_html( $flabel ); ?></th><td>
							<?php $text( "{$name}[offices][{$slug}][{$f}]", $s['offices'][ $slug ][ $f ], 'email' === $f ? 'email' : 'text' ); ?>
						</td></tr>
					<?php endforeach; ?>
					<tr><th scope="row">Hours</th><td>
						<textarea class="large-text" rows="3" name="<?php echo esc_attr( "{$name}[offices][{$slug}][hours]" ); ?>" placeholder="Mo-Fr 09:00-17:00"><?php echo esc_textarea( $s['offices'][ $slug ]['hours'] ); ?></textarea>
						<p class="description">One line per rule in schema.org format, e.g. <code>Mo-Fr 09:00-17:00</code></p>
					</td></tr>
				</table>
			<?php endforeach; ?>

			<h2>Lead Routing</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Office lead email</th><td><?php $text( "{$name}[lead_email]", $s['lead_email'], 'email' ); ?>
					<p class="description">Receives sitewide form submissions where the visitor asks for a realtor.</p></td></tr>
				<tr><th scope="row">CC on agent leads</th><td><?php $text( "{$name}[agent_cc_email]", $s['agent_cc_email'], 'email' ); ?>
					<p class="description">Optional. Broker/office copy of every agent-page inquiry.</p></td></tr>
				<tr><th scope="row">Sitewide form ID</th><td><?php $text( "{$name}[lead_form_id]", $s['lead_form_id'], 'number' ); ?></td></tr>
				<tr><th scope="row">Agent contact form ID</th><td><?php $text( "{$name}[agent_form_id]", $s['agent_form_id'], 'number' ); ?></td></tr>
				<tr><th scope="row">Newsletter double opt-in</th><td>
					<label><input type="checkbox" name="<?php echo esc_attr( "{$name}[double_optin]" ); ?>" value="1" <?php checked( $s['double_optin'] ); ?>> Send FluentCRM confirmation email before subscribing</label>
				</td></tr>
			</table>

			<h2>MLS / IDX Search</h2>
			<p>Paste the embed codes from the IDX provider once it is selected. Until then the site shows a placeholder.</p>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Quick search embed</th><td><textarea class="large-text code" rows="4" name="<?php echo esc_attr( "{$name}[idx_quick_search]" ); ?>"><?php echo esc_textarea( $s['idx_quick_search'] ); ?></textarea></td></tr>
				<tr><th scope="row">Full search embed</th><td><textarea class="large-text code" rows="6" name="<?php echo esc_attr( "{$name}[idx_full_search]" ); ?>"><?php echo esc_textarea( $s['idx_full_search'] ); ?></textarea></td></tr>
				<tr><th scope="row">Featured listings embed (homepage)</th><td><textarea class="large-text code" rows="3" name="<?php echo esc_attr( "{$name}[idx_featured]" ); ?>"><?php echo esc_textarea( $s['idx_featured'] ); ?></textarea><p class="description">Shortcode or embed for three featured listings.</p></td></tr>
				<tr><th scope="row">Search results base URL</th><td><?php $text( "{$name}[idx_search_url]", $s['idx_search_url'], 'url' ); ?>
					<p class="description">Used for "View homes for sale" links on community pages when a community has no custom MLS link.</p></td></tr>
				<tr><th scope="row">MLS disclaimer</th><td><textarea class="large-text" rows="3" name="<?php echo esc_attr( "{$name}[mls_disclaimer]" ); ?>"><?php echo esc_textarea( $s['mls_disclaimer'] ); ?></textarea></td></tr>
			</table>

			<h2>Social Profiles</h2>
			<table class="form-table" role="presentation">
				<?php foreach ( $s['social'] as $net => $url ) : ?>
					<tr><th scope="row"><?php echo esc_html( ucfirst( $net ) ); ?></th><td><?php $text( "{$name}[social][{$net}]", $url, 'url' ); ?></td></tr>
				<?php endforeach; ?>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

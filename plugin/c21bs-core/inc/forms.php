<?php
/**
 * Lead routing for Fluent Forms + FluentCRM.
 *
 * Sitewide form: checkboxes "realtor" and/or "newsletter".
 *   realtor    -> email to office lead address, FluentCRM tag "Lead: Wants Realtor".
 *   newsletter -> FluentCRM list "Newsletter" (double opt-in when enabled).
 *
 * Seller form (Sell page): property, type and timing.
 *   -> email to office lead address, FluentCRM tag "Lead: Seller".
 *
 * Agent form (embedded on each agent page): hidden field agent_id = {embed_post.ID}.
 *   -> email to that agent's lead email (falls back to office lead email), optional broker CC,
 *      FluentCRM tags "Lead: Agent Inquiry" and "Agent: {Name}".
 */
defined( 'ABSPATH' ) || exit;

add_action( 'fluentform/submission_inserted', 'c21bs_handle_submission', 20, 3 );

function c21bs_handle_submission( $entry_id, $data, $form ) {
	$form_id = (int) ( is_object( $form ) ? $form->id : 0 );
	$s       = c21bs_settings();

	if ( $form_id && $form_id === (int) $s['lead_form_id'] ) {
		c21bs_handle_lead_form( $entry_id, $data );
	} elseif ( $form_id && $form_id === (int) $s['agent_form_id'] ) {
		c21bs_handle_agent_form( $entry_id, $data );
	} elseif ( $form_id && $form_id === (int) $s['seller_form_id'] ) {
		c21bs_handle_seller_form( $entry_id, $data );
	}
}

function c21bs_lead_fields( $data ) {
	$interests = $data['interests'] ?? array();
	return array(
		'name'      => sanitize_text_field( $data['full_name'] ?? '' ),
		'email'     => sanitize_email( $data['email'] ?? '' ),
		'phone'     => sanitize_text_field( $data['phone'] ?? '' ),
		'community' => sanitize_text_field( $data['community'] ?? '' ),
		'topic'     => sanitize_text_field( $data['topic'] ?? '' ),
		'message'   => sanitize_textarea_field( $data['message'] ?? '' ),
		'interests' => array_map( 'sanitize_key', (array) $interests ),
		'page'      => esc_url_raw( $data['source_url'] ?? ( $_SERVER['HTTP_REFERER'] ?? '' ) ),
	);
}

function c21bs_handle_lead_form( $entry_id, $data ) {
	$lead       = c21bs_lead_fields( $data );
	$wants_agent = in_array( 'realtor', $lead['interests'], true );
	$wants_news  = in_array( 'newsletter', $lead['interests'], true );

	$tags  = array( 'Source: Website' );
	$lists = array();
	if ( $wants_agent ) {
		$tags[] = 'Lead: Wants Realtor';
		if ( $lead['community'] ) {
			$tags[] = 'Area: ' . $lead['community'];
		}
	}
	if ( $wants_news ) {
		$lists[] = 'Newsletter';
	}
	c21bs_crm_upsert( $lead, $tags, $lists, $wants_news );

	if ( $wants_agent ) {
		$to = c21bs_setting( 'lead_email' ) ?: get_option( 'admin_email' );
		c21bs_send_lead_email( $to, 'New website lead: ' . $lead['name'], $lead, $entry_id );
	}
}

/**
 * Seller form: always goes to the office lead address, tagged "Lead: Seller" in FluentCRM.
 */
function c21bs_handle_seller_form( $entry_id, $data ) {
	$lead             = c21bs_lead_fields( $data );
	$lead['property'] = sanitize_text_field( $data['property'] ?? '' );
	$lead['type']     = sanitize_text_field( $data['property_type'] ?? '' );
	$lead['timing']   = sanitize_text_field( $data['timing'] ?? '' );
	$note             = array_filter( array(
		$lead['property'] ? 'Property: ' . $lead['property'] : '',
		$lead['type'] ? 'Type: ' . $lead['type'] : '',
		$lead['timing'] ? 'Timing: ' . $lead['timing'] : '',
		$lead['message'],
	) );
	c21bs_crm_upsert( array_merge( $lead, array( 'message' => implode( "\n", $note ) ) ), array( 'Source: Website', 'Lead: Seller' ), array(), false );
	$to = c21bs_setting( 'lead_email' ) ?: get_option( 'admin_email' );
	c21bs_send_lead_email( $to, 'New seller lead: ' . $lead['name'], $lead, $entry_id );
}

function c21bs_handle_agent_form( $entry_id, $data ) {
	$lead     = c21bs_lead_fields( $data );
	$agent_id = absint( $data['agent_id'] ?? 0 );
	$agent    = $agent_id ? get_post( $agent_id ) : null;

	// Only route to a real, published agent. Anything else goes to the office.
	if ( ! $agent || 'c21_agent' !== $agent->post_type || 'publish' !== $agent->post_status ) {
		$agent = null;
	}

	$office_email = c21bs_setting( 'lead_email' ) ?: get_option( 'admin_email' );
	$to           = $office_email;
	$subject      = 'New website inquiry: ' . $lead['name'];
	$tags         = array( 'Source: Website', 'Lead: Agent Inquiry' );

	if ( $agent ) {
		$agent_email = c21bs_meta( $agent->ID, 'email' );
		if ( is_email( $agent_email ) ) {
			$to = $agent_email;
		}
		$subject      = 'New inquiry from your Century 21 Big Sky page: ' . $lead['name'];
		$tags[]       = 'Agent: ' . $agent->post_title;
		$lead['agent'] = $agent->post_title;
	}

	$wants_news = in_array( 'newsletter', $lead['interests'], true );
	c21bs_crm_upsert( $lead, $tags, $wants_news ? array( 'Newsletter' ) : array(), $wants_news );

	$cc = c21bs_setting( 'agent_cc_email' );
	c21bs_send_lead_email( $to, $subject, $lead, $entry_id, ( $cc && $cc !== $to ) ? $cc : '' );
}

function c21bs_send_lead_email( $to, $subject, $lead, $entry_id, $cc = '' ) {
	$rows = array(
		'Name'           => $lead['name'],
		'Email'          => $lead['email'],
		'Phone'          => $lead['phone'],
		'Interested in'  => $lead['topic'],
		'Community'      => $lead['community'],
		'Property'       => $lead['property'] ?? '',
		'Property type'  => $lead['type'] ?? '',
		'Selling when'   => $lead['timing'] ?? '',
		'Agent'          => $lead['agent'] ?? '',
		'Requests'       => implode( ', ', $lead['interests'] ),
		'Message'        => $lead['message'],
		'Submitted from' => $lead['page'],
	);
	$html = '<table cellpadding="6" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:14px">';
	foreach ( $rows as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$html .= '<tr><td style="font-weight:bold;vertical-align:top;border-bottom:1px solid #eee">' . esc_html( $label ) . '</td><td style="border-bottom:1px solid #eee">' . nl2br( esc_html( $value ) ) . '</td></tr>';
	}
	$html .= '</table><p style="font-family:Arial,sans-serif;font-size:12px;color:#666">Entry #' . (int) $entry_id . ' in Fluent Forms.</p>';

	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( is_email( $lead['email'] ) ) {
		$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>' ), '', $lead['name'] ) . ' <' . $lead['email'] . '>';
	}
	if ( $cc && is_email( $cc ) ) {
		$headers[] = 'Cc: ' . $cc;
	}
	return wp_mail( $to, $subject, $html, $headers );
}

/**
 * Create or update the FluentCRM contact with tags/lists (created on demand by title).
 */
function c21bs_crm_upsert( $lead, $tag_titles, $list_titles, $subscribe ) {
	if ( ! function_exists( 'FluentCrmApi' ) || ! is_email( $lead['email'] ) ) {
		return null;
	}
	$parts = preg_split( '/\s+/', trim( $lead['name'] ), 2 );

	$contacts = FluentCrmApi( 'contacts' );
	$existing = $contacts->getContact( $lead['email'] );

	$payload = array(
		'email'      => $lead['email'],
		'first_name' => $parts[0] ?? '',
		'last_name'  => $parts[1] ?? '',
		'phone'      => $lead['phone'],
		'source'     => 'website',
	);

	if ( $subscribe ) {
		$double = (bool) c21bs_setting( 'double_optin', 1 );
		if ( ! $existing || 'subscribed' !== $existing->status ) {
			$payload['status'] = $double ? 'pending' : 'subscribed';
		}
	} elseif ( ! $existing ) {
		$payload['status'] = 'transactional';
	}

	$contact = $contacts->createOrUpdate( $payload );
	if ( ! $contact ) {
		return null;
	}

	$tag_ids = array_filter( array_map( 'c21bs_crm_tag_id', $tag_titles ) );
	if ( $tag_ids ) {
		$contact->attachTags( $tag_ids );
	}
	$list_ids = array_filter( array_map( 'c21bs_crm_list_id', $list_titles ) );
	if ( $list_ids ) {
		$contact->attachLists( $list_ids );
	}
	if ( $subscribe && 'pending' === $contact->status && method_exists( $contact, 'sendDoubleOptinEmail' ) ) {
		$contact->sendDoubleOptinEmail();
	}
	if ( ! empty( $lead['message'] ) && class_exists( '\\FluentCrm\\App\\Models\\SubscriberNote' ) ) {
		\FluentCrm\App\Models\SubscriberNote::create( array(
			'subscriber_id' => $contact->id,
			'type'          => 'note',
			'title'         => 'Website inquiry',
			'description'   => wp_kses_post( wpautop( esc_html( $lead['message'] ) ) ),
			'created_at'    => current_time( 'mysql' ),
		) );
	}
	return $contact;
}

function c21bs_crm_tag_id( $title ) {
	if ( ! class_exists( '\\FluentCrm\\App\\Models\\Tag' ) ) {
		return 0;
	}
	$slug = sanitize_title( $title );
	$tag  = \FluentCrm\App\Models\Tag::where( 'slug', $slug )->first();
	if ( ! $tag ) {
		$tag = \FluentCrm\App\Models\Tag::create( array( 'title' => $title, 'slug' => $slug ) );
	}
	return $tag ? (int) $tag->id : 0;
}

function c21bs_crm_list_id( $title ) {
	if ( ! class_exists( '\\FluentCrm\\App\\Models\\Lists' ) ) {
		return 0;
	}
	$slug = sanitize_title( $title );
	$list = \FluentCrm\App\Models\Lists::where( 'slug', $slug )->first();
	if ( ! $list ) {
		$list = \FluentCrm\App\Models\Lists::create( array( 'title' => $title, 'slug' => $slug ) );
	}
	return $list ? (int) $list->id : 0;
}

/* ---------------------------------------------------------------------------
 * Form definitions used by `wp c21 seed`.
 * ------------------------------------------------------------------------- */

function c21bs_ff_text( $i, $name, $label, $placeholder = '', $required = false, $type = 'text' ) {
	$rules = array( 'required' => array( 'value' => $required, 'message' => $label . ' is required' ) );
	if ( 'email' === $type ) {
		$rules['email'] = array( 'value' => true, 'message' => 'Please enter a valid email address' );
	}
	return array(
		'index'          => $i,
		'element'        => 'email' === $type ? 'input_email' : 'input_text',
		'attributes'     => array( 'type' => $type, 'name' => $name, 'value' => '', 'class' => '', 'placeholder' => $placeholder ),
		'settings'       => array(
			'container_class'    => '',
			'label'              => $label,
			'label_placement'    => '',
			'admin_field_label'  => $label,
			'help_message'       => '',
			'validation_rules'   => $rules,
			'conditional_logics' => array(),
		),
		'editor_options' => array( 'title' => 'email' === $type ? 'Email Address' : 'Simple Text', 'icon_class' => 'email' === $type ? 'ff-edit-email' : 'ff-edit-text', 'template' => 'inputText' ),
		'uniqElKey'      => 'el_' . $name,
	);
}

function c21bs_ff_textarea( $i, $name, $label, $placeholder = '' ) {
	return array(
		'index'          => $i,
		'element'        => 'textarea',
		'attributes'     => array( 'name' => $name, 'value' => '', 'id' => '', 'class' => '', 'placeholder' => $placeholder, 'rows' => 4, 'cols' => 2 ),
		'settings'       => array(
			'container_class'    => '',
			'label'              => $label,
			'admin_field_label'  => $label,
			'label_placement'    => '',
			'help_message'       => '',
			'validation_rules'   => array( 'required' => array( 'value' => false, 'message' => '' ) ),
			'conditional_logics' => array(),
		),
		'editor_options' => array( 'title' => 'Text Area', 'icon_class' => 'ff-edit-textarea', 'template' => 'inputTextarea' ),
		'uniqElKey'      => 'el_' . $name,
	);
}

function c21bs_ff_choice( $i, $element, $name, $label, $options, $required = false ) {
	$adv = array();
	foreach ( $options as $value => $text ) {
		$adv[] = array( 'label' => $text, 'value' => $value, 'calc_value' => '', 'image' => '' );
	}
	$is_select = 'select' === $element;
	return array(
		'index'          => $i,
		'element'        => $element,
		'attributes'     => $is_select
			? array( 'name' => $name, 'value' => '', 'id' => '', 'class' => '' )
			: array( 'type' => 'checkbox', 'name' => $name, 'value' => array() ),
		'settings'       => array(
			'container_class'    => '',
			'label'              => $label,
			'admin_field_label'  => $label,
			'label_placement'    => '',
			'help_message'       => '',
			'placeholder'        => $is_select ? '- Select -' : '',
			'advanced_options'   => $adv,
			'calc_value_status'  => false,
			'enable_image_input' => false,
			'layout_class'       => '',
			'validation_rules'   => array( 'required' => array( 'value' => $required, 'message' => 'Please choose at least one option' ) ),
			'conditional_logics' => array(),
		),
		'editor_options' => $is_select
			? array( 'title' => 'Dropdown', 'icon_class' => 'ff-edit-dropdown', 'element' => 'select', 'template' => 'select' )
			: array( 'title' => 'Check Box', 'icon_class' => 'ff-edit-checkbox-1', 'template' => 'inputCheckbox' ),
		'uniqElKey'      => 'el_' . $name,
	);
}

function c21bs_ff_hidden( $i, $name, $value ) {
	return array(
		'index'          => $i,
		'element'        => 'input_hidden',
		'attributes'     => array( 'type' => 'hidden', 'name' => $name, 'value' => $value ),
		'settings'       => array( 'admin_field_label' => $name ),
		'editor_options' => array( 'title' => 'Hidden Field', 'icon_class' => 'ff-edit-hidden-field', 'template' => 'inputHidden' ),
		'uniqElKey'      => 'el_' . $name,
	);
}

function c21bs_ff_submit( $text ) {
	return array(
		'uniqElKey'      => 'el_submit',
		'element'        => 'button',
		'attributes'     => array( 'type' => 'submit', 'class' => 'c21-btn' ),
		'settings'       => array(
			'align'            => 'left',
			'button_style'     => '',
			'container_class'  => '',
			'help_message'     => '',
			'background_color' => '',
			'button_size'      => 'md',
			'color'            => '',
			'button_ui'        => array( 'type' => 'default', 'text' => $text, 'img_url' => '' ),
		),
		'editor_options' => array( 'title' => 'Submit Button' ),
	);
}

function c21bs_form_definitions( $communities ) {
	$community_options = array();
	foreach ( $communities as $title ) {
		$community_options[ $title ] = $title;
	}
	$community_options['Not sure yet'] = 'Not sure yet';

	$lead = array(
		'fields'       => array(
			c21bs_ff_text( 1, 'full_name', 'Name', 'Your name', true ),
			c21bs_ff_text( 2, 'email', 'Email', 'you@example.com', true, 'email' ),
			c21bs_ff_text( 3, 'phone', 'Phone', 'Optional', false, 'tel' ),
			c21bs_ff_choice( 4, 'select', 'community', 'Area you are interested in', $community_options ),
			c21bs_ff_textarea( 5, 'message', 'How can we help?', 'Optional' ),
			c21bs_ff_choice( 6, 'input_checkbox', 'interests', 'I would like to:', array(
				'realtor'    => 'Talk with a local Century 21 Big Sky agent',
				'newsletter' => 'Get the Montana living newsletter and new listings by email',
			), true ),
			c21bs_ff_hidden( 7, 'source_url', '{embed_post.permalink}' ),
		),
		'submitButton' => c21bs_ff_submit( 'Send' ),
	);

	$agent = array(
		'fields'       => array(
			c21bs_ff_text( 1, 'full_name', 'Name', 'Your name', true ),
			c21bs_ff_text( 2, 'email', 'Email', 'you@example.com', true, 'email' ),
			c21bs_ff_text( 3, 'phone', 'Phone', 'Optional', false, 'tel' ),
			c21bs_ff_choice( 4, 'select', 'topic', 'I am interested in', array(
				'Buying'           => 'Buying',
				'Selling'          => 'Selling',
				'Buying & Selling' => 'Buying and selling',
				'General question' => 'A general question',
			) ),
			c21bs_ff_textarea( 5, 'message', 'Message', 'Tell me a little about what you are looking for' ),
			c21bs_ff_choice( 6, 'input_checkbox', 'interests', '', array(
				'newsletter' => 'Also send me the Montana living newsletter',
			) ),
			c21bs_ff_hidden( 7, 'agent_id', '{embed_post.ID}' ),
			c21bs_ff_hidden( 8, 'source_url', '{embed_post.permalink}' ),
		),
		'submitButton' => c21bs_ff_submit( 'Send Message' ),
	);

	$types  = array( 'Home in town', 'Home on acreage', 'Waterfront', 'Land', 'Farm or ranch', 'Cabin or recreational', 'Something else' );
	$times  = array( 'As soon as possible', 'In the next few months', 'Later this year', 'Just want to know what it is worth' );
	$seller = array(
		'fields'       => array(
			c21bs_ff_text( 1, 'full_name', 'Name', 'Your name', true ),
			c21bs_ff_text( 2, 'email', 'Email', 'you@example.com', true, 'email' ),
			c21bs_ff_text( 3, 'phone', 'Phone', 'Optional', false, 'tel' ),
			c21bs_ff_text( 4, 'property', 'Property address or nearest town', 'Street address, or the road and town', true ),
			c21bs_ff_choice( 5, 'select', 'property_type', 'What kind of property is it?', array_combine( $types, $types ) ),
			c21bs_ff_choice( 6, 'select', 'timing', 'When are you thinking of selling?', array_combine( $times, $times ) ),
			c21bs_ff_textarea( 7, 'message', 'Anything we should know?', 'Acreage, frontage, outbuildings, recent work, questions' ),
			c21bs_ff_hidden( 8, 'source_url', '{embed_post.permalink}' ),
		),
		'submitButton' => c21bs_ff_submit( 'Ask for a pricing opinion' ),
	);

	return array(
		'seller' => array(
			'title'   => 'Seller: Pricing Opinion',
			'fields'  => $seller,
			'message' => '<p>Thank you. A local agent will contact you to set up a time to see the property.</p>',
		),
		'lead'  => array(
			'title'   => 'Sitewide Contact (Realtor / Newsletter)',
			'fields'  => $lead,
			'message' => '<p>Thank you. We received your request and will be in touch soon.</p>',
		),
		'agent' => array(
			'title'   => 'Agent Contact (Routed)',
			'fields'  => $agent,
			'message' => '<p>Thank you. Your message is on its way and you will hear back soon.</p>',
		),
	);
}

/**
 * Create a Fluent Forms form from a definition. Returns the new form ID.
 */
function c21bs_create_fluent_form( $def ) {
	if ( ! class_exists( '\\FluentForm\\App\\Models\\Form' ) ) {
		return 0;
	}
	$form_id = \FluentForm\App\Models\Form::insertGetId( array(
		'title'       => $def['title'],
		'form_fields' => wp_json_encode( $def['fields'] ),
		'status'      => 'published',
		'has_payment' => 0,
		'type'        => 'form',
		'created_by'  => get_current_user_id(),
		'created_at'  => current_time( 'mysql' ),
		'updated_at'  => current_time( 'mysql' ),
	) );
	if ( ! $form_id ) {
		return 0;
	}

	$settings = \FluentForm\App\Models\Form::getFormsDefaultSettings( $form_id );
	$settings['confirmation']['redirectTo']           = 'samePage';
	$settings['confirmation']['messageToShow']        = $def['message'];
	$settings['confirmation']['samePageFormBehavior'] = 'hide_form';

	\FluentForm\App\Models\FormMeta::insert( array(
		'form_id'  => $form_id,
		'meta_key' => 'formSettings',
		'value'    => wp_json_encode( $settings ),
	) );
	return (int) $form_id;
}

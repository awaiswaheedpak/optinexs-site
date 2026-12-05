<?php
/**
 * Central settings: defaults from config.php, optional overrides from Settings > Optinexs.
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * All settings (config defaults merged with saved overrides).
 *
 * @return array<string,string>
 */
function ox_settings() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$defaults = require OX_CORE_DIR . 'config.php';
	$saved    = get_option( 'ox_settings', array() );
	$saved    = is_array( $saved ) ? array_filter( $saved, static fn( $v ) => '' !== trim( (string) $v ) ) : array();
	$cache    = array_merge( $defaults, $saved );
	return $cache;
}

/**
 * Reset the static cache (after saving settings).
 */
function ox_settings_flush() {
	// Static cache lives for one request; saving redirects, so nothing to do beyond clearing option cache.
	wp_cache_delete( 'ox_settings', 'options' );
}

/**
 * Raw setting value.
 *
 * @param string $key Setting key.
 * @return string
 */
function ox_setting( $key ) {
	$all = ox_settings();
	return isset( $all[ $key ] ) ? trim( (string) $all[ $key ] ) : '';
}

/**
 * Whether a value is a placeholder (starts with "[") or empty.
 *
 * @param string $value Value.
 * @return bool
 */
function ox_is_placeholder( $value ) {
	$value = trim( (string) $value );
	return '' === $value || str_starts_with( $value, '[' );
}

/**
 * A setting that is actually filled in, or '' when it is a placeholder.
 *
 * @param string $key Setting key.
 * @return string
 */
function ox_real( $key ) {
	$v = ox_setting( $key );
	return ox_is_placeholder( $v ) ? '' : $v;
}

/**
 * Show a placeholder label to administrators only (visitors see nothing).
 *
 * @param string $key Setting key.
 * @return string HTML.
 */
function ox_admin_placeholder( $key ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$v = ox_setting( $key );
	$label = '' === $v ? '[' . strtoupper( $key ) . ']' : $v;
	return '<span class="ox-ph" title="Placeholder: visible to administrators only. Set it under Settings, then Optinexs (or in config.php)." style="background:#FFF4CC;color:#5A4200;border:1px dashed #C9A227;border-radius:4px;padding:0 .35em;font-size:.85em;">' . esc_html( $label ) . '</span>';
}

/**
 * Settings fields shown in admin.
 *
 * @return array<string,array{label:string,help?:string}>
 */
function ox_settings_fields() {
	return array(
		'company_name'     => array( 'label' => 'Trading name' ),
		'legal_name'       => array( 'label' => 'Registered company name', 'help' => 'As shown at Companies House.' ),
		'company_number'   => array( 'label' => 'Company registration number' ),
		'ico_number'       => array( 'label' => 'ICO registration number' ),
		'vat_number'       => array( 'label' => 'VAT number' ),
		'address'          => array( 'label' => 'Business address', 'help' => 'Only if it is a real, public business address. Leave as a placeholder to keep it off the site.' ),
		'email'            => array( 'label' => 'Business email' ),
		'phone_display'    => array( 'label' => 'Phone (as displayed)', 'help' => 'e.g. +44 20 7946 0000' ),
		'phone_e164'       => array( 'label' => 'Phone (international, no spaces)', 'help' => 'e.g. +442079460000' ),
		'whatsapp_e164'    => array( 'label' => 'WhatsApp number (international, no spaces)', 'help' => 'Enables the WhatsApp button once set.' ),
		'support_hours'    => array( 'label' => 'Support hours', 'help' => 'e.g. Monday to Friday, 9am to 5.30pm UK time' ),
		'booking_url'      => array( 'label' => 'Booking link (optional)', 'help' => 'Calendly or Microsoft Bookings URL. Empty = consultation buttons go to the contact form.' ),
		'form_recipient'   => array( 'label' => 'Send enquiries to' ),
		'form_cc'          => array( 'label' => 'Also copy enquiries to (optional)' ),
		'linkedin_url'     => array( 'label' => 'LinkedIn URL' ),
		'facebook_url'     => array( 'label' => 'Facebook URL' ),
		'x_url'            => array( 'label' => 'X (Twitter) URL' ),
		'instagram_url'    => array( 'label' => 'Instagram URL' ),
		'legal_updated'    => array( 'label' => 'Legal pages last updated', 'help' => 'Date shown on the Privacy, Cookie and Terms pages, e.g. 1 January 2027.' ),
		'hosting_provider' => array( 'label' => 'Website hosting provider', 'help' => 'Named in the Privacy Policy.' ),
		'email_provider'   => array( 'label' => 'Email provider', 'help' => 'Named in the Privacy Policy.' ),
	);
}

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Optinexs settings', 'Optinexs', 'manage_options', 'optinexs', 'ox_render_settings_page' );
	}
);

add_action(
	'admin_post_ox_save_settings',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ox_save_settings' );
		$clean = array();
		foreach ( array_keys( ox_settings_fields() ) as $key ) {
			$raw = isset( $_POST['ox'][ $key ] ) ? wp_unslash( $_POST['ox'][ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( str_ends_with( $key, '_url' ) && ! ox_is_placeholder( $raw ) ) {
				$clean[ $key ] = esc_url_raw( $raw );
			} elseif ( in_array( $key, array( 'email', 'form_recipient', 'form_cc' ), true ) && ! ox_is_placeholder( $raw ) ) {
				$clean[ $key ] = sanitize_email( $raw );
			} else {
				$clean[ $key ] = sanitize_text_field( $raw );
			}
		}
		update_option( 'ox_settings', $clean, false );
		ox_settings_flush();
		wp_safe_redirect( admin_url( 'options-general.php?page=optinexs&saved=1' ) );
		exit;
	}
);

/**
 * Settings page.
 */
function ox_render_settings_page() {
	$defaults = require OX_CORE_DIR . 'config.php';
	$saved    = get_option( 'ox_settings', array() );
	echo '<div class="wrap"><h1>Optinexs settings</h1>';
	if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
	}
	echo '<p>These details appear across the site, in forms and in structured data. Leave a field empty to use the default from <code>config.php</code>. Values starting with <code>[</code> are placeholders: they are hidden from visitors.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'ox_save_settings' );
	echo '<input type="hidden" name="action" value="ox_save_settings"><table class="form-table" role="presentation">';
	foreach ( ox_settings_fields() as $key => $field ) {
		$value   = isset( $saved[ $key ] ) ? $saved[ $key ] : '';
		$default = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		$status  = ox_is_placeholder( ox_setting( $key ) ) ? '<span style="color:#996800;">Placeholder (hidden)</span>' : '<span style="color:#1F7A4D;">Live</span>';
		printf(
			'<tr><th scope="row"><label for="ox_%1$s">%2$s</label></th><td><input class="regular-text" type="text" id="ox_%1$s" name="ox[%1$s]" value="%3$s" placeholder="%4$s"> %5$s%6$s</td></tr>',
			esc_attr( $key ),
			esc_html( $field['label'] ),
			esc_attr( $value ),
			esc_attr( $default ),
			$status, // phpcs:ignore WordPress.Security.EscapeOutput
			isset( $field['help'] ) ? '<p class="description">' . esc_html( $field['help'] ) . '</p>' : ''
		);
	}
	echo '</table>';
	submit_button( 'Save settings' );
	echo '</form></div>';
}

/**
 * Admin notice listing placeholders still to fill in, and the indexing status.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'settings_page_optinexs', 'tools_page_optinexs-setup' ), true ) ) {
			return;
		}
		$missing = array();
		foreach ( ox_settings_fields() as $key => $field ) {
			if ( in_array( $key, array( 'booking_url', 'form_cc', 'vat_number', 'address', 'facebook_url', 'x_url', 'instagram_url' ), true ) ) {
				continue; // Optional.
			}
			if ( ox_is_placeholder( ox_setting( $key ) ) ) {
				$missing[] = $field['label'];
			}
		}
		if ( $missing ) {
			echo '<div class="notice notice-warning"><p><strong>Optinexs:</strong> still to fill in before launch: ' . esc_html( implode( ', ', $missing ) ) . '. <a href="' . esc_url( admin_url( 'options-general.php?page=optinexs' ) ) . '">Open settings</a></p></div>';
		}
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			echo '<div class="notice notice-info"><p><strong>Optinexs:</strong> search engines are currently discouraged (correct for staging). Untick it in Settings &gt; Reading when the site goes live.</p></div>';
		}
	}
);

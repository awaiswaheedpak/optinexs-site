<?php
/**
 * Enquiry form: rendering, validation, storage and email notification.
 *
 * Every valid submission is saved as a private "Enquiry" in WordPress first, then emailed.
 * So an enquiry is never lost even if email delivery is not configured yet.
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Services offered in the form's dropdown (slug => label).
 *
 * @return array<string,string>
 */
function ox_form_services() {
	return array(
		'consultation'        => 'Free IT consultation',
		'quote'               => 'Request a quote',
		'managed-it-support'  => 'Managed IT support',
		'microsoft-365'       => 'Microsoft 365 services',
		'm365-migration'      => 'Microsoft 365 migration',
		'google-workspace'    => 'Google Workspace to Microsoft 365 migration',
		'email-migration'     => 'Email migration, DNS, SPF/DKIM/DMARC',
		'cloud-azure'         => 'Cloud and Azure',
		'cybersecurity'       => 'Cybersecurity',
		'cyber-essentials'    => 'Cyber Essentials / Cyber Essentials Plus',
		'network'             => 'Network infrastructure',
		'backup'              => 'Backup and disaster recovery',
		'web-development'     => 'WordPress and web development',
		'other'               => 'Something else',
	);
}

/**
 * Register the private Enquiry post type.
 */
function ox_register_enquiry_post_type() {
	register_post_type(
		'ox_enquiry',
		array(
			'labels'              => array(
				'name'          => 'Enquiries',
				'singular_name' => 'Enquiry',
				'menu_name'     => 'Enquiries',
				'all_items'     => 'All enquiries',
				'edit_item'     => 'Enquiry',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 25,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'ox_register_enquiry_post_type' );

/**
 * Show submitted fields on the Enquiry edit screen.
 */
add_action(
	'add_meta_boxes_ox_enquiry',
	function () {
		add_meta_box(
			'ox_enquiry_details',
			'Enquiry details',
			function ( $post ) {
				$fields = get_post_meta( $post->ID, '_ox_fields', true );
				if ( ! is_array( $fields ) ) {
					echo '<p>No details stored.</p>';
					return;
				}
				echo '<table class="widefat striped"><tbody>';
				foreach ( $fields as $label => $value ) {
					echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
				$mail = get_post_meta( $post->ID, '_ox_mail_status', true );
				echo '<p><strong>Email notification:</strong> ' . esc_html( $mail ? $mail : 'unknown' ) . '</p>';
			},
			'ox_enquiry',
			'normal',
			'high'
		);
	}
);

add_filter(
	'manage_ox_enquiry_posts_columns',
	function ( $cols ) {
		return array(
			'cb'         => $cols['cb'],
			'title'      => 'From',
			'ox_service' => 'Service',
			'ox_mail'    => 'Email sent',
			'date'       => 'Received',
		);
	}
);
add_action(
	'manage_ox_enquiry_posts_custom_column',
	function ( $col, $id ) {
		if ( 'ox_service' === $col ) {
			echo esc_html( (string) get_post_meta( $id, '_ox_service', true ) );
		} elseif ( 'ox_mail' === $col ) {
			echo esc_html( (string) get_post_meta( $id, '_ox_mail_status', true ) );
		}
	},
	10,
	2
);

/**
 * Form shortcode.
 */
add_shortcode(
	'ox_enquiry_form',
	function ( $atts ) {
		$atts     = shortcode_atts( array( 'service' => '', 'heading' => '' ), $atts );
		$services = ox_form_services();
		$selected = isset( $_GET['service'] ) ? sanitize_key( wp_unslash( $_GET['service'] ) ) : sanitize_key( $atts['service'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$aliases  = array(
			'managed-it-support'                        => 'managed-it-support',
			'microsoft-365-services'                    => 'microsoft-365',
			'microsoft-365-migration'                   => 'm365-migration',
			'google-workspace-to-microsoft-365-migration' => 'google-workspace',
			'email-migration-services'                  => 'email-migration',
			'cloud-azure-solutions'                     => 'cloud-azure',
			'cyber-security-services'                   => 'cybersecurity',
			'cyber-essentials-certification'            => 'cyber-essentials',
			'network-infrastructure'                    => 'network',
			'backup-disaster-recovery'                  => 'backup',
			'wordpress-web-development'                 => 'web-development',
		);
		if ( isset( $aliases[ $selected ] ) ) {
			$selected = $aliases[ $selected ];
		}
		if ( ! isset( $services[ $selected ] ) ) {
			$selected = 'consultation';
		}

		$status  = isset( $_GET['ox_status'] ) ? sanitize_key( wp_unslash( $_GET['ox_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$notice  = '';
		$old     = array();
		$tkey    = isset( $_GET['ox_t'] ) ? sanitize_key( wp_unslash( $_GET['ox_t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $tkey ) {
			$old = get_transient( 'ox_form_' . $tkey );
			$old = is_array( $old ) ? $old : array();
		}
		if ( 'sent' === $status ) {
			$notice = '<div class="ox-alert ox-alert--ok" role="status" tabindex="-1">Thank you. Your enquiry has reached us and we will reply by email or phone as soon as we can.</div>';
		} elseif ( 'invalid' === $status ) {
			$errors = isset( $old['_errors'] ) ? (array) $old['_errors'] : array( 'Please check the form and try again.' );
			$notice = '<div class="ox-alert ox-alert--err" role="alert" tabindex="-1"><strong>Please check the following:</strong><ul style="margin:.5rem 0 0 1.1rem;padding:0">';
			foreach ( $errors as $e ) {
				$notice .= '<li>' . esc_html( $e ) . '</li>';
			}
			$notice .= '</ul></div>';
		} elseif ( 'error' === $status ) {
			$notice = '<div class="ox-alert ox-alert--err" role="alert" tabindex="-1">Sorry, something went wrong and your enquiry was not sent. Please try again'
				. ( ox_real( 'email' ) ? ', or email us at ' . do_shortcode( '[ox_email]' ) : '' ) . '.</div>';
		} elseif ( 'limit' === $status ) {
			$notice = '<div class="ox-alert ox-alert--err" role="alert" tabindex="-1">We have received several messages from you in a short time. Please wait a little before sending another'
				. ( ox_real( 'email' ) ? ', or email us at ' . do_shortcode( '[ox_email]' ) : '' ) . '.</div>';
		}
		if ( ! empty( $old['service'] ) && isset( $services[ $old['service'] ] ) ) {
			$selected = $old['service'];
		}
		$v = static function ( $k ) use ( $old ) {
			return isset( $old[ $k ] ) ? esc_attr( $old[ $k ] ) : '';
		};

		$privacy = get_privacy_policy_url();
		ob_start();
		?>
		<div class="ox-form-wrap">
			<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( 'sent' !== $status ) : ?>
			<form class="ox-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="ox_enquiry">
				<input type="hidden" name="ox_return" value="<?php echo esc_url( get_permalink() ); ?>">
				<input type="hidden" name="ox_ts" value="<?php echo esc_attr( (string) time() ); ?>">
				<?php wp_nonce_field( 'ox_enquiry', 'ox_nonce' ); ?>
				<div class="ox-hp" aria-hidden="true"><label for="ox_website">Leave this field empty</label><input type="text" id="ox_website" name="ox_website" tabindex="-1" autocomplete="off"></div>
				<div class="ox-form__row">
					<div><label for="ox_name">Your name<span class="ox-req" aria-hidden="true">*</span></label><input type="text" id="ox_name" name="ox_name" required autocomplete="name" value="<?php echo $v( 'name' ); // phpcs:ignore ?>"></div>
					<div><label for="ox_company">Company</label><input type="text" id="ox_company" name="ox_company" autocomplete="organization" value="<?php echo $v( 'company' ); // phpcs:ignore ?>"></div>
				</div>
				<div class="ox-form__row">
					<div><label for="ox_email">Email<span class="ox-req" aria-hidden="true">*</span></label><input type="email" id="ox_email" name="ox_email" required autocomplete="email" inputmode="email" value="<?php echo $v( 'email' ); // phpcs:ignore ?>"></div>
					<div><label for="ox_phone">Phone</label><input type="tel" id="ox_phone" name="ox_phone" autocomplete="tel" inputmode="tel" value="<?php echo $v( 'phone' ); // phpcs:ignore ?>"></div>
				</div>
				<div class="ox-form__row">
					<div>
						<label for="ox_service">What can we help with?</label>
						<select id="ox_service" name="ox_service">
							<?php foreach ( $services as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected, $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="ox_users">Number of users</label>
						<select id="ox_users" name="ox_users">
							<?php foreach ( array( '' => 'Select (optional)', '1-10' => '1 to 10', '11-25' => '11 to 25', '26-50' => '26 to 50', '51-100' => '51 to 100', '100+' => 'More than 100' ) as $k => $l ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $v( 'users' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div>
					<label for="ox_message">How can we help?<span class="ox-req" aria-hidden="true">*</span></label>
					<textarea id="ox_message" name="ox_message" required rows="6" aria-describedby="ox_message_hint"><?php echo isset( $old['message'] ) ? esc_textarea( $old['message'] ) : ''; ?></textarea>
					<p class="ox-hint" id="ox_message_hint">A few lines is plenty: what you use today, what is going wrong or what you want to change.</p>
				</div>
				<div class="ox-form__consent">
					<input type="checkbox" id="ox_consent" name="ox_consent" value="1" required>
					<label for="ox_consent">I agree that Optinexs can use these details to reply to my enquiry. See our <a href="<?php echo esc_url( $privacy ? $privacy : home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a>.<span class="ox-req" aria-hidden="true">*</span></label>
				</div>
				<p class="ox-hint" style="margin:0"><span aria-hidden="true">*</span> Required field</p>
				<button type="submit">Send enquiry</button>
			</form>
			<?php endif; ?>
		</div>
		<?php
		return trim( ob_get_clean() );
	}
);

/**
 * Handle submissions (logged-in and visitors).
 */
function ox_handle_enquiry() {
	$return = isset( $_POST['ox_return'] ) ? esc_url_raw( wp_unslash( $_POST['ox_return'] ) ) : home_url( '/contact-us/' );
	$return = wp_validate_redirect( $return, home_url( '/contact-us/' ) );
	$back   = static function ( $status, $data = array() ) use ( $return ) {
		$args = array( 'ox_status' => $status );
		if ( $data ) {
			$key = wp_generate_password( 12, false );
			set_transient( 'ox_form_' . strtolower( $key ), $data, 15 * MINUTE_IN_SECONDS );
			$args['ox_t'] = strtolower( $key );
		}
		wp_safe_redirect( add_query_arg( $args, $return ) . '#enquiry' );
		exit;
	};

	// Spam traps: honeypot, minimum fill time of 3 seconds and a rate limit.
	// No nonce check: this is a public form that only creates a private enquiry, and a nonce
	// rendered for a different session (e.g. a page opened before logging in) wrongly blocked
	// genuine submissions from logged-in users.
	if ( ! empty( $_POST['ox_website'] ) ) {
		$back( 'sent' ); // Quietly ignore bots.
	}
	$ts = isset( $_POST['ox_ts'] ) ? (int) $_POST['ox_ts'] : 0;
	if ( ! $ts || ( time() - $ts ) < 3 ) {
		$back( 'sent' );
	}

	// Simple rate limit: 5 submissions per hour per IP (IP stored only as a hash).
	$ip_hash = wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	$count   = (int) get_transient( 'ox_rl_' . $ip_hash );
	if ( $count >= 5 ) {
		$back( 'limit' );
	}

	$services = ox_form_services();
	$data     = array(
		'name'    => isset( $_POST['ox_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ox_name'] ) ) : '',
		'company' => isset( $_POST['ox_company'] ) ? sanitize_text_field( wp_unslash( $_POST['ox_company'] ) ) : '',
		'email'   => isset( $_POST['ox_email'] ) ? sanitize_email( wp_unslash( $_POST['ox_email'] ) ) : '',
		'phone'   => isset( $_POST['ox_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['ox_phone'] ) ) : '',
		'service' => isset( $_POST['ox_service'] ) ? sanitize_key( wp_unslash( $_POST['ox_service'] ) ) : 'consultation',
		'users'   => isset( $_POST['ox_users'] ) ? sanitize_text_field( wp_unslash( $_POST['ox_users'] ) ) : '',
		'message' => isset( $_POST['ox_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ox_message'] ) ) : '',
	);
	$consent = ! empty( $_POST['ox_consent'] );

	$errors = array();
	if ( strlen( $data['name'] ) < 2 ) {
		$errors[] = 'Enter your name.';
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors[] = 'Enter a valid email address.';
	}
	if ( $data['phone'] && ! preg_match( '/^[0-9 +()\-]{7,20}$/', $data['phone'] ) ) {
		$errors[] = 'Enter a valid phone number, or leave it blank.';
	}
	if ( strlen( $data['message'] ) < 10 ) {
		$errors[] = 'Tell us a little about what you need (at least 10 characters).';
	}
	if ( strlen( $data['message'] ) > 5000 ) {
		$errors[] = 'Please keep your message under 5,000 characters.';
	}
	if ( ! isset( $services[ $data['service'] ] ) ) {
		$data['service'] = 'other';
	}
	if ( ! $consent ) {
		$errors[] = 'Tick the box to confirm we can use your details to reply.';
	}
	if ( $errors ) {
		$data['_errors'] = $errors;
		$back( 'invalid', $data );
	}

	set_transient( 'ox_rl_' . $ip_hash, $count + 1, HOUR_IN_SECONDS );

	$fields = array(
		'Name'            => $data['name'],
		'Company'         => $data['company'],
		'Email'           => $data['email'],
		'Phone'           => $data['phone'],
		'Service'         => $services[ $data['service'] ],
		'Users'           => $data['users'],
		'Message'         => $data['message'],
		'Page'            => $return,
		'Consent'         => 'Yes, ' . wp_date( 'j F Y H:i' ),
	);

	$id = wp_insert_post(
		array(
			'post_type'   => 'ox_enquiry',
			'post_status' => 'private',
			'post_title'  => $data['name'] . ( $data['company'] ? ' (' . $data['company'] . ')' : '' ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		$back( 'error' );
	}
	update_post_meta( $id, '_ox_fields', $fields );
	update_post_meta( $id, '_ox_service', $services[ $data['service'] ] );

	$to = ox_real( 'form_recipient' ) ? ox_real( 'form_recipient' ) : ox_real( 'email' );
	$sent = false;
	if ( $to && is_email( $to ) ) {
		$body = "New enquiry from the website\n\n";
		foreach ( $fields as $label => $value ) {
			$body .= $label . ': ' . ( '' === $value ? '-' : $value ) . "\n";
		}
		$body   .= "\nView in WordPress: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n";
		$headers = array( 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' );
		if ( ox_real( 'form_cc' ) && is_email( ox_real( 'form_cc' ) ) ) {
			$headers[] = 'Cc: ' . ox_real( 'form_cc' );
		}
		$sent = wp_mail( $to, '[Website enquiry] ' . $services[ $data['service'] ] . ' - ' . $data['name'], $body, $headers );
	}
	update_post_meta( $id, '_ox_mail_status', $sent ? 'Sent to ' . $to : 'Not sent (check email settings); saved here' );

	$back( 'sent' );
}
add_action( 'admin_post_ox_enquiry', 'ox_handle_enquiry' );
add_action( 'admin_post_nopriv_ox_enquiry', 'ox_handle_enquiry' );

/**
 * Keep enquiry pages out of caches and search.
 */
add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['ox_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			nocache_headers();
		}
	}
);

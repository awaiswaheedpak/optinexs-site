<?php
/**
 * Shortcodes that print contact details and shared components.
 * Contact details are never hardcoded in pages: they always come from ox_settings().
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Consultation link: booking URL when configured, otherwise the contact form.
 *
 * @param string $service Optional service slug to preselect in the form.
 * @return string URL.
 */
function ox_consult_url( $service = '' ) {
	$booking = ox_real( 'booking_url' );
	if ( $booking ) {
		return $booking;
	}
	$url = home_url( '/contact-us/' );
	if ( $service ) {
		$url = add_query_arg( 'service', rawurlencode( $service ), $url );
	}
	return $url . '#enquiry';
}

/**
 * WhatsApp link or ''.
 *
 * @param string $text Prefilled message.
 * @return string
 */
function ox_whatsapp_url( $text = '' ) {
	$n = preg_replace( '/[^0-9]/', '', ox_real( 'whatsapp_e164' ) );
	if ( ! $n ) {
		return '';
	}
	$text = $text ? $text : 'Hello Optinexs, I would like to ask about your IT services.';
	return 'https://wa.me/' . $n . '?text=' . rawurlencode( $text );
}

/**
 * Icon span used in contact components.
 *
 * @param string $name Icon name from icons.css.
 * @return string
 */
function ox_icon( $name ) {
	return '<span class="ox-ci ox-i-' . esc_attr( $name ) . '" aria-hidden="true"></span>';
}

add_shortcode(
	'ox_email',
	function () {
		$e = ox_real( 'email' );
		return $e ? '<a href="mailto:' . esc_attr( antispambot( $e ) ) . '">' . esc_html( antispambot( $e ) ) . '</a>' : ox_admin_placeholder( 'email' );
	}
);

add_shortcode(
	'ox_phone',
	function () {
		$d = ox_real( 'phone_display' );
		$t = ox_real( 'phone_e164' );
		return ( $d && $t ) ? '<a href="tel:' . esc_attr( $t ) . '">' . esc_html( $d ) . '</a>' : ox_admin_placeholder( 'phone_display' );
	}
);

add_shortcode(
	'ox_setting',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'key' => '' ), $atts );
		$v    = ox_real( sanitize_key( $atts['key'] ) );
		return $v ? esc_html( $v ) : ox_admin_placeholder( sanitize_key( $atts['key'] ) );
	}
);

add_shortcode(
	'ox_consult_url',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'service' => '' ), $atts );
		return esc_url( ox_consult_url( sanitize_title( $atts['service'] ) ) );
	}
);

/**
 * Vertical contact list (footer, contact page).
 */
add_shortcode(
	'ox_contact_list',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'hours' => 'yes' ), $atts );
		$items = array();
		if ( ox_real( 'email' ) ) {
			$items[] = '<li>' . ox_icon( 'mail' ) . '<span>' . do_shortcode( '[ox_email]' ) . '<small>Email</small></span></li>';
		}
		if ( ox_real( 'phone_display' ) && ox_real( 'phone_e164' ) ) {
			$items[] = '<li>' . ox_icon( 'support' ) . '<span>' . do_shortcode( '[ox_phone]' ) . '<small>Phone</small></span></li>';
		}
		$wa = ox_whatsapp_url();
		if ( $wa ) {
			$items[] = '<li>' . ox_icon( 'chat' ) . '<span><a href="' . esc_url( $wa ) . '" rel="noopener" target="_blank">Message us on WhatsApp</a><small>WhatsApp</small></span></li>';
		} elseif ( current_user_can( 'manage_options' ) ) {
			$items[] = '<li>' . ox_icon( 'chat' ) . '<span>' . ox_admin_placeholder( 'whatsapp_e164' ) . '</span></li>';
		}
		if ( 'yes' === $atts['hours'] ) {
			$h = ox_real( 'support_hours' );
			if ( $h ) {
				$items[] = '<li>' . ox_icon( 'clock' ) . '<span>' . esc_html( $h ) . '<small>Support hours</small></span></li>';
			} elseif ( current_user_can( 'manage_options' ) ) {
				$items[] = '<li>' . ox_icon( 'clock' ) . '<span>' . ox_admin_placeholder( 'support_hours' ) . '</span></li>';
			}
		}
		$addr = ox_real( 'address' );
		$items[] = '<li>' . ox_icon( 'building' ) . '<span>' . ( $addr ? esc_html( $addr ) : 'Remote IT services across the ' . esc_html( ox_setting( 'service_area' ) ) ) . '<small>' . ( $addr ? 'Address' : 'Where we work' ) . '</small></span></li>';
		return '<ul class="ox-contact-list">' . implode( '', $items ) . '</ul>';
	}
);

/**
 * Horizontal quick-contact pills (heroes, CTA bands).
 */
add_shortcode(
	'ox_quick_contact',
	function () {
		$out = array();
		if ( ox_real( 'phone_display' ) && ox_real( 'phone_e164' ) ) {
			$out[] = '<a href="tel:' . esc_attr( ox_real( 'phone_e164' ) ) . '">' . ox_icon( 'support' ) . 'Call ' . esc_html( ox_real( 'phone_display' ) ) . '</a>';
		}
		if ( ox_real( 'email' ) ) {
			$e     = antispambot( ox_real( 'email' ) );
			$out[] = '<a href="mailto:' . esc_attr( $e ) . '">' . ox_icon( 'mail' ) . 'Email us</a>';
		}
		$wa = ox_whatsapp_url();
		if ( $wa ) {
			$out[] = '<a href="' . esc_url( $wa ) . '" rel="noopener" target="_blank">' . ox_icon( 'chat' ) . 'WhatsApp</a>';
		}
		return $out ? '<div class="ox-quick-contact">' . implode( '', $out ) . '</div>' : '';
	}
);

add_shortcode(
	'ox_social',
	function () {
		$map = array(
			'linkedin_url'  => 'LinkedIn',
			'facebook_url'  => 'Facebook',
			'x_url'         => 'X',
			'instagram_url' => 'Instagram',
		);
		$out = array();
		foreach ( $map as $key => $label ) {
			$url = ox_real( $key );
			if ( $url ) {
				$out[] = '<li><a href="' . esc_url( $url ) . '" rel="noopener me" target="_blank">' . esc_html( $label ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a></li>';
			}
		}
		if ( ! $out ) {
			return current_user_can( 'manage_options' ) ? '<p>' . ox_admin_placeholder( 'linkedin_url' ) . '</p>' : '';
		}
		return '<ul class="ox-social" aria-label="Social profiles">' . implode( '', $out ) . '</ul>';
	}
);

add_shortcode(
	'ox_legal_line',
	function () {
		$parts = array( '&copy; ' . '2023' . ' ' . esc_html( ox_real( 'legal_name' ) ? ox_real( 'legal_name' ) : ox_setting( 'company_name' ) ) );
		if ( ox_real( 'company_number' ) ) {
			$parts[] = 'Registered in England and Wales, company number ' . esc_html( ox_real( 'company_number' ) );
		} elseif ( current_user_can( 'manage_options' ) ) {
			$parts[] = ox_admin_placeholder( 'company_number' );
		}
		if ( ox_real( 'vat_number' ) ) {
			$parts[] = 'VAT ' . esc_html( ox_real( 'vat_number' ) );
		}
		return '<p class="ox-footer__legal">' . implode( ' &middot; ', $parts ) . '</p>';
	}
);

/**
 * "Last updated" line for legal pages: printed only once a date has been set.
 */
add_shortcode(
	'ox_last_updated',
	function () {
		$d = ox_real( 'legal_updated' );
		if ( $d ) {
			return '<p class="ox-muted ox-small">Last updated: ' . esc_html( $d ) . '</p>';
		}
		return current_user_can( 'manage_options' ) ? '<p>Last updated: ' . ox_admin_placeholder( 'legal_updated' ) . '</p>' : '';
	}
);

/**
 * Company identification sentence for legal pages (only real values are printed).
 */
add_shortcode(
	'ox_company_details',
	function () {
		$bits = array();
		if ( ox_real( 'legal_name' ) ) {
			$bits[] = esc_html( ox_real( 'legal_name' ) ) . ' trades as ' . esc_html( ox_setting( 'company_name' ) ) . '.';
		}
		if ( ox_real( 'company_number' ) ) {
			$bits[] = 'Registered in England and Wales, company number ' . esc_html( ox_real( 'company_number' ) ) . '.';
		}
		if ( ox_real( 'address' ) ) {
			$bits[] = 'Address: ' . esc_html( ox_real( 'address' ) ) . '.';
		}
		if ( ox_real( 'ico_number' ) ) {
			$bits[] = 'ICO registration number: ' . esc_html( ox_real( 'ico_number' ) ) . '.';
		}
		if ( ! $bits ) {
			return current_user_can( 'manage_options' ) ? '<p>' . ox_admin_placeholder( 'legal_name' ) . ' ' . ox_admin_placeholder( 'company_number' ) . ' ' . ox_admin_placeholder( 'ico_number' ) . '</p>' : '';
		}
		return '<p>' . implode( ' ', $bits ) . '</p>';
	}
);

/**
 * Text visible only to logged-in administrators (for editorial notes and placeholders inside content).
 */
add_shortcode(
	'ox_admin_note',
	function ( $atts, $content = '' ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return '';
		}
		return '<div class="ox-placeholder" role="note"><strong>Editor note (only visible to logged-in editors):</strong> ' . wp_kses_post( $content ) . '</div>';
	}
);

/**
 * Breadcrumb trail (HTML). Schema is printed separately in seo.php.
 */
function ox_breadcrumb_items() {
	$items = array( array( 'name' => 'Home', 'url' => home_url( '/' ) ) );
	if ( is_front_page() ) {
		return array();
	}
	if ( is_home() ) {
		$items[] = array( 'name' => 'Blog and Resources', 'url' => '' );
	} elseif ( is_singular( 'post' ) ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog ) {
			$items[] = array( 'name' => 'Blog and Resources', 'url' => get_permalink( $blog ) );
		}
		$items[] = array( 'name' => get_the_title(), 'url' => '' );
	} elseif ( is_page() ) {
		$post      = get_queried_object();
		$ancestors = array_reverse( get_post_ancestors( $post ) );
		$section   = get_post_meta( $post->ID, '_ox_section', true );
		if ( 'services' === $section ) {
			$items[] = array( 'name' => 'Services', 'url' => home_url( '/#services' ) );
		}
		foreach ( $ancestors as $a ) {
			$items[] = array( 'name' => get_the_title( $a ), 'url' => get_permalink( $a ) );
		}
		$crumb   = get_post_meta( $post->ID, '_ox_crumb', true );
		$items[] = array( 'name' => $crumb ? $crumb : get_the_title( $post ), 'url' => '' );
	} elseif ( is_category() || is_tag() ) {
		$items[] = array( 'name' => single_term_title( '', false ), 'url' => '' );
	} elseif ( is_search() ) {
		$items[] = array( 'name' => 'Search results', 'url' => '' );
	} else {
		return array();
	}
	return $items;
}

add_shortcode(
	'ox_breadcrumbs',
	function () {
		$items = ox_breadcrumb_items();
		if ( ! $items ) {
			return '';
		}
		$li = array();
		foreach ( $items as $i ) {
			$li[] = $i['url'] ? '<li><a href="' . esc_url( $i['url'] ) . '">' . esc_html( $i['name'] ) . '</a></li>' : '<li aria-current="page">' . esc_html( $i['name'] ) . '</li>';
		}
		return '<nav class="ox-breadcrumbs" aria-label="Breadcrumb"><ol>' . implode( '', $li ) . '</ol></nav>';
	}
);

/**
 * Closing call-to-action band, reused on every service page, post and the blog.
 */
add_shortcode(
	'ox_cta_band',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'   => 'Talk to an engineer about your IT',
				'text'    => 'Book a free, no-obligation consultation. Tell us what is working, what is not and what you want to change, and we will suggest a practical next step.',
				'service' => '',
			),
			$atts
		);
		ob_start();
		?>
		<div class="wp-block-group alignfull ox-cta-band has-global-padding is-layout-constrained">
			<div class="wp-block-columns alignwide ox-cta-band__inner is-layout-flex">
				<div class="wp-block-column" style="flex-basis:62%">
					<p class="ox-eyebrow">Free IT consultation</p>
					<h2 class="wp-block-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
					<p><?php echo esc_html( $atts['text'] ); ?></p>
				</div>
				<div class="wp-block-column">
					<div class="wp-block-buttons is-layout-flex">
						<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( ox_consult_url( $atts['service'] ) ); ?>">Book a free IT consultation</a></div>
						<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/contact-us/?service=quote#enquiry' ) ); ?>">Request a quote</a></div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return trim( ob_get_clean() );
	}
);

/**
 * Floating WhatsApp button: only printed when a real number is configured.
 */
add_action(
	'wp_footer',
	function () {
		$wa = ox_whatsapp_url();
		if ( ! $wa ) {
			return;
		}
		echo '<a class="ox-wa-float" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . ox_icon( 'chat' ) . '<span class="ox-wa-label">WhatsApp us</span><span class="screen-reader-text"> (opens WhatsApp)</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/**
 * Rewrite consultation links in content when a booking URL is configured.
 * Pages link to /contact-us/...#enquiry; with a booking URL those become the booking link.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( 'core/button' !== $block['blockName'] || ! ox_real( 'booking_url' ) ) {
			return $html;
		}
		if ( str_contains( $html, 'Book a free' ) ) {
			$html = preg_replace( '#href="[^"]*/contact-us/[^"]*"#', 'href="' . esc_url( ox_real( 'booking_url' ) ) . '"', $html );
		}
		return $html;
	},
	10,
	2
);

/**
 * [ox_tech_logos] Row of technology/vendor logos we support.
 * Logos are the owners' trademarks; the caption makes clear they show supported
 * technologies, not a partnership or certification.
 */
add_shortcode(
	'ox_tech_logos',
	function () {
		$logos = array(
			'watchguard' => array( 'WatchGuard', 236, 68 ),
			'aws'        => array( 'Amazon Web Services (AWS)', 142, 85 ),
			'microsoft'  => array( 'Microsoft', 186, 41 ),
			'google'     => array( 'Google', 189, 62 ),
			'draytek'    => array( 'DrayTek', 186, 45 ),
			'cisco'      => array( 'Cisco', 170, 90 ),
			'cyber-essentials-plus' => array( 'Cyber Essentials Plus', 167, 72 ),
		);
		$base = plugins_url( 'assets/images/tech/', OX_CORE_FILE );
		$out  = '<ul class="ox-tech-logos" role="list">';
		foreach ( $logos as $slug => $l ) {
			$out .= '<li class="ox-tech-logos__' . esc_attr( $slug ) . '"><img src="' . esc_url( $base . $slug . '.webp' ) . '" alt="' . esc_attr( $l[0] ) . '" width="' . (int) $l[1] . '" height="' . (int) $l[2] . '" loading="lazy" decoding="async"></li>';
		}
		$out .= '</ul>';
		return $out;
	}
);

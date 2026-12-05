<?php
/**
 * OPTINEXS CENTRAL CONFIGURATION
 * ------------------------------------------------------------------
 * Every contact detail and company fact used on the website comes from here.
 * Change a value once and it updates in the header, footer, contact page,
 * forms, structured data (schema) and floating WhatsApp button.
 *
 * You can also override any value without editing code:
 * WordPress admin > Settings > Optinexs. Values saved there take priority.
 *
 * Any value that starts with "[" is treated as a PLACEHOLDER (not yet supplied).
 * Placeholders are hidden from visitors and shown only to logged-in
 * administrators, so nothing unfinished appears on the public site.
 *
 * Source notes: phone is taken from the existing optinexs.com contact page; the public
 * email was changed to info@optinexs.co.uk at the owner's request (5 December 2026).
 * Original note: email and phone were taken from the existing optinexs.com
 * contact page (December 2026). Everything else is a placeholder to confirm.
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

return array(
	// Company.
	'company_name'     => 'Optinexs Solutions',
	'legal_name'       => '[REGISTERED_COMPANY_NAME e.g. Optinexs Solutions Ltd]',
	'company_number'   => '[COMPANY_REGISTRATION_NUMBER]',
	'ico_number'       => '[ICO_REGISTRATION_NUMBER]',
	'vat_number'       => '[VAT_NUMBER_IF_APPLICABLE]',
	'address'          => '[BUSINESS_ADDRESS_IF_APPLICABLE]',
	'service_area'     => 'United Kingdom',
	'tagline'          => 'IT Services & Software',
	'legal_updated'    => '[LEGAL_PAGES_LAST_UPDATED e.g. 1 January 2027]',

	// Contact.
	'email'            => 'info@optinexs.co.uk',
	'phone_display'    => '+44 7348 572076',
	'phone_e164'       => '+447348572076',
	'whatsapp_e164'    => '[WHATSAPP_NUMBER e.g. +447700900000]',
	'support_hours'    => '[SUPPORT_HOURS e.g. Monday to Friday, 9am to 5.30pm UK time]',
	'booking_url'      => '',  // Optional: a Calendly/Microsoft Bookings link. Empty = use the contact form.

	// Enquiry form.
	'form_recipient'   => 'website@optinexs.co.uk', // Where new enquiries are emailed.
	'form_cc'          => '',

	// Social profiles (leave as placeholders until the profiles exist).
	'linkedin_url'     => '[LINKEDIN_COMPANY_URL]',
	'facebook_url'     => '[FACEBOOK_URL]',
	'x_url'            => '[X_TWITTER_URL]',
	'instagram_url'    => '[INSTAGRAM_URL]',

	// Hosting / processors named in the Privacy Policy.
	'hosting_provider' => '[HOSTING_PROVIDER e.g. Hostinger International Ltd]',
	'email_provider'   => '[EMAIL_PROVIDER e.g. Microsoft 365]',
);

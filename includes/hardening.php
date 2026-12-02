<?php
/**
 * Light security hardening appropriate for a brochure site.
 * (The old optinexs.com install was compromised; these settings reduce common attack paths.)
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

// XML-RPC is not needed by this site and is a common brute-force target.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		$headers['X-Content-Type-Options'] = 'nosniff';
		$headers['Referrer-Policy']        = 'strict-origin-when-cross-origin';
		$headers['X-Frame-Options']        = 'SAMEORIGIN';
		$headers['Permissions-Policy']     = 'camera=(), microphone=(), geolocation=()';
		return $headers;
	}
);

// Stop user enumeration through ?author=N and the public users REST endpoint.
add_action(
	'template_redirect',
	function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Comments are not used on this site: close them everywhere and hide the UI.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit-comments.php' );
	}
);
add_action(
	'init',
	function () {
		remove_post_type_support( 'post', 'comments' );
		remove_post_type_support( 'page', 'comments' );
	},
	100
);

// Generic login error message (does not reveal whether a username exists).
add_filter( 'login_errors', static fn() => 'The login details were not recognised.' );

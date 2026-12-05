<?php
/**
 * Optinexs theme setup.
 *
 * @package Optinexs
 */

defined( 'ABSPATH' ) || exit;

define( 'OPTINEXS_THEME_VERSION', '1.0.0' );

/**
 * Theme supports.
 */
add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
		add_editor_style( array( 'assets/css/theme.css', 'assets/css/icons.css' ) );
	}
);

/**
 * Front-end styles. Versioned by file modification time so caches refresh after edits.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'optinexs-icons', $uri . '/assets/css/icons.css', array(), (string) filemtime( $dir . '/assets/css/icons.css' ) );
		wp_enqueue_style( 'optinexs', $uri . '/assets/css/theme.css', array( 'optinexs-icons' ), (string) filemtime( $dir . '/assets/css/theme.css' ) );
	}
);

/**
 * Preload the two variable fonts used above the fold.
 */
add_action(
	'wp_head',
	function () {
		$uri = get_template_directory_uri() . '/assets/fonts/';
		foreach ( array( 'manrope-latin-var.woff2', 'inter-latin-var.woff2' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $uri . $font ) );
		}
	},
	1
);

/**
 * Button style used on dark backgrounds (header CTA).
 */
add_action(
	'init',
	function () {
		register_block_style(
			'core/button',
			array(
				'name'  => 'ox-accent',
				'label' => __( 'Bright accent', 'optinexs' ),
			)
		);
	}
);

/**
 * On activation, add the bundled Optinexs logo to the Media Library and set it as the site logo,
 * unless a logo has already been chosen. Also set a site icon from the bundled icon.
 */
function optinexs_install_brand_assets() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$assets = array(
		'custom_logo' => array( 'file' => 'optinexs-logo.webp', 'title' => 'Optinexs Solutions logo', 'alt' => 'Optinexs Solutions' ),
		'site_icon'   => array( 'file' => 'optinexs-icon.png', 'title' => 'Optinexs site icon', 'alt' => '' ),
	);

	foreach ( $assets as $key => $asset ) {
		$current = 'custom_logo' === $key ? get_theme_mod( 'custom_logo' ) : get_option( 'site_icon' );
		if ( $current && get_post( $current ) ) {
			continue;
		}
		$source = get_template_directory() . '/assets/images/' . $asset['file'];
		if ( ! file_exists( $source ) ) {
			continue;
		}
		$upload = wp_upload_bits( $asset['file'], null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! empty( $upload['error'] ) ) {
			continue;
		}
		$type = wp_check_filetype( $upload['file'] );
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => $type['type'],
				'post_title'     => $asset['title'],
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $asset['alt'] );
		if ( 'custom_logo' === $key ) {
			set_theme_mod( 'custom_logo', $id );
		} else {
			update_option( 'site_icon', $id );
		}
	}
}
add_action( 'after_switch_theme', 'optinexs_install_brand_assets' );

/*
 * Fallback for hosts that activate the theme without firing after_switch_theme
 * (e.g. panel or CLI activation): install the brand assets once, on the first request.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'optinexs_brand_assets_done' ) ) {
			return;
		}
		update_option( 'optinexs_brand_assets_done', 1, false );
		optinexs_install_brand_assets();
	},
	100
);

/**
 * Give the site logo descriptive alt text everywhere it is printed.
 */
add_filter(
	'get_custom_logo_image_attributes',
	function ( $attr ) {
		$attr['alt'] = get_bloginfo( 'name', 'display' );
		$attr['fetchpriority'] = 'high';
		$attr['decoding'] = 'async';
		unset( $attr['loading'] );
		return $attr;
	}
);

/**
 * Small front-end clean-up: no emoji scripts, no generator tag.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );

/**
 * Site-wide content width. Page content saved in the database uses 1200px constrained
 * groups; widen them at render time so every page matches without re-importing content.
 */
add_filter(
	'render_block_data',
	function ( $block ) {
		$is_footer = isset( $block['attrs']['className'] ) && false !== strpos( $block['attrs']['className'], 'ox-footer' );
		if ( ! $is_footer && isset( $block['attrs']['layout']['contentSize'] ) && '1200px' === $block['attrs']['layout']['contentSize'] ) { // Footer keeps the compact 1200px layout.
			$block['attrs']['layout']['contentSize'] = '1680px';
		}
		// Grids were tuned for 1200px; scale their minimum column width by the same
		// factor (1680 / 1200 = 1.4) so they keep their column counts (e.g. 3x3 services).
		if ( isset( $block['attrs']['layout']['type'], $block['attrs']['layout']['minimumColumnWidth'] )
			&& 'grid' === $block['attrs']['layout']['type']
			&& preg_match( '/^([0-9.]+)rem$/', $block['attrs']['layout']['minimumColumnWidth'], $m ) ) {
			$block['attrs']['layout']['minimumColumnWidth'] = ceil( (float) $m[1] * 1.4 ) . 'rem';
		}
		return $block;
	}
);

/**
 * Pages must not be cached by browsers for a week (the host's .htaccess sets
 * "ExpiresDefault 1 week", which also hits HTML). Ask browsers to revalidate
 * HTML on each visit; static assets keep their long, version-busted caches.
 */
add_action(
	'send_headers',
	function () {
		if ( is_admin() || headers_sent() ) {
			return;
		}
		header_remove( 'Expires' );
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0', true );
	}
);

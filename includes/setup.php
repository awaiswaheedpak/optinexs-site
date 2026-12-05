<?php
/**
 * Content installer: creates the site's pages and starter articles from /content,
 * sets the front page, blog page, privacy page, permalinks and UK locale settings.
 *
 * It never overwrites a page that already exists (matched by slug), so it is safe to run again.
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read a content file: first line is <!-- ox:meta {json} -->, the rest is block markup.
 *
 * @param string $file Path.
 * @return array{meta:array,content:string}|null
 */
function ox_read_content_file( $file ) {
	$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $raw || ! preg_match( '/^<!-- ox:meta (\{.*?\}) -->\s*/s', $raw, $m ) ) {
		return null;
	}
	$meta = json_decode( $m[1], true );
	if ( ! is_array( $meta ) ) {
		return null;
	}
	return array(
		'meta'    => $meta,
		'content' => trim( substr( $raw, strlen( $m[0] ) ) ),
	);
}

/**
 * Install pages and posts. Returns a log of what happened.
 *
 * @return string[]
 */
function ox_install_content() {
	$log   = array();
	$ids   = array();
	$files = glob( OX_CORE_DIR . 'content/pages/*.html' );
	sort( $files );

	foreach ( $files as $file ) {
		$item = ox_read_content_file( $file );
		if ( ! $item ) {
			$log[] = 'Skipped unreadable file ' . basename( $file );
			continue;
		}
		$meta     = $item['meta'];
		$slug     = $meta['slug'];
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		// WordPress creates an unpublished "Privacy Policy" draft on install; replace that one draft only.
		if ( $existing && 'draft' === $existing->post_status && (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $existing->ID && 'privacy-policy' === $slug ) {
			wp_delete_post( $existing->ID, true );
			$existing = null;
			$log[]    = 'Replaced the default WordPress privacy policy draft';
		}
		if ( $existing ) {
			$ids[ $slug ] = $existing->ID;
			$log[]        = 'Kept existing page: ' . $meta['title'];
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $meta['title'],
					'post_name'    => $slug,
					'post_content' => $item['content'],
					'post_excerpt' => $meta['description'] ?? '',
					'menu_order'   => (int) ( $meta['order'] ?? 0 ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$log[] = 'Could not create ' . $meta['title'] . ': ' . $id->get_error_message();
			continue;
		}
		$ids[ $slug ] = $id;
		update_post_meta( $id, '_ox_seo_title', $meta['seo_title'] ?? '' );
		update_post_meta( $id, '_ox_seo_description', $meta['description'] ?? '' );
		if ( ! empty( $meta['service'] ) ) {
			update_post_meta( $id, '_ox_service_name', $meta['service'] );
			update_post_meta( $id, '_ox_section', 'services' );
		}
		if ( ! empty( $meta['crumb'] ) ) {
			update_post_meta( $id, '_ox_crumb', $meta['crumb'] );
		}
		if ( ! empty( $meta['noindex'] ) ) {
			update_post_meta( $id, '_ox_noindex', true );
		}
		$log[] = 'Created page: ' . $meta['title'];
	}

	// Starter articles.
	$post_files = glob( OX_CORE_DIR . 'content/posts/*.html' );
	sort( $post_files );
	foreach ( $post_files as $file ) {
		$item = ox_read_content_file( $file );
		if ( ! $item ) {
			continue;
		}
		$meta = $item['meta'];
		if ( get_page_by_path( $meta['slug'], OBJECT, 'post' ) ) {
			$log[] = 'Kept existing article: ' . $meta['title'];
			continue;
		}
		$cat = 0;
		if ( ! empty( $meta['category'] ) ) {
			$term = term_exists( $meta['category'], 'category' );
			if ( ! $term ) {
				$term = wp_insert_term( $meta['category'], 'category' );
			}
			$cat = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $meta['title'],
					'post_name'     => $meta['slug'],
					'post_content'  => $item['content'],
					'post_excerpt'  => $meta['description'] ?? '',
					'post_category' => $cat ? array( $cat ) : array(),
				)
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_ox_seo_title', $meta['seo_title'] ?? '' );
			update_post_meta( $id, '_ox_seo_description', $meta['description'] ?? '' );
			$log[] = 'Created article: ' . $meta['title'];
		}
	}

	// Remove WordPress sample content if it is untouched.
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && 'Hello world!' === $hello->post_title ) {
		wp_delete_post( $hello->ID, true );
		$log[] = 'Removed the sample "Hello world!" post';
	}
	$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $sample && 'Sample Page' === $sample->post_title ) {
		wp_delete_post( $sample->ID, true );
		$log[] = 'Removed the sample page';
	}
	$uncat = get_term_by( 'slug', 'uncategorized', 'category' );
	if ( $uncat && 0 === (int) $uncat->count ) {
		wp_update_term( $uncat->term_id, 'category', array( 'name' => 'General', 'slug' => 'general' ) );
	}

	// Reading and site settings.
	if ( isset( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( isset( $ids['resources'] ) ) {
		update_option( 'page_for_posts', $ids['resources'] );
	}
	if ( isset( $ids['privacy-policy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	update_option( 'blogdescription', 'Remote IT support, Microsoft 365 and cloud services for UK businesses' );
	update_option( 'timezone_string', 'Europe/London' );
	update_option( 'date_format', 'j F Y' );
	update_option( 'time_format', 'H:i' );
	update_option( 'start_of_week', 1 );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );
	update_option( 'WPLANG', 'en_GB' );
	update_option( 'posts_per_page', 12 );

	update_option( 'ox_last_install', array( 'time' => time(), 'log' => $log ), false );
	return $log;
}

/**
 * Tools > Optinexs setup.
 */
add_action(
	'admin_menu',
	function () {
		add_management_page( 'Optinexs setup', 'Optinexs setup', 'manage_options', 'optinexs-setup', 'ox_render_setup_page' );
	}
);

add_action(
	'admin_post_ox_install',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ox_install' );
		ox_install_content();
		flush_rewrite_rules();
		wp_safe_redirect( admin_url( 'tools.php?page=optinexs-setup&done=1' ) );
		exit;
	}
);

/**
 * Setup page output.
 */
function ox_render_setup_page() {
	$last = get_option( 'ox_last_install' );
	echo '<div class="wrap"><h1>Optinexs setup</h1>';
	if ( isset( $_GET['done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>Setup finished.</p></div>';
	}
	echo '<p>Creates any missing site pages and starter articles from the plugin\'s content files and applies the recommended settings. Existing pages are never overwritten, so it is safe to run again (for example after deleting a page you want restored).</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'ox_install' );
	echo '<input type="hidden" name="action" value="ox_install">';
	submit_button( 'Create missing pages and apply settings', 'primary', 'submit', false );
	echo '</form>';
	if ( is_array( $last ) && ! empty( $last['log'] ) ) {
		echo '<h2>Last run: ' . esc_html( wp_date( 'j F Y H:i', $last['time'] ) ) . '</h2><ul style="list-style:disc;padding-left:1.5rem">';
		foreach ( $last['log'] as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</div>';
}

/**
 * Pages added after launch. Each listed page is created once, only if it does not exist,
 * with its SEO meta. Nothing else is touched (unlike the full installer above).
 */
function ox_add_new_pages() {
	$new_pages = array( 'cyber-essentials-certification' );
	$done      = (array) get_option( 'ox_added_pages', array() );
	$changed   = false;
	foreach ( $new_pages as $slug ) {
		if ( in_array( $slug, $done, true ) ) {
			continue;
		}
		if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
			$done[]  = $slug;
			$changed = true;
			continue;
		}
		$item = ox_read_content_file( OX_CORE_DIR . 'content/pages/' . $slug . '.html' );
		if ( ! $item ) {
			continue;
		}
		$meta = $item['meta'];
		$id   = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $meta['title'],
					'post_name'    => $slug,
					'post_content' => $item['content'],
					'post_excerpt' => $meta['description'] ?? '',
					'menu_order'   => (int) ( $meta['order'] ?? 0 ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_ox_seo_title', $meta['seo_title'] ?? '' );
		update_post_meta( $id, '_ox_seo_description', $meta['description'] ?? '' );
		if ( ! empty( $meta['service'] ) ) {
			update_post_meta( $id, '_ox_service_name', $meta['service'] );
			update_post_meta( $id, '_ox_section', 'services' );
		}
		if ( ! empty( $meta['crumb'] ) ) {
			update_post_meta( $id, '_ox_crumb', $meta['crumb'] );
		}
		$done[]  = $slug;
		$changed = true;
	}
	if ( $changed ) {
		update_option( 'ox_added_pages', $done, false );
	}
}
add_action( 'admin_init', 'ox_add_new_pages' );

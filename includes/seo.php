<?php
/**
 * SEO: titles, meta descriptions, canonical URLs, Open Graph, robots, sitemap tweaks and JSON-LD.
 *
 * If a dedicated SEO plugin (Yoast, Rank Math, AIOSEO, SEOPress) is active, this module stands down
 * so the two never print duplicate tags. Page-level values are stored in post meta so they move with
 * the content if you switch to an SEO plugin later.
 *
 * @package OptinexsCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether another SEO plugin is handling meta tags.
 *
 * @return bool
 */
function ox_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * The site is written for a UK audience: report en-GB even if the English (UK)
 * language pack has not been installed yet (Settings > General > Site Language).
 */
add_filter(
	'locale',
	static function ( $locale ) {
		return ( 'en_US' === $locale && ! is_admin() ) ? 'en_GB' : $locale;
	}
);

/**
 * Register the SEO post meta so it is editable in the block editor sidebar via the meta box below.
 */
add_action(
	'init',
	function () {
		foreach ( array( '_ox_seo_title', '_ox_seo_description', '_ox_service_name', '_ox_section', '_ox_crumb' ) as $key ) {
			register_post_meta(
				'',
				$key,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
		register_post_meta( '', '_ox_noindex', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => false ) );
	}
);

/**
 * Simple SEO meta box on pages and posts.
 */
add_action(
	'add_meta_boxes',
	function () {
		if ( ox_seo_plugin_active() ) {
			return;
		}
		foreach ( array( 'page', 'post' ) as $type ) {
			add_meta_box( 'ox_seo', 'Search appearance (Optinexs)', 'ox_seo_meta_box', $type, 'normal', 'default' );
		}
	}
);

/**
 * Meta box output.
 *
 * @param WP_Post $post Post.
 */
function ox_seo_meta_box( $post ) {
	wp_nonce_field( 'ox_seo_save', 'ox_seo_nonce' );
	$t = get_post_meta( $post->ID, '_ox_seo_title', true );
	$d = get_post_meta( $post->ID, '_ox_seo_description', true );
	$s = get_post_meta( $post->ID, '_ox_service_name', true );
	$n = get_post_meta( $post->ID, '_ox_noindex', true );
	echo '<p><label for="ox_seo_title"><strong>SEO title</strong> (about 50 to 60 characters)</label><br><input type="text" class="widefat" id="ox_seo_title" name="ox_seo_title" value="' . esc_attr( $t ) . '"></p>';
	echo '<p><label for="ox_seo_description"><strong>Meta description</strong> (about 120 to 160 characters)</label><br><textarea class="widefat" rows="3" id="ox_seo_description" name="ox_seo_description">' . esc_textarea( $d ) . '</textarea></p>';
	echo '<p><label for="ox_service_name"><strong>Service name for structured data</strong> (service pages only)</label><br><input type="text" class="widefat" id="ox_service_name" name="ox_service_name" value="' . esc_attr( $s ) . '"></p>';
	echo '<p><label><input type="checkbox" name="ox_noindex" value="1" ' . checked( (bool) $n, true, false ) . '> Hide this page from search engines (noindex)</label></p>';
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['ox_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ox_seo_nonce'] ) ), 'ox_seo_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_ox_seo_title', sanitize_text_field( wp_unslash( $_POST['ox_seo_title'] ?? '' ) ) );
		update_post_meta( $post_id, '_ox_seo_description', sanitize_textarea_field( wp_unslash( $_POST['ox_seo_description'] ?? '' ) ) );
		update_post_meta( $post_id, '_ox_service_name', sanitize_text_field( wp_unslash( $_POST['ox_service_name'] ?? '' ) ) );
		update_post_meta( $post_id, '_ox_noindex', ! empty( $_POST['ox_noindex'] ) );
	}
);

/**
 * The page's SEO title.
 *
 * @return string
 */
function ox_current_title() {
	if ( is_singular() ) {
		$t = get_post_meta( get_queried_object_id(), '_ox_seo_title', true );
		if ( $t ) {
			return $t;
		}
		return get_the_title( get_queried_object_id() ) . ' | ' . ox_setting( 'company_name' );
	}
	if ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );
		$t    = $blog ? get_post_meta( $blog, '_ox_seo_title', true ) : '';
		return $t ? $t : 'Blog and Resources | ' . ox_setting( 'company_name' );
	}
	return wp_get_document_title();
}

/**
 * The page's meta description.
 *
 * @return string
 */
function ox_current_description() {
	$id = 0;
	if ( is_singular() ) {
		$id = get_queried_object_id();
	} elseif ( is_home() ) {
		$id = (int) get_option( 'page_for_posts' );
	}
	if ( $id ) {
		$d = get_post_meta( $id, '_ox_seo_description', true );
		if ( $d ) {
			return $d;
		}
		$post = get_post( $id );
		if ( $post && $post->post_excerpt ) {
			return wp_strip_all_tags( $post->post_excerpt );
		}
		if ( $post ) {
			return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '...' );
		}
	}
	if ( is_category() || is_tag() ) {
		$d = term_description();
		if ( $d ) {
			return wp_strip_all_tags( $d );
		}
	}
	return get_bloginfo( 'description' );
}

/**
 * Canonical URL for the current view.
 *
 * @return string
 */
function ox_current_canonical() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url( get_queried_object_id() );
	}
	if ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );
		$url  = $blog ? get_permalink( $blog ) : home_url( '/' );
		$page = (int) get_query_var( 'paged' );
		return $page > 1 ? trailingslashit( $url ) . 'page/' . $page . '/' : $url;
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? '' : $link;
	}
	return '';
}

if ( ! ox_seo_plugin_active() ) {

	add_filter(
		'pre_get_document_title',
		function ( $title ) {
			if ( is_singular() || is_home() ) {
				return ox_current_title();
			}
			return $title;
		},
		20
	);

	add_filter(
		'document_title_separator',
		static fn() => '|'
	);

	// WordPress prints rel=canonical for singular views; we print our own everywhere for consistency.
	remove_action( 'wp_head', 'rel_canonical' );

	add_action(
		'wp_head',
		function () {
			$desc      = ox_current_description();
			$canonical = ox_current_canonical();
			$title     = ox_current_title();
			$image     = OX_CORE_URL . 'assets/og-default.png';
			if ( is_singular() && has_post_thumbnail() ) {
				$image = (string) get_the_post_thumbnail_url( null, 'large' );
			}
			echo "\n<!-- Optinexs SEO -->\n";
			if ( $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
			if ( $canonical && ! is_search() && ! is_404() ) {
				echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
			}
			echo '<meta property="og:locale" content="en_GB">' . "\n";
			echo '<meta property="og:site_name" content="' . esc_attr( ox_setting( 'company_name' ) ) . '">' . "\n";
			echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
			if ( $desc ) {
				echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
			if ( $canonical ) {
				echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
			}
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
			echo '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">' . "\n";
			echo '<meta property="og:image:alt" content="' . esc_attr( ox_setting( 'company_name' ) . ' - IT support and Microsoft cloud services' ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
			if ( is_singular( 'post' ) ) {
				echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c' ) ) . '">' . "\n";
				echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . "\n";
			}
			echo '<meta name="theme-color" content="#0B2545">' . "\n";
			echo ox_schema_json(); // phpcs:ignore WordPress.Security.EscapeOutput
			echo "<!-- / Optinexs SEO -->\n";
		},
		2
	);

	// Per-page noindex, plus noindex for search results and thin archives.
	add_filter(
		'wp_robots',
		function ( $robots ) {
			if ( is_search() || is_author() || is_date() || is_attachment() ) {
				$robots['noindex'] = true;
				$robots['follow']  = true;
			}
			if ( is_singular() && get_post_meta( get_queried_object_id(), '_ox_noindex', true ) ) {
				$robots['noindex'] = true;
				$robots['follow']  = true;
			}
			if ( isset( $_GET['ox_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$robots['noindex'] = true;
			}
			return $robots;
		}
	);
}

/**
 * Sitemap: no user sitemaps, no tag archives, skip noindexed pages.
 */
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, $name ) => 'users' === $name ? false : $provider,
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		unset( $taxonomies['post_tag'], $taxonomies['post_format'] );
		return $taxonomies;
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array( 'key' => '_ox_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_ox_noindex', 'value' => '1', 'compare' => '!=' ),
		);
		return $args;
	}
);

/**
 * robots.txt additions (WordPress already adds the sitemap line when indexing is allowed).
 */
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output; // Staging: WordPress already sends "Disallow: /".
		}
		$extra = "Disallow: /?s=\nDisallow: /search/\n";
		// Add the rules inside the "User-agent: *" group (straight after its last rule).
		$anchor = "Allow: /wp-admin/admin-ajax.php\n";
		if ( str_contains( $output, $anchor ) ) {
			return str_replace( $anchor, $anchor . $extra, $output );
		}
		return $output . $extra;
	},
	10,
	2
);

/**
 * JSON-LD graph: Organization, WebSite, WebPage, BreadcrumbList, Service (service pages), Article (posts).
 * FAQPage markup is deliberately not output: Google limits FAQ rich results to authoritative
 * government and health sites, so the FAQs stay as visible content only.
 *
 * @return string Script tag.
 */
function ox_schema_json() {
	$home   = home_url( '/' );
	$org_id = $home . '#organization';
	$logo   = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ) : '';

	$org = array(
		'@type'      => 'Organization',
		'@id'        => $org_id,
		'name'       => ox_setting( 'company_name' ),
		'url'        => $home,
		'areaServed' => array( '@type' => 'Country', 'name' => 'United Kingdom' ),
		'knowsAbout' => array( 'Managed IT support', 'Microsoft 365', 'Email migration', 'Microsoft Azure', 'Cybersecurity', 'Network infrastructure', 'Backup and disaster recovery', 'WordPress development' ),
	);
	if ( ox_real( 'legal_name' ) ) {
		$org['legalName'] = ox_real( 'legal_name' );
	}
	if ( ox_real( 'company_number' ) ) {
		$org['identifier'] = array( '@type' => 'PropertyValue', 'propertyID' => 'Companies House', 'value' => ox_real( 'company_number' ) );
	}
	if ( $logo ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => $logo );
	}
	if ( ox_real( 'email' ) ) {
		$org['email'] = ox_real( 'email' );
	}
	if ( ox_real( 'phone_e164' ) ) {
		$org['telephone'] = ox_real( 'phone_e164' );
	}
	$contact = array( '@type' => 'ContactPoint', 'contactType' => 'customer service', 'areaServed' => 'GB', 'availableLanguage' => 'English' );
	if ( ox_real( 'email' ) ) {
		$contact['email'] = ox_real( 'email' );
	}
	if ( ox_real( 'phone_e164' ) ) {
		$contact['telephone'] = ox_real( 'phone_e164' );
	}
	$org['contactPoint'] = array( $contact );
	$same = array();
	foreach ( array( 'linkedin_url', 'facebook_url', 'x_url', 'instagram_url' ) as $k ) {
		if ( ox_real( $k ) ) {
			$same[] = ox_real( $k );
		}
	}
	if ( $same ) {
		$org['sameAs'] = $same;
	}
	if ( ox_real( 'address' ) ) {
		$org['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => ox_real( 'address' ), 'addressCountry' => 'GB' );
	}

	$graph   = array( $org );
	$graph[] = array(
		'@type'      => 'WebSite',
		'@id'        => $home . '#website',
		'url'        => $home,
		'name'       => ox_setting( 'company_name' ),
		'inLanguage' => 'en-GB',
		'publisher'  => array( '@id' => $org_id ),
	);

	$canonical = ox_current_canonical();
	if ( $canonical && ( is_singular() || is_home() ) ) {
		$page = array(
			'@type'      => is_singular( 'post' ) ? 'WebPage' : ( is_page( 'contact-us' ) ? 'ContactPage' : ( is_page( 'about-us' ) ? 'AboutPage' : 'WebPage' ) ),
			'@id'        => $canonical . '#webpage',
			'url'        => $canonical,
			'name'       => ox_current_title(),
			'isPartOf'   => array( '@id' => $home . '#website' ),
			'inLanguage' => 'en-GB',
		);
		$desc = ox_current_description();
		if ( $desc ) {
			$page['description'] = $desc;
		}
		$crumbs = ox_breadcrumb_items();
		if ( $crumbs ) {
			$list = array();
			foreach ( $crumbs as $i => $c ) {
				$item = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'] );
				$item['item'] = $c['url'] ? $c['url'] : $canonical;
				$list[]       = $item;
			}
			$graph[]            = array( '@type' => 'BreadcrumbList', '@id' => $canonical . '#breadcrumb', 'itemListElement' => $list );
			$page['breadcrumb'] = array( '@id' => $canonical . '#breadcrumb' );
		}
		$graph[] = $page;

		if ( is_page() ) {
			$service = get_post_meta( get_queried_object_id(), '_ox_service_name', true );
			if ( $service ) {
				$graph[] = array(
					'@type'            => 'Service',
					'@id'              => $canonical . '#service',
					'name'             => $service,
					'serviceType'      => $service,
					'description'      => $desc,
					'url'              => $canonical,
					'provider'         => array( '@id' => $org_id ),
					'areaServed'       => array( '@type' => 'Country', 'name' => 'United Kingdom' ),
					'availableChannel' => array( '@type' => 'ServiceChannel', 'serviceUrl' => ox_consult_url() ),
				);
			}
		}
		if ( is_singular( 'post' ) ) {
			$graph[] = array(
				'@type'            => 'Article',
				'@id'              => $canonical . '#article',
				'headline'         => get_the_title(),
				'datePublished'    => get_the_date( 'c' ),
				'dateModified'     => get_the_modified_date( 'c' ),
				'author'           => array( '@id' => $org_id ),
				'publisher'        => array( '@id' => $org_id ),
				'mainEntityOfPage' => array( '@id' => $canonical . '#webpage' ),
				'inLanguage'       => 'en-GB',
			);
		}
	}

	$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	return '<script type="application/ld+json">' . $json . '</script>' . "\n";
}

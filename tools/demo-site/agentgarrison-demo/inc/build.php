<?php
/**
 * Build the demo site. Idempotent: run it again and pages are updated in
 * place, pictures are reused and nothing is made twice.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once AGDEMO_DIR . 'inc/blocks.php';
require_once AGDEMO_DIR . 'inc/pages.php';
require_once AGDEMO_DIR . 'inc/articles.php';

/**
 * Stored IDs (pages, posts, pictures, menu).
 *
 * @return array<string, mixed>
 */
function agdemo_ids(): array {
	$ids = get_option( 'agdemo_ids', array() );
	return is_array( $ids ) ? $ids : array();
}

/**
 * Save one stored ID.
 *
 * @param string $group Group, such as "pages".
 * @param string $key   Key.
 * @param int    $id    ID.
 * @return void
 */
function agdemo_remember( string $group, string $key, int $id ): void {
	$ids                   = agdemo_ids();
	$ids[ $group ][ $key ] = $id;
	update_option( 'agdemo_ids', $ids, false );
}

/**
 * Build everything, or only the pages and the site's frame.
 *
 * @param bool $full Also set up the plugin and bring in the pictures.
 * @return string What was done.
 */
function agdemo_build( bool $full ): string {
	if ( ! class_exists( 'Rayetun_AG_Modules' ) ) {
		return 'AgentGarrison is not active.';
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	agdemo_site_options();
	if ( $full || empty( agdemo_ids()['images'] ) ) {
		agdemo_plugin_settings();
		agdemo_make_images();
	}

	// Pages first (the articles link to the blog), then the articles twice:
	// they link to each other, so the second pass has every address.
	agdemo_make_pages( agdemo_context() );
	agdemo_make_articles( agdemo_context() );
	agdemo_make_articles( agdemo_context() );

	flush_rewrite_rules( false );
	agdemo_refresh_llms();
	wp_cache_flush();
	delete_transient( 'agdemo_bots_v2' );

	// Measure, then build the home page again so the Markdown copies of the
	// pages are fresh, then measure what is now served.
	$m = agdemo_refresh_measurements();
	if ( class_exists( 'Rayetun_AG_Markdown_Agents' ) ) {
		foreach ( array_merge( array_values( (array) ( agdemo_ids()['posts'] ?? array() ) ), array_values( (array) ( agdemo_ids()['pages'] ?? array() ) ) ) as $id ) {
			delete_transient( 'rayetun_ag_md_' . (int) $id );
		}
	}
	$m = agdemo_refresh_measurements();
	update_option( 'agdemo_built', time(), false );

	$theme = get_stylesheet();
	$notes = array( $full ? 'The demo is built.' : 'Pages and articles rebuilt.' );
	$notes[] = empty( $m['md_bytes'] ) ? 'The site could not measure itself (loopback request failed), so the measured pieces of the home page are hidden.' : sprintf( 'Measured: %1$s of HTML, %2$s of Markdown.', size_format( (int) ( $m['html_bytes'] ?? 0 ), 1 ), size_format( (int) $m['md_bytes'], 1 ) );
	if ( 'agentgarrison-demo-theme' !== $theme ) {
		$notes[] = 'Activate the AgentGarrison Demo theme: the pages are designed for it.';
	}
	return implode( ' ', $notes );
}

/**
 * Site options: name (only while it is still WordPress's default), permalinks,
 * comments.
 *
 * @return void
 */
function agdemo_site_options(): void {
	if ( in_array( (string) get_option( 'blogname' ), array( '', 'My Blog', 'My WordPress Blog', 'My WordPress Website' ), true ) ) {
		update_option( 'blogname', 'AgentGarrison' );
	}
	if ( in_array( (string) get_option( 'blogdescription' ), array( '', 'My WordPress Blog', 'Just another WordPress site' ), true ) ) {
		update_option( 'blogdescription', 'See if AI mentions your site, and choose which AI bots can read it' );
	}
	if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
		// Through the rewrite object, so the rules flushed at the end of the
		// build use the new structure.
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );
	update_option( 'users_can_register', 0 );
}

/**
 * AgentGarrison's own settings: the features a visitor can open, and the
 * bot policy the setup wizard recommends.
 *
 * @return void
 */
function agdemo_plugin_settings(): void {
	if ( class_exists( 'Rayetun_AG_DB' ) && method_exists( 'Rayetun_AG_DB', 'create_tables' ) ) {
		agdemo_try( static fn() => Rayetun_AG_DB::create_tables() );
	}
	Rayetun_AG_Modules::init_defaults();
	foreach ( array( 'llms_txt', 'markdown_agents', 'bot_control', 'analytics', 'referral_tracker', 'schema', 'qa_block', 'honeypot' ) as $module ) {
		Rayetun_AG_Modules::set( $module, true );
	}
	update_option( 'rayetun_ag_onboarding_complete', true );

	// The wizard's "recommended" choice: block AI training and scrapers, let AI
	// search and assistants read the site, leave SEO tools alone.
	$bots               = (array) get_option( 'rayetun_ag_bot_settings', array() );
	$bots['categories'] = array(
		'ai_trainer'      => 'block',
		'ai_assistant'    => 'allow',
		'ai_search'       => 'allow',
		'seo_crawler'     => 'allow',
		'general_scraper' => 'block',
	);
	update_option( 'rayetun_ag_bot_settings', $bots );
}

/**
 * Regenerate llms.txt with one sentence about the site.
 *
 * @return void
 */
function agdemo_refresh_llms(): void {
	if ( ! class_exists( 'Rayetun_AG_Llms_Txt' ) || ! method_exists( 'Rayetun_AG_Llms_Txt', 'generate' ) ) {
		return;
	}
	$settings = (array) get_option( 'rayetun_ag_llms_settings', array() );
	if ( empty( $settings['site_context'] ) ) {
		$settings['site_context'] = 'AgentGarrison is a free WordPress plugin that shows whether AI assistants such as ChatGPT, Gemini, Claude and Perplexity mention a site, and lets the owner choose which AI bots and agents may read or act on it. This site is its live demo and documentation.';
	}
	delete_transient( 'rayetun_ag_llms_cache' );
	agdemo_try( static fn() => Rayetun_AG_Llms_Txt::get_instance()->generate() );
	// After generate(): it saves its own copy of the settings.
	$saved                 = (array) get_option( 'rayetun_ag_llms_settings', array() );
	$saved['site_context'] = $settings['site_context'];
	update_option( 'rayetun_ag_llms_settings', $saved );
	delete_transient( 'rayetun_ag_llms_cache' );
}

/**
 * Bring a picture into the media library once, keyed so a rebuild reuses it.
 *
 * @param string $key Cache key.
 * @param string $url Source URL.
 * @param string $alt Alt text.
 * @return int Attachment ID, or 0.
 */
function agdemo_sideload( string $key, string $url, string $alt ): int {
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_agdemo_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off build.
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off build.
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $found ) {
		update_post_meta( (int) $found[0], '_wp_attachment_image_alt', $alt );
		return (int) $found[0];
	}
	$tmp = download_url( $url, 60 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$ext  = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
	$file = array(
		'name'     => 'agentgarrison-' . sanitize_file_name( $key ) . '.' . ( $ext ? $ext : 'png' ),
		'tmp_name' => $tmp,
	);
	$id = media_handle_sideload( $file, 0, $alt );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_agdemo_key', $key );
	return (int) $id;
}

/**
 * The plugin icon (logo and browser tab icon) and the listing screenshots.
 *
 * @return void
 */
function agdemo_make_images(): void {
	// "icon-2" is the shield without a background (December 2026). A new key
	// makes a site built with the first icon fetch the new one.
	$icon = agdemo_sideload( 'icon-2', 'https://raw.githubusercontent.com/rayetun/agentgarrison/main/.wordpress-org/icon-256x256.png', '' );
	if ( ! $icon ) {
		$icon = agdemo_sideload( 'icon-2', 'https://ps.w.org/agentgarrison/assets/icon-256x256.png', '' );
	}
	if ( $icon ) {
		update_option( 'site_logo', $icon );
		update_option( 'site_icon', $icon );
		agdemo_remember( 'images', 'icon', $icon );
	}

	foreach ( agdemo_screens() as $key => $screen ) {
		$id = agdemo_sideload( $key, 'https://raw.githubusercontent.com/rayetun/agentgarrison/main/.wordpress-org/screenshot-' . $screen[0] . '.png', $screen[1] );
		if ( $id ) {
			agdemo_remember( 'images', $key, $id );
		}
	}
}

/**
 * Which listing screenshots the site uses: a key by name (the readme's
 * numbers move when a screenshot is added), the file number, and alt text.
 *
 * @return array<string, array{0:int, 1:string}>
 */
function agdemo_screens(): array {
	return array(
		'scr-dashboard' => array( 1, 'The AgentGarrison dashboard: AI Visibility Score, AI bot visits, AI referrals and citation results on one screen' ),
		'scr-citations' => array( 3, 'Citation Monitor: each question, which AI assistants mention the site, and the other sites they name instead' ),
		'scr-markdown'  => array( 4, 'Markdown for Agents: the settings, and the Markdown copy of a post as an AI agent receives it, with its size in tokens' ),
		'scr-bots'      => array( 5, 'Bot Control: AI bots grouped by what they do, each allowed or blocked, with when each was last seen' ),
		'scr-analytics' => array( 6, 'AI Bot Analytics: visits per day by bot, the share of each bot, and the pages they fetch most' ),
		'scr-referrals' => array( 7, 'AI Referrals: visitors who arrived from ChatGPT, Perplexity, Gemini, Claude and Copilot, and the pages they landed on' ),
		'scr-agents'    => array( 8, 'Agent Control: which site actions AI agents may run, and a log of each one' ),
		'scr-llms'      => array( 9, 'The llms.txt screen, showing the file AgentGarrison writes for the site' ),
		'scr-scorer'    => array( 10, 'Content Scorer: an AI readability score for each post, with what to fix' ),
	);
}

/**
 * Everything the page builders need: URLs and pictures.
 *
 * @return array<string, mixed>
 */
function agdemo_context(): array {
	$ids  = agdemo_ids();
	$home = set_url_scheme( home_url( '/' ), 'https' );
	$urls = array();
	foreach ( (array) ( $ids['pages'] ?? array() ) as $key => $page_id ) {
		$urls[ $key ] = set_url_scheme( (string) get_permalink( (int) $page_id ), 'https' );
	}
	$urls += array( 'blog' => $home . 'blog/' );
	$posts = array();
	foreach ( (array) ( $ids['posts'] ?? array() ) as $key => $post_id ) {
		$posts[ $key ] = set_url_scheme( (string) get_permalink( (int) $post_id ), 'https' );
	}
	return array(
		'ids'     => $ids,
		'urls'    => $urls,
		'posts'   => $posts,
		'home'    => $home,
		'images'  => (array) ( $ids['images'] ?? array() ),
		'llms'    => $home . 'llms.txt',
		'robots'  => $home . 'robots.txt',
		'wporg'   => 'https://wordpress.org/plugins/agentgarrison/',
		'preview' => 'https://playground.wordpress.net/?blueprint-url=https://wordpress.org/plugins/wp-json/plugins/v1/plugin/agentgarrison/blueprint.json',
		'support' => 'https://wordpress.org/support/plugin/agentgarrison/',
		'github'  => 'https://github.com/rayetun/agentgarrison',
	);
}

/**
 * Make or update one post or page.
 *
 * @param string               $group   "pages" or "posts".
 * @param string               $key     Key in the stored IDs.
 * @param array<string, mixed> $args    title, slug, content, template, excerpt, image, category, date.
 * @return int ID.
 */
function agdemo_upsert( string $group, string $key, array $args ): int {
	$type = 'posts' === $group ? 'post' : 'page';
	$id   = (int) ( agdemo_ids()[ $group ][ $key ] ?? 0 );
	if ( $id && ! get_post( $id ) ) {
		$id = 0;
	}
	if ( ! $id ) {
		$existing = get_page_by_path( (string) $args['slug'], OBJECT, $type );
		$id       = $existing ? (int) $existing->ID : 0;
	}
	$post = array(
		'post_type'      => $type,
		'post_status'    => 'publish',
		'post_title'     => (string) $args['title'],
		'post_name'      => (string) $args['slug'],
		'post_content'   => wp_slash( (string) ( $args['content'] ?? '' ) ),
		'post_excerpt'   => (string) ( $args['excerpt'] ?? '' ),
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	// A date only when the post is new: a rebuild must not move a published
	// article's date (search engines read it), it only updates the content.
	if ( ! empty( $args['date'] ) && ! $id ) {
		$post['post_date']     = (string) $args['date'];
		$post['post_date_gmt'] = get_gmt_from_date( (string) $args['date'] );
	}
	if ( ! empty( $args['category'] ) ) {
		$post['post_category'] = array( (int) $args['category'] );
	}
	if ( $id ) {
		$post['ID'] = $id;
		wp_update_post( $post );
	} else {
		$id = (int) wp_insert_post( $post );
	}
	if ( $id ) {
		if ( ! empty( $args['template'] ) ) {
			update_post_meta( $id, '_wp_page_template', (string) $args['template'] );
		}
		if ( ! empty( $args['image'] ) ) {
			set_post_thumbnail( $id, (int) $args['image'] );
		}
		update_post_meta( $id, '_agdemo', 1 );
		agdemo_remember( $group, $key, $id );
	}
	return $id;
}

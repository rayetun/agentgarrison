<?php
/**
 * AgentGarrison Live Preview seed (WordPress Playground).
 *
 * Builds an invented sample site, "Northwind Coffee Journal", and fills
 * AgentGarrison with sample data so the dashboard opens populated. Embedded into
 * .wordpress-org/blueprints/blueprint.json by tools/build-blueprint.php.
 *
 * Rules: idempotent, guarded on the plugin's own classes, never fatal. It must
 * also work against the version currently published on WordPress.org.
 * All data here is invented. Citation results are flagged as demo, exactly as
 * they would be on a real site without an AI provider.
 *
 * @package AgentGarrison
 */

require_once '/wordpress/wp-load.php';

if ( get_option( 'rayetun_ag_preview_seeded' ) ) {
	return;
}
if ( ! class_exists( 'Rayetun_AG_DB' ) || ! class_exists( 'Rayetun_AG_Modules' ) ) {
	return;
}

global $wpdb;

$rayetun_ag_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( $rayetun_ag_admin ? (int) $rayetun_ag_admin[0] : 1 );

// Activation may not have run inside runPHP: re-run the idempotent setup.
Rayetun_AG_DB::create_tables();
Rayetun_AG_Modules::init_defaults();
Rayetun_AG_Modules::set( 'markdown_agents', true );

update_option( 'blogname', 'Northwind Coffee Journal' );
update_option( 'blogdescription', 'Brewing guides, bean notes and café reviews' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'rayetun_ag_onboarding_complete', true );
update_option( 'rayetun_ag_installed_at', time() - 3 * DAY_IN_SECONDS );

// ---------------------------------------------------------------------------
// Content: sample posts written to score unevenly, so the scorer has work to do.
// ---------------------------------------------------------------------------
$rayetun_ag_cat = wp_insert_term( 'Brewing', 'category' );
$rayetun_ag_cat = is_wp_error( $rayetun_ag_cat ) ? 0 : (int) $rayetun_ag_cat['term_id'];

$rayetun_ag_posts = array(
	array( 'How to Brew Pour-Over Coffee at Home', "<p>Pour-over coffee takes about four minutes and needs 15 g of coffee for 250 g of water at 93 °C.</p>\n<h2>What you need</h2>\n<ul><li>A dripper such as a V60 or Kalita Wave</li><li>A paper filter</li><li>A kettle and a scale</li></ul>\n<h2>Steps</h2>\n<ol><li>Rinse the filter with hot water.</li><li>Add 15 g of medium-fine coffee.</li><li>Bloom with 40 g of water for 30 seconds.</li><li>Pour the rest in slow circles until you reach 250 g.</li><li>Let it drain; total time should be 3:30 to 4:00.</li></ol>\n<h2>Why is my pour-over bitter?</h2>\n<p>Bitterness usually means the grind is too fine or the water too hot. Grind one step coarser and try again.</p>" ),
	array( 'What Is the Best Coffee-to-Water Ratio?', "<p>The Specialty Coffee Association's golden ratio is 1:18, or about 55 g of coffee per litre of water. Most home brewers land between 1:15 and 1:17.</p>\n<h2>Ratios by method</h2>\n<ul><li>Pour-over: 1:16</li><li>French press: 1:15</li><li>Cold brew concentrate: 1:5</li><li>Espresso: 1:2</li></ul>\n<h2>How do I adjust it?</h2>\n<p>If the cup tastes thin, use more coffee. If it tastes heavy or harsh, use more water.</p>" ),
	array( 'French Press Guide: Four Minutes to a Better Cup', "<p>A French press makes a full-bodied cup in four minutes with a coarse grind and a 1:15 ratio.</p>\n<h2>Method</h2>\n<ol><li>Heat water to 94 °C.</li><li>Add 30 g of coarse coffee to the press.</li><li>Pour 450 g of water and stir once.</li><li>Steep for 4 minutes, then press slowly.</li></ol>\n<p>Pour it all out straight away so the coffee stops extracting.</p>" ),
	array( 'Cold Brew Concentrate in 18 Hours', "<p>Cold brew is coffee steeped in cold water for 12 to 24 hours. We recommend 18 hours at a 1:5 ratio, then dilute 1:1 with water or milk.</p>\n<h2>Why cold brew tastes sweeter</h2>\n<p>Cold water extracts fewer bitter compounds, so the result is smoother and lower in acidity.</p>" ),
	array( 'Light vs Dark Roast: Which Has More Caffeine?', "<p>By weight, light and dark roasts have almost the same caffeine. By scoop, light roast has slightly more because the beans are denser.</p>\n<h2>The short answer</h2>\n<p>If you measure with a scale, the difference is under 5 per cent.</p>" ),
	array( 'Our Favourite Cafés in Leeds (2026)', "<p>We visited 14 cafés across Leeds in autumn 2026. These five stood out for their espresso, their filter menu and their pastries.</p>\n<h2>The list</h2>\n<ol><li>Kirkgate Roasters — best filter menu</li><li>Hyde Park Espresso — best flat white</li><li>Calls Lane Coffee — best for working</li><li>Headrow Bakehouse — best pastries</li><li>Riverside Brew Bar — best cold brew</li></ol>" ),
	array( 'Grinder Buying Guide', "<p>Coffee grinders are important. There are lots of them and they are all a bit different. Some are good and some are not so good, it really depends on what you like and things like that.</p><p>You should probably think about it before you buy one.</p>" ),
	array( 'Why Water Quality Matters for Coffee', "<p>Coffee is about 98 per cent water, so water chemistry changes the taste. Aim for 75 to 150 mg/L total dissolved solids.</p>\n<h2>Should I use filtered water?</h2>\n<p>Yes, if your tap water is very hard or tastes of chlorine. A simple jug filter is enough for most homes.</p>" ),
	array( 'A Beginner\'s Guide to Espresso', "<p>Espresso is 18 g of finely ground coffee extracted with 9 bar of pressure into about 36 g of liquid in 25 to 30 seconds.</p>\n<h2>The three variables</h2>\n<ul><li>Dose: how much coffee</li><li>Yield: how much espresso comes out</li><li>Time: how long it takes</li></ul>\n<p>Change one at a time.</p>" ),
	array( 'Thoughts on Coffee', "<p>Coffee is nice. We like coffee a lot. It is good in the morning and also sometimes in the afternoon. There are many kinds of coffee.</p>" ),
);

$rayetun_ag_ids = array();
foreach ( $rayetun_ag_posts as $rayetun_ag_i => $rayetun_ag_p ) {
	$rayetun_ag_id = wp_insert_post( array(
		'post_title'    => $rayetun_ag_p[0],
		'post_content'  => $rayetun_ag_p[1],
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_category' => $rayetun_ag_cat ? array( $rayetun_ag_cat ) : array(),
		'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 40 - 3 * $rayetun_ag_i ) * DAY_IN_SECONDS ),
	) );
	if ( $rayetun_ag_id && ! is_wp_error( $rayetun_ag_id ) ) {
		$rayetun_ag_ids[] = (int) $rayetun_ag_id;
	}
}
wp_insert_post( array(
	'post_title'   => 'About',
	'post_content' => '<p>Northwind Coffee Journal is an invented sample site used to demonstrate AgentGarrison. Every post, visit and result on it is sample data.</p>',
	'post_status'  => 'publish',
	'post_type'    => 'page',
) );
// Remove the default "Hello world!" post so the sample site reads cleanly.
$rayetun_ag_hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $rayetun_ag_hello ) {
	wp_delete_post( $rayetun_ag_hello->ID, true );
}

// Score every post with the plugin's own scorer.
if ( class_exists( 'Rayetun_AG_Content_Scorer' ) && method_exists( 'Rayetun_AG_Content_Scorer', 'recalculate_score' ) ) {
	foreach ( $rayetun_ag_ids as $rayetun_ag_id ) {
		Rayetun_AG_Content_Scorer::get_instance()->recalculate_score( $rayetun_ag_id );
	}
}

// ---------------------------------------------------------------------------
// Sample AI bot visits over the last 21 days.
// ---------------------------------------------------------------------------
$rayetun_ag_bots = array(
	// name, category, user-agent, relative weight.
	array( 'GPTBot', 'ai_trainer', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)', 9 ),
	array( 'OAI-SearchBot', 'ai_search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot)', 6 ),
	array( 'ChatGPT-User', 'ai_assistant', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot', 5 ),
	array( 'ClaudeBot', 'ai_trainer', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)', 7 ),
	array( 'PerplexityBot', 'ai_search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)', 5 ),
	array( 'Amazonbot', 'ai_trainer', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko) Version/8.0.2 Safari/600.2.5 (Amazonbot/0.1; +https://developer.amazon.com/support/amazonbot)', 3 ),
	array( 'Meta-ExternalAgent', 'ai_trainer', 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)', 3 ),
	array( 'Bytespider', 'ai_trainer', 'Mozilla/5.0 (Linux; Android 5.0) AppleWebKit/537.36 (KHTML, like Gecko) Mobile Safari/537.36 (compatible; Bytespider; spider-feedback@bytedance.com)', 2 ),
	array( 'CCBot', 'ai_trainer', 'CCBot/2.0 (https://commoncrawl.org/faq/)', 1 ),
);
$rayetun_ag_pool = array();
foreach ( $rayetun_ag_bots as $rayetun_ag_b ) {
	$rayetun_ag_pool = array_merge( $rayetun_ag_pool, array_fill( 0, $rayetun_ag_b[3], $rayetun_ag_b ) );
}
$rayetun_ag_urls = array_map( 'get_permalink', $rayetun_ag_ids );
$rayetun_ag_urls[] = home_url( '/' );
$rayetun_ag_urls[] = home_url( '/llms.txt' );

$rayetun_ag_visits = $wpdb->prefix . Rayetun_AG_DB::BOT_VISITS_TABLE;
mt_srand( 20261221 );
for ( $rayetun_ag_day = 20; $rayetun_ag_day >= 0; $rayetun_ag_day-- ) {
	// Gentle upward trend with day-to-day noise.
	$rayetun_ag_n = 4 + (int) ( ( 20 - $rayetun_ag_day ) / 2 ) + mt_rand( 0, 5 );
	for ( $rayetun_ag_k = 0; $rayetun_ag_k < $rayetun_ag_n; $rayetun_ag_k++ ) {
		$rayetun_ag_b = $rayetun_ag_pool[ mt_rand( 0, count( $rayetun_ag_pool ) - 1 ) ];
		$wpdb->insert( $rayetun_ag_visits, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'bot_name'     => $rayetun_ag_b[0],
			'bot_category' => $rayetun_ag_b[1],
			'page_url'     => $rayetun_ag_urls[ mt_rand( 0, count( $rayetun_ag_urls ) - 1 ) ],
			'user_agent'   => $rayetun_ag_b[2],
			'ip_address'   => '192.0.2.' . mt_rand( 1, 254 ), // Documentation range (RFC 5737): not a real address.
			'spoofed'      => 0,
			'honeypot'     => 0,
			'visited_at'   => gmdate( 'Y-m-d H:i:s', time() - $rayetun_ag_day * DAY_IN_SECONDS - mt_rand( 0, 80000 ) ),
		) );
	}
}

// Two bot-like visitors that match no known bot (Analytics → unknown crawlers).
$rayetun_ag_unknown = $wpdb->prefix . Rayetun_AG_DB::UNKNOWN_AGENTS_TABLE;
foreach ( array(
	array( 'Mozilla/5.0 (compatible; NovaAnswerBot/0.9; +https://example.com/bot)', 23, '/what-is-the-best-coffee-to-water-ratio/' ),
	array( 'python-requests/2.32 AIResearchCrawler', 11, '/llms.txt' ),
) as $rayetun_ag_u ) {
	$wpdb->insert( $rayetun_ag_unknown, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		'ua_hash'     => md5( $rayetun_ag_u[0] ),
		'user_agent'  => $rayetun_ag_u[0],
		'hits'        => $rayetun_ag_u[1],
		'last_path'   => $rayetun_ag_u[2],
		'last_hit_at' => gmdate( 'Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS ),
		'first_seen'  => gmdate( 'Y-m-d H:i:s', time() - 6 * DAY_IN_SECONDS ),
		'last_seen'   => gmdate( 'Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS ),
	) );
}

// ---------------------------------------------------------------------------
// Sample AI referrals (people clicking through from AI answers).
// ---------------------------------------------------------------------------
$rayetun_ag_refs = $wpdb->prefix . Rayetun_AG_DB::REFERRALS_TABLE;
$rayetun_ag_plat = array(
	array( 'chatgpt', 'https://chatgpt.com/', 'chatgpt.com', 12 ),
	array( 'perplexity', 'https://www.perplexity.ai/', '', 4 ),
	array( 'gemini', 'https://gemini.google.com/', '', 3 ),
	array( 'claude', 'https://claude.ai/', '', 2 ),
	array( 'copilot', 'https://copilot.microsoft.com/', '', 1 ),
);
foreach ( $rayetun_ag_plat as $rayetun_ag_pl ) {
	for ( $rayetun_ag_k = 0; $rayetun_ag_k < $rayetun_ag_pl[3]; $rayetun_ag_k++ ) {
		$rayetun_ag_pid = $rayetun_ag_ids[ mt_rand( 0, min( 5, count( $rayetun_ag_ids ) - 1 ) ) ];
		$wpdb->insert( $rayetun_ag_refs, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'platform'   => $rayetun_ag_pl[0],
			'page_url'   => get_permalink( $rayetun_ag_pid ),
			'post_id'    => $rayetun_ag_pid,
			'referrer'   => $rayetun_ag_pl[1],
			'utm_source' => $rayetun_ag_pl[2],
			'visited_at' => gmdate( 'Y-m-d H:i:s', time() - mt_rand( 0, 20 ) * DAY_IN_SECONDS - mt_rand( 0, 80000 ) ),
		) );
	}
}

// ---------------------------------------------------------------------------
// Citation Monitor: questions + demo scans (flagged as demo, as on a real site
// with no AI provider connected).
// ---------------------------------------------------------------------------
if ( class_exists( 'Rayetun_AG_Citation_Monitor' ) && method_exists( 'Rayetun_AG_Citation_Monitor', 'generate_demo_results' ) ) {
	$rayetun_ag_kw = $wpdb->prefix . Rayetun_AG_DB::CITATION_KEYWORDS_TABLE;
	foreach ( array(
		'What is the best coffee to water ratio?',
		'How do I make pour-over coffee at home?',
		'Does dark roast have more caffeine than light roast?',
		'How long should cold brew steep?',
		'Best cafés in Leeds for filter coffee',
	) as $rayetun_ag_q ) {
		$wpdb->insert( $rayetun_ag_kw, array( 'keyword' => $rayetun_ag_q, 'added_at' => current_time( 'mysql', true ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		Rayetun_AG_Citation_Monitor::get_instance()->generate_demo_results( (int) $wpdb->insert_id, $rayetun_ag_q );
	}
}

// ---------------------------------------------------------------------------
// Bot Control: a sensible policy (block training bots, allow AI search).
// ---------------------------------------------------------------------------
$rayetun_ag_bc = (array) get_option( 'rayetun_ag_bot_settings', array() );
if ( empty( $rayetun_ag_bc['categories'] ) || ! is_array( $rayetun_ag_bc['categories'] ) ) {
	$rayetun_ag_bc['categories'] = array();
}
$rayetun_ag_bc['categories']['ai_trainer'] = 'block';
update_option( 'rayetun_ag_bot_settings', $rayetun_ag_bc );

// ---------------------------------------------------------------------------
// Agent Control: show the exposure controls, plus a few sample agent actions
// (on a real site these are recorded from WordPress 7.1's execution hook).
// ---------------------------------------------------------------------------
if ( class_exists( 'Rayetun_AG_Agent_Control' ) && defined( 'Rayetun_AG_Agent_Control::OPTION' ) ) {
	$rayetun_ag_ac = (array) get_option( Rayetun_AG_Agent_Control::OPTION, array() );
	$rayetun_ag_ac['manage_exposure'] = true;
	$rayetun_ag_ac['expose_enabled']  = true;
	update_option( Rayetun_AG_Agent_Control::OPTION, $rayetun_ag_ac );

	$rayetun_ag_events = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;
	foreach ( array(
		array( 'agentgarrison/search-content', 'mcp', 'success', 'query: "cold brew ratio"', 40 ),
		array( 'agentgarrison/get-page-markdown', 'mcp', 'success', 'post: Cold Brew Concentrate in 18 Hours', 38 ),
		array( 'agentgarrison/get-site-overview', 'mcp', 'success', '', 26 ),
		array( 'core/get-site-info', 'mcp', 'success', '', 25 ),
		array( 'agentgarrison/search-content', 'mcp', 'success', 'query: "best cafés in Leeds"', 9 ),
		array( 'core/get-user-info', 'mcp', 'error', 'Not permitted for this user', 7 ),
	) as $rayetun_ag_e ) {
		$wpdb->insert( $rayetun_ag_events, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'ability'    => $rayetun_ag_e[0],
			'actor_id'   => 0,
			'source'     => $rayetun_ag_e[1],
			'result'     => $rayetun_ag_e[2],
			'detail'     => $rayetun_ag_e[3],
			'created_at' => gmdate( 'Y-m-d H:i:s', time() - $rayetun_ag_e[4] * HOUR_IN_SECONDS ),
		) );
	}
}

// Refresh cached numbers so the first paint is correct.
flush_rewrite_rules( false );
// Same as clicking "Regenerate Now" on the llms.txt screen. The health check is
// left to its own schedule: a self-request during Playground boot would fail.
if ( class_exists( 'Rayetun_AG_Llms_Txt' ) && method_exists( 'Rayetun_AG_Llms_Txt', 'generate' ) ) {
	delete_transient( 'rayetun_ag_llms_cache' );
	Rayetun_AG_Llms_Txt::get_instance()->generate();
	// After generate(): it saves its in-memory settings, which would overwrite this.
	$rayetun_ag_ls                 = (array) get_option( 'rayetun_ag_llms_settings', array() );
	$rayetun_ag_ls['site_context'] = 'Northwind Coffee Journal publishes tested home-brewing guides (pour-over, French press, cold brew, espresso) and independent café reviews from Leeds.';
	update_option( 'rayetun_ag_llms_settings', $rayetun_ag_ls );
	delete_transient( 'rayetun_ag_llms_cache' );
}
if ( class_exists( 'Rayetun_AG_Visibility_Score' ) && method_exists( 'Rayetun_AG_Visibility_Score', 'calculate_and_cache' ) ) {
	Rayetun_AG_Visibility_Score::get_instance()->calculate_and_cache();
}

update_option( 'rayetun_ag_preview_seeded', 1 );

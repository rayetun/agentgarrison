<?php
/**
 * The landing page and the Guides page.
 *
 * AgentGarrison works in wp-admin, which a visitor can't open. So the landing
 * page leads with what the plugin serves on this site in public (llms.txt,
 * robots.txt, Markdown, FAQ data, the real bot log), shows the admin through
 * the listing screenshots, and sends people to the Live Preview to use it.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make both pages and set the front page.
 *
 * @param array<string, mixed> $c Context.
 * @return void
 */
function agdemo_make_pages( array $c ): void {
	foreach ( array( 'sample-page' ) as $slug ) {
		$default = get_page_by_path( $slug );
		if ( $default && ! get_post_meta( $default->ID, '_agdemo', true ) ) {
			wp_delete_post( $default->ID, true );
		}
	}

	$home = agdemo_upsert(
		'pages',
		'home',
		array(
			'title'    => 'AgentGarrison: see if AI mentions your site',
			'slug'     => 'home',
			'template' => 'page-no-title',
			'content'  => agdemo_page_home( $c ),
		)
	);
	agdemo_upsert(
		'pages',
		'guides',
		array(
			'title'    => 'Guides',
			'slug'     => 'guides',
			'template' => 'page-no-title',
			'content'  => agdemo_page_guides( $c ),
		)
	);

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', 0 );
}

/**
 * A grid of guides from a query loop.
 *
 * @param int    $per_page How many.
 * @param int    $cols     Columns.
 * @param string $class    Extra classes.
 * @param bool   $exclude  Leave out the post being read.
 * @return string
 */
function agdemo_guides_loop( int $per_page, int $cols, string $class, bool $exclude = false ): string {
	$card = agdemo_dyn(
		'post-featured-image',
		array(
			'isLink'      => true,
			'aspectRatio' => '16/10',
			'className'   => 'ag-post__image',
		)
	)
		. agdemo_group(
			agdemo_dyn(
				'post-title',
				array(
					'level'     => 3,
					'isLink'    => true,
					'className' => 'ag-post__title',
				)
			)
			. agdemo_dyn(
				'post-excerpt',
				array(
					'excerptLength' => 30,
					'className'     => 'ag-post__excerpt',
				)
			),
			array(
				'class'  => 'ag-post__body',
				'layout' => array( 'type' => 'default' ),
			)
		);

	$query = array(
		'perPage'  => $per_page,
		'pages'    => 0,
		'offset'   => 0,
		'postType' => 'post',
		'order'    => 'desc',
		'orderBy'  => 'date',
		'author'   => '',
		'search'   => '',
		'exclude'  => array(),
		'sticky'   => '',
		'inherit'  => false,
	);
	if ( $exclude ) {
		$query['agdemoExcludeCurrent'] = true;
	}
	$attrs = array(
		'queryId'   => $cols,
		'query'     => $query,
		'className' => $class,
	);
	$layout = array(
		'type'        => 'grid',
		'columnCount' => $cols,
	);
	return '<!-- wp:query' . agdemo_attrs( $attrs ) . ' --><div class="wp-block-query ' . esc_attr( $class ) . '">'
		. '<!-- wp:post-template ' . wp_json_encode( array( 'layout' => $layout ) ) . ' -->' . $card . '<!-- /wp:post-template -->'
		. '</div><!-- /wp:query -->';
}

/**
 * One feature told beside its screen.
 *
 * @param array<string, mixed> $c     Context.
 * @param int                  $shot  Screenshot number.
 * @param string               $kick  Small label above the heading.
 * @param string               $title Heading.
 * @param string               $text  Paragraphs (markup).
 * @param bool                 $flip  Screen on the left.
 * @return string
 */
function agdemo_feature_row( array $c, int $shot, string $kick, string $title, string $text, bool $flip = false ): string {
	$words = agdemo_p( esc_html( $kick ), 'ag-kicker' ) . agdemo_h( esc_html( $title ), 3, 'ag-row__title' ) . $text;
	$image = agdemo_image( (int) ( $c['images'][ 'shot-' . $shot ] ?? 0 ), '', 'ag-shot', 'large' );
	$cols  = array(
		array( $words, '42%', 'ag-row__text' ),
		array( $image, '', 'ag-row__media' ),
	);
	if ( $flip ) {
		$cols = array_reverse( $cols );
	}
	return agdemo_columns( $cols, 'ag-split ag-split--center ag-row' . ( $flip ? ' ag-split--flip' : '' ) );
}

/**
 * The landing page.
 *
 * @param array<string, mixed> $c Context.
 * @return string
 */
function agdemo_page_home( array $c ): string {
	$a = static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $text . '</a>';

	// Hero ------------------------------------------------------------------
	$hero = agdemo_band(
		agdemo_columns(
			array(
				array(
					agdemo_p( 'Live demo · This site runs AgentGarrison', 'ag-eyebrow' )
					. agdemo_h( 'See if AI mentions your site. <span class="ag-accent">Choose which AI bots can read it.</span>', 1, 'ag-hero__title' )
					. agdemo_p( 'AgentGarrison is a free WordPress plugin. It asks ChatGPT, Gemini, Claude and Perplexity the questions your customers ask, shows which AI bots visit your site, and lets you decide what they may do.', 'ag-lead' )
					. agdemo_buttons(
						array(
							array( 'Get AgentGarrison free', $c['wporg'], 'ag-btn-primary' ),
							array( 'Try the admin in your browser', $c['preview'], 'ag-btn-ghost' ),
						),
						'ag-actions'
					)
					. agdemo_p( 'Free on WordPress.org. No account, no sign-up, and no data sent anywhere unless you turn on a feature that needs it.', 'ag-note' ),
					'46%',
					'ag-hero__text',
				),
				array(
					agdemo_image( (int) ( $c['images']['shot-1'] ?? 0 ), '', 'ag-shot ag-hero__shot', 'large' ),
					'',
					'ag-hero__media',
				),
			),
			'ag-split ag-split--center ag-hero__cols'
		),
		'is-dark ag-hero',
		'',
		'1240px'
	);

	// Live on this site -----------------------------------------------------
	$live = agdemo_band(
		agdemo_head(
			'It is running on this site, right now',
			'Most of AgentGarrison lives in your WordPress admin. These parts are public, so you can open them here exactly as an AI bot or agent would.'
		)
		. agdemo_grid(
			agdemo_card(
				array(
					'icon'  => 'file',
					'title' => 'This site’s llms.txt',
					'url'   => $c['llms'],
					'text'  => 'A plain-text guide to the site for AI tools, written and kept current by the plugin. It is a proposed standard: no major AI provider has said it uses it yet.',
					'class' => 'ag-card--live',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'robot',
					'title' => 'This site’s robots.txt',
					'url'   => $c['robots'],
					'text'  => 'The AI bot rules: training bots such as GPTBot and ClaudeBot are blocked, AI search and assistants may read. One choice in Bot Control.',
					'class' => 'ag-card--live',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'markdown',
					'title' => 'A guide, as Markdown',
					'url'   => $c['md'],
					'text'  => 'AI agents that ask for Markdown get clean text instead of HTML, on the same address. This link shows what they receive.',
					'class' => 'ag-card--live',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'brackets',
					'title' => 'FAQ structured data',
					'url'   => $c['home'] . '#faq',
					'text'  => 'The questions at the foot of this page use the plugin’s AI Q&amp;A block, so they also go out as FAQPage data. View the page source and search for FAQPage.',
					'class' => 'ag-card--live',
				)
			),
			'ag-grid--4 ag-grid--cards'
		)
		. agdemo_group(
			agdemo_h( 'AI bots that visited this site in the last 30 days', 3, 'ag-botlog__title' )
			. agdemo_shortcode( '[agdemo_bots]' )
			. agdemo_p( 'Read from AgentGarrison’s own log on this site. Bots name themselves, so these are the names they gave. Pages served from a cache are not counted.', 'ag-botlog__note' ),
			array(
				'class'  => 'ag-botlog',
				'layout' => array( 'type' => 'default' ),
			)
		),
		'is-tint',
		'live'
	);

	// What it does ----------------------------------------------------------
	$features = agdemo_band(
		agdemo_head(
			'What it does in your admin',
			'Four jobs, one plugin. Turn on only the parts you use; everything is stored in your own database.',
			'ag-head--split'
		)
		. agdemo_feature_row(
			$c,
			3,
			'Citation Monitor',
			'Does AI mention you?',
			agdemo_p( 'Add the questions your customers ask. Citation Monitor puts them to AI assistants on a schedule and records whether your site is in the answer, and which other sites are named instead.' )
			. agdemo_p( 'Live checks use an AI provider you connect yourself. Until then you see sample results, clearly marked as samples.' )
		)
		. agdemo_feature_row(
			$c,
			4,
			'Bot Control',
			'Choose which AI bots can read your site',
			agdemo_p( '30 known AI bots in five groups. Block the ones that train AI models and keep the ones that power AI search with one click, or decide bot by bot.' )
			. agdemo_p( 'The rules go into your robots.txt, with an optional X-Robots-Tag header for bots that read headers.' ),
			true
		)
		. agdemo_feature_row(
			$c,
			5,
			'AI Bot Analytics',
			'See which AI bots visit, and what they read',
			agdemo_p( 'Each visit that reaches WordPress is matched against the bot list, then charted by day and by bot, with the pages they fetch most.' )
			. agdemo_p( 'The counts are honest: cached pages and repeat fetches within an hour are not counted twice, and you can export it all as CSV.' )
		)
		. agdemo_feature_row(
			$c,
			7,
			'Agent Control',
			'Decide what AI agents may do',
			agdemo_p( 'With the WordPress Abilities API and the MCP Adapter, AI agents can run actions on your site, not just read it. Agent Control chooses which actions they can reach.' )
			. agdemo_p( 'From WordPress 7.1 it also keeps a log of every action an agent runs: which one, who, and whether it worked.' ),
			true
		)
		. agdemo_grid(
			agdemo_card(
				array(
					'icon'  => 'link',
					'title' => 'LLM Referral Tracker',
					'text'  => 'Visitors who click through from ChatGPT, Perplexity, Gemini, Claude and Copilot, and the pages they land on.',
					'class' => 'ag-card--feature',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'gauge',
					'title' => 'Content Scorer',
					'text'  => 'A 0–100 AI readability score for every post, with what to change to make it easier to quote.',
					'class' => 'ag-card--feature',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'file',
					'title' => 'llms.txt and Markdown',
					'text'  => 'llms.txt and llms-full.txt written for you, and every post served as Markdown to agents that ask.',
					'class' => 'ag-card--feature',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'plug',
					'title' => 'MCP for Agents',
					'text'  => 'Three read-only tools that let agents search your published content and read it as Markdown. Drafts and private posts are never exposed.',
					'class' => 'ag-card--feature',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'brackets',
					'title' => 'Schema and the AI Q&amp;A block',
					'text'  => 'Structured data that steps aside where Yoast SEO or Rank Math already covers a type, and a Q&amp;A block that becomes FAQ data.',
					'class' => 'ag-card--feature',
				)
			)
			. agdemo_card(
				array(
					'icon'  => 'report',
					'title' => 'Score, digests and reports',
					'text'  => 'An AI Visibility Score, email digests, and white-label reports for clients. All free.',
					'class' => 'ag-card--feature',
				)
			),
			'ag-grid--3 ag-features'
		),
		'',
		'features'
	);

	// What it won't promise ---------------------------------------------------
	$honest_item = static fn( string $title, string $text ): string => agdemo_group(
		agdemo_html( '<span class="ag-card__icon">' . agdemo_icon( 'check' ) . '</span>' )
		. agdemo_h( $title, 3, 'ag-card__title' )
		. agdemo_p( $text, 'ag-card__text' ),
		array(
			'class'  => 'ag-card ag-card--honest',
			'layout' => array( 'type' => 'default' ),
		)
	);
	$honest = agdemo_band(
		agdemo_head(
			'What it won’t promise you',
			'AI visibility is new, and a lot is sold on guesswork. AgentGarrison says plainly what it can and can’t do.'
		)
		. agdemo_grid(
			$honest_item( 'No one can make AI cite you', 'AgentGarrison shows where you stand, and what to improve. It can’t buy you a place in an answer, and nor can anyone else.' )
			. $honest_item( 'llms.txt is optional', 'It is written for you, free. But no major AI provider has said it uses it, so it is a bonus, not a ranking factor.' )
			. $honest_item( 'robots.txt is a request', 'The large AI companies say their bots follow it. The bot log shows who actually comes, so you can check.' )
			. $honest_item( 'Your data stays with you', 'No account and no tracking. Logs and scores stay in your database, and nothing leaves your server unless you turn on a feature that needs it.' ),
			'ag-grid--2'
		),
		'is-dark',
		'honest'
	);

	// Guides ------------------------------------------------------------------
	$guides = agdemo_band(
		agdemo_group(
			agdemo_head( 'Guides', 'Short, plain answers to the questions people ask before they install.' )
			. agdemo_buttons( array( array( 'All guides', $c['urls']['guides'], 'is-style-outline' ) ), 'ag-actions ag-actions--end' ),
			array(
				'class'  => 'ag-head-row',
				'layout' => array(
					'type'              => 'flex',
					'flexWrap'          => 'wrap',
					'justifyContent'    => 'space-between',
					'verticalAlignment' => 'bottom',
				),
			)
		)
		. agdemo_guides_loop( 4, 2, 'ag-posts ag-posts--grid' ),
		'is-tint',
		'guides'
	);

	// Questions -------------------------------------------------------------
	$faq = agdemo_band(
		agdemo_head( 'Questions', '', 'ag-head--center' )
		. agdemo_group(
			agdemo_qa( 'Is AgentGarrison free?', '<p>Yes. Everything on this page is in the free plugin on WordPress.org, reports included. There is no account to create and no trial.</p>' )
			. agdemo_qa( 'Do I need an AI API key?', '<p>Only for live Citation Monitor checks. Everything else runs on your own site. On WordPress 7.0 and later you connect an AI provider once, under Settings → Connectors.</p>' )
			. agdemo_qa( 'Will blocking AI bots hurt my Google rankings?', '<p>No. Blocking AI training bots does not block Googlebot. Google-Extended, which covers Google’s AI training, is a separate rule, and SEO tools such as Ahrefs and Semrush are a group of their own that you decide on.</p>' )
			. agdemo_qa( 'Can I try it without installing?', '<p>Yes. ' . $a( 'The Live Preview', $c['preview'] ) . ' opens a throwaway WordPress in your browser with AgentGarrison and sample data. Nothing is installed and nothing is saved.</p>' )
			. agdemo_qa( 'Does it work with Yoast SEO or Rank Math?', '<p>Yes. Its structured data steps aside for types they already cover, and llms.txt leaves out pages they mark noindex.</p>' )
			. agdemo_qa( 'Which WordPress versions does it need?', '<p>WordPress 6.2 or later and PHP 7.4 or later. Agent Control and MCP for Agents need WordPress 6.9, and the agent activity log needs 7.1. The dashboard shows what works on your site.</p>' ),
			array(
				'class'   => 'ag-faq',
				'content' => '820px',
			)
		),
		'',
		'faq'
	);

	// Closing ---------------------------------------------------------------
	$closing = agdemo_band(
		agdemo_h( 'Try it on your own site', 2, 'ag-title' )
		. agdemo_p( 'In your dashboard, go to Plugins → Add New and search for AgentGarrison. Or try the admin first, in your browser.', 'ag-intro' )
		. agdemo_buttons(
			array(
				array( 'Get AgentGarrison free', $c['wporg'], 'ag-btn-primary' ),
				array( 'Try the admin in your browser', $c['preview'], 'ag-btn-ghost' ),
			),
			'ag-actions ag-actions--center'
		),
		'is-dark ag-closing',
		'',
		'760px'
	);

	return $hero . $live . $features . $honest . $guides . $faq . $closing;
}

/**
 * The Guides page.
 *
 * @param array<string, mixed> $c Context.
 * @return string
 */
function agdemo_page_guides( array $c ): string {
	$head = agdemo_band(
		agdemo_p( 'Guides', 'ag-eyebrow' )
		. agdemo_h( 'AI visibility, in plain words', 1, 'ag-pagehead__title' )
		. agdemo_p( 'What AI bots do, what llms.txt is for, and how to see whether AI mentions you. Each guide points at something you can open on this site.', 'ag-intro' ),
		'is-dark ag-pagehead',
		'',
		'860px'
	);
	$list = agdemo_band( agdemo_guides_loop( 12, 2, 'ag-posts ag-posts--grid' ), '' );
	return $head . $list;
}

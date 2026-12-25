<?php
/**
 * The home page and the Blog page.
 *
 * "Two readers": every site now has people and machines reading it. The home
 * page shows both readings of this very site, and every figure on it comes
 * from the site's own responses (see measure.php and front.php).
 *
 * No comparisons with other products, no "best" claims: each feature is shown
 * doing its job on this site.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make the home and blog pages and set them as front page and posts page.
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
	// The Guides page of the first design is replaced by the blog.
	$old = (int) ( agdemo_ids()['pages']['guides'] ?? 0 );
	if ( $old && get_post( $old ) && get_post_meta( $old, '_agdemo', true ) ) {
		wp_trash_post( $old );
	}

	$home = agdemo_upsert(
		'pages',
		'home',
		array(
			'title'   => 'AgentGarrison: your site has two readers now',
			'slug'    => 'home',
			'excerpt' => 'AgentGarrison is a free WordPress plugin for the second reader of your site: see whether AI answers mention you, and choose which AI bots and agents may read or act on it.',
			'content' => agdemo_page_home( $c ),
		)
	);
	$blog = agdemo_upsert(
		'pages',
		'blog',
		array(
			'title'   => 'Blog',
			'slug'    => 'blog',
			'excerpt' => 'Articles on AI agents, AI bots and AgentGarrison.',
			'content' => '',
		)
	);

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $blog );
}

/**
 * The opening of a section: label, heading, one paragraph.
 *
 * @param string $label Small label, such as "01 · The gate".
 * @param string $title Heading (markup allowed: <em> marks the turn).
 * @param string $lede  Paragraph (markup allowed), or empty.
 * @return string
 */
function agdemo_sechead( string $label, string $title, string $lede = '' ): string {
	return agdemo_p( esc_html( $label ), 'ag-label' )
		. agdemo_h( $title, 2, 'ag-sec__title' )
		. ( '' !== $lede ? agdemo_p( $lede, 'ag-lede' ) : '' );
}

/**
 * A plain group with a class, laid out by the stylesheet.
 *
 * @param string $inner Blocks.
 * @param string $class Classes.
 * @return string
 */
function agdemo_box( string $inner, string $class ): string {
	return agdemo_group(
		$inner,
		array(
			'class'  => $class,
			'layout' => array( 'type' => 'default' ),
		)
	);
}

/**
 * The newest articles, as cards.
 *
 * @param int $count How many.
 * @return string
 */
function agdemo_blog_loop( int $count ): string {
	$card  = agdemo_dyn(
		'post-featured-image',
		array(
			'isLink'      => true,
			'aspectRatio' => '16/10',
			'className'   => 'ag-feed__image',
		)
	);
	$card .= agdemo_box(
		agdemo_dyn(
			'post-terms',
			array(
				'term'      => 'category',
				'className' => 'ag-chip',
			)
		)
		. agdemo_dyn(
			'post-title',
			array(
				'level'     => 3,
				'isLink'    => true,
				'className' => 'ag-feed__title',
			)
		)
		. agdemo_dyn(
			'post-excerpt',
			array(
				'excerptLength' => 22,
				'className'     => 'ag-feed__excerpt',
			)
		),
		'ag-feed__body'
	);
	$attrs = array(
		'queryId'   => 7,
		'query'     => array(
			'perPage'  => $count,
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
		),
		'className' => 'ag-feed ag-feed--cards',
	);
	return '<!-- wp:query' . agdemo_attrs( $attrs ) . ' --><div class="wp-block-query ag-feed ag-feed--cards">'
		. '<!-- wp:post-template {"className":"ag-feed__list","layout":{"type":"grid","columnCount":' . (int) $count . '}} -->' . $card . '<!-- /wp:post-template -->'
		. '</div><!-- /wp:query -->';
}

/**
 * The home page.
 *
 * @param array<string, mixed> $c Context.
 * @return string
 */
function agdemo_page_home( array $c ): string {
	$a       = static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $text . '</a>';
	$as_md   = add_query_arg( 'rayetun_ag_md', '1', $c['home'] );
	$get     = array( 'Get AgentGarrison free', $c['wporg'], 'ag-btn--mint' );
	$try     = array( 'Try the admin in your browser', $c['preview'], 'ag-btn--line' );
	$readas  = array( 'Read this page as an agent →', $as_md, 'ag-btn--line ag-to-agent' );

	// Hero -------------------------------------------------------------------
	$hero = agdemo_band(
		agdemo_box(
			agdemo_box(
				agdemo_p( 'A free WordPress plugin · running on this site', 'ag-label' )
				. agdemo_h( 'Your site has two readers now. <em>One of them is a machine.</em>', 1, 'ag-hero__title' )
				. agdemo_p( 'People see your pages. AI bots and agents read something else. AgentGarrison shows you what they read, lets you choose which of them may, and checks whether ChatGPT, Gemini, Claude and Perplexity mention you in their answers.', 'ag-lede' )
				. agdemo_buttons( array( $get, $readas ), 'ag-actions' )
				. agdemo_p( 'Free on WordPress.org. No account, no sign-up, and nothing sent anywhere unless you turn on a feature that needs it.', 'ag-fine' ),
				'ag-hero__text'
			)
			. agdemo_box( agdemo_shortcode( '[agdemo_specimen]' ), 'ag-hero__media' ),
			'ag-hero__grid'
		)
		. agdemo_shortcode( '[agdemo_figures]' ),
		'ag-band--ink ag-hero',
		'',
		'1240px'
	);

	// 01 The gate ------------------------------------------------------------------
	$gate = agdemo_band(
		agdemo_box(
			agdemo_box(
				agdemo_sechead(
					'01 · The gate',
					'Who knocked <em>this month.</em>',
					'Every AI bot that reached this site, read from AgentGarrison’s own log, next to what this site’s rules tell it. Training bots are asked to stay out. Search bots and assistants are welcome, so the site can still be found and quoted.'
				)
				. agdemo_p( 'robots.txt is a request, not a lock: the log shows who actually came. Bots name themselves, so these are the names they gave. Pages served from a cache are not counted.', 'ag-note' ),
				'ag-split__text'
			)
			. agdemo_box( agdemo_shortcode( '[agdemo_gate]' ), 'ag-split__media' ),
			'ag-split'
		),
		'ag-band--paper',
		'gate',
		'1240px'
	);

	// 02 Markdown for Agents -----------------------------------------------------------
	$markdown = agdemo_band(
		agdemo_box(
			agdemo_box(
				agdemo_sechead(
					'02 · Markdown for Agents',
					'Same address. <em>A clean copy for machines.</em>',
					'An AI agent doesn’t need your menus, scripts and styles. When it asks for Markdown, your site answers with the page as clean Markdown on the same address, often a small fraction of the size. People keep getting the normal page.'
				)
				. agdemo_list(
					array(
						'<strong>Content negotiation.</strong> A request with <code>Accept: text/markdown</code> gets Markdown. Nothing else changes.',
						'<strong>Discovery.</strong> A <code>&lt;link rel="alternate"&gt;</code> tag and a <code>Link</code> header point agents to the Markdown copy.',
						'<strong>A token count up front.</strong> The <code>X-Markdown-Tokens</code> header lets an agent budget before it reads.',
						'<strong>Frontmatter and limits.</strong> Title, date, author and categories on top. Drafts, private and password-protected posts are never served.',
					),
					'ag-facts'
				)
				. agdemo_p( 'Made by WordPress on your own server, on any host. Free in AgentGarrison: turn it on under Settings → Modules.', 'ag-note' )
				. agdemo_buttons( array( $readas ), 'ag-actions' ),
				'ag-split__text'
			)
			. agdemo_box( agdemo_shortcode( '[agdemo_terminal]' ), 'ag-split__media' ),
			'ag-split ag-split--center'
		),
		'ag-band--ink',
		'markdown',
		'1240px'
	);

	// 03 Citation Monitor ---------------------------------------------------------
	$cite = agdemo_band(
		agdemo_box(
			agdemo_box(
				agdemo_sechead(
					'03 · Ask the machines',
					'Does ChatGPT mention you? <em>Ask it, every week.</em>',
					'SEO tools show where you rank on Google. Citation Monitor shows whether AI assistants name your site when people ask them the questions your customers ask.'
				)
				. agdemo_list(
					array(
						'<strong>Add the questions</strong> your customers ask, in their words. Up to 25.',
						'<strong>Connect an AI provider once.</strong> On WordPress 7.0 and later, under Settings → Connectors; WordPress keeps the key.',
						'<strong>Read the answers.</strong> Whether you were mentioned, which other sites were, and how that changes week to week.',
					),
					'ag-steps',
					true
				)
				. agdemo_p( 'Until a provider is connected you see sample results, clearly marked, so you can learn the screen first. The LLM Referral Tracker then shows the people who click through from those answers.', 'ag-note' ),
				'ag-split__text'
			)
			. agdemo_box( agdemo_image( (int) ( $c['images']['scr-citations'] ?? 0 ), '', 'ag-shot', 'large' ), 'ag-split__media' ),
			'ag-split ag-split--center'
		),
		'ag-band--paper2',
		'citations',
		'1240px'
	);

	// 04 Files ------------------------------------------------------------------
	$files = agdemo_band(
		agdemo_box(
			agdemo_sechead(
			'04 · What machines read',
			'Open the files <em>a machine reads</em> on this site.',
			'Most of AgentGarrison lives in your WordPress admin. These parts are public, so you can read them here exactly as a bot would. Each one is the file this site served when it last checked itself.'
			),
			'ag-sec__head'
		)
		. agdemo_shortcode( '[agdemo_files]' ),
		'ag-band--paper',
		'files',
		'1240px'
	);

	// 05 Features ---------------------------------------------------------------------
	$pillar = static fn( string $name, string $line, array $items ): string => agdemo_box(
		agdemo_h( esc_html( $name ), 3, 'ag-pillar__title' )
		. agdemo_p( esc_html( $line ), 'ag-pillar__line' )
		. agdemo_list( $items, 'ag-pillar__list' ),
		'ag-pillar'
	);
	$features = agdemo_band(
		agdemo_box(
			agdemo_sechead(
			'05 · The control room',
			'Everything here is in <em>the free plugin.</em>',
			'Twelve modules in four groups. Turn on only what you use; logs and scores stay in your own database.'
			),
			'ag-sec__head'
		)
		. agdemo_shortcode( '[agdemo_tour]' )
		. agdemo_box(
			$pillar( 'Visibility', 'Where AI already finds you.', array( 'Citation Monitor', 'LLM Referral Tracker', 'AI Bot Analytics' ) )
			. $pillar( 'Control', 'Who gets in, and what they may do.', array( 'Bot Control', 'Agent Control', 'MCP for Agents' ) )
			. $pillar( 'Optimize', 'Pages that are easy for AI to read.', array( '<strong>Markdown for Agents</strong>', 'llms.txt Generator', 'Schema and the AI Q&amp;A block', 'Content Scorer' ) )
			. $pillar( 'Reporting', 'Proof you can share.', array( 'AI Visibility Score', 'Email digests', 'White-label reports' ) ),
			'ag-pillars'
		)
		. agdemo_buttons( array( $try, $get ), 'ag-actions' ),
		'ag-band--ink',
		'features',
		'1240px'
	);

	// 06 Plain promises -----------------------------------------------------------------
	$promise = static fn( string $title, string $text ): string => '<li><strong>' . $title . '</strong> ' . $text . '</li>';
	$honest  = agdemo_band(
		agdemo_box(
			agdemo_box(
				agdemo_sechead(
					'06 · Plain promises',
					'What it won’t <em>promise you.</em>',
					'AI visibility is new, and a lot of it is sold on guesswork. AgentGarrison says plainly what it can and can’t do.'
				),
				'ag-split__text'
			)
			. agdemo_box(
				agdemo_html(
					'<ol class="ag-promises">'
					. $promise( 'A place in AI answers.', 'Nobody can sell you that. AgentGarrison shows where you stand and what to improve.' )
					. $promise( 'That llms.txt will rank you.', 'It is written for you, free. No major AI provider has said it uses it, so it is a bonus.' )
					. $promise( 'That robots.txt is a lock.', 'It is a request. The large AI companies say their bots follow it, and the log shows who actually comes.' )
					. $promise( 'Anything that needs an account.', 'There isn’t one. Nothing leaves your server unless you turn on a feature that needs it.' )
					. '</ol>'
				),
				'ag-split__media'
			),
			'ag-split'
		),
		'ag-band--paper',
		'honest',
		'1240px'
	);

	// From the blog ------------------------------------------------------------------
	$blog = agdemo_band(
		agdemo_box(
			agdemo_box( agdemo_sechead( 'From the blog', 'Notes on AI agents <em>and the bots at your door.</em>' ), 'ag-sec__head' )
			. agdemo_buttons( array( array( 'All articles', $c['urls']['blog'] ?? $c['home'] . 'blog/', 'ag-btn--line' ) ), 'ag-actions' ),
			'ag-sec__row'
		)
		. agdemo_blog_loop( 3 ),
		'ag-band--paper2',
		'blog',
		'1240px'
	);

	// Questions ---------------------------------------------------------------------
	$faq = agdemo_band(
		agdemo_box(
			agdemo_box( agdemo_sechead( 'Questions', 'Asked <em>before installing.</em>', 'These use AgentGarrison’s own AI Q&amp;A block, so this page also sends them as FAQ structured data. You can see it under “What machines read”.' ), 'ag-split__text' )
			. agdemo_box(
				agdemo_qa( 'Is AgentGarrison free?', '<p>Yes. Everything on this page is in the free plugin on WordPress.org, reports included. There is no account to create and no trial.</p>' )
				. agdemo_qa( 'Do I need a CDN or another service for Markdown for Agents?', '<p>No. WordPress makes the Markdown copy on your own server, on any host. Turn on the module under Settings → Modules. If your host caches pages, check that its cache respects the <code>Vary: Accept</code> header the plugin sends.</p>' )
				. agdemo_qa( 'Do I need an AI API key?', '<p>Only for live Citation Monitor checks. Everything else runs on your own site. On WordPress 7.0 and later you connect an AI provider once, under Settings → Connectors.</p>' )
				. agdemo_qa( 'Will blocking AI bots hurt my Google rankings?', '<p>No. Blocking AI training bots does not block Googlebot. Google-Extended, which covers Google’s AI training, is a separate rule, and SEO tools are a group of their own that you decide on.</p>' )
				. agdemo_qa( 'Can I try it without installing?', '<p>Yes. ' . $a( 'The Live Preview', $c['preview'] ) . ' opens a throwaway WordPress in your browser with AgentGarrison and sample data. Nothing is installed and nothing is saved.</p>' )
				. agdemo_qa( 'Which WordPress versions does it need?', '<p>WordPress 6.2 or later and PHP 7.4 or later. Agent Control and MCP for Agents need WordPress 6.9, and the agent activity log needs 7.1. The dashboard shows what works on your site.</p>' ),
				'ag-split__media ag-faq'
			),
			'ag-split'
		),
		'ag-band--paper',
		'faq',
		'1240px'
	);

	// Closing ---------------------------------------------------------------------
	$closing = agdemo_band(
		agdemo_box(
			agdemo_p( 'Two readers, one plugin', 'ag-label' )
			. agdemo_h( 'Install it. Then read your own site <em>as an agent.</em>', 2, 'ag-sec__title' )
			. agdemo_p( 'In your dashboard, go to Plugins → Add New and search for AgentGarrison. Or try the admin first, in your browser.', 'ag-lede' )
			. agdemo_buttons( array( $get, $try ), 'ag-actions' ),
			'ag-sec__head'
		),
		'ag-band--ink ag-closing',
		'',
		'1240px'
	);

	return $hero . $gate . $markdown . $cite . $files . $features . $honest . $blog . $faq . $closing;
}

<?php
/**
 * The blog's first articles, in two categories: "AI agents" (how AI reads
 * and acts on the web) and "AgentGarrison" (the plugin). Each one claims
 * only what the plugin does in the version installed on this site, and
 * points at something the reader can open here.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make or update the guides.
 *
 * @param array<string, mixed> $c Context.
 * @return void
 */
function agdemo_make_articles( array $c ): void {
	$cat_agents = agdemo_category( 'AI agents', 'ai-agents', 'How AI bots and agents read, quote and act on websites, in plain words.' );
	$cat_plugin = agdemo_category( 'AgentGarrison', 'agentgarrison', 'How to use AgentGarrison, module by module.' );

	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && ! get_post_meta( $hello->ID, '_agdemo', true ) ) {
		wp_delete_post( $hello->ID, true );
	}

	$a   = static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $text . '</a>';
	$img = $c['images'];
	$day = static fn( int $ago ): string => wp_date( 'Y-m-d 09:00:00', time() - $ago * DAY_IN_SECONDS );

	$guides = array(
		'markdown' => array(
			'title'    => 'Markdown for Agents: a clean copy of every page for AI',
			'slug'     => 'markdown-for-agents',
			'category' => $cat_plugin,
			'image'    => $img['scr-markdown'] ?? 0,
			'date'     => $day( 1 ),
			'excerpt'  => 'An AI agent needs your words, not your menus and scripts. Markdown for Agents gives it a clean copy of each page, on the same address.',
			'content'  => agdemo_p( 'When a person opens a page, the browser downloads HTML: the words, plus the menus, scripts, styles and tracking that make a page look and work. An AI agent reading the page for someone needs only the words. Markdown for Agents gives it just that.' )
				. agdemo_h( 'What it does' )
				. agdemo_p( 'Turn the module on, and every post and page on your site gets a second copy in Markdown, on the same address. An agent that sends <code>Accept: text/markdown</code> gets the Markdown. A browser gets the page, exactly as before.' )
				. agdemo_h( 'How much smaller' )
				. agdemo_p( 'On this site, the article on llms.txt is [agdemo_num k="html" or="about 85 KB"] of HTML. Its Markdown copy is [agdemo_num k="md" or="under 2 KB"]: about [agdemo_num k="ratio" or="40"] times smaller, and [agdemo_num k="tokens" or="a few hundred"] tokens. The site measures this itself every hour. Fewer tokens means an agent spends less to read a page, and has more room left for the rest of your site.' )
				. agdemo_h( 'How agents find it' )
				. agdemo_list(
					array(
						'A <code>&lt;link rel="alternate" type="text/markdown"&gt;</code> tag in the page’s head, and the same link in a <code>Link</code> header.',
						'A bookmarkable address: add <code>?rayetun_ag_md=1</code> to any post or page.',
						'An <code>X-Markdown-Tokens</code> header with the size in tokens, so an agent can decide before it reads.',
						'Optional frontmatter on top: title, address, dates, author, image and categories.',
					)
				)
				. agdemo_h( 'What it never serves' )
				. agdemo_p( 'Drafts, private and password-protected posts, and anything you have left out of llms.txt. The Markdown copy is marked <code>noindex</code>, so search engines don’t list it twice, and every response carries <code>Vary: Accept</code> so caches keep the two copies apart.' )
				. agdemo_h( 'See it on this page' )
				. agdemo_p( 'Use the switch at the top of this page and choose Agent. You will see this article the way an AI agent receives it, with the real headers. From a terminal, <code>curl -H "Accept: text/markdown"</code> with this page’s address does the same.' )
				. agdemo_h( 'Turn it on' )
				. agdemo_p( 'In AgentGarrison, open Settings → Modules and switch on Markdown for Agents. Its own screen lets you choose the post types, the frontmatter and the token header, and preview any post as Markdown before an agent sees it.' ),
		),
		'agents' => array(
			'title'    => 'AI agents can act on WordPress now. Decide what they may do',
			'slug'     => 'ai-agents-can-act-on-wordpress',
			'category' => $cat_agents,
			'image'    => $img['scr-agents'] ?? 0,
			'date'     => $day( 2 ),
			'excerpt'  => 'Bots read your site. Agents can also run actions on it, through the WordPress Abilities API and MCP. Here is how to choose which ones.',
			'content'  => agdemo_p( 'Until recently, AI touched a website in one way: bots read it. Since WordPress 6.9, the Abilities API lets plugins describe the actions they offer, such as creating a draft or looking up an order, in a form AI agents understand. The MCP Adapter plugin then offers those actions to agents over the Model Context Protocol.' )
				. agdemo_h( 'Reading is not acting' )
				. agdemo_p( 'A crawler that reads a page can’t change anything. An agent that can run an Ability can. That is useful, an assistant that drafts posts or checks stock for you, and it is a reason to choose which actions are open.' )
				. agdemo_h( 'What Agent Control does' )
				. agdemo_list(
					array(
						'Choose which Abilities agents may reach over MCP: a whole category at once, or one Ability at a time. It works through WordPress’s own <code>mcp_exposed_abilities</code> filter.',
						'It is off by default, so installing AgentGarrison never changes what an existing setup exposes.',
						'From WordPress 7.1 it keeps a log of every Ability an agent runs: which one, who, from where, and whether it worked.',
					)
				)
				. agdemo_h( 'Something safe to read' )
				. agdemo_p( 'MCP for Agents adds three read-only tools: search your published content, fetch a page as Markdown, and get an overview of the site. They only return what is already public, and Agent Control governs them like any other Ability.' )
				. agdemo_h( 'Where to start' )
				. agdemo_p( 'If you don’t use the MCP Adapter, nothing is exposed and there is nothing to do yet. If you do, open Agent Control, read the list, and allow only what you would let a new assistant do on their first day.' ),
		),
		'llms' => array(
			'title'   => 'What llms.txt is, and what it isn’t',
			'slug'    => 'what-llms-txt-is',
			'image'   => $img['scr-llms'] ?? 0,
			'date'    => $day( 3 ),
			'excerpt' => 'A plain-text map of your site for AI tools. Worth having, cheap to keep, and not a way to rank in ChatGPT.',
			'content' => agdemo_p( 'llms.txt is a plain-text file at the root of a website that lists its most useful pages for AI tools. It was proposed in 2024 as a way to give language models a short, clean map of a site, without the menus, scripts and adverts of the pages themselves.' )
				. agdemo_h( 'What goes in it' )
				. agdemo_p( 'A title, a one-line summary, then lists of links with a short note for each. It is written in Markdown, so a person can read it as easily as a program. This site has one: ' . $a( 'open its llms.txt', $c['llms'] ) . ' in another tab and read along.' )
				. agdemo_h( 'What it does not do' )
				. agdemo_p( 'No major AI provider has said it reads llms.txt when it decides what to put in an answer. Their crawlers fetch your pages the usual way, and robots.txt still decides which of them may. A plugin that sells llms.txt as a way to rank in ChatGPT is selling a guess.' )
				. agdemo_h( 'Why have one anyway' )
				. agdemo_p( 'It costs nothing to keep, and some AI coding tools and agents already look for it. If the big assistants start to use it, you are ready.' )
				. agdemo_p( 'AgentGarrison writes it from your published posts and pages. It leaves out drafts, private and password-protected content, and anything Yoast SEO or Rank Math marks noindex. It also writes /llms-full.txt with the full text, and checks every 12 hours that the file still loads.' )
				. agdemo_h( 'What to look at instead' )
				. agdemo_p( 'If you want to know whether AI mentions you, ask it. ' . $a( 'Checking whether ChatGPT mentions your site', $c['posts']['citations'] ?? $c['urls']['blog'] ) . ' shows how.' ),
		),
		'bots' => array(
			'title'   => 'Block AI training bots and keep AI search',
			'slug'    => 'block-ai-training-bots-keep-ai-search',
			'image'   => $img['scr-bots'] ?? 0,
			'date'    => $day( 6 ),
			'excerpt' => 'Some AI bots train models, some power AI search, some read a page because someone asked. You can treat them differently.',
			'content' => agdemo_p( 'Not every AI bot wants the same thing. Some collect text to train future models. Some build the index that AI search answers come from. Some read a page at the moment a person asks an assistant about it. You can say yes to some and no to others.' )
				. agdemo_h( 'Three kinds of AI bot' )
				. agdemo_list(
					array(
						'<strong>Training bots</strong>, such as GPTBot, ClaudeBot and CCBot, collect pages for future models. Blocking them keeps your new content out of training from then on. It does not take back what they already have.',
						'<strong>AI search bots</strong>, such as OAI-SearchBot and PerplexityBot, build the index AI search answers come from. Block them and those answers can’t link to you.',
						'<strong>Assistant fetchers</strong>, such as ChatGPT-User, read a page because a person asked about it just then.',
					)
				)
				. agdemo_h( 'The usual choice' )
				. agdemo_p( 'Block training, allow search and assistants. You stay in AI answers, with a link back, without giving your writing to the next model. That is how this site is set up: ' . $a( 'read its robots.txt', $c['robots'] ) . ' and you will see GPTBot and ClaudeBot told <code>Disallow: /</code>, and the search bots left alone.' )
				. agdemo_h( 'How AgentGarrison does it' )
				. agdemo_p( 'Bot Control knows 30 AI bots in five groups. Allow or block a whole group with one click, or set a single bot on its own. The rules go into your robots.txt through WordPress’s own filter, so there is no file to edit. An optional X-Robots-Tag header adds <code>noai, noimageai</code> for bots that read headers.' )
				. agdemo_h( 'What robots.txt can’t do' )
				. agdemo_p( 'robots.txt is a request, not a lock. The large AI companies say their bots follow it; a scraper that ignores it will not be stopped by it. AI Bot Analytics shows which bots actually reach your pages, so you can see whether a bot you blocked keeps coming.' ),
		),
		'citations' => array(
			'title'   => 'How to check whether ChatGPT mentions your site',
			'slug'    => 'check-if-chatgpt-mentions-your-site',
			'image'   => $img['scr-citations'] ?? 0,
			'date'    => $day( 9 ),
			'excerpt' => 'SEO tools show where you rank on Google. To know whether AI assistants mention you, ask them the questions your customers ask.',
			'content' => agdemo_p( 'SEO tools tell you where you rank on Google. They don’t tell you whether ChatGPT, Gemini, Claude or Perplexity mention you when someone asks a question in your field. The direct way to find out is to ask them.' )
				. agdemo_h( 'Start with real questions' )
				. agdemo_p( 'Write down the questions your customers actually ask, in their words. “What’s the best coffee-to-water ratio?” tells you more than “coffee ratio”. Three to five questions are enough to start.' )
				. agdemo_h( 'Ask, and write down what you see' )
				. agdemo_p( 'Put each question to each assistant. Note whether your site is mentioned or linked, and which other sites are. Answers change from day to day, so one check is a snapshot, not a verdict.' )
				. agdemo_h( 'Let the plugin do the asking' )
				. agdemo_p( 'Citation Monitor does this for you on a schedule. Add your questions, and it puts them to AI assistants through an AI provider you connect, records whether your site appears and which competitors do, and keeps the history so you can see a trend.' )
				. agdemo_p( 'On WordPress 7.0 and later you connect a provider once under Settings → Connectors, and WordPress keeps the key. Until you do, you see sample results, clearly marked as samples, so you can learn the screen first.' )
				. agdemo_h( 'Then follow the clicks' )
				. agdemo_p( 'When an answer links to you and someone clicks, the LLM Referral Tracker records the visit and the page it landed on. It knows ChatGPT, Perplexity, Gemini, Claude and Copilot, including ChatGPT links that arrive with no referrer but carry <code>utm_source=chatgpt.com</code>.' ),
		),
		'visits' => array(
			'title'   => 'Which AI bots visit your site, and how to tell',
			'slug'    => 'which-ai-bots-visit-your-site',
			'image'   => $img['scr-analytics'] ?? 0,
			'date'    => $day( 12 ),
			'excerpt' => 'AI bots name themselves in every request. Here is how to read that, and why any count you get is a floor.',
			'content' => agdemo_p( 'Every request to your site carries a user-agent, a line of text in which the visitor names itself. AI bots name themselves too: GPTBot, ClaudeBot, PerplexityBot, Bytespider and many more.' )
				. agdemo_h( 'Reading the log yourself' )
				. agdemo_p( 'Your host’s access log records every user-agent. Searching it for “GPTBot” works, but it is slow, and most hosts keep the log for only a few days.' )
				. agdemo_h( 'What AgentGarrison counts' )
				. agdemo_p( 'AI Bot Analytics checks each request that reaches WordPress against 30 known AI bots, then shows visits per day, each bot’s share and the pages they fetch most. Visitors that look like bots but match nothing on the list are kept apart, so a new crawler shows up before anyone adds it. The ' . $a( 'list of AI bots on this site’s home page', $c['home'] . '#gate' ) . ' comes from that log.' )
				. agdemo_h( 'Why the numbers are a floor' )
				. agdemo_list(
					array(
						'Pages served from a cache or CDN never reach WordPress, so they are not counted.',
						'Repeat fetches of the same page within an hour count once.',
						'Bots name themselves, so a “GPTBot” visit is a claim: anyone can send that user-agent. Treat the names as what the visitor said it was.',
					)
				)
				. agdemo_p( 'That makes the numbers lower than your server log, and steadier. A spike still stands out, and AgentGarrison can email you when a bot’s daily visits run three times above its weekly average.' ),
		),
	);

	$category = array(
		'llms'      => $cat_agents,
		'bots'      => $cat_agents,
		'visits'    => $cat_agents,
		'citations' => $cat_plugin,
	);
	foreach ( $guides as $key => $guide ) {
		$guide['category'] = $guide['category'] ?? $category[ $key ] ?? $cat_plugin;
		agdemo_upsert( 'posts', $key, $guide );
	}

	// The first design's "Guides" category is no longer used.
	$old = get_term_by( 'slug', 'guides-category', 'category' );
	if ( $old && 0 === (int) $old->count ) {
		wp_delete_term( (int) $old->term_id, 'category' );
	}
}

/**
 * A category, made once.
 *
 * @param string $name        Name.
 * @param string $slug        Slug.
 * @param string $description Description (shown on its archive).
 * @return int Term ID.
 */
function agdemo_category( string $name, string $slug, string $description ): int {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term ) {
		wp_update_term( (int) $term->term_id, 'category', array( 'description' => $description ) );
		return (int) $term->term_id;
	}
	$made = wp_insert_term(
		$name,
		'category',
		array(
			'slug'        => $slug,
			'description' => $description,
		)
	);
	return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
}

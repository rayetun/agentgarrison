<?php
/**
 * Four short guides. Each one claims only what the plugin does in the
 * version installed on this site, and points at something the reader can
 * open here (this site's own llms.txt, robots.txt or bot list).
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
	$term = term_exists( 'Guides', 'category' );
	if ( ! $term ) {
		$term = wp_insert_term( 'Guides', 'category', array( 'slug' => 'guides-category' ) );
	}
	$cat = is_array( $term ) ? (int) $term['term_id'] : (int) $term;

	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && ! get_post_meta( $hello->ID, '_agdemo', true ) ) {
		wp_delete_post( $hello->ID, true );
	}

	$a   = static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $text . '</a>';
	$img = $c['images'];
	$day = static fn( int $ago ): string => wp_date( 'Y-m-d 09:00:00', time() - $ago * DAY_IN_SECONDS );

	$guides = array(
		'llms' => array(
			'title'   => 'What llms.txt is, and what it isn’t',
			'slug'    => 'what-llms-txt-is',
			'image'   => $img['shot-8'] ?? 0,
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
				. agdemo_p( 'If you want to know whether AI mentions you, ask it. ' . $a( 'Checking whether ChatGPT mentions your site', $c['posts']['citations'] ?? $c['urls']['guides'] ) . ' shows how.' ),
		),
		'bots' => array(
			'title'   => 'Block AI training bots and keep AI search',
			'slug'    => 'block-ai-training-bots-keep-ai-search',
			'image'   => $img['shot-4'] ?? 0,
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
			'image'   => $img['shot-3'] ?? 0,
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
			'image'   => $img['shot-5'] ?? 0,
			'date'    => $day( 12 ),
			'excerpt' => 'AI bots name themselves in every request. Here is how to read that, and why any count you get is a floor.',
			'content' => agdemo_p( 'Every request to your site carries a user-agent, a line of text in which the visitor names itself. AI bots name themselves too: GPTBot, ClaudeBot, PerplexityBot, Bytespider and many more.' )
				. agdemo_h( 'Reading the log yourself' )
				. agdemo_p( 'Your host’s access log records every user-agent. Searching it for “GPTBot” works, but it is slow, and most hosts keep the log for only a few days.' )
				. agdemo_h( 'What AgentGarrison counts' )
				. agdemo_p( 'AI Bot Analytics checks each request that reaches WordPress against 30 known AI bots, then shows visits per day, each bot’s share and the pages they fetch most. Visitors that look like bots but match nothing on the list are kept apart, so a new crawler shows up before anyone adds it. The ' . $a( 'live list on this site’s home page', $c['home'] . '#live' ) . ' comes from that log.' )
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

	foreach ( $guides as $key => $guide ) {
		$guide['category'] = $cat;
		agdemo_upsert( 'posts', $key, $guide );
	}
}

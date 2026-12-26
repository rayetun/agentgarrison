<?php
/**
 * Article: block AI training bots, keep AI search.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( array $c, array $h ): array {
	$a    = $h['a'];
	$post = $h['post'];

	$robots = "User-agent: GPTBot\nDisallow: /\n\nUser-agent: ClaudeBot\nDisallow: /\n\nUser-agent: CCBot\nDisallow: /\n\nUser-agent: Google-Extended\nDisallow: /\n\nUser-agent: Applebot-Extended\nDisallow: /";

	return array(
		'title'    => 'How to block AI training bots in WordPress and still appear in AI search',
		'slug'     => 'block-ai-training-bots-keep-ai-search',
		'image'    => $h['img']['scr-bots'] ?? 0,
		'date'     => $h['day']( 6 ),
		'excerpt'  => 'Some AI bots train models, some power AI search, some fetch a page because a person asked. How to tell them apart in robots.txt, and block only the ones you mean to.',
		'short'    => array(
			'AI bots do three different jobs: collecting text to train models, building the index AI search answers come from, and fetching a page because a person asked an assistant about it.',
			'Blocking training bots keeps new content out of future training sets. Blocking AI search bots keeps you out of AI search answers, links included.',
			'The usual choice is to block training and allow search and assistants. Most AI companies use separate user-agents for each job, so robots.txt can tell them apart.',
			'robots.txt is a request, not a lock. Check which bots actually visit to see whether they follow it.',
		),
		'sections' => array(
			array(
				'kinds',
				'Three kinds of AI bot',
				agdemo_p( 'It is tempting to treat “AI bots” as one thing and block them all. That throws away something most sites want: being found and linked when people ask AI assistants questions. AI companies now run separate bots for separate jobs, and each one names itself in the user-agent of its requests.' )
				. agdemo_h( 'Training bots', 3 )
				. agdemo_p( 'These collect public pages to build the datasets future language models learn from. GPTBot from OpenAI, ClaudeBot from Anthropic, CCBot from Common Crawl, whose archive many AI projects use, Bytespider from ByteDance and Meta-ExternalAgent from Meta are examples. Blocking them keeps your new and updated content out of training from then on. It does not remove anything already collected.' )
				. agdemo_h( 'AI search bots', 3 )
				. agdemo_p( 'These build the index that AI search features draw on when they answer a question with sources. OAI-SearchBot for ChatGPT search, Claude-SearchBot for Claude and PerplexityBot for Perplexity are examples. Block them, and those answers can’t cite or link to your pages.' )
				. agdemo_h( 'Assistant fetchers', 3 )
				. agdemo_p( 'These read a single page at the moment a person asks an assistant about it, for example by pasting a link into a chat. ChatGPT-User, Claude-User and Perplexity-User are examples. They behave more like a visitor’s browser than a crawler: one page, on request.' ),
			),
			array(
				'tokens',
				'Two names that are rules, not bots',
				agdemo_p( 'Two entries in most AI robots.txt lists never visit your site at all:' )
				. agdemo_list(
					array(
						'<strong>Google-Extended</strong> is a robots.txt token that Google reads. Disallowing it tells Google not to use your content to train or ground its Gemini models. It does not affect Google Search, and Googlebot keeps crawling as before.',
						'<strong>Applebot-Extended</strong> does the same for Apple: disallowing it keeps your content out of Apple’s AI training, while Applebot still crawls for search features.',
					)
				)
				. agdemo_p( 'Because they never visit, you will never see them in your logs. AgentGarrison labels them “robots.txt rule only” so nobody waits for a visit that can’t happen.' ),
			),
			array(
				'choice',
				'The usual choice: block training, allow search',
				agdemo_p( 'Most publishers who think it through land in the same place:' )
				. agdemo_table(
					array( 'Kind of bot', 'Usual choice', 'Why' ),
					array(
						array( 'Training bots', 'Block', 'Your writing doesn’t go into the next model for free.' ),
						array( 'AI search bots', 'Allow', 'AI answers can cite and link to you, which brings visitors.' ),
						array( 'Assistant fetchers', 'Allow', 'A person asked to read your page. Blocking them blocks that person.' ),
						array( 'General scrapers', 'Block', 'They collect content for uses you can’t see, with no link back.' ),
					),
					'ag-table'
				)
				. agdemo_p( 'This site is set up that way. ' . $a( 'Read its robots.txt', $c['robots'] ) . ' and you will see training bots told <code>Disallow: /</code>, while the search bots and assistant fetchers are left alone.' )
				. agdemo_p( 'There are good reasons to choose differently. A site that wants the widest reach may allow training too. A site whose content is its product, such as paid research, may block search bots as well and accept that AI answers won’t link to it. The point is to choose per job, not to block or allow “AI” as a whole.' ),
			),
			array(
				'manual',
				'Doing it by hand in robots.txt',
				agdemo_p( 'robots.txt is a plain-text file at the root of your site. Each group names a user-agent and the paths it may not fetch. To block the main training bots and nothing else, the rules look like this:' )
				. agdemo_code( $robots )
				. agdemo_p( 'WordPress makes a virtual robots.txt for you, so there is often no file to edit. Adding rules by hand means creating a real file, which then replaces the virtual one, or using a plugin that adds rules through WordPress’s <code>robots_txt</code> filter. Either way, you have to keep the list of bots current yourself, and new AI bots appear every few months.' ),
			),
			array(
				'plugin',
				'Doing it with AgentGarrison',
				agdemo_p( 'Bot Control keeps a list of 30 known AI bots, sorted into five categories: AI Trainers, AI Assistants, AI Search Engines, General Scrapers and SEO Crawlers. Each category has a plain note on what blocking it means.' )
				. agdemo_list(
					array(
						'Allow or block a whole category with one switch. Its suggested setup blocks AI Trainers and General Scrapers and allows the rest.',
						'Set any single bot on its own when it should differ from its category.',
						'The rules go into your live robots.txt through WordPress’s own filter. There is no file to edit, and your other rules stay as they are.',
						'On first setup it reads your existing robots.txt and maps any AI rules you already have onto the list.',
						'Each bot shows when it was last seen, so you can tell which ones actually visit.',
					)
				)
				. agdemo_p( 'An optional setting also sends an <code>X-Robots-Tag: noai, noimageai</code> header. These values are not part of any standard and few bots act on them, so treat the header as an extra signal, not protection.' ),
			),
			array(
				'limits',
				'What robots.txt can’t do',
				agdemo_p( 'robots.txt is a public request. The large AI companies say their bots follow it, and the ones that publish their user-agents generally do. A scraper that ignores it will not be stopped by it, and anyone can send a request that claims to be any bot.' )
				. agdemo_p( 'So check the result. ' . $post( 'visits', 'AI Bot Analytics shows which bots actually reach your pages' ) . ', and Bot Control shows when each was last seen. A bot you blocked that keeps fetching pages is a sign to look further, for example at your host’s firewall.' )
				. agdemo_p( 'Also remember the effect on answers. If you block AI search bots, you can’t expect AI search to link to you. ' . $post( 'citations', 'Checking whether AI assistants mention your site' ) . ' before and after a change shows whether it mattered.' ),
			),
		),
		'faq'      => array(
			array( 'Does blocking GPTBot remove my site from ChatGPT?', 'No. GPTBot collects training data. ChatGPT search uses OAI-SearchBot, and pages a person asks about are fetched by ChatGPT-User. Blocking GPTBot alone keeps new content out of training and leaves search and on-request reading working.' ),
			array( 'Does blocking Google-Extended hurt my Google rankings?', 'No. Google-Extended is a robots.txt token that only controls whether Google uses your content for its Gemini models. Google Search crawls with Googlebot, which it doesn’t affect.' ),
			array( 'Can I remove my content from data already collected?', 'Not with robots.txt. Blocking only affects future visits. Some AI companies offer separate opt-out or removal requests; check each one’s own documentation.' ),
			array( 'Do AI bots really follow robots.txt?', 'The large AI companies say their published bots do. Bots that hide their identity or ignore the rules are not stopped by robots.txt. Bot analytics shows whether a blocked bot keeps visiting.' ),
			array( 'How often do new AI bots appear?', 'Every few months a new crawler or a new user-agent for an existing company shows up. A maintained list saves you tracking them by hand.' ),
		),
	);
};

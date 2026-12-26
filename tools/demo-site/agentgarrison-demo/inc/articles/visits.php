<?php
/**
 * Article: which AI bots visit your site.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( array $c, array $h ): array {
	$a    = $h['a'];
	$post = $h['post'];

	$log = '203.0.113.7 - - [21/Dec/2026:09:14:02 +0000] "GET /what-llms-txt-is/ HTTP/1.1" 200 18342 "-" "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; GPTBot/1.2; +https://openai.com/gptbot"';

	return array(
		'title'    => 'Which AI bots visit your WordPress site, and how to tell',
		'slug'     => 'which-ai-bots-visit-your-site',
		'image'    => $h['img']['scr-analytics'] ?? 0,
		'date'     => $h['day']( 12 ),
		'excerpt'  => 'AI bots name themselves in every request. How to find them in your logs, how to count them in WordPress, and why any count you get is a floor, not a total.',
		'short'    => array(
			'Every request to your site carries a user-agent, a line in which the visitor names itself. AI bots such as GPTBot, ClaudeBot and PerplexityBot name themselves there.',
			'You can search your host’s access log for those names, but logs are slow to read and most hosts keep them for days, not months.',
			'AgentGarrison’s AI Bot Analytics counts visits from 30 known AI bots inside WordPress, shows trends and top pages, and keeps unknown crawlers apart so new ones stand out.',
			'Every count is a floor: cached pages never reach WordPress, repeat fetches count once an hour, and a user-agent is a claim anyone can make.',
		),
		'sections' => array(
			array(
				'ua',
				'How AI bots identify themselves',
				agdemo_p( 'When any program requests a page, it sends a few lines of headers with the request. One of them, the user-agent, says what the program is. Browsers send a long string naming the browser and system. Well-behaved bots send their own name and, usually, a link to a page that explains them.' )
				. agdemo_p( 'A visit from OpenAI’s training crawler looks like this in a server log:' )
				. agdemo_code( $log )
				. agdemo_p( 'The last quoted part is the user-agent. The name to look for is <code>GPTBot</code>. Other AI bots work the same way: <code>ClaudeBot</code>, <code>PerplexityBot</code>, <code>OAI-SearchBot</code>, <code>Bytespider</code>, <code>CCBot</code>, <code>Meta-ExternalAgent</code> and many more. ' . $post( 'bots', 'What each kind of AI bot does' ) . ' is a separate question, and it decides which ones you might block.' ),
			),
			array(
				'logs',
				'Option 1: read your server’s access log',
				agdemo_p( 'Your host records every request in an access log. Most hosting panels let you download it, and on a server you can search it directly:' )
				. agdemo_code( 'grep -c "GPTBot" access.log' )
				. agdemo_p( 'That counts lines that mention GPTBot. It works, and it sees everything, including requests a cache answered. The drawbacks are practical:' )
				. agdemo_list(
					array(
						'Most shared hosts keep logs for a few days, so you can’t see a trend over months.',
						'You have to know every bot name to search for, and the list changes.',
						'Raw lines don’t tell you which pages matter, or whether this week is unusual.',
					)
				)
				. agdemo_p( 'For a one-off look, the log is fine. For an ongoing picture, you want the counting done for you.' ),
			),
			array(
				'plugin',
				'Option 2: count them inside WordPress',
				agdemo_p( 'AI Bot Analytics in AgentGarrison checks each request that reaches WordPress against a list of 30 known AI bots and records the ones that match. Then it shows:' )
				. agdemo_list(
					array(
						'Visits per day over 7, 30 or 90 days, as a timeline and as each bot’s share.',
						'The pages AI bots fetch most, which shows what they find most useful on your site.',
						'When each bot was last seen, next to its rule in Bot Control.',
						'A CSV export of the raw visits, for your own analysis.',
					)
				)
				. agdemo_p( 'Visitors that look like bots but match nothing on the list are counted separately, as unknown crawlers. When a new AI crawler appears, you see it there before anyone adds it to a list.' )
				. agdemo_p( 'The ' . $a( 'list of AI bots on this site’s home page', $c['home'] . '#gate' ) . ' comes from that log. It shows the bots that visited this demo recently, live.' ),
			),
			array(
				'floor',
				'Why every count is a floor',
				agdemo_p( 'It is better to understand what a count leaves out than to trust a big number. AgentGarrison’s counts are deliberately conservative:' )
				. agdemo_list(
					array(
						'<strong>Caches hide visits.</strong> A page served by a caching plugin or a CDN never reaches WordPress, so WordPress can’t count it. On a heavily cached site, many bot visits are invisible from inside.',
						'<strong>Repeats count once.</strong> A bot that fetches the same page several times within an hour counts once, so a crawler stuck in a loop doesn’t inflate the figures.',
						'<strong>Names are claims.</strong> Anyone can send a request that says it is GPTBot. The analytics record what each visitor said it was. Some AI companies publish the IP addresses their bots use, which lets you check a suspicious visitor by hand.',
					)
				)
				. agdemo_p( 'That makes the numbers lower than your server log, and steadier. Changes still stand out, which is what you need them for.' ),
			),
			array(
				'spikes',
				'Spotting unusual activity',
				agdemo_p( 'Most AI bots visit at a steady pace. A sudden jump can mean a new crawl, a bot that ignores its own limits, or someone using a bot’s name as cover. AgentGarrison compares each bot’s visits in the last 24 hours with its average day over the past week, and can email you when a bot runs at more than three times its usual rate.' )
				. agdemo_p( 'Busy crawlers can also strain a database. The analytics limit how many visits are written per minute and cap the size of their tables, so a misbehaving bot can’t fill your database. Old data is pruned after 90 days by default.' ),
			),
			array(
				'liars',
				'Catching bots that ignore the rules',
				agdemo_p( 'A user-agent only tells you what a bot claims. To find bots that ignore robots.txt, AgentGarrison’s honeypot adds a hidden trap address to your site and disallows it in robots.txt. No person sees the link, and no crawler that follows robots.txt will request it. Anything that does is a bot ignoring the rules, whatever name it gives.' )
				. agdemo_p( 'Hits are logged with the rest of your bot data. An optional setting, off by default, can refuse further requests from an address that keeps hitting the trap.' ),
			),
			array(
				'use',
				'What to do with the numbers',
				agdemo_list(
					array(
						'<strong>Check your rules work.</strong> If you blocked a bot and it keeps fetching pages, it is ignoring robots.txt or someone is using its name. Look at your host’s firewall for those.',
						'<strong>See what AI reads.</strong> The top pages list shows which content AI systems fetch most. Those are the pages to keep accurate and current.',
						'<strong>Connect it to visits.</strong> Bots reading is one half. ' . $post( 'citations', 'Whether AI answers mention you, and send visitors' ) . ' is the other.',
						'<strong>Give them less to read.</strong> If AI agents fetch your pages often, ' . $post( 'markdown', 'a clean Markdown copy' ) . ' saves them most of the bytes.',
					)
				),
			),
		),
		'faq'      => array(
			array( 'How can I see which AI bots crawl my site?', 'Search your server’s access log for bot names such as GPTBot, ClaudeBot and PerplexityBot, or use a plugin that counts them inside WordPress and keeps the history.' ),
			array( 'Why does my analytics tool not show AI bots?', 'Tools that count visits with JavaScript, which most do, never see bots, because bots don’t run the script. You need server-side counting, from the access log or from inside WordPress.' ),
			array( 'Is a visit from “GPTBot” always really from OpenAI?', 'Not always. The user-agent is a claim, and anyone can send it. Some AI companies publish the IP ranges their bots use, so you can check a suspicious visitor.' ),
			array( 'Why are the plugin’s numbers lower than my server log?', 'Pages served from a cache never reach WordPress, and repeat fetches of a page within an hour count once. The plugin’s figures are a floor, and steadier for spotting changes.' ),
			array( 'Will counting bots slow my site down?', 'The check is a quick match against a short list. Writes are rate-limited per minute and tables are capped, so a busy crawler can’t flood the database.' ),
		),
	);
};

<?php
/**
 * Article: Markdown for Agents.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( array $c, array $h ): array {
	$a    = $h['a'];
	$post = $h['post'];

	return array(
		'title'    => 'Markdown for Agents: serve AI agents a clean copy of every WordPress page',
		'slug'     => 'markdown-for-agents',
		'image'    => $h['img']['scr-markdown'] ?? 0,
		'date'     => $h['day']( 1 ),
		'excerpt'  => 'AI agents need your words, not your menus and scripts. How to give them a clean Markdown copy of every WordPress page on the same address, and why it matters.',
		'short'    => array(
			'An AI agent that reads a web page pays for every token of HTML it downloads, including menus, scripts and styles it has no use for.',
			'Markdown for Agents answers a request that asks for <code>text/markdown</code> with the page as clean Markdown, on the same address. Browsers still get the normal page.',
			'On this site an article is [agdemo_num k="html" or="tens of kilobytes"] of HTML and [agdemo_num k="md" or="a couple of kilobytes"] of Markdown, measured every hour.',
			'It runs on your own WordPress server, on any host, with no extra service. It is free and off until you turn it on.',
		),
		'sections' => array(
			array(
				'why',
				'Why AI agents struggle with ordinary web pages',
				agdemo_p( 'A web page is written for two audiences at once. People see the words and pictures. The browser gets everything needed to draw them: the HTML structure, navigation menus, footer links, cookie notices, script tags, inline styles, tracking code and often a few kilobytes of JSON for the theme. A typical WordPress article sends many times more markup than writing.' )
				. agdemo_p( 'That works for browsers. It works badly for AI agents. When someone asks an assistant to read a page, compare two products or summarise an article, the agent fetches the page and feeds it to a language model. Language models read text as tokens, small pieces of words, and every token costs time and money and uses up the model’s context window, the limited amount of text it can hold at once.' )
				. agdemo_p( 'So an agent that downloads 60 KB of HTML to get 2 KB of writing has three problems:' )
				. agdemo_list(
					array(
						'<strong>Cost.</strong> It spends most of its token budget on markup it throws away.',
						'<strong>Room.</strong> A long page can push the useful part out of the context window, or leave little room for the next page.',
						'<strong>Mistakes.</strong> The agent has to guess which text is the article and which is a menu, a related-posts widget or a footer. It sometimes guesses wrong.',
					)
				)
				. agdemo_p( 'Agents already handle this by stripping HTML themselves, with mixed results. A site that offers a clean copy on request removes the guessing.' ),
			),
			array(
				'what',
				'What Markdown for Agents does',
				agdemo_p( 'Markdown for Agents is a module in AgentGarrison. Turn it on, and every published post and page on your site can be served in two forms from the same address:' )
				. agdemo_list(
					array(
						'A browser asks for HTML, as it always has, and gets your page exactly as before.',
						'An AI agent that sends <code>Accept: text/markdown</code> in its request gets the same content as Markdown: the title, headings, paragraphs, lists, links, images, quotes and code, with the theme, menus and scripts left out.',
					)
				)
				. agdemo_p( 'This is called content negotiation. It has been part of HTTP since the 1990s: the client says which formats it prefers, and the server picks one. Nothing about your URLs changes, and nothing is published at a second address that search engines could mistake for a copy.' )
				. agdemo_p( 'Markdown is a good format for this because it is plain text with light marks for structure. A <code>#</code> starts a heading, a <code>-</code> starts a list item, and links stay links. Language models read it well, and a person can read it too.' ),
			),
			array(
				'size',
				'How much smaller the Markdown copy is',
				agdemo_p( 'This site measures its own pages every hour. Right now the article on llms.txt is [agdemo_num k="html" or="tens of kilobytes"] as HTML and [agdemo_num k="md" or="a couple of kilobytes"] as Markdown. That is about [agdemo_num k="ratio" or="many"] times smaller, and roughly [agdemo_num k="tokens" or="a few hundred"] tokens.' )
				. agdemo_p( 'How much you save depends on your theme and the page. A short article on a heavy theme shrinks the most, because nearly all of its weight is the theme. A very long article on a light theme shrinks less, because more of it is writing. Across ordinary WordPress sites, expect the Markdown to use several times fewer tokens than the HTML, and often far more than that.' )
				. agdemo_p( 'AgentGarrison works out the size in tokens for each copy and sends it in an <code>X-Markdown-Tokens</code> header. The figure is an estimate, about four characters per token, which is close enough for an agent to decide whether to read the whole page.' ),
			),
			array(
				'discover',
				'How agents find the Markdown copy',
				agdemo_p( 'An agent that already asks for Markdown gets it with no extra step. For agents that don’t, AgentGarrison announces the Markdown copy in three standard ways:' )
				. agdemo_list(
					array(
						'A <code>&lt;link rel="alternate" type="text/markdown"&gt;</code> tag in the head of each page, the same pattern sites use for RSS feeds.',
						'The same link in a <code>Link</code> HTTP header, so an agent can find it from the response headers alone.',
						'A plain address you can share or bookmark: add <code>?rayetun_ag_md=1</code> to any post or page.',
					)
				)
				. agdemo_p( 'You can test any page from a terminal. Ask for Markdown, and look at the headers that come back:' )
				. agdemo_code( 'curl -sI -H "Accept: text/markdown" ' . ( $c['posts']['markdown'] ?? $c['home'] ) )
				. agdemo_p( 'You should see <code>content-type: text/markdown</code>, an <code>x-markdown-tokens</code> figure and <code>vary: Accept</code>. Drop the <code>-I</code> to see the Markdown itself.' ),
			),
			array(
				'inside',
				'What the Markdown copy contains',
				agdemo_p( 'Each copy starts, if you want it to, with a short block of frontmatter: a few lines of YAML with the title, the address, the publish and update dates, the author, the featured image, and the categories and tags. Agents use it to quote a page correctly and to tell how fresh it is. You can turn the frontmatter off on the module’s screen.' )
				. agdemo_p( 'Then comes the content, converted from the HTML your blocks produce. Headings keep their levels, lists keep their nesting, links keep their addresses, images keep their alt text, and code blocks stay code. AgentGarrison does the conversion itself, with no outside library and no outside service.' )
				. agdemo_p( 'The converted copy is kept for a day and rebuilt as soon as you update the post, so serving it costs almost nothing.' ),
			),
			array(
				'never',
				'What it never serves',
				agdemo_p( 'The Markdown copy follows the same rules as the rest of AgentGarrison:' )
				. agdemo_list(
					array(
						'Drafts, private posts and password-protected posts are never served as Markdown.',
						'A post you have excluded from llms.txt is excluded here too, with the same checkbox.',
						'Only the post types you choose are served. Posts and pages are the default.',
					)
				)
				. agdemo_p( 'Every Markdown response is marked <code>noindex</code>, so search engines never list it as a second copy of your page, and every response, HTML or Markdown, carries <code>Vary: Accept</code>, which tells caches to keep the two versions apart.' ),
			),
			array(
				'caching',
				'If your site uses page caching',
				agdemo_p( 'Most caching plugins and CDNs store one copy of each address. If a cache stores the Markdown copy and then hands it to a person, or the HTML to an agent that asked for Markdown, the negotiation breaks. The <code>Vary: Accept</code> header exists to prevent exactly that, and well-behaved caches respect it.' )
				. agdemo_p( 'After turning the module on, test one cached page twice: once with the curl command above and once in a browser. If the browser shows Markdown, or curl shows HTML, set your cache to respect <code>Vary: Accept</code>, or to skip requests that ask for <code>text/markdown</code>. This site runs behind a CDN, and the test passes.' ),
			),
			array(
				'setup',
				'How to turn it on',
				agdemo_list(
					array(
						'Install AgentGarrison from ' . $a( 'WordPress.org', $c['wporg'] ) . ' and activate it.',
						'Open AgentGarrison, then Settings, then Modules, and switch on Markdown for Agents.',
						'Open the Markdown for Agents screen. Choose the post types to serve, and whether to add frontmatter and the token header.',
						'Pick a post in the preview and check the Markdown and its size before any agent sees it.',
						'Run the curl test against one of your own pages.',
					),
					'',
					true
				)
				. agdemo_p( 'That is all. There is no account, no key and no outside service. The Markdown is made on your server, from your content, when an agent asks for it.' ),
			),
			array(
				'try',
				'See it on this page',
				agdemo_p( 'Every article on this site has a second copy. Use the Human and Agent switch at the top of the page and choose Agent: you will see this article as an agent receives it, with the real response headers and the measured sizes. The ' . $a( 'home page', $c['home'] . '#markdown' ) . ' does the same for a whole page.' )
				. agdemo_p( 'Markdown for Agents pairs well with ' . $post( 'llms', 'an llms.txt file' ) . ', which lists your most useful pages for AI tools, and with ' . $post( 'agents', 'MCP for Agents' ) . ', which lets an agent fetch a page as Markdown through the Model Context Protocol instead of the web.' ),
			),
		),
		'faq'      => array(
			array( 'Does serving Markdown to AI agents hurt my SEO?', 'No. Search engines ask for HTML and get exactly the page they got before. The Markdown copy is only sent when a request asks for it, and it is marked noindex, so it is never listed as a duplicate.' ),
			array( 'Do I need a CDN or another service?', 'No. WordPress makes the Markdown copy on your own server, on any host. If you do use a CDN or a caching plugin, check that it respects the Vary: Accept header.' ),
			array( 'Which AI agents ask for Markdown?', 'Asking for Markdown is still new, so support differs from agent to agent. Any agent can send Accept: text/markdown, follow the alternate link in the page head, or open the ?rayetun_ag_md=1 address. Agents that only ask for HTML keep getting HTML.' ),
			array( 'Will it change how my pages look to visitors?', 'No. People’s browsers ask for HTML, so they see your theme exactly as before.' ),
			array( 'Can I keep some pages out of the Markdown copy?', 'Yes. Untick the post type on the module’s screen, or use the per-post option that excludes a post from llms.txt. Drafts, private and password-protected posts are never served.' ),
			array( 'Does it work with page builders?', 'It converts the HTML that WordPress renders for the post content, so it works with the block editor and with builders that output standard HTML. Preview a few pages on the module’s screen to check.' ),
		),
	);
};

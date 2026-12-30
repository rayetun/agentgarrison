<?php
/**
 * Article: what llms.txt is.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return static function ( array $c, array $h ): array {
	$a    = $h['a'];
	$post = $h['post'];

	$sample = "# Example Bakery\n\n> A family bakery in Leeds. Sourdough, pastries and celebration cakes, baked daily.\n\nWe open at 7am, Tuesday to Sunday. Orders for cakes need three days’ notice.\n\n## Shop\n\n- [Order a cake](https://example.com/cakes/): sizes, flavours and prices\n- [Opening hours](https://example.com/hours/): including bank holidays\n\n## Guides\n\n- [Storing sourdough](https://example.com/storing-sourdough/): how to keep a loaf fresh for a week\n\n## About\n\n- [Our story](https://example.com/about/): how the bakery started";

	return array(
		'title'    => 'What llms.txt is, what it isn’t, and how to add one to WordPress',
		'slug'     => 'what-llms-txt-is',
		'image'    => $h['img']['scr-llms'] ?? 0,
		'date'     => $h['day']( 3 ),
		'excerpt'  => 'llms.txt is a plain-text map of your site for AI tools. What goes in it, what it can and can’t do for you, and how to keep one up to date in WordPress.',
		'short'    => array(
			'llms.txt is a Markdown file at the root of a site that lists its most useful pages for AI tools, with a short note for each.',
			'It was proposed in September 2024 at llmstxt.org. It is a proposal, not a web standard, and no major AI provider has said it uses the file to choose what goes in its answers.',
			'It is cheap to keep and some AI tools already read it, so it is worth having. It is not a way to rank in AI answers.',
			'AgentGarrison writes it from your published content, keeps it current, and checks twice a day that it still loads.',
		),
		'sections' => array(
			array(
				'what',
				'What llms.txt is',
				agdemo_p( 'llms.txt is a plain-text file that lives at the root of a website, at an address like <code>example.com/llms.txt</code>. It gives AI tools a short, clean map of the site: what the site is, and which pages matter most, without the menus, scripts and adverts of the pages themselves.' )
				. agdemo_p( 'The idea was published in September 2024 at llmstxt.org, and the page now describes version 2.1 of the proposal, revised after two years of real use. Its starting point is a real limit of language models: they can only hold so much text at once, and turning a whole website of HTML into something useful is slow and error-prone. A curated list, written in Markdown, is quick for a model to read and easy for a person to check.' )
				. agdemo_p( 'This site has one. ' . $a( 'Open its llms.txt', $c['llms'] ) . ' in another tab and read along.' ),
			),
			array(
				'format',
				'What goes in the file',
				agdemo_p( 'The proposal sets out a simple order. Only the first line is required:' )
				. agdemo_list(
					array(
						'An H1 with the name of the site or project.',
						'A short summary in a blockquote: one or two sentences that say what the site is.',
						'If your links are relative, an optional <code>Base URL:</code> line tells tools what they are relative to.',
						'Optional paragraphs, lists or H3 subheadings with any detail a model should know before reading further. H1 and H2 are kept for the title and the sections.',
						'Sections under H2 headings, each a list of links in the form <code>[name](url): note</code>.',
					)
				)
				. agdemo_p( 'A small bakery’s file might look like this:' )
				. agdemo_code( $sample )
				. agdemo_p( 'Many sites also publish <code>/llms-full.txt</code>, a companion file with the full text of the listed pages in one document, for tools that want everything at once.' ),
			),
			array(
				'robots',
				'How it differs from robots.txt and a sitemap',
				agdemo_p( 'Three files at the root of a site sound alike and do different jobs:' )
				. agdemo_table(
					array( 'File', 'Who reads it', 'What it says' ),
					array(
						array( '<code>robots.txt</code>', 'Crawlers, including AI bots', 'Which bots may fetch which parts of the site. It is a set of rules.' ),
						array( '<code>sitemap.xml</code>', 'Search engines', 'Every address you want indexed, with update dates. It is a complete list.' ),
						array( '<code>llms.txt</code>', 'AI tools that choose to look for it', 'The pages that matter most, with a note on each. It is a short, curated guide.' ),
					),
					'ag-table'
				)
				. agdemo_p( 'llms.txt doesn’t grant or deny access. A bot you block in robots.txt is still blocked, whatever llms.txt lists. If access is what you want to control, see ' . $post( 'bots', 'how to block AI training bots and keep AI search' ) . '.' ),
			),
			array(
				'limits',
				'What llms.txt does not do',
				agdemo_p( 'This is where a lot of advice goes wrong. As of today, no major AI provider has said that it reads llms.txt when it decides what to put in an answer or which sources to cite. Their crawlers fetch your pages the usual way, and robots.txt still decides which of them may.' )
				. agdemo_p( 'So an llms.txt file will not, on its own, get you mentioned by an AI assistant, raise you in AI search results or bring visitors. Anyone who sells it as a way to rank in AI answers is selling a guess. If being mentioned is your goal, measure it directly: ' . $post( 'citations', 'here is how to check whether ChatGPT mentions your site' ) . '.' ),
			),
			array(
				'why',
				'Why have one anyway',
				agdemo_list(
					array(
						'<strong>It costs nothing.</strong> Generated automatically, it takes no time to keep.',
						'<strong>Some tools already use it.</strong> AI coding assistants, documentation tools and agents that work with a site on a user’s behalf look for it, because it saves them guessing.',
						'<strong>It is a useful summary.</strong> Writing the one-line description of your site and choosing your key pages is a good exercise in itself.',
						'<strong>You are ready if adoption grows.</strong> If the large assistants start to read it, your file is already there and already current.',
					)
				),
			),
			array(
				'wordpress',
				'How to add llms.txt to WordPress',
				agdemo_p( 'You could write the file by hand and upload it to your web root. The trouble is keeping it current: every new post, changed title or deleted page makes a hand-written file a little more wrong.' )
				. agdemo_p( 'AgentGarrison generates it instead, from your published content:' )
				. agdemo_list(
					array(
						'It serves <code>/llms.txt</code> and <code>/llms-full.txt</code> straight from WordPress, always up to date.',
						'It follows the proposal’s format: H1 title, summary blockquote and <code>[name](url)</code> link lists.',
						'It leaves out drafts, private and password-protected content, posts you exclude one by one, and anything Yoast SEO or Rank Math marks noindex.',
						'You write one sentence of site context, and can add your own links and sections, or write the whole file yourself.',
						'A validator checks the file against the format and shows its size, its estimated tokens and which pages were included or left out.',
						'It adds an <code>Llms-txt:</code> line to your robots.txt, so tools that look there can find the file.',
					)
				)
				. agdemo_p( 'Some hosts send their own 404 page for any address that isn’t a real file. If yours does, an opt-in setting writes a real llms.txt to your web root instead. It is off by default.' ),
			),
			array(
				'health',
				'Keeping it healthy',
				agdemo_p( 'A file nobody looks at can break quietly: a caching rule, a security plugin or a host change can start returning an error without anyone noticing. AgentGarrison fetches your llms.txt twice a day and warns you on its dashboard if it fails to load or goes stale.' )
				. agdemo_p( 'A good file is also a short file. List the pages a newcomer would need, not every post you have published. Your sitemap already lists everything.' ),
			),
		),
		'faq'      => array(
			array( 'Is llms.txt an official standard?', 'No. It is a proposal published in September 2024 at llmstxt.org. It is not a web standard, and AI providers are free to ignore it.' ),
			array( 'Does ChatGPT read llms.txt?', 'OpenAI has not said that ChatGPT uses llms.txt to choose sources for its answers. The same is true of the other major assistants. Some smaller AI tools and agents do read it.' ),
			array( 'Will llms.txt improve my SEO?', 'No. Search engines don’t use it for ranking. Your sitemap and your pages’ own content matter for search.' ),
			array( 'What is the difference between llms.txt and llms-full.txt?', 'llms.txt is a short list of links with notes. llms-full.txt contains the full text of the listed pages in one file, for tools that want everything at once.' ),
			array( 'Can llms.txt block AI bots?', 'No. It doesn’t grant or deny access. Use robots.txt rules to tell AI bots what they may fetch.' ),
			array( 'My host returns a 404 for /llms.txt. What can I do?', 'Some hosts only serve real files from the web root. AgentGarrison has an opt-in setting that writes a real llms.txt file there and keeps it up to date.' ),
		),
	);
};

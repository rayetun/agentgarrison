<?php
/**
 * Article: AI agents can act on WordPress.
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
		'title'    => 'AI agents can act on WordPress now. Here is how to decide what they may do',
		'slug'     => 'ai-agents-can-act-on-wordpress',
		'image'    => $h['img']['scr-agents'] ?? 0,
		'date'     => $h['day']( 2 ),
		'excerpt'  => 'With the WordPress Abilities API and MCP, AI agents can run actions on your site, not just read it. What that means, and how to choose which actions are open.',
		'short'    => array(
			'Since WordPress 6.9, plugins can describe the actions they offer as Abilities. With the MCP Adapter plugin, AI agents can discover and run them over the Model Context Protocol.',
			'Reading a page changes nothing. Running an Ability can create a draft, change a setting or look up an order. That needs a decision about who may do what.',
			'Agent Control in AgentGarrison chooses which Abilities agents may reach, a category or a single Ability at a time, and from WordPress 7.1 logs every one an agent runs.',
			'It is off by default, so installing it never changes what an existing setup exposes.',
		),
		'sections' => array(
			array(
				'shift',
				'From reading to acting',
				agdemo_p( 'For most of the web’s history, software visited a website to read it. Search crawlers read pages to build an index. AI training bots read pages to collect text. Even the AI assistants that browse on a user’s behalf mostly read: they fetch a page, pull out the answer and move on. None of them could change anything on your site.' )
				. agdemo_p( 'AI agents are different. An agent is a program, usually driven by a language model, that takes a goal and carries out steps to reach it. Ask an agent to “draft a post about our spring opening hours” or “check whether order 1042 has shipped”, and it looks for tools that can do the job and uses them.' )
				. agdemo_p( 'WordPress now offers agents those tools in a standard way. That is useful, and it means site owners have a new question to answer: which actions should an AI agent be allowed to run here?' ),
			),
			array(
				'abilities',
				'What the WordPress Abilities API is',
				agdemo_p( 'The Abilities API arrived in WordPress 6.9. It gives plugins and themes one standard way to describe what they can do. Each Ability has:' )
				. agdemo_list(
					array(
						'A name, such as <code>agentgarrison/search-content</code>, and a plain description of what it does.',
						'A schema for its input and output, so a program knows exactly what to send and what it will get back.',
						'A permission check, which decides whether the current user may run it.',
						'A category that groups related Abilities.',
					)
				)
				. agdemo_p( 'Before the Abilities API, every plugin exposed its features in its own way: an admin screen here, a REST route there, a shortcode somewhere else. An AI agent had no reliable way to find out what a site could do. Now it can ask.' ),
			),
			array(
				'mcp',
				'Where MCP comes in',
				agdemo_p( 'The Model Context Protocol, MCP, is an open protocol that lets AI applications connect to outside tools and data. An MCP server lists the tools it offers. An AI client, such as a desktop assistant or a coding agent, connects to it, reads the list and calls the tools it needs.' )
				. agdemo_p( 'The MCP Adapter plugin turns a WordPress site into an MCP server. It takes the site’s Abilities and offers them to AI clients as MCP tools. Connect an assistant to your site through it, and the assistant can see and run whatever Abilities the adapter exposes, within the permissions of the user it connects as.' )
				. agdemo_p( 'If you don’t run the MCP Adapter or something like it, no Ability is offered to agents over MCP, and there is nothing to configure yet. If you do, the list of exposed Abilities is the list of things an agent can do on your site.' ),
			),
			array(
				'risk',
				'Why the list deserves a decision',
				agdemo_p( 'Most Abilities are harmless, and many are useful. An agent that can search your posts, list your products or read your opening hours can answer questions accurately. But as more plugins register Abilities, the list grows, and some entries can change things: create or edit content, change settings, send email, touch orders.' )
				. agdemo_p( 'Permissions still apply. An agent connected as an Editor can’t run an Ability that needs an Administrator. But the person who set up the connection may not have looked at every Ability that is now reachable, and a new plugin can add more without anyone noticing.' )
				. agdemo_p( 'A sensible rule is the one you would use for a new assistant on their first day: allow what they need, and add more when you trust the results.' ),
			),
			array(
				'control',
				'What Agent Control does',
				agdemo_p( 'Agent Control is AgentGarrison’s answer to that question. It sits next to Bot Control, which decides which bots may read your site, and decides which actions agents may run.' )
				. agdemo_list(
					array(
						'<strong>Exposure by category or by Ability.</strong> The screen lists every registered Ability, grouped by category. Allow or block a whole category with one switch, or set single Abilities on their own.',
						'<strong>Built on WordPress’s own hooks.</strong> A blocked Ability is marked as not available to MCP when it registers, which is what the MCP Adapter checks before it lists or runs one. Calls to a blocked Ability through an MCP tool are also refused. Nothing is patched or replaced.',
						'<strong>Off by default.</strong> Until you turn exposure control on, Agent Control changes nothing about what your site offers.',
						'<strong>An activity log.</strong> From WordPress 7.1, which reports each Ability run, Agent Control records every run: which Ability, which user, where the request came from and whether it worked. Old entries are pruned on your retention schedule.',
					)
				)
				. agdemo_p( 'The dashboard’s “What works on this site” panel shows which parts are active on your WordPress version: exposure control from 6.9, the log from 7.1.' ),
			),
			array(
				'read-only',
				'A safe starting point: read-only tools',
				agdemo_p( 'If you want agents to be able to use your site without being able to change it, AgentGarrison’s MCP for Agents module adds three read-only Abilities:' )
				. agdemo_table(
					array( 'Ability', 'What it does' ),
					array(
						array( '<code>agentgarrison/search-content</code>', 'Searches your published posts and pages and returns titles, addresses and short excerpts.' ),
						array( '<code>agentgarrison/get-page-markdown</code>', 'Returns one published page as clean Markdown, the same copy ' . $post( 'markdown', 'Markdown for Agents' ) . ' serves.' ),
						array( '<code>agentgarrison/get-site-overview</code>', 'Describes the site: its name, tagline, address and most recent published content.' ),
					),
					'ag-table'
				)
				. agdemo_p( 'They only return what is already public. Drafts, private posts, password-protected posts and posts excluded from llms.txt never appear. Agent Control governs them like any other Ability, so you can switch them off too.' ),
			),
			array(
				'steps',
				'A short checklist for site owners',
				agdemo_list(
					array(
						'Find out whether an MCP adapter is active on your site. If not, nothing is exposed over MCP yet.',
						'If it is, open AgentGarrison’s Agent Control screen and read the list of Abilities. Note which ones change things.',
						'Turn on exposure control. Allow the categories you need, block the rest, and set single Abilities where a category is too broad.',
						'Connect agents as a user with the lowest role that does the job, never as an Administrator by habit.',
						'On WordPress 7.1 or later, check the activity log after the first week. Anything you didn’t expect is a reason to tighten the list.',
						'Look again whenever you install a plugin. New plugins can register new Abilities.',
					),
					'',
					true
				),
			),
			array(
				'bots',
				'Agents and bots are different problems',
				agdemo_p( 'It helps to keep two questions apart. Which bots may <em>read</em> your site is decided by robots.txt, and ' . $post( 'bots', 'blocking AI training bots while keeping AI search' ) . ' is the usual choice. Which agents may <em>act</em> on your site is decided by the Abilities you expose and the user an agent connects as.' )
				. agdemo_p( 'AgentGarrison handles both, on two screens, so each decision stays simple. And if you want to know which bots are reading your site today, ' . $post( 'visits', 'AI Bot Analytics shows you' ) . '.' ),
			),
		),
		'faq'      => array(
			array( 'What is an Ability in WordPress?', 'An Ability is a single action a plugin or theme offers, described in a standard way: a name, a description, an input and output schema, a permission check and a category. The Abilities API arrived in WordPress 6.9.' ),
			array( 'Can AI agents change my site without my permission?', 'Only through tools your site exposes, and only within the permissions of the user the agent connects as. Without an MCP adapter, no Abilities are offered to agents over MCP. Agent Control lets you narrow the list further.' ),
			array( 'Does Agent Control need the MCP Adapter plugin?', 'Exposure control decides what the MCP Adapter offers and runs, so it matters when an adapter is active. The activity log records Ability runs reported by WordPress 7.1 and later.' ),
			array( 'Will installing AgentGarrison change what my site exposes?', 'Agent Control changes nothing until you turn exposure control on. The MCP for Agents module, on by default, registers three read-only Abilities on WordPress 6.9 and later. They only return public content, and you can switch the module off under Settings, Modules.' ),
			array( 'What does the activity log record?', 'Which Ability ran, which user ran it, where the request came from and whether it succeeded. It stays in your own database and is pruned on your retention schedule.' ),
		),
	);
};

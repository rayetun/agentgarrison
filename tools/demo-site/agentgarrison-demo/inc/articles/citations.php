<?php
/**
 * Article: check whether ChatGPT mentions your site.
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
		'title'    => 'How to check whether ChatGPT and other AI assistants mention your site',
		'slug'     => 'check-if-chatgpt-mentions-your-site',
		'image'    => $h['img']['scr-citations'] ?? 0,
		'date'     => $h['day']( 9 ),
		'excerpt'  => 'SEO tools show where you rank on Google, not whether AI assistants mention you. A practical way to find out: ask the questions your customers ask, and keep a record.',
		'short'    => array(
			'Search rankings don’t tell you whether ChatGPT, Gemini, Claude or Perplexity mention your site when someone asks a question in your field.',
			'The direct way to find out is to ask them the questions your customers ask, the way your customers ask them, and write down what you see.',
			'Answers change from day to day and from person to person, so one check is a snapshot. Repeat the same questions on a schedule and watch the trend.',
			'AgentGarrison’s Citation Monitor asks for you on a schedule and records whether you appear and which other sites do. The LLM Referral Tracker counts the visitors those answers send.',
		),
		'sections' => array(
			array(
				'why',
				'Why search rankings don’t answer this',
				agdemo_p( 'A search engine shows a list of links, and rank tracking tells you where you sit in it. An AI assistant writes an answer. It may name a few sources, link to some of them, or mention none. There is no position one, and the answer someone sees depends on how they phrased the question, what they asked before and which assistant they use.' )
				. agdemo_p( 'So the question changes from “where do I rank?” to “when someone asks about my subject, does the answer include me?” Nothing in a standard SEO report answers that, because the answer isn’t a page you can crawl. You have to ask.' ),
			),
			array(
				'questions',
				'Step 1: write the questions your customers ask',
				agdemo_p( 'Start with real questions, in your customers’ words. Look at your support emails, the questions people ask on calls, your site search log and the “people also ask” boxes in search results. Write full questions, not keywords:' )
				. agdemo_table(
					array( 'Keyword', 'Question to ask instead' ),
					array(
						array( 'coffee ratio', 'What’s a good coffee-to-water ratio for a French press?' ),
						array( 'block AI bots WordPress', 'How do I stop AI companies training on my WordPress site?' ),
						array( 'wedding cake Leeds', 'Who makes good wedding cakes in Leeds?' ),
					),
					'ag-table'
				)
				. agdemo_p( 'Three to five questions are enough to start. Mix a few kinds: a general question about your subject, a question that names your town or niche, and a question where your product would be a direct answer.' ),
			),
			array(
				'ask',
				'Step 2: ask, and write down what you see',
				agdemo_p( 'Put each question to each assistant you care about. Use a fresh chat each time, so earlier questions don’t steer the answer. For each answer, note:' )
				. agdemo_list(
					array(
						'Whether your site or brand is mentioned at all.',
						'Whether there is a link to your site, and to which page.',
						'Which other sites are mentioned or linked instead.',
						'The date, the assistant and, if shown, the model.',
					)
				)
				. agdemo_p( 'A simple spreadsheet works: one row per question, assistant and date. After a few weeks you will see patterns: questions where you always appear, questions where you never do, and sites that keep showing up in your place.' ),
			),
			array(
				'variance',
				'Why one check is not a verdict',
				agdemo_p( 'AI answers are not fixed. The same question can get a different answer an hour later, because the model samples its words, because a search step found different pages, or because the assistant was updated. Answers can also differ between people, depending on their location, their settings and their earlier chats.' )
				. agdemo_p( 'That is why the trend matters more than any single result. Ask the same questions, the same way, on a schedule, and look at how often you appear over a month, not whether you appeared today.' ),
			),
			array(
				'automate',
				'Step 3: let a plugin do the asking',
				agdemo_p( 'Asking five questions to four assistants every week is twenty chats. Citation Monitor in AgentGarrison does it for you:' )
				. agdemo_list(
					array(
						'Add up to 25 questions. Each can be up to 200 characters, the length of a real question.',
						'Choose how often to check: daily, weekly or monthly.',
						'For each question and each connected AI provider, it records whether your site appears in the answer or its sources, and which other domains appear instead.',
						'A scorecard shows how often you are cited, the status of each question and a list of the sites that appear most often in your place.',
						'The history is kept in your own database, so you can see a trend over months.',
					)
				)
				. agdemo_p( 'It asks through an AI provider you connect. On WordPress 7.0 and later you connect a provider once under Settings, Connectors, and WordPress keeps the key. On earlier versions you can add your own key for OpenAI, Anthropic or Perplexity. Until you connect one, the screen shows sample results, clearly marked as samples, so you can learn it first.' ),
			),
			array(
				'honest',
				'What an automated check can and can’t see',
				agdemo_p( 'An automated check sends your question to the provider’s API, the same models that power the assistants. It is close to what a person sees in the app, and it is not identical: the app may run a web search, use a newer model, or tailor the answer to the person asking. Treat the results as a steady, repeatable sample, not a copy of every user’s screen.' )
				. agdemo_p( 'Each question is one request per connected provider on every check, billed by the provider to your account. Five questions, checked weekly with two providers, is about forty requests a month. The limit of 25 questions keeps the bill predictable.' )
				. agdemo_p( 'For a spot check of what the apps themselves say, nothing beats asking them by hand now and then. The two methods work well together.' ),
			),
			array(
				'clicks',
				'Step 4: follow the clicks',
				agdemo_p( 'A mention is good. A visit is better. When an AI answer links to you and someone clicks, the LLM Referral Tracker records the visit and the page it landed on. It recognises visitors from ChatGPT, Perplexity, Gemini, Claude and Copilot, by the referring address and by tags such as <code>utm_source=chatgpt.com</code>, which ChatGPT adds to its links. That catches ChatGPT visits even when the browser sends no referrer.' )
				. agdemo_p( 'Each post in your post list gets an “AI Citations” count, so you can see which articles AI sends people to, and which never get a click.' ),
			),
			array(
				'improve',
				'What to do with what you find',
				agdemo_p( 'If you rarely appear, look at the pages that appear in your place. They usually answer the question directly, near the top, with specifics: numbers, names, steps. Then look at your own page for the same question. A few changes tend to help both readers and AI:' )
				. agdemo_list(
					array(
						'Answer the question in the first paragraph, then explain.',
						'Use clear headings that match the questions people ask.',
						'Include specific facts: figures, dates, names, prices.',
						'Add a short questions-and-answers section for the follow-up questions.',
						'Make sure AI search bots are allowed to read the page. ' . $post( 'bots', 'Blocking training bots doesn’t have to block search' ) . '.',
					)
				)
				. agdemo_p( 'AgentGarrison’s Content Scorer checks each post for these things and gives it a score with what to fix. Nothing guarantees a mention, but a page that answers the question clearly gives an assistant something worth citing.' ),
			),
		),
		'faq'      => array(
			array( 'Is there a way to see every time ChatGPT mentions my site?', 'No. AI companies don’t publish who their answers mention. You can sample by asking real questions on a schedule, and count the visitors who click through from AI answers.' ),
			array( 'How often should I check?', 'Weekly is a good start. Daily adds detail but costs more provider requests. What matters is checking the same questions the same way, so the trend means something.' ),
			array( 'Does Citation Monitor need an API key?', 'It needs a connected AI provider. On WordPress 7.0 and later you connect one under Settings, Connectors and WordPress keeps the key. On earlier versions you can add your own key for OpenAI, Anthropic or Perplexity.' ),
			array( 'Why do I get different answers each time I ask?', 'AI models vary their wording, may search the web differently each time, and are updated often. That is why a series of checks tells you more than one.' ),
			array( 'Can I see AI traffic in my analytics?', 'Partly. Some AI visits arrive with no referrer and look like direct traffic. The LLM Referral Tracker also reads UTM tags, which catches ChatGPT links that carry utm_source=chatgpt.com.' ),
		),
	);
};

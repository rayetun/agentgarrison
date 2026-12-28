=== AgentGarrison – AI Visibility, AEO, GEO, AI Bot & Agent Control ===
Contributors:      rayetun
Donate link:       https://wise.com/pay/me/mdrayhanu2
Tags:              ai-bot, ai-seo, geo, llms.txt, ai visibility
Requires at least: 6.2
Tested up to:      7.2
Requires PHP:      7.4
Stable tag:        1.3.2
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

See if ChatGPT, Gemini, Claude & Perplexity mention your site in their answers, and choose which AI bots can read or use it. Free, no sign-up.

== Description ==

AgentGarrison answers two questions about your WordPress site. Do AI assistants such as ChatGPT, Gemini, Claude and Perplexity mention you in their answers? And which AI bots and agents may read or act on your site?

It runs on your own site. There is no account to create, and nothing is sent anywhere unless you turn on a feature that needs it.

▶️ **Try it before you install.** The [live demo site](https://agentgarrison.rayetun.com/) runs AgentGarrison in public, and the [Live Preview sandbox](https://playground.wordpress.net/?blueprint-url=https://wordpress.org/plugins/wp-json/plugins/v1/plugin/agentgarrison/blueprint.json) opens a throwaway WordPress admin in your browser with AgentGarrison and sample data ready. Nothing is installed and nothing is saved.

**See whether AI mentions you.** Citation Monitor asks AI assistants the questions your customers ask and records whether your site appears in the answer, alongside the competitors that do. The LLM Referral Tracker shows the visitors who click through from those answers.

**Decide what AI may do on your site.** Bot Control sets which AI crawlers can read your content, so you can block AI training bots while still letting AI search bots in. Agent Control decides which site actions AI agents may run, and logs every one.

**Give AI agents a clean copy of every page.** Markdown for Agents answers agents that ask for Markdown with the page as clean Markdown, on the same address and often a small fraction of the size. Free, on your own server, on any host.

= Four things it does =

* **Visibility**: Citation Monitor, LLM Referral Tracker and AI Bot Analytics show where AI already finds you.
* **Control**: Bot Control, Agent Control and MCP for Agents decide which bots and agents get in, and what they may do.
* **Optimize**: Content Scorer, Schema, llms.txt, Markdown for Agents and the AI Q&A block make your pages easier for AI to read and quote.
* **Reporting**: an AI Visibility Score, email digests and white-label reports, all free.

Everything is modular: turn on only what you use. Analytics, logs and scores stay in your own database. On WordPress 7.0+ AI features use the core AI Client, so you connect a provider once under Settings → Connectors and WordPress keeps the credentials. Schema output steps aside when Yoast SEO or Rank Math already covers a type, so you never get duplicate markup.

---

= 🤖 AI Bot Control =

A built-in list of **30 known AI bots** in five categories: AI Trainers, AI Assistants, AI Search Engines, General Scrapers and SEO Crawlers.

* **Category-level rules** — allow or block entire categories with one click (e.g. block all AI training bots while keeping AI search bots)
* **Per-bot overrides** — fine-tune individual bots like GPTBot, ClaudeBot, or Bytespider independently of their category
* **Plain-English notes** on what blocking each category means
* **robots.txt enforcement** — rules are injected into your live `/robots.txt` automatically via WordPress's native filter
* **X-Robots-Tag header injection** — optional HTTP header block for bots that ignore robots.txt (`noai, noimageai`)
* **Import** — reads your existing `robots.txt` on first setup and maps it to the bot list
* **Per-bot "Last Seen" timestamps** — see when each bot last visited your site. Google-Extended and Applebot-Extended are robots.txt rules that Google and Apple read; they never visit, so they are labelled "robots.txt rule only"

---

= 📝 Markdown for Agents =

Serve clean, token-efficient Markdown to AI agents on your normal URLs, from your own site, free, on any host. Off by default; turn it on in Settings, Modules.

* **HTTP content negotiation**: a request with `Accept: text/markdown` gets Markdown instead of HTML on the same URL. Roughly 5 to 6 times fewer tokens.
* **Discovery**: adds a `<link rel="alternate" type="text/markdown">` tag and `Link` header, plus a bookmarkable `?rayetun_ag_md=1` URL, so agents can find the Markdown version.
* **YAML frontmatter**: optional title, URL, date, author, image, categories, and tags.
* **`X-Markdown-Tokens` header**: lets agents budget context before reading.
* **Dependency-free conversion**: keeps headings, lists, links, images, quotes and code.
* **Respects your exclusions**: honours the same per-post "exclude from llms.txt" flag, and sends `Vary: Accept` so caches stay correct.

---

= 🛡️ AI Agent Control =

With the WordPress Abilities API and the MCP Adapter plugin, AI agents can *run actions* on your site, not just read it. Agent Control is the counterpart to Bot Control: choose which Abilities agents may reach over MCP (allow or block a whole category, or single Abilities; a blocked Ability is marked as not available to MCP when it registers, and MCP tool calls to it are refused; off by default so activation never changes an existing setup), and keep a local log of every Ability run, including runs that fail and calls Agent Control refuses (which one, who, source, outcome), pruned on your retention schedule. Exposure control works from WordPress 6.9; the activity log needs WordPress 7.1, because that is when WordPress started reporting executions. The dashboard's "What works on this site" panel shows the status.

---

= 🔌 MCP for Agents =

Let AI agents *query* your published content over the Model Context Protocol, using the standard WordPress Abilities API — no scraping. Registers three read-only tools (search content, fetch a page as clean Markdown, site overview) under the `agentgarrison` namespace, so Agent Control governs them alongside every other Ability. Only already-public content is exposed — drafts, private, password-protected, and llms.txt-excluded posts never are. Activates automatically on WordPress 6.9+; a no-op on older versions.

---

= 📄 llms.txt Generator =

`llms.txt` is a proposed standard for describing your site to AI tools. Adoption is growing, but no major AI provider has confirmed using it for answers or rankings yet. AgentGarrison generates and validates it for you at no cost, so you are ready if they do. To see whether AI actually mentions you, use Citation Monitor.

* **Auto-generated at `/llms.txt` and `/llms-full.txt`** — always up to date, no manual editing. `/llms-full.txt` includes the full text of each listed page. Password-protected, private and draft content is never included
* **Customisable site context** — write one sentence describing your site; AI models use it when answering questions about your topic
* **Spec-compliant output** — H1 title, summary blockquote and `[name](url)` link lists, as llmstxt.org specifies
* **Health check** — AgentGarrison pings your llms.txt every 12 hours and alerts you on the dashboard if it returns an error or goes stale
* **Auto-respects Yoast and Rank Math noindex** — noindexed pages are automatically excluded
* **robots.txt discovery line** — automatically adds `Llms-txt:` to your robots.txt
* **Custom additions** — append your own links or sections, or write the whole file yourself
* **Validator & insights** — checks your file against the spec and shows file size, estimated tokens, and the included/excluded page breakdown
* **Static file option (opt-in)** — for hosts that 404 the virtual file (e.g. WP Engine), optionally write a real llms.txt to your web root; off by default

---

= ❓ AI Q&A Block =

A Gutenberg block for question-and-answer content, designed to be extraction-friendly for AI engines.

* **Native collapsible block**: readers see a clean, accessible question they can expand, built on the standard HTML `<details>` element (no JavaScript required on the front end).
* **Automatic FAQ structured data**: the Schema module emits it as FAQPage JSON-LD, with no duplicate schema.
* **Lightweight**: no dependencies, and invisible until you add one.

---


= 📊 AI Bot Analytics =

Know exactly which AI systems are crawling your site, how often, and which pages they're most interested in.

* **Bot identification** — matches each request that reaches WordPress against 30 known AI bots by user-agent. Bots name themselves, so treat these as claimed identities: anyone can send a GPTBot user-agent
* **Honest counts** — pages a cache or CDN serves without reaching WordPress are not counted, and repeat fetches within an hour count once, so the numbers are a floor, not inflated
* **Flood-safe** — per-minute write limits and table size caps keep a misbehaving crawler from filling your database
* **Traffic spike alerts** — email notification when any bot's 24-hour visit rate is 3× above its 7-day baseline
* **Charts** — timeline and donut charts over 7, 30 and 90 days (Chart.js, bundled locally)
* **Top pages table** — see exactly which of your pages AI bots are targeting most
* **CSV export** — download your raw bot visit data for further analysis

---

= 🔗 LLM Referral Tracker =

When someone asks ChatGPT a question and it recommends your article, that visitor clicks through to your site. AgentGarrison catches those visits.

* **Detects referrals from ChatGPT, Perplexity, Gemini, Claude, and Copilot** — via the Referer header and UTM source tags (ChatGPT tags its links `utm_source=chatgpt.com`, which is caught even when the browser sends no Referer)
* **Platform breakdown** — see which AI platform sends the most traffic and which pages get cited
* **Post list column** — an "AI Citations" count badge appears next to each article in your post list
* **CSV export** — download your full referral log

---

= ✍️ Content Readability Scorer =

AI models prefer content that is clear, well-structured, and fact-dense. The Content Scorer gives every post a 0–100 AI Readability Score across five dimensions:

1. **Answer Density (25%)** — does your content directly answer the topic in the first 150 words?
2. **Header Hierarchy (20%)** — is your H2/H3 structure logical and sequential?
3. **Fact Density (20%)** — do you include specific numbers, dates, and named entities?
4. **Reading Level (20%)** — approximate grade level optimised for AI comprehension
5. **Clarity (15%)** — penalises vague language that confuses AI models

Scores appear in a sidebar box when editing posts and pages, an "AI Score" post list column, and a bulk dashboard with filtering and pagination. Fix the lowest-scoring posts first for the fastest gains.

---

= 🗂️ Schema & Structured Data =

Help AI models and Google understand your content with a connected JSON-LD `@graph` — nodes linked by `@id` the way Yoast and Rank Math do it, which LLMs parse best.

* **Article** — applied to posts, pages, and custom post types
* **Product** — price, availability, SKU and ratings for WooCommerce
* **FAQPage** — auto-detected from question headings, paragraphs, and `<details>/<summary>` blocks, no shortcodes needed
* **HowTo** — auto-detected from "How to" titles with an ordered step list
* **BreadcrumbList** — generated from page hierarchy or primary category
* **WebSite + SearchAction** — site-wide node enabling Google's sitelinks search box
* **Speakable** — marks the title and intro for voice assistants and AI answer extraction
* **LocalBusiness** — optional node with business type, address, geo, hours, and price range for sites with a physical location
* **Organization** — declare your brand, URL, description, and logo once; it appears site-wide
* **Author (Person)** — linked to articles, with optional job title, expertise and profile links
* **Trust signals (E-E-A-T)** — editorial policies, ownership, founding date, official profiles (sameAs), and per-post "reviewed by / last reviewed"
* **Per-post control** — a Schema metabox lets you exclude any post, disable specific types, or set a content reviewer, with a live JSON-LD preview
* **Preview and validator** — see the full `@graph` for any post, check which types are emitted and which recommended properties are missing, with a link to Google's Rich Results Test

---

= 🔍 AI Visibility Score =

A single composite 0–100 score — shown on the dashboard as a ring gauge — that reflects your overall AI-readiness across five pillars: Bot Access, llms.txt quality, Analytics activity, Content Quality, and Schema setup. Grade A–F at a glance with an actionable checklist to improve each pillar.

---

= Compatible With =

Yoast SEO, Rank Math, All in One SEO, WooCommerce (products in llms.txt and Product schema), and any standard WordPress theme.

== Installation ==

1. Upload to `/wp-content/plugins/agentgarrison/` or install via Plugins → Add New
2. Activate AgentGarrison
3. Open **AgentGarrison** in your admin menu. A short setup asks which AI bots may read your site and which questions you want AI answers to mention you for
4. Check **Citation Monitor** for those questions, and **Bot Analytics** as AI crawlers arrive
5. Turn modules on or off under **Settings**, where you can also run the setup again

== Frequently Asked Questions ==

= Can I try it before installing? =
Yes. The [live demo site](https://agentgarrison.rayetun.com/) runs AgentGarrison in public. The [Live Preview sandbox](https://playground.wordpress.net/?blueprint-url=https://wordpress.org/plugins/wp-json/plugins/v1/plugin/agentgarrison/blueprint.json) boots a disposable WordPress in your browser with the plugin active and sample data seeded, so you can open every screen. Close the tab and it is gone.

= Do I need a CDN or another service for Markdown for Agents? =
No. WordPress makes the Markdown copy on your own server, on any host. Turn on Markdown for Agents under Settings, Modules. If your host caches pages, check that the cache respects the `Vary: Accept` header the plugin sends.

= Does AgentGarrison require an external account or API key? =
No. There is no AgentGarrison account, and every feature works on your own WordPress install. The only thing that needs an AI provider is a live Citation Monitor check (see below).

= Does llms.txt get me cited by AI? =
Not on its own, as far as anyone can show today. llms.txt is a proposed standard; no major AI provider has confirmed using it for answers or rankings yet. AgentGarrison generates and validates it at no cost so you are ready if they do. To see whether AI actually mentions you, use Citation Monitor.

= How accurate are the AI bot counts? =
Treat them as a floor. Page caches and CDNs such as Cloudflare can answer or block bot requests before WordPress runs, and Cloudflare blocks many AI crawlers by default. Any visitor can also claim to be GPTBot: AgentGarrison identifies bots by the name they send and does not yet check them against the AI companies' published IP ranges. Google-Extended and Applebot-Extended are robots.txt rules only and never appear in traffic.

= What is Demo Mode in Citation Monitor? =
Sample results built from your own posts so you can see how the screen works before connecting anything. They are labelled "Sample data", never count toward your score, alerts or reports, and can be cleared with one click.

= What does a live citation check cost? =
AgentGarrison charges nothing. A live check sends each tracked question once to each AI provider you connect, so any cost is your own provider's API usage. You can track up to 25 questions, which keeps that cost predictable. With the WordPress 7.0+ AI Client, AgentGarrison never sees your provider key.

= Why does Agent Control say it is not active? =
It needs the WordPress Abilities API (WordPress 6.9+), and its activity log needs WordPress 7.1+. The dashboard's "What works on this site" panel shows the status of each part and why.

= Can the honeypot lock me out? =
No. The optional soft-block never applies to logged-in users, the login page, wp-admin, AJAX, REST or cron. Behind a proxy or CDN, where many visitors share one address, it pauses itself and tells you so.

= Will this conflict with Yoast SEO or Rank Math? =
No. AgentGarrison is designed to work alongside your existing SEO plugin. The llms.txt and robots.txt modules use WordPress filter hooks and do not overwrite any files directly.

= What is llms.txt? =
llms.txt is an emerging standard (similar to robots.txt for search engines) that helps AI language models understand your site structure and prioritize your content. AgentGarrison auto-generates it and keeps it updated as you publish.

= My /llms.txt returns a 404 — how do I fix it? =
Some managed hosts (such as WP Engine and other nginx setups) try to serve any .txt request as a static file and return a 404 before WordPress runs. On the llms.txt tab, enable "Write a static llms.txt file to my site root" — AgentGarrison will write a real /llms.txt to your web root so the host serves it directly. This option is off by default; the virtual file works on most hosts. If your host's root isn't writable, ask your host to route /llms.txt through WordPress (the same nginx rule used for the virtual robots.txt), or re-save Permalinks under Settings → Permalinks. The llms.txt page shows a live health-check status so you can confirm it's resolving.

= Which AI bots does AgentGarrison track? =
AgentGarrison tracks 30 known AI bots including GPTBot, OAI-SearchBot and ChatGPT-User (OpenAI), ClaudeBot, Claude-SearchBot and Claude-User (Anthropic), PerplexityBot and Perplexity-User, Google-Extended, Bytespider (TikTok), CCBot (Common Crawl), Diffbot, Amazonbot, Applebot-Extended, YouBot, PetalBot, Meta-ExternalAgent, and more.

= Can I block AI bots from scraping my content for training? =
Yes. In Bot Control, set AI Trainers to "Block" and AgentGarrison will add the appropriate robots.txt Disallow rules. Optionally enable X-Robots-Tag header injection for bots that ignore robots.txt.

= Does AgentGarrison slow down my site? =
No. Bot detection runs only when the User-Agent matches known bot patterns — human visitors are never affected. llms.txt is served via WordPress rewrite rules. All analytics logging includes deduplication to prevent excessive DB writes.

= Is my data sent anywhere? =
By default, no. All data — bot visit logs, referrals, scores — is stored in your own WordPress database, and every core feature works with zero external requests. The only exception is the optional Citation Monitor: on WordPress 7.0+ it uses the built-in core AI Client with whatever provider you configure under Settings → Connectors, and on older sites you can add your own OpenAI or Perplexity API key. Without any provider or key, Citation Monitor runs entirely in Demo Mode using your own content. See the External Services section below for full details.

= What personal data does AgentGarrison store, and how do I comply with GDPR? =
AgentGarrison logs the IP address and User-Agent of bots that crawl your site (and, if you enable the optional Honeypot Bot Trap, any client that hits the hidden trap URL). IP addresses can be personal data, so:

* All of it is stored only in your own database and never transmitted to us or any third party.
* Bot visit records are auto-deleted after the retention period you set in AgentGarrison → Settings (90 days by default).
* The LLM Referral Tracker stores no IP addresses at all.
* AgentGarrison adds suggested text to **Settings → Privacy → Policy Guide**, and integrates with WordPress's built-in **Tools → Export/Erase Personal Data** so you can fulfil data-subject requests.

= Do I need an API key for the Citation Monitor? =
Not to try it: Demo Mode shows sample results from your own posts. For real answers, connect a provider under Settings → Connectors on WordPress 7.0+, or paste your own OpenAI, Anthropic or Perplexity key. Saved keys are never shown back in the page; you see only the last four characters.

== Screenshots ==

1. Dashboard: your AI Visibility Score, live bot activity and what works on your site.
2. Setup wizard: choose which AI bots may read your site, then add the questions you want AI answers to mention you for.
3. Citation Monitor: track questions people ask AI assistants. Sample results are clearly marked until you connect an AI provider.
4. Markdown for Agents: AI agents that ask for Markdown get a clean copy of each page on the same address, with its size in tokens.
5. Bot Control: allow or block each AI bot by category or one by one. robots.txt rules are written for you.
6. Bot Analytics: AI crawler visits over time and by bot, logged on your own server.
7. AI Referrals: people who click through to your site from ChatGPT, Perplexity, Gemini, Claude and Copilot.
8. Agent Control: choose which WordPress Abilities AI agents may use over MCP, with an activity log (WordPress 7.1+).
9. llms.txt Generator: settings, live preview, copy and download.
10. Content Scorer: every post scored for AI readability, lowest first.
11. MCP for Agents: read-only tools that let AI agents query your published content.
12. Settings: every module is free. Turn off what you don't need.

== Changelog ==

= 1.3.2 =
* Fixed: Agent Control's allow and block choices had no effect with the MCP Adapter plugin. They were applied through a filter the adapter never calls. A blocked Ability is now marked as not available to MCP when it registers, which the adapter checks for discovery, Ability info and execution. Calls to a blocked Ability through an MCP tool are also refused.
* Fixed: the activity log only recorded Ability runs that succeeded. Runs that return an error or fail output validation are now logged as "Error", and calls Agent Control refuses are logged as "Blocked".
* "Allow" never makes an Ability available that its plugin did not offer to MCP. Agent Control can only narrow what agents reach.

= 1.3.1 =
* Markdown for Agents: new "Test my site" check. Your server asks for one page as a browser and as an AI agent, then shows how much smaller the Markdown copy is, the headers the agent received, and whether a page cache mixes the two up.
* Markdown for Agents can now be turned on in the last step of the setup wizard. It stays off unless you tick it.
* Fixed: pages served as Markdown sent the `Vary: Accept` header twice.
* Fixed: words ran together where blocks met (for example "GuidesAI visibility") in llms.txt descriptions, llms-full.txt, the Content Scorer, the Citation Monitor samples and the MCP tools. Paragraphs and list items are now kept apart, and shortcodes are removed.
* Citation Monitor and AI assists: updated the OpenAI model (gpt-4o-mini shuts down on 14 January 2027) and the Perplexity model (the old one was retired, so Perplexity checks had stopped working). Developers can change the model with the `rayetun_ag_openai_model`, `rayetun_ag_anthropic_model` and `rayetun_ag_perplexity_model` filters.
* A failed provider request now says why, for example an invalid key or an unknown model.
* New plugin icon.

= 1.3.0 =
Trust and clarity release. No new modules; existing ones are safer, more honest and easier to understand.

* Security — password-protected posts are never exposed to AI tools: they are kept out of llms.txt, llms-full.txt, /llms-docs/ pages, Markdown for Agents, FAQ/HowTo schema and the MCP tools.
* Security — saved AI provider keys are no longer printed into the Citation Monitor page; you see "Saved — ends in …abcd" and can replace or remove a key.
* Security — the optional honeypot soft-block can no longer lock out the site owner (logged-in users, login, admin, AJAX, REST and cron are exempt) and pauses itself behind a proxy or CDN.
* Reliability — per-minute write limits, one honeypot record per address per hour, and table size caps stop a misbehaving crawler from flooding the database.
* Cost control — Citation Monitor tracks up to 25 questions of up to 200 characters, so live checks have a predictable provider cost.
* llms-full.txt now contains the full text of each listed page (it was the same as llms.txt). The llms.txt routes no longer redirect to a trailing slash on some hosts.
* Referral Tracker now recognises ChatGPT's `utm_source=chatgpt.com` tag, catching ChatGPT visits that arrive without a Referer.
* Clearer admin: the sidebar is grouped into Visibility, Control, Optimize and Reporting; the dashboard shows the top 3 fixes and a "What works on this site" compatibility panel; Citation Monitor labels sample data plainly; Analytics explains how visits are counted.
* Agent Control explains that its activity log needs WordPress 7.1 when the Abilities API is present but older.
* Bot list: added OAI-SearchBot, Claude-SearchBot, Claude-User and Perplexity-User (now 30 bots). Google-Extended and Applebot-Extended are labelled as robots.txt rules, since they never visit.
* Fixed text showing HTML codes such as `&#8217;`, `&hellip;` or `&gt;`: in post titles across the admin screens, in llms.txt and llms-full.txt, in the llms.txt preview (Copy and Download now save clean text) and in the Markdown preview. MCP tools return plain titles.
* New setup wizard: choose which AI bots may read your site, then add the questions you want AI answers to mention you for. The old llms.txt steps are gone (the file is created automatically). "Strict" no longer blocks SEO tools. Run it again from Settings.
* The llms.txt screen shows your current file as soon as it opens.
* Clearer AI provider status when the WordPress AI Client has no provider connected.
* The score and llms.txt-exclude boxes now appear only on post types where they apply (not on WooCommerce products).
* Accessibility: visible keyboard focus, labelled navigation, current-page and pressed states, and announced save messages. All admin strings are translatable.
* Deactivation now clears every scheduled task; uninstall also removes AgentGarrison's transients.
* A one-time, dismissible review request appears on AgentGarrison screens only, after a week of real use.
* Tested up to WordPress 7.2.

= 1.2.2 =
* Fix — the "AI Score" and "AI Citations" list columns are now limited to the blog Posts screen. They were also being added to other post-type lists (such as the WooCommerce Products table), where they appeared as a broken, narrow empty column.

= 1.2.1 =
* Fix — MCP for Agents: the screen now correctly detects an active MCP Adapter. It previously showed "No MCP Adapter detected" on the admin page even when the adapter was installed, because the check only ran during REST requests.
* Polished the Registered Tools list on the MCP for Agents screen.

= 1.2.0 =
* New module — MCP for Agents: registers your published content as read-only WordPress Abilities (search content, page-as-Markdown, site overview) so AI agents can query your site over MCP. Governed by Agent Control and exposes only already-public content.
* llms.txt — change history & drift alerts: logs a snapshot each time your llms.txt changes or its reachability flips, shown on the llms.txt screen, and emails you if the file breaks or unexpectedly loses a large share of its pages.
* Analytics — unknown-crawler detection: flags bot-like visitors that crawl several pages but match no known bot (a possible new AI crawler), shown on the Analytics screen. Records the user-agent only, never an IP.
* AI assists (optional): "Suggest with AI" drafts your llms.txt site summary, and "Get AI fixes" suggests concrete edits to raise a post's AI-readability score — both using your own configured AI provider (core AI Client on WP 7.0+, or a BYO key), only when clicked.
* Renamed to "AI Visibility, AEO, GEO, AI Bot & Agent Control" to reflect what the plugin now does across AI search. Same plugin, same slug, no settings change.

= 1.1.0 =
* New module — AI Agent Control: governs which site Abilities are exposed to AI agents over MCP (WordPress 7.1 Abilities API), with category-level and per-Ability allow/block controls (grouped like Bot Control) and a master exposure switch that is off by default. Non-invasive — it never alters exposure unless you opt in to managing it.
* New — Agent Activity Log: records every Ability an AI agent executes on your site (Ability, actor, source, outcome), stored locally and pruned on your retention schedule.
* Both features are dormant on WordPress 6.x and activate automatically once the Abilities API is present.
* Tested up to WordPress 7.1.

= 1.0.0 =
* Initial public release.
* AI Bot Control: category-level and per-bot allow/block for 26+ known AI bots, robots.txt enforcement, optional X-Robots-Tag header, per-bot last-seen timestamps, and a robots.txt import wizard.
* llms.txt Generator: auto-generated /llms.txt and /llms-full.txt with a spec validator, health check, custom additions, manual override, drift detection, and an opt-in static file for hosts that serve .txt statically.
* Markdown for Agents (opt-in): serves clean, token-efficient Markdown to AI agents via Accept: text/markdown content negotiation, with discovery links, YAML frontmatter, and a dependency-free HTML to Markdown converter.
* AI Q&A block: a Gutenberg block for question-and-answer content that renders as a native collapsible block and is auto-detected as FAQ structured data.
* AI Bot Analytics: local bot-visit logging with timeline and donut charts, visit deduplication, traffic-spike email alerts, and CSV export.
* LLM Referral Tracker: detects human visits arriving from ChatGPT, Perplexity, Gemini, Claude, and Copilot.
* Content Readability Scorer: a 0-100 AI readability score per post across five dimensions, with an editor metabox and bulk dashboard.
* Schema and Structured Data: a connected JSON-LD @graph with Article, Product, FAQPage, HowTo, Breadcrumb, and E-E-A-T author trust signals, plus a validator.
* Citation Monitor: track whether AI assistants cite your pages for your questions, with a visibility scorecard and competitor leaderboard. Uses the WordPress 7.0 core AI Client, or your own OpenAI, Anthropic, or Perplexity key; runs in demo mode without a key.
* Honeypot bot trap, email reports, white-label PDF-ready reports, onboarding wizard, multisite network view, and a composite AI Visibility Score with an improvement checklist.
* Privacy: suggested privacy-policy text and integration with WordPress Export/Erase Personal Data tools. Everything runs locally on your own site.

== Upgrade Notice ==
= 1.3.2 =
Agent Control's allow and block choices now take effect with the MCP Adapter, and failed and blocked Ability runs are logged. Recommended if you use Agent Control.

= 1.3.1 =
Perplexity checks work again, the OpenAI model is updated before gpt-4o-mini shuts down, and Markdown for Agents gets a one-click site test.

= 1.3.0 =
Security and clarity update: keeps password-protected posts away from AI tools, stops showing saved API keys in the page, and makes the honeypot safe behind CDNs. Recommended for all sites.

= 1.2.2 =
Fixes a stray, broken column AgentGarrison added to the WooCommerce Products list and other custom post-type lists.

= 1.2.1 =
Fixes MCP Adapter detection on the MCP for Agents screen.

= 1.2.0 =
Adds MCP content tools, llms.txt change history & drift alerts, unknown-crawler detection, and optional AI assists.

= 1.1.0 =
Adds AI Agent Control for WordPress 7.1 — govern which Abilities AI agents can run over MCP, with a full activity log. Dormant on older WordPress.

= 1.0.0 =
First public release of AgentGarrison.

== External Services ==

Every core AgentGarrison feature works entirely on your own server with no external requests. The only outbound connections are the optional, opt-in integrations below — none of them run unless you explicitly provide an API key.

The optional AI assists — "Suggest with AI" for your llms.txt summary, and "Get AI fixes" in the Content Scorer — use the same AI provider you configure below (the WordPress core AI Client on 7.0+, or your own key). They send only the relevant content (your site name and recent page titles, or the post you are editing) and only when you click the button.

On WordPress 7.0 and later, Citation Monitor uses the built-in core AI Client instead of the direct API calls below. In that case the site owner configures the AI provider once under Settings → Connectors, WordPress core manages the credentials and the outbound request, and AgentGarrison does not send data to any AI provider directly. The direct integrations below apply only on WordPress 6.x, or when a core AI provider is not configured.

**llms.txt Health Check — self-request (not a third party)**
The health check requests your own site's `/llms.txt` URL using `wp_remote_get()` to confirm it is reachable. This is a request from your server to itself. No data is sent to any third party.

**robots.txt import — self-request (not a third party)**
The Bot Control import wizard reads your own site's `/robots.txt` once, when you click Import, so your existing rules can be mapped to the bot list. No data is sent to any third party.

**Markdown for Agents test — self-request (not a third party)**
When you click "Test my site" on the Markdown for Agents screen, your server requests one of your own published pages three times with `wp_remote_get()` (as a browser, as an agent asking for Markdown, then as a browser again) to check the headers and sizes. This is a request from your server to itself. No data is sent to any third party.

**Anthropic (Claude) — Citation Monitor (optional)**
Only used if you enter an Anthropic API key in Citation Monitor. When a scan runs, AgentGarrison sends your tracked questions to Anthropic's Messages API to determine whether your pages are cited.
Data sent: your tracked question strings and your API key.
Sent when: only when an Anthropic API key is saved and a citation scan runs (on your chosen schedule or when you click Run Live Scan).
Service URL: https://www.anthropic.com
Terms of Service: https://www.anthropic.com/legal/consumer-terms
Privacy Policy: https://www.anthropic.com/legal/privacy

**OpenAI (ChatGPT) — Citation Monitor (optional)**
Only used if you enter an OpenAI API key in Citation Monitor. When a scan runs, AgentGarrison sends your tracked questions to OpenAI's Chat Completions API to determine whether your pages are cited.
Data sent: your tracked question strings and your API key.
Sent when: only when an OpenAI API key is saved and a citation scan runs (on your chosen schedule or when you click Run Live Scan).
Service URL: https://openai.com
Terms of Service: https://openai.com/policies/terms-of-use/
Privacy Policy: https://openai.com/policies/privacy-policy/

**Perplexity — Citation Monitor (optional)**
Only used if you enter a Perplexity API key in Citation Monitor. AgentGarrison sends your tracked questions to Perplexity's Chat Completions API and reads the returned citations.
Data sent: your tracked question strings and your API key.
Sent when: only when a Perplexity API key is saved and a citation scan runs (on your chosen schedule or when you click Run Live Scan).
Service URL: https://www.perplexity.ai
Terms of Service: https://www.perplexity.ai/hub/legal/terms-of-service
Privacy Policy: https://www.perplexity.ai/hub/legal/privacy-policy

Without any AI provider or API key, the Citation Monitor runs in Demo Mode and generates example citations from your own posts — no external requests are made.

<?php
/**
 * The live pieces of the home page. Each one draws from something real:
 * the measurements in measure.php, AgentGarrison's own bot log and its Bot
 * Control rules. When a source is missing, the piece leaves itself out
 * rather than show a number nobody measured.
 *
 * Shortcodes: agdemo_specimen, agdemo_figures, agdemo_num, agdemo_gate,
 * agdemo_terminal, agdemo_files, agdemo_tour.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// "More from the blog" leaves out the article being read.
add_filter(
	'query_loop_block_query_vars',
	static function ( $query, $block ) {
		if ( ! empty( $block->context['query']['agdemoExcludeCurrent'] ) && is_singular( 'post' ) ) {
			$query['post__not_in'] = array( (int) get_queried_object_id() );
		}
		return $query;
	},
	10,
	2
);

/**
 * A size in words: "1.8 KB", "85 KB", "512 bytes".
 *
 * @param int $bytes Bytes.
 * @return string
 */
function agdemo_size( int $bytes ): string {
	if ( $bytes < 1024 ) {
		return number_format_i18n( $bytes ) . ' bytes';
	}
	$kb = $bytes / 1024;
	return ( $kb >= 10 ? number_format_i18n( round( $kb ) ) : number_format_i18n( $kb, 1 ) ) . ' KB';
}

/**
 * When the stored measurements were taken, in words.
 *
 * @return string
 */
function agdemo_measured_when(): string {
	$time = (int) ( agdemo_measurements()['time'] ?? 0 );
	return $time ? gmdate( 'H:i', $time ) . ' UTC, ' . gmdate( 'j M Y', $time ) : '';
}

/**
 * Markdown as escaped text, headings and frontmatter marked for colour.
 *
 * @param string $md    Markdown.
 * @param int    $limit Characters to keep (0 for all).
 * @return string HTML.
 */
function agdemo_md_html( string $md, int $limit = 0 ): string {
	if ( $limit && mb_strlen( $md ) > $limit ) {
		$md = rtrim( mb_substr( $md, 0, $limit ) ) . '…';
	}
	$out = array();
	foreach ( explode( "\n", $md ) as $line ) {
		$e = esc_html( $line );
		if ( preg_match( '/^#{1,6}\s/', $line ) ) {
			$e = '<span class="md-h">' . $e . '</span>';
		} elseif ( '---' === trim( $line ) ) {
			$e = '<span class="md-meta">' . $e . '</span>';
		} elseif ( preg_match( '/^([a-z_]+):(.*)$/', $line, $m ) ) {
			$e = '<span class="md-key">' . esc_html( $m[1] ) . ':</span><span class="md-meta">' . esc_html( $m[2] ) . '</span>';
		}
		$out[] = $e;
	}
	return implode( "\n", $out );
}

/**
 * The Markdown body without its frontmatter.
 *
 * @param string $md Markdown.
 * @return string
 */
function agdemo_md_body( string $md ): string {
	if ( 0 === strpos( $md, "---\n" ) ) {
		$end = strpos( $md, "\n---", 4 );
		if ( false !== $end ) {
			return ltrim( substr( $md, $end + 4 ) );
		}
	}
	return $md;
}

/*
 * Hero: one article as a person sees it, and the Markdown an agent gets,
 * with a scan line passing between them.
 */
add_shortcode(
	'agdemo_specimen',
	static function () {
		$m    = agdemo_measurements();
		$post = get_post( (int) ( $m['post'] ?? agdemo_measure_target() ) );
		if ( ! $post || empty( $m['md_body'] ) ) {
			return '';
		}
		$path  = (string) wp_parse_url( (string) get_permalink( $post ), PHP_URL_PATH );
		$image = (string) get_the_post_thumbnail_url( $post, 'medium_large' );
		$text  = wp_strip_all_tags( agdemo_md_body( (string) $m['md_body'] ) );
		$paras = array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ), static fn( $l ) => '' !== $l && '#' !== $l[0] ) );

		$out  = '<figure class="ag-specimen">';
		$out .= '<div class="ag-specimen__bar" aria-hidden="true"><i></i><i></i><i></i><span>' . esc_html( $path ) . '</span></div>';
		$out .= '<div class="ag-specimen__stage" aria-hidden="true">';
		$out .= '<div class="ag-specimen__human"><div class="ag-specimen__nav"><b></b><b></b><b></b><b></b></div>';
		$out .= '<p class="ag-specimen__title">' . esc_html( get_the_title( $post ) ) . '</p>';
		$out .= '<p>' . esc_html( wp_trim_words( $paras[0] ?? '', 24 ) ) . '</p>';
		$out .= $image ? '<img src="' . esc_url( $image ) . '" alt="" loading="eager" decoding="async">' : '<span class="ag-specimen__img"></span>';
		$out .= '<p>' . esc_html( wp_trim_words( $paras[1] ?? '', 22 ) ) . '</p>';
		$out .= '<div class="ag-specimen__ads"><b></b><b></b><b></b></div></div>';
		$out .= '<pre class="ag-specimen__agent">' . agdemo_md_html( (string) $m['md_body'], 1400 ) . '</pre>';
		$out .= '<span class="ag-specimen__line"></span>';
		if ( ! empty( $m['html_bytes'] ) && ! empty( $m['md_bytes'] ) ) {
			$out .= '<span class="ag-specimen__tag is-human">' . esc_html( agdemo_size( (int) $m['html_bytes'] ) ) . ' of HTML for people</span>';
			$out .= '<span class="ag-specimen__tag is-agent">' . esc_html( agdemo_size( (int) $m['md_bytes'] ) ) . ' of Markdown for agents</span>';
		}
		$out .= '</div>';
		$out .= '<figcaption class="screen-reader-text">' . esc_html(
			sprintf(
				'The article “%s” as a person sees it, then as the Markdown an AI agent receives from the same address.',
				get_the_title( $post )
			)
		) . '</figcaption>';
		return $out . '</figure>';
	}
);

/*
 * Three figures under the hero. Two are measured; the third is a fact
 * about the plugin.
 */
add_shortcode(
	'agdemo_figures',
	static function () {
		$m = agdemo_measurements();
		if ( empty( $m['html_bytes'] ) || empty( $m['md_bytes'] ) ) {
			return '';
		}
		$ratio = max( 1, (int) round( $m['html_bytes'] / $m['md_bytes'] ) );
		$post  = get_post( (int) $m['post'] );
		$out   = '<div class="ag-figures">';
		$out  .= '<div><p class="ag-figures__n">' . esc_html( $ratio ) . '×<small>smaller</small></p><p>' . esc_html( sprintf( 'An article on this site is %1$s of HTML. An AI agent that asks for Markdown gets %2$s.', agdemo_size( (int) $m['html_bytes'] ), agdemo_size( (int) $m['md_bytes'] ) ) ) . '</p></div>';
		if ( ! empty( $m['md_tokens'] ) ) {
			$out .= '<div><p class="ag-figures__n">' . esc_html( number_format_i18n( (int) $m['md_tokens'] ) ) . '<small>tokens</small></p><p>Announced in the <code>X-Markdown-Tokens</code> header, so the agent knows the cost before it reads.</p></div>';
		}
		$out .= '<div><p class="ag-figures__n">0<small>accounts</small></p><p>Made by this WordPress site, on its own server. Nothing to sign up for, nothing sent elsewhere.</p></div>';
		$out .= '<p class="ag-figures__src">Measured by this site at ' . esc_html( agdemo_measured_when() ) . ( $post ? ' on <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>' : '' ) . '. Refreshed every hour.</p>';
		return $out . '</div>';
	}
);

/*
 * One measured number inside a sentence: [agdemo_num k="ratio" or="many"].
 */
add_shortcode(
	'agdemo_num',
	static function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'k'  => 'ratio',
				'or' => '',
			),
			$atts
		);
		$m    = agdemo_measurements();
		$html = (int) ( $m['html_bytes'] ?? 0 );
		$md   = (int) ( $m['md_bytes'] ?? 0 );
		switch ( $atts['k'] ) {
			case 'ratio':
				$value = $html && $md ? (string) max( 1, (int) round( $html / $md ) ) : '';
				break;
			case 'html':
				$value = $html ? agdemo_size( $html ) : '';
				break;
			case 'md':
				$value = $md ? agdemo_size( $md ) : '';
				break;
			case 'tokens':
				$value = ! empty( $m['md_tokens'] ) ? number_format_i18n( (int) $m['md_tokens'] ) : '';
				break;
			default:
				$value = '';
		}
		return esc_html( '' !== $value ? $value : (string) $atts['or'] );
	}
);

/**
 * AI bots logged on this site in the last 30 days, from AgentGarrison's own
 * table. Names, counts and times only: never an address.
 *
 * @return array<string, array<string, string>> Keyed by bot name.
 */
function agdemo_bot_rows(): array {
	$rows = get_transient( 'agdemo_bots_v2' );
	if ( is_array( $rows ) ) {
		return $rows;
	}
	$rows = array();
	if ( class_exists( 'Rayetun_AG_DB' ) && defined( 'Rayetun_AG_DB::BOT_VISITS_TABLE' ) ) {
		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::BOT_VISITS_TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached in a transient for 15 minutes.
		$found = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bot_name, COUNT(*) AS visits, MAX(visited_at) AS last_seen FROM %i WHERE visited_at >= %s AND honeypot = 0 GROUP BY bot_name',
				$table,
				gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		foreach ( is_array( $found ) ? $found : array() as $row ) {
			$rows[ (string) $row['bot_name'] ] = $row;
		}
	}
	set_transient( 'agdemo_bots_v2', $rows, 15 * MINUTE_IN_SECONDS );
	return $rows;
}

/*
 * The gate: AI bots, what this site's rules tell each one, and when each
 * was last seen. Bots that came are listed first.
 */
add_shortcode(
	'agdemo_gate',
	static function () {
		if ( ! class_exists( 'Rayetun_AG_Bot_Control' ) ) {
			return '';
		}
		$control  = Rayetun_AG_Bot_Control::get_instance();
		$data     = (array) $control->get_bots_data();
		$settings = (array) $control->get_settings();
		$purpose  = array(
			'ai_trainer'      => 'model training',
			'ai_search'       => 'AI search',
			'ai_assistant'    => 'reads for a person',
			'seo_crawler'     => 'SEO tool',
			'general_scraper' => 'scraper',
		);
		$visits   = agdemo_bot_rows();
		$notable  = array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Bytespider', 'CCBot', 'Meta-ExternalAgent', 'Amazonbot' );

		$bots = array();
		foreach ( (array) ( $data['bots'] ?? array() ) as $bot ) {
			// Google-Extended and Applebot-Extended are rules, not visitors.
			if ( in_array( $bot['id'] ?? '', array( 'google-extended', 'applebot-extended' ), true ) || false !== stripos( (string) ( $bot['name'] ?? '' ), '-Extended' ) ) {
				continue;
			}
			$cat  = (string) ( $bot['category'] ?? 'general_scraper' );
			$rule = $settings['bots'][ $bot['id'] ] ?? ( $settings['categories'][ $cat ] ?? 'allow' );
			$seen = $visits[ $bot['name'] ] ?? null;
			$rank = array_search( $bot['name'], $notable, true );
			if ( ! $seen && false === $rank ) {
				continue;
			}
			$bots[] = array(
				'name'    => (string) $bot['name'],
				'company' => (string) ( $bot['company'] ?? '' ),
				'purpose' => $purpose[ $cat ] ?? $cat,
				'allowed' => 'block' !== $rule,
				'visits'  => $seen ? (int) $seen['visits'] : 0,
				'last'    => $seen ? (int) strtotime( $seen['last_seen'] . ' UTC' ) : 0,
				'rank'    => false === $rank ? 99 : (int) $rank,
			);
		}
		usort(
			$bots,
			static function ( $a, $b ) {
				if ( $a['last'] !== $b['last'] ) {
					return $b['last'] <=> $a['last'];
				}
				return $a['rank'] <=> $b['rank'];
			}
		);
		$bots = array_slice( $bots, 0, 10 );
		if ( ! $bots ) {
			return '';
		}

		$came  = array_filter( $bots, static fn( $b ) => $b['visits'] > 0 );
		$total = array_sum( array_column( $came, 'visits' ) );
		$sum   = $came
			? sprintf( '%1$s AI %2$s reached this site in the last 30 days, %3$s in all.', number_format_i18n( count( $came ) ), 1 === count( $came ) ? 'bot' : 'bots', sprintf( 1 === $total ? '%s visit' : '%s visits', number_format_i18n( $total ) ) )
			: 'No AI bots have reached this site yet. It is new; the list fills itself as they arrive.';

		$out  = '<div class="ag-gate"><p class="ag-gate__sum">' . esc_html( $sum ) . '</p>';
		$out .= '<div class="ag-gate__scroll" role="region" aria-label="AI bots and this site’s rules" tabindex="0"><table class="ag-gate__table"><thead><tr><th scope="col">Bot</th><th scope="col" class="is-who">Operator · purpose</th><th scope="col">This site says</th><th scope="col" class="is-num">Visits</th><th scope="col" class="is-num">Last seen</th></tr></thead><tbody>';
		foreach ( $bots as $b ) {
			$fresh = $b['last'] && ( time() - $b['last'] ) < HOUR_IN_SECONDS;
			$out  .= '<tr' . ( $b['visits'] ? '' : ' class="is-quiet"' ) . '>';
			$out  .= '<th scope="row">' . ( $fresh ? '<span class="ag-pulse" aria-hidden="true"></span>' : '' ) . esc_html( $b['name'] ) . '</th>';
			$out  .= '<td class="is-who">' . esc_html( trim( $b['company'] . ' · ' . $b['purpose'], ' ·' ) ) . '</td>';
			$out  .= '<td><span class="ag-verdict ' . ( $b['allowed'] ? 'is-in">Welcome' : 'is-out">Asked to stay out' ) . '</span></td>';
			$out  .= '<td class="is-num">' . esc_html( $b['visits'] ? number_format_i18n( $b['visits'] ) : '–' ) . '</td>';
			$out  .= '<td class="is-num">' . esc_html( $b['last'] ? human_time_diff( $b['last'] ) . ' ago' : 'not yet' ) . '</td>';
			$out  .= '</tr>';
		}
		$out .= '</tbody></table></div></div>';
		return $out;
	}
);

/*
 * The response an agent gets, as a terminal shows it.
 */
add_shortcode(
	'agdemo_terminal',
	static function () {
		$m = agdemo_measurements();
		if ( empty( $m['md_body'] ) || empty( $m['md_headers'] ) || empty( $m['url'] ) ) {
			return '';
		}
		$url   = (string) $m['url'];
		$short = preg_replace( '#^https?://#', '', $url );
		$lines = '<span class="t-c">$</span> curl -i -H <span class="t-y">"Accept: text/markdown"</span> \\' . "\n    " . esc_html( $short ) . "\n\n";
		$lines .= '<span class="t-g">HTTP/1.1 200 OK</span>' . "\n";
		foreach ( (array) $m['md_headers'] as $name => $value ) {
			$value  = str_replace( $url, '…', (string) $value );
			// A header sent twice reads "Accept, Accept": the same thing, shown once.
			$value  = implode( ', ', array_unique( array_map( 'trim', explode( ',', $value ) ) ) );
			$lines .= '<span class="t-c">' . esc_html( $name ) . ':</span> ' . esc_html( $value ) . "\n";
		}
		$body   = agdemo_md_body( (string) $m['md_body'] );
		$lines .= "\n" . agdemo_md_html( $body, 640 );
		return '<div class="ag-term"><p class="ag-term__bar"><span>Terminal</span><span>Fetched by this site at ' . esc_html( agdemo_measured_when() ) . '</span></p><pre tabindex="0">' . $lines . '</pre></div>';
	}
);

/*
 * The files a machine reads here, each as this site served it.
 */
add_shortcode(
	'agdemo_files',
	static function () {
		$m     = agdemo_measurements();
		$files = array();
		if ( ! empty( $m['robots'] ) ) {
			$files['robots'] = array( '/robots.txt', 'Bot Control writes the AI bot rules', home_url( '/robots.txt' ), (string) $m['robots'] );
		}
		if ( ! empty( $m['llms'] ) ) {
			$files['llms'] = array( '/llms.txt', 'A map of the site for AI tools', home_url( '/llms.txt' ), (string) $m['llms'] );
		}
		if ( ! empty( $m['md_body'] ) && ! empty( $m['url'] ) ) {
			$path            = (string) wp_parse_url( (string) $m['url'], PHP_URL_PATH );
			$files['md']     = array( $path . ' as Markdown', 'Markdown for Agents', add_query_arg( 'rayetun_ag_md', '1', (string) $m['url'] ), (string) $m['md_body'] );
		}
		if ( ! empty( $m['jsonld'] ) ) {
			$files['jsonld'] = array( 'FAQ structured data', 'From the AI Q&A blocks on this page', home_url( '/' ), (string) $m['jsonld'] );
		}
		if ( ! $files ) {
			return '';
		}
		$tabs   = '';
		$panels = '';
		$first  = true;
		foreach ( $files as $key => $f ) {
			$tabs   .= '<button type="button" role="tab" id="agf-tab-' . esc_attr( $key ) . '" aria-controls="agf-' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '"><span>' . esc_html( $f[0] ) . '</span><small>' . esc_html( $f[1] ) . '</small></button>';
			$panels .= '<div class="ag-files__panel" role="tabpanel" id="agf-' . esc_attr( $key ) . '" aria-labelledby="agf-tab-' . esc_attr( $key ) . '"><p class="ag-files__head"><span>' . esc_html( preg_replace( '#^https?://#', '', $f[2] ) ) . '</span><a href="' . esc_url( $f[2] ) . '">Open</a></p><pre tabindex="0">' . esc_html( $f[3] ) . '</pre></div>';
			$first   = false;
		}
		return '<div class="ag-files" data-ag-tabs><div class="ag-files__list" role="tablist" aria-label="Files a machine reads on this site" aria-orientation="vertical">' . $tabs . '</div><div class="ag-files__panels">' . $panels . '</div></div>';
	}
);

/*
 * The admin, screen by screen.
 */
add_shortcode(
	'agdemo_tour',
	static function () {
		$images  = (array) ( get_option( 'agdemo_ids', array() )['images'] ?? array() );
		$screens = array(
			array( 'dashboard', 'Dashboard', 'Your AI Visibility Score, the AI bots reading the site right now, and the three fixes that matter most.' ),
			array( 'citations', 'Citation Monitor', 'The questions your customers ask, put to AI assistants on a schedule. See whether your site is in the answer, and who is instead.' ),
			array( 'markdown', 'Markdown for Agents', 'A clean Markdown copy of every post and page for AI agents, on the same address. Preview it and see its size in tokens.' ),
			array( 'bots', 'Bot Control', '30 AI bots in five groups. Block training, keep AI search, or set any bot on its own. robots.txt is written for you.' ),
			array( 'analytics', 'AI Bot Analytics', 'Which AI bots visit, how often and what they read, logged on your own server.' ),
			array( 'referrals', 'AI Referrals', 'The people who click through to your site from ChatGPT, Perplexity, Gemini, Claude and Copilot.' ),
			array( 'agents', 'Agent Control', 'Which WordPress Abilities AI agents may run over MCP, with a log of every one.' ),
			array( 'llms', 'llms.txt', 'Written from your posts and pages, checked against the spec, and watched every 12 hours.' ),
			array( 'scorer', 'Content Scorer', 'Every post scored for how easily AI can read and quote it, lowest first, with what to fix.' ),
		);
		$tabs    = '';
		$panels  = '';
		$first   = true;
		foreach ( $screens as $s ) {
			$id = (int) ( $images[ 'scr-' . $s[0] ] ?? 0 );
			if ( ! $id ) {
				continue;
			}
			$key     = sanitize_title( $s[1] );
			$tabs   .= '<button type="button" role="tab" id="agt-tab-' . esc_attr( $key ) . '" aria-controls="agt-' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '">' . esc_html( $s[1] ) . '</button>';
			$panels .= '<figure class="ag-tour__panel" role="tabpanel" id="agt-' . esc_attr( $key ) . '" aria-labelledby="agt-tab-' . esc_attr( $key ) . '">' . wp_get_attachment_image(
				$id,
				'large',
				false,
				array(
					'class'   => 'ag-tour__img',
					'loading' => 'lazy',
					'sizes'   => '(min-width: 1000px) 860px, 100vw',
				)
			) . '<figcaption><strong>' . esc_html( $s[1] ) . '.</strong> ' . esc_html( $s[2] ) . '</figcaption></figure>';
			$first   = false;
		}
		if ( '' === $tabs ) {
			return '';
		}
		return '<div class="ag-tour" data-ag-tabs><div class="ag-tour__list" role="tablist" aria-label="AgentGarrison’s screens" aria-orientation="vertical">' . $tabs . '</div><div class="ag-tour__panels">' . $panels . '</div></div>';
	}
);

<?php
/**
 * The site's look, and the one live piece no block can do: the list of AI
 * bots AgentGarrison has logged on this site.
 *
 * Every file is served from this site: no CDN, no third-party fonts.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$ver = AGDEMO_VERSION . '-' . (string) filemtime( AGDEMO_DIR . 'assets/site.css' );
		wp_enqueue_style( 'agdemo-site', AGDEMO_URL . 'assets/site.css', array(), $ver );
	},
	20
);

add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'agdemo';
		return $classes;
	}
);

// "More guides" leaves out the guide being read.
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
 * AI bots logged on this site in the last 30 days, from AgentGarrison's own
 * table. Names, kinds, counts and times only: never an address.
 *
 * @return array<int, array<string, string>>
 */
function agdemo_bot_rows(): array {
	$rows = get_transient( 'agdemo_bots' );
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
				'SELECT bot_name, bot_category, COUNT(*) AS visits, MAX(visited_at) AS last_seen FROM %i WHERE visited_at >= %s AND honeypot = 0 GROUP BY bot_name, bot_category ORDER BY visits DESC, last_seen DESC LIMIT 12',
				$table,
				gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		$rows  = is_array( $found ) ? $found : array();
	}
	set_transient( 'agdemo_bots', $rows, 15 * MINUTE_IN_SECONDS );
	return $rows;
}

add_shortcode(
	'agdemo_bots',
	static function () {
		$kinds = array(
			'ai_trainer'      => 'AI training',
			'ai_search'       => 'AI search',
			'ai_assistant'    => 'AI assistant',
			'seo_crawler'     => 'SEO tool',
			'general_scraper' => 'Scraper',
		);
		$rows  = agdemo_bot_rows();
		if ( ! $rows ) {
			return '<p class="ag-botlog__empty">No AI bots have reached this site in the last 30 days yet. The site is new, so check back soon.</p>';
		}
		$total = array_sum( array_map( static fn( $r ) => (int) $r['visits'], $rows ) );
		$out   = '<p class="ag-botlog__sum">' . esc_html(
			sprintf(
				'%1$s from %2$s',
				sprintf( 1 === $total ? '%s visit' : '%s visits', number_format_i18n( $total ) ),
				sprintf( 1 === count( $rows ) ? '%s bot' : '%s bots', number_format_i18n( count( $rows ) ) )
			)
		) . '</p>';
		$out  .= '<div class="ag-botlog__scroll" tabindex="0" role="region" aria-label="AI bots seen on this site"><table class="ag-botlog__table"><thead><tr><th scope="col">Bot</th><th scope="col">What it does</th><th scope="col" class="is-num">Visits</th><th scope="col">Last seen</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$seen = strtotime( $row['last_seen'] . ' UTC' );
			$ago  = $seen ? sprintf( '%s ago', human_time_diff( $seen ) ) : '';
			$kind = $kinds[ $row['bot_category'] ] ?? ucfirst( str_replace( '_', ' ', (string) $row['bot_category'] ) );
			$out .= '<tr><th scope="row">' . esc_html( (string) $row['bot_name'] ) . '</th><td>' . esc_html( $kind ) . '</td><td class="is-num">' . esc_html( number_format_i18n( (int) $row['visits'] ) ) . '</td><td>' . esc_html( $ago ) . '</td></tr>';
		}
		$out .= '</tbody></table></div>';
		return $out;
	}
);

<?php
/**
 * Measurements. The site asks itself for its own pages, the way an AI agent
 * would, and keeps what came back: sizes, headers and bodies. The home page
 * shows these, so every figure on it is measured, never typed in.
 *
 * Runs at build time and hourly from WP-Cron, never while a page is being
 * shown (the home page reads only the stored result, so it cannot ask for
 * itself while it renders).
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stored measurements.
 *
 * @return array<string, mixed>
 */
function agdemo_measurements(): array {
	$m = get_option( 'agdemo_measure', array() );
	return is_array( $m ) ? $m : array();
}

/**
 * The article the home page measures: the llms.txt guide, else the newest post.
 *
 * @return int Post ID, or 0.
 */
function agdemo_measure_target(): int {
	$id = (int) ( get_option( 'agdemo_ids', array() )['posts']['llms'] ?? 0 );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	$latest = get_posts(
		array(
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	return $latest ? (int) $latest[0] : 0;
}

/**
 * One request to this site.
 *
 * @param string $url    Address.
 * @param string $accept Accept header.
 * @return array{code:int, type:string, body:string, headers:array<string,string>}|null
 */
function agdemo_fetch( string $url, string $accept ): ?array {
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 20,
			'redirection' => 3,
			'headers'     => array(
				'Accept'        => $accept,
				'Cache-Control' => 'no-cache',
			),
			'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		)
	);
	if ( is_wp_error( $response ) ) {
		return null;
	}
	$headers = array();
	foreach ( array( 'content-type', 'x-markdown-tokens', 'vary', 'link' ) as $name ) {
		$value = wp_remote_retrieve_header( $response, $name );
		if ( is_array( $value ) ) {
			$value = implode( ', ', $value );
		}
		if ( '' !== (string) $value ) {
			$headers[ $name ] = (string) $value;
		}
	}
	return array(
		'code'    => (int) wp_remote_retrieve_response_code( $response ),
		'type'    => strtolower( trim( explode( ';', (string) ( $headers['content-type'] ?? '' ) )[0] ) ),
		'body'    => (string) wp_remote_retrieve_body( $response ),
		'headers' => $headers,
	);
}

/**
 * Measure everything the home page shows, and store it.
 *
 * @return array<string, mixed> The measurements.
 */
function agdemo_refresh_measurements(): array {
	// Set while a site is being set up from a script, before it can answer
	// requests (a Playground blueprint): measure later, from WP-Cron.
	if ( defined( 'AGDEMO_NO_MEASURE' ) && AGDEMO_NO_MEASURE ) {
		return agdemo_measurements();
	}
	$out  = array( 'time' => time() );
	$post = agdemo_measure_target();
	if ( $post ) {
		$url         = (string) get_permalink( $post );
		$out['post'] = $post;
		$out['url']  = $url;

		$html = agdemo_fetch( $url, 'text/html' );
		if ( $html && 200 === $html['code'] && 'text/html' === $html['type'] ) {
			$out['html_bytes'] = strlen( $html['body'] );
		}

		// Exactly what an agent sends: the page's own address, asking for Markdown.
		$md = agdemo_fetch( $url, 'text/markdown' );
		if ( $md && 200 === $md['code'] && 'text/markdown' === $md['type'] ) {
			$out['md_bytes']   = strlen( $md['body'] );
			$out['md_body']    = $md['body'];
			$out['md_headers'] = $md['headers'];
			$out['md_tokens']  = (int) ( $md['headers']['x-markdown-tokens'] ?? 0 );
		} elseif ( class_exists( 'Rayetun_AG_Markdown_Agents' ) ) {
			// The site could not reach itself: keep the plugin's own copy, but
			// no sizes or headers, since nothing was measured.
			$body = agdemo_try( static fn() => Rayetun_AG_Markdown_Agents::get_instance()->build_markdown( get_post( $post ) ) );
			if ( is_string( $body ) ) {
				$out['md_body'] = $body;
			}
		}
	}

	$robots = agdemo_fetch( home_url( '/robots.txt' ), 'text/plain' );
	if ( $robots && 200 === $robots['code'] ) {
		$out['robots'] = $robots['body'];
	}
	$llms = agdemo_fetch( home_url( '/llms.txt' ), 'text/plain' );
	if ( $llms && 200 === $llms['code'] && 0 === strpos( ltrim( $llms['body'] ), '#' ) ) {
		$out['llms'] = $llms['body'];
	}
	$home = agdemo_fetch( home_url( '/' ), 'text/html' );
	if ( $home && 200 === $home['code'] && preg_match_all( '#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $home['body'], $found ) ) {
		foreach ( $found[1] as $json ) {
			$data = json_decode( trim( $json ), true );
			if ( is_array( $data ) && false !== strpos( (string) wp_json_encode( $data ), 'FAQPage' ) ) {
				$out['jsonld'] = (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				break;
			}
		}
	}

	update_option( 'agdemo_measure', $out, false );
	return $out;
}

add_action( 'agdemo_measure', 'agdemo_refresh_measurements' );

add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'agdemo_measure' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'agdemo_measure' );
		}
	}
);

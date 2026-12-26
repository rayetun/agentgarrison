<?php
/**
 * The blog's first articles, in two categories: "AI agents" (how AI reads
 * and acts on the web) and "AgentGarrison" (the plugin). Each one claims
 * only what the plugin does in the version installed on this site, and
 * points at something the reader can open here.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make or update the guides.
 *
 * @param array<string, mixed> $c Context.
 * @return void
 */
function agdemo_make_articles( array $c ): void {
	$cat_agents = agdemo_category( 'AI agents', 'ai-agents', 'How AI bots and agents read, quote and act on websites, in plain words.' );
	$cat_plugin = agdemo_category( 'AgentGarrison', 'agentgarrison', 'How to use AgentGarrison, module by module.' );

	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && ! get_post_meta( $hello->ID, '_agdemo', true ) ) {
		wp_delete_post( $hello->ID, true );
	}

	$h = array(
		'a'    => static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $text . '</a>',
		'post' => static fn( string $key, string $text ): string => '<a href="' . esc_url( $c['posts'][ $key ] ?? $c['urls']['blog'] ) . '">' . $text . '</a>',
		'day'  => static fn( int $ago ): string => wp_date( 'Y-m-d 09:00:00', time() - $ago * DAY_IN_SECONDS ),
		'img'  => $c['images'],
	);

	$guides = array();
	foreach ( array( 'markdown', 'agents', 'llms', 'bots', 'citations', 'visits' ) as $key ) {
		$make = require AGDEMO_DIR . 'inc/articles/' . $key . '.php';
		$item = $make( $c, $h );
		$item['content'] = agdemo_article( $item );
		unset( $item['short'], $item['sections'], $item['faq'] );
		$guides[ $key ] = $item;
	}

	$category = array(
		'markdown'  => $cat_plugin,
		'agents'    => $cat_agents,
		'llms'      => $cat_agents,
		'bots'      => $cat_agents,
		'visits'    => $cat_agents,
		'citations' => $cat_plugin,
	);
	foreach ( $guides as $key => $guide ) {
		$guide['category'] = $guide['category'] ?? $category[ $key ] ?? $cat_plugin;
		agdemo_upsert( 'posts', $key, $guide );
	}

	// The first design's "Guides" category is no longer used.
	$old = get_term_by( 'slug', 'guides-category', 'category' );
	if ( $old && 0 === (int) $old->count ) {
		wp_delete_term( (int) $old->term_id, 'category' );
	}
}

/**
 * A category, made once.
 *
 * @param string $name        Name.
 * @param string $slug        Slug.
 * @param string $description Description (shown on its archive).
 * @return int Term ID.
 */
function agdemo_category( string $name, string $slug, string $description ): int {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term ) {
		wp_update_term( (int) $term->term_id, 'category', array( 'description' => $description ) );
		return (int) $term->term_id;
	}
	$made = wp_insert_term(
		$name,
		'category',
		array(
			'slug'        => $slug,
			'description' => $description,
		)
	);
	return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
}

/**
 * One long article: "In short", "On this page", the sections, then the
 * questions people ask (AgentGarrison's own Q&A block, so the Schema module
 * marks them up as FAQPage).
 *
 * @param array<string, mixed> $a short (string[]), sections (array of [anchor, title, html]), faq (array of [q, a]).
 * @return string
 */
function agdemo_article( array $a ): string {
	$out = '';
	if ( ! empty( $a['short'] ) ) {
		$out .= agdemo_group(
			agdemo_p( 'In short', 'ag-keypoints__label' ) . agdemo_list( (array) $a['short'] ),
			array(
				'class'  => 'ag-keypoints',
				'layout' => array( 'type' => 'default' ),
			)
		);
	}
	$toc = array();
	foreach ( (array) $a['sections'] as $section ) {
		$toc[] = '<a href="#' . esc_attr( $section[0] ) . '">' . $section[1] . '</a>';
	}
	if ( ! empty( $a['faq'] ) ) {
		$toc[] = '<a href="#questions">Questions people ask</a>';
	}
	$out .= agdemo_group(
		agdemo_p( 'On this page', 'ag-toc__label' ) . agdemo_list( $toc ),
		array(
			'tag'    => 'nav',
			'class'  => 'ag-toc',
			'layout' => array( 'type' => 'default' ),
		)
	);
	foreach ( (array) $a['sections'] as $section ) {
		$out .= agdemo_h( $section[1], 2, '', $section[0] ) . $section[2];
	}
	if ( ! empty( $a['faq'] ) ) {
		$qa = '';
		foreach ( (array) $a['faq'] as $pair ) {
			$qa .= agdemo_qa( $pair[0], '<p>' . $pair[1] . '</p>' );
		}
		$out .= agdemo_h( 'Questions people ask', 2, '', 'questions' ) . agdemo_group(
			$qa,
			array(
				'class'  => 'ag-faq',
				'layout' => array( 'type' => 'default' ),
			)
		);
	}
	return $out;
}

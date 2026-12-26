<?php
/**
 * AgentGarrison Demo theme.
 *
 * Every file is served from this site: no CDN, no third-party fonts.
 *
 * @package AgentGarrisonDemoTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/theme.css' );
		add_post_type_support( 'page', 'excerpt' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'agtheme', $uri . '/assets/theme.css', array(), (string) filemtime( $dir . '/assets/theme.css' ) );
		wp_enqueue_script(
			'agtheme-view',
			$uri . '/assets/view-switch.js',
			array(),
			(string) filemtime( $dir . '/assets/view-switch.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

// Preload the body face: it is on every page, above the fold.
add_action(
	'wp_head',
	static function () {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . '/assets/fonts/atkinson-next.woff2' )
		);
	},
	1
);

/**
 * The page's own summary, for the description and social tags: the excerpt
 * on posts and pages, the category description on an archive, the tagline
 * elsewhere.
 *
 * @return string
 */
function agtheme_summary(): string {
	if ( is_singular() ) {
		$text = get_the_excerpt( get_queried_object_id() );
	} elseif ( is_category() || is_tag() ) {
		$text = term_description();
	} else {
		$text = get_bloginfo( 'description' );
	}
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	return mb_strlen( $text ) > 300 ? mb_substr( $text, 0, 297 ) . '…' : $text;
}

// Description and social tags. Steps aside when an SEO plugin writes its own.
add_action(
	'wp_head',
	static function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || is_404() || is_search() ) {
			return;
		}
		$summary = agtheme_summary();
		$title   = wp_get_document_title();
		$url     = is_singular() ? get_permalink() : ( is_front_page() ? home_url( '/' ) : '' );
		$image   = is_singular() && has_post_thumbnail() ? wp_get_attachment_image_url( get_post_thumbnail_id(), 'large' ) : '';
		if ( '' !== $summary ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $summary ) );
		}
		$og = array(
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => is_singular() ? single_post_title( '', false ) : $title,
			'og:description' => $summary,
			'og:url'         => $url,
			'og:image'       => $image,
		);
		if ( is_singular( 'post' ) ) {
			$og['article:published_time'] = get_the_date( 'c' );
			$og['article:modified_time']  = get_the_modified_date( 'c' );
		}
		foreach ( $og as $property => $content ) {
			if ( '' !== (string) $content ) {
				printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( (string) $content ) );
			}
		}
		printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );
	},
	2
);

// Reading time next to an article's date.
add_filter(
	'render_block_core/post-date',
	static function ( $html, $block ) {
		if ( ! is_singular( 'post' ) || empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'ag-article__date' ) ) {
			return $html;
		}
		$words   = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', get_queried_object_id() ) ) );
		$minutes = max( 1, (int) round( $words / 220 ) );
		/* translators: %d: minutes. */
		$label = sprintf( _n( '%d min read', '%d min read', $minutes, 'agentgarrison-demo-theme' ), $minutes );
		return preg_replace( '#</div>\s*$#', ' <span class="ag-article__read">· ' . esc_html( $label ) . '</span></div>', (string) $html, 1 );
	},
	10,
	2
);

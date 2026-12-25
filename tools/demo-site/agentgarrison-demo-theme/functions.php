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

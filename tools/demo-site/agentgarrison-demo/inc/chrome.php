<?php
/**
 * The site's frame: header with logo, menu and Get it free; footer with real
 * links; the guide template. Saved as the theme's own template parts, so they
 * can be edited in the Site Editor like any other.
 *
 * A part is only written while it is the theme's own or one this plugin made:
 * an owner's edits are never overwritten.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save a template part (or template) for the active theme.
 *
 * @param string $slug    Slug.
 * @param string $content Blocks.
 * @param string $area    Area (template parts only).
 * @param string $type    wp_template_part, or wp_template.
 * @return void
 */
function agdemo_part( string $slug, string $content, string $area, string $type = 'wp_template_part' ): void {
	if ( ! function_exists( 'get_block_template' ) ) {
		return;
	}
	$theme   = get_stylesheet();
	$current = get_block_template( $theme . '//' . $slug, $type );
	$ours    = $current && ! empty( $current->wp_id ) && get_post_meta( (int) $current->wp_id, '_agdemo', true );
	if ( $current && 'theme' !== $current->source && ! $ours ) {
		return;
	}
	$post = array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => ucwords( str_replace( '-', ' ', $slug ) ),
		'post_content' => wp_slash( $content ),
	);
	if ( $ours ) {
		$post['ID'] = (int) $current->wp_id;
		wp_update_post( $post );
		return;
	}
	$id = wp_insert_post( $post );
	if ( $id && ! is_wp_error( $id ) ) {
		wp_set_object_terms( $id, $theme, 'wp_theme' );
		if ( 'wp_template_part' === $type ) {
			wp_set_object_terms( $id, $area, 'wp_template_part_area' );
		}
		update_post_meta( $id, '_agdemo', 1 );
	}
}

/**
 * The menu, as a navigation post.
 *
 * @param array<string, mixed> $c Context.
 * @return int Navigation post ID.
 */
function agdemo_nav( array $c ): int {
	$links = array(
		array( 'See it live', $c['home'] . '#live' ),
		array( 'Features', $c['home'] . '#features' ),
		array( 'Guides', $c['urls']['guides'] ),
		array( 'FAQ', $c['home'] . '#faq' ),
		array( 'Try the admin', $c['preview'] ),
		// Phones hide the header button, so the menu carries it instead.
		array( 'Get it free', $c['wporg'], 'ag-nav-get' ),
	);
	$content = '';
	foreach ( $links as $link ) {
		$content .= agdemo_dyn(
			'navigation-link',
			array(
				'label'          => $link[0],
				'url'            => $link[1],
				'kind'           => 'custom',
				'isTopLevelLink' => true,
				'className'      => $link[2] ?? null,
			)
		);
	}
	$id   = (int) ( agdemo_ids()['nav']['main'] ?? 0 );
	$post = array(
		'post_type'    => 'wp_navigation',
		'post_status'  => 'publish',
		'post_title'   => 'Demo menu',
		'post_content' => wp_slash( $content ),
	);
	if ( $id && get_post( $id ) ) {
		$post['ID'] = $id;
		wp_update_post( $post );
	} else {
		$id = (int) wp_insert_post( $post );
		agdemo_remember( 'nav', 'main', $id );
	}
	return $id;
}

/**
 * Header, footer, guide template, and the theme's pinned search bar emptied.
 *
 * @param array<string, mixed> $c Context.
 * @return void
 */
function agdemo_make_chrome( array $c ): void {
	$nav = agdemo_nav( $c );

	$brand  = agdemo_group(
		agdemo_dyn(
			'site-logo',
			array(
				'width'  => 34,
				'isLink' => false,
			)
		)
		. agdemo_dyn( 'site-title', array( 'level' => 0 ) ),
		array(
			'class'  => 'ag-brand',
			'layout' => array(
				'type'     => 'flex',
				'flexWrap' => 'nowrap',
			),
		)
	);
	$menu   = agdemo_group(
		agdemo_dyn(
			'navigation',
			array(
				'ref'         => $nav,
				'overlayMenu' => 'mobile',
				'icon'        => 'menu',
				'layout'      => array(
					'type'           => 'flex',
					'justifyContent' => 'right',
				),
				'ariaLabel'   => 'Main',
			)
		)
		. agdemo_buttons( array( array( 'Get it free', $c['wporg'], 'ag-btn-primary' ) ), 'ag-header-cta' ),
		array(
			'class'  => 'ag-menu',
			'layout' => array(
				'type'     => 'flex',
				'flexWrap' => 'nowrap',
			),
		)
	);
	$header = agdemo_group(
		agdemo_group(
			$brand . $menu,
			array(
				'class'  => 'ag-header__row',
				'layout' => array(
					'type'           => 'flex',
					'flexWrap'       => 'nowrap',
					'justifyContent' => 'space-between',
				),
			)
		),
		array(
			'align'   => 'full',
			'class'   => 'ag-header',
			'content' => '1240px',
		)
	);
	agdemo_part( 'header', $header, 'header' );

	$link   = static fn( string $text, string $url ): string => '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	$column = static fn( string $title, array $links ): array => array(
		agdemo_h( $title, 2, 'ag-footer-heading' ) . agdemo_list( $links, 'ag-footer-links' ),
		'',
		'ag-footer-col',
	);
	$footer = agdemo_group(
		agdemo_columns(
			array(
				array(
					agdemo_p( '<strong>AgentGarrison</strong>', 'ag-footer-name' )
					. agdemo_p( 'See if AI mentions your site, and choose which AI bots can read it. A free WordPress plugin.', 'ag-footer-pitch' )
					. agdemo_buttons( array( array( 'Get it free', $c['wporg'], 'ag-btn-primary' ) ), 'ag-footer-cta' ),
					'34%',
					'ag-footer-about',
				),
				$column(
					'The plugin',
					array(
						$link( 'Get it on WordPress.org', $c['wporg'] ),
						$link( 'Live Preview', $c['preview'] ),
						$link( 'Support forum', $c['support'] ),
						$link( 'Source on GitHub', $c['github'] ),
					)
				),
				$column(
					'On this site',
					array(
						$link( 'llms.txt', $c['llms'] ),
						$link( 'robots.txt', $c['robots'] ),
						$link( 'AI bots seen here', $c['home'] . '#live' ),
						$link( 'Guides', $c['urls']['guides'] ),
					)
				),
			),
			'ag-footer-cols'
		)
		. agdemo_group(
			agdemo_group(
				agdemo_p( 'Made by <a href="https://rayetun.com/">Rayetun</a>', 'ag-footer-maker__name' )
				. agdemo_p( 'Custom WordPress plugins and blocks, WooCommerce fixes and features, and speed work, for agencies and growing businesses.', 'ag-footer-maker__pitch' ),
				array(
					'class'  => 'ag-footer-maker__text',
					'layout' => array( 'type' => 'default' ),
				)
			)
			. agdemo_buttons(
				array(
					array( 'Visit rayetun.com', 'https://rayetun.com/', 'ag-btn-ghost' ),
					array( 'All plugins', 'https://rayetun.com/plugins/', 'ag-btn-ghost' ),
				),
				'ag-footer-maker__links'
			),
			array(
				'class'  => 'ag-footer-maker',
				'layout' => array(
					'type'              => 'flex',
					'flexWrap'          => 'wrap',
					'justifyContent'    => 'space-between',
					'verticalAlignment' => 'center',
				),
			)
		)
		. agdemo_p( 'This site runs the current AgentGarrison release from WordPress.org. The screenshots show the plugin with sample data; the list of AI bots on the home page is real.', 'ag-footer-note' ),
		array(
			'align'   => 'full',
			'class'   => 'ag-footer',
			'content' => '1240px',
		)
	);
	agdemo_part( 'footer', $footer, 'footer' );

	// Ipsum pins an icon-only search to every page; this site has nothing to
	// search that the menu doesn't reach.
	agdemo_part( 'search-bar', agdemo_group( '', array( 'class' => 'ag-no-search' ) ), 'uncategorized' );

	agdemo_part( 'single', agdemo_single_template( $c ), '', 'wp_template' );
}

/**
 * The guide template: a header band with the title, the picture across it,
 * a reading measure, a way to try what the guide describes, then more guides.
 *
 * @param array<string, mixed> $c Context.
 * @return string
 */
function agdemo_single_template( array $c ): string {
	$head  = agdemo_group(
		agdemo_dyn( 'post-terms', array( 'term' => 'category', 'className' => 'ag-post__kicker' ) )
		. agdemo_dyn( 'post-title', array( 'level' => 1, 'className' => 'ag-article__title' ) )
		. agdemo_group(
			agdemo_dyn( 'post-date', array( 'className' => 'ag-article__date' ) )
			. agdemo_dyn( 'post-time-to-read', array( 'className' => 'ag-article__time' ) ),
			array(
				'class'  => 'ag-article__meta',
				'layout' => array(
					'type'     => 'flex',
					'flexWrap' => 'wrap',
				),
			)
		),
		array(
			'align'   => 'full',
			'class'   => 'ag-article__head',
			'content' => '820px',
		)
	);
	$image = agdemo_dyn(
		'post-featured-image',
		array(
			'align'       => 'wide',
			'aspectRatio' => '16/10',
			'className'   => 'ag-article__image',
		)
	);
	$body  = agdemo_dyn(
		'post-content',
		array(
			'className' => 'ag-article__body',
			'layout'    => array(
				'type'        => 'constrained',
				'contentSize' => '760px',
			),
		)
	);
	$try   = agdemo_group(
		agdemo_h( 'Try it yourself', 2, 'ag-article__try-title' )
		. agdemo_p( 'Open the Live Preview for a throwaway WordPress with AgentGarrison and sample data, right in your browser. Nothing is installed and nothing is saved.' )
		. agdemo_buttons(
			array(
				array( 'Try the admin in your browser', $c['preview'], 'ag-btn-dark' ),
				array( 'Get it free', $c['wporg'], 'is-style-outline' ),
			),
			'ag-actions'
		),
		array(
			'class'   => 'ag-article__try',
			'content' => '760px',
		)
	);
	$more  = agdemo_band(
		agdemo_h( 'More guides', 2, 'ag-title ag-title--small' )
		. agdemo_guides_loop( 2, 2, 'ag-posts ag-posts--grid', true ),
		'is-tint ag-more'
	);
	$main  = agdemo_group(
		$head . $image . $body . $try . $more,
		array(
			'tag'    => 'main',
			'class'  => 'ag-article',
			'layout' => array( 'type' => 'constrained' ),
		)
	);
	return '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . $main . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
}

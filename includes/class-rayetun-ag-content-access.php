<?php
/**
 * One rule for "may this post's content leave the site through AgentGarrison?"
 *
 * Used by every surface that exposes post content to machines: llms.txt and
 * llms-full.txt, /llms-docs/*.md, Markdown for Agents, schema built from post
 * content, and the MCP content tools. Keeping it in one place means a future
 * surface cannot forget a case (1.2.x missed password-protected posts in four
 * of the five).
 *
 * @package AgentGarrison
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rayetun_AG_Content_Access {

	/**
	 * True when the post is public content anyone could already read on the site:
	 * published, of a viewable post type, and not password-protected.
	 *
	 * Drafts, private, scheduled and trashed posts fail the status check.
	 *
	 * @param mixed $post WP_Post or post ID.
	 * @return bool
	 */
	public static function is_public( $post ) {
		$post = get_post( $post );
		if ( ! ( $post instanceof WP_Post ) ) {
			return false;
		}
		if ( 'publish' !== $post->post_status ) {
			return false;
		}
		if ( ! is_post_type_viewable( $post->post_type ) ) {
			return false;
		}
		if ( '' !== (string) $post->post_password ) {
			return false;
		}
		return true;
	}

	/**
	 * True when the owner excluded the post from AI surfaces with the per-post
	 * "Exclude from llms.txt" switch.
	 *
	 * @param mixed $post WP_Post or post ID.
	 * @return bool
	 */
	public static function is_excluded( $post ) {
		$post = get_post( $post );
		return $post ? (bool) get_post_meta( $post->ID, '_rayetun_ag_exclude_llms', true ) : true;
	}

	/**
	 * Public and not excluded: the test for llms.txt, /llms-docs/, Markdown and MCP.
	 *
	 * @param mixed $post WP_Post or post ID.
	 * @return bool
	 */
	public static function is_exposable( $post ) {
		return self::is_public( $post ) && ! self::is_excluded( $post );
	}

	/**
	 * A post title as plain text, for data rather than HTML: JSON for the admin
	 * screens (which escape it themselves), MCP responses and AI prompts.
	 * get_the_title() returns texturized HTML entities ("&#8217;"), which then
	 * showed literally once escaped again.
	 *
	 * @param int|WP_Post $post Post.
	 * @return string
	 */
	public static function plain_title( $post ) {
		return html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
	}
}

<?php
/**
 * Plugin Name:       AgentGarrison – Demo Site
 * Description:       Builds the public demo at agentgarrison.rayetun.com (Tools → Build the demo): the home page, the blog and its articles, and turns on the AgentGarrison features a visitor can open. Stays active on the demo site: it measures the site's own responses every hour and draws the live pieces of the home page (AI bots seen, Markdown sizes, the files a machine reads). Pairs with the AgentGarrison Demo theme.
 * Version:           2.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  agentgarrison
 * Author:            RayEtun
 * Author URI:        https://rayetun.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       agentgarrison-demo
 *
 * Never shipped in the plugin zip: it lives in tools/demo-site/ in the
 * repository. Zip this folder and upload it to the demo site only.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGDEMO_VERSION', '2.1.0' );
define( 'AGDEMO_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGDEMO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Run a step and carry on whatever happens in it.
 *
 * @param callable $work Step.
 * @return mixed Its result, or null on failure.
 */
function agdemo_try( callable $work ) {
	try {
		$result = $work();
		return is_wp_error( $result ) ? null : $result;
	} catch ( Throwable $e ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'agdemo: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return null;
	}
}

require_once AGDEMO_DIR . 'inc/measure.php';
require_once AGDEMO_DIR . 'inc/front.php';

if ( is_admin() ) {
	require_once AGDEMO_DIR . 'inc/admin.php';
}

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'agdemo_measure' );
	}
);

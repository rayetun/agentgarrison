<?php
/**
 * Plugin Name:       AgentGarrison – Demo Site
 * Description:       Builds the public demo at agentgarrison.rayetun.com (Tools → Build the demo): the landing page, guides, header, footer and styles, and turns on the AgentGarrison features a visitor can open. Stays active on the demo site for its styles and the live bot list.
 * Version:           1.0.0
 * Requires at least: 6.5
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

define( 'AGDEMO_VERSION', '1.0.0' );
define( 'AGDEMO_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGDEMO_URL', plugin_dir_url( __FILE__ ) );

require_once AGDEMO_DIR . 'inc/front.php';

if ( is_admin() ) {
	require_once AGDEMO_DIR . 'inc/admin.php';
}

<?php
/**
 * Tools → Build the demo.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Build the demo', 'Build the demo', 'manage_options', 'agdemo', 'agdemo_admin_page' );
	}
);

/**
 * The page: build everything, or rebuild the pages and frame only.
 *
 * @return void
 */
function agdemo_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$done = '';
	if ( isset( $_POST['agdemo_action'] ) && check_admin_referer( 'agdemo' ) ) {
		$action = sanitize_key( wp_unslash( $_POST['agdemo_action'] ) );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- image downloads take a while.
		}
		require_once AGDEMO_DIR . 'inc/build.php';
		if ( 'build' === $action ) {
			$done = agdemo_build( true );
		} elseif ( 'pages' === $action ) {
			$done = agdemo_build( false );
		}
	}

	$built = (int) get_option( 'agdemo_built' );
	?>
	<div class="wrap">
		<h1>Build the demo</h1>
		<?php if ( $done ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( $done ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! class_exists( 'Rayetun_AG_Modules' ) ) : ?>
			<div class="notice notice-error"><p>Activate AgentGarrison first.</p></div>
		<?php endif; ?>
		<p>Builds the public demo: the landing page, four guides, the header, footer and styles, and turns on llms.txt, Markdown for Agents and the recommended AI bot rules. Safe to run again: pages are updated in place.</p>
		<p>Built: <?php echo $built ? esc_html( wp_date( 'j M Y, H:i', $built ) ) : 'not yet'; ?></p>
		<form method="post">
			<?php wp_nonce_field( 'agdemo' ); ?>
			<p>
				<button class="button button-primary" name="agdemo_action" value="build">Build everything</button>
				<button class="button" name="agdemo_action" value="pages">Rebuild pages, header and footer only</button>
			</p>
		</form>
	</div>
	<?php
}

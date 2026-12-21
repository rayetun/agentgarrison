<?php
/**
 * Builds .wordpress-org/blueprints/blueprint.json (the WordPress.org Live Preview).
 *
 * Usage: php tools/build-blueprint.php
 *
 * The seed stays a real, lintable PHP file (tools/demo-setup/seed.php) and is
 * embedded with php_strip_whitespace(). WordPress.org silently drops a blueprint
 * over 100 KB, so this refuses to write one.
 *
 * Not shipped: /tools is in .distignore.
 */

$root  = dirname( __DIR__ );
$seed  = $root . '/tools/demo-setup/seed.php';
$out   = $root . '/.wordpress-org/blueprints/blueprint.json';
$limit = 102400;

// Shown on every screen of the preview, so nobody mistakes sample data for real data.
// Hooked after AgentGarrison's own notice cleanup (in_admin_header, priority 1000).
$notice = <<<'PHP'
<?php
/* Live Preview notice (sample site). */
add_action( 'in_admin_header', function () {
	echo '<div style="margin:10px 20px 0 2px;padding:10px 14px;background:#FFF8E5;border:1px solid #F0A500;border-radius:6px;font-size:13px;color:#3A2A00;">'
		. '<strong>Live Preview.</strong> This is an invented sample site with sample data, running in your browser. '
		. 'Bot visits and referrals are examples; Citation Monitor results are labelled as sample data. Nothing you do here is saved.'
		. '</div>';
}, 1001 );
PHP;

$blueprint = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'meta'              => array(
		'title'       => 'AgentGarrison Live Preview',
		'description' => 'AgentGarrison on an invented sample site with sample AI bot visits, AI referrals and Citation Monitor demo results.',
		'author'      => 'rayetun',
		'categories'  => array( 'SEO' ),
	),
	'landingPage'       => '/wp-admin/admin.php?page=agentgarrison',
	'preferredVersions' => array(
		'php' => '8.2',
		'wp'  => 'latest',
	),
	'steps'             => array(
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'agentgarrison',
			),
			'options'    => array( 'activate' => true ),
		),
		array( 'step' => 'login', 'username' => 'admin' ),
		array(
			'step' => 'writeFile',
			'path' => '/wordpress/wp-content/mu-plugins/agentgarrison-preview-notice.php',
			'data' => $notice,
		),
		array(
			'step' => 'runPHP',
			'code' => php_strip_whitespace( $seed ),
		),
	),
);

$json = json_encode( $blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
if ( false === $json ) {
	fwrite( STDERR, "json_encode failed\n" );
	exit( 1 );
}
$size = strlen( $json );
if ( $size > $limit ) {
	fwrite( STDERR, sprintf( "REFUSED: blueprint is %d bytes (%.1f%% of the 100 KB limit). WordPress.org would drop it.\n", $size, 100 * $size / $limit ) );
	exit( 1 );
}
if ( ! is_dir( dirname( $out ) ) ) {
	mkdir( dirname( $out ), 0755, true );
}
file_put_contents( $out, $json . "\n" );
printf( "Wrote %s: %d bytes (%.1f%% of the 100 KB limit)\n", $out, $size, 100 * $size / $limit );

<?php
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
$pw = wp_generate_password( 24, false );
if ( ! is_blog_installed() ) {
	wp_install( 'AG Test', 'admin', 'admin@example.test', false, '', $pw );
}
update_option( 'siteurl', 'http://127.0.0.1:8899' ); update_option( 'home', 'http://127.0.0.1:8899' );
update_option( 'permalink_structure', '' );
update_option( 'active_plugins', array( 'sqlite-database-integration/load.php', 'mcp-adapter/mcp-adapter.php', 'agentgarrison/agentgarrison.php' ) );
$u = get_user_by( 'login', 'admin' );
// Second user: a Subscriber, to check permissions still apply.
if ( ! get_user_by( 'login', 'sub' ) ) { wp_insert_user( array( 'user_login' => 'sub', 'user_pass' => wp_generate_password( 24, false ), 'user_email' => 'sub@example.test', 'role' => 'subscriber' ) ); }
$creds = array();
foreach ( array( 'admin', 'sub' ) as $login ) {
	$usr = get_user_by( 'login', $login );
	list( $app ) = WP_Application_Passwords::create_new_application_password( $usr->ID, array( 'name' => 'agtest-' . time() ) );
	$creds[ $login ] = $app;
}
file_put_contents( $argv[2], json_encode( $creds ) );
echo "installed; app passwords written\n";

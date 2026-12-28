<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
global $wpdb; $t = $wpdb->prefix . 'rayetun_ag_agent_events';
switch ( $argv[2] ) {
	case 'activate':
		update_option( 'active_plugins', array( 'sqlite-database-integration/load.php' ) );
		foreach ( array( 'mcp-adapter/mcp-adapter.php', 'agentgarrison/agentgarrison.php' ) as $p ) { $r = activate_plugin( $p ); echo $p, ': ', is_wp_error( $r ) ? $r->get_error_message() : 'active', "\n"; }
		if ( class_exists( 'Rayetun_AG_Modules' ) && method_exists( 'Rayetun_AG_Modules', 'is_enabled' ) ) echo 'agent_control module enabled: ', var_export( Rayetun_AG_Modules::is_enabled( 'agent_control' ), true ), "\n";
		echo 'table: ', $wpdb->get_var( "SELECT name FROM sqlite_master WHERE name='" . $t . "'" ) ?: 'MISSING', " (const ", Rayetun_AG_DB::AGENT_EVENTS_TABLE, ")\n";
		break;
	case 'set': update_option( 'rayetun_ag_agent_settings', json_decode( $argv[3], true ) ); echo "set\n"; break;
	case 'clear': $wpdb->query( "DELETE FROM {$wpdb->prefix}" . Rayetun_AG_DB::AGENT_EVENTS_TABLE ); echo "cleared\n"; break;
	case 'log': foreach ( $wpdb->get_results( "SELECT ability,result,source,actor_id FROM {$wpdb->prefix}" . Rayetun_AG_DB::AGENT_EVENTS_TABLE . " ORDER BY id" ) as $r ) echo "  {$r->ability} | {$r->result} | {$r->source} | user {$r->actor_id}\n"; break;
}

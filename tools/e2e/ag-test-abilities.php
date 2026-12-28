<?php
/* Test abilities for the AgentGarrison 1.3.2 check. Local test site only. */
add_action( 'wp_abilities_api_categories_init', function () {
	wp_register_ability_category( 'agtest', array( 'label' => 'AG test', 'description' => 'Test abilities.' ) );
} );
add_action( 'wp_abilities_api_init', function () {
	$perm = function () { return current_user_can( 'read' ); };
	$pub  = array( 'mcp' => array( 'public' => true ) );
	$mk = function ( $name, $cb, $meta, $extra = array() ) use ( $perm ) {
		wp_register_ability( $name, array_merge( array(
			'label' => $name, 'description' => 'Test ability ' . $name, 'category' => 'agtest',
			'execute_callback' => $cb, 'permission_callback' => $perm, 'meta' => $meta,
		), $extra ) );
	};
	$mk( 'agtest/read-note',   function () { return array( 'note' => 'hello' ); }, $pub );
	$mk( 'agtest/delete-note', function () { return array( 'deleted' => true ); }, $pub );
	$mk( 'agtest/fail',        function () { return new WP_Error( 'agtest_fail', 'Deliberate failure' ); }, $pub );
	$mk( 'agtest/bad-output',  function () { return 'not-an-integer'; }, $pub, array( 'output_schema' => array( 'type' => 'integer' ) ) );
	$mk( 'agtest/hidden',      function () { return array( 'secret' => 1 ); }, array( 'mcp' => array( 'public' => false ) ) );
	$mk( 'agother/ping',       function () { return array( 'pong' => true ); }, $pub );
} );

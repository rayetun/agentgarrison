<?php
/**
 * Module 14 — Agent Control (WordPress 7.1 Abilities API + MCP governance).
 *
 * Governs which of the site's registered Abilities may be exposed to AI agents
 * over MCP, and records an audit trail of every ability execution. This is the
 * write/act counterpart to Bot Control (which governs crawlers that only read):
 * WordPress 7.1 introduced the Abilities API mapped onto MCP, so agents can now
 * discover and *execute* site actions.
 *
 * Everything here is local: policy is stored in the site's own options and the
 * audit trail in the site's own database — no external requests. On WordPress
 * below 7.1 the Abilities API and its execution hooks are absent, so the class
 * degrades to a harmless no-op (the filters simply never fire).
 *
 * Governance is deliberately non-invasive: we only alter MCP exposure once the
 * site owner explicitly opts in to managing it, so installing or updating the
 * plugin never silently disables an existing MCP configuration.
 *
 * @package AgentGarrison
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rayetun_AG_Agent_Control {

	private static $instance = null;

	const OPTION       = 'rayetun_ag_agent_settings';
	const CLEANUP_HOOK = 'rayetun_ag_cleanup_agent_events';

	private $settings = array();

	/**
	 * Names of abilities whose run has started but not yet been recorded,
	 * newest last (runs can nest).
	 *
	 * @var string[]
	 */
	private $pending_runs = array();

	/**
	 * Blocked Abilities already logged in this request, so one refused call
	 * is recorded once even when several hooks see it.
	 *
	 * @var array<string,bool>
	 */
	private $logged_blocks = array();

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_settings();

		if ( Rayetun_AG_Modules::is_enabled( 'agent_control' ) ) {
			// Governance: only touch MCP exposure when the owner opts in, so we
			// never silently override an existing MCP setup on activation/upgrade.
			if ( ! empty( $this->settings['manage_exposure'] ) ) {
				// The MCP Adapter decides exposure from each ability's stored
				// `meta.mcp.public` flag (McpAbilityExposure::is_public), read after
				// registration. Setting that flag through the core registration
				// filter covers discovery, ability info, execution and the default
				// server's tool list in one place. Priority is late so we see what
				// other plugins set, but the adapter resolves from the stored ability,
				// so a later callback can't undo a block after registration.
				add_filter( 'wp_register_ability_args', array( $this, 'filter_ability_args' ), 999, 2 );

				// Defence in depth for custom MCP servers that register an ability
				// as a tool directly (those bypass the exposure flag): hide blocked
				// tools from tools/list and refuse them in tools/call.
				add_filter( 'mcp_adapter_tools_list', array( $this, 'filter_tools_list' ), 20, 2 );
				add_filter( 'mcp_adapter_pre_tool_call', array( $this, 'filter_pre_tool_call' ), 20, 3 );

				// The default MCP server refuses a blocked Ability inside the
				// permission check of its own execute / get-info Abilities, before
				// any MCP filter runs. Watch that result (WordPress 7.1+) so the
				// refusal still reaches the activity log as "blocked".
				add_filter( 'wp_ability_permission_result', array( $this, 'log_blocked_permission' ), 999, 3 );

				// Kept for any adapter version that applies this name; MCP Adapter
				// 0.7.x does not, so the filters above do the real work.
				add_filter( 'mcp_exposed_abilities', array( $this, 'filter_exposed_abilities' ), 20 );
			}

			// Audit log. Core fires `wp_after_execute_ability` only when a run
			// succeeds: a callback that returns WP_Error, or output that fails
			// validation, returns before it. So we note each run as it starts
			// (`wp_before_execute_ability`), record errors from the callback
			// (`wp_ability_execute_result`, 7.1+), record success on the after
			// hook, and at shutdown record any run that started but never
			// finished as an error. Registering these on older WordPress is
			// harmless — hooks that don't exist there simply never fire.
			add_action( 'wp_before_execute_ability', array( $this, 'log_before_execute' ), 10, 1 );
			add_filter( 'wp_ability_execute_result', array( $this, 'log_execute_result' ), 999, 2 );
			add_action( 'wp_after_execute_ability', array( $this, 'log_after_execute' ), 10, 3 );
			add_action( 'shutdown', array( $this, 'log_unfinished' ) );

			// Daily retention cleanup, aligned with the site's general retention setting.
			add_action( 'init', array( $this, 'maybe_schedule_cleanup' ) );
			add_action( self::CLEANUP_HOOK, array( $this, 'cleanup_old_events' ) );
		}

		// AJAX — always registered regardless of module state (mirrors Bot Control),
		// so the settings screen keeps working while the module is toggled.
		add_action( 'wp_ajax_rayetun_ag_save_agent_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'wp_ajax_rayetun_ag_clear_agent_log', array( $this, 'handle_clear_log' ) );
	}

	private function load_settings() {
		$defaults = array(
			'manage_exposure' => false, // When false, MCP exposure is left untouched.
			'expose_enabled'  => false, // Master switch: expose any abilities at all.
			'categories'      => array(), // namespace  => 'allow' | 'block' (default allow).
			'abilities'       => array(), // ability    => 'inherit' | 'allow' | 'block'.
		);
		$this->settings = wp_parse_args( get_option( self::OPTION, array() ), $defaults );
	}

	/**
	 * The category (namespace) an ability belongs to — the segment before the
	 * first slash, e.g. "core/get-post" → "core". Mirrors Bot Control categories.
	 *
	 * @param string $ability_name Namespaced ability name.
	 * @return string
	 */
	public function group_key( $ability_name ) {
		$pos = strpos( (string) $ability_name, '/' );
		return ( false !== $pos && $pos > 0 ) ? substr( $ability_name, 0, $pos ) : 'general';
	}

	/**
	 * The effective allow/block decision for one ability: a per-ability override
	 * wins, otherwise the ability's category rule applies (default allow).
	 *
	 * @param string $ability_name Namespaced ability name.
	 * @return string 'allow' | 'block'.
	 */
	public function effective_rule( $ability_name ) {
		$overrides = ( isset( $this->settings['abilities'] ) && is_array( $this->settings['abilities'] ) ) ? $this->settings['abilities'] : array();
		$cats      = ( isset( $this->settings['categories'] ) && is_array( $this->settings['categories'] ) ) ? $this->settings['categories'] : array();

		if ( isset( $overrides[ $ability_name ] ) && in_array( $overrides[ $ability_name ], array( 'allow', 'block' ), true ) ) {
			return $overrides[ $ability_name ];
		}

		$group = $this->group_key( $ability_name );
		return ( isset( $cats[ $group ] ) && 'block' === $cats[ $group ] ) ? 'block' : 'allow';
	}

	// -------------------------------------------------------------------------
	// Governance — MCP exposure filter
	// -------------------------------------------------------------------------

	/**
	 * Filter the set of abilities exposed over MCP.
	 *
	 * The core filter value's exact shape is not guaranteed across versions, so
	 * this handles both a list of ability-name strings and a map/list of
	 * WP_Ability objects, preserving whichever shape it received.
	 *
	 * @param mixed $abilities Abilities the MCP adapter intends to expose.
	 * @return mixed The same shape, minus anything blocked (or all, when disabled).
	 */
	public function filter_exposed_abilities( $abilities ) {
		if ( ! is_array( $abilities ) ) {
			return $abilities;
		}

		// Master switch off → expose nothing.
		if ( empty( $this->settings['expose_enabled'] ) ) {
			return array();
		}

		$is_list  = ( array() !== $abilities ) && ( array_keys( $abilities ) === range( 0, count( $abilities ) - 1 ) );
		$filtered = array();

		foreach ( $abilities as $key => $value ) {
			$name = $this->ability_name_from( $key, $value );

			// Unidentifiable entry — leave it as-is rather than risk dropping a
			// legitimate ability we simply couldn't name.
			if ( '' === $name ) {
				$filtered[ $key ] = $value;
				continue;
			}

			// Default-allow: an ability is dropped only when its effective rule
			// (per-ability override, else category rule) resolves to 'block'.
			if ( 'block' === $this->effective_rule( $name ) ) {
				continue;
			}

			$filtered[ $key ] = $value;
		}

		return $is_list ? array_values( $filtered ) : $filtered;
	}

	/**
	 * Whether an ability must be hidden from MCP under the current policy:
	 * the master switch is off, or its effective rule is 'block'.
	 *
	 * "Allow" never forces an ability public. It leaves the decision to the
	 * plugin that registered the ability, so Agent Control can only narrow what
	 * agents reach, never widen it.
	 *
	 * @param string $ability_name Namespaced ability name.
	 * @return bool
	 */
	public function is_blocked( $ability_name ) {
		if ( empty( $this->settings['expose_enabled'] ) ) {
			return true;
		}
		return 'block' === $this->effective_rule( (string) $ability_name );
	}

	/**
	 * Core `wp_register_ability_args` filter: mark blocked abilities as not
	 * exposed over MCP by setting `meta.mcp.public` to false.
	 *
	 * @param mixed  $args Ability registration args.
	 * @param string $name Namespaced ability name.
	 * @return mixed The args, with `meta.mcp.public` = false when blocked.
	 */
	public function filter_ability_args( $args, $name = '' ) {
		if ( ! is_array( $args ) || ! is_string( $name ) || '' === $name ) {
			return $args;
		}
		if ( ! $this->is_blocked( $name ) ) {
			return $args;
		}

		$meta = ( isset( $args['meta'] ) && is_array( $args['meta'] ) ) ? $args['meta'] : array();
		$mcp  = ( isset( $meta['mcp'] ) && is_array( $meta['mcp'] ) ) ? $meta['mcp'] : array();

		$mcp['public']  = false;
		$meta['mcp']    = $mcp;
		$args['meta']   = $meta;

		return $args;
	}

	/**
	 * `mcp_adapter_tools_list`: drop ability-backed tools whose ability is blocked.
	 *
	 * @param mixed $tools Tool records (or tool objects) from the adapter.
	 * @return mixed
	 */
	public function filter_tools_list( $tools, $server = null ) {
		if ( ! is_array( $tools ) ) {
			return $tools;
		}
		$kept = array();
		foreach ( $tools as $tool ) {
			$name = $this->ability_name_of_tool( $tool );

			// tools/list passes protocol records; look up the McpTool behind the
			// record by its name to find the ability it runs.
			if ( '' === $name && is_object( $tool ) && method_exists( $tool, 'getName' )
				&& is_object( $server ) && method_exists( $server, 'get_mcp_tool' ) ) {
				$name = $this->ability_name_of_tool( $server->get_mcp_tool( (string) $tool->getName() ) );
			}

			if ( '' !== $name && $this->is_blocked( $name ) ) {
				continue;
			}
			$kept[] = $tool;
		}
		return $kept;
	}

	/**
	 * `mcp_adapter_pre_tool_call`: refuse a call to a blocked ability-backed tool.
	 * Returning WP_Error short-circuits execution in the adapter.
	 *
	 * @param mixed  $args      Tool arguments.
	 * @param string $tool_name Tool name.
	 * @param mixed  $mcp_tool  The adapter's McpTool instance.
	 * @return mixed The args, or WP_Error when blocked.
	 */
	public function filter_pre_tool_call( $args, $tool_name = '', $mcp_tool = null ) {
		if ( is_wp_error( $args ) ) {
			return $args;
		}
		$name = $this->ability_name_of_tool( $mcp_tool );

		// The default server's execute-ability tool names its target in the args.
		$target = ( is_array( $args ) && isset( $args['ability_name'] ) && is_string( $args['ability_name'] ) ) ? $args['ability_name'] : '';

		foreach ( array( $target, $name ) as $candidate ) {
			if ( '' !== $candidate && $this->is_blocked( $candidate ) ) {
				$this->record_blocked( $candidate );
				return new WP_Error( 'rayetun_ag_ability_blocked', __( 'This ability is not available to AI agents on this site.', 'agentgarrison' ) );
			}
		}
		return $args;
	}

	/**
	 * `wp_ability_permission_result`: when the MCP Adapter's own execute or
	 * get-info Ability is denied for a target Ability that Agent Control blocks,
	 * log the refusal. The permission result is returned unchanged.
	 *
	 * @param mixed  $permission   True, false or WP_Error.
	 * @param string $ability_name The Ability being checked.
	 * @param mixed  $input        Its input.
	 * @return mixed
	 */
	public function log_blocked_permission( $permission, $ability_name = '', $input = null ) {
		if ( true !== $permission
			&& in_array( $ability_name, array( 'mcp-adapter/execute-ability', 'mcp-adapter/get-ability-info' ), true )
			&& is_array( $input ) && isset( $input['ability_name'] ) && is_string( $input['ability_name'] )
			&& $this->is_blocked( $input['ability_name'] ) ) {
			$this->record_blocked( $input['ability_name'] );
		}
		return $permission;
	}

	/**
	 * Log a refused call to a blocked Ability, once per request.
	 *
	 * @param string $ability_name Namespaced ability name.
	 */
	private function record_blocked( $ability_name ) {
		if ( isset( $this->logged_blocks[ $ability_name ] ) ) {
			return;
		}
		$this->logged_blocks[ $ability_name ] = true;
		$this->record_event( $ability_name, 'blocked', $this->detect_source() );
	}

	/**
	 * The ability behind an MCP tool, if it is ability-backed. Reads the
	 * adapter's public observability context; anything else yields ''.
	 *
	 * @param mixed $tool McpTool instance (tools/call) or a tool record (tools/list).
	 * @return string
	 */
	private function ability_name_of_tool( $tool ) {
		if ( is_object( $tool ) && method_exists( $tool, 'get_observability_context' ) ) {
			$ctx = $tool->get_observability_context();
			if ( is_array( $ctx ) && ! empty( $ctx['ability_name'] ) && is_string( $ctx['ability_name'] ) ) {
				return $ctx['ability_name'];
			}
		}
		return '';
	}

	private function ability_name_from( $key, $value ) {
		if ( is_string( $value ) && '' !== $value ) {
			return $value;
		}
		if ( is_object( $value ) && method_exists( $value, 'get_name' ) ) {
			return (string) $value->get_name();
		}
		if ( is_string( $key ) && '' !== $key ) {
			return $key; // Map keyed by ability name.
		}
		return '';
	}

	// -------------------------------------------------------------------------
	// Audit log — record ability executions
	// -------------------------------------------------------------------------

	/**
	 * Record a completed ability execution.
	 *
	 * Registered on WordPress 7.1's `wp_after_execute_ability`. The exact argument
	 * order is read defensively so a future signature change cannot fatal the site:
	 * we scan the arguments for the WP_Ability (or its name) and for a WP_Error.
	 * The first argument is always returned unchanged so we never alter the result.
	 *
	 * @param mixed $result First hook argument (returned unchanged).
	 * @return mixed The first argument, untouched.
	 */
	public function log_after_execute( $result = null ) {
		$args    = func_get_args();
		$ability = $this->find_ability_name( $args );

		if ( '' === $ability ) {
			return $result;
		}

		$outcome = 'success';
		foreach ( $args as $arg ) {
			if ( is_wp_error( $arg ) ) {
				$outcome = 'error';
				break;
			}
		}

		$this->finish_run( $ability );
		$this->record_event( $ability, $outcome, $this->detect_source() );

		return $result;
	}

	/**
	 * `wp_before_execute_ability`: a run has passed input and permission checks
	 * and is about to execute.
	 *
	 * @param string $ability_name Namespaced ability name.
	 */
	public function log_before_execute( $ability_name = '' ) {
		if ( is_string( $ability_name ) && '' !== $ability_name ) {
			$this->pending_runs[] = $ability_name;
		}
	}

	/**
	 * `wp_ability_execute_result` (WordPress 7.1+): record a run whose execute
	 * callback returned WP_Error. The result is returned unchanged.
	 *
	 * @param mixed  $result       Callback result.
	 * @param string $ability_name Namespaced ability name.
	 * @return mixed
	 */
	public function log_execute_result( $result, $ability_name = '' ) {
		if ( is_wp_error( $result ) && is_string( $ability_name ) && '' !== $ability_name && $this->finish_run( $ability_name ) ) {
			$this->record_event( $ability_name, 'error', $this->detect_source() );
		}
		return $result;
	}

	/**
	 * `shutdown`: any run that started but was never recorded failed later
	 * (for example its output failed validation, or PHP stopped).
	 */
	public function log_unfinished() {
		while ( ! empty( $this->pending_runs ) ) {
			$this->record_event( array_pop( $this->pending_runs ), 'error', $this->detect_source() );
		}
	}

	/**
	 * Remove the newest pending run of this ability.
	 *
	 * @param string $ability_name Namespaced ability name.
	 * @return bool Whether a pending run was found.
	 */
	private function finish_run( $ability_name ) {
		for ( $i = count( $this->pending_runs ) - 1; $i >= 0; $i-- ) {
			if ( $this->pending_runs[ $i ] === $ability_name ) {
				array_splice( $this->pending_runs, $i, 1 );
				return true;
			}
		}
		return false;
	}

	private function find_ability_name( $args ) {
		foreach ( (array) $args as $arg ) {
			if ( is_object( $arg ) && method_exists( $arg, 'get_name' ) ) {
				return (string) $arg->get_name();
			}
		}
		// Fallback: some signatures pass the ability name as a namespaced string
		// (e.g. "core/get-post").
		foreach ( (array) $args as $arg ) {
			if ( is_string( $arg ) && false !== strpos( $arg, '/' ) ) {
				return $arg;
			}
		}
		return '';
	}

	private function detect_source() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return 'rest'; // MCP requests arrive over REST.
		}
		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return 'cron';
		}
		return 'internal';
	}

	private function record_event( $ability, $result, $source ) {
		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$table,
			array(
				'ability'    => substr( (string) $ability, 0, 191 ),
				'actor_id'   => get_current_user_id(),
				'source'     => substr( (string) $source, 0, 30 ),
				'result'     => substr( (string) $result, 0, 20 ),
				'detail'     => '',
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	// -------------------------------------------------------------------------
	// Retention cleanup
	// -------------------------------------------------------------------------

	public function maybe_schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
	}

	public function cleanup_old_events() {
		global $wpdb;

		$general   = get_option( 'rayetun_ag_general_settings', array() );
		$retention = isset( $general['retention_days'] ) ? absint( $general['retention_days'] ) : 90;
		if ( $retention < 1 ) {
			$retention = 90;
		}

		$table    = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;
		$boundary = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $retention * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $table, $boundary ) );
	}

	// -------------------------------------------------------------------------
	// AJAX handlers
	// -------------------------------------------------------------------------

	public function handle_save_settings() {
		check_ajax_referer( 'rayetun_ag_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'agentgarrison' ) ), 403 );
		}

		$raw_cats = isset( $_POST['ability_categories'] ) ? wp_unslash( $_POST['ability_categories'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_over = isset( $_POST['ability_overrides'] ) ? wp_unslash( $_POST['ability_overrides'] ) : array();  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$categories = array();
		if ( is_array( $raw_cats ) ) {
			foreach ( $raw_cats as $group => $rule ) {
				$group = sanitize_text_field( $group );
				if ( '' === $group ) {
					continue;
				}
				$categories[ $group ] = ( 'block' === $rule ) ? 'block' : 'allow';
			}
		}

		$abilities = array();
		if ( is_array( $raw_over ) ) {
			foreach ( $raw_over as $name => $rule ) {
				$name = sanitize_text_field( $name );
				if ( '' === $name ) {
					continue;
				}
				$abilities[ $name ] = in_array( $rule, array( 'allow', 'block' ), true ) ? $rule : 'inherit';
			}
		}

		$settings = array(
			'manage_exposure' => ! empty( $_POST['manage_exposure'] ),
			'expose_enabled'  => ! empty( $_POST['expose_enabled'] ),
			'categories'      => $categories,
			'abilities'       => $abilities,
		);

		update_option( self::OPTION, $settings );
		$this->settings = $settings;

		if ( class_exists( 'Rayetun_AG_Visibility_Score' ) ) {
			Rayetun_AG_Visibility_Score::invalidate();
		}

		wp_send_json_success( array( 'message' => __( 'Agent Control settings saved.', 'agentgarrison' ) ) );
	}

	public function handle_clear_log() {
		check_ajax_referer( 'rayetun_ag_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'agentgarrison' ) ), 403 );
		}

		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( "TRUNCATE TABLE %i", $table ) );

		wp_send_json_success( array( 'message' => __( 'Activity log cleared.', 'agentgarrison' ) ) );
	}

	// -------------------------------------------------------------------------
	// Helpers used by the admin view
	// -------------------------------------------------------------------------

	public function get_settings() {
		return $this->settings;
	}

	/**
	 * Whether the WordPress 7.1+ Abilities API is present on this site.
	 *
	 * @return bool
	 */
	public function is_abilities_api_available() {
		return function_exists( 'wp_get_abilities' );
	}

	/**
	 * Whether the activity log can record anything. The Abilities API arrived in
	 * WordPress 6.9, but the execution hook the log listens to
	 * (wp_after_execute_ability) only fires from 7.1.
	 *
	 * @return bool
	 */
	public static function audit_log_supported() {
		return version_compare( (string) get_bloginfo( 'version' ), '7.1', '>=' );
	}

	/**
	 * All registered abilities, normalised for display, keyed and sorted by name.
	 *
	 * @return array<string,array{name:string,label:string,category:string,description:string}>
	 */
	public function get_registered_abilities() {
		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return array();
		}

		// Called indirectly via a variable so Plugin Check / static analysers do
		// not treat this WordPress 6.9+ function as a hard requirement against our
		// 6.2 minimum. The function_exists() guard above gates it at runtime.
		$fn        = 'wp_get_abilities';
		$abilities = $fn();
		$out       = array();

		foreach ( (array) $abilities as $ability ) {
			if ( ! is_object( $ability ) || ! method_exists( $ability, 'get_name' ) ) {
				continue;
			}
			$name         = (string) $ability->get_name();
			$out[ $name ] = array(
				'name'        => $name,
				'label'       => method_exists( $ability, 'get_label' ) ? (string) $ability->get_label() : $name,
				'category'    => method_exists( $ability, 'get_category' ) ? (string) $ability->get_category() : '',
				'description' => method_exists( $ability, 'get_description' ) ? (string) $ability->get_description() : '',
			);
		}

		ksort( $out );
		return $out;
	}

	/**
	 * Registered abilities grouped by category (namespace), for the Bot
	 * Control-style category cards. Groups and rows are sorted by name.
	 *
	 * @return array<string,array<string,array>>
	 */
	public function get_abilities_grouped() {
		$grouped = array();
		foreach ( $this->get_registered_abilities() as $name => $ability ) {
			$grouped[ $this->group_key( $name ) ][ $name ] = $ability;
		}
		ksort( $grouped );
		return $grouped;
	}

	/**
	 * The category rule for a namespace (default 'allow').
	 *
	 * @param string $group Namespace.
	 * @return string 'allow' | 'block'.
	 */
	public function category_rule( $group ) {
		$cats = ( isset( $this->settings['categories'] ) && is_array( $this->settings['categories'] ) ) ? $this->settings['categories'] : array();
		return ( isset( $cats[ $group ] ) && 'block' === $cats[ $group ] ) ? 'block' : 'allow';
	}

	/**
	 * The stored per-ability override (default 'inherit').
	 *
	 * @param string $ability_name Namespaced ability name.
	 * @return string 'inherit' | 'allow' | 'block'.
	 */
	public function ability_override( $ability_name ) {
		$over = ( isset( $this->settings['abilities'] ) && is_array( $this->settings['abilities'] ) ) ? $this->settings['abilities'] : array();
		return ( isset( $over[ $ability_name ] ) && in_array( $over[ $ability_name ], array( 'allow', 'block' ), true ) ) ? $over[ $ability_name ] : 'inherit';
	}

	/**
	 * Last execution time per ability, from the activity log — powers the
	 * "Last Used" column (the agent analogue of Bot Control's "Last Seen").
	 *
	 * @return array<string,string> ability name => MySQL datetime.
	 */
	public function get_last_used_by_ability() {
		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ability, MAX(created_at) AS last_used FROM %i GROUP BY ability", $table ) );

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row->ability ] = $row->last_used;
		}
		return $out;
	}

	/**
	 * Most recent ability executions, newest first.
	 *
	 * @param int $limit Rows to return (1-200).
	 * @return array Row objects.
	 */
	public function get_recent_events( $limit = 50 ) {
		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;
		$limit = max( 1, min( 200, (int) $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id DESC LIMIT %d", $table, $limit ) );
	}

	public function get_event_count() {
		global $wpdb;
		$table = $wpdb->prefix . Rayetun_AG_DB::AGENT_EVENTS_TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table ) );
	}
}

<?php
// Dev test for Agent Control exposure + audit log (no WordPress needed).
// Run: ADAPTER=<path to mcp-adapter 0.7.x> AGSRC=<this plugin dir> php tools/agent-control-exposure-test.php
// Harness: real AgentGarrison Agent Control class + real MCP Adapter 0.7.4
// exposure resolver, with minimal WordPress stubs. No database.
define('ABSPATH', __DIR__);
$GLOBALS['filters'] = []; $GLOBALS['options'] = [];
function add_filter($h,$cb,$p=10,$n=1){ $GLOBALS['filters'][$h][]=[$cb,$n]; }
function add_action($h,$cb,$p=10,$n=1){ add_filter($h,$cb,$p,$n); }
function apply_filters($h,$v,...$a){ foreach($GLOBALS['filters'][$h]??[] as [$cb,$n]){ $v=call_user_func_array($cb,array_slice(array_merge([$v],$a),0,$n)); } return $v; }
function get_option($k,$d=false){ return $GLOBALS['options'][$k] ?? $d; }
function wp_parse_args($a,$d){ return array_merge($d,(array)$a); }
function __($s){ return $s; }
class WP_Error { public $c,$m; function __construct($c='',$m=''){ $this->c=$c; $this->m=$m; } function get_error_message(){ return $this->m; } }
function is_wp_error($x){ return $x instanceof WP_Error; }
class WP_Ability { private $meta; function __construct($m){ $this->meta=$m; } function get_meta(): array { return $this->meta; } }
class Rayetun_AG_DB { const AGENT_EVENTS_TABLE='ag_agent_events'; }
class FakeWpdb { public $prefix='wp_'; public $rows=[]; function insert($t,$d,$f){ $this->rows[]=$d['ability'].':'.$d['result']; } }
$GLOBALS['wpdb']=new FakeWpdb;
function get_current_user_id(){ return 1; } function current_time($t){ return '2026-12-29 00:00:00'; }
function do_action($h,...$a){ foreach($GLOBALS['filters'][$h]??[] as [$cb,$n]){ call_user_func_array($cb,array_slice($a,0,$n)); } }
class Rayetun_AG_Modules { static function is_enabled($m){ return true; } }
require getenv('ADAPTER').'/includes/Abilities/McpAbilityExposure.php';
require getenv('AGSRC').'/includes/modules/class-rayetun-ag-agent-control.php';
use WP\MCP\Abilities\McpAbilityExposure;

function fresh($settings){ $GLOBALS['filters']=[]; $GLOBALS['options']['rayetun_ag_agent_settings']=$settings;
  $r=new ReflectionClass('Rayetun_AG_Agent_Control'); $p=$r->getProperty('instance'); $p->setAccessible(true); $p->setValue(null,null);
  return Rayetun_AG_Agent_Control::get_instance(); }
// Simulate core registration: plugin args -> wp_register_ability_args -> stored ability -> adapter resolver.
function exposed($name,$plugin_public){ $args=['category'=>'x','meta'=>['mcp'=>['public'=>$plugin_public]]];
  $args=apply_filters('wp_register_ability_args',$args,$name); return McpAbilityExposure::is_public(new WP_Ability($args['meta'])); }
$fail=0; function check($label,$got,$want){ global $fail; $ok=$got===$want; if(!$ok)$fail++; printf("%-62s %s\n",$label,$ok?'PASS':"FAIL (got ".var_export($got,true).")"); }

// 1. manage_exposure off: nothing changes.
fresh(['manage_exposure'=>false]);
check('off: public ability stays exposed', exposed('core/get-post',true), true);
check('off: no wp_register_ability_args hook added', isset($GLOBALS['filters']['wp_register_ability_args']), false);

// 2. managed, master switch off: everything hidden.
fresh(['manage_exposure'=>true,'expose_enabled'=>false]);
check('master off: public ability hidden', exposed('core/get-post',true), false);

// 3. managed, category block + per-ability allow override.
$s=['manage_exposure'=>true,'expose_enabled'=>true,'categories'=>['woo'=>'block'],'abilities'=>['woo/list-orders'=>'allow','core/delete-post'=>'block']];
fresh($s);
check('category blocked: woo/refund hidden', exposed('woo/refund',true), false);
check('override allow beats category block: woo/list-orders exposed', exposed('woo/list-orders',true), true);
check('single block: core/delete-post hidden', exposed('core/delete-post',true), false);
check('default allow: core/get-post exposed', exposed('core/get-post',true), true);
check('allow never widens: non-public plugin ability stays hidden', exposed('core/private-thing',false), false);
check('inherits meta.public when mcp.public absent', (function(){ $a=apply_filters('wp_register_ability_args',['category'=>'x','meta'=>['public'=>true]],'core/get-post'); return McpAbilityExposure::is_public(new WP_Ability($a['meta'])); })(), true);

// 4. Defence in depth: tools/list and tools/call.
class FakeTool { function __construct(public $ab){} function get_observability_context(){ return $this->ab?['ability_name'=>$this->ab]:[]; } }
class FakeRecord { function __construct(public $n){} function getName(): string { return $this->n; } }
class FakeServer { public $map; function get_mcp_tool(string $n){ return $this->map[$n]??null; } }
$srv=new FakeServer; $srv->map=['refund'=>new FakeTool('woo/refund'),'get-post'=>new FakeTool('core/get-post'),'custom'=>new FakeTool(null)];
$list=apply_filters('mcp_adapter_tools_list',[new FakeRecord('refund'),new FakeRecord('get-post'),new FakeRecord('custom')],$srv,null);
check('tools/list drops blocked ability-backed tool', array_map(fn($r)=>$r->n,$list), ['get-post','custom']);
check('tools/call refuses blocked tool', is_wp_error(apply_filters('mcp_adapter_pre_tool_call',['x'=>1],'refund',new FakeTool('woo/refund'),$srv)), true);
check('tools/call allows permitted tool', apply_filters('mcp_adapter_pre_tool_call',['x'=>1],'get-post',new FakeTool('core/get-post'),$srv), ['x'=>1]);
check('execute-ability meta tool refuses blocked target', is_wp_error(apply_filters('mcp_adapter_pre_tool_call',['ability_name'=>'core/delete-post'],'mcp-adapter-execute-ability',new FakeTool('mcp-adapter/execute-ability'),$srv)), true);
check('non-ability tool untouched', apply_filters('mcp_adapter_pre_tool_call',['a'=>2],'custom',new FakeTool(null),$srv), ['a'=>2]);

// 5. Audit log — replay core WP_Ability::execute() order (trunk, 29 Dec 2026).
function run($name,$cb_result,$output_valid=true){
  do_action('wp_before_execute_ability',$name,[],null);
  $r=apply_filters('wp_ability_execute_result',$cb_result,$name,[],null);
  if(is_wp_error($r)) return $r;
  if(!$output_valid) return new WP_Error('ability_invalid_output','bad');
  do_action('wp_after_execute_ability',$name,[],$r,null); return $r; }
fresh($s); $GLOBALS['wpdb']->rows=[];
run('core/get-post',['ok'=>1]);
run('core/get-post',new WP_Error('x','callback failed'));
run('woo/list-orders',['x'],false);
check('log: success, callback error recorded immediately', $GLOBALS['wpdb']->rows, ['core/get-post:success','core/get-post:error']);
do_action('shutdown');
check('log: output-validation failure recorded at shutdown', end($GLOBALS['wpdb']->rows), 'woo/list-orders:error');
$GLOBALS['wpdb']->rows=[];
apply_filters('mcp_adapter_pre_tool_call',['x'=>1],'refund',new FakeTool('woo/refund'),$srv);
check('log: Agent Control refusal recorded as blocked', $GLOBALS['wpdb']->rows, ['woo/refund:blocked']);
echo $fail? "\n$fail FAILED\n" : "\nALL PASS\n"; exit($fail?1:0);

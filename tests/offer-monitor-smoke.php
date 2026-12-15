<?php
if(PHP_SAPI!=='cli')exit;
define('ABSPATH',__DIR__);
function add_action(...$args){}
function wp_strip_all_tags($v){return strip_tags($v);}
function get_option($k,$d){return $d;}
require __DIR__.'/../abh-solutions-platform/includes/offer-monitor.php';
$n=0;
$check=function($ok,$label)use(&$n){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";$n++;};
$p=abhsp_monitor_policy();
$check($p===array('stale'=>60,'reserved'=>14),'defaults');
$check(abhsp_monitor_sanitize_policy(array('stale'=>1,'reserved'=>200))===array('stale'=>7,'reserved'=>90),'bounds');
$check(abhsp_monitor_sanitize_policy(array('stale'=>array(4),'reserved'=>null))===$p,'malformed settings');
$check(!abhsp_monitor_flags(59,'available',array(),$p),'fresh offer');
$check(isset(abhsp_monitor_flags(60,'available',array(),$p)['stale']),'stale boundary');
$check(!abhsp_monitor_flags(13,'reserved',array(),$p),'reservation below threshold');
$check(isset(abhsp_monitor_flags(14,'reserved',array(),$p)['reserved']),'reservation threshold');
$check(!abhsp_monitor_flags(100,'sold',array('Bild'),$p),'sold exclusion');
$check(isset(abhsp_monitor_flags(null,'available',array('Standort'),$p)['incomplete']),'missing fields independent of age');
$check(!abhsp_monitor_flags(null,'reserved',array(),$p),'unknown age not stale');
$rows=array(array('manufacturer_id'=>1,'manufacturer'=>'A','id'=>10,'title'=>'A1','flags'=>array('stale'=>'Prüfen')),array('manufacturer_id'=>2,'manufacturer'=>'B','id'=>20,'title'=>'B1','flags'=>array('reserved'=>'Reservierung')),array('manufacturer_id'=>1,'manufacturer'=>'A','id'=>11,'title'=>'A2','flags'=>array('incomplete'=>'Bild fehlt')),array('manufacturer_id'=>0,'manufacturer'=>'Nicht zugeordnet','id'=>30,'title'=>'X','flags'=>array('stale'=>'Prüfen')));
$g=abhsp_monitor_groups($rows);
$check(count($g['groups'])===2,'two manufacturer groups');
$check(count($g['groups'][1]['rows'])===2,'combined digest');
$check(count($g['unassigned'])===1,'unassigned separated');
$text=abhsp_monitor_digest_text($g['groups'][1]);
$check(strpos($text,'A1')!==false&&strpos($text,'A2')!==false&&strpos($text,'B1')===false,'manufacturer isolation');
$check(strpos($text,'Bild fehlt')!==false,'digest includes flags');
echo "$n checks passed.\n";

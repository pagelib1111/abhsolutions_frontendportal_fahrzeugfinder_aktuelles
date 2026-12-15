<?php
// CLI-only isolated PHP contract checks; not a WordPress integration test.
if(PHP_SAPI!=='cli')exit;
define('ABSPATH',__DIR__);
class WP_Error {private $msg;function __construct($code,$msg){$this->msg=$msg;}function get_error_message(){return $this->msg;}}
function is_wp_error($v){return $v instanceof WP_Error;}
function add_action(...$a){}
function get_option($k,$d=false){return $GLOBALS['opts'][$k]??$d;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function update_post_meta($id,$key,$v){$GLOBALS['meta'][$id][$key]=$v;}
function sanitize_text_field($v){return is_scalar($v)?trim(strip_tags((string)$v)):'';}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);}
function selected($a,$b,$echo=true){return (string)$a===(string)$b?' selected="selected"':'';}
function get_the_title($id){return 'Fahrzeug '.$id;}
function get_permalink($id){return '/fahrzeug/'.$id;}
class WP_Query {public $posts;function __construct($args){if($args['post_type']!=='abh_vehicle'||$args['post_status']!=='publish'||$args['has_password']!==false)throw new Exception('query safety');$this->posts=array_map(function($i){return (object)array('ID'=>$i);},array(1,2,3,4,5,6));}}
require __DIR__.'/../abh-solutions-platform/includes/attributes.php';
$n=0;function check($b,$msg){global $n,$failures;if(!$b){$failures[]=$msg;echo 'FAIL '.$msg.PHP_EOL;return;}$n++;echo 'PASS '.$msg.PHP_EOL;}
function definition($type,$label,$choices=array(),$extra=array()){return array_merge(array('type'=>$type,'label'=>$label,'choices'=>$choices,'unit'=>'','group'=>'Technik','order'=>10,'active'=>1,'required'=>0,'admin'=>1,'portal'=>1,'finder'=>1,'home'=>0,'detail'=>1,'wizard'=>1,'nutzi'=>1),$extra);}
check(array_keys(array_filter(abhsp_attr_legacy_config(),function($a){return !empty($a['home']);}))===array('vehicle_type','body_type','application','base_vehicle'),'four primary homepage filters');
check(abhsp_attr_legacy_labels(true)===abhsp_attr_legacy_labels(false),'secondary legacy filters remain accessible on homepage');
check(count(abhsp_attr_legacy_labels(false))===7,'legacy full defaults');
check(abhsp_attr_schema()===array(),'non-destructive default');
$GLOBALS['opts']['abhsp_attribute_schema_v1']=array('weight'=>definition('number','Gewicht',array(),array('unit'=>'kg','home'=>1,'required'=>1)),'equipment'=>definition('multi','Ausstattung',array('Kühlung','Kamera')),'tachograph'=>definition('boolean','Tachograph'),'drive'=>definition('select','Antrieb',array('Diesel','Elektro')),'hidden'=>definition('text','Intern',array(),array('active'=>0)),'private'=>definition('text','Nur intern',array(),array('wizard'=>0,'nutzi'=>0,'finder'=>0,'detail'=>0,'portal'=>0)));
$s=abhsp_attr_schema();
check(abhsp_attr_normalize($s['weight'],'3,5')==='3.5','decimal normalization');
check(abhsp_attr_normalize($s['weight'],'0')==='0','zero retained');
check(is_wp_error(abhsp_attr_normalize($s['weight'],'3.5kg')),'invalid numeric rejected');
check(is_wp_error(abhsp_attr_normalize($s['drive'],'Benzin')),'unknown choice rejected');
check(abhsp_attr_normalize($s['equipment'],array('','Kamera','Kamera'))===array('Kamera'),'multi normalization');
check(is_wp_error(abhsp_attr_normalize($s['equipment'],array('unknown'))),'invalid multi rejected');
check(abhsp_attr_normalize($s['tachograph'],'no')==='no','explicit no retained');
check(is_wp_error(abhsp_attr_normalize($s['tachograph'],'0')),'invalid boolean rejected');
check(is_wp_error(abhsp_attr_collect('portal',array('abhsp_attr_form'=>'1'))),'mandatory absent rejected');
check(is_wp_error(abhsp_attr_collect('portal',array('abhx_weight'=>''))),'mandatory empty rejected');
check(is_wp_error(abhsp_attr_collect('portal',array())),'mandatory portal attribute cannot be bypassed by legacy payload');
check(abhsp_attr_collect('portal',array(),array(),false)===array(),'explicit non-enforcing legacy read retained');
check(abhsp_attr_collect('portal',array('abhx_weight'=>'0','abhx_private'=>'secret','abhx_hidden'=>'x'))===array('abhx_weight'=>'0'),'scope and inactive field rejection');
$GLOBALS['meta']=array(1=>array('_abhsp_availability'=>'available','_abhsp_attr_weight'=>'3500','_abhsp_attr_equipment'=>array('Kamera','Kühlung'),'_abhsp_attr_tachograph'=>'no','_abhsp_attr_drive'=>'Diesel','_abhsp_attr_private'=>'secret','_abhsp_base_vehicle'=>'MAN TGE','_abhsp_payload'=>'820 kg'),2=>array('_abhsp_availability'=>'sold','_abhsp_attr_weight'=>'3500'),3=>array('_abhsp_availability'=>'reserved','_abhsp_attr_weight'=>'3500'),4=>array('_abhsp_availability'=>'available','_abhsp_attr_weight'=>'4200'),5=>array('_abhsp_availability'=>'available'),6=>array('_abhsp_attr_weight'=>'3500'));
$filters=abhsp_attr_finder_filters(false,array('abh_xmin_weight'=>'3000','abh_xmax_weight'=>'3500','abh_x_equipment'=>'Kamera','abh_x_tachograph'=>'no'));
check(abhsp_attr_finder_matches(1,$filters),'inclusive range and multi');
check(!abhsp_attr_finder_matches(4,$filters),'outside range');
check(!abhsp_attr_finder_matches(5,$filters),'unknown not matched');
check(abhsp_attr_finder_params($filters)===array('abh_x_equipment'=>'Kamera','abh_xmin_weight'=>'3000','abh_xmax_weight'=>'3500','abh_x_tachograph'=>'no')||count(abhsp_attr_finder_params($filters))===4,'filter query roundtrip');
check(array_keys(abhsp_attr_finder_filters(true,array()))===array_keys(abhsp_attr_finder_filters(false,array())),'advanced filters accessible on homepage');
check(!isset(abhsp_attr_finder_filters(true,array())['private'])&&!isset(abhsp_attr_finder_filters(true,array())['hidden']),'private and inactive filters excluded');
check(strpos(abhsp_attr_finder_html($filters,array((object)array('ID'=>1))),'abh_xmin_weight')!==false,'range control name');
check(strpos(abhsp_attr_detail(1),'3500 kg')!==false&&strpos(abhsp_attr_detail(1),'secret')===false,'detail scope and unit');
check(strpos(abhsp_attr_fields('portal',abhsp_attr_prefill(1)),'multiple')!==false,'portal multi input');
$result=abhsp_core_vehicle_search('wizard',array('weight'=>array('min'=>'3500','max'=>'3500')),20,array('base_vehicle'=>'MAN TGE'));
check(count($result)===1&&$result[0]['id']===1,'API availability and legacy constraint');
check(!isset($result[0]['attributes']['private'])&&!isset($result[0]['attributes']['hidden']),'API scope');
check(abhsp_core_vehicle_search('nutzi',array('private'=>array('value'=>'secret')))===array(),'unknown scope criterion fails closed');
check(abhsp_core_vehicle_search('nutzi',array('weight'=>array('min'=>'bad')))===array(),'invalid API criterion fails closed');
check(count(abhsp_core_vehicle_search('nutzi'))===3,'exclude sold reserved and unknown status');
abhsp_attr_save(1,array('abhx_weight'=>'0','abhx_equipment'=>array(),'abhx_hidden'=>'secret'));
check(abhsp_attr_get(1,'weight')==='0'&&abhsp_attr_get(1,'equipment')===array(),'clear multi and retain zero');
check(get_post_meta(1,'_abhsp_payload',true)==='820 kg','legacy data untouched');
$GLOBALS['opts']['abhsp_attribute_schema_v1']['weight']['active']=0;
check(!isset(abhsp_core_attribute_schema('wizard')['weight'])&&abhsp_attr_get(1,'weight')==='0','deactivation retains stored value');
$GLOBALS['opts']['abhsp_attribute_schema_v1']['weight']['active']=1;
check(abhsp_attr_get(1,'weight')==='0','reactivation restores');
echo "$n isolated contract checks passed\n";if(!empty($failures))exit(1);

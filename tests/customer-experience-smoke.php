<?php
// Isolated customer-experience smoke test. Run with PHP CLI from repository root.
define('ABSPATH', __DIR__);
function add_action(...$a){}
function add_filter(...$a){}
function absint($v){return abs((int)$v);}
function wp_strip_all_tags($v){return strip_tags($v);}
function remove_accents($v){return strtr($v,array('ü'=>'u','Ü'=>'U','ä'=>'a','ö'=>'o','ß'=>'ss'));}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function abhsp_maker_public($p){return $p&&$p->post_type==='abh_manufacturer'&&$p->post_status==='publish'&&$p->post_password===''&&get_post_meta($p->ID,'_abhsp_public_enabled',true)==='1';}
function wp_unslash($s){return stripslashes($s);}
require __DIR__.'/../abh-solutions-platform/includes/customer-experience.php';
require __DIR__.'/../abh-solutions-platform/includes/vehicle-advisor.php';
$p=(object)array('ID'=>1,'post_title'=>'MAN TGE','post_content'=>'','post_excerpt'=>'');
$GLOBALS['posts']=array(1=>$p,2=>(object)array('ID'=>2,'post_type'=>'abh_manufacturer','post_status'=>'publish','post_password'=>'','post_title'=>'Testhersteller'));
$GLOBALS['meta']=array(1=>array('_abhsp_body_type'=>'Mobile Werkstatt','_abhsp_application'=>'Handwerk','_abhsp_base_vehicle'=>'MAN TGE','_abhsp_availability'=>'available','_abhsp_manufacturer_id'=>2),2=>array('_abhsp_public_enabled'=>'1'));
$n=0;
$check=function($ok,$label)use(&$n){if(!$ok){fwrite(STDERR,"FAIL ".$label.PHP_EOL);exit(1);}echo "PASS ".$label.PHP_EOL;$n++;};
$check(abhsp_cx_search_matches($p,'MAN Handwerk'),'combined search');
$check(!abhsp_cx_search_matches($p,'MAN Kühlung'),'all terms required');
$check(abhsp_cx_search_matches($p,'werkstatt'),'body metadata search');
$check(abhsp_cx_search_matches($p,'Testhersteller'),'public maker search');
$GLOBALS['meta'][2]['_abhsp_public_enabled']='0';
$check(!abhsp_cx_search_matches($p,'Testhersteller'),'hidden maker excluded');
$check(abhsp_cx_search_matches($p,''),'empty search');
$check(abhsp_cx_availability_rank(1)===0,'available rank');
$a=array('industry'=>'craft','body'=>'workshop','size'=>'van','timing'=>'available');
$m=abhsp_advisor_match($p,$a);
$check($m['score']===10&&!$m['unmatched'],'complete match');
$a['body']='cold';$m=abhsp_advisor_match($p,$a);
$check(count($m['unmatched'])===1&&$m['score']===7,'mismatch not hidden');
$a=array('industry'=>'any','body'=>'any','size'=>'any','timing'=>'any');
$check(abhsp_advisor_match($p,$a)['score']===0,'open preferences');
$GLOBALS['meta'][1]['_abhsp_availability']='reserved';
$check(abhsp_cx_availability_rank(1)===3,'reserved rank');
$a['timing']='available';$check(count(abhsp_advisor_match($p,$a)['unmatched'])===1,'immediate availability requirement');
$_GET=array('abh_need_industry'=>'craft','abh_need_body'=>'<script>','abh_need_size'=>array('van'));
$profile=abhsp_advisor_inquiry_profile();
$check(strpos($profile,'Handwerk')!==false,'known profile selection');
$check(strpos($profile,'script')===false,'arbitrary profile text excluded');
$check(strpos($profile,'Kastenwagen')===false,'array input ignored');
$_GET=array();$check(abhsp_advisor_inquiry_profile()==='','no profile without choices');
echo $n." checks passed".PHP_EOL;

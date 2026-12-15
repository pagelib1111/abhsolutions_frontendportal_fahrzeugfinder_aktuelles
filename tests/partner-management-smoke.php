<?php
/** Isolated Alpha 4 policy tests. No real accounts, database, or email. */
define('ABSPATH', __DIR__.'/');
class WP_User {public $ID;public $roles;function __construct($id,$roles){$this->ID=$id;$this->roles=$roles;}}
class WP_Error {public $code;function __construct($code,$message){$this->code=$code;}}
function add_action(...$a){}
function add_filter($hook,$callback,$priority=10){$GLOBALS['filters'][$hook]=$callback;}
function current_user_can($cap){return in_array($cap,$GLOBALS['caps'],true);}
function get_user_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function absint($value){return abs((int)$value);}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
require __DIR__.'/../abh-solutions-platform/includes/approval-safety.php';
require __DIR__.'/../abh-solutions-platform/includes/partner-management.php';
function check($ok,$label){if(!$ok)throw new RuntimeException('FAIL '.$label);echo "PASS $label\n";}
$GLOBALS['posts']=[11=>(object)['post_type'=>'abh_manufacturer','post_status'=>'publish'],12=>(object)['post_type'=>'abh_manufacturer','post_status'=>'publish']];
$GLOBALS['meta']=[2=>['_abhsp_manufacturer_id'=>'11']];
$GLOBALS['caps']=[];
$partner=new WP_User(2,['abh_partner']);
$pending=new WP_User(2,['abh_partner_pending']);
$admin=new WP_User(1,['administrator']);
$mixed=new WP_User(2,['abh_partner','administrator']);
check(abhsp_pm_manageable($partner),'Partner manageable');
check(!abhsp_pm_manageable($pending),'Pending not manageable');
check(!abhsp_pm_manageable($admin),'Admin protected');
check(!abhsp_pm_manageable($mixed),'Mixed roles protected');
check(!abhsp_pm_can_manage(),'No capabilities denied');
$GLOBALS['caps']=['manage_options'];check(!abhsp_pm_can_manage(),'Missing edit users denied');
$GLOBALS['caps']=['edit_users'];check(!abhsp_pm_can_manage(),'Missing manage options denied');
$GLOBALS['caps']=['manage_options','edit_users'];check(abhsp_pm_can_manage(),'Both capabilities allowed');
check(abhsp_safety_partner_allowed($partner,11),'Legacy partner can access own manufacturer');
check(!abhsp_safety_partner_allowed($partner,12),'Other manufacturer denied');
check(!abhsp_safety_partner_allowed($pending,11),'Pending denied');
$GLOBALS['meta'][2]['_abhsp_access_state']='suspended';
check(abhsp_pm_suspended(2),'Suspension detected');
check(!abhsp_safety_partner_allowed($partner,11),'Suspended partner denied');
$auth=$GLOBALS['filters']['wp_authenticate_user'];
check($auth($partner) instanceof WP_Error,'Suspended login denied');
check($auth($admin)===$admin,'Admin login unaffected');
$GLOBALS['meta'][2]['_abhsp_access_state']='approved';
check($auth($partner)===$partner,'Approved login allowed');
check(abhsp_safety_partner_allowed($partner,11),'Approved owner allowed');
echo "17 checks passed\n";

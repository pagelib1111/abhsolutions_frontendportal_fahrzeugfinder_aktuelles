<?php
if (!defined('ABSPATH')) exit;

/** Alpha 1: strict ownership, state transitions and review locks. No data migration. */
function abhsp_safety_availability_labels() {
    return array('available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert','sold'=>'Verkauft');
}
function abhsp_safety_availability_valid($value) {
    return is_string($value) && array_key_exists($value, abhsp_safety_availability_labels());
}
function abhsp_safety_manufacturer_valid($id) {
    $id=absint($id);
    if (!$id) return false;
    $post=get_post($id);
    return $post && $post->post_type==='abh_manufacturer' && $post->post_status==='publish';
}
function abhsp_safety_target($id,$type,$manufacturer_id) {
    if (!in_array($type,array('vehicle','news'),true) || !abhsp_safety_manufacturer_valid($manufacturer_id) || !$id) return false;
    $post=get_post($id);
    return $post && $post->post_type===($type==='vehicle'?'abh_vehicle':'abh_update') && $post->post_status==='publish' && absint(get_post_meta($id,'_abhsp_manufacturer_id',true))===absint($manufacturer_id) ? $post : false;
}
function abhsp_safety_partner_allowed($user,$manufacturer_id) {
    return $user && in_array(get_user_meta($user->ID,'_abhsp_access_state',true),array('','approved'),true) && in_array('abh_partner',(array)$user->roles,true) && !in_array('abh_partner_pending',(array)$user->roles,true) && abhsp_safety_manufacturer_valid($manufacturer_id) && absint(get_user_meta($user->ID,'_abhsp_manufacturer_id',true))===absint($manufacturer_id);
}
function abhsp_safety_review_open($post) {
    return $post && $post->post_type==='abh_submission' && in_array($post->post_status,array('pending','publish'),true) && get_post_meta($post->ID,'_abhsp_review_state',true)==='pending' && !absint(get_post_meta($post->ID,'_abhsp_published_id',true));
}
function abhsp_safety_revision($id) {
    // Legacy submissions get a stable fingerprint without a database write.
    $post=get_post($id);
    return hash('sha256',serialize(array($id,$post?$post->post_status:'',$post?$post->post_title:'',$post?$post->post_modified_gmt:'',get_post_meta($id,'_abhsp_review_revision',true),get_post_meta($id,'_abhsp_review_state',true),get_post_meta($id,'_abhsp_payload',true),get_post_meta($id,'_abhsp_manufacturer_id',true),get_post_meta($id,'_abhsp_target_id',true),get_post_meta($id,'_abhsp_type',true),get_post_meta($id,'_abhsp_review_log',true))));
}
/** Fingerprint the actual published entry, not volatile editor locks or cache data. */
function abhsp_safety_target_revision($id) {
    $post=get_post($id);
    if (!$post) return '';
    $meta=array();
    foreach(get_post_meta($id) as $key=>$values) {
        if ($key==='_thumbnail_id'||strpos($key,'_abhsp_')===0) $meta[$key]=$values;
    }
    ksort($meta);
    return hash('sha256',serialize(array($post->post_type,$post->post_status,$post->post_title,$post->post_content,$post->post_excerpt,$post->post_author,$meta)));
}
function abhsp_safety_revision_matches($id,$raw) {
    return is_string($raw) && hash_equals(abhsp_safety_revision($id),$raw);
}
function abhsp_safety_touch_revision($id) {
    update_post_meta($id,'_abhsp_review_revision',wp_generate_uuid4());
}
function abhsp_safety_refresh($id) {
    clean_post_cache($id);
    wp_cache_delete($id,'post_meta');
}
function abhsp_safety_fail($message) {
    wp_die(esc_html($message),'ABH Solutions – Sicherheitsprüfung',array('response'=>400,'back_link'=>true));
}
/** MySQL/MariaDB connection-scoped locks protect concurrent requests, not a transaction. */
final class ABHSP_Review_Lock {
    private $key;
    private $held=true;
    private function __construct($key) { $this->key=$key; }
    public static function acquire($scope,$id) {
        global $wpdb;
        $db=defined('DB_NAME')?DB_NAME:'';
        $key='abhsp:'.substr(hash('sha256',$db.'|'.$wpdb->prefix.'|'.$scope.'|'.$id),0,56);
        $result=$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)',$key));
        if ((string)$result!=='1') return new WP_Error('abhsp_locked','Dieser Vorgang wird bereits bearbeitet oder die sichere Sperre ist nicht verfügbar. Bitte laden Sie die Seite neu.');
        $lock=new self($key);
        register_shutdown_function(array($lock,'release'));
        return $lock;
    }
    public function release() {
        if (!$this->held) return;
        $this->held=false;
        global $wpdb;
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$this->key));
    }
}
function abhsp_safety_lock($scope,$id) {
    $lock=ABHSP_Review_Lock::acquire($scope,$id);
    if (is_wp_error($lock)) abhsp_safety_fail($lock->get_error_message());
    return $lock;
}
function abhsp_safety_status_select($name,$value,$required=true) {
    $html='<select name="'.esc_attr($name).'"'.($required?' required':'').'><option value="">Bitte auswählen</option>';
    foreach(abhsp_safety_availability_labels() as $key=>$label) $html.='<option value="'.esc_attr($key).'"'.selected($value,$key,false).'>'.esc_html($label).'</option>';
    return $html.'</select>';
}
function abhsp_safety_news_valid($payload) {
    if (!in_array($payload['news_kind']??'',array('novelty','trade_fair','event','sale_of_month','other'),true)) return false;
    $date=$payload['event_date']??'';
    if ($date==='') return true;
    if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)) return false;
    return checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
}
function abhsp_safety_vehicle_valid($payload) {
    if (!abhsp_safety_availability_valid($payload['availability']??null)) return false;
    foreach(array('vehicle_type','body_type','application') as $key) if (!isset($payload[$key]) || !is_string($payload[$key]) || trim($payload[$key])==='') return false;
    return true;
}
function abhsp_safety_origin_exists($id,$type) {
    // If a former attempt created a draft but stopped before completing, fail closed instead of duplicating it.
    return (bool)get_posts(array('post_type'=>$type,'post_status'=>array_keys(get_post_stati()),'numberposts'=>1,'fields'=>'ids','meta_key'=>'_abhsp_origin_submission_id','meta_value'=>$id,'suppress_filters'=>true));
}

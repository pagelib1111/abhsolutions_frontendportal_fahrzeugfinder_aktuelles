<?php
/** Beta 1: anonymous, browser-local shortlist and live public vehicle comparison. */
if (!defined('ABSPATH')) exit;
function abhsp_cx_assets() {
    wp_enqueue_style('abhsp-customer',ABHSP_URL.'assets/customer-experience.css',array(),ABHSP_VERSION);
    wp_enqueue_script('abhsp-customer',ABHSP_URL.'assets/customer-experience.js',array(),ABHSP_VERSION,true);
    wp_localize_script('abhsp-customer','abhspCX',array('endpoint'=>rest_url('abhsp/v1/vehicles/compare'),'finder'=>abhsp_finder_archive_url(),'profile'=>function_exists('abhsp_advisor_catalog')?abhsp_advisor_catalog():array()));
}
function abhsp_cx_actions($id) {
    if(get_post_status($id)!=='publish'||get_post_type($id)!=='abh_vehicle'||get_post_field('post_password',$id)!=='')return '';
    abhsp_cx_assets();
    return '<div class="abhcx-actions" data-abhcx-id="'.esc_attr($id).'"><button type="button" class="abhcx-toggle" data-abhcx-save aria-pressed="false"><span aria-hidden="true">♡</span> Merken</button><button type="button" class="abhcx-toggle" data-abhcx-compare aria-pressed="false"><span aria-hidden="true">＋</span> Vergleichen</button></div>';
}
add_action('wp_footer',function(){
    if(!wp_script_is('abhsp-customer','enqueued'))return;
    echo '<aside class="abhcx-dock" hidden aria-label="Meine Fahrzeugauswahl"><strong>Meine Fahrzeugauswahl</strong><button type="button" data-abhcx-open="saved">Merkliste <span data-abhcx-count="saved">0</span></button><button type="button" data-abhcx-open="compare">Vergleich <span data-abhcx-count="compare">0</span>/3</button><span class="abhcx-sr" role="status" data-abhcx-status></span></aside><dialog class="abhcx-dialog" aria-labelledby="abhcx-heading"><div class="abhcx-dialog-head"><h2 id="abhcx-heading">Meine Fahrzeuge</h2><button type="button" data-abhcx-close aria-label="Schließen">×</button></div><div data-abhcx-content></div><p class="abhcx-note">Ihre Auswahl wird nur in diesem Browser gespeichert. Angaben und Verfügbarkeit können sich ändern.</p></dialog>';
},15);
add_action('rest_api_init',function(){
    register_rest_route('abhsp/v1','/vehicles/compare',array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>'abhsp_cx_public_vehicles','args'=>array('ids'=>array('required'=>true,'type'=>'string','validate_callback'=>function($value){return is_string($value)&&strlen($value)<=220&&preg_match('/^[1-9][0-9]*(,[1-9][0-9]*){0,19}$/D',$value); }))));
});
function abhsp_cx_public_vehicles($request) {
    $ids=array_values(array_unique(array_map('absint',explode(',',(string)$request->get_param('ids')))));
    if(count($ids)>20)return new WP_Error('abhcx_limit','Zu viele Fahrzeuge.',array('status'=>400));
    $result=array();
    foreach($ids as $id){
        $p=get_post($id);
        if(!$p||$p->post_type!=='abh_vehicle'||$p->post_status!=='publish'||$p->post_password!=='')continue;
        $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
        $status=get_post_meta($id,'_abhsp_availability',true);
        $labels=abhsp_safety_availability_labels();
        $facts=array('Hersteller'=>abhsp_maker_public(get_post($mid))?get_the_title($mid):'','Fahrzeugart'=>get_post_meta($id,'_abhsp_vehicle_type',true),'Aufbau'=>get_post_meta($id,'_abhsp_body_type',true),'Einsatzbereich'=>get_post_meta($id,'_abhsp_application',true),'Basisfahrzeug'=>get_post_meta($id,'_abhsp_base_vehicle',true),'Nutzlast'=>get_post_meta($id,'_abhsp_payload',true),'Standort'=>get_post_meta($id,'_abhsp_location',true),'Verfügbarkeit'=>$labels[$status?:'available']??'Auf Anfrage');
        $result[]=array('id'=>$id,'title'=>wp_strip_all_tags(get_the_title($id)),'url'=>get_permalink($id),'image'=>get_the_post_thumbnail_url($id,'medium_large')?:'','facts'=>array_map(function($v){return is_scalar($v)?wp_strip_all_tags((string)$v):'';},$facts));
    }
    $response=rest_ensure_response($result);$response->header('Cache-Control','no-store');return $response;
}


/** Search public vehicle facts as well as title and description. All terms must match. */
function abhsp_cx_search_normalize($value) {
    $value=remove_accents(wp_strip_all_tags((string)$value));return function_exists('mb_strtolower')?mb_strtolower($value,'UTF-8'):strtolower($value);
}
function abhsp_cx_search_matches($post,$keyword) {
    if(trim($keyword)==='')return true;
    $id=$post->ID;
    $parts=array($post->post_title,$post->post_content,$post->post_excerpt);
    foreach(array('vehicle_type','body_type','application','base_vehicle','payload','location','summary') as $key){
        $v=get_post_meta($id,'_abhsp_'.$key,true);if(is_scalar($v))$parts[]=$v;
    }
    $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
    $maker=get_post($mid);if(abhsp_maker_public($maker))$parts[]=$maker->post_title;
    $hay=abhsp_cx_search_normalize(implode(' ',$parts));
    $terms=preg_split('/\s+/u',trim(abhsp_cx_search_normalize($keyword)),-1,PREG_SPLIT_NO_EMPTY);
    foreach((array)$terms as $term)if(strpos($hay,$term)===false)return false;
    return true;
}
function abhsp_cx_availability_rank($id) {
    $rank=array('available'=>0,'on_request'=>1,'preparing'=>2,'reserved'=>3);
    return $rank[get_post_meta($id,'_abhsp_availability',true)?:'available']??4;
}
function abhsp_cx_quick_links($base,$params,$active) {
    $html='<div class="abhcx-quick" aria-label="Schnellauswahl"><span>Verfügbarkeit</span>';
    foreach(array(''=>'Alle Fahrzeuge','available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert') as $value=>$label){
        $args=$params;unset($args['abh_availability'],$args['abh_page']);if($value!=='')$args['abh_availability']=$value;
        $html.='<a data-abh-cx-quick href="'.esc_url(add_query_arg($args,$base)).'"'.($active===$value?' aria-current="true"':'').'>'.esc_html($label).'</a>';
    }
    return $html.'</div>';
}

/** Detail utility strip: real canonical URL, native share, copy and existing PDF route. */
function abhsp_cx_detail_tools($id,$inquire){
    $p=get_post($id);
    if(!$p||$p->post_type!=='abh_vehicle'||$p->post_status!=='publish'||$p->post_password!=='')return '';
    abhsp_cx_assets();
    $url=get_permalink($id);
    return '<aside class="abhcx-detail-tools" aria-label="Fahrzeugangebot weiterverwenden"><div><strong>Ihre Fahrzeugauswahl</strong><p>Speichern, teilen oder als Datenblatt mitnehmen.</p></div><div class="abhcx-detail-links"><button type="button" class="abhcx-toggle" data-abhcx-share="'.esc_url($url).'">Angebot teilen</button><button type="button" class="abhcx-toggle" data-abhcx-copy="'.esc_url($url).'">Link kopieren</button><a class="abhcx-toggle" href="'.esc_url(add_query_arg('abh_fahrzeug_pdf','1',$url)).'">PDF herunterladen ↓</a>'.($inquire?'<a class="abhcx-toggle" href="#fahrzeuganfrage">Kontakt aufnehmen →</a>':'').'</div><p class="abhcx-detail-status" role="status" data-abhcx-detail-status></p></aside>';
}

/** Shared selections are explicit URL parameters, never stored on the server. */
function abhsp_cx_shared_selection(){
    if(!isset($_GET['abh_selection'])||!is_string($_GET['abh_selection']))return '';
    $raw=wp_unslash($_GET['abh_selection']);
    if(strlen($raw)>220||!preg_match('/^[1-9][0-9]*(,[1-9][0-9]*){0,19}$/D',$raw))return '';
    $mode=isset($_GET['abh_selection_mode'])&&$_GET['abh_selection_mode']==='compare'?'compare':'saved';
    abhsp_cx_assets();
    return '<aside class="abhcx-shared" data-abhcx-shared="'.esc_attr($raw).'" data-abhcx-mode="'.esc_attr($mode).'"><strong>Eine Fahrzeugauswahl wurde mit Ihnen geteilt.</strong><p>Sie können die aktuellen Angebote ansehen, ohne Ihre eigene Merkliste zu verändern.</p><button type="button" class="abhsp-button" data-abhcx-view-shared>Geteilte Auswahl ansehen →</button></aside>';
}

/** Public manufacturer profile navigation. Respect all existing publication switches. */
function abhsp_cx_maker_overview($p,$sections){
    if(!abhsp_maker_public($p))return '';
    abhsp_cx_assets();
    $h='<nav class="abhcx-maker-nav" aria-label="Herstellerprofil">';
    foreach($sections as $id=>$label)$h.='<a href="#'.esc_attr($id).'">'.esc_html($label).'</a>';
    return $h.'</nav>';
}
function abhsp_cx_maker_events($id){
    if(!abhsp_maker_public(get_post($id))||abhsp_maker_meta($id,'news')!=='1')return array();
    return array_slice(abhsp_news_posts(array('manufacturer'=>$id,'events'=>1,'period'=>'upcoming')),0,3);
}
function abhsp_cx_maker_contact($id){
    if(!abhsp_maker_public(get_post($id)))return '';
    $url=abhsp_maker_meta($id,'contact');
    return $url?esc_url($url,array('http','https')):esc_url(home_url('/kontakt/'));
}

/** Optional integration contract for the independent Solution Assist plugin. */
add_filter('abhsa_customer_experience',function($value){
    return array('finder'=>abhsp_finder_archive_url(),'makers'=>home_url('/aufbauhersteller/'));
});

/** Beta 2: anonymous personal workspace; no server-side customer record. */
function abhsp_cx_workspace(){
    abhsp_cx_assets();
    return '<section class="abhcx-workspace" data-abhcx-workspace hidden aria-label="Mein Fahrzeug-Cockpit"><header><span>ABH SOLUTIONS</span><h2>Mein Fahrzeug-Cockpit</h2><p>Ihre Fahrzeugrecherche an einem Ort.</p></header><div class="abhcx-workspace-grid"><button type="button" data-abhcx-open="saved"><strong>Meine Merkliste</strong><span data-abhcx-count="saved">0</span> Fahrzeuge</button><button type="button" data-abhcx-open="compare"><strong>Mein Vergleich</strong><span data-abhcx-count="compare">0</span> Fahrzeuge</button></div><div data-abhcx-profile></div><small>Auswahl und Anforderungsprofil bleiben in diesem Browser. Keine Registrierung erforderlich.</small></section>';
}

/** Beta 2: explainable alternatives, using only released data and explicit availability. */
function abhsp_cx_similarity_profile($id){
    $p=array();foreach(array('body_type','application','base_vehicle','vehicle_type') as $k){
        $v=get_post_meta($id,'_abhsp_'.$k,true);$p[$k]=is_scalar($v)?trim(abhsp_cx_search_normalize($v)):'';
    }
    $p['payload']=null;
    // Use the public facts, not hidden dynamic attributes. Only explicit kg values are comparable.
    foreach(abhsp_detail_facts($id) as $facts){if(!isset($facts['Nutzlast'])||!is_scalar($facts['Nutzlast']))continue;
        if(preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*kg$/iD',trim((string)$facts['Nutzlast']),$m)){
            $kg=(float)str_replace(',','.',$m[1]);if($kg>0)$p['payload']=$kg;
        }
    }
    return $p;
}
function abhsp_cx_similarity($a,$b){
    $score=0;$reasons=array();$core=false;
    foreach(array('body_type'=>array(45,'Gleiche Aufbauart'),'application'=>array(35,'Gleicher Einsatzbereich'),'vehicle_type'=>array(10,'Gleiche Fahrzeugart')) as $k=>$rule){
        if(!empty($a[$k])&&!empty($b[$k])&&$a[$k]===$b[$k]){$score+=$rule[0];$reasons[]=$rule[1];if($k!=='vehicle_type')$core=true;}
    }
    if(!$core)return array('score'=>0,'reasons'=>array());
    if(!empty($a['base_vehicle'])&&!empty($b['base_vehicle'])){
        if($a['base_vehicle']===$b['base_vehicle']){$score+=10;$reasons[]='Gleiches Basisfahrzeug';}
        else $reasons[]='Alternative Fahrzeugbasis';
    }
    if(!empty($a['payload'])&&!empty($b['payload'])&&abs($a['payload']-$b['payload'])/$a['payload']<=0.15){$score+=15;$reasons[]='Nutzlast innerhalb von 15 %';}
    return array('score'=>$score,'reasons'=>$reasons);
}
function abhsp_cx_alternatives($id){
    if(!abhsp_detail_public_vehicle(get_post($id)))return array();
    $profile=abhsp_cx_similarity_profile($id);$criteria=array('relation'=>'OR');
    foreach(array('body_type','application') as $k){$v=get_post_meta($id,'_abhsp_'.$k,true);if(is_string($v)&&trim($v)!=='')$criteria[]=array('key'=>'_abhsp_'.$k,'value'=>$v);}
    if(count($criteria)<2)return array();
    $posts=get_posts(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'numberposts'=>200,'post__not_in'=>array($id),'meta_query'=>$criteria,'orderby'=>'date','order'=>'DESC'));
    $out=array();$rank=array('available'=>0,'on_request'=>1,'preparing'=>2,'reserved'=>3);
    foreach($posts as $p){
        if($p->ID==$id||!abhsp_detail_public_vehicle($p))continue;
        $status=get_post_meta($p->ID,'_abhsp_availability',true);if(!isset($rank[$status]))continue;
        $match=abhsp_cx_similarity($profile,abhsp_cx_similarity_profile($p->ID));if(!$match['score'])continue;
        if($status==='available')$match['reasons'][]='Sofort verfügbar';
        $out[]=array_merge($match,array('id'=>$p->ID,'rank'=>$rank[$status]));
    }
    usort($out,function($a,$b){return ($b['score']<=>$a['score'])?:($a['rank']<=>$b['rank'])?:($b['id']<=>$a['id']);});
    return array_slice($out,0,3);
}

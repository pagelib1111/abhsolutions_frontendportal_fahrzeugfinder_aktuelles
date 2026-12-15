<?php
/** Guided vehicle discovery: public data only, transparent preference scoring, no customer data storage. */
defined('ABSPATH') || exit;
function abhsp_advisor_catalog(){
    return array(
        'industry'=>array('label'=>'Wo setzen Sie Ihr Fahrzeug ein?','options'=>array(
            'craft'=>array('Handwerk',array('handwerk','werkstatt','regalsystem')),
            'logistics'=>array('Transport & Logistik',array('logistik','stuckgut','transport')),
            'cold'=>array('Kühltransport',array('kuhl','frischdienst','tiefkuhl','lebensmittel','pharma')),
            'service'=>array('Service & Montage',array('service','montage','werkstatt')),
            'construction'=>array('Bau & Gewerbe',array('bau','kipper','pritsche')),
            'municipal'=>array('Kommunale Aufgaben',array('kommunal')),
            'delivery'=>array('Kurier & Lieferung',array('kurier','paket','liefer')),
            'any'=>array('Individuelle Lösung',array()))),
        'body'=>array('label'=>'Welche Aufbaulösung benötigen Sie?','options'=>array(
            'box'=>array('Geschlossener Laderaum',array('kasten','koffer')),
            'open'=>array('Offene Ladefläche',array('pritsche','kipper')),
            'workshop'=>array('Mobile Werkstatt',array('werkstatt','regalsystem')),
            'cold'=>array('Temperaturgeführter Transport',array('kuhl','frischdienst','tiefkuhl')),
            'any'=>array('Noch offen – bitte beraten',array()))),
        'size'=>array('label'=>'Welche Fahrzeuggröße bevorzugen Sie?','options'=>array(
            'van'=>array('Transporter / Kastenwagen',array('transporter','kastenwagen','sprinter','crafter','tge','transit','ducato','daily')),
            'truck'=>array('Lkw / schweres Nutzfahrzeug',array('lkw','lastkraftwagen','sattel')),
            'trailer'=>array('Anhänger / Auflieger',array('anhanger','auflieger')),
            'any'=>array('Noch offen',array()))),
        'timing'=>array('label'=>'Wann benötigen Sie das Fahrzeug?','options'=>array(
            'available'=>array('Möglichst sofort',array()),
            'flexible'=>array('In den nächsten Monaten / flexibel',array()),
            'any'=>array('Ich möchte mich zunächst informieren',array())))
    );
}
function abhsp_advisor_match($post,$answers){
    $catalog=abhsp_advisor_catalog();$score=0;$matched=array();$unmatched=array();
    foreach(array('industry'=>3,'body'=>3,'size'=>2) as $key=>$weight){
        $choice=$answers[$key]??'any';$option=$catalog[$key]['options'][$choice]??null;
        if(!$option||!$option[1])continue;
        $found=false;foreach($option[1] as $term){if(abhsp_cx_search_matches($post,$term)){$found=true;break;}}
        if($found){$score+=$weight;$matched[]=$option[0];}else $unmatched[]=$option[0];
    }
    $status=get_post_meta($post->ID,'_abhsp_availability',true)?:'available';
    if(($answers['timing']??'any')==='available'){
        if($status==='available'){$score+=2;$matched[]='Sofort verfügbar';}else $unmatched[]='Sofortige Verfügbarkeit';
    }
    return array('score'=>$score,'matched'=>$matched,'unmatched'=>$unmatched);
}
add_action('rest_api_init',function(){
    $args=array();
    foreach(abhsp_advisor_catalog() as $key=>$group){$args[$key]=array('required'=>true,'type'=>'string','enum'=>array_keys($group['options']));}
    register_rest_route('abhsp/v1','/vehicles/advisor',array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>'abhsp_advisor_results','args'=>$args));
});
function abhsp_advisor_results($request){
    $answers=array();foreach(abhsp_advisor_catalog() as $key=>$group){$value=$request->get_param($key);if(!is_string($value)||!isset($group['options'][$value]))return new WP_Error('abh_advisor_invalid','Ungültige Auswahl.',array('status'=>400));$answers[$key]=$value;}
    $query=new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'posts_per_page'=>-1,'no_found_rows'=>true,'ignore_sticky_posts'=>true));
    $results=array();$labels=abhsp_safety_availability_labels();
    foreach($query->posts as $post){
        $status=get_post_meta($post->ID,'_abhsp_availability',true)?:'available';if($status==='sold')continue;
        $match=abhsp_advisor_match($post,$answers);
        if($match['unmatched'])continue;
        $mid=absint(get_post_meta($post->ID,'_abhsp_manufacturer_id',true));$maker=get_post($mid);
        $results[]=array_merge($match,array('id'=>$post->ID,'title'=>wp_strip_all_tags($post->post_title),'url'=>get_permalink($post->ID),'image'=>get_the_post_thumbnail_url($post->ID,'medium_large')?:'','manufacturer'=>abhsp_maker_public($maker)?wp_strip_all_tags($maker->post_title):'','status'=>$labels[$status]??'Auf Anfrage'));
    }
    usort($results,function($a,$b){return ($b['score']<=>$a['score'])?:($b['id']<=>$a['id']);});
    $response=rest_ensure_response(array('total'=>count($results),'vehicles'=>array_slice($results,0,6)));$response->header('Cache-Control','no-store');return $response;
}
function abhsp_advisor_shortcode(){
    abhsp_cx_assets();
    wp_enqueue_script('abhsp-advisor',ABHSP_URL.'assets/vehicle-advisor.js',array('abhsp-customer'),ABHSP_VERSION,true);
    wp_localize_script('abhsp-advisor','abhspAdvisor',array('catalog'=>abhsp_advisor_catalog(),'endpoint'=>rest_url('abhsp/v1/vehicles/advisor'),'finder'=>abhsp_finder_archive_url(),'contact'=>home_url('/kontakt/')));
    return '<section class="abhadv" data-abh-advisor><div class="abhadv-intro"><span class="abhsp-eyebrow">ABH FAHRZEUGBERATER</span><h2>Was muss Ihr Fahrzeug leisten?</h2><p>Vier kurze Fragen führen Sie zu Fahrzeugangeboten, die zu Ihren Angaben passen.</p><button type="button" class="abhsp-button" data-abhadv-start hidden>Fahrzeugberatung starten →</button><noscript><a href="'.esc_url(abhsp_finder_archive_url()).'">Zum Fahrzeugfinder</a></noscript></div><div class="abhadv-panel" hidden></div></section>';
}
add_action('init',function(){add_shortcode('abh_fahrzeugberater','abhsp_advisor_shortcode');});

/** Accept only known advisor selections, never arbitrary URL message text. */
function abhsp_advisor_inquiry_profile(){
    $lines=array();
    foreach(abhsp_advisor_catalog() as $key=>$group){
        $name='abh_need_'.$key;
        if(!isset($_GET[$name])||!is_string($_GET[$name]))continue;
        $value=wp_unslash($_GET[$name]);
        if(isset($group['options'][$value]))$lines[]=$group['label'].' '.$group['options'][$value][0];
    }
    return $lines?"Mein Anforderungsprofil:\n".implode("\n",$lines)."\n\nWeitere Wünsche: ":'';
}

<?php
/** 0.9.4: sales-facing presentation, additive settings, no vehicle data migration. */
if (!defined('ABSPATH')) exit;
function abhsp_sales_highlight_options(){
    $out=array('legacy:base_vehicle'=>'Basisfahrzeug','legacy:body_type'=>'Aufbauart','legacy:vehicle_type'=>'Fahrzeugart','legacy:application'=>'Einsatzbereich','legacy:payload'=>'Nutzlast (bisheriges Feld)','legacy:location'=>'Standort');
    foreach(abhsp_attr_schema() as $key=>$a)if(abhsp_attr_enabled($a,'detail'))$out['attr:'.$key]=$a['label'];
    return $out;
}
function abhsp_sales_highlight_keys(){
    $default=array('attr:zulaessiges_gesamtgewicht','attr:nutzlast','attr:antriebsart','attr:radstand','attr:kuehltechnik','legacy:body_type','attr:anzahl_sitzplaetze','attr:lieferzeit','legacy:payload','legacy:base_vehicle','legacy:application');
    $saved=get_option('abhsp_sales_highlight_keys',null);
    return is_array($saved)?$saved:$default;
}
function abhsp_sales_settings_html(){
    $h='<h2>Fahrzeugdetailseite</h2><p>Bis zu sechs gepflegte Highlight-Werte erscheinen direkt unter der Fahrzeugpräsentation. Die Reihenfolge folgt der folgenden Liste; leere und nicht freigegebene Werte werden ausgeblendet.</p><input type="hidden" name="sales_settings_present" value="1"><label><input type="checkbox" name="sales_sticky" value="1" '.checked(get_option('abhsp_sales_sticky',0),1,false).'> Abschnittsnavigation beim Scrollen fixieren</label><div style="columns:2;max-width:850px;margin:12px 0">';
    $options=abhsp_sales_highlight_options();$keys=abhsp_sales_highlight_keys();$ordered=array();foreach($keys as $k)if(isset($options[$k]))$ordered[$k]=$options[$k];$ordered+=$options;
    foreach($ordered as $k=>$label)$h.='<label style="display:block;break-inside:avoid;margin:5px 0"><input type="checkbox" name="sales_highlights[]" value="'.esc_attr($k).'" '.checked(in_array($k,$keys,true),true,false).'> '.esc_html($label).'</label>';
    return $h.'</div>';
}
function abhsp_sales_save_settings($p){
    if(empty($p['sales_settings_present']))return;
    $allowed=abhsp_sales_highlight_options();$keys=array();foreach((array)($p['sales_highlights']??array()) as $key)if(is_string($key)&&isset($allowed[$key]))$keys[]=$key;
    update_option('abhsp_sales_highlight_keys',array_values(array_unique($keys)),false);update_option('abhsp_sales_sticky',empty($p['sales_sticky'])?0:1,false);
}
function abhsp_sales_highlight_values($id){
    $schema=abhsp_attr_schema();$options=abhsp_sales_highlight_options();$out=array();$labels=array();
    foreach(abhsp_sales_highlight_keys() as $key){if(!is_string($key)||!isset($options[$key]))continue;list($source,$k)=explode(':',$key,2);$label=$options[$key];
        if($source==='legacy'){$v=get_post_meta($id,'_abhsp_'.$k,true);if($k==='payload')$label='Nutzlast';if(!is_scalar($v)||$v==='')continue;}
        else{$a=$schema[$k];$v=abhsp_attr_get($id,$k);if(abhsp_attr_empty($v))continue;if($a['type']==='boolean'){if(!in_array($v,array('yes','no'),true))continue;$v=$v==='yes'?'Ja':'Nein';}else{$v=implode(', ',array_filter((array)$v,'is_scalar'));if($v==='')continue;}if($a['unit'])$v.=' '.$a['unit'];}
        if(isset($labels[$label]))continue;$labels[$label]=true;$out[$key]=array('label'=>$label,'value'=>(string)$v);if(count($out)>=6)break;
    }return $out;
}
function abhsp_sales_icon($key){
    $icons=array('weight'=>'<path d="M5 8h14l2 13H3L5 8Z"/><circle cx="12" cy="5" r="3"/>','ruler'=>'<path d="m3 16 13-13 5 5L8 21zM7 12l3 3m1-7 3 3m1-7 3 3"/>','fuel'=>'<path d="M4 21V4h10v17M2 21h14M6 7h6v5H6zM14 13h3v5a2 2 0 0 0 4 0V9l-3-3"/>','snow'=>'<path d="M12 2v20M3.3 7l17.4 10M3.3 17 20.7 7M9 4l3 3 3-3M9 20l3-3 3 3"/>','truck'=>'<path d="M2 5h13v13H2zM15 10h4l3 4v4h-7"/><circle cx="6" cy="19" r="2"/><circle cx="18" cy="19" r="2"/>','list'=>'<path d="M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1"/>','tool'=>'<path d="m14 6 4-4a6 6 0 0 1-7 8L4 20l-2-2 10-10a6 6 0 0 1 8-7"/>','mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>','building'=>'<path d="M3 21V8l9-5 9 5v13M9 21v-6h6v6M7 10h2m6 0h2"/>','check'=>'<path d="m5 12 4 4L19 6"/>');
    $map=array('attr:zulaessiges_gesamtgewicht'=>'weight','attr:nutzlast'=>'weight','legacy:payload'=>'weight','attr:antriebsart'=>'fuel','attr:radstand'=>'ruler','attr:fahrzeughoehe'=>'ruler','attr:laderaumlaenge'=>'ruler','attr:kuehltechnik'=>'snow','legacy:body_type'=>'truck','legacy:base_vehicle'=>'truck');$key=$map[$key]??$key;
    return '<svg class="abhsp-sales-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($icons[$key]??$icons['check']).'</svg>';
}
function abhsp_sales_highlights_html($id){$values=abhsp_sales_highlight_values($id);if(!$values)return ''; $h='<section class="abhsp-d-quick"><h2>Das Fahrzeug auf einen Blick</h2><dl>';foreach($values as $key=>$v)$h.='<div>'.abhsp_sales_icon($key).'<dt>'.esc_html($v['label']).'</dt><dd>'.esc_html($v['value']).'</dd></div>';return $h.'</dl></section>';}
function abhsp_sales_split_groups($groups){$tech=$equipment=array();foreach($groups as $g=>$rows){if(strtolower(trim($g))==='ausstattung')$equipment[$g]=$rows;else $tech[$g]=$rows;}return array($tech,$equipment);}
function abhsp_sales_navigation($p,$groups,$maker,$inquire){list($tech,$equipment)=abhsp_sales_split_groups($groups);$links=array();if(trim($p->post_content)!=='')$links['abh-beschreibung']=array('list','Beschreibung');if($tech)$links['abh-technische-daten']=array('truck','Technische Daten');if($equipment)$links['abh-ausstattung']=array('tool','Ausstattung');if($maker)$links['abh-herstellerprofil']=array('building','Hersteller');if($inquire)$links['fahrzeuganfrage']=array('mail','Anfrage');if(!$links)return ''; $h='<nav class="abhsp-d-jump'.(get_option('abhsp_sales_sticky',0)?' is-sticky':'').'" aria-label="Fahrzeuginformationen" data-abh-sales-nav>';foreach($links as $id=>$a)$h.='<a href="#'.esc_attr($id).'">'.abhsp_sales_icon($a[0]).esc_html($a[1]).'</a>';return $h.'</nav>';}
function abhsp_sales_data_html($groups){list($tech,$equipment)=abhsp_sales_split_groups($groups);$h='';foreach(array(array($tech,'abh-technische-daten','Technische Daten'),array($equipment,'abh-ausstattung','Ausstattung')) as $section){if(!$section[0])continue;$h.='<section id="'.$section[1].'" class="abhsp-d-section"><span class="abhsp-d-kicker">Fahrzeugdaten</span><h2>'.$section[2].'</h2><div class="abhsp-d-data">';foreach($section[0] as $g=>$rows){$h.='<section class="abhsp-d-data-group"><h3>'.abhsp_sales_icon($g==='Abmessungen'?'ruler':($g==='Ausstattung'?'tool':'list')).esc_html($g).'</h3><dl>';foreach($rows as $k=>$v)$h.='<div><dt>'.esc_html($k).'</dt><dd>'.esc_html($v).'</dd></div>';$h.='</dl></section>';}$h.='</div></section>';}return $h;}
function abhsp_sales_maker_card($id){$p=get_post(absint($id));if(!abhsp_maker_public($p))return ''; $summary=abhsp_maker_meta($id,'summary')?:abhsp_maker_meta($id,'slogan');$url=abhsp_maker_url($id);$h='<aside class="abhsp-d-maker"><div class="abhsp-d-makerlogo">'.abhsp_maker_logo($p).'</div><div class="abhsp-sales-maker-copy"><span class="abhsp-d-kicker">Ihr Aufbauhersteller</span><h2>'.esc_html($p->post_title).'</h2>'.($summary?'<p>'.esc_html($summary).'</p>':'').'<div class="abhsp-sales-maker-actions"><a class="abhsp-button" href="'.esc_url($url).'">Herstellerprofil entdecken →</a>';if(abhsp_maker_meta($id,'vehicles')==='1'&&!empty(abhsp_attr_legacy_config()['manufacturer_id']['finder']))$h.='<a class="abhsp-d-outline" href="'.esc_url(add_query_arg('abh_manufacturer_id',$id,home_url('/fahrzeugfinder/'))).'">Weitere Fahrzeuge</a>';return $h.'</div></div></aside>';}
function abhsp_sales_inquiry_fields(){return '<label class="abhsp-field">Gewünschte Stückzahl (optional)<input name="quantity" type="number" min="1" max="100000" step="1" placeholder="z. B. 1"></label><label class="abhsp-field">Gewünschter Liefertermin (optional)<input name="delivery_date" type="date"></label><label class="abhsp-field abhsp-wide">Bevorzugte Kontaktaufnahme (optional)<select name="contact_preference"><option value="">Keine Präferenz</option><option value="email">E-Mail</option><option value="phone">Telefon</option></select></label>';}
function abhsp_sales_inquiry_values($raw){$out=array();foreach(array('quantity','delivery_date','contact_preference') as $k){$v=$raw[$k]??'';if(!is_string($v))return new WP_Error('invalid','Bitte prüfen Sie die optionalen Anfragefelder.');$v=trim($v);if($v==='')continue;if($k==='quantity'&&(!preg_match('/^[0-9]{1,6}$/D',$v)||(int)$v<1||(int)$v>100000))return new WP_Error('quantity','Bitte geben Sie eine gültige Stückzahl an.');if($k==='delivery_date'&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)||!checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))))return new WP_Error('date','Bitte geben Sie einen gültigen Liefertermin an.');if($k==='contact_preference'&&!in_array($v,array('email','phone'),true))return new WP_Error('contact','Bitte wählen Sie eine gültige Kontaktart.');if($k==='contact_preference'&&$v==='phone'&&(!is_string($raw['phone']??null)||trim($raw['phone'])===''))return new WP_Error('phone','Bitte geben Sie für einen Rückruf Ihre Telefonnummer an.');$out[$k]=$v;}return $out;}
function abhsp_sales_inquiry_mail($values){$h='';$labels=array('quantity'=>'Gewünschte Stückzahl','delivery_date'=>'Gewünschter Liefertermin','contact_preference'=>'Bevorzugter Kontakt');foreach($values as $k=>$v){if(!isset($labels[$k]))continue;if($k==='delivery_date')$v=substr($v,8,2).'.'.substr($v,5,2).'.'.substr($v,0,4);if($k==='contact_preference')$v=$v==='phone'?'Telefon':'E-Mail';$h.='<br><strong>'.esc_html($labels[$k]).':</strong> '.esc_html($v);}return $h;}
/** Restore only allowlisted submitted fields in this request, without storing customer data. */
function abhsp_inquiry_restore($html,$values){
    $allowed=array('name','email','phone','company','quantity','delivery_date');
    $html=preg_replace_callback('/<input\b[^>]*\bname="([a-z_]+)"[^>]*>/i',function($m)use($values,$allowed){$key=$m[1];if(!isset($values[$key]))return $m[0];if($key==='privacy'&&$values[$key]!=='')return substr($m[0],0,-1).' checked>';if(!in_array($key,$allowed,true))return $m[0];return substr($m[0],0,-1).' value="'.esc_attr($values[$key]).'">';},$html);
    if(isset($values['message']))$html=preg_replace_callback('/(<textarea\b[^>]*name="message"[^>]*>).*?(<\/textarea>)/s',function($m)use($values){return $m[1].esc_textarea($values['message']).$m[2];},$html);
    if(in_array($values['contact_preference']??'',array('email','phone'),true))$html=str_replace('<option value="'.$values['contact_preference'].'">','<option value="'.$values['contact_preference'].'" selected>',$html);
    return $html;
}
function abhsp_inquiry_strlen($s){if(function_exists('mb_strlen'))return mb_strlen($s,'UTF-8');$n=preg_match_all('/./us',$s,$matches);return $n===false?strlen($s):$n;}
/** Stateless signed confirmation, no customer information is kept in the URL or database. */
function abhsp_inquiry_receipt($id){$ts=time();return $ts.'.'.hash_hmac('sha256','abh-inquiry:'.(int)$id.':'.$ts,wp_salt('nonce'));}
function abhsp_inquiry_receipt_valid($id,$token){if(!is_string($token)||!preg_match('/^([0-9]{10})\.([a-f0-9]{64})$/D',$token,$m))return false;$ts=(int)$m[1];if($ts>time()+10||$ts<time()-1800)return false;return hash_equals(hash_hmac('sha256','abh-inquiry:'.(int)$id.':'.$ts,wp_salt('nonce')),$m[2]);}

add_action('template_redirect',function(){if(is_singular('abh_vehicle')&&isset($_GET['abhsp_receipt'])){nocache_headers();if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);}},1);

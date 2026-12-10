<?php
if (!defined('ABSPATH')) exit;
function abhsp_offer_defaults(){return array('enabled'=>1,'vehicle_id'=>0,'start'=>'','end'=>'','heading'=>'Angebot des Monats','description'=>'','mobile_description'=>'','desktop_image'=>0,'mobile_image'=>0,'button'=>'Details ansehen','url'=>'','nutzi'=>1);}
function abhsp_offer_config(){ $v=get_option('abhsp_monthly_banner',false); return is_array($v)?array_merge(abhsp_offer_defaults(),$v):false; }
function abhsp_offer_valid_vehicle($id){return $id && get_post_type($id)==='abh_vehicle' && get_post_status($id)==='publish' && !post_password_required($id) && !get_post_field('post_password',$id) && get_post_meta($id,'_abhsp_availability',true)!=='sold';}
function abhsp_offer_data($preview=false){
    $c=abhsp_offer_config(); $today=current_time('Y-m-d');
    if($c===false){
        $ids=get_posts(array('post_type'=>'abh_vehicle','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_abhsp_monthly_offer_until','meta_value'=>$today,'meta_compare'=>'>=','meta_type'=>'DATE','orderby'=>'modified','order'=>'DESC'));
        $c=abhsp_offer_defaults(); foreach($ids as $id){if(abhsp_offer_valid_vehicle($id)){ $c['vehicle_id']=$id; $c['end']=get_post_meta($id,'_abhsp_monthly_offer_until',true);break; }}
    }
    $id=absint($c['vehicle_id']); if(!abhsp_offer_valid_vehicle($id))return false;
    if(!$preview && (!$c['enabled'] || ($c['start'] && $today<$c['start']) || ($c['end'] && $today>$c['end'])))return false;
    $c['title']=get_the_title($id); $c['description']=$c['description'] ?: $c['title']; $c['mobile_description']=$c['mobile_description'] ?: $c['description'];
    $c['url']=$c['url'] ?: get_permalink($id); $c['vehicle_url']=get_permalink($id); $c['desktop_image']=absint($c['desktop_image']) ?: get_post_thumbnail_id($id); $c['mobile_image']=absint($c['mobile_image']) ?: $c['desktop_image']; return $c;
}
function abhsp_offer_is_active($id){$c=abhsp_offer_data();return $c && (int)$c['vehicle_id']===(int)$id;}
function abhsp_offer_context($previous){$c=abhsp_offer_data(); if(!$c || !$c['nutzi'])return array('active'=>false);return array('active'=>true,'title'=>$c['title'],'description'=>$c['description'],'url'=>$c['vehicle_url']);}
add_filter('abhsa_offer_of_month_context','abhsp_offer_context');
function abhsp_offer_banner($preview=false){
    $c=abhsp_offer_data($preview); if(!$c)return ''; wp_enqueue_style('abhsp-platform');
    $html='<div class="abhsp-monthly-banner-wrap">';
    foreach(array('desktop','mobile') as $type){$image=wp_get_attachment_image_url($c[$type.'_image'],'full');$desc=$type==='mobile'?$c['mobile_description']:$c['description'];
        $html.='<article class="abhsp-monthly-banner abhsp-monthly-'.$type.'">'.($image?'<img class="abhsp-monthly-photo" src="'.esc_url($image).'" alt="" decoding="async" loading="lazy">':'').'<div class="abhsp-monthly-copy"><span class="abhsp-monthly-line" aria-hidden="true"></span><h2>'.esc_html($c['heading']).'</h2><p>'.nl2br(esc_html($desc)).'</p><a class="abhsp-monthly-cta" href="'.esc_url($c['url']).'">'.esc_html($c['button']).' <span aria-hidden="true">→</span></a></div></article>';
    }return $html.'</div>';
}
function abhsp_offer_can_edit(){return current_user_can('manage_options') || current_user_can('abh_review_content');}
function abhsp_offer_menu(){if(current_user_can('manage_options')) add_submenu_page('edit.php?post_type=abh_vehicle','Angebot des Monats','Angebot des Monats','manage_options','abhsp-monthly-banner','abhsp_offer_admin'); elseif(current_user_can('abh_review_content')) add_submenu_page('abhsp-dashboard','Angebot des Monats','Angebot des Monats','abh_review_content','abhsp-monthly-banner','abhsp_offer_admin');}
add_action('admin_menu','abhsp_offer_menu',30);
function abhsp_offer_admin_assets($hook){if(strpos($hook,'abhsp-monthly-banner')===false)return;wp_enqueue_media();wp_enqueue_style('abhsp-platform');wp_enqueue_script('abhsp-offer-admin',ABHSP_URL.'assets/offer-admin.js',array('jquery'),ABHSP_VERSION,true);}
add_action('admin_enqueue_scripts','abhsp_offer_admin_assets');
function abhsp_offer_date($v){if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))return ''; $p=explode('-',$v);return checkdate((int)$p[1],(int)$p[2],(int)$p[0])?$v:'';}
function abhsp_offer_save(){
    if(!abhsp_offer_can_edit())wp_die('Keine Berechtigung.');check_admin_referer('abhsp_offer_save');
    $raw=isset($_POST['offer'])&&is_array($_POST['offer'])?wp_unslash($_POST['offer']):array();$c=abhsp_offer_defaults();
    foreach(array('enabled','nutzi') as $k)$c[$k]=empty($raw[$k])?0:1;
    foreach(array('heading','button') as $k)$c[$k]=sanitize_text_field($raw[$k]??'') ?: $c[$k];
    foreach(array('description','mobile_description') as $k)$c[$k]=sanitize_textarea_field($raw[$k]??'');
    foreach(array('vehicle_id','desktop_image','mobile_image') as $k)$c[$k]=absint($raw[$k]??0);
    foreach(array('desktop_image','mobile_image') as $k)if($c[$k]&&!wp_attachment_is_image($c[$k]))$c[$k]=0;
    foreach(array('start','end') as $k)$c[$k]=abhsp_offer_date(sanitize_text_field($raw[$k]??''));
    $c['url']=esc_url_raw($raw['url']??'',array('http','https')); $error='';
    if($c['enabled']&&!abhsp_offer_valid_vehicle($c['vehicle_id']))$error='vehicle';
    if(($raw['start']??'')&&!$c['start'] || ($raw['end']??'')&&!$c['end'] || ($c['start']&&$c['end']&&$c['start']>$c['end']))$error='date';
    if($c['url'] && !(preg_match('~^/(?!/)~',$c['url']) || (in_array(wp_parse_url($c['url'],PHP_URL_SCHEME),array('http','https'),true) && wp_parse_url($c['url'],PHP_URL_HOST))))$error='url';
    if(!$error){$old=abhsp_offer_config();if($old && $old!==$c){$history=get_option('abhsp_monthly_history',array());array_unshift($history,array('saved'=>current_time('mysql'),'config'=>$old));update_option('abhsp_monthly_history',array_slice($history,0,50),false);}update_option('abhsp_monthly_banner',$c,false);}
    wp_safe_redirect(add_query_arg(array('post_type'=>'abh_vehicle','page'=>'abhsp-monthly-banner','result'=>$error?:'saved'),admin_url(current_user_can('manage_options')?'edit.php':'admin.php')));exit;
}
add_action('admin_post_abhsp_offer_save','abhsp_offer_save');
function abhsp_offer_admin(){
    if(!abhsp_offer_can_edit())return;
    $c=abhsp_offer_config();if($c===false){$data=abhsp_offer_data();$c=$data?:abhsp_offer_defaults();}
    $result=sanitize_key($_GET['result']??'');$messages=array('saved'=>'Angebot gespeichert.','vehicle'=>'Bitte ein veröffentlichtes, nicht verkauftes Fahrzeug auswählen.','date'=>'Bitte gültigen Zeitraum eingeben.','url'=>'Bitte gültige URL eingeben.');
    echo '<div class="wrap"><h1>Angebot des Monats</h1><p>Ein zentrales Angebot für Startseite, Fahrzeugkennzeichnung und NUTZI. Nach dem ersten Speichern hat diese Verwaltung Vorrang vor den bisherigen Monatsangebot-Checkboxen.</p>';
    if(isset($messages[$result]))echo '<div class="notice notice-'.($result==='saved'?'success':'error').'"><p>'.esc_html($messages[$result]).'</p></div>';
    echo '<p>Status: <strong>'.(abhsp_offer_data()?'Aktiv':'Nicht öffentlich aktiv').'</strong> · Shortcode: <code>[abh_monatsangebot]</code></p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="abhsp_offer_save">';wp_nonce_field('abhsp_offer_save');echo '<table class="form-table">';
    foreach(array('enabled'=>'Auf Startseite anzeigen','nutzi'=>'Für NUTZI freigeben') as $k=>$label)echo '<tr><th>'.esc_html($label).'</th><td><label><input type="checkbox" name="offer['.$k.']" value="1" '.checked($c[$k],1,false).'> Aktiv</label></td></tr>';
    echo '<tr><th><label for="abhsp-offer-vehicle">Fahrzeug</label></th><td><select id="abhsp-offer-vehicle" name="offer[vehicle_id]"><option value="0">Bitte auswählen</option>';
    foreach(get_posts(array('post_type'=>'abh_vehicle','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC')) as $p){if(!abhsp_offer_valid_vehicle($p->ID))continue;echo '<option value="'.esc_attr($p->ID).'" '.selected($c['vehicle_id'],$p->ID,false).'>'.esc_html($p->post_title).'</option>';}
    echo '</select></td></tr>';
    foreach(array('heading'=>'Überschrift','description'=>'Beschreibung Desktop','mobile_description'=>'Beschreibung Mobile','button'=>'Buttontext','url'=>'Alternativer Ziel-Link (optional)','start'=>'Gültig ab','end'=>'Gültig bis') as $k=>$label){echo '<tr><th><label for="abhsp-offer-'.$k.'">'.esc_html($label).'</label></th><td>';if(strpos($k,'description')!==false)echo '<textarea class="large-text" rows="3" id="abhsp-offer-'.$k.'" name="offer['.$k.']">'.esc_textarea($c[$k]).'</textarea>';else echo '<input class="regular-text" id="abhsp-offer-'.$k.'" type="'.(in_array($k,array('start','end'),true)?'date':'text').'" name="offer['.$k.']" value="'.esc_attr($c[$k]).'">';echo '</td></tr>';}
    foreach(array('desktop_image'=>'Desktop-Hintergrundbild','mobile_image'=>'Mobile-Hintergrundbild') as $k=>$label){$id=absint($c[$k]);$src=wp_get_attachment_image_url($id,'medium');echo '<tr><th>'.esc_html($label).'</th><td><div class="abhsp-offer-media"><input type="hidden" name="offer['.$k.']" value="'.esc_attr($id).'"><img style="display:'.($src?'block':'none').';max-width:250px;height:auto;margin-bottom:8px" src="'.esc_url($src?:'').'" alt=""><button type="button" class="button abhsp-offer-select">Bild auswählen</button> <button type="button" class="button abhsp-offer-remove">Entfernen</button></div><p class="description">Ohne eigenes Bild wird das Fahrzeugbild verwendet (Mobil: Desktopbild als Ersatz).</p></td></tr>';}
    echo '</table>';submit_button();echo '</form><h2>Vorschau der gespeicherten Einstellungen</h2><div class="abhsp-offer-preview">'.(abhsp_offer_banner(true)?:'<p>Kein gültiges Fahrzeug ausgewählt.</p>').'</div><h2>Änderungsverlauf (letzte 50 Stände)</h2><ul>';
    foreach(get_option('abhsp_monthly_history',array()) as $h)echo '<li>'.esc_html($h['saved'].' – '.get_the_title($h['config']['vehicle_id']).' – '.$h['config']['heading']).'</li>';echo '</ul></div>';
}

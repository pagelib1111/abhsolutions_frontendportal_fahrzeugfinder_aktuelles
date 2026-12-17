<?php
/** Independent systempartner submission queue. Published catalog records are never directly editable by partners. */
defined('ABSPATH') || exit;
function abhscp_register() {
    $caps=array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'],'manage_options');
    register_post_type('abh_systemdraft',['label'=>'Systemprodukt-Vorschläge','public'=>false,'show_ui'=>false,'show_in_rest'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'rewrite'=>false,'query_var'=>false,'supports'=>['title','author'],'capabilities'=>$caps,'map_meta_cap'=>false]);
}
add_action('init','abhscp_register',21);
function abhscp_install() {
    if (!get_role('abh_systempartner_user')) add_role('abh_systempartner_user','ABH Systempartner',['read'=>true]);
}
function abhscp_packages() {return ['standard'=>'Standard','plus'=>'Plus','premium'=>'Premium'];}
function abhscp_partner($uid) {
    $u=get_userdata(absint($uid));
    if (!$u || (array)$u->roles!==['abh_systempartner_user'] || get_user_meta($u->ID,'_abhscp_enabled',true)!=='1') return null;
    return abhsc_public_partner(get_user_meta($u->ID,'_abhscp_partner_id',true));
}
function abhscp_url($args=[]) {
    $p=get_page_by_path('systempartner-portal');
    if (!$p || $p->post_status!=='publish' || $p->post_password) return '';
    return $args?add_query_arg($args,get_permalink($p)):get_permalink($p);
}
function abhscp_input($key) {return isset($_POST[$key])&&is_string($_POST[$key])?wp_unslash($_POST[$key]):'';}
function abhscp_status($id) {return get_post_meta($id,'_abhscp_status',true);}
function abhscp_payload($id) {$v=get_post_meta($id,'_abhscp_payload',true);return is_array($v)?$v:[];}
function abhscp_owns($post,$partner,$uid) {
    return $post instanceof WP_Post && $post->post_type==='abh_systemdraft' && $post->post_status==='draft' && (int)$post->post_author===(int)$uid && (int)get_post_meta($post->ID,'_abhscp_partner',true)===(int)$partner;
}
function abhscp_own_product($id,$partner) {
    $p=$id?get_post(absint($id)):null;
    return $p instanceof WP_Post && $p->post_type==='abh_systemproduct' && !in_array($p->post_status,['trash','auto-draft'],true) && (int)abhsc_meta($p->ID,'partner')===(int)$partner?$p:null;
}
function abhscp_urls($value,$limit=8) {
    $out=[];foreach (preg_split('/\R/',(string)$value) as $line) {$url=abhsc_http_url(trim($line));if ($url && !in_array($url,$out,true)) $out[]=$url;if(count($out)>=$limit)break;}
    return $out;
}
function abhscp_gallery_ids($value) {
    $out=[];foreach(preg_split('/[\s,]+/',(string)$value) as $raw) {$id=absint($raw);if($id && get_post_type($id)==='attachment' && wp_attachment_is_image($id) && !in_array($id,$out,true))$out[]=$id;if(count($out)>=10)break;}return $out;
}
function abhscp_data($input) {
    $out=[];
    foreach(['title'=>180,'sku'=>180,'source_date'=>60] as $k=>$max) $out[$k]=wp_html_excerpt(sanitize_text_field($input[$k]??''),$max,'');
    foreach(['description','specs','application','compatibility'] as $k) {$v=sanitize_textarea_field($input[$k]??'');$out[$k]=function_exists('mb_substr')?mb_substr($v,0,6000):wp_check_invalid_utf8(substr($v,0,6000),true);}
    foreach(['document','source'] as $k) $out[$k]=abhsc_http_url($input[$k]??'');
    foreach(['media','videos'] as $k) $out[$k]=implode("\n",abhscp_urls($input[$k]??''));
    $worlds=(array)($input['worlds']??[]);$out['worlds']=array_values(array_intersect(array_keys(abhsc_worlds()),array_filter($worlds,'is_string')));
    return $out;
}
function abhscp_valid($data) {
    if (!$data['title'] || !$data['description'] || !count($data['worlds'])) return 'Produktname, Beschreibung und mindestens eine Produktwelt sind erforderlich.';
    if ($data['compatibility']!=='' && (!$data['source'] || !$data['source_date'])) return 'Eine Fahrzeugzuordnung benötigt eine Dokumentationsquelle und einen Dokumentationsstand.';
    return '';
}
function abhscp_product_data($p) {
    $out=['title'=>$p->post_title,'description'=>wp_strip_all_tags($p->post_content),'worlds'=>wp_get_object_terms($p->ID,'abh_systemworld',['fields'=>'slugs'])];
    foreach (['sku','specs','application','document','compatibility','source','source_date','media','videos'] as $key) $out[$key]=abhsc_meta($p->ID,$key);
    if(is_wp_error($out['worlds']))$out['worlds']=[];
    sort($out['worlds']);return $out;
}
function abhscp_fingerprint($p) {return hash('sha256',wp_json_encode([abhscp_product_data($p),$p->post_content,$p->post_status,$p->post_password,abhsc_meta($p->ID,'partner'),abhsc_meta($p->ID,'gallery'),get_post_thumbnail_id($p->ID)]));}
function abhscp_user_fields($u) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user',$u->ID) || !in_array('abh_systempartner_user',(array)$u->roles,true))return;
    wp_nonce_field('abhscp_user_'.$u->ID,'abhscp_user_nonce');
    $partners=get_posts(['post_type'=>'abh_systempartner','post_status'=>['publish','draft','pending','private'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
    echo '<h2>ABH Systempartner-Zugang</h2><table class="form-table"><tr><th>Systempartner</th><td><select name="abhscp_partner"><option value="0">Nicht zugeordnet</option>';
    foreach($partners as $p)echo '<option value="'.esc_attr($p->ID).'" '.selected((int)get_user_meta($u->ID,'_abhscp_partner_id',true),$p->ID,false).'>'.esc_html($p->post_title.' ('.$p->post_status.')').'</option>';
    echo '</select><p class="description">Nur ein veröffentlichter, nicht passwortgeschützter Partner ist zugriffsberechtigt.</p></td></tr><tr><th>Portalzugang</th><td><label><input type="checkbox" name="abhscp_enabled" value="1" '.checked(get_user_meta($u->ID,'_abhscp_enabled',true),'1',false).'> Freigegeben</label></td></tr><tr><th>Paket (ohne Abrechnung)</th><td><select name="abhscp_package">';
    foreach(abhscp_packages() as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected(get_user_meta($u->ID,'_abhscp_package',true)?:'standard',$key,false).'>'.esc_html($label).'</option>';
    echo '</select></td></tr></table>';
}
add_action('show_user_profile','abhscp_user_fields');add_action('edit_user_profile','abhscp_user_fields');
function abhscp_user_save($uid) {
    if(!current_user_can('manage_options')||!current_user_can('edit_user',$uid)||!wp_verify_nonce(abhscp_input('abhscp_user_nonce'),'abhscp_user_'.$uid))return;
    $u=get_userdata($uid);if(!$u || (array)$u->roles!==['abh_systempartner_user'])return;
    $id=absint(abhscp_input('abhscp_partner'));$p=$id?get_post($id):null;
    if(!$p||$p->post_type!=='abh_systempartner')$id=0;
    $package=abhscp_input('abhscp_package');if(!isset(abhscp_packages()[$package]))$package='standard';
    update_user_meta($uid,'_abhscp_partner_id',$id);
    update_user_meta($uid,'_abhscp_enabled',$id && abhscp_input('abhscp_enabled')==='1'?'1':'0');
    update_user_meta($uid,'_abhscp_package',$package);
}
add_action('personal_options_update','abhscp_user_save');add_action('edit_user_profile_update','abhscp_user_save');
function abhscp_label($s) {return ['draft'=>'Entwurf','pending'=>'In Prüfung','approved'=>'Freigegeben','rejected'=>'Zur Überarbeitung'][$s]??'Unbekannt';}
function abhscp_postfail($msg,$status=400) {wp_die(esc_html($msg),'ABH Systempartner',['response'=>$status]);}
function abhscp_submit() {
    if($_SERVER['REQUEST_METHOD']!=='POST')abhscp_postfail('Ungültige Anfrage.',405);
    $uid=get_current_user_id();$partner=abhscp_partner($uid);if(!$partner)abhscp_postfail('Kein freigegebener Systempartnerzugang.',403);
    $id=absint(abhscp_input('proposal'));$target=absint(abhscp_input('target'));
    if(!wp_verify_nonce(abhscp_input('abhscp_nonce'),'abhscp_submit_'.$id))abhscp_postfail('Sitzung abgelaufen.',403);
    $old=$id?get_post($id):null;
    if($id && (!abhscp_owns($old,$partner->ID,$uid)||!in_array(abhscp_status($id),['draft','rejected'],true)))abhscp_postfail('Vorschlag nicht bearbeitbar.',403);
    if($id)$target=absint(get_post_meta($id,'_abhscp_target',true));
    $product=$target?abhscp_own_product($target,$partner->ID):null;
    if($target&&!$product)abhscp_postfail('Produkt nicht verfügbar.',403);
    $data=[];foreach(['title','description','sku','specs','application','document','compatibility','source','source_date','media','videos'] as $key)$data[$key]=abhscp_input($key);
    $data['worlds']=isset($_POST['worlds'])&&is_array($_POST['worlds'])?wp_unslash($_POST['worlds']):[];
    $data=abhscp_data($data);$submit=abhscp_input('intent')==='submit';
    if($submit && ($error=abhscp_valid($data)))abhscp_postfail($error);
    $lock=$id?'abhscp_proposal_lock_'.$id:'';$error='';
    if($lock&&!add_option($lock,time(),'','no'))abhscp_postfail('Vorschlag wird gerade bearbeitet.',409);
    try{
        if($id && (!abhscp_owns(get_post($id),$partner->ID,$uid)||!in_array(abhscp_status($id),['draft','rejected'],true)))throw new RuntimeException('Vorschlag nicht mehr bearbeitbar.');
    if(!$id) {
        $id=wp_insert_post(['post_type'=>'abh_systemdraft','post_status'=>'draft','post_title'=>$data['title']?:'Produktentwurf','post_author'=>$uid,'comment_status'=>'closed','ping_status'=>'closed'],true);
        if(is_wp_error($id)||!$id)throw new RuntimeException('Entwurf konnte nicht angelegt werden.');
        update_post_meta($id,'_abhscp_partner',$partner->ID);update_post_meta($id,'_abhscp_target',$target);
        update_post_meta($id,'_abhscp_base',$product?abhscp_fingerprint($product):'');
    } else {
        $updated=wp_update_post(['ID'=>$id,'post_title'=>$data['title']?:'Produktentwurf'],true);if(is_wp_error($updated)||!$updated)throw new RuntimeException('Entwurf konnte nicht gespeichert werden.');
    }
    update_post_meta($id,'_abhscp_payload',wp_slash($data));
    update_post_meta($id,'_abhscp_status',$submit?'pending':'draft');
    if($submit)update_post_meta($id,'_abhscp_submitted',current_time('mysql',true));
    }catch(Throwable $e){$error=$e->getMessage();}finally{if($lock)delete_option($lock);}
    if($error)abhscp_postfail($error,409);
    wp_safe_redirect(abhscp_url(['abhscp_notice'=>$submit?'submitted':'saved']));exit;
}
add_action('admin_post_abhscp_submit','abhscp_submit');
function abhscp_form($id,$target,$data) {
    $out='<form class="abhscp-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="abhscp_submit"><input type="hidden" name="proposal" value="'.esc_attr($id).'"><input type="hidden" name="target" value="'.esc_attr($target).'">'.wp_nonce_field('abhscp_submit_'.$id,'abhscp_nonce',true,false);
    $groups=['Produkt und Einsatz'=>['title'=>'Produktname','description'=>'Beschreibung','sku'=>'Modell / Artikelnummer','application'=>'Einsatzbereiche'],'Technik und Dokumentation'=>['specs'=>'Technische Daten','document'=>'Datenblatt (URL)','compatibility'=>'Dokumentierte Fahrzeug-/Aufbauzuordnung','source'=>'Dokumentationsquelle (URL)','source_date'=>'Dokumentationsstand'],'Medien'=>['media'=>'Bild- und Dokumentreferenzen (eine URL pro Zeile)','videos'=>'Video-Links (eine URL pro Zeile)']];
    foreach($groups as $heading=>$fields) {
        $out.='<fieldset class="abhscp-step"><legend>'.esc_html($heading).'</legend>';
        foreach($fields as $key=>$label){$v=$data[$key]??'';$out.='<label>'.esc_html($label);
            if(in_array($key,['description','application','specs','compatibility','media','videos'],true))$out.='<textarea name="'.esc_attr($key).'" rows="4" maxlength="6000">'.esc_textarea($v).'</textarea>';
            else $out.='<input name="'.esc_attr($key).'" type="'.(in_array($key,['document','source'],true)?'url':'text').'" value="'.esc_attr($v).'" maxlength="2000">';
            $out.='</label>';
        }
        if($heading==='Produkt und Einsatz'){$out.='<div class="abhscp-checks"><strong>Produktwelten</strong>';foreach(abhsc_worlds() as $key=>$world)$out.='<label><input type="checkbox" name="worlds[]" value="'.esc_attr($key).'" '.checked(in_array($key,$data['worlds']??[],true),true,false).'> '.esc_html($world[0]).'</label>';$out.='</div>';}
        if($heading==='Medien')$out.='<p class="abhsc-muted">Nur freigegebene Quellen angeben. Bilder werden nach redaktioneller Prüfung aus der WordPress-Mediathek übernommen; keine automatische Übernahme externer Dateien.</p>';
        $out.='</fieldset>';
    }
    return $out.'<div class="abhscp-actions"><button type="submit" class="abhsc-btn secondary" name="intent" value="draft" formnovalidate>Entwurf speichern</button><button type="submit" class="abhsc-btn primary" name="intent" value="submit">Zur Prüfung einreichen</button></div></form>';
}
add_action('template_redirect',function(){if(is_page('systempartner-portal')){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();}},0);
function abhscp_shortcode() {
    wp_enqueue_style('abhsp-systempartner-center',ABHSP_URL.'assets/systempartner-center.css',[],ABHSP_VERSION);
    wp_enqueue_script('abhsp-systempartner-selection',ABHSP_URL.'assets/systempartner-selection.js',[],ABHSP_VERSION,true);
    if(!is_user_logged_in())return '<section class="abhsc"><div class="abhsc-empty"><h2>Systempartner Portal</h2><p>Dieser Bereich ist ausschließlich für freigegebene Systempartner.</p><a class="abhsc-btn primary" href="'.esc_url(wp_login_url(abhscp_url())).'">Anmelden</a></div></section>';
    $uid=get_current_user_id();$partner=abhscp_partner($uid);
    if(!$partner)return '<section class="abhsc"><div class="abhsc-empty"><h2>Kein freigegebener Systempartnerzugang</h2><p>Bitte wenden Sie sich an die ABH-Redaktion.</p></div></section>';
    $id=absint(abhsc_get('proposal'));$target=absint(abhsc_get('target'));
    $html='<div class="abhsc-hero"><div><h2>'.esc_html($partner->post_title).'</h2><p>Systempartner Portal · Produktverwaltung</p></div><div class="abhsc-hero-actions"><a class="abhsc-btn light" href="'.esc_url(abhscp_url()).'">Übersicht</a><a class="abhsc-btn primary" href="'.esc_url(abhscp_url(['new'=>1])).'">Produkt anlegen</a></div></div>';
    $notice=abhsc_get('abhscp_notice');if(in_array($notice,['saved','submitted'],true))$html.='<p class="abhsc-panel" role="status">'.($notice==='saved'?'Entwurf gespeichert.':'Vorschlag zur Prüfung eingereicht.').'</p>';
    if($id||$target||abhsc_get('new')==='1'){
        $data=[];$allowed=true;
        if($id){$p=get_post($id);$allowed=abhscp_owns($p,$partner->ID,$uid)&&in_array(abhscp_status($id),['draft','rejected'],true);if($allowed){$data=abhscp_payload($id);$target=absint(get_post_meta($id,'_abhscp_target',true));}}
        elseif($target){$p=abhscp_own_product($target,$partner->ID);$allowed=(bool)$p;if($allowed)$data=abhscp_product_data($p);}
        if($allowed)$html.='<h2 class="abhscp-heading">Produktvorschlag</h2>'.abhscp_form($id,$target,$data);
        else $html.='<div class="abhsc-empty">Dieser Vorschlag ist nicht bearbeitbar.</div>';
    }else{
        $html.=abhi_dashboard($partner,$uid);
        $package=get_user_meta($uid,'_abhscp_package',true);$html.='<p class="abhscp-heading">Paket: '.esc_html(abhscp_packages()[$package]??'Standard').' (keine Abrechnung)</p><h2>Meine Produkte</h2>';
        $products=get_posts(['post_type'=>'abh_systemproduct','post_status'=>['publish','draft','pending','private'],'numberposts'=>50,'meta_key'=>'_abhsc_partner','meta_value'=>$partner->ID,'orderby'=>'title','order'=>'ASC']);
        if(!$products)$html.='<div class="abhsc-empty">Noch keine Produkte vorhanden.</div>';
        foreach($products as $p)if(abhscp_own_product($p->ID,$partner->ID))$html.='<div class="abhscp-listrow"><div><strong>'.esc_html($p->post_title).'</strong><p>'.esc_html($p->post_status==='publish'?'Veröffentlicht':'Nicht veröffentlicht').'</p></div><a class="abhsc-btn secondary" href="'.esc_url(abhscp_url(['target'=>$p->ID])).'">Änderung vorschlagen</a></div>';
        $html.='<h2 class="abhscp-heading">Meine Vorschläge</h2>';
        $drafts=get_posts(['post_type'=>'abh_systemdraft','post_status'=>'draft','author'=>$uid,'meta_key'=>'_abhscp_partner','meta_value'=>$partner->ID,'numberposts'=>50,'orderby'=>'modified','order'=>'DESC']);
        if(!$drafts)$html.='<div class="abhsc-empty">Noch keine Vorschläge.</div>';
        foreach($drafts as $p)if(abhscp_owns($p,$partner->ID,$uid)){$status=abhscp_status($p->ID);$html.='<div class="abhscp-listrow"><div><strong>'.esc_html($p->post_title).'</strong><p>'.esc_html(abhscp_label($status)).'</p>';if($status==='rejected')$html.='<p>'.esc_html(get_post_meta($p->ID,'_abhscp_reason',true)).'</p>';$html.='</div>';if(in_array($status,['draft','rejected'],true))$html.='<a class="abhsc-btn secondary" href="'.esc_url(abhscp_url(['proposal'=>$p->ID])).'">Bearbeiten</a>';$html.='</div>';}
    }
    return '<section class="abhsc abhscp" aria-label="Systempartner Portal">'.$html.'</section>';
}
add_shortcode('abh_systempartner_portal','abhscp_shortcode');
function abhscp_review_url(){return admin_url('admin.php?page=abhscp-review');}
function abhscp_review_menu(){add_menu_page('Systemprodukt-Freigaben','Systemprodukt-Freigaben','manage_options','abhscp-review','abhscp_review_page','dashicons-yes-alt',28);}
add_action('admin_menu','abhscp_review_menu');
function abhscp_review_page(){
    if(!current_user_can('manage_options'))return;
    echo '<div class="wrap"><h1>Systemprodukt-Freigaben</h1><p>Vorschläge prüfen und erst danach veröffentlichen. Bestehende Produkte bleiben bis zur Freigabe unverändert.</p><p>Partnerzugang: Benutzer mit der Rolle ABH Systempartner anlegen, im Benutzerprofil einem veröffentlichten Systempartner zuordnen und freigeben. Es werden keine Konten automatisch angelegt.</p>';
    if(isset($_GET['done'])&&$_GET['done']==='1')echo '<div class="notice notice-success"><p>Entscheidung gespeichert.</p></div>';
    $proposals=get_posts(['post_type'=>'abh_systemdraft','post_status'=>'draft','meta_key'=>'_abhscp_status','meta_value'=>'pending','numberposts'=>100,'orderby'=>'date','order'=>'ASC']);
    if(!$proposals)echo '<p>Keine offenen Vorschläge.</p>';
    foreach($proposals as $p){
        $data=abhscp_payload($p->ID);$partner=abhsc_public_partner(get_post_meta($p->ID,'_abhscp_partner',true));$target=absint(get_post_meta($p->ID,'_abhscp_target',true));
        echo '<div class="card" style="max-width:950px"><h2>'.esc_html($p->post_title).'</h2><p>Partner: '.esc_html($partner?$partner->post_title:'Nicht freigegeben').' · '.($target?'Änderung an Produkt #'.esc_html($target):'Neues Produkt').'</p><dl>';
        foreach($data as $key=>$v){echo '<dt><strong>'.esc_html($key).'</strong></dt><dd style="white-space:pre-wrap">'.esc_html(is_array($v)?implode(', ',$v):$v).'</dd>';}
        echo '</dl><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="abhscp_review"><input type="hidden" name="proposal" value="'.esc_attr($p->ID).'">';
        wp_nonce_field('abhscp_review_'.$p->ID,'abhscp_nonce');
        $gallery=$target?abhsc_meta($target,'gallery'):'';
        echo '<p><label>Geprüfte Bild-IDs aus der Mediathek (kommagetrennt)<br><input type="text" class="widefat" name="gallery" value="'.esc_attr($gallery).'"></label></p><p><label>Rückmeldung bei Ablehnung<br><textarea class="widefat" name="reason" rows="3"></textarea></label></p><p><button class="button button-primary" name="decision" value="approve">Veröffentlichen</button> <button class="button" name="decision" value="reject">Zur Überarbeitung zurückgeben</button></p></form></div>';
    }echo '</div>';
}
/** Review core: caller must hold editorial authorization and lock. */
function abhscp_approve($id,$gallery_raw){
    if(!current_user_can('manage_options'))throw new RuntimeException('Keine redaktionelle Berechtigung.');
    $p=get_post(absint($id));if(!$p||$p->post_type!=='abh_systemdraft'||abhscp_status($id)!=='pending')throw new RuntimeException('Vorschlag nicht in Prüfung.');
    $target=absint(get_post_meta($id,'_abhscp_target',true));
            $pid=absint(get_post_meta($id,'_abhscp_partner',true));$partner=abhsc_public_partner($pid);
            // Account revocation or reassignment invalidates an outstanding proposal.
            $author_partner=abhscp_partner((int)$p->post_author);
            if(!$partner||!$author_partner||$author_partner->ID!==$pid)throw new RuntimeException('Partner oder Zugang nicht mehr freigegeben.');
            $data=abhscp_data(abhscp_payload($id));if($problem=abhscp_valid($data))throw new RuntimeException($problem);
            $product=$target?abhscp_own_product($target,$pid):null;
            if($target&&(!$product||!hash_equals((string)get_post_meta($id,'_abhscp_base',true),abhscp_fingerprint($product))))throw new RuntimeException('Bestandsprodukt wurde zwischenzeitlich geändert. Bitte einen neuen Vorschlag anlegen.');
            $gallery=abhscp_gallery_ids($gallery_raw);
            foreach($data['worlds'] as $slug)if(!get_term_by('slug',$slug,'abh_systemworld'))throw new RuntimeException('Produktwelt fehlt.');
            $keys=['partner','sku','specs','application','document','compatibility','source','source_date','media','videos','gallery'];
            $snapshot=[];
            if($product){foreach($keys as $key)$snapshot[$key]=abhsc_meta($product->ID,$key);$old_terms=wp_get_object_terms($product->ID,'abh_systemworld',['fields'=>'ids']);if(is_wp_error($old_terms))throw new RuntimeException('Bestandskategorien nicht lesbar.');$old_thumb=get_post_thumbnail_id($product->ID);}
            $product_id=0;
            try {
            $post=['post_type'=>'abh_systemproduct','post_title'=>wp_slash($data['title']),'post_content'=>wp_slash($data['description']),'post_status'=>$target?$product->post_status:'draft','comment_status'=>'closed','ping_status'=>'closed'];
            if($target){$post['ID']=$target;$product_id=wp_update_post($post,true);}
            else $product_id=wp_insert_post($post,true);
            if(is_wp_error($product_id)||!$product_id)throw new RuntimeException('Produkt konnte nicht gespeichert werden.');
            update_post_meta($product_id,'_abhsc_partner',(string)$pid);
            foreach(['sku','specs','application','document','compatibility','source','source_date','media','videos'] as $key)update_post_meta($product_id,'_abhsc_'.$key,wp_slash($data[$key]));
            update_post_meta($product_id,'_abhsc_gallery',implode(',',$gallery));
            if($gallery)set_post_thumbnail($product_id,$gallery[0]);
            $terms=wp_set_object_terms($product_id,$data['worlds'],'abh_systemworld',false);
            if(is_wp_error($terms))throw new RuntimeException('Produktwelten konnten nicht gespeichert werden. Redaktionelle Prüfung erforderlich.');
            $published=wp_update_post(['ID'=>$product_id,'post_status'=>'publish'],true);
            if(is_wp_error($published)||!$published)throw new RuntimeException('Publikation fehlgeschlagen.');
            update_post_meta($id,'_abhscp_result',$product_id);update_post_meta($id,'_abhscp_status','approved');return $product_id;
            } catch(Throwable $e) {
                if($product&&$product_id&&!is_wp_error($product_id)){
                    wp_update_post(['ID'=>$product->ID,'post_title'=>wp_slash($product->post_title),'post_content'=>wp_slash($product->post_content),'post_status'=>$product->post_status]);
                    foreach($snapshot as $key=>$value)update_post_meta($product->ID,'_abhsc_'.$key,wp_slash($value));
                    wp_set_object_terms($product->ID,array_map('intval',$old_terms),'abh_systemworld',false);
                    if($old_thumb)set_post_thumbnail($product->ID,$old_thumb);else delete_post_thumbnail($product->ID);
                }elseif($product_id&&!is_wp_error($product_id))wp_update_post(['ID'=>$product_id,'post_status'=>'draft']);
                throw $e;
            }
}
function abhscp_review(){
    if($_SERVER['REQUEST_METHOD']!=='POST'||!current_user_can('manage_options'))abhscp_postfail('Keine Berechtigung.',403);
    $id=absint(abhscp_input('proposal'));$p=$id?get_post($id):null;
    if(!$p||$p->post_type!=='abh_systemdraft'||!wp_verify_nonce(abhscp_input('abhscp_nonce'),'abhscp_review_'.$id))abhscp_postfail('Ungültiger Vorschlag.',403);
    $decision=abhscp_input('decision');if(!in_array($decision,['approve','reject'],true))abhscp_postfail('Ungültige Entscheidung.');
    $target=absint(get_post_meta($id,'_abhscp_target',true));
    $lock='abhscp_review_lock_'.($target?'product_'.$target:'proposal_'.$id);
    $proposal_lock='abhscp_proposal_lock_'.$id;
    if(!add_option($proposal_lock,time(),'','no'))abhscp_postfail('Dieser Vorschlag wird gerade bearbeitet.',409);
    if(!add_option($lock,time(),'','no')){delete_option($proposal_lock);abhscp_postfail('Dieses Produkt wird gerade bearbeitet.',409);}
    $error='';
    try{
        if(abhscp_status($id)!=='pending')throw new RuntimeException('Vorschlag wurde bereits bearbeitet.');
        if($decision==='reject'){
            $reason=wp_html_excerpt(sanitize_textarea_field(abhscp_input('reason')),2000,'');
            if(!$reason)throw new RuntimeException('Bitte eine Rückmeldung angeben.');
            update_post_meta($id,'_abhscp_reason',wp_slash($reason));update_post_meta($id,'_abhscp_status','rejected');
        }else{
            abhscp_approve($id,abhscp_input('gallery'));
        }
        update_post_meta($id,'_abhscp_reviewed_by',get_current_user_id());update_post_meta($id,'_abhscp_reviewed_at',current_time('mysql',true));
    }catch(Throwable $e){$error=$e->getMessage();}finally{delete_option($lock);delete_option($proposal_lock);}
    if($error)abhscp_postfail($error,409);
    wp_safe_redirect(add_query_arg('done','1',abhscp_review_url()));exit;
}
add_action('admin_post_abhscp_review','abhscp_review');
/** Reviewed gallery and media references; external media never embeds or makes automatic requests. */
function abhscp_public_media($id){
    $ids=abhscp_gallery_ids(abhsc_meta($id,'gallery'));$out='';
    if($ids){$out.='<section class="abhsc-panel"><h3>Bildergalerie</h3><div class="abhscp-gallery">';foreach($ids as $img)$out.=wp_get_attachment_image($img,'medium_large',false,['loading'=>'lazy']);$out.='</div></section>';}
    foreach(['media'=>'Weitere Unterlagen und Bildquellen','videos'=>'Videos'] as $key=>$label){$urls=abhscp_urls(abhsc_meta($id,$key));if(!$urls)continue;$out.='<section class="abhsc-panel"><h3>'.esc_html($label).'</h3><ul>';foreach($urls as $i=>$url)$out.='<li>'.abhsc_external(($key==='videos'?'Video ':'Quelle ').($i+1),$url).'</li>';$out.='</ul></section>';}
    return $out;
}
function abhscp_selection_buttons($id){
    return '<div class="abhscp-actions" data-abhscp-product="'.esc_attr($id).'"><button type="button" class="abhsc-btn secondary" data-abhscp-toggle="favorites" aria-pressed="false">Merken</button><button type="button" class="abhsc-btn secondary" data-abhscp-toggle="compare" aria-pressed="false">Vergleichen</button></div>';
}
function abhscp_selection_nav(){
    return '<div class="abhscp-selection" data-abhscp-base="'.esc_url(abhsc_url()).'"><a class="abhsc-btn secondary" data-abhscp-view="favorites" href="'.esc_url(abhsc_url(['abhsc_view'=>'favorites'])).'">Merkliste</a><a class="abhsc-btn secondary" data-abhscp-view="compare" href="'.esc_url(abhsc_url(['abhsc_view'=>'compare'])).'">Vergleich</a><span role="status" data-abhscp-status></span></div>';
}
function abhscp_selection($view,$value){
    $limit=$view==='compare'?3:20;$ids=[];
    foreach(explode(',',substr((string)$value,0,500)) as $raw){if(!ctype_digit($raw))continue;$id=absint($raw);if($id&&!in_array($id,$ids,true))$ids[]=$id;if(count($ids)>=$limit)break;}
    $products=[];foreach($ids as $id){$p=abhsc_public_product($id);if($p)$products[]=$p;}
    $out=abhsc_link('← Produktkatalog',['abhsc_view'=>'products']).'<h2 class="abhscp-heading">'.($view==='compare'?'Produktvergleich':'Merkliste').'</h2>'.abhscp_selection_nav();
    if(!$products)return $out.'<div class="abhsc-empty">Noch keine verfügbaren Produkte ausgewählt.</div>';
    if($view==='favorites'){$out.='<div class="abhsc-card-grid">';foreach($products as $p)$out.=abhsc_card($p,'product');return $out.'</div>';}
    $out.='<p class="abhsc-muted">Vergleich dokumentierter Katalogdaten. Fehlende Angaben sind keine bestätigte Eignung.</p><div class="abhscp-table-wrap"><table class="abhscp-table"><thead><tr><th>Merkmal</th>';
    foreach($products as $p)$out.='<th>'.abhsc_link($p->post_title,['abhsc_view'=>'product','abhsc_id'=>$p->ID]).abhscp_selection_buttons($p->ID).'</th>';
    $out.='</tr></thead><tbody>';
    foreach(['sku'=>'Modell / Artikelnummer','specs'=>'Technische Daten','application'=>'Einsatzbereiche','compatibility'=>'Dokumentierte Zuordnung'] as $key=>$label){$out.='<tr><th scope="row">'.esc_html($label).'</th>';foreach($products as $p){$v=$key==='compatibility'?(abhsc_compatibility($p->ID)['text']??''):abhsc_meta($p->ID,$key);$out.='<td>'.esc_html($v?:'Nicht dokumentiert').'</td>';}$out.='</tr>';}
    return $out.'</tbody></table></div>';
}

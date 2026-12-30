<?php
/** 0.9.2 | Independent public vehicle and partner detail experiences. */
if (!defined('ABSPATH')) exit;

function abhsp_detail_public_vehicle($p) {
    return $p && $p->post_type === 'abh_vehicle' && $p->post_status === 'publish' && $p->post_password === '';
}
function abhsp_detail_status($id) {
    $labels = array('available'=>'Sofort verfügbar','on_request'=>'Auf Anfrage','preparing'=>'In Vorbereitung','reserved'=>'Reserviert','sold'=>'Verkauft');
    $key = get_post_meta($id,'_abhsp_availability',true);
    return array(isset($labels[$key])?$key:'unknown',$labels[$key]??'Verfügbarkeit auf Anfrage');
}
function abhsp_detail_facts($id) {
    $legacy = array('base_vehicle'=>'Basisfahrzeug','vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','application'=>'Einsatzbereich','payload'=>'Nutzlast','location'=>'Standort');
    $groups = array();
    foreach ($legacy as $k=>$label) {
        $v = get_post_meta($id,'_abhsp_'.$k,true);
        if (is_scalar($v) && (string)$v !== '') $groups['Fahrzeugprofil'][$label] = (string)$v;
    }
    foreach (abhsp_attr_schema() as $key=>$a) {
        if (!abhsp_attr_enabled($a,'detail')) continue;
        $v=abhsp_attr_get($id,$key);
        if (abhsp_attr_empty($v)) continue;
        if ($a['type']==='boolean') { if (!in_array($v,array('yes','no'),true)) continue; $v=$v==='yes'?'Ja':'Nein'; }
        else { if (!is_scalar($v) && !is_array($v)) continue; $v=implode(', ',array_filter((array)$v,'is_scalar')); }
        if ($v==='') continue;
        $group=$a['group']?:'Weitere Fahrzeugdaten';
        $groups[$group][$a['label']]=$v.($a['unit']?' '.$a['unit']:'');
        // If a populated numeric payload exists, prefer it over the legacy display, never modify storage.
        if ($key==='nutzlast' && $a['type']==='number' && $a['label']==='Nutzlast') unset($groups['Fahrzeugprofil']['Nutzlast']);
    }
    return array_filter($groups);
}
function abhsp_detail_gallery_ids($id) {
    $stored=get_post_meta($id,'_abhsp_detail_gallery',true);
    $ids=array_merge(array(get_post_thumbnail_id($id)),is_array($stored)?$stored:array());
    return array_slice(array_values(array_unique(array_filter(array_map('absint',$ids),function($i){return $i && wp_attachment_is_image($i) && !in_array(get_post_status($i),array('private','trash','draft','pending'),true) && !get_post_field('post_password',$i) && wp_get_attachment_image_url($i,'large');}))),0,13);
}
add_action('add_meta_boxes_abh_vehicle',function(){add_meta_box('abhsp_detail_gallery','ABH | Fahrzeug-Bildergalerie','abhsp_detail_gallery_admin','abh_vehicle','normal','default');});
function abhsp_detail_gallery_admin($p){
    wp_nonce_field('abhsp_gallery_'.$p->ID,'abhsp_gallery_nonce');
    $ids=get_post_meta($p->ID,'_abhsp_detail_gallery',true);$ids=is_array($ids)?$ids:array();
    echo '<p>Das Beitragsbild bleibt das Hauptbild. Bis zu 12 weitere Fahrzeugbilder ergänzen die Galerie. Bitte nur freigegebene Fahrzeugfotos verwenden.</p><div data-abh-gallery-admin><input type="hidden" name="abhsp_gallery_ids" value="'.esc_attr(implode(',',array_map('absint',$ids))).'"><div data-abh-gallery-preview style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0">';
    foreach($ids as $id)echo wp_get_attachment_image(absint($id),'thumbnail');
    echo '</div><button type="button" class="button" data-abh-gallery-pick>Zusatzbilder auswählen / ändern</button> <button type="button" class="button" data-abh-gallery-clear>Zusatzbilder entfernen</button></div>';
}
add_action('admin_enqueue_scripts',function(){ $s=get_current_screen(); if(!$s||!current_user_can('upload_files'))return;$editor=isset($_GET['page'])&&is_string($_GET['page'])&&$_GET['page']==='abhsp-edit-entry'&&isset($_GET['entry'])&&is_string($_GET['entry'])&&get_post_type(absint($_GET['entry']))==='abh_vehicle';if(!($s->post_type==='abh_vehicle'&&$s->base==='post')&&!$editor)return;wp_enqueue_media();wp_enqueue_script('abhsp-detail-admin',ABHSP_URL.'assets/detail-admin.js',array('jquery'),ABHSP_VERSION,true); });
add_action('save_post_abh_vehicle',function($id){
    if(wp_is_post_autosave($id)||wp_is_post_revision($id)||!current_user_can('edit_post',$id)||!isset($_POST['abhsp_gallery_nonce'],$_POST['abhsp_gallery_ids'])||!is_string($_POST['abhsp_gallery_nonce'])||!is_string($_POST['abhsp_gallery_ids'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhsp_gallery_nonce'])),'abhsp_gallery_'.$id))return;
    $ids=array_unique(array_map('absint',explode(',',wp_unslash($_POST['abhsp_gallery_ids']))));
    $old=get_post_meta($id,'_abhsp_detail_gallery',true);$old=is_array($old)?array_map('absint',$old):array();
    $ids=array_filter($ids,function($i)use($old){return $i&&wp_attachment_is_image($i)&&(in_array($i,$old,true)||current_user_can('edit_post',$i));});
    update_post_meta($id,'_abhsp_detail_gallery',array_slice(array_values($ids),0,12));
});
function abhsp_detail_gallery($id){
    $ids=abhsp_detail_gallery_ids($id);
    if(!$ids)return '<div class="abhsp-d-gallery abhsp-d-noimage"><span>ABH SOLUTIONS</span><p>Fahrzeugbild noch nicht verfügbar</p></div>';
    $h='<div class="abhsp-d-gallery" data-abh-gallery><a class="abhsp-d-mainimage" data-abh-main-image href="'.esc_url(wp_get_attachment_image_url($ids[0],'full')).'" aria-label="Fahrzeugbild vergrößern">'.wp_get_attachment_image($ids[0],'large',false,array('loading'=>'eager','class'=>'abhsp-d-photo')).'<span>＋ Bild vergrößern</span></a>';
    if(count($ids)>1){$h.='<div class="abhsp-d-thumbs" aria-label="Weitere Fahrzeugbilder">';foreach($ids as $i=>$image){$h.='<button type="button" data-abh-thumb data-full="'.esc_url(wp_get_attachment_image_url($image,'full')).'" data-large="'.esc_url(wp_get_attachment_image_url($image,'large')).'" aria-label="Bild '.($i+1).' anzeigen" aria-pressed="'.($i===0?'true':'false').'">'.wp_get_attachment_image($image,'thumbnail',false,array('loading'=>'lazy')).'</button>';}$h.='</div>';}
    return $h.'<dialog class="abhsp-d-lightbox" data-abh-lightbox aria-label="Fahrzeugbild"><button type="button" data-abh-lightbox-close aria-label="Schließen">×</button><img alt="Vergrößertes Fahrzeugbild"></dialog></div>';
}
function abhsp_detail_maker_card($id){
    $p=get_post(absint($id));if(!abhsp_maker_public($p))return '';
    $h='<aside class="abhsp-d-maker"><div class="abhsp-d-makerlogo">'.abhsp_maker_logo($p).'</div><div><span class="abhsp-d-kicker">Ihr Aufbauhersteller</span><h3>'.esc_html($p->post_title).'</h3>';
    $summary=abhsp_maker_meta($p->ID,'summary');if($summary)$h.='<p>'.esc_html($summary).'</p>';
    return $h.'<a class="abhsp-d-link" href="'.esc_url(abhsp_maker_url($p->ID)).'">Herstellerprofil entdecken →</a></div></aside>';
}
/** Quick overview of meaningful populated fields, not fabricated specifications. */
function abhsp_detail_quick_facts($groups,$id=0){
    if($id)return abhsp_sales_highlights_html($id);
    $flat=array();foreach($groups as $rows)foreach($rows as $label=>$value)$flat[$label]=$value;
    $priority=array('Zulässiges Gesamtgewicht','Antriebsart','Nutzlast','Radstand','Anzahl Sitzplätze','Lieferzeit','Fahrzeugzustand','Ladevolumen','Fahrzeughöhe','Laderaumlänge');
    $quick=array();foreach($priority as $label)if(isset($flat[$label]))$quick[$label]=$flat[$label];
    if(!$quick)return '';
    $h='<section class="abhsp-d-quick"><h2>Das Fahrzeug im Überblick</h2><dl>';
    foreach(array_slice($quick,0,6,true) as $label=>$value)$h.='<div><dt>'.esc_html($label).'</dt><dd>'.esc_html($value).'</dd></div>';
    return $h.'</dl></section>';
}
function abhsp_detail_data_html($groups){
    if(!$groups)return '';
    $h='<section id="abh-technische-daten" class="abhsp-d-section"><span class="abhsp-d-kicker">Fahrzeugdaten</span><h2>Technik & Ausstattung</h2><p>Alle veröffentlichten technischen Angaben zu diesem Fahrzeug.</p><div class="abhsp-d-data">';
    foreach($groups as $g=>$rows){$h.='<section class="abhsp-d-data-group"><h3>'.esc_html($g).'</h3><dl>';foreach($rows as $k=>$v)$h.='<div><dt>'.esc_html($k).'</dt><dd>'.esc_html($v).'</dd></div>';$h.='</dl></section>';}
    return $h.'</div></section>';
}
function abhsp_detail_vehicle($p){
    $id=$p->ID;$public=abhsp_detail_public_vehicle($p);list($status,$status_label)=abhsp_detail_status($id);$mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));$maker=get_post($mid);$maker_public=abhsp_maker_public($maker);$groups=abhsp_detail_facts($id);
    $summary=get_post_meta($id,'_abhsp_summary',true)?:$p->post_excerpt;
    $finder=abhsp_finder_archive_url();$title=get_the_title($id);$can_inquire=$public&&$status!=='sold';
    $h='<div class="abhsp-shell abhsp-d-shell abhsp-sales-detail"><nav class="abhsp-d-breadcrumb" aria-label="Brotkrumennavigation"><a href="'.esc_url(home_url('/')).'">Startseite</a> <span>›</span> <a href="'.esc_url($finder).'">Fahrzeugfinder</a> <span>›</span> <span aria-current="page">Fahrzeugdetails</span></nav>';
    $h.='<header class="abhsp-d-heading"><div><span class="abhsp-d-kicker">'.esc_html(abhsp_vehicle_maker_label($id)?:'ABH Fahrzeuglösungen').'</span><h1>'.esc_html($title).'</h1>'.($summary?'<p>'.esc_html($summary).'</p>':'').'</div><div class="abhsp-d-badges"><span class="abhsp-d-status abhsp-d-status-'.esc_attr($status).'">'.esc_html($status_label).'</span>'.(abhsp_offer_is_active($id)?'<span class="abhsp-d-badge">Angebot des Monats</span>':'').'</div></header>';
    $h.='<div class="abhsp-d-hero">'.abhsp_detail_gallery($id).'<aside class="abhsp-d-offer"><span class="abhsp-d-kicker">Fahrzeugangebot</span><h2>Preis auf Anfrage</h2><p>Individuelle Konditionen direkt beim zuständigen Ansprechpartner.</p><dl>';
    foreach(array('base_vehicle'=>'Basisfahrzeug','body_type'=>'Aufbauart','application'=>'Einsatzbereich','location'=>'Standort') as $k=>$label){$v=get_post_meta($id,'_abhsp_'.$k,true);if($v!=='')$h.='<div><dt>'.esc_html($label).'</dt><dd>'.esc_html($v).'</dd></div>';}
    $h.='<div><dt>Verfügbarkeit</dt><dd>'.esc_html($status_label).'</dd></div></dl>';
    if($can_inquire)$h.='<a class="abhsp-button abhsp-d-full" href="#fahrzeuganfrage">Fahrzeug anfragen →</a>';
    else $h.='<p class="abhsp-d-unavailable">'.($status==='sold'?'Dieses Fahrzeug wurde verkauft.':'Nur öffentliche Angebote können angefragt werden.').'</p><a class="abhsp-button abhsp-d-full" href="'.esc_url($finder).'">Weitere Fahrzeuge entdecken →</a>';
    if($public)$h.='<a class="abhsp-d-outline abhsp-d-full" href="'.esc_url(add_query_arg('abh_fahrzeug_pdf','1',get_permalink($id))).'">Fahrzeugdatenblatt als PDF ↓</a>';
    if($public&&$status!=='sold')$h.=abhsp_cx_actions($id);
    $h.='<small>Aktualisiert am '.esc_html(get_the_modified_date('d.m.Y',$id)).'</small></aside></div>';
    if($public)$h.=abhsp_cx_detail_tools($id,$can_inquire);
    $h.=abhsp_detail_quick_facts($groups,$id);
    $h.=abhsp_sales_navigation($p,$groups,$maker_public,$can_inquire);
    if(trim($p->post_content)!=='')$h.='<section id="abh-beschreibung" class="abhsp-d-section abhsp-d-description"><span class="abhsp-d-kicker">Fahrzeuglösung</span><h2>Über dieses Fahrzeug</h2><div class="abhsp-d-copy">'.apply_filters('the_content',$p->post_content).'</div></section>';
    $h.=abhsp_sales_data_html($groups);
    if($public)$h.=abhsp_advisor_shortcode();
    if($maker_public)$h.='<section id="abh-herstellerprofil" class="abhsp-d-section">'.abhsp_sales_maker_card($mid).'</section>';
    if($public)$h.=apply_filters('abhsp_vehicle_system_products_html','',$id);
    if($public&&$status==='available')$h.=apply_filters('abhsp_vehicle_saleswizard_html','',$id);
    if($can_inquire)$h.='<section id="fahrzeuganfrage" class="abhsp-d-section abhsp-d-inquiry"><span class="abhsp-d-kicker">Direkter Kontakt</span>'.do_shortcode('[abh_fahrzeuganfrage vehicle_id="'.$id.'"]').'</section><a class="abhsp-mobile-contact" href="#fahrzeuganfrage">Fahrzeug anfragen →</a>';
    if($public)$h.=ABHSP_Platform::related_vehicle_cards($id);
    // Future modules may contribute explicitly public, relevant content here.
    if($public)$h.=apply_filters('abhsp_vehicle_detail_extensions','',$id);
    return $h.'</div>';
}
function abhsp_detail_maker($p,$base){
    if(!abhsp_maker_public($p))return '<div class="abhsp-d-section"><h1>Herstellerprofil nicht verfügbar</h1><p>Dieses Profil ist derzeit nicht öffentlich freigegeben.</p><a class="abhsp-button" href="'.esc_url($base).'">Alle Aufbauhersteller →</a></div>';
    $id=$p->ID;$photo=absint(abhsp_maker_meta($id,'photo'));$slogan=abhsp_maker_meta($id,'slogan');$summary=abhsp_maker_meta($id,'summary');$desc=abhsp_maker_meta($id,'description');$location=abhsp_maker_meta($id,'location');$skills=abhsp_maker_skills($id);
    $cards=abhsp_maker_meta($id,'vehicles')==='1'?ABHSP_Platform::public_manufacturer_vehicles($id):'';
    $events=abhsp_cx_maker_events($id);
    $posts=abhsp_maker_meta($id,'news')==='1'?array_slice(array_values(array_filter(abhsp_news_posts(array('manufacturer'=>$id)),function($post){return !in_array(get_post_meta($post->ID,'_abhsp_news_kind',true),array('event','trade_fair'),true);})),0,3):array();
    $sections=array();if($summary||$desc||$skills)$sections['abh-maker-about']='Unternehmen & Kompetenzen';if($cards)$sections['abh-maker-vehicles']='Fahrzeugangebote';if($posts)$sections['abh-maker-news']='Aktuelles';if($events)$sections['abh-maker-events']='Veranstaltungen';$sections['abh-maker-contact']='Kontakt';
    $h='<div class="abhsp-d-makerprofile"><nav class="abhsp-d-breadcrumb" aria-label="Brotkrumennavigation"><a href="'.esc_url(home_url('/')).'">Startseite</a> <span>›</span> <a href="'.esc_url(remove_query_arg('abh_hersteller',$base)).'">Aufbauhersteller</a> <span>›</span> <span aria-current="page">'.esc_html($p->post_title).'</span></nav><header class="abhsp-d-partnerhero'.($photo&&wp_attachment_is_image($photo)?' has-photo':'').'">';
    if($photo&&wp_attachment_is_image($photo))$h.=wp_get_attachment_image($photo,'large',false,array('class'=>'abhsp-d-partnerphoto','loading'=>'eager'));
    $h.='<div class="abhsp-d-partnerintro"><div class="abhsp-d-makerlogo">'.abhsp_maker_logo($p).'</div><span class="abhsp-d-kicker">ABH Aufbauhersteller</span><h1>'.esc_html($p->post_title).'</h1>'.($slogan?'<p>'.esc_html($slogan).'</p>':'').($location?'<p class="abhsp-d-location">'.esc_html($location).'</p>':'').'</div></header>'.abhsp_cx_maker_overview($p,$sections).'<div class="abhsp-d-partnergrid'.(!$summary&&!$desc&&!$skills?' is-sparse':'').'">';
    if($summary||$desc||$skills){$h.='<section id="abh-maker-about" class="abhsp-d-section"><span class="abhsp-d-kicker">Unternehmensprofil</span><h2>Über den Aufbauhersteller</h2>';
    if($summary)$h.='<p class="abhsp-d-lead">'.esc_html($summary).'</p>';if($desc&&$desc!==$summary)$h.='<div class="abhsp-d-copy">'.wpautop(esc_html($desc)).'</div>';
    if($skills){$h.='<h3>Kompetenzen & Spezialisierungen</h3><div class="abhsp-d-skills">';foreach($skills as $skill)$h.='<span>'.esc_html($skill).'</span>';$h.='</div>';}$h.='</section>';} $h.='<aside id="abh-maker-contact" class="abhsp-d-offer"><span class="abhsp-d-kicker">Kontakt & Beratung</span><h2>Kontakt zum Netzwerk</h2><p>Sie haben Fragen zu den Fahrzeuglösungen oder möchten ein Angebot besprechen?</p>';
    $contact=abhsp_maker_meta($id,'contact');$website=abhsp_maker_meta($id,'website');
    if($contact)$h.='<a class="abhsp-button abhsp-d-full" href="'.esc_url($contact,array('http','https')).'">Kontakt zum Hersteller →</a>';else $h.='<a class="abhsp-button abhsp-d-full" href="'.esc_url(home_url('/kontakt/')).'">ABH Solutions kontaktieren →</a>';
    if($website)$h.='<a class="abhsp-d-outline abhsp-d-full" href="'.esc_url($website,array('http','https')).'">Webseite besuchen ↗</a>';$h.='</aside></div>';
    if($cards){$h.='<section id="abh-maker-vehicles" class="abhsp-d-section abhsp-d-maker-vehicles"><span class="abhsp-d-kicker">Fahrzeugangebote</span><h2>Fahrzeuglösungen entdecken</h2><p>Entdecken Sie die veröffentlichten Angebote dieses Aufbauherstellers.</p>'.$cards;if(!empty(abhsp_attr_legacy_config()['manufacturer_id']['finder']))$h.='<a class="abhsp-d-link" href="'.esc_url(add_query_arg('abh_manufacturer_id',$id,home_url('/fahrzeugfinder/'))).'">Alle Fahrzeugangebote dieses Herstellers →</a>';$h.='</section>';}
    if($posts){$h.='<section id="abh-maker-news" class="abhsp-d-section"><span class="abhsp-d-kicker">Aus dem Netzwerk</span><h2>Aktuelles vom Hersteller</h2><div class="abhsp-news-grid">';foreach($posts as $post)$h.=abhsp_news_card($post);$h.='</div></section>';}
    if($events){$h.='<section id="abh-maker-events" class="abhsp-d-section"><span class="abhsp-d-kicker">Persönlich kennenlernen</span><h2>Messetermine & Veranstaltungen</h2><div class="abhsp-news-grid">';foreach($events as $event)$h.=abhsp_news_card($event);$h.='</div></section>';}
    $h.='<aside class="abhcx-maker-cta"><div><span class="abhsp-d-kicker">Ihre individuelle Fahrzeuglösung</span><h2>Gemeinsam die passende Lösung finden.</h2><p>Besprechen Sie Ihre Anforderungen mit dem zuständigen Ansprechpartner.</p></div><a class="abhsp-button" href="'.abhsp_cx_maker_contact($id).'">Beratung anfragen →</a></aside>';
    $h.=apply_filters('abhsp_manufacturer_detail_extensions','',$id);
    return $h.'</div>';
}
function abhsp_detail_is_maker_route(){return is_page('aufbauhersteller') && isset($_GET['abh_hersteller']);}
add_action('template_redirect',function(){if(abhsp_detail_is_maker_route()&&!post_password_required(get_queried_object_id())){nocache_headers();if(!abhsp_maker_public(get_post(abhsp_detail_maker_id())))status_header(404);}},2);
function abhsp_detail_maker_id(){return isset($_GET['abh_hersteller'])&&is_string($_GET['abh_hersteller'])?absint($_GET['abh_hersteller']):0;}
add_filter('template_include',function($template){
    if(is_embed()||is_feed())return $template;
    if(is_singular('abh_vehicle'))return ABHSP_DIR.'templates/single-vehicle.php';
    if(abhsp_detail_is_maker_route())return ABHSP_DIR.'templates/manufacturer.php';
    if(is_page('aufbauhersteller')){$p=get_queried_object();if($p instanceof WP_Post && trim($p->post_content)==='')return ABHSP_DIR.'templates/manufacturer.php';}
    return $template;
},99);
add_action('wp_enqueue_scripts',function(){
    if(is_singular('abh_vehicle')||is_page('aufbauhersteller')){wp_enqueue_style('abhsp-platform');wp_enqueue_script('abhsp-platform');}
    // Also cover manufacturer profiles embedded by shortcode on other pages.
    if(is_singular()){$p=get_queried_object();if($p instanceof WP_Post && has_shortcode($p->post_content,'abh_aufbauhersteller'))wp_enqueue_style('abhsp-platform');}
    wp_enqueue_style('abhsp-detail',ABHSP_URL.'assets/detail-pages.css',array(),ABHSP_VERSION);
    wp_enqueue_script('abhsp-detail',ABHSP_URL.'assets/detail-pages.js',array(),ABHSP_VERSION,true);
},30);
add_filter('document_title_parts',function($parts){if(abhsp_detail_is_maker_route()&&!post_password_required(get_queried_object_id())){$p=get_post(abhsp_detail_maker_id());if(abhsp_maker_public($p))$parts['title']=$p->post_title.' – Aufbauhersteller';}return $parts;});

// Scope readable text links to the two legal pages, independently of page IDs.
add_filter('body_class',function($classes){if(is_page(array('impressum','datenschutzerklaerung'))||is_privacy_policy())$classes[]='abhsp-legal-page';return $classes;});

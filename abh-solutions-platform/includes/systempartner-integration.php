<?php
/** Alpha 3: public category candidates, aggregate dashboard and editorial import. */
defined('ABSPATH') || exit;

function abhi_catalog() {
    $q = new WP_Query(['post_type'=>'abh_systemproduct','post_status'=>'publish','has_password'=>false,'posts_per_page'=>200,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>false]);
    $rows=[];
    foreach ($q->posts as $p) {
        if (!abhsc_public_product($p->ID)) continue;
        $partner=abhsc_public_partner(abhsc_meta($p->ID,'partner'));
        $terms=wp_get_object_terms($p->ID,'abh_systemworld',['fields'=>'slugs']);
        if (is_wp_error($terms) || !$terms) continue;
        $worlds=array_values(array_intersect(array_keys(abhsc_worlds()),$terms));
        if (!$worlds) continue;
        $rows[]=['id'=>$p->ID,'title'=>wp_strip_all_tags($p->post_title),'partner'=>wp_strip_all_tags($partner->post_title),'worlds'=>$worlds,
            'application'=>wp_html_excerpt(abhsc_meta($p->ID,'application'),300,'…'),
            'sku'=>abhsc_meta($p->ID,'sku'),'url'=>abhsc_url(['abhsc_view'=>'product','abhsc_id'=>$p->ID]),
            'document'=>abhsc_http_url(abhsc_meta($p->ID,'document')),'source'=>abhsc_http_url(abhsc_meta($p->ID,'source')),
            'source_date'=>abhsc_meta($p->ID,'source_date')];
    }
    return ['products'=>$rows,'limited'=>$q->found_posts>200];
}

function abhi_navigation() {
    $wizard=abhsp_guided_sales_url();
    $finder=function_exists('abhsp_finder_archive_url')?abhsp_finder_archive_url():'';
    $out='<nav class="abhscp-selection" aria-label="ABH Beratung">';
    if($wizard)$out.='<a class="abhsc-btn secondary" href="'.esc_url($wizard).'">Sales Wizard</a>';
    if($finder)$out.='<a class="abhsc-btn secondary" href="'.esc_url($finder).'">Fahrzeugfinder</a>';
    return $out.'</nav>';
}

/** Counts only successful PHP-rendered public detail requests. No user identifiers. */
function abhi_count_view() {
    if(is_admin() || !is_page('systempartner-center') || ($_SERVER['REQUEST_METHOD']??'')!=='GET' || abhsc_get('abhsc_view')!=='product' || current_user_can('manage_options'))return;
    if(function_exists('post_password_required') && post_password_required())return;
    $p=abhsc_public_product(absint(abhsc_get('abhsc_id')));
    if(!$p)return;
    $key='_abhi_detail_views';
    if(!metadata_exists('post',$p->ID,$key))add_post_meta($p->ID,$key,0,true);
    global $wpdb;
    $wpdb->query($wpdb->prepare("UPDATE {$wpdb->postmeta} SET meta_value=CAST(meta_value AS UNSIGNED)+1 WHERE post_id=%d AND meta_key=%s",$p->ID,$key));
    wp_cache_delete($p->ID,'post_meta');
}
add_action('template_redirect','abhi_count_view',20);

function abhi_product_quality($p) {
    $d=abhscp_product_data($p);$missing=[];
    foreach(['sku'=>'Artikelnummer','description'=>'Beschreibung','application'=>'Einsatzbereiche','specs'=>'Technische Daten','source'=>'Quelle','source_date'=>'Dokumentationsstand','document'=>'Datenblatt'] as $k=>$label)if(empty($d[$k]))$missing[]=$label;
    if(empty($d['worlds']))$missing[]='Produktwelt';
    if(!has_post_thumbnail($p->ID)&&!abhscp_gallery_ids(abhsc_meta($p->ID,'gallery')))$missing[]='Bild';
    return $missing;
}

function abhi_dashboard($partner,$uid) {
    if(!$partner || get_current_user_id()!==(int)$uid || !abhscp_partner($uid) || (int)abhscp_partner($uid)->ID!==(int)$partner->ID)return '';
    $products=get_posts(['post_type'=>'abh_systemproduct','post_status'=>['publish','draft','pending','private'],'numberposts'=>-1,'meta_key'=>'_abhsc_partner','meta_value'=>$partner->ID,'orderby'=>'title','order'=>'ASC']);
    $proposals=get_posts(['post_type'=>'abh_systemdraft','post_status'=>'draft','numberposts'=>-1,'author'=>$uid,'meta_key'=>'_abhscp_partner','meta_value'=>$partner->ID]);
    $counts=['Veröffentlicht'=>0,'In Prüfung'=>0,'Zur Überarbeitung'=>0,'Detailaufrufe'=>0];$rows='';
    foreach($proposals as $p)if(abhscp_owns($p,$partner->ID,$uid)){
        if(abhscp_status($p->ID)==='pending')$counts['In Prüfung']++;
        if(abhscp_status($p->ID)==='rejected')$counts['Zur Überarbeitung']++;
    }
    foreach($products as $p)if(abhscp_own_product($p->ID,$partner->ID)){
        if(abhsc_public_product($p->ID))$counts['Veröffentlicht']++;
        $views=max(0,(int)get_post_meta($p->ID,'_abhi_detail_views',true));$counts['Detailaufrufe']+=$views;
        $missing=abhi_product_quality($p);
        $rows.='<div class="abhscp-listrow"><div><strong>'.esc_html($p->post_title).'</strong><p>'.esc_html($views.' Aufrufe · '.($missing?'Zu ergänzen: '.implode(', ',$missing):'Basisdaten vollständig')).'</p></div><a class="abhsc-btn secondary" href="'.esc_url(abhscp_url(['target'=>$p->ID])).'">Daten & Medien bearbeiten</a></div>';
    }
    $html='<section class="abhsc-panel"><h3>Produktübersicht</h3><div class="abhi-kpis">';
    foreach($counts as $label=>$value)$html.='<div><strong>'.esc_html($value).'</strong><span>'.esc_html($label).'</span></div>';
    $html.='</div><p class="abhsc-muted">Aufrufe seit Alpha 3: gezählt werden serverseitig geladene Produktdetails, keine einzelnen Personen. Cache und automatisierte Zugriffe können die Anzahl beeinflussen.</p>';
    return $html.($rows?:'<p>Noch keine Produktdaten vorhanden.</p>').'</section>';
}

/** Admin can manage approved local images and external reference URLs directly. */
add_action('add_meta_boxes',function(){add_meta_box('abhi_media','Systemprodukt – Medien und Unterlagen','abhi_media_box','abh_systemproduct','normal','default');});
function abhi_media_box($post){
    wp_nonce_field('abhi_media_'.$post->ID,'abhi_media_nonce');
    echo '<p>Nur geprüfte, veröffentlichungsfähige Unterlagen. Externe Links werden nicht automatisch geladen.</p><p><label>Geprüfte Bild-IDs aus der Mediathek (max. 10)<br><input class="widefat" name="abhi_gallery" value="'.esc_attr(abhsc_meta($post->ID,'gallery')).'"></label></p>';
    foreach(['media'=>'Unterlagen / Bildquellen','videos'=>'Videoquellen'] as $k=>$label)echo '<p><label>'.esc_html($label).' (eine URL pro Zeile)<br><textarea class="widefat" rows="4" name="abhi_'.esc_attr($k).'">'.esc_textarea(abhsc_meta($post->ID,$k)).'</textarea></label></p>';
}
add_action('save_post_abh_systemproduct',function($id){
    if(wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!isset($_POST['abhi_media_nonce'])||!is_string($_POST['abhi_media_nonce'])||!wp_verify_nonce(wp_unslash($_POST['abhi_media_nonce']),'abhi_media_'.$id))return;
    foreach(['gallery','media','videos'] as $k)if(isset($_POST['abhi_'.$k])&&is_string($_POST['abhi_'.$k])){
        $v=wp_unslash($_POST['abhi_'.$k]);$v=$k==='gallery'?implode(',',abhscp_gallery_ids($v)):implode("\n",abhscp_urls($v));
        update_post_meta($id,'_abhsc_'.$k,wp_slash($v));
    }
});

function abhi_import_columns(){return ['sku','title','description','worlds','application','specs','document','compatibility','source','source_date','media','videos'];}
function abhi_import_parse($csv) {
    if(!is_string($csv)||strlen($csv)>100000||!preg_match('//u',$csv))return ['rows'=>[],'errors'=>['CSV muss UTF-8 sein und darf maximal 100 KB umfassen.']];
    $fp=fopen('php://temp','r+');fwrite($fp,preg_replace('/^\xEF\xBB\xBF/','',$csv));rewind($fp);
    $header=fgetcsv($fp,0,';','"','');$rows=[];$errors=[];$seen=[];$n=1;
    if($header!==abhi_import_columns()){fclose($fp);return ['rows'=>[],'errors'=>['Spalten entsprechen nicht der Vorlage.']];}
    while(($line=fgetcsv($fp,0,';','"',''))!==false){
        $n++;if($line===[null]||$line===[''])continue;
        if($n>51){$errors[]='Maximal 50 Datensätze pro Import.';break;}
        if(count($line)!==count($header)){$errors[]='Zeile '.$n.': falsche Spaltenzahl.';continue;}
        $raw=array_combine($header,$line);$raw['worlds']=array_map('trim',explode(',',$raw['worlds']));$d=abhscp_data($raw);
        $problem=abhscp_valid($d);$sku=strtolower($d['sku']);
        if(!$sku||!$d['source']||!$d['source_date'])$problem='Artikelnummer, Quelle und Dokumentationsstand sind Pflicht.';
        if(array_diff($raw['worlds'],array_keys(abhsc_worlds())))$problem='Unbekannte Produktwelt.';
        foreach(['source','document'] as $k)if(trim($raw[$k])!==''&&!$d[$k])$problem='Ungültiger Dokumentationslink.';
        foreach(['media','videos'] as $k)foreach(preg_split('/\R/',trim($raw[$k])) as $link)if($link!==''&&!abhsc_http_url(trim($link)))$problem='Ungültiger Medienlink.';
        if(isset($seen[$sku]))$problem='Doppelte Artikelnummer im Import.';
        $seen[$sku]=true;
        if($problem)$errors[]='Zeile '.$n.': '.$problem;else $rows[]=$d;
    }
    fclose($fp);if(!$rows&&!$errors)$errors[]='Keine Datensätze.';return ['rows'=>$rows,'errors'=>$errors];
}
function abhi_import_exists($pid,$sku){
    return (bool)get_posts(['post_type'=>'abh_systemproduct','post_status'=>['publish','draft','pending','private','future','trash'],'numberposts'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_abhsc_partner','value'=>(string)$pid],['key'=>'_abhsc_sku','value'=>$sku]]]);
}
function abhi_import_validate($csv,$pid){
    $result=abhi_import_parse($csv);
    if(!abhsc_public_partner($pid))$result['errors'][]='Bitte einen veröffentlichten Systempartner auswählen.';
    foreach($result['rows'] as $d){
        if(abhi_import_exists($pid,$d['sku']))$result['errors'][]='Artikelnummer bereits vorhanden: '.$d['sku'];
        foreach($d['worlds'] as $w)if(!get_term_by('slug',$w,'abh_systemworld'))$result['errors'][]='Produktwelt fehlt: '.$w;
    }
    return $result;
}
function abhi_import_store($pid,$rows){
    if(!current_user_can('manage_options')||!abhsc_public_partner($pid))return ['ids'=>[],'error'=>'Keine Berechtigung oder Partner nicht freigegeben.'];
    $ids=[];$error='';
    if(!add_option('_abhi_import_lock',time(),'','no'))return ['ids'=>[],'error'=>'Ein Import läuft bereits. Redaktion kontaktieren, falls die Sperre bestehen bleibt.'];
    try{
        foreach($rows as $d)if(abhi_import_exists($pid,$d['sku']))return ['ids'=>[],'error'=>'Artikelnummer inzwischen vorhanden: '.$d['sku']];
        foreach($rows as $d){
            $id=wp_insert_post(['post_type'=>'abh_systemproduct','post_title'=>wp_slash($d['title']),'post_content'=>wp_slash($d['description']),'post_status'=>'draft','meta_input'=>['_abhsc_partner'=>(string)$pid,'_abhsc_sku'=>wp_slash($d['sku'])]],true);
            if(is_wp_error($id)||!$id){$error='Anlage fehlgeschlagen. Bereits angelegte Entwürfe bleiben erhalten.';break;}
            $ids[]=$id;
            foreach(['specs','application','document','compatibility','source','source_date','media','videos'] as $k)update_post_meta($id,'_abhsc_'.$k,wp_slash($d[$k]));
            $terms=wp_set_object_terms($id,$d['worlds'],'abh_systemworld',false);
            if(is_wp_error($terms)){$error='Produktwelten konnten nicht vollständig gespeichert werden. Entwurf prüfen.';break;}
        }
        return ['ids'=>$ids,'error'=>$error];
    }finally{delete_option('_abhi_import_lock');}
}
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=abh_systemproduct','Produktimport','Produktimport','manage_options','abhi-import','abhi_import_page');});
function abhi_import_page(){
    if(!current_user_can('manage_options'))return;
    $csv=isset($_POST['csv'])&&is_string($_POST['csv'])?wp_unslash($_POST['csv']):'';
    $pid=isset($_POST['partner'])&&is_string($_POST['partner'])?absint($_POST['partner']):0;
    $intent=isset($_POST['intent'])&&is_string($_POST['intent'])?sanitize_key($_POST['intent']):'';
    echo '<div class="wrap"><h1>Systemprodukte importieren</h1><p>UTF-8 CSV, Semikolon als Trennzeichen. Maximal 50 Produkte je Partner. Nur neue Entwürfe; keine Änderungen an Bestandsprodukten und keine Veröffentlichung.</p><p>Spalten: <code>'.esc_html(implode(';',abhi_import_columns())).'</code></p><p>Produktwelten (Komma-getrennt): '.esc_html(implode(', ',array_keys(abhsc_worlds()))).'</p>';
    $valid=false;
    if(in_array($intent,['preview','import'],true)){
        check_admin_referer('abhi_import','abhi_nonce');$result=abhi_import_validate($csv,$pid);
        $hash=hash('sha256',$pid."\n".$csv);
        if($intent==='import'){
            if(!isset($_POST['preview_nonce'])||!is_string($_POST['preview_nonce'])||!wp_verify_nonce(wp_unslash($_POST['preview_nonce']),'abhi_preview_'.$hash))$result['errors'][]='Bitte zuerst Vorschau prüfen.';
            if(!$result['errors']){
                $saved=abhi_import_store($pid,$result['rows']);
                echo '<p>'.esc_html(count($saved['ids']).' Entwürfe angelegt. '.$saved['error']).'</p><ul>';
                foreach($saved['ids'] as $id)echo '<li><a href="'.esc_url(get_edit_post_link($id)).'">Entwurf #'.esc_html($id).' prüfen</a></li>';
                echo '</ul>'; $csv='';
            }
        }
        foreach($result['errors'] as $e)echo '<p class="notice notice-error">'.esc_html($e).'</p>';
        if($intent==='preview'&&!$result['errors']){$valid=true;echo '<h2>Vorschau – '.esc_html(count($result['rows'])).' neue Entwürfe</h2><ul>';foreach($result['rows'] as $d)echo '<li>'.esc_html($d['sku'].' · '.$d['title'].' · '.implode(', ',$d['worlds']).' · '.$d['source']).'</li>';echo '</ul>';}
    }
    echo '<form method="post">';wp_nonce_field('abhi_import','abhi_nonce');
    echo '<label>Systempartner <select name="partner" required><option value="">Bitte auswählen</option>';
    foreach(get_posts(['post_type'=>'abh_systempartner','post_status'=>'publish','has_password'=>false,'numberposts'=>-1]) as $p)echo '<option value="'.esc_attr($p->ID).'" '.selected($pid,$p->ID,false).'>'.esc_html($p->post_title).'</option>';
    echo '</select></label><p><label>CSV-Inhalt<br><textarea name="csv" class="large-text code" rows="12" maxlength="100000" required>'.esc_textarea($csv?:implode(';',abhi_import_columns())."\n").'</textarea></label></p><button class="button" name="intent" value="preview">Vorschau prüfen</button> ';
    if($valid){wp_nonce_field('abhi_preview_'.$hash,'preview_nonce',false);echo '<button class="button button-primary" name="intent" value="import">Geprüfte Entwürfe anlegen</button>';}
    echo '</form></div>';
}

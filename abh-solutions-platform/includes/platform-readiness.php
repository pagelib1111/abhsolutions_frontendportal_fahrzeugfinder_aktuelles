<?php
/** Beta readiness: request-local public data reuse, read-only release diagnostics. */
defined('ABSPATH') || exit;
const ABHR_TEST_HOST='abhsolutions.mast-ueberrascht.de';
function abhr_context(){return get_current_blog_id().'|'.get_current_user_id().'|'.determine_locale();}
function abhr_cache_get($key){
    $context=abhr_context();return $GLOBALS['abhr_request_cache'][$context][$key]??null;
}
function abhr_cache_set($key,$value){
    $context=abhr_context();$GLOBALS['abhr_request_cache'][$context][$key]=$value;return $value;
}
function abhr_cache_reset(){unset($GLOBALS['abhr_request_cache']);}
function abhr_cache_invalidate(){
    // Core public catalogues can depend on post status, metadata, taxonomies and site-configured attributes.
    abhr_cache_reset();
}
foreach(['clean_post_cache','added_post_meta','updated_post_meta','deleted_post_meta','set_object_terms','clean_term_cache','added_option','updated_option','deleted_option','switch_blog'] as $hook)add_action($hook,'abhr_cache_invalidate',10,0);
function abhr_url($args=[]){return add_query_arg(array_merge(['page'=>'abhr-cockpit'],$args),admin_url('admin.php'));}
function abhr_link_is_local($url){
    if(!is_string($url)||!$url)return false;
    $home=wp_parse_url(home_url('/'));$target=wp_parse_url($url);
    return is_array($target)&&!empty($target['host'])&&!empty($target['scheme'])&&strtolower($target['host'])===strtolower($home['host'])&&$target['scheme']===$home['scheme']&&($target['port']??null)===($home['port']??null)&&!isset($target['user'])&&!isset($target['pass']);
}
function abhr_route_checks(){
    $out=[];$m=abhcp_modules();
    $rules=[
        'wizard'=>['Sales Wizard','sales-wizard','abh_sales_wizard'],
        'systems'=>['Systempartner Center','systempartner-center','abh_systempartner_center'],
        'events'=>['Profitraining','profitraining','abh_profitraining'],
        'news'=>['Aktuelles','aktuelles',''],
        'cockpit'=>['Sales Cockpit','sales-cockpit','abh_sales_cockpit'],
    ];
    foreach($rules as $key=>$v){
        $p=get_page_by_path($v[1]);$url=$p&&$p->post_status==='publish'&&$p->post_password===''?get_permalink($p):'';
        $short=$v[2]===''||shortcode_exists($v[2]);$attached=$v[2]===''||($p&&has_shortcode($p->post_content,$v[2]));
        $out[$key]=['title'=>$v[0],'url'=>$url,'state'=>!$url||!$short||!abhr_link_is_local($url)?'blocked':($attached?'ok':'review'),'detail'=>!$url?'Seite fehlt, unveröffentlicht oder geschützt.':(!$short?'Shortcode nicht registriert.':(!$attached?($key==='events'&&has_filter('the_content','abhpt_page_content')!==false?'Profitraining-Content-Hook registriert; Theme-Ausgabe im Browser prüfen.':'Shortcode nicht direkt im Seiteninhalt; Theme-/Builder-Einbindung manuell prüfen.'):'Route und Registrierung vorhanden; Browserprüfung separat.'))];
    }
    $finder=$m['finder'][3]??'';$type=get_post_type_object('abh_vehicle');
    $out['finder']=['title'=>'Fahrzeugfinder','url'=>$finder,'state'=>$finder&&$type&&$type->publicly_queryable&&abhr_link_is_local($finder)?'ok':'blocked','detail'=>'Veröffentlichte Seite oder Fahrzeugarchiv; kein zusätzlicher Seitenzwang.'];
    $o=function_exists('abhsa_options')?abhsa_options():[];
    $out['nutzi']=['title'=>'NUTZI','url'=>$m['nutzi'][3]??'','state'=>function_exists('abhsa_local_answer')&&!empty($o['enabled'])?'ok':'blocked','detail'=>'Lokale Antwortschnittstelle und Aktivierung; externer KI-Dienst nicht getestet.'];
    foreach(['academy'=>'Digital Academy','coach'=>'Lerncoach'] as $key=>$title)$out[$key]=['title'=>$title,'url'=>$m[$key][3]??'','state'=>!empty($m[$key][3])&&abhr_link_is_local($m[$key][3])&&function_exists($key==='academy'?'abhpta_render':'abhptc_render')?'ok':'blocked','detail'=>'Route und lokale Renderfunktion.'];
    return $out;
}
function abhr_private_type_check($type){
    $o=get_post_type_object($type);
    return $o&&!$o->public&&!$o->publicly_queryable&&!$o->show_in_rest&&$o->exclude_from_search&&($o->cap->edit_posts??'')==='manage_options';
}
function abhr_security_checks(){
    $out=[];
    foreach(['abh_systemdraft'=>'Systemprodukt-Vorschläge','abh_training_guest'=>'Profitraining-Anmeldedaten','abhsa_request'=>'Assist-Anfragen','abhsa_faq'=>'FAQ-Verwaltung','abhn_document'=>'Importierte Quelldokumente'] as $key=>$label)$out[$key]=['title'=>$label.' – Zugriff','state'=>abhr_private_type_check($key)?'ok':'review','detail'=>'Prüft CPT-Sichtbarkeit, REST, Suche und Verwaltungsberechtigung; kein vollständiger Penetrationstest.'];
    $https=wp_parse_url(home_url('/'),PHP_URL_SCHEME)==='https';
    $out['https']=['title'=>'HTTPS-Konfiguration','state'=>$https?'ok':'blocked','detail'=>'WordPress-Home-URL; Zertifikatsprüfung separat.'];
    $debug=defined('WP_DEBUG')&&WP_DEBUG&&(!defined('WP_DEBUG_DISPLAY')||WP_DEBUG_DISPLAY);
    $out['debug']=['title'=>'Öffentliche Debug-Ausgabe','state'=>$debug?'blocked':'ok','detail'=>$debug?'WP_DEBUG und WP_DEBUG_DISPLAY aktiv.':'Keine gleichzeitig aktivierte öffentliche WordPress-Debug-Ausgabe.'];
    $out['index']=['title'=>'Suchmaschinen / Testdomain','state'=>'review','detail'=>get_option('blog_public')?'Indexierung laut WordPress erlaubt – Testschutz und robots separat prüfen.':'WordPress bittet Suchmaschinen um Nichtindexierung; Zugriffsschutz separat prüfen.'];
    $out['protection']=['title'=>'Passwortschutz und Rollen','state'=>'review','detail'=>'Externer Test mit nicht angemeldeter Sitzung und Hersteller-Testkonto erforderlich; kein Passwort oder Rollenrecht wird geändert.'];
    return $out;
}
function abhr_migration($audit=null){
    if(!current_user_can('manage_options'))return [];
    global $wpdb;$host=wp_parse_url(home_url('/'),PHP_URL_HOST);
    $needle='%'.$wpdb->esc_like(ABHR_TEST_HOST).'%';
    // WordPress query API handles the domain-value binding, never string replacement or serialized data writes.
    $content=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT ID) FROM {$wpdb->posts} WHERE post_type IN ('page','post','abh_vehicle','abh_update','abh_manufacturer','abh_systempartner','abh_systemproduct','abh_training_event','abh_training_lesson','abhsa_faq','abhn_document') AND post_status IN ('publish','draft','pending','private') AND post_content LIKE %s",$needle));
    $meta=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE (meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s) AND meta_value LIKE %s",$wpdb->esc_like('_abhn_').'%',$wpdb->esc_like('_abhsc_').'%',$wpdb->esc_like('_abhsp_').'%',$wpdb->esc_like('_abhpt_').'%',$needle));
    if($audit===null)$audit=abhk_audit();$source=0;foreach($audit['rows'] as $r)if($r['source_url']&&strtolower((string)wp_parse_url($r['source_url'],PHP_URL_HOST))===ABHR_TEST_HOST)$source++;
    return ['current_host'=>$host,'test_host'=>ABHR_TEST_HOST,'current_is_test'=>strtolower((string)$host)===ABHR_TEST_HOST,'content_hits'=>$content,'meta_hits'=>$meta,'source_hits'=>$source,'source_limited'=>$audit['limited']];
}
function abhr_cron_checks($cron,$now){
    $out=[];foreach($cron as $label=>$ts){$ts=(int)$ts;$late=$ts>0&&$ts<$now-3600;$out[$label]=['title'=>$label,'state'=>!$ts?'review':($late?'review':'ok'),'detail'=>!$ts?'Kein geplanter Lauf.':($late?'Geplanter Zeitpunkt seit mehr als einer Stunde überschritten.':'Zeitplan vorhanden.').' '.($ts?wp_date('d.m.Y H:i',$ts):'')];}return $out;
}
function abhr_release_data(){
    if(!current_user_can('manage_options'))return [];
    $start=microtime(true);global $wpdb;$q=$wpdb->num_queries;
    $d=abhin_admin_data();$a=abhk_audit();$routes=abhr_route_checks();$security=abhr_security_checks();$migration=abhr_migration($a);$cron=abhr_cron_checks($d['cron'],time());
    $checks=[];
    $checks['products']=['title'=>'Systemprodukte und Partnerprofile','state'=>$d['base']['counts']['product']>0&&$d['counts']['abh_systempartner']['publish']>0?'ok':'blocked','detail'=>$d['base']['counts']['product'].' sichtbare Produktkandidaten; '.$d['counts']['abh_systempartner']['publish'].' veröffentlichte Systempartnerprofile.'];
    $checks['vehicles']=['title'=>'Fahrzeugdatenqualität','state'=>$d['quality']['vehicles']?'review':($d['base']['counts']['vehicle']?'ok':'blocked'),'detail'=>count($d['quality']['vehicles']).' Fahrzeuge mit Prüfhinweisen in der Katalogstichprobe.'];
    $checks['knowledge']=['title'=>'NUTZI Quellenlücken','state'=>$a['counts']['missing_source']?'review':'ok','detail'=>$a['counts']['missing_source'].' Einträge mit Quellenlücken; '.$a['counts']['ready'].' formal prüfbare FAQ-Entwürfe.'];
    $event=abhcp_next_event();$checks['events']=['title'=>'Profitraining-Termin','state'=>$event?'ok':'review','detail'=>$event?'Kommender Termin vorhanden.':'Kein kommender veröffentlichter Termin.'];
    $checks['migration']=['title'=>'Domainumzug','state'=>'review','detail'=>$migration['content_hits'].' Inhalte, '.$migration['meta_hits'].' Metafelder und '.$migration['source_hits'].' Wissensverweise mit Testdomain; getrennte Zählungen, keine automatische Ersetzung.'];
    $checks['acceptance']=['title'=>'Gesamtabnahme','state'=>'review','detail'=>'Browser-, Mobil-, Rollen-, Mail-, PDF-, Sicherheits- und Wiederherstellungstests sowie Kundenfreigabe dokumentieren.'];
    $queryCount=$wpdb->num_queries-$q;$elapsed=round((microtime(true)-$start)*1000,1);
    return ['routes'=>$routes,'security'=>$security,'cron'=>$cron,'checks'=>$checks,'migration'=>$migration,'counts'=>$d['counts'],'performance'=>['queries'=>$queryCount,'ms'=>$elapsed,'external_object_cache'=>(bool)wp_using_ext_object_cache(),'request_cache'=>true],'runtime'=>['php'=>PHP_VERSION,'wordpress'=>get_bloginfo('version'),'assist'=>defined('ABHSA_VERSION')?ABHSA_VERSION:'nicht aktiv'],'quality'=>$d['quality']];
}
function abhr_nav(){
    if(!current_user_can('manage_options'))return '';
    $groups=[
        'Betrieb'=>[['Go-Live Readiness','admin.php?page=abhrc-cockpit'],['Platform Readiness','admin.php?page=abhr-cockpit'],['Content & Data Readiness','admin.php?page=abhd-cockpit'],['UX & Abnahme','admin.php?page=abhux-cockpit'],['Systemstatus','admin.php?page=abhe-cockpit']],
        'Katalog & Vertrieb'=>[['Fahrzeuge','edit.php?post_type=abh_vehicle'],['Systempartner','edit.php?post_type=abh_systempartner'],['Systemprodukte','edit.php?post_type=abh_systemproduct'],['Produktfreigaben','admin.php?page=abhscp-review']],
        'Wissen & Redaktion'=>[['NUTZI-Einstellungen','admin.php?page=abhsa-settings'],['Knowledge Cockpit','admin.php?page=abhk-cockpit'],['Quellenrecherche','admin.php?page=abhke-cockpit'],['Fachliche Validierung','admin.php?page=abhkv-cockpit'],['Webquellen','admin.php?page=abhn-web'],['News Center','edit.php?post_type=abh_update&page=abhnc-center']],
        'Training'=>[['Profitraining','admin.php?page=abhpt-cockpit'],['Teilnehmerverwaltung','admin.php?page=abhptr-guests'],['Lernmodule','edit.php?post_type=abh_training_lesson']],
    ];
    $h='<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin:12px 0">';
    foreach($groups as $title=>$links){$h.='<section style="background:white;border:1px solid #c3c4c7;padding:12px"><h3>'.esc_html($title).'</h3><ul>';foreach($links as $l)$h.='<li><a href="'.esc_url(admin_url($l[1])).'">'.esc_html($l[0]).'</a></li>';$h.='</ul></section>';}return $h.'</div>';
}
function abhr_render_checks($title,$checks){
    $states=['ok'=>'Vorhanden / formal OK','review'=>'Prüfen','blocked'=>'Offen / blockierend'];$h='<h2>'.esc_html($title).'</h2><table class="widefat striped"><thead><tr><th>Prüfpunkt</th><th>Status</th><th>Hinweis</th></tr></thead><tbody>';
    foreach($checks as $r){$h.='<tr><th>'.esc_html($r['title']).'</th><td><strong>'.esc_html($states[$r['state']]??'Prüfen').'</strong></td><td>'.esc_html($r['detail']);if(!empty($r['url'])&&abhr_link_is_local($r['url']))$h.=' <a target="_blank" rel="noopener noreferrer" href="'.esc_url($r['url']).'">Öffnen</a>';$h.='</td></tr>';}return $h.'</tbody></table>';
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Platform Readiness','Platform Readiness','manage_options','abhr-cockpit','abhr_admin');},29);
function abhr_admin(){
    if(!current_user_can('manage_options'))return;$d=abhr_release_data();$all=array_merge(array_values($d['routes']),array_values($d['security']),array_values($d['cron']),array_values($d['checks']));$counts=['ok'=>0,'review'=>0,'blocked'=>0];foreach($all as $r)$counts[$r['state']]++;
    echo '<div class="wrap"><h1>ABH Platform Readiness</h1><p>Version '.esc_html(ABHSP_VERSION).' · Technische Momentaufnahme und Go-Live-Aufgaben. Kein automatischer Go-Live, kein vollständiger Sicherheitsnachweis, keine Datenänderung.</p>';
    echo '<p><strong>'.(int)$counts['ok'].' formal OK · '.(int)$counts['review'].' zu prüfen · '.(int)$counts['blocked'].' blockierend</strong></p>'.abhr_nav();
    echo abhr_render_checks('Modul- und Routenkontrolle',$d['routes']).abhr_render_checks('Sicherheitskonfiguration',$d['security']).abhr_render_checks('Automatisierungen',$d['cron']).abhr_render_checks('Go-Live-Aufgaben',$d['checks']);
    echo '<h2>Performance – laufender Abruf</h2><p>'.(int)$d['performance']['queries'].' zusätzliche Datenbankabfragen / '.esc_html($d['performance']['ms']).' ms (serverseitig, inklusive der Diagnose). Wiederverwendung öffentlicher Katalogdaten nur im aktuellen PHP-Aufruf; kein dauerhafter Cache; kein Browser-Zeitmesswert.</p>';
    echo '<h2>Migration vorbereiten</h2><p>Aktueller Host: '.esc_html($d['migration']['current_host']).' · Testhost: '.esc_html($d['migration']['test_host']).'. Keine Datenbank-Ersetzung. Die Suche erfasst einen Teil der WordPress-Inhalte und ABH-Metafelder; Builder-Optionen, Plugin-Einstellungen und Mediendateien separat prüfen.</p><ol><li>Vollständiges UpdraftPlus-Backup von Datenbank und Dateien erstellen und Wiederherstellung in separater Umgebung testen.</li><li>Zieldomain und TLS bestätigen; serialisierungssichere Migration nutzen und insbesondere absolute FAQ-Quellenverweise prüfen.</li><li>Permalinks, Menü und Medien, NUTZI, SMTP, Cron, Datenschutz und Weiterleitungen prüfen; Testschutz bis zur finalen Freigabe beibehalten.</li><li>Browser-lokale Merklisten, Lernstände und Beratungsentwürfe sind an die Origin gebunden. Nicht automatisch übertragbar; vorher geeignete Exporte nutzen.</li><li>Redaktionelle und technische Abnahme dokumentieren, erst danach produktiv schalten.</li></ol></div>';
}

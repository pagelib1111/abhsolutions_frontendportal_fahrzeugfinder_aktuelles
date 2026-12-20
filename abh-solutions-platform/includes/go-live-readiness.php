<?php
/** RC 1: non-mutating release gate and migration inventory. */
defined('ABSPATH') || exit;
function abhrc_url(){return admin_url('admin.php?page=abhrc-cockpit');}
function abhrc_migration_inventory(){
    if(!current_user_can('manage_options'))return [];
    global $wpdb;
    $needle='%'.$wpdb->esc_like(ABHR_TEST_HOST).'%';
    // Counts only: never expose option values, credentials, personal records or serialized strings.
    // Includes builder, plugin and menu references omitted by the earlier scoped audit.
    $posts=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status NOT IN ('trash','auto-draft','inherit') AND (post_content LIKE %s OR post_excerpt LIKE %s)",$needle,$needle));
    $meta=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s",$needle));
    $options=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_value LIKE %s",$wpdb->esc_like('_transient_').'%',$wpdb->esc_like('_site_transient_').'%',$needle));
    return ['posts'=>$posts===null?null:(int)$posts,'meta'=>$meta===null?null:(int)$meta,'options'=>$options===null?null:(int)$options];
}
function abhrc_manual_checks(){
    return [
        'restore'=>['title'=>'Backup & Wiederherstellung','state'=>'review','detail'=>'Vollständiges UpdraftPlus-Backup (Dateien und Datenbank) laden und in separater Umgebung wiederherstellen. Plugin-Rückfall-ZIP allein reicht nicht.'],
        'migration'=>['title'=>'Domainumzug proben','state'=>'review','detail'=>'Serialisierungssicher migrieren, absolute Links, Medien, Builder, Menü, Cron, SMTP, Quellen und Browser-lokale Entwürfe prüfen; keine automatische Ersetzung durch ABH.'],
        'mobile'=>['title'=>'Mobilgeräte und Tastatur','state'=>'review','detail'=>'Alle kritischen Abläufe bei 320/375/390/768 px und Desktop, mit Fokus und ohne Überdeckung testen.'],
        'roles'=>['title'=>'Zugriff und Rollen','state'=>'review','detail'=>'Abgemeldet und mit einem freigegebenen Hersteller-Testkonto testen; keinen Schutz oder keine Rechte automatisch ändern.'],
        'mail'=>['title'=>'Anmeldung, Warteliste und Mail','state'=>'review','detail'=>'Separaten autorisierten Testtermin mit Testempfängern verwenden; Bestätigung, Stornierung, Nachrücken, Erinnerungen, Zustellung und CSV prüfen.'],
        'knowledge'=>['title'=>'Fachliche und redaktionelle Freigabe','state'=>'review','detail'=>'Quellen, Nutzungsrechte, Eignung, fachliche Aussagen und freigegebene Nachrichten durch Verantwortliche prüfen.'],
        'acceptance'=>['title'=>'Endabnahme & Domainfreigabe','state'=>'review','detail'=>'Verantwortliche Person dokumentiert die Ergebnisse und entscheidet separat über den Produktionsumzug.'],
    ];
}
function abhrc_counts($groups){
    $counts=['ok'=>0,'review'=>0,'blocked'=>0];
    foreach($groups as $rows)foreach($rows as $r){$state=$r['state']??'review';$counts[isset($counts[$state])?$state:'review']++;}
    return $counts;
}
function abhrc_data(){
    if(!current_user_can('manage_options'))return [];
    $platform=abhr_release_data();$content=abhd_data();$inventory=abhrc_migration_inventory();
    $test=$platform['migration']['current_is_test'];$checks=[];
    $checks['host']=['title'=>'Umgebung','state'=>$test?'ok':'review','detail'=>$test?'ABH-Testdomain erkannt; kein Produktionsumzug ausgeführt.':'Host ist nicht die bekannte ABH-Testdomain; Produktionsfreigabe separat nachweisen.'];
    $checks['privacy']=['title'=>'Datenschutzhinweis','state'=>get_privacy_policy_url()?'review':'blocked','detail'=>get_privacy_policy_url()?'Datenschutzhinweis verlinkt; Inhalt und Datenprozesse prüfen.':'Kein Datenschutzhinweis hinterlegt.'];
    $checks['mail_guard']=['title'=>'Profitraining-Testmail-Schutz','state'=>!abhptr_mail_allowed(ABHR_TEST_HOST,false,'production','0')?'ok':'blocked','detail'=>'Bekannter Testhost sperrt Profitraining-Mail ohne ausdrückliche Veranstaltungsfreigabe; andere Mailwege und Zustellung separat testen.'];
    $high=0;foreach($content['summary'] as $row)$high+=(int)$row['high'];
    $checks['content']=['title'=>'Datenqualität / Scan-Abdeckung','state'=>$high||$content['limited']?'blocked':'review','detail'=>$high.' Datensätze mit hoher Priorität; '.count($content['limited']).' begrenzte Prüfkategorien. Fachfreigabe erforderlich.'];
    $unread=in_array(null,$inventory,true);
    $matches=array_sum(array_filter($inventory,'is_int'));
    $checks['references']=['title'=>'Absolute Testdomain-Verweise','state'=>$unread?'blocked':($matches?'review':'ok'),'detail'=>$unread?'Mindestens eine Zählung nicht verfügbar.':'Getrennte Zählungen: '.$inventory['posts'].' Inhalte, '.$inventory['meta'].' Metafelder, '.$inventory['options'].' Optionen (ohne Transients). Treffer können erforderlich sein; keine automatische Ersetzung.'];
    $groups=['Technische Prüfungen'=>$checks,'Modulrouten'=>$platform['routes'],'Sicherheitskonfiguration'=>$platform['security'],'Automatisierungen'=>$platform['cron'],'Inhalte und Module'=>$platform['checks'],'Manuelle Abnahme (immer offen)'=>abhrc_manual_checks()];
    return ['groups'=>$groups,'counts'=>abhrc_counts($groups),'inventory'=>$inventory,'content'=>$content['summary'],'host'=>$platform['migration']['current_host']];
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Go-Live Readiness','Go-Live Readiness','manage_options','abhrc-cockpit','abhrc_admin');},32);
function abhrc_admin(){
    if(!current_user_can('manage_options'))return;
    $d=abhrc_data();$c=$d['counts'];
    echo '<div class="wrap"><h1>ABH Go-Live Readiness</h1><p>Version '.esc_html(ABHSP_VERSION).' · Umgebung '.esc_html($d['host']).'</p><h2>Produktionsfreigabe nicht erteilt</h2><p><strong>'.(int)$c['ok'].' formal OK · '.(int)$c['review'].' zu prüfen · '.(int)$c['blocked'].' blockierend</strong></p><p>Diese Momentaufnahme erteilt keine automatische Freigabe und schreibt keine Daten. Manuelle Nachweise werden außerhalb dieses Cockpits dokumentiert.</p>'.abhr_nav();
    foreach($d['groups'] as $title=>$rows)echo abhr_render_checks($title,$rows);
    echo '<p>Die Verweiszählung umfasst aktuelle Inhalte, Metafelder und nicht-transiente Optionen der aktuellen Website. Medien-Dateiinhalte, weitere Datenbanktabellen, Multisite und externe Systeme sind nicht erfasst. Browser-lokale Daten müssen vor dem Domainwechsel separat exportiert werden.</p></div>';
}

<?php
/** Beta 2: administrator-only, read-only editorial worklist. */
defined('ABSPATH') || exit;
const ABHD_LIMIT=500;
function abhd_url($args=[]){return add_query_arg(array_merge(['page'=>'abhd-cockpit'],$args),admin_url('admin.php'));}
function abhd_types(){
    return [
        'abh_vehicle'=>['Fahrzeuge','edit.php?post_type=abh_vehicle'],
        'abh_manufacturer'=>['Aufbauhersteller','edit.php?post_type=abh_manufacturer'],
        'abh_systempartner'=>['Systempartner','edit.php?post_type=abh_systempartner'],
        'abh_systemproduct'=>['Systemprodukte','edit.php?post_type=abh_systemproduct'],
        'abh_training_event'=>['Profitraining','admin.php?page=abhpt-cockpit'],
        'abh_training_lesson'=>['Lernmodule','edit.php?post_type=abh_training_lesson'],
        'abh_update'=>['Nachrichten','edit.php?post_type=abh_update&page=abhnc-center'],
        'abhsa_faq'=>['NUTZI FAQ','admin.php?page=abhkv-cockpit'],
        'abhn_document'=>['Wissensdokumente','admin.php?page=abhk-cockpit'],
    ];
}
function abhd_present($v){
    if(is_array($v)){foreach($v as $item)if(abhd_present($item))return true;return false;}
    return is_scalar($v)&&!in_array(strtolower(trim((string)$v)),['','0','-','—','unbekannt','nicht angegeben','n/a','tbd','todo'],true);
}
function abhd_missing($data,$labels){$out=[];foreach($labels as $key=>$label)if(!abhd_present($data[$key]??null))$out[]=$label;return $out;}
function abhd_vehicle_fields($id){
    $out=[];foreach(['vehicle_type','body_type','base_vehicle','application'] as $k)$out[$k]=get_post_meta($id,'_abhsp_'.$k,true);
    $schema=abhsp_attr_schema();foreach(['nutzlast','zulaessiges_gesamtgewicht'] as $k)$out[$k]=isset($schema[$k])?abhsp_attr_get($id,$k):'';
    return $out;
}
function abhd_vehicle_issues($values){
    $out=abhd_missing($values,['vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','base_vehicle'=>'Basisfahrzeug','application'=>'Einsatzbereich','nutzlast'=>'Nutzlast','zulaessiges_gesamtgewicht'=>'Gesamtgewicht']);
    // Compare only plain numeric same-unit entries; never interpret free-form weight strings.
    $payload=$values['nutzlast']??null;$gross=$values['zulaessiges_gesamtgewicht']??null;
    if(is_scalar($payload)&&is_scalar($gross)&&preg_match('/^\d+(?:\.\d+)?$/D',(string)$payload)&&preg_match('/^\d+(?:\.\d+)?$/D',(string)$gross)&&(float)$payload>=(float)$gross&&(float)$gross>0)$out[]='Nutzlast und Gesamtgewicht: Einheiten und Plausibilität prüfen';
    return $out;
}
function abhd_source_is_test($url){return is_string($url)&&strtolower((string)wp_parse_url($url,PHP_URL_HOST))===ABHR_TEST_HOST;}
function abhd_priority($status,$issues,$validation=false){
    if($status==='publish'&&$issues)return 'high';
    if($issues||$status!=='publish'||$validation)return 'review';
    return 'formal';
}
function abhd_row($p,$issues,$validation=false,$target=''){
    if($p->post_password!=='')$issues[]='Passwortgeschützt – öffentliche Nutzbarkeit separat klären';
    $issues=array_values(array_unique($issues));
    return ['id'=>(int)$p->ID,'type'=>$p->post_type,'title'=>wp_strip_all_tags($p->post_title),'status'=>$p->post_status,'priority'=>abhd_priority($p->post_status,$issues,$validation),'issues'=>$issues,'target'=>$target?:get_edit_post_link($p->ID,'raw')];
}
function abhd_data(){
    if(!current_user_can('manage_options'))return [];
    $types=abhd_types();$rows=[];$summary=[];$limited=[];$audit=abhk_audit();$today=current_time('Y-m-d');$next=0;$past=0;$publicProducts=0;$publicPartners=0;
    $worlds=array_keys(abhsc_worlds());
    foreach($types as $type=>$info){
        $counts=abhin_post_counts($type);$summary[$type]=['label'=>$info[0],'publish'=>$counts['publish'],'draft'=>$counts['draft'],'pending'=>$counts['pending'],'checked'=>0,'high'=>0,'review'=>0,'formal'=>0];
        if(!post_type_exists($type)){$limited[]=$type;continue;}
        if(in_array($type,['abhsa_faq','abhn_document'],true))continue;
        $posts=get_posts(['post_type'=>$type,'post_status'=>['publish','draft','pending','private','future'],'numberposts'=>ABHD_LIMIT+1,'orderby'=>'ID','order'=>'ASC','suppress_filters'=>true]);
        if(count($posts)>ABHD_LIMIT)$limited[]=$type;
        foreach(array_slice($posts,0,ABHD_LIMIT) as $p){
            $id=$p->ID;$issues=[];$manual=false;
            if(!abhd_present($p->post_title))$issues[]='Titel fehlt';
            switch($type){
                case 'abh_vehicle':
                    $issues=array_merge($issues,abhd_vehicle_issues(abhd_vehicle_fields($id)));
                    if(!has_post_thumbnail($id))$issues[]='Hauptbild fehlt';
                    break;
                case 'abh_manufacturer':
                    // A legacy manufacturer is not evidence of a current paying system partnership.
                    $manual=true;$issues[]='Systempartnerrolle und Zuordnung separat bestätigen';
                    break;
                case 'abh_systempartner':
                    $issues=array_merge($issues,abhd_missing(['website'=>abhsc_meta($id,'website'),'location'=>abhsc_meta($id,'location'),'competencies'=>abhsc_meta($id,'competencies')],['website'=>'Website','location'=>'Standort','competencies'=>'Kompetenzen']));
                    if(abhsc_meta($id,'website')&&!abhk_source_url(abhsc_meta($id,'website')))$issues[]='Website-Link prüfen';
                    if(abhsc_public_partner($id))$publicPartners++;
                    $manual=true;break;
                case 'abh_systemproduct':
                    $issues=array_merge($issues,abhi_product_quality($p));
                    if(!abhsc_public_partner(abhsc_meta($id,'partner')))$issues[]='Veröffentlichter Systempartner fehlt';
                    $terms=wp_get_object_terms($id,'abh_systemworld',['fields'=>'slugs']);
                    if(is_wp_error($terms)||!array_intersect($worlds,(array)$terms))$issues[]='Gültige Produktwelt fehlt';
                    elseif(abhsc_public_product($id))$publicProducts++;
                    foreach(['document','source'] as $k){$url=abhsc_meta($id,$k);if($url&&!abhk_source_url($url))$issues[]='Dokumentationslink prüfen';if(abhd_source_is_test($url))$issues[]='Testdomain in Produktquelle';}
                    if(abhsc_meta($id,'compatibility')&&(!abhk_source_url(abhsc_meta($id,'source'))||!abhd_present(abhsc_meta($id,'source_date'))))$issues[]='Fahrzeugzuordnung ohne vollständigen Beleg';
                    $manual=true;break;
                case 'abh_training_event':
                    $d=abhpt_data($id);
                    if(!$d['valid'])$issues[]='Gültiges Veranstaltungsdatum fehlt';
                    if(!abhd_present($d['venue']))$issues[]='Veranstaltungsort fehlt';
                    if($d['past']){if(!abhd_present($d['retrospective']))$issues[]='Jahresrückblick fehlt';if(!abhd_present($d['gallery'])&&!has_post_thumbnail($id))$issues[]='Freigegebene Veranstaltungsbilder ergänzen';}
                    elseif($d['valid']){if(!abhd_present($d['programme']))$issues[]='Programm fehlt';if(!$d['can_register'])$issues[]='Anmeldung noch nicht geöffnet – Termin und Freigabe prüfen';}
                    if(abhpt_public($p)){if($d['past'])$past++;else $next++;}
                    break;
                case 'abh_training_lesson':
                    if(!abhd_present(wp_strip_all_tags($p->post_content)))$issues[]='Lerninhalt fehlt';
                    if(!isset(abhpta_topics()[abhpta_meta($id,'topic')]))$issues[]='Themenwelt fehlt';
                    if(count(abhpta_questions(abhpta_meta($id,'quiz')))<2)$issues[]='Mindestens zwei gültige Quizfragen erforderlich';
                    if(!abhd_present(abhpta_meta($id,'task')))$issues[]='Praxisaufgabe fehlt';
                    $manual=true;break;
                case 'abh_update':
                    if(!abhd_present(wp_strip_all_tags($p->post_content)))$issues[]='Redaktioneller Beitrag fehlt';
                    if(get_post_meta($id,'_abhnc_hash',true)&&!abhk_source_url(get_post_meta($id,'_abhnc_source_url',true)))$issues[]='Originalquelle des Imports fehlt';
                    $manual=true;break;
            }
            $rows[]=abhd_row($p,$issues,$manual);
        }
    }
    if($audit['limited'])$limited[]='Wissensdatenbank';
    foreach($audit['rows'] as $r){
        $p=get_post($r['id']);if(!$p||!isset($types[$p->post_type]))continue;
        $issues=$r['flags'];$manual=true;
        if(abhd_source_is_test($r['source_url']))$issues[]='Testdomain in Quellenverweis – Migration prüfen';
        if($r['type']==='faq'){
            $a=abhkv_assess($r,home_url('/'));$issues=array_merge($issues,$a['reasons']);
            $state=abhkv_state($p,$today);if($state!=='accepted')$issues[]='Fachprüfung: '.(['open'=>'offen','stale'=>'erneut erforderlich','revise'=>'Überarbeitung erforderlich'][$state]??'prüfen');
            $manual=$state!=='accepted';
        }else $issues[]='Dokumentenfreigabe und Nutzungsrechte prüfen';
        $rows[]=abhd_row($p,$issues,$manual);
    }
    foreach($rows as $r){$summary[$r['type']]['checked']++;$summary[$r['type']][$r['priority']]++;}
    usort($rows,function($a,$b){$rank=['high'=>0,'review'=>1,'formal'=>2];return ($rank[$a['priority']]<=>$rank[$b['priority']])?:($a['id']<=>$b['id']);});
    $gates=[
        ['title'=>'Systempartnerprofile','count'=>$publicPartners,'action'=>'Bestehende Herstellerrolle und Teilnahme bestätigen, vollständige Profile redaktionell anlegen.','url'=>admin_url('edit.php?post_type=abh_systempartner')],
        ['title'=>'Systemprodukte mit Partner und Produktwelt','count'=>$publicProducts,'action'=>'Vorhandene Herstellerrecherche prüfen, Einzelentwürfe anlegen und dokumentierte Produktdaten ergänzen.','url'=>abhkv_url()],
        ['title'=>'Kommende Profitraining-Termine','count'=>$next,'action'=>'Tatsächlichen nächsten Termin, Ort, Programm und Anmeldeprozess abstimmen.','url'=>admin_url('admin.php?page=abhpt-cockpit')],
        ['title'=>'Vergangene Profitraining-Termine','count'=>$past,'action'=>'Jahresrückblicke, freigegebene Bilder und Unterlagen ergänzen.','url'=>admin_url('admin.php?page=abhpt-cockpit')],
    ];
    return ['rows'=>$rows,'summary'=>$summary,'limited'=>$limited,'gates'=>$gates,'knowledge'=>$audit['counts']];
}
function abhd_filter($rows,$type,$priority,$q){
    return array_values(array_filter($rows,function($r)use($type,$priority,$q){
        if($type&&$r['type']!==$type)return false;
        if($priority==='open'&&$r['priority']==='formal')return false;
        if(in_array($priority,['high','review','formal'],true)&&$r['priority']!==$priority)return false;
        return !$q||strpos(abhe_normalize($r['title'].' '.implode(' ',$r['issues'])),abhe_normalize($q))!==false;
    }));
}
function abhd_csv_cell($s){
    $s=(string)$s;
    // Spreadsheet formula injection protection; no raw HTML, secrets, source URLs or personal data.
    return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/',$s)?"'".$s:$s;
}
function abhd_filter_args(){
    $type=isset($_GET['type'])&&is_string($_GET['type'])?sanitize_key($_GET['type']):'';
    $priority=isset($_GET['priority'])&&is_string($_GET['priority'])?sanitize_key($_GET['priority']):'open';
    $q=isset($_GET['q'])&&is_string($_GET['q'])?wp_html_excerpt(sanitize_text_field(wp_unslash($_GET['q'])),100,''):'';
    return ['type'=>isset(abhd_types()[$type])?$type:'','priority'=>in_array($priority,['open','all','high','review','formal'],true)?$priority:'open','q'=>$q];
}
add_action('admin_post_abhd_export','abhd_export');
function abhd_export(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.','',['response'=>403]);
    check_admin_referer('abhd_export');$a=abhd_filter_args();$d=abhd_data();$rows=abhd_filter($d['rows'],$a['type'],$a['priority'],$a['q']);
    nocache_headers();header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="abh-content-readiness.csv"');
    $f=fopen('php://output','w');echo "\xEF\xBB\xBF";
    fputcsv($f,['ID','Bereich','Titel','WP-Status','Priorität','Prüfhinweise'],';','"','');
    foreach($rows as $r)fputcsv($f,array_map('abhd_csv_cell',[$r['id'],abhd_types()[$r['type']][0],$r['title'],$r['status'],$r['priority'],implode(' | ',$r['issues'])]),';','"','');
    fclose($f);exit;
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Content & Data Readiness','Content & Data Readiness','manage_options','abhd-cockpit','abhd_admin');},30);
function abhd_admin(){
    if(!current_user_can('manage_options'))return;
    $d=abhd_data();$a=abhd_filter_args();$rows=abhd_filter($d['rows'],$a['type'],$a['priority'],$a['q']);$types=abhd_types();
    $pages=max(1,(int)ceil(count($rows)/40));$page=min($pages,max(1,isset($_GET['paged'])&&is_string($_GET['paged'])?absint($_GET['paged']):1));
    $labels=['high'=>'Veröffentlicht – prüfen','review'=>'Redaktionell offen','formal'=>'Keine erkannten Lücken'];
    echo '<div class="wrap"><h1>ABH Content &amp; Data Readiness</h1><p>Redaktionelle Arbeitsliste · '.esc_html(ABHSP_VERSION).' · Kein automatisches Veröffentlichen, keine Kompatibilitäts- oder Fachfreigabe. Die Prüfung kontrolliert vorhandene Angaben, nicht deren Richtigkeit.</p><p><a class="button" href="'.esc_url(abhr_url()).'">Platform Readiness</a></p>';
    if($d['limited'])echo '<div class="notice notice-warning inline"><p>Unvollständige Prüfung: '.esc_html(implode(', ',$d['limited'])).'. Maximal '.ABHD_LIMIT.' pro Katalogtyp / '.ABHK_LIMIT.' Wissenseinträge; keine Vollständigkeitszusage.</p></div>';
    echo '<h2>Inhaltliche Prioritäten</h2><table class="widefat striped"><thead><tr><th>Aufgabe</th><th>Geprüfter sichtbarer Bestand</th><th>Nächster Schritt</th></tr></thead><tbody>';
    foreach($d['gates'] as $g)echo '<tr><th>'.esc_html($g['title']).'</th><td>'.(int)$g['count'].'</td><td>'.esc_html($g['action']).' <a href="'.esc_url($g['url']).'">Bearbeiten</a></td></tr>';
    echo '</tbody></table><h2>Bestand nach Bereich</h2><p>WP-Status zählt auch geschützte oder unvollständige Inhalte; geprüfte Einträge umfassen zusätzlich private und geplante Katalogentwürfe. Fachliche Einzelfreigabe bleibt erforderlich.</p><table class="widefat striped"><thead><tr><th>Bereich</th><th>Publiziert</th><th>Entwurf / Ausstehend</th><th>Geprüft</th><th>Veröffentlicht – prüfen</th><th>Offen</th><th>Formal</th></tr></thead><tbody>';
    foreach($d['summary'] as $type=>$s)echo '<tr><th><a href="'.esc_url(abhd_url(['type'=>$type,'priority'=>'all'])).'">'.esc_html($s['label']).'</a> · <a href="'.esc_url(admin_url($types[$type][1])).'">Verwalten</a></th><td>'.(int)$s['publish'].'</td><td>'.(int)$s['draft'].' / '.(int)$s['pending'].'</td><td>'.(int)$s['checked'].'</td><td>'.(int)$s['high'].'</td><td>'.(int)$s['review'].'</td><td>'.(int)$s['formal'].'</td></tr>';
    echo '</tbody></table><h2>Konkrete Bearbeitungsaufgaben</h2><form method="get"><input type="hidden" name="page" value="abhd-cockpit"><label>Bereich <select name="type"><option value="">Alle</option>';
    foreach($types as $key=>$v)echo '<option value="'.esc_attr($key).'" '.selected($a['type'],$key,false).'>'.esc_html($v[0]).'</option>';
    echo '</select></label> <label>Status <select name="priority">';
    foreach(['open'=>'Alle offenen','all'=>'Alle geprüften']+$labels as $key=>$v)echo '<option value="'.esc_attr($key).'" '.selected($a['priority'],$key,false).'>'.esc_html($v).'</option>';
    echo '</select></label> <label>Suche <input type="search" name="q" value="'.esc_attr($a['q']).'"></label> <button class="button">Filtern</button></form>';
    $export=wp_nonce_url(add_query_arg(array_merge(['action'=>'abhd_export'],$a),admin_url('admin-post.php')),'abhd_export');
    echo '<p>'.count($rows).' Aufgaben/Datensätze · Seite '.$page.' von '.$pages.' · <a class="button" href="'.esc_url($export).'">Gefilterte Liste als CSV</a></p><table class="widefat striped"><thead><tr><th>Datensatz</th><th>Status</th><th>Prüfhinweise</th><th>Bearbeitung</th></tr></thead><tbody>';
    foreach(array_slice($rows,($page-1)*40,40) as $r){
        echo '<tr><th>'.esc_html($r['title']?:'(Ohne Titel)').'<br><small>'.esc_html($types[$r['type']][0]).' · #'.(int)$r['id'].'</small></th><td>'.esc_html($labels[$r['priority']]).'<br>'.esc_html($r['status']).'</td><td>'.esc_html(implode(' · ',$r['issues'])?:($r['priority']==='review'?'Fachliche/redaktionelle Sichtprüfung':'Keine formalen Hinweise')).'</td><td>';
        if($r['target'])echo '<a href="'.esc_url($r['target']).'">Datensatz bearbeiten</a>';
        if($r['type']==='abhsa_faq')echo '<br><a href="'.esc_url(abhkv_url()).'">Fachprüfung</a>';
        echo '</td></tr>';
    }
    if(!$rows)echo '<tr><td colspan="4">Keine Einträge für diese Auswahl.</td></tr>';
    echo '</tbody></table><p>';if($page>1)echo '<a class="button" href="'.esc_url(abhd_url($a+['paged'=>$page-1])).'">Zurück</a> ';if($page<$pages)echo '<a class="button" href="'.esc_url(abhd_url($a+['paged'=>$page+1])).'">Weiter</a>';
    echo '</p><h2>Vorhandene Produktrecherche</h2><p>Die folgenden Kandidaten stammen aus der bestehenden Quellenrecherche. Keine bestätigte ABH-Partnerschaft oder technische Kompatibilität. Originale, konkrete Daten, Rechte und Produktwelt vor Freigabe prüfen.</p><ul>';
    foreach(abhkv_products() as $v)echo '<li>'.esc_html($v[0].' – '.$v[1]).' · <a href="'.esc_url($v[3]).'" target="_blank" rel="noopener noreferrer">Herstellerquelle öffnen</a></li>';
    echo '</ul><p><a class="button" href="'.esc_url(abhkv_url()).'">Einzelne Rechercheentwürfe im Validierungscockpit anlegen</a></p></div>';
}

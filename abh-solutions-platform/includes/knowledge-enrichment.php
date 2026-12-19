<?php
/** Source research and manual editorial enrichment; never imports or publishes automatically. */
defined('ABSPATH') || exit;
function abhke_url($args=[]){return add_query_arg(array_merge(['page'=>'abhke-cockpit'],$args),admin_url('admin.php'));}
function abhke_references(){
    return [
        'dimensions'=>['StVZO § 32 – Abmessungen','https://www.gesetze-im-internet.de/stvzo_2012/__32.html'],
        'weights'=>['StVZO § 34 – Achslast und Gesamtgewicht','https://www.gesetze-im-internet.de/stvzo_2012/__34.html'],
        'approval'=>['StVZO § 19 – Betriebserlaubnis','https://www.gesetze-im-internet.de/stvzo_2012/__19.html'],
        'load'=>['StVO § 22 – Ladung','https://www.gesetze-im-internet.de/stvo_2013/__22.html'],
        'licence'=>['FeV § 6 – Fahrerlaubnisklassen','https://www.gesetze-im-internet.de/fev_2010/__6.html'],
        'man'=>['MAN TGE – Body Builder Management','https://www.man.eu/bodybuilder/de/aufbauhersteller/transporter.html'],
        'mercedes'=>['Mercedes-Benz Vans – Aufbauherstellerportal','https://bb-portal.mercedes-benz-vans.com/de/GLOBAL'],
    ];
}
function abhke_candidates($row,$modules){
    $t=abhk_normalize($row['title']);$refs=abhke_references();$out=[];
    $patterns=['events'=>'profitraining|training|schulung','finder'=>'fahrzeugfinder|fahrzeugstatus|reserviert|lieferbar|wunschfahrzeug|besichtig','wizard'=>'aufbauberatung|nutzlast|transportgut|ladegut|hallentor|tiefgarage|rampe|aufbauvarianten|ladebordwand|werkstatt|paletten|ku(e|h)l','systems'=>'systempartner|regal|aufbauhersteller|hersteller|innenausbau','nutzi'=>'nutzi|assist|fachfrage','news'=>'messe|neuigkeit|meldung|neuheit'];
    foreach($patterns as $key=>$pattern)if(preg_match('/'.$pattern.'/',$t)&&isset($modules[$key])&&abhk_source_url($modules[$key][3]))$out[]=[$modules[$key][1],$modules[$key][3]];
    $rules=['dimensions'=>'abmessung|masse|hallentor|tiefgarage|breite|hoehe','weights'=>'nutzlast|achslast|gesamtgewicht','approval'=>'umbau|zulassung|betriebserlaubnis|sonderaufbau','load'=>'ladung|ladungssicherung|paletten','licence'=>'fuehrerschein|fahrerlaubnis','man'=>'\bman tge\b','mercedes'=>'sprinter|mercedes'];
    foreach($rules as $key=>$pattern)if(preg_match('/'.$pattern.'/',$t))$out[]=$refs[$key];
    return array_slice($out,0,4);
}
function abhke_drafts(){
    return [
        'dimensions'=>['Wie prüfe ich Außenmaße vor der Angebotsfreigabe?','Lassen Sie die Maße des fertig aufgebauten Fahrzeugs einschließlich Anbauteilen bestätigen. Vergleichen Sie die tatsächlichen Einsatzbedingungen (Zufahrt, Tore, Rangierfläche) und die einschlägigen Vorschriften. Halten Sie offene Maße schriftlich fest, statt eine Eignung zu versprechen.','Abmessung'],
        'weights'=>['Welche Unterlagen benötige ich zur Prüfung von Achslasten nach dem Ausbau?','Bitten Sie den Fachpartner um die Daten der konkreten Fahrzeugvariante, die Gewichtsverteilung nach Ausbau und die vorgesehene Beladung. Lassen Sie die zulässigen Werte und die tatsächliche Lastverteilung fachlich abgleichen; pauschale Nutzlastangaben ersetzen diese Prüfung nicht.','Gewicht'],
        'approval'=>['Wie kläre ich die Auswirkungen eines Umbaus auf die Betriebserlaubnis?','Dokumentieren Sie die geplanten Änderungen und fragen Sie Aufbauhersteller sowie zuständige Prüfstelle nach den erforderlichen Nachweisen. Die Beurteilung hängt vom konkreten Umbau ab. Geben Sie dem Kunden erst nach bestätigter Klärung eine verbindliche Auskunft.','Zulassung'],
        'load'=>['Wie bereite ich die Prüfung der Ladungssicherung für einen neuen Aufbau vor?','Erfassen Sie Ladung, Transportbehälter, Gewichte, Abmessungen und Arbeitsabläufe. Fragen Sie nach den dokumentierten Eigenschaften von Zurrpunkten und Sicherungssystemen. Eine allgemeine Produktbeschreibung ist kein Nachweis für eine bestimmte Belastung oder einen konkreten Einsatz.','Ladung'],
        'licence'=>['Wie kläre ich die benötigte Fahrerlaubnis für Fahrzeug und Anhänger?','Ermitteln Sie die konkreten Fahrzeugdaten, die geplante Anhängerkombination und die Fahrerlaubnis der vorgesehenen Fahrer. Lassen Sie die passende Klasse anhand der aktuellen Fahrerlaubnis-Verordnung und gegebenenfalls durch eine zuständige Stelle prüfen, bevor Sie eine Lösung zusagen.','Fahrerlaubnis'],
        'man'=>['Wo beginne ich die technische Prüfung eines geplanten MAN TGE Umbaus?','Nutzen Sie das MAN Body Builder Management als Einstieg für die Recherche. Stellen Sie Fahrzeugvariante, Modellstand und geplante Änderungen zusammen und lassen Sie die passenden Aufbaurichtlinien und erforderlichen Nachweise vom Fachpartner bestätigen. Der Portalverweis allein belegt keine Kompatibilität.','Aufbaurichtlinien'],
        'mercedes'=>['Wo recherchiere ich die Aufbaurichtlinien für einen Mercedes-Benz Transporter?','Beginnen Sie im offiziellen Aufbauherstellerportal. Prüfen Sie mit dem Fachpartner Modell, Baujahr und genaue Fahrzeugkonfiguration sowie die aktuell einschlägige Richtlinienfassung. Halten Sie dokumentierte Freigaben fest; Produkt- und Portalverweise ersetzen keine konkrete technische Prüfung.','Aufbaurichtlinien'],
    ];
}
function abhke_pairs($rows){
    $out=[];foreach($rows as $id=>$row){
        if($row['type']!=='document'||$row['status']!=='draft'||!$row['source_url'])continue;
        foreach($row['exact'] as $peer){$other=$rows[$peer]??null;
            if(!$other||$other['type']!=='document'||$other['status']!=='draft'||$other['source_url']!==$row['source_url']||abhk_normalize($other['title'])!==abhk_normalize($row['title']))continue;
            if(count($row['blocking'])<=count($other['blocking']))continue;
            $out[]=[$id,$peer];
        }
    }return $out;
}
function abhke_scenarios(){
    $out=[];
    $checks=[
        ['Quellengestützte FAQ','ABH-Wissen: Wie ist ein Verkaufsgespräch im Sales Wizard aufgebaut?','abhk_nutzi_answer','knowledge'],
        ['Nicht belegte Fachfrage','ABH-Wissen: Zzxqv unbekanntes Prüfmerkmal','abhk_nutzi_answer','unknown'],
        ['Fahrzeugrecherche','ABH-Suche: VW Caddy','abhe_nutzi_answer','search'],
        ['Systemrecherche','ABH-Suche: Fahrzeugeinrichtung','abhe_nutzi_answer','search'],
    ];
    foreach($checks as $c){
        $r=$c[2]==='abhk_nutzi_answer'?abhk_nutzi_answer($c[1]):abhe_nutzi_answer($c[1]);
        $answer=is_array($r)?($r['answer']??''):'';
        $safe=is_array($r)&&is_string($answer)&&$answer!==''&&!empty($r['direct']);
        if($c[3]==='knowledge')$pass=$safe&&!empty($r['sources'])&&strpos($answer,'Dokumentationsstand:')!==false;
        elseif($c[3]==='unknown')$pass=$safe&&empty($r['sources'])&&strpos($answer,'Kein ausreichend passender')!==false;
        else $pass=$safe&&count($r['links']??[])>1&&strpos($answer,'Veröffentlichte ABH-Suchergebnisse:')!==false&&strpos($answer,'keine Eignungs- oder Kompatibilitätsbestätigung')!==false;
        $out[]=['label'=>$c[0],'question'=>$c[1],'pass'=>$pass,'answer'=>$answer,'links'=>is_array($r)?($r['links']??[]):[],'sources'=>is_array($r)?($r['sources']??[]):[]];
    }return $out;
}
function abhke_post($key){return isset($_POST[$key])&&is_string($_POST[$key])?sanitize_text_field(wp_unslash($_POST[$key])):'';}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Knowledge Enrichment','Knowledge Enrichment','manage_options','abhke-cockpit','abhke_admin');},31);
add_action('admin_post_abhke_draft',function(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.','',['response'=>403]);
    check_admin_referer('abhke_draft');$key=abhke_post('key');$drafts=abhke_drafts();$refs=abhke_references();$msg='blocked';
    if(abhke_post('confirm')==='1'&&isset($drafts[$key],$refs[$key])){
        $type=get_post_type_object('abhsa_faq');$audit=abhk_audit();$d=$drafts[$key];$exists=false;
        foreach($audit['rows'] as $r)if($r['type']==='faq'&&abhk_normalize($r['title'])===abhk_normalize($d[0])){$exists=true;break;}
        if($type&&current_user_can($type->cap->create_posts)&&!$audit['limited']&&!$exists){
            // Deliberately do not mark a documentation date: a human still has to verify relevance and rights.
            $id=wp_insert_post(['post_type'=>'abhsa_faq','post_status'=>'draft','post_title'=>$d[0],'post_content'=>$d[1],'meta_input'=>['_abhn_category'=>$d[2],'_abhn_source_label'=>$refs[$key][0],'_abhn_source_url'=>$refs[$key][1],'_abhn_keywords'=>$d[2]]],true);
            if(!is_wp_error($id)&&$id)$msg='created';
        }
    }
    wp_safe_redirect(abhke_url(['msg'=>$msg]));exit;
});
function abhke_admin(){
    if(!current_user_can('manage_options'))return;
    $d=abhk_audit();$rows=$d['rows'];$modules=abhcp_modules();$refs=abhke_references();
    $state=isset($_GET['state'])&&is_string($_GET['state'])?sanitize_key($_GET['state']):'missing';
    $page=isset($_GET['paged'])&&is_string($_GET['paged'])?max(1,absint($_GET['paged'])):1;
    $filtered=array_values(array_filter($rows,function($r)use($state){return $state==='ready'?$r['ready']:(!$r['source_label']||!$r['source_url']);}));
    usort($filtered,function($a,$b){return ($b['status']==='publish')<=>($a['status']==='publish')?:$a['id']<=>$b['id'];});
    $pages=max(1,(int)ceil(count($filtered)/20));$page=min($page,$pages);
    echo '<div class="wrap"><h1>ABH Knowledge Enrichment</h1><p>Quellenrecherche und fachliche Einzelprüfung. Vorschläge sind keine Belege für bestehende Antworten, keine Freigabe und keine Crawler-Erlaubnis.</p><p><a class="button" href="'.esc_url(abhk_url()).'">Knowledge Cockpit</a></p>';
    if(isset($_GET['msg']))echo '<p class="notice notice-info">'.(($_GET['msg']==='created')?'Neuer Entwurf angelegt; Quellenstand und Inhalt noch prüfen.':'Kein Entwurf angelegt; Bestand und Berechtigungen prüfen.').'</p>';
    if($d['limited'])echo '<p class="notice notice-warning">Teilbestand; Entwurfsanlage deaktiviert.</p>';
    echo '<h2>Redaktionelle Prioritäten</h2><table class="widefat striped"><thead><tr><th>Thema</th><th>Formal belegt veröffentlicht</th><th>Zur Prüfung</th><th>Suchlücken im Monat</th></tr></thead><tbody>';
    foreach($d['topics'] as $key=>$t)echo '<tr><td>'.esc_html($t['label']).'</td><td>'.(int)$t['publish'].'</td><td>'.(int)$t['review'].'</td><td>'.(int)($d['gaps'][$key]??0).'</td></tr>';
    echo '</tbody></table><h2>Quellen- und Fachprüfung</h2><p><a class="button" href="'.esc_url(abhke_url(['state'=>'missing'])).'">Fehlende Quellen ('.(int)$d['counts']['missing_source'].')</a> <a class="button" href="'.esc_url(abhke_url(['state'=>'ready'])).'">Fachlich zu prüfen ('.(int)$d['counts']['ready'].')</a></p><p>'.count($filtered).' Einträge · Seite '.$page.' von '.$pages.'</p>';
    foreach(array_slice($filtered,($page-1)*20,20) as $r){
        echo '<details style="background:white;padding:12px;border:1px solid #c3c4c7;margin:8px 0"><summary><strong>'.esc_html($r['title']).'</strong> · '.esc_html($r['status']).'</summary><p>'.esc_html($r['body']).'</p><p>Prüfhinweise: '.esc_html(implode(' · ',$r['flags'])?:'Inhalt und Quelle fachlich abgleichen').'</p>';
        if($r['source_url'])echo '<p>Vorhandene Quelle: <a href="'.esc_url($r['source_url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($r['source_label']?:$r['source_url']).'</a></p>';
        $c=abhke_candidates($r,$modules);echo '<p>Rechercheansätze: ';foreach($c as $v)echo '<a href="'.esc_url($v[1]).'" target="_blank" rel="noopener noreferrer">'.esc_html($v[0]).'</a> · ';if(!$c)echo 'ABH-Redaktion oder zuständigen Fachpartner kontaktieren.';echo '</p><p>Bei Terminen, Preisen, Verfügbarkeiten und Kompatibilität nur konkret bestätigte Angaben übernehmen.</p><a class="button" href="'.esc_url(get_edit_post_link($r['id'],'raw')).'">Eintrag manuell prüfen und bearbeiten</a></details>';
    }
    echo '<p>';if($page>1)echo '<a class="button" href="'.esc_url(abhke_url(['state'=>$state,'paged'=>$page-1])).'">Zurück</a> ';if($page<$pages)echo '<a class="button" href="'.esc_url(abhke_url(['state'=>$state,'paged'=>$page+1])).'">Weiter</a>';echo '</p>';
    echo '<h2>Dokument-Dublettenkandidaten</h2><p>Die Variante mit weniger formalen Blockern ist ein Prüfungsvorschlag, kein Nachweis identischer Inhalte. Nichts wird automatisch gelöscht.</p>';
    foreach(abhke_pairs($rows) as $pair)echo '<p><a href="'.esc_url(get_edit_post_link($pair[0],'raw')).'">'.esc_html($rows[$pair[0]]['title']).' (#'.(int)$pair[0].', mehr Blocker)</a> → <a href="'.esc_url(get_edit_post_link($pair[1],'raw')).'">Prüfkandidat #'.(int)$pair[1].'</a></p>';
    echo '<h2>Recherchebibliothek und neue FAQ-Entwürfe</h2><p>Offizielle Einstiege, keine automatische Übernahme von Herstellerdokumenten. Rechte, technische Gültigkeit und Aktualität separat bestätigen.</p>';
    foreach(abhke_drafts() as $key=>$draft){
        echo '<details style="background:white;padding:12px;border:1px solid #c3c4c7;margin:8px 0"><summary>'.esc_html($draft[0]).'</summary><p>'.esc_html($draft[1]).'</p><p><a href="'.esc_url($refs[$key][1]).'" target="_blank" rel="noopener noreferrer">'.esc_html($refs[$key][0]).'</a></p>';
        if(!$d['limited']){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('abhke_draft');echo '<input type="hidden" name="action" value="abhke_draft"><input type="hidden" name="key" value="'.esc_attr($key).'"><label><input type="checkbox" name="confirm" value="1" required> Als ungeprüften redaktionellen Entwurf anlegen</label> <button class="button">Entwurf anlegen</button></form>';}echo '</details>';
    }
    echo '<h2>NUTZI-Szenarientest</h2><p>Lokale Antwortpfade, keine KI-Anfrage, keine Telemetrie. Prüft Ausgabeform und Quellen, nicht die fachliche Richtigkeit.</p><p><a class="button" href="'.esc_url(abhke_url(['scenarios'=>1])).'">Szenarien prüfen</a></p>';
    if(isset($_GET['scenarios'])&&$_GET['scenarios']==='1')foreach(abhke_scenarios() as $s)echo '<details><summary>'.esc_html(($s['pass']?'BESTANDEN':'PRÜFEN').' · '.$s['label']).'</summary><p>'.esc_html($s['question']).'</p><p>'.esc_html($s['answer']).'</p><p>Quellen: '.count($s['sources']).' · Links: '.count($s['links']).'</p></details>';
    echo '</div>';
}

<?php
/** ABH Intelligent Insights: public discovery, browser-local context and read-only admin diagnostics. */
defined('ABSPATH') || exit;

function abhin_daily_data($catalog,$event=null){
    $modules=[];foreach(abhcp_modules() as $key=>$m){$row=abhe_row('module',$m[1],$m[3],'',$key);if($row)$modules[$key]=$row;}
    $eventRow=null;if(is_array($event)){$eventRow=abhe_row('event',$event['title']??'',$event['link']??'',($event['date']??'').' · '.($event['register']??''));}
    return ['date'=>current_time('Y-m-d'),'modules'=>$modules,'news'=>array_values($catalog['news']??[]),'lessons'=>array_values($catalog['lessons']??[]),'event'=>$eventRow];
}
function abhin_render($catalog,$event=null){
    wp_enqueue_style('abh-insights',ABHSP_URL.'assets/intelligent-insights.css',[],ABHSP_VERSION);
    wp_enqueue_script('abh-insights',ABHSP_URL.'assets/intelligent-insights.js',['abhsp-guided-sales'],ABHSP_VERSION,true);
    $data=abhin_daily_data($catalog,$event);ob_start();?>
    <section class="abhcp-panel abhin" data-abhin data-daily="<?php echo esc_attr(wp_json_encode($data)); ?>">
      <div class="abhcp-heading"><div><h2>Ihr ABH-Tagesüberblick</h2><p><?php echo esc_html(wp_date('l, d. F Y')); ?> · Beratung, Branchenthemen und Weiterbildung.</p></div><a class="abhcp-secondary" href="#abh-ecosystem">Alle Bereiche durchsuchen</a></div>
      <p data-abhin-context class="abhin-context" role="status">Die Tagesübersicht verwendet die veröffentlichten ABH-Inhalte.</p>
      <div class="abhin-grid">
        <article><h3>Nächste Beratungsschritte</h3><div data-abhin-actions></div></article>
        <article><h3>Branchenradar</h3><p data-abhin-news-label></p><div data-abhin-news></div></article>
        <article><h3>Wissen &amp; Weiterbildung</h3><div data-abhin-learn></div><?php if($data['event']): ?><p class="abhin-event"><strong>Nächster Termin:</strong><br><a href="<?php echo esc_url($data['event']['url']); ?>"><?php echo esc_html($data['event']['title']); ?></a><br><small><?php echo esc_html($data['event']['detail']); ?></small></p><?php else: ?><p class="abhin-event">Kein kommender Profitraining-Termin veröffentlicht.</p><?php endif; ?></article>
      </div>
      <details class="abhin-details"><summary>Fahrzeug- und Systemlösungen zur Recherche</summary><div class="abhin-grid abhin-pairs"><article><h3>Fahrzeugkandidaten</h3><div data-abhin-vehicles></div></article><article><h3>Systemproduktkandidaten</h3><div data-abhin-products></div></article></div><p>Nur dokumentierte Übereinstimmungen bzw. Produktwelten. Keine technische Eignung, Verfügbarkeit oder Einbaufreigabe bestätigt.</p></details>
      <small>Beratungsdaten werden nur im Browser gelesen; keine Übertragung, keine zusätzliche Speicherung.</small>
      <noscript><p>Für die persönlichen Hinweise ist JavaScript erforderlich. <?php foreach($data['modules'] as $m): ?><a href="<?php echo esc_url($m['url']); ?>"><?php echo esc_html($m['title']); ?></a> <?php endforeach; ?></p></noscript>
    </section>
    <?php return ob_get_clean();
}
function abhin_missing_fields($row,$fields){$missing=[];foreach($fields as $key=>$label){$v=$row[$key]??null;if(!is_scalar($v)||trim((string)$v)===''||in_array(trim((string)$v),['0','-','unbekannt','Nicht angegeben'],true))$missing[]=$label;}return $missing;}
function abhin_source_health($sources,$now){
    $rows=[];foreach($sources as $s){if(!is_array($s))continue;$active=!empty($s['enabled'])&&!empty($s['rights']);$period=max(0,(int)($s['period']??0));$last=max(0,(int)($s['last']??0));$result=abhe_text($s['result']??'');
        $state=!$active?'inactive':(!$period?'manual':(!$last?'new':($now-$last>$period+7200?'overdue':'recent')));
        $rows[]=['label'=>abhe_text($s['label']??'Quelle'),'state'=>$state,'last'=>$last,'result'=>$result,'due'=>$active&&$period>0&&(!$last||$now-$last>=$period)];
    }return $rows;
}
function abhin_post_counts($type){$v=post_type_exists($type)?wp_count_posts($type):null;return ['publish'=>(int)($v->publish??0),'draft'=>(int)($v->draft??0),'pending'=>(int)($v->pending??0)];}
function abhin_admin_data(){
    $catalog=abhcp_catalog();$base=abhe_diagnostics($catalog);$quality=['vehicles'=>[],'products'=>[],'events'=>[]];$fields=['vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','base_vehicle'=>'Basisfahrzeug','nutzlast'=>'Nutzlast','zulaessiges_gesamtgewicht'=>'Gesamtgewicht','application'=>'Einsatzbereich'];
    foreach($catalog['comparison']??[] as $r){$missing=abhin_missing_fields($r,$fields);if($missing)$quality['vehicles'][]=['id'=>(int)$r['id'],'title'=>$r['title'],'missing'=>$missing];}
    foreach($catalog['products']??[] as $r){$p=abhsc_public_product($r['id']);if($p&&function_exists('abhi_product_quality')&&($missing=abhi_product_quality($p)))$quality['products'][]=['id'=>$p->ID,'title'=>$p->post_title,'missing'=>$missing];}
    if(post_type_exists('abh_training_event'))foreach(get_posts(['post_type'=>'abh_training_event','post_status'=>'publish','has_password'=>false,'numberposts'=>200]) as $p){$d=abhpt_data($p->ID);$missing=abhin_missing_fields($d,['venue'=>'Veranstaltungsort']);if(!$d['valid'])$missing[]='Gültiges Datum';if($d['past']&&trim($d['retrospective'])==='')$missing[]='Rückblick';if($missing)$quality['events'][]=['id'=>$p->ID,'title'=>$p->post_title,'missing'=>$missing];}
    $types=['abh_vehicle'=>'Fahrzeuge','abh_systemproduct'=>'Systemprodukte','abh_systempartner'=>'Systempartner','abh_update'=>'News','abh_training_event'=>'Veranstaltungen','abh_training_lesson'=>'Lernmodule','abhsa_faq'=>'NUTZI-Wissenseinträge','abhn_document'=>'NUTZI-Quellendokumente'];$counts=[];foreach($types as $type=>$label)$counts[$type]=['label'=>$label]+abhin_post_counts($type);
    $now=time();$sources=['news'=>abhin_source_health(function_exists('abhnc_sources')?abhnc_sources():[],$now),'knowledge'=>abhin_source_health(function_exists('abhn_web_sources')?abhn_web_sources():[],$now)];
    $checks=['Sales Wizard'=>shortcode_exists('abh_sales_wizard'),'Fahrzeugfinder'=>isset(abhcp_modules()['finder']),'Systempartner Center'=>isset(abhcp_modules()['systems']),'Sales Cockpit'=>shortcode_exists('abh_sales_cockpit')&&!!abhe_url(),'Plattformsuche'=>shortcode_exists('abh_ecosystem'),'NUTZI'=>function_exists('abhsa_local_answer'),'Digital Academy'=>function_exists('abhpta_render'),'Lerncoach'=>function_exists('abhptc_render'),'Profitraining'=>function_exists('abhpt_collect')&&!!abhcp_page_url('profitraining'),'News Center'=>function_exists('abhnc_public_news_catalog')&&!!abhcp_page_url('aktuelles')];
    return ['base'=>$base,'quality'=>$quality,'counts'=>$counts,'sources'=>$sources,'checks'=>$checks,'cron'=>['News'=>defined('ABHNC_CRON')?wp_next_scheduled(ABHNC_CRON):false,'Wissenscrawler'=>wp_next_scheduled('abhn_web_tick')],'at'=>$now];
}
function abhin_admin_panel(){
    if(!current_user_can('manage_options'))return '';
    $d=abhin_admin_data();$states=['inactive'=>'Nicht freigegeben/aktiv','manual'=>'Manuell','new'=>'Noch nicht gelaufen','overdue'=>'Überfällig','recent'=>'Im Zeitfenster'];ob_start();
    echo '<hr><h2>Intelligent Insights – Redaktion und Systemstatus</h2><p>Momentaufnahme beim Aufruf; keine automatischen technischen Prüfungen, keine externen Abrufe und keine Änderungen. Letzter Importversuch ist kein Erfolgsgarant.</p><h3>Redaktioneller Bestand</h3><table class="widefat striped"><thead><tr><th>Bereich</th><th>Veröffentlicht (WP-Status)</th><th>Entwürfe</th><th>Ausstehend</th></tr></thead><tbody>';
    foreach($d['counts'] as $type=>$r)echo '<tr><th><a href="'.esc_url(admin_url('edit.php?post_type='.$type)).'">'.esc_html($r['label']).'</a></th><td>'.esc_html($r['publish']).'</td><td>'.esc_html($r['draft']).'</td><td>'.esc_html($r['pending']).'</td></tr>';
    echo '</tbody></table><h3>Datenqualität – redaktionelle Aufgaben</h3><p>Geprüfte öffentliche Katalogstichprobe (bis zu 200 pro Typ); fehlende oder nicht veröffentlichte Angaben bitte am Datensatz klären. Keine automatische Korrektur.</p>';
    foreach(['vehicles'=>'Fahrzeuge','products'=>'Systemprodukte','events'=>'Veranstaltungen'] as $k=>$label){echo '<h4>'.esc_html($label).' · '.count($d['quality'][$k]).' mit Prüfhinweisen</h4>';if(!$d['quality'][$k]){echo '<p>Keine Hinweise in der geprüften Auswahl (auch bei leerem Bestand).</p>';continue;}echo '<ul>';foreach($d['quality'][$k] as $r)echo '<li><a href="'.esc_url(get_edit_post_link($r['id'],'raw')).'">'.esc_html($r['title']).'</a> – '.esc_html(implode(', ',$r['missing'])).'</li>';echo '</ul>';}
    echo '<h3>Modulverfügbarkeit</h3><ul>';foreach($d['checks'] as $label=>$ok)echo '<li>'.esc_html($label).' – '.($ok?'Schnittstelle/Route vorhanden':'Bitte prüfen').'</li>';echo '</ul><h3>Automatisierung und Quellen</h3>';
    foreach($d['cron'] as $label=>$next)echo '<p>'.esc_html($label).' – '.($next?'Nächster geplanter Lauf: '.esc_html(wp_date('d.m.Y H:i',$next)):'Kein Termin geplant').'</p>';
    foreach(['news'=>'Nachrichtenquellen','knowledge'=>'NUTZI-Wissensquellen'] as $key=>$label){echo '<h4>'.esc_html($label).'</h4>';if(!$d['sources'][$key]){echo '<p>Keine Quellen eingerichtet.</p>';continue;}echo '<table class="widefat striped"><thead><tr><th>Quelle</th><th>Zeitplan</th><th>Letzter Versuch</th><th>Gespeichertes Ergebnis</th></tr></thead><tbody>';foreach($d['sources'][$key] as $r)echo '<tr><td>'.esc_html($r['label']).'</td><td>'.esc_html($states[$r['state']]).($r['due']?' · fällig':'').'</td><td>'.esc_html($r['last']?wp_date('d.m.Y H:i',$r['last']):'—').'</td><td>'.esc_html($r['result']?:'—').'</td></tr>';echo '</tbody></table>';}
    if(function_exists('abhk_url'))echo '<p><a class="button button-primary" href="'.esc_url(abhk_url()).'">Knowledge Cockpit öffnen</a></p>';
    return ob_get_clean();
}

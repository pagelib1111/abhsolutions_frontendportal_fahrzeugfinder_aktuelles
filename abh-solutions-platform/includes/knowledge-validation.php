<?php
/** Editorial validation and source-backed research. No automatic publication or external requests. */
defined('ABSPATH') || exit;
const ABHKV_SCHEMA=1;
function abhkv_url($args=[]){return add_query_arg(array_merge(['page'=>'abhkv-cockpit'],$args),admin_url('admin.php'));}
function abhkv_source_class($url,$home){
    if(!abhk_source_url($url))return 'missing';
    $host=strtolower((string)wp_parse_url($url,PHP_URL_HOST));$scheme=wp_parse_url($url,PHP_URL_SCHEME);
    if($scheme!=='https')return 'insecure';
    if($host===strtolower((string)wp_parse_url($home,PHP_URL_HOST)))return 'internal';
    if(in_array($host,['www.gesetze-im-internet.de','gesetze-im-internet.de','eur-lex.europa.eu'],true))return 'official';
    if(in_array($host,['www.man.eu','man.eu','bb-portal.mercedes-benz-vans.com','www.mysortimo.de','mysortimo.de','www.koegl.de','koegl.de','www.kress.eu','kress.eu','www.ackermann-aufbauten.com','ackermann-aufbauten.com','paul-nutzfahrzeuge.de','www.paul-nutzfahrzeuge.de','www.hahlbrock-fahrzeugausbau.de','hahlbrock-fahrzeugausbau.de'],true))return 'manufacturer';
    return 'other';
}
function abhkv_assess($row,$home){
    $class=abhkv_source_class($row['source_url'],$home);
    $placeholder=(bool)preg_match('/redaktioneller\s+prüfhilfe.entwurf|vor veröffentlichung|\bTODO\b|\bTBD\b/iu',$row['body']);
    $technical=(bool)preg_match('/\b(was (ist|bedeutet|heisst)|welche (grenzwerte|vorschriften|normen)|wieviel|wie viel|zulassung|betriebserlaubnis|fahrerlaubnis|führerschein)\b/iu',$row['title']);
    $numeric=(bool)preg_match('/\d+(?:[.,]\d+)?\s*(?:kg|kwh|kw|volt|ampere|mm|cm|tonnen|°c|prozent|%)(?![a-z])/iu',$row['body']);
    $scope=($technical||$numeric)?'technical':'guidance';
    $reasons=$row['blocking'];
    if($placeholder)$reasons[]='Redaktioneller Arbeitsauftrag statt fertiger Antwort';
    if(in_array($class,['missing','insecure'],true))$reasons[]='Keine geeignete HTTPS-Quellenadresse';
    if($scope==='technical'&&$class==='internal')$reasons[]='Interner Beratungsleitfaden ist keine technische Primärquelle';
    $priority=$placeholder||$scope==='technical'?'high':($row['status']==='publish'&&$reasons?'high':'normal');
    return ['class'=>$class,'scope'=>$scope,'placeholder'=>$placeholder,'numeric'=>$numeric,'priority'=>$priority,'reasons'=>array_values(array_unique($reasons))];
}
function abhkv_digest($p){
    // Publication status deliberately excluded: approved content stays identifiable after publication.
    return hash('sha256',wp_json_encode([ABHKV_SCHEMA,$p->ID,$p->post_type,$p->post_password,$p->post_title,$p->post_content,abhk_meta($p)]));
}
function abhkv_state($p,$today){
    $review=get_post_meta($p->ID,'_abhkv_review_v1',true);
    if(!is_array($review)||empty($review['digest'])||!is_string($review['digest']))return 'open';
    if(!hash_equals(abhkv_digest($p),$review['digest'])||abhk_date_state($review['date']??'',$today)!=='current')return 'stale';
    return in_array($review['decision']??'',['accepted','revise'],true)?$review['decision']:'open';
}
function abhkv_can_accept($row,$assessment,$limited,$confirm,$scope){
    return !$limited&&$confirm&&$row&&$row['type']==='faq'&&!$assessment['reasons']&&$scope===$assessment['scope']&&($scope==='guidance'||in_array($assessment['class'],['official','manufacturer'],true));
}
function abhkv_release_allowed($row){
    if(!$row||$row['type']!=='faq'||!$row['ready'])return false;
    $p=get_post($row['id']);$assessment=abhkv_assess($row,home_url('/'));
    return $p&&abhkv_state($p,current_time('Y-m-d'))==='accepted'&&abhkv_can_accept($row,$assessment,false,true,$assessment['scope']);
}
function abhkv_research(){
    return [
        'support'=>['StVZO § 44 – Stützlast','https://www.gesetze-im-internet.de/stvzo_2012/__44.html','stuetzlast|anhaenger|kupplung'],
        'hygiene'=>['EU-Verordnung 852/2004 – Lebensmittelhygiene (aktuelle Fassung prüfen)','https://eur-lex.europa.eu/eli/reg/2004/852/oj?locale=de','lebensmittel|hygiene|reinigung|kuehl'],
    ];
}
function abhkv_revision_suggestions(){
    // Candidate wording for the known editorial placeholders; check title, source and scope before replacing.
    return [
        'Was bedeutet Achslast in der Fahrzeugkonfiguration?'=>['Die Achslast beschreibt die Belastung einer Fahrzeugachse. Für ein konkretes Fahrzeug müssen nach dem Ausbau die dokumentierten zulässigen Achslasten und die tatsächliche Lastverteilung einschließlich der vorgesehenen Ladung geprüft werden. Keine pauschale Lastzusage.','weights'],
        'Was ist die Stützlast im Anhängerbetrieb?'=>['Die Stützlast ist die vertikale Last, die der Anhänger auf die Kupplung des Zugfahrzeugs überträgt. Ermitteln Sie die Angaben für Zugfahrzeug, Kupplung und Anhänger und lassen Sie die zulässige Kombination im konkreten Fall prüfen. Keine pauschalen Grenzwerte übernehmen.','support'],
        'Welche Bedeutung hat der Lastschwerpunkt bei einer Ladehilfe?'=>['Erfragen Sie Masse, Abmessungen, Schwerpunktlage und Bewegungsablauf der Last. Lassen Sie die konkrete Ladehilfe anhand ihres Tragfähigkeitsdiagramms und der Einbausituation prüfen. Eine nominelle Tragfähigkeit allein genügt nicht für die Auswahl.',''],
        'Was sollte ich zu einer Zusatzbatterie im Fahrzeug erfragen?'=>['Erfassen Sie alle Verbraucher, deren Leistungsbedarf, Einsatzdauer, Ladequelle, vorhandene Bordelektrik und Platzbedarf. Die Dimensionierung, Absicherung und dokumentierte Einbaumöglichkeit gehören in die Prüfung des Fachpartners.',''],
        'Welche Informationen benötigt ein Fachpartner für ein Regalsystem?'=>['Erheben Sie Werkzeugarten, Materialmengen, Maße und Gewichte, Entnahmereihenfolge und Fahrzeugkonfiguration. Fragen Sie nach dokumentierten Befestigungsmöglichkeiten und den Nachweisen für die ausgewählte Einrichtung.',''],
        'Welche Angaben sind zur Reinigung eines temperaturgeführten Aufbaus notwendig?'=>['Klären Sie die transportierten Waren, Reinigungs- und Desinfektionsabläufe, verwendete Mittel sowie Verantwortlichkeiten. Lassen Sie die Werkstoffe und Reinigungsmöglichkeiten vom Aufbauhersteller bestätigen. Bei Lebensmitteltransporten die einschlägigen Hygienevorschriften gesondert prüfen.','hygiene'],
        'Welche Unterlagen benötigt die Prüfung eines elektrischen Aufbaus?'=>['Für die technische Vorprüfung sind die konkrete Fahrzeugkonfiguration, Schalt- und Schnittstellendokumentation des Herstellers, Verbraucherprofile und die vorgesehenen Komponenten zusammenzustellen. Die Auslegung und Freigabe übernimmt der zuständige Fachpartner.',''],
        'Welche Aspekte sind bei einem Zugangssystem für Servicefahrzeuge zu klären?'=>['Klären Sie Anzahl der Nutzer, Einsatzorte, Zugangsabläufe, vorhandene Fahrzeugtüren, Befestigungsmöglichkeiten und die erforderliche Dokumentation. Auswahl und Einbau für das konkrete Fahrzeug bestätigen lassen.',''],
        'Was ist eine Aufbaurichtlinie des Basisfahrzeugherstellers?'=>['Aufbaurichtlinien sind herstellerspezifische technische Unterlagen für Auf- und Umbauten. Ermitteln Sie die aktuelle, für Fahrzeugmodell, Variante und Baujahr einschlägige Fassung und besprechen Sie die geplanten Änderungen mit dem Fachpartner. Ein allgemeiner Portalverweis ist keine Einzelfreigabe.','man'],
        'Welche dokumentierten Angaben brauche ich für Arbeitsbeleuchtung?'=>['Erheben Sie Arbeitsbereich, Nutzungssituation, Montageort, Energieversorgung und die vorgesehene Bedienung. Lassen Sie technische Eigenschaften, elektrische Auslegung und die Zulässigkeit der konkreten Montage fachlich bestätigen.',''],
    ];
}
function abhkv_products(){
    // Names and brief original descriptions based on official manufacturer pages, researched 2026-12-19.
    // Product family is not a particular configuration, ABH partnership, price or compatibility.
    return [
        'sortimo-pro'=>['Sortimo','SR5 Pro','Modulare Fahrzeugeinrichtung; konkrete Konfiguration separat prüfen.','https://www.mysortimo.de/de/press/portal/iaa-sr5promax','storage','regal|einrichtung|werkstatt'],
        'sortimo-max'=>['Sortimo','SR5 Max','Fahrzeugeinrichtung mit Fokus auf unterschiedliche Ausstattungsvarianten; Planung erforderlich.','https://www.mysortimo.de/de/press/portal/iaa-sr5promax','storage','regal|einrichtung|werkstatt'],
        'flexmo'=>['Kögl / FLEXMO','FLEXMO Fahrzeugeinrichtungssystem','Modularer Ansatz für den individuell geplanten Fahrzeugausbau.','https://www.koegl.de/flexmo-fahrzeugeinrichtungen/flexmo-system/','storage','regal|einrichtung|werkstatt'],
        'kress'=>['KRESS','CoolerBox 2.0','Produktlinie für temperaturgeführte Transporte; Temperaturbereich und konkrete Ausführung prüfen.','https://www.kress.eu/de/kuehlfahrzeuge.html','cooling','kuehl|temperatur|lebensmittel|pharma'],
        'hahlbrock'=>['Hahlbrock','Modulare GFK-Innenausbauten','Innenausbaulösung aus GFK-Formteilen; Ausführung und Reinigungsanforderungen separat prüfen.','https://www.hahlbrock-fahrzeugausbau.de/unternehmen/firmenportrait/','cooling','gfk|innenausbau|hygiene|kuehl'],
        'ackermann'=>['Ackermann','Crafter Bäckerkoffer','Herstellerseitiges Aufbaukonzept für Bäckereilogistik; Fahrzeugvariante und Ausführung individuell bestätigen.','https://www.ackermann-aufbauten.com/der-crafter-baeckerkoffer','', 'baecker|koffer|logistik'],
    ];
}
function abhkv_candidates($row,$modules){
    $out=abhke_candidates($row,$modules);$t=abhk_normalize($row['title']);
    foreach(abhkv_research() as $ref)if(preg_match('/'.$ref[2].'/',$t))$out[]=[$ref[0],$ref[1]];
    foreach(abhkv_products() as $ref)if(preg_match('/'.$ref[5].'/',$t))$out[]=[$ref[0].' – '.$ref[1],$ref[3]];
    if(preg_match('/zusatzachse|fahrgestell|sonderfahrzeug/',$t))$out[]=['Paul Nutzfahrzeuge – Fahrzeugbau','https://paul-nutzfahrzeuge.de/fahrzeugbau/'];
    $unique=[];foreach($out as $r)if(!isset($unique[$r[1]]))$unique[$r[1]]=$r;
    return array_slice(array_values($unique),0,8);
}
function abhkv_inventory($audit){
    $out=[];foreach($audit['rows'] as $r){if($r['type']!=='faq')continue;$p=get_post($r['id']);if(!$p)continue;$out[]=['row'=>$r,'assessment'=>abhkv_assess($r,home_url('/')),'state'=>abhkv_state($p,current_time('Y-m-d'))];}
    return $out;
}
function abhkv_product_draft($key){
    if(!current_user_can('manage_options'))return new WP_Error('forbidden','Keine Berechtigung.');
    $products=abhkv_products();if(!isset($products[$key]))return new WP_Error('unknown','Unbekannter Recherchekandidat.');
    $type=get_post_type_object('abh_systemproduct');if(!$type||!current_user_can($type->cap->create_posts))return new WP_Error('forbidden','Keine Berechtigung.');
    $v=$products[$key];$title=$v[0].' – '.$v[1];
    // Check existing candidates including trashed ones; no overwrite/duplicate publication.
    $existing=get_posts(['post_type'=>'abh_systemproduct','post_status'=>['publish','draft','pending','private','future','trash'],'numberposts'=>1,'meta_key'=>'_abhkv_research_key','meta_value'=>$key,'fields'=>'ids']);
    if($existing)return new WP_Error('exists','Recherchekandidat bereits vorhanden.');
    $same=get_posts(['post_type'=>'abh_systemproduct','post_status'=>['publish','draft','pending','private','future','trash'],'numberposts'=>1,'title'=>$title,'fields'=>'ids']);
    if($same)return new WP_Error('exists','Produkttitel bereits vorhanden.');
    // Intentionally no partner, technical figures, compatibility, SKU or documentation date.
    return wp_insert_post(['post_type'=>'abh_systemproduct','post_status'=>'draft','post_title'=>$title,'post_content'=>$v[2],'meta_input'=>['_abhsc_document'=>$v[3],'_abhkv_research_key'=>$key,'_abhkv_research_date'=>'2026-12-19']],true);
}
function abhkv_scenarios(){
    $out=[];$cases=[
        ['Wissensfrage mit Quelle','ABH-Wissen: Wie ist ein Verkaufsgespräch im Sales Wizard aufgebaut?','knowledge'],
        ['Nicht belegte Fachfrage','ABH-Wissen: Zzxqv unbekanntes Prüfmerkmal','unknown'],
        ['Fahrzeugrecherche','ABH-Suche: VW Caddy','search'],
        ['Systempartner Center finden','ABH-Suche: Systempartner','search'],
        ['Nicht belegte Produktrecherche','ABH-Suche: Zzxqv unbekanntes Systemprodukt','noresult'],
        ['Beratungstraining','Lerncoach: Kundengespräch üben','coach'],
        ['Technische Daten zum konkreten Fahrzeug','Welche Nutzlast hat der VW Caddy?','vehicle'],
        ['Systemprodukt für Servicefahrzeug','Ich suche Produkte für Fahrzeugeinrichtungen','category'],
    ];
    foreach($cases as $c){
        $kind=$c[2];$q=$c[1];
        if(in_array($kind,['knowledge','unknown'],true))$r=abhk_nutzi_answer($q);
        elseif(in_array($kind,['search','noresult'],true))$r=abhe_nutzi_answer($q);
        elseif($kind==='coach')$r=abhptc_nutzi_answer($q,[]);
        else $r=function_exists('abhn_expert_answer')?abhn_expert_answer($q,[]):null;
        $a=is_array($r)?($r['answer']??''):'';$safe=is_string($a)&&$a!==''&&!empty($r['direct']);$links=is_array($r)?($r['links']??[]):[];$sources=is_array($r)?($r['sources']??[]):[];
        if($kind==='knowledge')$pass=$safe&&$sources&&strpos($a,'Dokumentationsstand:')!==false;
        elseif($kind==='unknown')$pass=$safe&&!$sources&&strpos($a,'Kein ausreichend passender')!==false;
        elseif($kind==='search')$pass=$safe&&count($links)>1&&strpos($a,'keine Eignungs- oder Kompatibilitätsbestätigung')!==false;
        elseif($kind==='noresult')$pass=$safe&&count($links)===1&&strpos($a,'Keine passenden veröffentlichten Einträge')!==false;
        elseif($kind==='coach')$pass=$safe&&$links&&strpos($a,'Lerncoach')!==false;
        elseif($kind==='vehicle')$pass=$safe&&$sources&&stripos($a,'Caddy')!==false;
        else $pass=$safe&&$links&&preg_match('/keine|prüfen|recherche|fachpartner/iu',$a);
        $out[]=['label'=>$c[0],'question'=>$q,'pass'=>(bool)$pass,'answer'=>$a,'links'=>count($links),'sources'=>count($sources)];
    }
    return $out;
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Knowledge Validation','Knowledge Validation','manage_options','abhkv-cockpit','abhkv_admin');},32);
add_action('admin_post_abhkv_review',function(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.','',['response'=>403]);
    check_admin_referer('abhkv_review');$id=absint(abhke_post('id'));$hash=abhke_post('hash');$decision=abhke_post('decision');$scope=abhke_post('scope');
    $note=isset($_POST['note'])&&is_string($_POST['note'])?wp_html_excerpt(sanitize_textarea_field(wp_unslash($_POST['note'])),1000,''):'';
    $a=abhk_audit();$r=$a['rows'][$id]??null;$p=get_post($id);$msg='blocked';
    if(!$a['limited']&&$r&&$r['type']==='faq'&&$p&&current_user_can('edit_post',$id)&&hash_equals($r['hash'],$hash)&&hash_equals($hash,abhk_hash($p,abhk_meta($p)))&&strlen(trim($note))>=15){
        $v=abhkv_assess($r,home_url('/'));$confirm=abhke_post('content')==='1'&&abhke_post('source')==='1'&&abhke_post('rights')==='1';
        if($decision==='revise'||($decision==='accepted'&&abhkv_can_accept($r,$v,$a['limited'],$confirm,$scope))){
            $record=['schema'=>ABHKV_SCHEMA,'digest'=>abhkv_digest($p),'decision'=>$decision,'scope'=>$scope,'date'=>current_time('Y-m-d'),'reviewer'=>get_current_user_id(),'note'=>$note];
            update_post_meta($id,'_abhkv_review_v1',$record);
            $msg=get_post_meta($id,'_abhkv_review_v1',true)===$record?'saved':'blocked';
        }
    }
    wp_safe_redirect(abhkv_url(['msg'=>$msg]));exit;
});
add_action('admin_post_abhkv_product',function(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.','',['response'=>403]);
    check_admin_referer('abhkv_product');$result=abhke_post('confirm')==='1'?abhkv_product_draft(abhke_post('key')):new WP_Error('confirm','Bestätigung fehlt.');
    wp_safe_redirect(abhkv_url(['msg'=>is_wp_error($result)||!$result?'blocked':'product']));exit;
});
function abhkv_admin(){
    if(!current_user_can('manage_options'))return;
    $audit=abhk_audit();$inventory=abhkv_inventory($audit);$modules=abhcp_modules();$counts=['ready'=>0,'placeholder'=>0,'internal'=>0,'accepted'=>0,'revise'=>0,'stale'=>0,'open'=>0,'missing'=>0,'technical'=>0];
    foreach($inventory as $item){$r=$item['row'];$v=$item['assessment'];$counts[$item['state']]++;if($r['ready'])$counts['ready']++;if($v['placeholder'])$counts['placeholder']++;if($v['class']==='internal')$counts['internal']++;if(!$r['source_label']||!$r['source_url'])$counts['missing']++;if($v['scope']==='technical')$counts['technical']++;}
    $filter=isset($_GET['state'])&&is_string($_GET['state'])?sanitize_key($_GET['state']):'ready';$page=isset($_GET['paged'])&&is_string($_GET['paged'])?max(1,absint($_GET['paged'])):1;
    $filtered=array_values(array_filter($inventory,function($i)use($filter){$r=$i['row'];$v=$i['assessment'];if($filter==='ready')return $r['ready'];if($filter==='missing')return !$r['source_label']||!$r['source_url'];if($filter==='placeholder')return $v['placeholder'];if($filter==='technical')return $v['scope']==='technical';if($filter==='all')return true;return $i['state']===$filter;}));
    usort($filtered,function($a,$b){return ($b['assessment']['priority']==='high')<=>($a['assessment']['priority']==='high')?:($b['row']['status']==='publish')<=>($a['row']['status']==='publish')?:$a['row']['id']<=>$b['row']['id'];});
    $pages=max(1,(int)ceil(count($filtered)/20));$page=min($page,$pages);
    $classes=['internal'=>'ABH-interner Beratungsleitfaden','official'=>'Offizielle Rechtsquelle (Inhalt prüfen)','manufacturer'=>'Herstellerdomain (Inhalt prüfen)','other'=>'Andere Quelle – Herkunft prüfen','missing'=>'Quelle fehlt','insecure'=>'Kein HTTPS'];
    $labels=['ready'=>'Formal prüfbar','placeholder'=>'Unfertige Prüfaufträge','internal'=>'Interne Quellen','accepted'=>'Validiert','revise'=>'Überarbeiten','stale'=>'Neu prüfen','open'=>'Ungeprüft','missing'=>'Quellenlücken','technical'=>'Technische Aussagen','all'=>'Alle FAQ'];
    echo '<div class="wrap"><h1>ABH Knowledge Validation</h1><p>Formale Hinweise sind keine fachlichen Belege. Die Prüfung speichert eine redaktionelle Entscheidung für exakt diese Version. Nichts wird automatisch veröffentlicht. Externe Links sind Recherchehinweise, keine Nutzungsfreigabe.</p><p><a class="button" href="'.esc_url(abhke_url()).'">Knowledge Enrichment</a> <a class="button" href="'.esc_url(abhk_url()).'">Knowledge Cockpit</a></p>';
    $msg=isset($_GET['msg'])&&is_string($_GET['msg'])?sanitize_key($_GET['msg']):'';if($msg)echo '<p class="notice notice-info">'.esc_html($msg==='saved'?'Prüfentscheidung gespeichert; Veröffentlichungsstatus unverändert.':($msg==='product'?'Unveröffentlichter Produktentwurf angelegt.':'Aktion blockiert; Angaben oder Bestand erneut prüfen.')).'</p>';
    if($audit['limited'])echo '<p class="notice notice-warning">Teilbestand: FAQ-Validierung deaktiviert.</p>';
    echo '<h2>Fachliche Prüfwarteschlange</h2><p>';foreach($labels as $key=>$label){if($key==='internal')continue;echo '<a style="margin:3px" class="button" href="'.esc_url(abhkv_url(['state'=>$key])).'">'.esc_html($label).' ('.(int)($counts[$key]??count($inventory)).')</a> ';}echo '</p><p>'.count($filtered).' Einträge · Seite '.$page.' von '.$pages.' · '.(int)$counts['internal'].' interne Quellen.</p>';
    foreach(array_slice($filtered,($page-1)*20,20) as $item){
        $r=$item['row'];$v=$item['assessment'];$state=$item['state'];$review=get_post_meta($r['id'],'_abhkv_review_v1',true);
        echo '<details style="background:white;border:1px solid #c3c4c7;padding:12px;margin:8px 0"><summary><strong>'.esc_html($r['title']).'</strong> · '.esc_html($r['status'].' · '.$state.' · '.$classes[$v['class']]).'</summary><p>'.esc_html($r['body']).'</p><p>Prüftyp: '.esc_html($v['scope']==='technical'?'Technische Aussage':'Beratungsorientierung').' · '.esc_html(implode(' · ',$v['reasons'])?:'Keine maschinellen Blocker; fachlich prüfen.').'</p>';
        if($r['source_url'])echo '<p>Beleg öffnen: <a rel="noopener noreferrer" target="_blank" href="'.esc_url($r['source_url']).'">'.esc_html($r['source_label']?:$r['source_url']).'</a> · Stand '.esc_html($r['date']).'</p>';
        echo '<p>Recherche (nicht automatisch zuordnen): ';$c=abhkv_candidates($r,$modules);foreach($c as $s)echo '<a target="_blank" rel="noopener noreferrer" href="'.esc_url($s[1]).'">'.esc_html($s[0]).'</a> · ';if(!$c)echo 'Zuständige ABH-Redaktion oder Fachpartner befragen.';echo '</p>';
        $suggestions=abhkv_revision_suggestions();if($v['placeholder']&&isset($suggestions[$r['title']])){$proposal=$suggestions[$r['title']];$references=array_merge(abhke_references(),abhkv_research());echo '<p><strong>Redaktioneller Antwortvorschlag (nicht übernommen):</strong> '.esc_html($proposal[0]).'</p>';if(isset($references[$proposal[1]]))echo '<p><a target="_blank" rel="noopener noreferrer" href="'.esc_url($references[$proposal[1]][1]).'">'.esc_html($references[$proposal[1]][0]).'</a> – Geltungsbereich prüfen.</p>';else echo '<p>Konkrete Herstellerdokumentation vor einer fachlichen Freigabe beschaffen.</p>'; }
        if(is_array($review))echo '<p>Letzte Entscheidung: '.esc_html(($review['date']??'').' · '.($review['note']??'')).'</p>';
        echo '<p><a class="button" href="'.esc_url(get_edit_post_link($r['id'],'raw')).'">FAQ bearbeiten</a></p>';
        if(!$audit['limited']){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('abhkv_review');echo '<input type="hidden" name="action" value="abhkv_review"><input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="hash" value="'.esc_attr($r['hash']).'"><input type="hidden" name="scope" value="'.esc_attr($v['scope']).'"><p><label>Prüfvermerk (mindestens 15 Zeichen)<br><textarea required name="note" rows="3" maxlength="1000" class="widefat"></textarea></label></p><p><label><input type="checkbox" name="content" value="1"> Antwort vollständig, fachlich korrekt und für den ausgewiesenen Prüftyp geeignet</label><br><label><input type="checkbox" name="source" value="1"> Originalquelle geöffnet; konkrete Abdeckung, Fassung und Aktualität bestätigt</label><br><label><input type="checkbox" name="rights" value="1"> Nutzungsrechte und Dubletten geprüft</label></p><button class="button" name="decision" value="revise">Überarbeitung erforderlich</button> ';if(abhkv_can_accept($r,$v,false,true,$v['scope']))echo '<button class="button button-primary" name="decision" value="accepted">Prüfung bestätigen (nicht veröffentlichen)</button>';echo '</form>';}
        if(abhkv_release_allowed($r))echo '<p><a class="button button-primary" href="'.esc_url(abhk_url(['state'=>'ready','q'=>$r['title']])).'">Zur einzelnen Veröffentlichung</a></p>';
        echo '</details>';
    }
    echo '<p>';if($page>1)echo '<a class="button" href="'.esc_url(abhkv_url(['state'=>$filter,'paged'=>$page-1])).'">Zurück</a> ';if($page<$pages)echo '<a class="button" href="'.esc_url(abhkv_url(['state'=>$filter,'paged'=>$page+1])).'">Weiter</a>';echo '</p>';
    echo '<h2>Reale Hersteller- und Produktrecherche</h2><p>Recherche am 19.12.2026 auf Herstellerseiten. Kein Nachweis einer ABH-Partnerschaft oder Eignung. Entwürfe erscheinen nicht im Katalog; Partnerprofil, konkrete Daten, Rechte und Zuordnung müssen separat geprüft werden.</p>';
    foreach(abhkv_products() as $key=>$v){echo '<details style="background:white;border:1px solid #c3c4c7;padding:12px;margin:8px 0"><summary>'.esc_html($v[0].' – '.$v[1]).'</summary><p>'.esc_html($v[2]).'</p><p><a href="'.esc_url($v[3]).'" rel="noopener noreferrer" target="_blank">Herstellerquelle öffnen</a></p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('abhkv_product');echo '<input type="hidden" name="action" value="abhkv_product"><input type="hidden" name="key" value="'.esc_attr($key).'"><label><input type="checkbox" name="confirm" value="1" required> Recherche als unveröffentlichten Produktentwurf übernehmen</label> <button class="button">Entwurf anlegen</button></form></details>';}
    echo '<p><a href="'.esc_url('https://paul-nutzfahrzeuge.de/fahrzeugbau/').'" target="_blank" rel="noopener noreferrer">Paul Nutzfahrzeuge: Fahrzeugbau und Modifikationen (Recherche, kein konkretes Produkt erfasst)</a></p>';
    echo '<h2>NUTZI-Praxistests</h2><p>Lokale Antwortpfade ohne externe KI, keine neue Telemetrie. Prüft kontrollierte Antwortpfade, nicht die fachliche Richtigkeit.</p><p><a class="button" href="'.esc_url(abhkv_url(['scenarios'=>1])).'">Szenarien prüfen</a></p>';
    if(isset($_GET['scenarios'])&&$_GET['scenarios']==='1')foreach(abhkv_scenarios() as $s)echo '<details><summary>'.esc_html(($s['pass']?'BESTANDEN':'PRÜFEN').' · '.$s['label']).'</summary><p>'.esc_html($s['question']).'</p><p>'.esc_html($s['answer']).'</p><p>Quellen: '.(int)$s['sources'].' · Links: '.(int)$s['links'].'</p></details>';
    echo '</div>';
}

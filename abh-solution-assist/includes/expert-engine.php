<?php
/** NUTZI 0.7: local published catalogue and editorial knowledge. */
defined('ABSPATH') || exit;

function abhn_page($slug){
    $p=get_page_by_path($slug);
    return $p&&$p->post_status==='publish'&&$p->post_password===''?get_permalink($p):'';
}
function abhn_routes(){
    $cx=apply_filters('abhsa_customer_experience',[]);
    return ['finder'=>!empty($cx['finder'])?$cx['finder']:abhn_page('fahrzeugfinder'),'wizard'=>abhn_page('sales-wizard'),'systems'=>abhn_page('systempartner-center'),'training'=>abhn_page('profitraining')];
}
function abhn_context($kind,$id=0){
    $kind=is_string($kind)?$kind:'';$id=absint($id);
    if($kind==='vehicle'&&$id&&function_exists('abhsp_detail_public_vehicle')){
        $p=get_post($id);
        if($p&&$p->post_type==='abh_vehicle'&&$p->post_status==='publish'&&$p->post_password===''&&abhsp_detail_public_vehicle($p))return ['kind'=>'vehicle','id'=>$id,'label'=>wp_strip_all_tags($p->post_title)];
    }
    if($kind==='product'&&$id&&function_exists('abhsc_public_product')){
        $p=abhsc_public_product($id);if($p)return ['kind'=>'product','id'=>$id,'label'=>wp_strip_all_tags($p->post_title)];
    }
    $labels=['finder'=>'Fahrzeugfinder','wizard'=>'Sales Wizard','systems'=>'Systempartner Center','training'=>'Profitraining'];
    if(isset($labels[$kind])&&!empty(abhn_routes()[$kind]))return ['kind'=>$kind,'id'=>0,'label'=>$labels[$kind]];
    return ['kind'=>'general','id'=>0,'label'=>'Allgemeine Fachfrage'];
}
function abhn_page_context(){
    if(is_singular('abh_vehicle'))return abhn_context('vehicle',get_queried_object_id());
    if(is_page('systempartner-center')){
        if(isset($_GET['abhsc_view'],$_GET['abhsc_id'])&&$_GET['abhsc_view']==='product'&&is_string($_GET['abhsc_id']))return abhn_context('product',absint($_GET['abhsc_id']));
        return abhn_context('systems');
    }
    foreach(['sales-wizard'=>'wizard','fahrzeugfinder'=>'finder','profitraining'=>'training'] as $slug=>$kind)if(is_page($slug))return abhn_context($kind);
    return abhn_context('general');
}
function abhn_link($label,$url){return $url?['label'=>$label,'url'=>esc_url_raw($url)]:null;}
function abhn_source($label,$url='',$date=''){
    return ['label'=>sanitize_text_field($label),'url'=>esc_url_raw($url,['http','https']),'date'=>sanitize_text_field($date)];
}
function abhn_faq_source($id,$title){
    $url=get_post_meta($id,'_abhn_source_url',true);
    $label=get_post_meta($id,'_abhn_source_label',true);
    $date=get_post_meta($id,'_abhn_source_date',true);
    return abhn_source($label?:'ABH-Wissenseintrag: '.$title.($url?'':' (ohne verlinkte Quelle)'),$url,$date);
}
function abhn_field_text($v){
    if(is_array($v))$v=implode(', ',array_filter($v,'is_scalar'));
    return is_scalar($v)?wp_html_excerpt(trim(wp_strip_all_tags((string)$v)),180,'…'):'';
}
function abhn_rows(){
    if(!function_exists('abhsp_guided_sales_catalog'))return ['vehicles'=>[],'products'=>[],'limited'=>false];
    $c=abhsp_guided_sales_catalog();
    return ['vehicles'=>$c['vehicles']??[],'products'=>$c['systems']['products']??[],'limited'=>!empty($c['limited'])||!empty($c['systems']['limited'])];
}
/** Exact whole normalized title or explicitly scoped reference; never guess suitability. */
function abhn_named_matches($q,$rows){
    $n=' '.abhsa_normalize($q).' ';$found=[];
    foreach($rows as $r){
        $name=abhsa_normalize($r['title']??'');
        if(strlen($name)>=4&&strpos($n,' '.$name.' ')!==false)$found[]=$r;
        elseif(!empty($r['sku'])){$sku=abhsa_normalize($r['sku']);if(strlen($sku)>=4&&strpos($n,' '.$sku.' ')!==false)$found[]=$r;}
    }
    return $found;
}
function abhn_scoped($rows,$id){
    return array_values(array_filter($rows,function($r)use($id){return (int)($r['id']??0)===(int)$id;}));
}
function abhn_vehicle_answer($r,$q){
    $labels=['status_label'=>'Verfügbarkeit laut Katalog','vehicle_type'=>'Fahrzeugart','body_type'=>'Aufbauart','base_vehicle'=>'Basisfahrzeug','antriebsart'=>'Antrieb','nutzlast'=>'Nutzlast','zulaessiges_gesamtgewicht'=>'Zulässiges Gesamtgewicht','fahrzeughoehe'=>'Fahrzeughöhe','laderaumlaenge'=>'Laderaumlänge','kuehltechnik'=>'Kühltechnik','ladebordwand_vorhanden'=>'Ladebordwand','anzahl_sitzplaetze'=>'Sitzplätze','fuehrerscheinklasse'=>'Fahrerlaubnisklasse laut Katalog'];
    $specific=['nutzlast'=>'nutzlast','gesamtgewicht'=>'zulaessiges_gesamtgewicht','antrieb'=>'antriebsart','fahrzeughoehe'=>'fahrzeughoehe','laderaumlaenge'=>'laderaumlaenge','kuehltechnik'=>'kuehltechnik','ladebordwand'=>'ladebordwand_vorhanden','sitzplaetze'=>'anzahl_sitzplaetze','fuehrerschein'=>'fuehrerscheinklasse','verfuegbar'=>'status_label','lieferbar'=>'status_label','verfuegbarkeit'=>'status_label'];
    $n=abhsa_normalize($q);$fields=[];
    foreach($specific as $word=>$field)if(strpos($n,$word)!==false)$fields[$field]=$labels[$field];
    if(!$fields)$fields=array_intersect_key($labels,array_flip(['status_label','body_type','base_vehicle','antriebsart','nutzlast']));
    $lines=[];foreach($fields as $k=>$label){$v=abhn_field_text($r[$k]??'');$lines[]=$label.': '.($v!==''?$v:'Nicht öffentlich dokumentiert');}
    $routes=abhn_routes();$links=[abhn_link('Fahrzeugdetails',$r['url']??''),abhn_link('Fahrzeug im Sales Wizard prüfen',!empty($routes['wizard'])?add_query_arg('vehicle',(int)$r['id'],$routes['wizard']):'')];
    $note=preg_match('/\b(preis|kosten|kaufen|rabatt|liefertermin)\b/',$n)?' Preis und Liefertermin sind nicht verbindlich dokumentiert; bitte direkt anfragen.':'';
    return ['answer'=>$r['title']." – veröffentlichte Katalogangaben:\n".implode("\n",$lines)."\nDie konkrete Eignung, Verfügbarkeit und technische Freigabe müssen geprüft werden.".$note,'source'=>'catalog','sources'=>[abhn_source('ABH-Fahrzeugkatalog: '.$r['title'],$r['url']??'')],'links'=>array_values(array_filter($links)),'direct'=>true];
}
function abhn_product_answer($r){
    $worlds=function_exists('abhsc_worlds')?abhsc_worlds():[];$labels=[];foreach($r['worlds']??[] as $w)if(isset($worlds[$w]))$labels[]=$worlds[$w][0];
    $source=[abhn_source('ABH-Systemprodukt: '.$r['title'],$r['url']??'')];
    if(!empty($r['source']))$source[]=abhn_source('Hinterlegte Herstellerdokumentation',$r['source'],$r['source_date']??'');
    if(!empty($r['document']))$source[]=abhn_source('Hinterlegtes Datenblatt',$r['document']);
    $routes=abhn_routes();
    return ['answer'=>$r['title'].' – '.$r['partner']."\nProduktwelten: ".(implode(', ',$labels)?:'Nicht dokumentiert')."\nEinsatzbereich laut Katalog: ".(abhn_field_text($r['application']??'')?:'Nicht dokumentiert')."\nDie Zuordnung nach Produktwelt ist keine technische Fahrzeugfreigabe. Einbau, Gewicht und Schnittstellen mit dem Fachpartner klären.",'source'=>'catalog','sources'=>$source,'links'=>array_values(array_filter([abhn_link('Produktdetails',$r['url']??''),abhn_link('In Beratung übernehmen',!empty($routes['wizard'])?add_query_arg('system_product',(int)$r['id'],$routes['wizard']):'')])),'direct'=>true];
}
function abhn_world_matches($q){
    $n=abhsa_normalize($q);$patterns=['storage'=>'fahrzeugeinrichtung|regalsystem|werkstattausbau|schublade|mobile werkstatt','secure'=>'ladungssicherung|zurrsystem|zurrschiene|trennwand','cooling'=>'kuehltechnik|kuehlkette|kuehlaggregat|kuehlkomponente|kuehlung','power'=>'energieversorgung|zusatzbatterie|wechselrichter|stromversorgung','loading'=>'ladebordwand|rampen|verladehilfe|entladehilfe|verladetechnik','security'=>'diebstahlschutz|zugangsschutz|fahrzeugzubehoer','lighting'=>'arbeitsleuchte|warnsystem|beleuchtung|sichtunterstuetzung'];
    $out=[];foreach($patterns as $k=>$p)if(preg_match('/\b('.$p.')[a-z]*\b/',$n))$out[]=$k;return $out;
}
function abhn_category_answer($worlds,$rows){
    $available=function_exists('abhsc_worlds')?abhsc_worlds():[];$links=[];$lines=[];$sources=[];$seen=[];
    foreach($worlds as $world){if(!isset($available[$world]))continue;$title=$available[$world][0];$url=abhsc_url(['abhsc_view'=>'products','abhsc_world'=>$world]);$links[]=abhn_link($title.' ansehen',$url);$sources[]=abhn_source('ABH-Produktwelt: '.$title,$url);$hits=[];
        foreach($rows as $p)if(in_array($world,$p['worlds']??[],true)&&count($hits)<3&&!isset($seen[$p['id']])){$seen[$p['id']]=true;$hits[]=$p['title'].' ('.$p['partner'].')';$links[]=abhn_link($p['title'],$p['url']);}
        $lines[]=$title.': '.($hits?implode('; ',$hits):'Im abgefragten Katalog sind keine veröffentlichten Produkte für diese Produktwelt vorhanden.');
    }
    if(!$lines)return null;
    return ['answer'=>"Relevante Produktwelten zur weiteren Beratung:\n".implode("\n",$lines)."\nDie Auswahl richtet sich nach Produktwelt, nicht nach nachgewiesener Fahrzeugkompatibilität.",'source'=>'catalog','sources'=>$sources,'links'=>array_values(array_filter($links)),'direct'=>true];
}
function abhn_expert_answer($q,$context){
    $n=abhsa_normalize($q);$routes=abhn_routes();
    $kind=$context['kind']??'general';$id=$context['id']??0;
    $rows=abhn_rows();$vehicles=abhn_named_matches($q,$rows['vehicles']);$products=abhn_named_matches($q,$rows['products']);
    $vehicleRef=preg_match('/\b(dieses|dieser|dem|hier|fahrzeug|nutzlast|gesamtgewicht|antrieb|lieferbar|verfuegbar|verfuegbarkeit|preis|kosten|ladebordwand|sitzplaetze)\b/',$n);
    $productRef=preg_match('/\b(dieses|dieser|dem|hier|produkt|artikel|datenblatt|quelle|einbau|kompatibilitaet)\b/',$n);
    // Conceptual questions are answered from editorial knowledge, not from an incidental page.
    $concept=preg_match('/^(was (ist|bedeutet|heisst)|erklaere|definition)\b/',$n);
    if(!$vehicles&&!$products&&!$concept){
        if($kind==='vehicle'&&$vehicleRef)$vehicles=abhn_scoped($rows['vehicles'],$id);
        if($kind==='product'&&$productRef)$products=abhn_scoped($rows['products'],$id);
    }
    if(count($vehicles)+count($products)===1)return $vehicles?abhn_vehicle_answer($vehicles[0],$q):abhn_product_answer($products[0]);
    if(count($vehicles)+count($products)>1){
        $links=[];foreach(array_slice(array_merge($vehicles,$products),0,6) as $p)$links[]=abhn_link($p['title'],$p['url']);return ['answer'=>'Die Frage passt zu mehreren veröffentlichten Einträgen. Bitte nennen Sie den vollständigen Modell- oder Produktnamen oder öffnen Sie einen der Einträge.','source'=>'catalog','sources'=>[],'links'=>array_values(array_filter($links)),'direct'=>true];
    }
    if($kind==='vehicle'&&$vehicleRef&&!$concept)return ['answer'=>'Dieses Fahrzeug ist in der aktuellen verfügbaren Katalogvorauswahl nicht enthalten. Bitte prüfen Sie Status und Details direkt auf der Fahrzeugseite.','source'=>'catalog','sources'=>[],'links'=>array_values(array_filter([abhn_link('Fahrzeugfinder',$routes['finder'])])),'direct'=>true];
    $worlds=abhn_world_matches($q);
    if($worlds&&function_exists('abhsc_url')&&!$concept&&preg_match('/\b(produkt|produkte|zubehoer|finden|suche|suchen|brauche|empfehlung|empfehlen|anbieter|systempartner)\b/',$n))return abhn_category_answer($worlds,$rows['products']);
    if(preg_match('/\b(sales wizard|verkaufswizard|verkaufscoach|beratungsassistent)\b/',$n)&&$routes['wizard'])return ['answer'=>'Der Sales Wizard führt durch neun Beratungsphasen, prüft Anforderungen auf mögliche Widersprüche und stellt veröffentlichte Fahrzeug- und Produktdaten zur weiteren Prüfung zusammen. Sie können das Beratungsprotokoll als PDF exportieren. Keine Anmeldung und keine Unterlagenübertragung; eine technische Freigabe wird dadurch nicht ersetzt.','source'=>'expert','sources'=>[abhn_source('ABH Sales Wizard',$routes['wizard'])],'links'=>[abhn_link('Sales Wizard öffnen',$routes['wizard'])],'direct'=>true];
    if(preg_match('/\b(systempartner center|produktkatalog|systempartner portal)\b/',$n)&&$routes['systems'])return ['answer'=>'Im Systempartner Center sind veröffentlichte Systemprodukte und Partnerprofile nach Produktwelten zu finden. Merkliste und Vergleich funktionieren ohne Verkäuferkonto. Systempartner pflegen Vorschläge im separaten, freigabepflichtigen Portal.','source'=>'expert','sources'=>[abhn_source('ABH Systempartner Center',$routes['systems'])],'links'=>[abhn_link('Systempartner Center öffnen',$routes['systems'])],'direct'=>true];
    // Broad catalogue discovery is explicitly limited; no generated exact match or compatibility.
    if(!$concept&&preg_match('/\b(welche fahrzeuge|fahrzeugbestand|verfuegbare fahrzeuge|fahrzeuge verfuegbar|fahrzeuge auf lager)\b/',$n)&&$routes['finder']){
        $list=array_slice($rows['vehicles'],0,5);$links=[abhn_link('Alle Fahrzeuge im Finder',$routes['finder'])];$lines=[];
        foreach($list as $p){$lines[]=$p['title'].' – '.$p['status_label'];$links[]=abhn_link($p['title'],$p['url']);}
        return ['answer'=>($lines?"Auszug aus der veröffentlichten Fahrzeugvorauswahl:\n".implode("\n",$lines):'Aktuell keine freigegebenen Fahrzeuge in der Vorauswahl.')."\nPreis, Verfügbarkeit und Eignung direkt prüfen.",'source'=>'catalog','sources'=>[abhn_source('ABH-Fahrzeugfinder',$routes['finder'])],'links'=>array_values(array_filter($links)),'direct'=>true];
    }
    return null;
}

/** Add source metadata without touching existing FAQ content or status. */
add_action('add_meta_boxes',function(){add_meta_box('abhn_knowledge','NUTZI – Fachwissen und Quellen','abhn_knowledge_box','abhsa_faq','normal','default');});
function abhn_knowledge_box($p){
    wp_nonce_field('abhn_knowledge_'.$p->ID,'abhn_nonce');
    echo '<p>Nur veröffentlichte, nicht passwortgeschützte Wissenseinträge werden gesucht. Technische oder rechtliche Detailangaben bitte redaktionell anhand aktueller Dokumentation prüfen.</p>';
    foreach(['category'=>'Thema','keywords'=>'Suchbegriffe / Synonyme','source_label'=>'Quellenbezeichnung','source_url'=>'Quellenlink (HTTPS/HTTP)','source_date'=>'Dokumentationsstand'] as $key=>$label)echo '<p><label>'.esc_html($label).'<br><input class="widefat" name="abhn_'.esc_attr($key).'" value="'.esc_attr(get_post_meta($p->ID,'_abhn_'.$key,true)).'"></label></p>';
}
add_action('save_post_abhsa_faq',function($id){
    if(wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('manage_options')||!isset($_POST['abhn_nonce'])||!is_string($_POST['abhn_nonce'])||!wp_verify_nonce(wp_unslash($_POST['abhn_nonce']),'abhn_knowledge_'.$id))return;
    foreach(['category','keywords','source_label','source_url','source_date'] as $key)if(isset($_POST['abhn_'.$key])&&is_string($_POST['abhn_'.$key])){
        $v=wp_unslash($_POST['abhn_'.$key]);$v=$key==='source_url'?esc_url_raw($v,['http','https']):sanitize_text_field($v);
        update_post_meta($id,'_abhn_'.$key,wp_slash($v));
    }
});

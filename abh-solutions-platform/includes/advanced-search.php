<?php
if (!defined('ABSPATH')) exit;
/** Add-only catalog. Existing keys, labels and settings take precedence. */
function abhsp_advanced_catalog(){return array(
'antriebsart'=>array('Antriebsart','select','Basisfahrzeug','','Diesel|Benzin|Elektro|Hybrid|Wasserstoff|CNG|LNG'),
'zulaessiges_gesamtgewicht'=>array('Zulässiges Gesamtgewicht','number','Technische Daten','kg',''),
'nutzlast'=>array('Nutzlast','number','Technische Daten','kg',''),
'radstand'=>array('Radstand','number','Abmessungen','mm',''),
'fahrzeughoehe'=>array('Fahrzeughöhe','number','Abmessungen','mm',''),
'laderaumlaenge'=>array('Laderaumlänge','number','Abmessungen','mm',''),
'ladevolumen'=>array('Ladevolumen','number','Technische Daten','m³',''),
'fahrzeugzustand'=>array('Fahrzeugzustand','select','Basisfahrzeug','','Neufahrzeug|Gebrauchtfahrzeug|Vorführfahrzeug'),
'zielbranche'=>array('Zielbranche','multi','Einsatzbereiche','','Handwerk|Bau|Logistik|Kommunen|Industrie|Handel|Dienstleistung|Landwirtschaft|Rettungsdienste'),
'tachograph_vorhanden'=>array('Tachograph vorhanden','boolean','Ausstattung','',''),
'ladebordwand_vorhanden'=>array('Ladebordwand vorhanden','boolean','Ausstattung','',''),
'ladungssicherung'=>array('Ladungssicherung','multi','Ausstattung','','Zurrschienen|Zurrösen|Sperrbalken|Antirutschmatten|Trennwände'),
'kuehltechnik'=>array('Kühltechnik','multi','Ausstattung','','Frischdienst|Tiefkühlung|Mehrtemperatur'),
'energieversorgung'=>array('Energieversorgung','multi','Ausstattung','','12 V|24 V|230 V|400 V|Zusatzbatterie|Wechselrichter|Solar'),
'anhaengerkupplung'=>array('Anhängerkupplung','boolean','Ausstattung','',''),
'anzahl_sitzplaetze'=>array('Anzahl Sitzplätze','number','Technische Daten','',''),
'fuehrerscheinklasse'=>array('Führerscheinklasse','select','Einsatzbedingungen','','B|BE|C1|C1E|C|CE'),
'lieferzeit'=>array('Lieferzeit','number','Verfügbarkeit','Tage','')
);}
function abhsp_advanced_seed(){if(get_option('abhsp_catalog_091',false))return;$schema=abhsp_attr_schema();$labels=array_map(function($a){return strtolower(remove_accents($a['label']));},$schema);$i=0;foreach(abhsp_advanced_catalog() as $key=>$r){$i++;if(isset($schema[$key])||in_array(strtolower(remove_accents($r[0])),$labels,true))continue;$schema[$key]=array('label'=>$r[0],'type'=>$r[1],'group'=>$r[2],'unit'=>$r[3],'choices'=>$r[4]===''?array():explode('|',$r[4]),'order'=>100+$i*10,'active'=>1,'required'=>0,'admin'=>1,'portal'=>1,'finder'=>1,'home'=>0,'detail'=>1,'wizard'=>1,'nutzi'=>1);}update_option('abhsp_attribute_schema_v1',$schema,false);update_option('abhsp_catalog_091',1,false);}
add_action('init','abhsp_advanced_seed',5);
function abhsp_advanced_has_data($key,$posts){foreach($posts as $p){if(get_post_meta($p->ID,'_abhsp_availability',true)==='sold')continue;if(!abhsp_attr_empty(abhsp_attr_get($p->ID,$key)))return true;}return false;}
function abhsp_advanced_split($filters,$posts){$main=$more=array();foreach($filters as $k=>$f){if(!empty($f['attribute']['home']))$main[$k]=$f;elseif(!get_option('abhsp_hide_empty_filters',0)||abhsp_attr_finder_params(array($k=>$f))||abhsp_advanced_has_data($k,$posts))$more[$k]=$f;}return array($main,$more);}
function abhsp_advanced_chips($params,$labels,$options,$extra,$base){$html='';foreach($labels as $k=>$label){$key='abh_'.$k;if(!isset($params[$key]))continue;$v=$params[$key];$html.=abhsp_advanced_chip($label.': '.($options[$k][$v]??$v),array($key),$params,$base);}foreach($extra as $k=>$f){$a=$f['attribute'];$keys=array('abh_x_'.$k,'abh_xmin_'.$k,'abh_xmax_'.$k);if($f['value']!==''){$v=$f['value'];if($a['type']==='boolean')$v=$v==='yes'?'Ja':($v==='no'?'Nein':$v);$html.=abhsp_advanced_chip($a['label'].': '.$v,$keys,$params,$base);}elseif($f['min']!==''||$f['max']!==''){$v=($f['min']!==''?'ab '.$f['min']:'').($f['max']!==''?' bis '.$f['max']:'');$html.=abhsp_advanced_chip($a['label'].': '.trim($v).' '.$a['unit'],$keys,$params,$base);}}return '<div class="abhsp-active-filters" data-abh-chips>'.$html.'</div>';}
function abhsp_advanced_chip($label,$keys,$params,$base){foreach($keys as $k)unset($params[$k]);return '<a data-abh-chip href="'.esc_url(add_query_arg($params,$base)).'" aria-label="'.esc_attr($label.' entfernen').'">'.esc_html($label).' <span aria-hidden="true">×</span></a>';}

/** The manufacturer's preselection is visible as a chip, not a reason to expand all technical filters. */
function abhsp_advanced_should_open($filters,$more_labels,$more_extra){
    foreach($more_labels as $key=>$label)if($key!=='manufacturer_id'&&($filters[$key]??'')!=='')return true;
    return (bool)abhsp_attr_finder_params($more_extra);
}

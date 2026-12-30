<?php
/** Read-only public discovery and system diagnostics. */
defined('ABSPATH') || exit;
function abhe_url(){ $url=abhcp_page_url('sales-cockpit'); return $url?$url.'#abh-ecosystem':''; }
function abhe_types(){return ['module'=>'Werkzeuge','vehicle'=>'Fahrzeuge','product'=>'Systemprodukte','partner'=>'Systempartner','news'=>'Nachrichten','lesson'=>'Lernmodule','event'=>'Veranstaltungen'];}
function abhe_text($value){if(is_array($value))$value=implode(' ',array_filter($value,'is_scalar'));return is_scalar($value)?wp_html_excerpt(trim(wp_strip_all_tags((string)$value)),350,''):'';}
function abhe_row($type,$title,$url,$detail='',$id=''){
    if(!isset(abhe_types()[$type])||!$title||!$url)return null;
    $home=wp_parse_url(home_url('/'));$target=wp_parse_url($url);
    if(!$target||!isset($target['host'],$target['scheme'])||!in_array($target['scheme'],['http','https'],true)||$target['scheme']!==$home['scheme']||(isset($target['user'])||isset($target['pass']))||strtolower($target['host'])!==strtolower($home['host'])||($target['port']??null)!==($home['port']??null))return null;
    return ['type'=>$type,'title'=>abhe_text($title),'url'=>esc_url_raw($url),'detail'=>abhe_text($detail),'id'=>(string)$id];
}
function abhe_index($catalog=null){
    $cacheable=$catalog===null;if($cacheable){$cached=abhr_cache_get('index');if($cached!==null)return $cached;}
    if($catalog===null)$catalog=abhcp_catalog();
    $rows=[];$add=function($type,$title,$url,$detail='',$id='')use(&$rows){$row=abhe_row($type,$title,$url,$detail,$id);if($row)$rows[]=$row;};
    foreach(abhcp_modules() as $key=>$m)$add('module',$m[1],$m[3],$m[2],$key);
    $vehicleDetails=[];foreach($catalog['comparison']??[] as $r)$vehicleDetails[$r['id']]=$r;
    foreach($catalog['vehicles']??[] as $r){$d=$vehicleDetails[$r['id']]??[];$add('vehicle',$r['title'],$r['url'],implode(' · ',array_filter(array_map('abhe_text',array_intersect_key($d,array_flip(['vehicle_type','body_type','base_vehicle','application','zielbranche','status_label']))))),$r['id']);}
    $details=[];foreach($catalog['product_candidates']??[] as $r)$details[$r['id']]=$r;
    foreach($catalog['products']??[] as $r){$d=$details[$r['id']]??[];$worlds=[];foreach($d['worlds']??[] as $w){$world=abhsc_worlds()[$w]??[];if(isset($world[0]))$worlds[]=$world[0];}$add('product',$r['title'],$r['url'],implode(' · ',array_filter([$d['partner']??'',implode(', ',$worlds),$d['application']??'',$d['sku']??''])),$r['id']);}
    foreach(get_posts(['post_type'=>'abh_systempartner','post_status'=>'publish','has_password'=>false,'numberposts'=>200]) as $p)if(abhsc_public_partner($p->ID))$add('partner',get_the_title($p),abhsc_url(['abhsc_view'=>'partner','abhsc_id'=>$p->ID]),abhsc_meta($p->ID,'competencies'),$p->ID);
    foreach($catalog['makers']??[] as $r){$p=get_post($r['id']);if($p&&$p->post_status==='publish'&&$p->post_password==='')$add('partner',$r['title'],$r['url'],'Fahrzeughersteller',$r['id']);}
    foreach($catalog['news']??[] as $r)$add('news',$r['title'],$r['url'],implode(' · ',array_filter([$r['date']??'',abhe_text($r['topics']??[])])));
    foreach($catalog['lessons']??[] as $r)$add('lesson',$r['title'],$r['url'],$r['topic']??'',$r['key']??'');
    if(abhcp_page_url('profitraining'))foreach([false,true] as $past)foreach(array_slice(abhpt_collect($past),0,100) as $p){$d=abhpt_data($p->ID);$add('event',get_the_title($p),abhpt_event_link($p->ID),abhpt_date_label($d).' · '.($past?'Rückblick':'Termin').' · '.$d['venue'],$p->ID);}
    $unique=[];foreach($rows as $row)$unique[$row['type'].'|'.$row['url']]=$row;$result=array_values($unique);return $cacheable?abhr_cache_set('index',$result):$result;
}
function abhe_normalize($s){return trim(preg_replace('/[^a-z0-9]+/',' ',strtolower(remove_accents(strtr($s,['Ä'=>'ae','Ö'=>'oe','Ü'=>'ue','ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss'])))));}
function abhe_terms($q){$stop=['die','der','das','und','mit','für','fuer','von','nach','suche','finden','bitte','abh'];return array_slice(array_values(array_unique(array_filter(explode(' ',abhe_normalize($q)),function($t)use($stop){return strlen($t)>=2&&!in_array($t,$stop,true);}))),0,12);}
function abhe_rank($rows,$query,$type=''){
    $terms=abhe_terms($query);$out=[];if(trim($query)!==''&&!$terms)return [];
    foreach($rows as $row){if($type!==''&&$row['type']!==$type)continue;$title=abhe_normalize($row['title']);$body=abhe_normalize($row['detail']);$score=0;
        foreach($terms as $term){if(strpos($title,$term)!==false)$score+=5;elseif(strpos($body,$term)!==false)$score+=1;else continue 2;}
        $row['score']=$score;$out[]=$row;}
    usort($out,function($a,$b){return $b['score']<=>$a['score'];});return array_slice($out,0,20);
}
function abhe_nutzi_answer($q){
    if(!is_string($q)||!function_exists('abhn_source')||!function_exists('abhn_link'))return null;
    // Explicit navigation intent only, never override ordinary expert or legal questions.
    if(!preg_match('/^\s*(?:ABH[- ]Suche|Plattformsuche|ABH[- ]Ecosystem)\s*[:–-]\s*(.{2,120})\s*$/iu',$q,$m))return null;
    $url=abhe_url();if(!$url)return null;$rows=array_slice(abhe_rank(abhe_index(),$m[1]),0,5);
    $links=[];$sources=[];$titles=[];foreach($rows as $r){$titles[]=$r['title'];$links[]=abhn_link($r['title'],$r['url']);$sources[]=abhn_source($r['title'],$r['url']);}
    $links[]=abhn_link('ABH-Plattformsuche',$url);
    return ['answer'=>($titles?"Veröffentlichte ABH-Suchergebnisse:\n- ".implode("\n- ",$titles):'Keine passenden veröffentlichten Einträge im Suchindex gefunden.')."\nDie Treffer sind Recherchehinweise, keine Eignungs- oder Kompatibilitätsbestätigung.",'source'=>'expert','sources'=>$sources?:[abhn_source('ABH-Plattformsuche',$url)],'links'=>$links,'direct'=>true];
}
function abhe_assets(){wp_enqueue_style('abh-ecosystem',ABHSP_URL.'assets/connected-ecosystem.css',[],ABHSP_VERSION);}
function abhe_render($catalog=null){
    abhe_assets();wp_enqueue_script('abhsp-guided-sales',ABHSP_URL.'assets/guided-sales.js',[],ABHSP_VERSION,true);wp_enqueue_script('abh-ecosystem',ABHSP_URL.'assets/connected-ecosystem.js',['abhsp-guided-sales'],ABHSP_VERSION,true);
    $rows=abhe_index($catalog);ob_start(); ?>
    <section class="abhcp-panel abhe" id="abh-ecosystem" data-abhe data-index="<?php echo esc_attr(wp_json_encode($rows)); ?>">
      <h2>ABH-Plattformsuche</h2><p>Fahrzeuge, Produkte, Nachrichten und Weiterbildung gemeinsam durchsuchen.</p>
      <form data-abhe-form class="abhe-form"><label>Suchbegriff<input type="search" data-abhe-query maxlength="120" placeholder="z. B. Ladungssicherung"></label><label>Bereich<select data-abhe-type><option value="">Alle Bereiche</option><?php foreach(abhe_types() as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label><div class="abhe-form-actions"><button class="abhcp-button" type="submit">Suchen</button><button class="abhcp-secondary" type="reset">Zurücksetzen</button></div></form>
      <div data-abhe-context hidden><h3>Aus Ihrer aktuellen Beratung</h3><div data-abhe-recommend></div><small>Lokale Hinweise, keine bestätigte technische Eignung.</small></div>
      <p data-abhe-status role="status"></p><ul data-abhe-results class="abhe-results"></ul><button type="button" class="abhcp-secondary" data-abhe-more hidden>Weitere Treffer</button>
      <p class="abhe-note">Suchindex: bis zu 200 Fahrzeuge, Produkte und Partner je Bereich, 15 Nachrichten, jeweils 100 Termine und Rückblicke. Fachfragen beantwortet NUTZI; für die Plattformsuche im Chat „ABH-Suche: Suchbegriff“ eingeben.</p>
      <noscript><p>Die Suche benötigt JavaScript. Nutzen Sie die direkten Bereiche:</p><?php foreach(abhcp_modules() as $m): ?><a href="<?php echo esc_url($m[3]); ?>"><?php echo esc_html($m[1]); ?></a> <?php endforeach; ?></noscript>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('abh_ecosystem',function(){return abhe_render();});
function abhe_navigation(){
    $url=abhe_url();if(!$url)return '';abhe_assets();$out='<nav class="abhe-nav" aria-label="ABH-Werkzeuge"><a href="'.esc_url(abhcp_page_url('sales-cockpit')).'">Sales Cockpit</a><a href="'.esc_url($url).'">Plattformsuche</a>';
    foreach(abhcp_modules() as $key=>$m)if(in_array($key,['wizard','finder','systems','nutzi','events','news'],true))$out.='<a href="'.esc_url($m[3]).'">'.esc_html($m[1]).'</a>';
    return $out.'</nav>';
}
add_filter('the_content',function($content){if(function_exists('abhu_navigation'))return $content;if(is_admin()||!in_the_loop()||!is_main_query()||post_password_required()||get_post_status()!=='publish')return $content;
    if(strpos($content,'class="abhe-nav"')!==false)return $content;
    if(is_page(['sales-wizard','fahrzeugfinder','systempartner-center','profitraining','aktuelles'])||is_singular(['abh_vehicle','abh_update']))return $content.abhe_navigation();return $content;
},35);
function abhe_diagnostics($catalog=null){
    if($catalog===null)$catalog=abhcp_catalog();$index=abhe_index($catalog);$counts=array_fill_keys(array_keys(abhe_types()),0);foreach($index as $r)$counts[$r['type']]++;
    $missing=0;foreach($catalog['comparison']??[] as $r)if(empty($r['nutzlast'])||empty($r['zulaessiges_gesamtgewicht']))$missing++;
    $sourceCount=0;$enabled=0;if(function_exists('abhnc_sources'))foreach(abhnc_sources() as $s){$sourceCount++;if(!empty($s['enabled'])&&!empty($s['rights']))$enabled++;}
    return ['counts'=>$counts,'missing_weights'=>$missing,'sources'=>$sourceCount,'enabled_sources'=>$enabled,'news_cron'=>defined('ABHNC_CRON')&&wp_next_scheduled(ABHNC_CRON),'nutzi'=>function_exists('abhsa_local_answer'),'search'=>!!abhe_url(),'limited'=>!empty($catalog['comparison_limited'])];
}
add_action('admin_menu',function(){add_menu_page('ABH Systemcockpit','ABH Systemcockpit','manage_options','abhe-cockpit','abhe_admin','dashicons-networking',27);});
function abhe_admin(){
    if(!current_user_can('manage_options'))return;$d=abhe_diagnostics();
    echo '<div class="wrap"><h1>ABH Systemcockpit</h1><p>Version '.esc_html(ABHSP_VERSION).' · Lesende Bestands- und Funktionsübersicht, keine automatische Datenänderung.</p>'.abhr_nav().'<h2>Öffentlicher Suchindex</h2><table class="widefat striped"><tbody>';
    foreach($d['counts'] as $k=>$n)echo '<tr><th>'.esc_html(abhe_types()[$k]).'</th><td>'.esc_html($n).'</td></tr>';
    echo '</tbody></table><h2>Qualität und Systemstatus</h2><ul><li>Fahrzeuge im Beratungskatalog ohne Nutzlast oder Gesamtgewicht: '.esc_html($d['missing_weights']).'</li><li>News-Quellen mit aktivierter Nutzung und Freigabe: '.esc_html($d['enabled_sources'].' / '.$d['sources']).'</li><li>News-Zeitplan: '.($d['news_cron']?'vorhanden':'nicht geplant').'</li><li>NUTZI lokale Schnittstelle: '.($d['nutzi']?'vorhanden':'nicht erkannt').'</li><li>Sales Cockpit / Suche: '.($d['search']?'veröffentlicht':'Seite fehlt').'</li></ul>';
    if($d['limited'])echo '<p>Der Fahrzeugindex ist begrenzt; Angaben stellen einen Auszug dar.</p>';
    echo '<h2>Fachbereiche verwalten</h2><ul>';foreach(['edit.php?post_type=abh_vehicle'=>'Fahrzeuge','edit.php?post_type=abh_systemproduct'=>'Systemprodukte','edit.php?post_type=abh_systempartner'=>'Systempartner','edit.php?post_type=abh_update&page=abhnc-center'=>'News Center','admin.php?page=abhpt-cockpit'=>'Profitraining','edit.php?post_type=abhsa_faq'=>'NUTZI Wissenseinträge'] as $path=>$title)echo '<li><a href="'.esc_url(admin_url($path)).'">'.esc_html($title).'</a></li>';echo '</ul>';if(function_exists('abhin_admin_panel'))echo abhin_admin_panel();echo '</div>';
}

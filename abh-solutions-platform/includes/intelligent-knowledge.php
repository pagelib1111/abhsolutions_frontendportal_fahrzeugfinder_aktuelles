<?php
/** Editorial audit only. Explicit individual approval; no automated corrections or imports. */
defined('ABSPATH') || exit;
const ABHK_LIMIT=1000;
function abhk_url($args=[]){return add_query_arg(array_merge(['page'=>'abhk-cockpit'],$args),admin_url('admin.php'));}
function abhk_normalize($s){return abhe_normalize($s);}
function abhk_tokens($s){return array_values(array_unique(array_filter(explode(' ',abhk_normalize($s)),function($t){return strlen($t)>=3&&!in_array($t,['welche','welcher','welches','wie','was','ist','sind','fuer','muss','muss','ich','und','bei','von','die','der','das','den'],true);}))); }
function abhk_similarity($a,$b){$a=array_unique($a);$b=array_unique($b);$union=array_unique(array_merge($a,$b));return count($union)?count(array_intersect($a,$b))/count($union):0;}
function abhk_date_state($date,$today){
    if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))return 'missing';
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);$now=DateTimeImmutable::createFromFormat('!Y-m-d',$today);
    if(!$d||!$now||$d->format('Y-m-d')!==$date||$d>$now)return 'invalid';
    return $d->diff($now)->days>365?'old':'current';
}
function abhk_source_url($url){if(!is_string($url)||strlen($url)>2000||preg_match('/[\x00-\x20\\\\]/',$url))return false;$p=wp_parse_url($url);return is_array($p)&&in_array($p['scheme']??'',['http','https'],true)&&!empty($p['host'])&&!isset($p['user'])&&!isset($p['pass']);}
function abhk_meta($p){
    $id=$p->ID;$doc=$p->post_type==='abhn_document';$fields=$doc?['_abhn_web_source','_abhn_web_url','_abhn_web_label','_abhn_web_quality_version','_abhn_web_truncated','_abhn_web_date']:['_abhn_category','_abhn_keywords','_abhn_source_label','_abhn_source_url','_abhn_source_date'];
    $r=[];foreach($fields as $key)$r[$key]=(string)get_post_meta($id,$key,true);return $r;
}
function abhk_hash($p,$meta){return hash('sha256',wp_json_encode([$p->ID,$p->post_type,$p->post_status,$p->post_password,$p->post_title,$p->post_content,$meta]));}
function abhk_record($p,$today,$sources){
    $meta=abhk_meta($p);$doc=$p->post_type==='abhn_document';$body=trim(wp_strip_all_tags($p->post_content));$title=trim(wp_strip_all_tags($p->post_title));
    $topic=function_exists('abhn_quality_topic')?abhn_quality_topic($title.' '.$body):'sonstige';
    $label=$doc?($meta['_abhn_web_label']??''):($meta['_abhn_source_label']??'');$url=$doc?($meta['_abhn_web_url']??''):($meta['_abhn_source_url']??'');
    // Imported documents use their existing dedicated approval workflow; do not infer a review date from modification time.
    $date=$doc?($meta['_abhn_web_date']??''):($meta['_abhn_source_date']??'');$state=$doc?'document':abhk_date_state($date,$today);
    $flags=[];$blocking=[];
    $add=function($flag,$block=true)use(&$flags,&$blocking){$flags[]=$flag;if($block)$blocking[]=$flag;};
    if($p->post_password!=='')$add('Passwortgeschützt');
    if($title==='')$add('Titel fehlt');
    if(strlen($body)<80)$add('Antwort zu kurz oder fehlt');
    if($label==='')$add('Quellenbezeichnung fehlt');
    if(!abhk_source_url($url))$add('Quellenlink fehlt oder ungültig');
    if(!$doc){if($state==='missing'||$state==='invalid')$add('Dokumentationsstand fehlt oder ungültig');elseif($state==='old')$add('Dokumentationsstand älter als 365 Tage');}
    if($doc){
        if(!function_exists('abhn_quality_source_allowed')||!abhn_quality_source_allowed($p,$sources))$add('Dokumentenquelle nicht freigegeben');
        if(!defined('ABHN_QUALITY_VERSION')||($meta['_abhn_web_quality_version']??'')!==ABHN_QUALITY_VERSION)$add('Alter Import – Neuprüfung erforderlich');
    }
    if(function_exists('abhn_quality_flags'))foreach(abhn_quality_flags($body,$doc&&!empty($meta['_abhn_web_truncated'])) as $flag)$add($flag);
    $category=$doc?'Quellendokument':($meta['_abhn_category']??'');if(!$doc&&$category==='')$add('Redaktionelles Thema fehlt',false);if(!$doc&&empty($meta['_abhn_keywords']))$add('Suchbegriffe fehlen',false);
    return ['id'=>(int)$p->ID,'type'=>$doc?'document':'faq','status'=>$p->post_status,'title'=>$title,'body'=>$body,'topic'=>$topic,'category'=>$category,'source_label'=>$label,'source_url'=>abhk_source_url($url)?$url:'','date'=>$date,'date_state'=>$state,'flags'=>array_values(array_unique($flags)),'blocking'=>array_values(array_unique($blocking)),'hash'=>abhk_hash($p,$meta),'exact'=>[],'similar'=>[]];
}
function abhk_duplicates($rows){
    $titles=[];$bodies=[];$tokens=[];
    foreach($rows as $id=>$row){$t=abhk_normalize($row['title']);$b=abhk_normalize($row['body']);if($t!=='')$titles[$row['type'].'|'.$t][]=$id;if(strlen($b)>=80)$bodies[$row['type'].'|'.hash('sha256',$b)][]=$id;$tokens[$id]=abhk_tokens($row['title']);}
    foreach(array_merge(array_values($titles),array_values($bodies)) as $ids)if(count($ids)>1)foreach($ids as $id)$rows[$id]['exact']=array_values(array_unique(array_merge($rows[$id]['exact'],array_diff($ids,[$id]))));
    $ids=array_keys($rows);for($i=0;$i<count($ids);$i++){ $a=$ids[$i];if(count($tokens[$a])<3)continue;
        for($j=$i+1;$j<count($ids);$j++){ $b=$ids[$j];if($rows[$a]['type']!==$rows[$b]['type']||count($tokens[$b])<3||in_array($b,$rows[$a]['exact'],true))continue;
            if(abhk_similarity($tokens[$a],$tokens[$b])>=.8){if(count($rows[$a]['similar'])<8)$rows[$a]['similar'][]=$b;if(count($rows[$b]['similar'])<8)$rows[$b]['similar'][]=$a;}
        }
    }
    foreach($rows as &$row){if($row['exact']){$row['flags'][]='Exakte Dublette (Titel oder Antwort)';$row['blocking'][]='Exakte Dublette';}if($row['similar'])$row['flags'][]='Ähnliche Titel – manuell abgleichen';$row['score']=max(0,100-20*count(array_unique($row['blocking']))-8*count(array_diff($row['flags'],$row['blocking'])));$row['ready']=$row['type']==='faq'&&in_array($row['status'],['draft','pending'],true)&&!$row['blocking'];}unset($row);
    return $rows;
}
function abhk_audit($today=null){
    if(!current_user_can('manage_options'))return ['rows'=>[],'limited'=>true,'counts'=>[],'topics'=>[],'gaps'=>[],'sources'=>[]];
    $today=$today?:current_time('Y-m-d');$sources=function_exists('abhn_web_sources')?abhn_web_sources():[];
    $posts=get_posts(['post_type'=>['abhsa_faq','abhn_document'],'post_status'=>['publish','draft','pending'],'numberposts'=>ABHK_LIMIT+1,'orderby'=>'ID','order'=>'ASC','suppress_filters'=>true]);
    $limited=count($posts)>ABHK_LIMIT;$rows=[];foreach(array_slice($posts,0,ABHK_LIMIT) as $p)$rows[$p->ID]=abhk_record($p,$today,$sources);
    $rows=abhk_duplicates($rows);$counts=['faq'=>0,'document'=>0,'publish'=>0,'draft'=>0,'pending'=>0,'blocked'=>0,'ready'=>0,'exact'=>0,'similar'=>0,'missing_source'=>0,'stale'=>0];$topics=[];
    $labels=function_exists('abhn_quality_topics')?abhn_quality_topics():['sonstige'=>'Sonstiges'];foreach($labels as $key=>$label)$topics[$key]=['label'=>$label,'publish'=>0,'review'=>0];
    foreach($rows as $r){$counts[$r['type']]++;$counts[$r['status']]++;if($r['blocking'])$counts['blocked']++;if($r['ready'])$counts['ready']++;if($r['exact'])$counts['exact']++;if($r['similar'])$counts['similar']++;if(!$r['source_label']||!$r['source_url'])$counts['missing_source']++;if($r['date_state']==='old')$counts['stale']++;
        if(isset($topics[$r['topic']])){if($r['status']==='publish'&&!$r['blocking'])$topics[$r['topic']]['publish']++;else $topics[$r['topic']]['review']++;}
    }
    $gaps=get_option('abhn_gap_counts_v1',[]);$gapcounts=[];if(is_array($gaps)&&($gaps['month']??'')===gmdate('Y-m'))foreach((array)($gaps['counts']??[]) as $key=>$num)if(isset($labels[$key]))$gapcounts[$key]=max(0,min(100000,(int)$num));
    $sourceHealth=function_exists('abhin_source_health')?abhin_source_health($sources,time()):[];
    return ['rows'=>$rows,'limited'=>$limited,'counts'=>$counts,'topics'=>$topics,'gaps'=>$gapcounts,'sources'=>$sourceHealth];
}
function abhk_related($row,$catalog){
    // Published catalogue only; topical overlap, not evidence of technical suitability.
    $out=[];$topic=$row['topic'];if($topic==='sonstige'||!function_exists('abhn_quality_topic'))return [];
    foreach(array_merge($catalog['comparison']??[],$catalog['product_candidates']??[]) as $r){
        $text=implode(' ',array_filter(array_map('abhe_text',array_intersect_key($r,array_flip(['title','body_type','vehicle_type','application','partner','base_vehicle','worlds'])))));
        if(abhn_quality_topic($text)!==$topic)continue;
        $safe=abhe_row('vehicle',$r['title']??'',$r['url']??'');if($safe)$out[]=$safe;if(count($out)>=3)break;
    }return $out;
}

function abhk_nutzi_answer($q){
    if(!is_string($q)||!function_exists('abhsa_rank_faq')||!function_exists('abhn_source')||!function_exists('abhn_link'))return null;
    if(!preg_match('/^\s*ABH[- ]Wissen\s*[:–-]\s*(.{2,120})\s*$/iu',$q,$m))return null;
    $url=abhe_url();$links=[];$sources=[];$answer='';
    foreach(abhsa_rank_faq($m[1]) as $hit){
        $p=get_post((int)$hit['id']);if(!$p||$p->post_type!=='abhsa_faq'||$p->post_status!=='publish'||$p->post_password!=='')continue;
        $r=abhk_record($p,current_time('Y-m-d'),[]);if($r['blocking'])continue;
        $answer=$r['title']."\n".$r['body']."\n\nDokumentationsstand: ".$r['date'];$sources[]=abhn_source($r['source_label'],$r['source_url'],$r['date']);
        foreach(abhk_related($r,abhcp_catalog()) as $link)$links[]=abhn_link('Themenbezug: '.$link['title'],$link['url']);
        break;
    }
    if($url)$links[]=abhn_link('ABH-Plattformsuche',$url);
    return ['answer'=>($answer?:'Kein ausreichend passender veröffentlichter FAQ-Eintrag mit vollständigen Quellenangaben gefunden.')."\nKatalogverweise sind thematische Recherchehinweise, keine Kompatibilitäts- oder Freigabebestätigung.",'source'=>'knowledge','sources'=>$sources,'links'=>array_values(array_filter($links)),'direct'=>true];
}
function abhk_review_allowed($row,$limited,$confirm,$expected){
    return !$limited&&$confirm&&$row&&$row['ready']&&is_string($expected)&&hash_equals($row['hash'],$expected);
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH Knowledge Cockpit','Knowledge Cockpit','manage_options','abhk-cockpit','abhk_admin');},30);
add_action('admin_post_abhk_review',function(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.','',['response'=>403]);
    check_admin_referer('abhk_review');$id=isset($_POST['id'])&&is_string($_POST['id'])?absint($_POST['id']):0;
    $hash=isset($_POST['hash'])&&is_string($_POST['hash'])?sanitize_text_field(wp_unslash($_POST['hash'])):'';
    $confirmed=isset($_POST['content_confirm'],$_POST['source_confirm'])&&$_POST['content_confirm']==='1'&&$_POST['source_confirm']==='1';
    $audit=abhk_audit();$r=$audit['rows'][$id]??null;$msg='blocked';
    if($id&&current_user_can('edit_post',$id)&&abhk_review_allowed($r,$audit['limited'],$confirmed,$hash)&&abhkv_release_allowed($r)){
        $fresh=get_post($id);
        if($fresh&&$fresh->post_type==='abhsa_faq'&&in_array($fresh->post_status,['draft','pending'],true)&&hash_equals($hash,abhk_hash($fresh,abhk_meta($fresh)))){
            $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);$msg=is_wp_error($result)||!$result?'failed':'published';
        }
    }
    wp_safe_redirect(abhk_url(['abhk_msg'=>$msg]));exit;
});
function abhk_admin(){
    if(!current_user_can('manage_options'))return;$d=abhk_audit();$c=$d['counts'];$rows=$d['rows'];$catalog=abhcp_catalog();
    $state=isset($_GET['state'])&&is_string($_GET['state'])?sanitize_key($_GET['state']):'review';
    $topic=isset($_GET['topic'])&&is_string($_GET['topic'])?sanitize_key($_GET['topic']):'';
    $search=isset($_GET['q'])&&is_string($_GET['q'])?wp_html_excerpt(sanitize_text_field(wp_unslash($_GET['q'])),100,''):'';
    $page=isset($_GET['paged'])&&is_string($_GET['paged'])?max(1,absint($_GET['paged'])):1;
    $states=['review'=>'Alle zur Prüfung','ready'=>'FAQ ohne blockierende Hinweise','blocked'=>'Blockierende Hinweise','duplicate'=>'Dublettenkandidaten','publish'=>'Veröffentlicht','all'=>'Alle Einträge'];
    if(!isset($states[$state]))$state='review';
    echo '<div class="wrap"><h1>ABH Knowledge Cockpit</h1><p>Redaktionelle Bestandsprüfung. Der Punktwert bewertet formale Vollständigkeit, nicht die fachliche Richtigkeit. Quellen werden nicht automatisch abgerufen oder freigegeben.</p>';
    $msg=isset($_GET['abhk_msg'])&&is_string($_GET['abhk_msg'])?sanitize_key($_GET['abhk_msg']):'';$messages=['published'=>'FAQ einzeln veröffentlicht.','blocked'=>'Freigabe nicht möglich: bitte Inhalt, Quelle, Dubletten oder zwischenzeitliche Änderungen prüfen.','failed'=>'WordPress konnte nicht veröffentlichen.'];
    if(isset($messages[$msg]))echo '<div class="notice notice-'.($msg==='published'?'success':'warning').'"><p>'.esc_html($messages[$msg]).'</p></div>';
    if($d['limited'])echo '<div class="notice notice-warning"><p>Mehr als '.ABHK_LIMIT.' Einträge. Nur ein Teilbestand geprüft, Freigabe über dieses Cockpit deaktiviert.</p></div>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:12px;margin:12px 0">';foreach(['faq'=>'FAQ','document'=>'Quellendokumente','publish'=>'Veröffentlicht','draft'=>'Entwürfe','pending'=>'Ausstehend','blocked'=>'Blockierende Hinweise','ready'=>'FAQ formal prüfbar','exact'=>'Exakte Dubletten','similar'=>'Ähnliche Titel','missing_source'=>'Quellenlücken','stale'=>'Ältere Quellenstände'] as $key=>$label)echo '<div style="background:white;border:1px solid #c3c4c7;padding:12px;min-width:120px"><strong style="font-size:22px">'.esc_html($c[$key]??0).'</strong><br>'.esc_html($label).'</div>';echo '</div>';
    echo '<h2>Wissensabdeckung und Lücken</h2><p>Freigegebene Einträge ohne blockierende Hinweise je Thema; offene Fälle und vorhandene anonymisierte Monatsstichproben. Kein vollständiger Beweis für Wissensabdeckung.</p><table class="widefat striped"><thead><tr><th>Thema</th><th>Veröffentlicht, formal ohne Blocker</th><th>Redaktionell zu prüfen</th><th>Lücken-Stichproben</th></tr></thead><tbody>';
    foreach($d['topics'] as $key=>$r)echo '<tr><th><a href="'.esc_url(abhk_url(['topic'=>$key,'state'=>'all'])).'">'.esc_html($r['label']).'</a></th><td>'.esc_html($r['publish']).($r['publish']===0?' – Abdeckung prüfen':'').'</td><td>'.esc_html($r['review']).'</td><td>'.esc_html($d['gaps'][$key]??0).'</td></tr>';echo '</tbody></table>';
    echo '<h2>Quellenüberwachung</h2><p>Vorhandene Crawler-Zeitpläne und letzte gespeicherte Versuche; kein Nachweis erfolgreicher oder aktueller Inhalte. <a href="'.esc_url(admin_url('admin.php?page=abhe-cockpit')).'">Systemcockpit</a></p><table class="widefat striped"><thead><tr><th>Quelle</th><th>Zeitplan</th><th>Letzter Versuch</th><th>Ergebnis</th></tr></thead><tbody>';
    $health=['inactive'=>'Inaktiv / keine Rechte','manual'=>'Manuell','new'=>'Noch nicht gelaufen','overdue'=>'Überfällig','recent'=>'Im Zeitfenster'];foreach($d['sources'] as $s)echo '<tr><td>'.esc_html($s['label']).'</td><td>'.esc_html($health[$s['state']]??'Unbekannt').($s['due']?' · fällig':'').'</td><td>'.esc_html($s['last']?wp_date('d.m.Y H:i',$s['last']):'—').'</td><td>'.esc_html($s['result']?:'—').'</td></tr>';echo '</tbody></table>';
    echo '<h2>Redaktionelle Prüfliste</h2><p>Entwürfe werden nicht automatisch veröffentlicht. Quellendokumente bitte über die bestehende NUTZI-Quellenprüfung freigeben.</p><form method="get"><input type="hidden" name="page" value="abhk-cockpit"><label>Status <select name="state">';foreach($states as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected($state,$key,false).'>'.esc_html($label).'</option>';echo '</select></label> <label>Thema <select name="topic"><option value="">Alle Themen</option>';foreach($d['topics'] as $key=>$r)echo '<option value="'.esc_attr($key).'" '.selected($topic,$key,false).'>'.esc_html($r['label']).'</option>';echo '</select></label> <label>Suche <input name="q" value="'.esc_attr($search).'" maxlength="100"></label> <button class="button">Filtern</button></form>';
    $filtered=array_values(array_filter($rows,function($r)use($state,$topic,$search){
        if($topic!==''&&$r['topic']!==$topic)return false;
        if($search!==''&&strpos(abhk_normalize($r['title'].' '.$r['category'].' '.$r['body']),abhk_normalize($search))===false)return false;
        if($state==='review')return $r['status']!=='publish';if($state==='ready')return $r['ready'];if($state==='blocked')return !!$r['blocking'];if($state==='duplicate')return !!($r['exact']||$r['similar']);if($state==='publish')return $r['status']==='publish';return true;
    }));usort($filtered,function($a,$b){return $a['score']<=>$b['score']?:$a['id']<=>$b['id'];});
    $total=count($filtered);$pages=max(1,(int)ceil($total/25));$page=min($page,$pages);echo '<p>'.esc_html($total).' Treffer · Seite '.esc_html($page).' von '.esc_html($pages).'</p>';
    foreach(array_slice($filtered,($page-1)*25,25) as $r){
        echo '<details style="background:white;border:1px solid #c3c4c7;padding:12px;margin:8px 0"><summary><strong>'.esc_html($r['title']?:'(Ohne Titel)').'</strong> · '.esc_html($r['type'].' / '.$r['status']).' · '.esc_html($r['score']).'/100 formal · '.esc_html($r['flags']?implode(' · ',$r['flags']):'Fachliche Prüfung noch erforderlich').'</summary><p><strong>Quelle:</strong> '.esc_html($r['source_label']?:'Fehlt').' · '.esc_html($r['date']?:'Kein dokumentierter Stand').'</p>';
        if($r['source_url'])echo '<p><a href="'.esc_url($r['source_url']).'" target="_blank" rel="noopener noreferrer">Originalquelle manuell öffnen</a></p>';
        echo '<p style="white-space:pre-wrap;overflow-wrap:anywhere;max-height:300px;overflow:auto">'.esc_html($r['body']).'</p><p><a class="button" href="'.esc_url(get_edit_post_link($r['id'],'raw')).'">Datensatz bearbeiten</a></p>';
        foreach(['exact'=>'Exakt','similar'=>'Ähnliche Titel'] as $key=>$label)if($r[$key]){echo '<p>'.esc_html($label).': ';foreach(array_slice($r[$key],0,8) as $id)if(isset($rows[$id]))echo '<a href="'.esc_url(get_edit_post_link($id,'raw')).'">'.esc_html($rows[$id]['title']?:'#'.$id).'</a> · ';echo '</p>';}
        $related=abhk_related($r,$catalog);if($related){echo '<p>Öffentliche Katalogeinträge mit Themenüberschneidung (keine Eignungszuordnung): ';foreach($related as $link)echo '<a href="'.esc_url($link['url']).'">'.esc_html($link['title']).'</a> · ';echo '</p>';}
        if($r['ready']&&!$d['limited']&&!abhkv_release_allowed($r))echo '<p><a class="button" href="'.esc_url(abhkv_url()).'">Zuerst fachlich validieren</a></p>';
        if($r['ready']&&!$d['limited']&&abhkv_release_allowed($r)){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('abhk_review');echo '<input type="hidden" name="action" value="abhk_review"><input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="hash" value="'.esc_attr($r['hash']).'"><p><label><input type="checkbox" name="content_confirm" value="1" required> Inhalt fachlich geprüft, ähnliche Einträge abgeglichen.</label></p><p><label><input type="checkbox" name="source_confirm" value="1" required> Quelle, Aktualität und Nutzungsrechte geprüft.</label></p><button class="button button-primary">Diesen FAQ-Eintrag veröffentlichen</button></form>';}
        echo '</details>';
    }
    echo '<p>';if($page>1)echo '<a class="button" href="'.esc_url(abhk_url(['state'=>$state,'topic'=>$topic,'q'=>$search,'paged'=>$page-1])).'">Zurück</a> ';if($page<$pages)echo '<a class="button" href="'.esc_url(abhk_url(['state'=>$state,'topic'=>$topic,'q'=>$search,'paged'=>$page+1])).'">Weiter</a>';echo '</p></div>';
}

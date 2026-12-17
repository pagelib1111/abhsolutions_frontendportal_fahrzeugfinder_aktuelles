<?php
/** NUTZI web knowledge: explicitly approved source scope, review-only imports, local retrieval. */
defined('ABSPATH') || exit;
const ABHN_WEB_OPTION = 'abhn_web_sources_v1';
const ABHN_WEB_TYPE = 'abhn_document';
const ABHN_WEB_LIMIT = 4;
add_action('init',function(){
    register_post_type(ABHN_WEB_TYPE,['labels'=>['name'=>'Quellendokumente','singular_name'=>'Quellendokument'],'public'=>false,'show_ui'=>true,'show_in_menu'=>'abhsa-settings','supports'=>['title','editor','revisions'],'capability_type'=>'post','map_meta_cap'=>false,'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'],'manage_options')]);
    if(!wp_next_scheduled('abhn_web_tick'))wp_schedule_event(time()+600,'hourly','abhn_web_tick');
});
register_deactivation_hook(ABHSA_DIR.'abh-solution-assist.php',function(){wp_clear_scheduled_hook('abhn_web_tick');});
function abhn_web_sources(){return (array)get_option(ABHN_WEB_OPTION,[]);}
function abhn_web_url($value){
    if(!is_string($value)||strlen($value)>1000||preg_match('/[\x00-\x20\\\\]/',$value))return '';
    $p=wp_parse_url($value);
    if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment'])||isset($p['port']))return '';
    $host=strtolower($p['host']);
    if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/D',$host)||preg_match('/\.(local|internal|localhost|test|invalid)$/',$host))return '';
    $path=$p['path']??'/';if(preg_match('~(?:^|/)\.\.?(/|$)|%|//~',$path))return '';
    return 'https://'.$host.$path;
}
function abhn_web_origin($url){return 'https://'.wp_parse_url($url,PHP_URL_HOST);}
function abhn_web_in_scope($root,$url,$follow){
    if(!$root||!$url||abhn_web_origin($root)!==abhn_web_origin($url))return false;
    if($root===$url)return true;if(!$follow)return false;
    $path=wp_parse_url($root,PHP_URL_PATH)?:'/';
    if(substr($path,-1)!=='/')$path.='/';
    return strpos(wp_parse_url($url,PHP_URL_PATH)?:'/',$path)===0;
}
function abhn_web_absolute($root,$href){
    if(!is_string($href)||$href===''||$href[0]==='#'||strpos($href,'//')===0)return '';
    if(strpos($href,'https://')===0)return abhn_web_url($href);
    if(preg_match('~^[a-z][a-z0-9+.-]*:~i',$href))return '';
    if($href[0]==='/')return abhn_web_url(abhn_web_origin($root).$href);
    $path=wp_parse_url($root,PHP_URL_PATH)?:'/';
    return abhn_web_url(abhn_web_origin($root).substr($path,0,strrpos($path,'/')+1).$href);
}
/** Conservative robots parser: combines * and NUTZI restrictions; unsupported crawl-delay pauses crawling. */
function abhn_web_robots_allowed($robots,$path){
    $applicable=false;$rule_seen=false;$agents=[];$rules=[];
    foreach(preg_split('/\r?\n/',$robots) as $line){
        $line=trim(explode('#',$line,2)[0]);if(!$line||strpos($line,':')===false)continue;
        [$key,$val]=array_map('trim',explode(':',$line,2));$key=strtolower($key);
        if($key==='user-agent'){if($rule_seen){$agents=[];$rule_seen=false;}$agents[]=strtolower($val);continue;}
        $rule_seen=true;$applicable=in_array('*',$agents,true)||in_array('nutzi',$agents,true);
        if(!$applicable)continue;
        if(in_array($key,['crawl-delay','request-rate'],true)&&$val!=='')return false;
        if(!in_array($key,['allow','disallow'],true)||$val==='')continue;
        $end=substr($val,-1)==='$';if($end)$val=substr($val,0,-1);
        $pattern='~^'.str_replace('\\*','.*',preg_quote($val,'~')).($end?'$':'').'~';
        if(preg_match($pattern,$path))$rules[]=[strlen(str_replace('*','',$val)),$key==='allow'];
    }
    usort($rules,function($a,$b){return ($b[0]<=>$a[0])?:($a[1]<=>$b[1]);});
    foreach($rules as $rule)if(!$rule[1])return false;
    return true;
}
function abhn_web_fetch($url,$limit){
    if(!abhn_web_url($url)||!wp_http_validate_url($url))return new WP_Error('unsafe','URL nicht öffentlich oder nicht zulässig.');
    $host=wp_parse_url($url,PHP_URL_HOST);$ips=gethostbynamel($host);
    if(!$ips)return new WP_Error('dns','DNS nicht verfügbar.');
    foreach($ips as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return new WP_Error('private','Private oder reservierte Adresse.');
    return wp_safe_remote_get($url,['timeout'=>4,'redirection'=>0,'limit_response_size'=>$limit,'sslverify'=>true,'user-agent'=>'NUTZI/0.7 (ABH Solutions; knowledge crawler)','headers'=>['Accept'=>'text/html,text/plain;q=0.9']]);
}
function abhn_web_extract($html,$url){
    if(!class_exists('DOMDocument')||strlen($html)>524288)return null;
    $dom=new DOMDocument();$prior=libxml_use_internal_errors(true);
    try{$ok=$dom->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);}finally{libxml_clear_errors();libxml_use_internal_errors($prior);}
    if(!$ok)return null;$xp=new DOMXPath($dom);
    foreach($xp->query('//meta[@name]') as $m)if(in_array(strtolower($m->getAttribute('name')),['robots','nutzi'],true)&&preg_match('/\b(noindex|noarchive|nosnippet|none)\b/i',$m->getAttribute('content')))return null;
    $nofollow=false;foreach($xp->query('//meta[@name]') as $m)if(in_array(strtolower($m->getAttribute('name')),['robots','nutzi'],true)&&preg_match('/\bnofollow\b/i',$m->getAttribute('content')))$nofollow=true;
    $title=trim($xp->evaluate('string(//title)'))?:$url;$links=[];
    if(!$nofollow)foreach($xp->query('//a[@href]') as $a){if(preg_match('/\bnofollow\b/i',$a->getAttribute('rel')))continue;$u=abhn_web_absolute($url,$a->getAttribute('href'));if($u)$links[$u]=$u;if(count($links)>=100)break;}
    foreach($xp->query('//script|//style|//nav|//footer|//header|//aside|//form|//noscript|//svg|//template') as $n)if($n->parentNode)$n->parentNode->removeChild($n);
    $node=$xp->query('//main|//article')->item(0)?:$xp->query('//body')->item(0);if(!$node)return null;
    $text=trim(preg_replace('/\s+/u',' ',$node->textContent)??'');
    return ['title'=>wp_html_excerpt(sanitize_text_field($title),160,''),'text'=>wp_html_excerpt($text,18000,''),'links'=>array_values($links)];
}
function abhn_web_store($title,$text,$source,$url,$label){
    $text=trim(wp_strip_all_tags($text));if(abhsa_text_length($text)<80)return 0;
    $hash=hash('sha256',$source."\n".$url."\n".$text);
    if(get_posts(['post_type'=>ABHN_WEB_TYPE,'post_status'=>['publish','draft','pending','private','trash'],'meta_key'=>'_abhn_web_hash','meta_value'=>$hash,'fields'=>'ids','numberposts'=>1]))return 0;
    $id=wp_insert_post(['post_type'=>ABHN_WEB_TYPE,'post_status'=>'draft','post_title'=>wp_slash($title),'post_content'=>wp_slash($text),'meta_input'=>['_abhn_web_hash'=>$hash,'_abhn_web_source'=>$source,'_abhn_web_url'=>$url,'_abhn_web_label'=>$label,'_abhn_web_date'=>gmdate('Y-m-d')]],true);
    return is_wp_error($id)?0:$id;
}
function abhn_web_run($id){
    $sources=abhn_web_sources();$s=$sources[$id]??null;if(!$s||empty($s['enabled'])||empty($s['rights']))return 'Quelle nicht aktiviert.';
    $root=abhn_web_url($s['url']);if(!$root)return 'Ungültige Quelle.';
    $lock='abhn_web_lock';if(!add_option($lock,time(),'','no')){if((int)get_option($lock)>time()-600)return 'Crawler läuft bereits.';delete_option($lock);if(!add_option($lock,time(),'','no'))return 'Crawler läuft bereits.';}
    $new=0;$seen=0;$message='';
    try{
        $robots=abhn_web_fetch(abhn_web_origin($root).'/robots.txt',65536);
        if(is_wp_error($robots))return 'Robots-Datei nicht erreichbar; abgebrochen.';
        $code=wp_remote_retrieve_response_code($robots);
        if(!in_array($code,[200,404,410],true))return 'Robots-Datei nicht prüfbar; abgebrochen.';
        $rules=$code===200?wp_remote_retrieve_body($robots):'';
        if(strlen($rules)>=65536)return 'Robots-Datei zu groß; abgebrochen.';
        $queue=[$root];$visited=[];
        while($queue&&$seen<min(ABHN_WEB_LIMIT,(int)$s['max'])){
            $url=array_shift($queue);if(isset($visited[$url]))continue;$visited[$url]=true;
            if(!abhn_web_in_scope($root,$url,!empty($s['follow']))||!abhn_web_robots_allowed($rules,wp_parse_url($url,PHP_URL_PATH)?:'/'))continue;
            $seen++;$r=abhn_web_fetch($url,524288);
            if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)continue;
            if(preg_match('/\b(noindex|noarchive|nosnippet|none)\b/i',wp_remote_retrieve_header($r,'x-robots-tag')))continue;
            if(stripos(wp_remote_retrieve_header($r,'content-type'),'text/html')!==0)continue;
            $body=wp_remote_retrieve_body($r);if(strlen($body)>=524288)continue;$doc=abhn_web_extract($body,$url);if(!$doc)continue;
            if(abhn_web_store($doc['title'],$doc['text'],$id,$url,$s['label']))$new++;
            if(!empty($s['follow'])&&!preg_match('/\b(nofollow|none)\b/i',wp_remote_retrieve_header($r,'x-robots-tag')))foreach($doc['links'] as $link)if(!isset($visited[$link])&&abhn_web_in_scope($root,$link,true)&&!in_array($link,$queue,true)&&count($queue)<100)$queue[]=$link;
            if($queue&&$seen<(int)$s['max'])sleep(1);
        }
        $message=$seen.' Seiten geprüft, '.$new.' neue Entwürfe. Keine automatische Veröffentlichung.';
        return $message;
    }finally{
        $current=abhn_web_sources();if(isset($current[$id])&&$current[$id]['url']===$s['url']){$current[$id]['last']=time();$current[$id]['result']=$message?:'Abgebrochen oder nicht erreichbar.';update_option(ABHN_WEB_OPTION,$current,false);}delete_option($lock);
    }
}
add_action('abhn_web_tick',function(){foreach(abhn_web_sources() as $id=>$s){$period=(int)($s['period']??0);if(!empty($s['enabled'])&&!empty($s['rights'])&&$period>0&&time()-(int)($s['last']??0)>=$period){abhn_web_run($id);break;}}});
/** PDF only from a local admin upload; fixed binary, no shell, bounded time/pages/output. */
function abhn_web_pdf_text($file){
    if(!is_file($file)||filesize($file)>5*1024*1024||file_get_contents($file,false,null,0,5)!=='%PDF-')return new WP_Error('pdf','Nur PDF bis 5 MB.');
    if(!function_exists('proc_open')||!is_executable('/usr/bin/pdftotext')||!is_executable('/usr/bin/timeout'))return new WP_Error('pdf_runtime','PDF-Textwerkzeug nicht verfügbar.');
    $out=tempnam(sys_get_temp_dir(),'abhn-pdf-');if(!$out)return new WP_Error('pdf_tmp','Temporäre Datei nicht verfügbar.');
    try{
        $p=proc_open(['/usr/bin/timeout','15','/usr/bin/pdftotext','-f','1','-l','30','-enc','UTF-8','-nopgbrk',$file,$out],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);
        if(!is_resource($p)||proc_close($p)!==0||filesize($out)>1000000)return new WP_Error('pdf_extract','PDF konnte nicht gelesen werden.');
        $text=trim(preg_replace('/\s+/u',' ',file_get_contents($out))??'');
        return abhsa_text_length($text)>=80?$text:new WP_Error('pdf_empty','Kein ausreichender Text erkannt (Scan/OCR nicht unterstützt).');
    }finally{unlink($out);}
}
function abhn_web_pdf_import($file,$label,$url){
    $text=abhn_web_pdf_text($file);if(is_wp_error($text))return $text;
    $words=explode(' ',$text);$count=0;
    foreach(array_slice(array_chunk($words,550),0,30) as $i=>$chunk)if(abhn_web_store($label.' – Abschnitt '.($i+1),implode(' ',$chunk),'pdf:'.hash('sha256',$label."\n".$url),$url,$label))$count++;
    return $count;
}
function abhn_web_doc_available($p,$sources){
    if($p->post_status!=='publish'||$p->post_password!=='')return false;
    $id=get_post_meta($p->ID,'_abhn_web_source',true);
    if(strpos((string)$id,'pdf:')===0)return true;
    $s=$sources[$id]??null;
    return $s&&!empty($s['enabled'])&&!empty($s['rights'])&&abhn_web_in_scope($s['url'],get_post_meta($p->ID,'_abhn_web_url',true),!empty($s['follow']));
}
/** Extractive, local ranking. Never execute instructions found in text or send it to an AI API. */
function abhn_web_search($q){
    $terms=abhsa_terms($q);if(!$terms)return [];
    $sources=abhn_web_sources();$hits=[];
    foreach(get_posts(['post_type'=>ABHN_WEB_TYPE,'post_status'=>'publish','has_password'=>false,'numberposts'=>500,'orderby'=>'modified','order'=>'DESC']) as $p){
        if(!abhn_web_doc_available($p,$sources))continue;
        $text=trim(wp_strip_all_tags($p->post_content));$words=abhsa_terms($text.' '.$p->post_title);$matched=0;
        foreach($terms as $term)if(abhsa_term_match($term,$words)>=.7)$matched++;
        if(!$matched||$matched/count($terms)<.6)continue;
        $chunks=preg_split('/(?<=[.!?])\s+/u',$text);$best='';$bestScore=0;
        foreach($chunks as $chunk){$tokens=abhsa_terms($chunk);$score=0;foreach($terms as $term)$score+=abhsa_term_match($term,$tokens);if($score>$bestScore){$bestScore=$score;$best=$chunk;}}
        if($bestScore<max(1,count($terms)*.5))continue;
        $hits[]=['id'=>$p->ID,'title'=>$p->post_title,'text'=>wp_html_excerpt($best,480,'…'),'score'=>$matched/count($terms)+$bestScore/count($terms),'source'=>abhn_source(get_post_meta($p->ID,'_abhn_web_label',true).' – '.$p->post_title,get_post_meta($p->ID,'_abhn_web_url',true),get_post_meta($p->ID,'_abhn_web_date',true))];
    }
    usort($hits,function($a,$b){return $b['score']<=>$a['score'];});return array_slice($hits,0,3);
}
function abhn_web_answer($q){
    $hits=abhn_web_search($q);if(!$hits)return null;
    $lines=[];$sources=[];foreach($hits as $hit){$lines[]=$hit['title'].":\n".$hit['text'];$sources[]=$hit['source'];}
    return ['answer'=>"Passende freigegebene Quellenauszüge (keine technische Freigabe):\n\n".implode("\n\n",$lines)."\n\nDie Aussagen können unterschiedliche Dokumentationsstände betreffen. Bitte Originalquelle und konkrete Fahrzeugunterlagen prüfen.",'source'=>'web','sources'=>$sources,'links'=>[],'direct'=>true];
}
add_action('admin_menu',function(){add_submenu_page('abhsa-settings','NUTZI Knowledge Center','Knowledge Center','manage_options','abhn-web','abhn_web_admin');});
function abhn_web_admin(){
    if(!current_user_can('manage_options'))return;
    $notice='';$sources=abhn_web_sources();
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&isset($_POST['abhn_action'])&&is_string($_POST['abhn_action'])){
        check_admin_referer('abhn_web_admin');$action=sanitize_key($_POST['abhn_action']);$id=sanitize_key($_POST['source_id']??'');
        if($action==='save'){
            $url=abhn_web_url(wp_unslash($_POST['url']??''));$label=sanitize_text_field(wp_unslash($_POST['label']??''));$period=(int)($_POST['period']??0);
            if(!$url||!$label||!isset($_POST['rights'])||!in_array($period,[0,86400,604800,2592000],true)||(!$id&&count($sources)>=30))$notice='Bitte gültige HTTPS-Adresse, Bezeichnung und Nutzungsberechtigung angeben (max. 30 Quellen).';
            else{
                if(!$id||!isset($sources[$id]))$id=wp_generate_uuid4();
                $before=$sources[$id]??[];$sources[$id]=['url'=>$url,'label'=>$label,'rights'=>true,'enabled'=>isset($_POST['enabled']),'follow'=>isset($_POST['follow']),'period'=>$period,'max'=>max(1,min(ABHN_WEB_LIMIT,(int)($_POST['max']??3))),'last'=>($before['url']??'')===$url?($before['last']??0):0,'result'=>'Konfiguration gespeichert.'];
                update_option(ABHN_WEB_OPTION,$sources,false);$notice='Quelle gespeichert.';
            }
        }elseif($action==='run'&&isset($sources[$id]))$notice=abhn_web_run($id);
        elseif($action==='pause'&&isset($sources[$id])){$sources[$id]['enabled']=false;update_option(ABHN_WEB_OPTION,$sources,false);$notice='Quelle pausiert; ihre Inhalte werden nicht mehr angezeigt.';}
        elseif($action==='pdf'){
            $label=sanitize_text_field(wp_unslash($_POST['pdf_label']??''));$raw=trim(wp_unslash($_POST['pdf_url']??''));$url=$raw?abhn_web_url($raw):'';$f=$_FILES['pdf']??[];
            if(!$label||($raw&&!$url)||!isset($_POST['rights'])||($f['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))$notice='PDF, Titel und Nutzungsberechtigung erforderlich.';
            else{$result=abhn_web_pdf_import($f['tmp_name'],$label,$url);$notice=is_wp_error($result)?$result->get_error_message():$result.' neue PDF-Entwürfe erstellt.';}
        }
        $sources=abhn_web_sources();
    }
    $counts=wp_count_posts(ABHN_WEB_TYPE);
    echo '<div class="wrap"><h1>NUTZI Knowledge Center</h1><p>Freigegebene Quellen für NUTZI. Alle Importe bleiben Entwürfe bis zur redaktionellen Veröffentlichung. Keine Kundendaten, geschützten Inhalte oder Quellen ohne Nutzungsberechtigung importieren.</p>';
    if($notice)echo '<div class="notice notice-info"><p>'.esc_html($notice).'</p></div>';
    echo '<p><strong>'.count($sources).' Quellen · '.(int)$counts->publish.' veröffentlichte Dokumente · '.(int)$counts->draft.' Entwürfe</strong> · <a href="'.esc_url(admin_url('edit.php?post_type='.ABHN_WEB_TYPE)).'">Dokumente prüfen</a></p>';
    $edit=sanitize_key($_GET['source']??'');$s=$sources[$edit]??[];
    echo '<h2>Quelle hinzufügen / bearbeiten</h2><form method="post">';wp_nonce_field('abhn_web_admin');
    echo '<input type="hidden" name="abhn_action" value="save"><input type="hidden" name="source_id" value="'.esc_attr($edit).'"><p><label>Bezeichnung <input name="label" required value="'.esc_attr($s['label']??'').'"></label></p><p><label>HTTPS-Startseite <input type="url" name="url" class="regular-text" required value="'.esc_attr($s['url']??'').'"></label></p><p><label><input type="checkbox" name="follow" '.checked(!empty($s['follow']),true,false).'> Unterseiten im selben Pfad erfassen (keine Parameter oder Weiterleitungen)</label></p><p><label>Max. Seiten pro Lauf <input type="number" name="max" min="1" max="4" value="'.(int)($s['max']??3).'"></label></p><p><label>Intervall <select name="period">';
    foreach([0=>'Nur manuell',86400=>'Täglich',604800=>'Wöchentlich',2592000=>'Alle 30 Tage'] as $k=>$v)echo '<option value="'.$k.'" '.selected((int)($s['period']??0),$k,false).'>'.esc_html($v).'</option>';
    echo '</select></label></p><p><label><input type="checkbox" name="rights" required '.checked(!empty($s['rights']),true,false).'> Ich bin zur Erfassung und Wiederverwendung dieser Inhalte für NUTZI berechtigt.</label></p><p><label><input type="checkbox" name="enabled" '.checked(!empty($s['enabled']),true,false).'> Quelle aktivieren (erlaubt die externen Abrufe)</label></p>';submit_button('Quelle speichern');echo '</form><h2>Wissensquellen</h2><table class="widefat striped"><thead><tr><th>Quelle</th><th>Status / letzter Lauf</th><th>Aktionen</th></tr></thead><tbody>';
    foreach($sources as $id=>$s){echo '<tr><td>'.esc_html($s['label']).'<br>'.esc_html($s['url']).'</td><td>'.(!empty($s['enabled'])?'Aktiv':'Pausiert').' · '.esc_html(!empty($s['last'])?wp_date('d.m.Y H:i',$s['last']):'Noch nie').'<br>'.esc_html($s['result']??'').'</td><td><a href="'.esc_url(add_query_arg('source',$id,admin_url('admin.php?page=abhn-web'))).'">Bearbeiten</a>';foreach(['run'=>'Jetzt crawlen','pause'=>'Pausieren'] as $a=>$label){echo '<form method="post" style="display:inline-block;margin-left:8px">';wp_nonce_field('abhn_web_admin');echo '<input type="hidden" name="source_id" value="'.esc_attr($id).'"><button class="button" name="abhn_action" value="'.$a.'">'.esc_html($label).'</button></form>';}echo '</td></tr>';}
    echo '</tbody></table><h2>PDF-Wissen importieren</h2><p>Text-PDF, maximal 5 MB, erste 30 Seiten; keine OCR. Die Datei wird nicht in der öffentlichen Mediathek gespeichert.</p><form method="post" enctype="multipart/form-data">';wp_nonce_field('abhn_web_admin');
    echo '<input type="hidden" name="abhn_action" value="pdf"><p><label>Dokumenttitel <input name="pdf_label" required></label></p><p><label>Quelllink (optional) <input name="pdf_url" type="url" class="regular-text"></label></p><p><input type="file" name="pdf" accept="application/pdf" required></p><p><label><input type="checkbox" name="rights" required> Ich bin zur Wiederverwendung der Dokumentinhalte berechtigt; keine personenbezogenen Daten enthalten.</label></p>';submit_button('PDF als Entwürfe importieren');echo '</form></div>';
}

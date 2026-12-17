<?php
/** Local extraction and editorial quality functions; no external AI or question storage. */
defined('ABSPATH') || exit;
const ABHN_QUALITY_VERSION='3';
function abhn_quality_utf8($html,$content_type=''){
    if(!is_string($html))return '';
    $encoding='';
    if(preg_match('/charset\s*=\s*["\']?([a-z0-9_-]+)/i',$content_type,$m))$encoding=strtolower($m[1]);
    elseif(preg_match('/<meta\b[^>]*charset\s*=\s*["\']?([a-z0-9_-]+)/i',substr($html,0,8192),$m))$encoding=strtolower($m[1]);
    $valid=preg_match('//u',$html)===1;
    if(!$valid){
        $enc=in_array($encoding,['iso-8859-1','latin1','windows-1252','cp1252'],true)?'Windows-1252':($encoding===''?'Windows-1252':'');
        if(!$enc||!function_exists('iconv'))return '';
        $html=iconv($enc,'UTF-8',$html);if(!is_string($html)||!preg_match('//u',$html))return '';
    }
    // libxml's HTML parser must not obey legacy declarations after converting to UTF-8.
    $html=preg_replace('/<meta\b[^>]*(?:charset\s*=|http-equiv\s*=\s*["\']?content-type)[^>]*>/i','',$html);
    return is_string($html)?$html:'';
}
function abhn_quality_clean($text){
    $text=str_replace(["\xC2\xA0","\r\n","\r"],[' ',"\n","\n"],(string)$text);
    $text=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$text)??'';
    $text=preg_replace('/[\p{Zs}\t]+/u',' ',$text)??'';
    $text=preg_replace('/ *\n */u',"\n",$text)??'';
    return trim(preg_replace('/\n{3,}/u',"\n\n",$text)??'');
}
function abhn_quality_dom_text($node){
    if($node->nodeType===XML_TEXT_NODE)return $node->nodeValue;
    if($node->nodeType!==XML_ELEMENT_NODE&&$node->nodeType!==XML_DOCUMENT_NODE)return '';
    $tag=strtolower($node->nodeName);
    if(in_array($tag,['script','style','nav','footer','header','aside','form','noscript','svg','template','button','iframe','object','canvas'],true))return '';
    if($node->nodeType===XML_ELEMENT_NODE){
        if($node->hasAttribute('hidden')||strtolower($node->getAttribute('aria-hidden'))==='true'||in_array(strtolower($node->getAttribute('role')),['navigation','banner','contentinfo','complementary','search'],true))return '';
        $attrs=$node->getAttribute('id').' '.$node->getAttribute('class');
        if(preg_match('/(?:^|[\s_-])(?:cookie(?:banner|consent)?|breadcrumb|navigation|sidebar|footer|menubar|share-buttons|social-share|skiplink)(?:$|[\s_-])/i',$attrs))return '';
    }
    if($tag==='br')return "\n";
    $content='';foreach($node->childNodes as $child)$content.=abhn_quality_dom_text($child);
    if(in_array($tag,['p','div','section','article','main','li','dt','dd','h1','h2','h3','h4','h5','h6','tr','blockquote','ul','ol','dl'],true))return "\n".$content."\n";
    if(in_array($tag,['td','th'],true))return $content.' | ';
    return $content;
}
function abhn_quality_extract($html,$url,$content_type=''){
    if(!class_exists('DOMDocument')||!is_string($html)||strlen($html)>524288)return null;
    $html=abhn_quality_utf8($html,$content_type);if(!$html)return null;
    $dom=new DOMDocument();$prior=libxml_use_internal_errors(true);
    try{$ok=$dom->loadHTML('<?xml encoding="UTF-8"><meta charset="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);}finally{libxml_clear_errors();libxml_use_internal_errors($prior);}
    if(!$ok)return null;$xp=new DOMXPath($dom);$nofollow=false;
    foreach($xp->query('//meta[@name]') as $m)if(in_array(strtolower($m->getAttribute('name')),['robots','nutzi'],true)){
        if(preg_match('/\b(noindex|noarchive|nosnippet|none)\b/i',$m->getAttribute('content')))return null;
        if(preg_match('/\bnofollow\b/i',$m->getAttribute('content')))$nofollow=true;
    }
    $title=trim($xp->evaluate('string(//title)'))?:$url;$node=null;
    // The German federal law portal exposes the actual norm in .jnhtml rather than <main>.
    $selectors=['//div[contains(concat(" ",normalize-space(@class)," ")," jnhtml ")]','//main','//*[@role="main"]','//article','//*[@id="content"]','//*[@id="main-content"]','//body'];
    foreach($selectors as $selector){$candidate=$xp->query($selector)->item(0);if($candidate&&abhsa_text_length(trim($candidate->textContent))>=80){$node=$candidate;break;}}
    if(!$node)return null;$text=abhn_quality_clean(abhn_quality_dom_text($node));
    if(abhsa_text_length($text)<80)return null;
    $limit=48000;$truncated=abhsa_text_length($text)>$limit;
    if($truncated)$text=wp_html_excerpt($text,$limit,'');
    $links=[];
    if(!$nofollow)foreach($node->getElementsByTagName('a') as $a){if(preg_match('/\bnofollow\b/i',$a->getAttribute('rel')))continue;$u=abhn_web_absolute($url,$a->getAttribute('href'));if($u)$links[$u]=$u;if(count($links)>=100)break;}
    return ['title'=>wp_html_excerpt(sanitize_text_field($title),160,''),'text'=>$text,'links'=>array_values($links),'truncated'=>$truncated];
}
function abhn_quality_topics(){return [
    'ladung'=>'Ladungssicherung','gewicht'=>'Gewicht & Nutzlast','zulassung'=>'Zulassung & Umbau','abmessung'=>'Abmessungen','fahrerlaubnis'=>'Fahrerlaubnis','kuehlung'=>'Kühltechnik','einrichtung'=>'Fahrzeugeinrichtung','elektrik'=>'Elektrik & Energie','antrieb'=>'Antrieb & Fahrgestell','vertrieb'=>'Verkauf & Training','sonstige'=>'Sonstiges'
];}
function abhn_quality_topic($text){
    $n=abhsa_normalize(wp_html_excerpt($text,1600,''));
    $map=['ladung'=>'ladungssicherung|zurr|ladung','gewicht'=>'achslast|gesamtgewicht|nutzlast|gesamtmasse|leergewicht','zulassung'=>'betriebserlaubnis|zulassung|typgenehmigung|umbau','abmessung'=>'abmessung|fahrzeughoehe|fahrzeugbreite|fahrzeuglaenge|radstand','fahrerlaubnis'=>'fahrerlaubnis|fuehrerschein','kuehlung'=>'kuehl|temperatur|pharma','einrichtung'=>'fahrzeugeinrichtung|regalsystem|werkstattausbau','elektrik'=>'elektrik|batterie|stromversorgung|wechselrichter','antrieb'=>'antrieb|fahrgestell|motor','vertrieb'=>'training|schulung|verkauf|angebot'];
    foreach($map as $key=>$pattern)if(preg_match('/'.$pattern.'/',$n))return $key;
    return 'sonstige';
}
function abhn_quality_flags($text,$truncated=false){
    $flags=[];if($truncated)$flags[]='Import abgeschnitten';
    if(strpos($text,"\xEF\xBF\xBD")!==false||preg_match('/\b[[:alpha:]]+\?[[:alpha:]]+\b/u',$text))$flags[]='Möglicher Zeichenkodierungsfehler';
    if(preg_match('/zum Seitenanfang|Impressum Datenschutz|Barrierefreiheitserklärung Feedback|\/\/\s*-->/iu',$text))$flags[]='Navigations- oder Skriptreste';
    if(abhsa_text_length(trim($text))<80)$flags[]='Zu wenig Inhalt';
    return $flags;
}
/** Search passages, not arbitrary 480-character fragments; explicit section references are retained. */
function abhn_quality_sections($text){
    $text=abhn_quality_clean($text);$paragraphs=preg_split('/\n+|(?<=[.!?])\s+(?=[\p{Lu}§])/u',$text,-1,PREG_SPLIT_NO_EMPTY)?:[];
    $parts=[];$buf='';
    foreach($paragraphs as $p){
        $p=trim($p);if($p==='')continue;
        if(abhsa_text_length($p)>850){
            if($buf!==''){$parts[]=$buf;$buf='';}
            $words=preg_split('/\s+/u',$p,-1,PREG_SPLIT_NO_EMPTY)?:[];$chunk='';
            foreach($words as $w){if(abhsa_text_length($chunk.' '.$w)>700&&$chunk!==''){$parts[]=$chunk.' …';$chunk='…';}$chunk.=($chunk?' ':'').$w;}
            if($chunk)$parts[]=$chunk;continue;
        }
        if($buf!==''&&abhsa_text_length($buf.' '.$p)>850){$parts[]=$buf;$buf='';}
        $buf.=($buf?"\n":'').$p;
    }
    if($buf)$parts[]=$buf;
    return array_slice($parts,0,120);
}
function abhn_quality_lawref($q){
    $n=abhsa_normalize($q);
    if(preg_match('/\b(\d{1,3}[a-z]?)\s+(stvo|stvzo|fev|fzv)\b/',$n,$m))return [$m[2],$m[1]];
    if(preg_match('/\b(stvo|stvzo|fev|fzv)\s+(\d{1,3}[a-z]?)\b/',$n,$m))return [$m[1],$m[2]];
    return [];
}
function abhn_quality_match($q,$title,$text,$priority=2){
    $terms=abhsa_terms($q);if(!$terms)return null;
    $ref=abhn_quality_lawref($q);$docref=abhn_quality_lawref($title);
    if($ref&&$ref!==$docref)return null;
    if($ref){$terms=array_values(array_diff($terms,[$ref[0],$ref[1],'paragraf','paragraph','besagt','laut','gemaess','regelt','bedeutet','steht','inhalt','vorschrift']));if(!$terms){$first=abhn_quality_sections($text)[0]??'';return $first?['text'=>wp_html_excerpt($first,850,'…'),'score'=>3.0]:null;}}
    $terms=array_slice($terms,0,20);$titleterms=abhsa_terms($title);$best=null;$bestscore=0;
    foreach(abhn_quality_sections($text) as $section){
        $words=abhsa_terms($section);$match=0;$titlematch=0;
        foreach($terms as $term){$match+=abhsa_term_match($term,$words);$titlematch+=abhsa_term_match($term,$titleterms);}
        $coverage=($match+.45*$titlematch)/count($terms);
        if($match<.7||(!$ref&&$coverage<.58))continue;
        $score=$coverage+($ref?2:0)+min(3,max(1,(int)$priority))*.035;
        if($score>$bestscore){$bestscore=$score;$best=$section;}
    }
    if(!$best)return null;
    return ['text'=>wp_html_excerpt($best,850,'…'),'score'=>$bestscore];
}
/** Bounded, coarse activity counters. No question text, IP or other identifiers. */
function abhn_quality_note_gap($q){
    if(get_transient('abhn_gap_sample_gate'))return;
    set_transient('abhn_gap_sample_gate',1,60);
    $data=get_option('abhn_gap_counts_v1',[]);if(!is_array($data)||($data['month']??'')!==gmdate('Y-m'))$data=['month'=>gmdate('Y-m'),'counts'=>[]];
    $topic=abhn_quality_topic($q);$data['counts'][$topic]=min(100000,(int)($data['counts'][$topic]??0)+1);
    update_option('abhn_gap_counts_v1',$data,false);
}
function abhn_quality_source_allowed($p,$sources){
    if(!$p||$p->post_type!==ABHN_WEB_TYPE||$p->post_password!=='')return false;
    $id=(string)get_post_meta($p->ID,'_abhn_web_source',true);
    if(strpos($id,'pdf:')===0)return true;
    $s=$sources[$id]??null;
    return $s&&!empty($s['enabled'])&&!empty($s['rights'])&&abhn_web_in_scope($s['url'],get_post_meta($p->ID,'_abhn_web_url',true),!empty($s['follow']));
}
function abhn_quality_review_action($id,$expected,$confirmed){
    if(!current_user_can('manage_options')||!$confirmed)return 'Redaktionelle Bestätigung erforderlich.';
    $p=get_post($id);
    if(!$p||$p->post_status!=='draft'||!abhn_quality_source_allowed($p,abhn_web_sources()))return 'Entwurf oder aktive Nutzungsberechtigung fehlt.';
    if(!hash_equals(hash('sha256',$p->post_title."\n".$p->post_content),$expected))return 'Inhalt wurde geändert. Bitte erneut prüfen.';
    if(abhn_quality_flags($p->post_content,(bool)get_post_meta($id,'_abhn_web_truncated',true)))return 'Qualitätswarnung: bitte zunächst korrigieren bzw. vollständig importieren.';
    if((string)get_post_meta($id,'_abhn_web_quality_version',true)!==ABHN_QUALITY_VERSION)return 'Alter Import: bitte zunächst neu erfassen oder redaktionell bereinigen.';
    $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
    return is_wp_error($result)?$result->get_error_message():'Dokument freigegeben.';
}
function abhn_quality_dashboard(){
    $sources=abhn_web_sources();$counts=wp_count_posts(ABHN_WEB_TYPE);$faq=wp_count_posts('abhsa_faq');
    echo '<h2>Wissensqualität</h2><div style="display:flex;flex-wrap:wrap;gap:12px;margin:12px 0">';
    foreach(['Aktive Quellen'=>count(array_filter($sources,function($s){return !empty($s['enabled'])&&!empty($s['rights']);})),'Freigegebene Dokumente'=>(int)$counts->publish,'Dokumente zur Prüfung'=>(int)$counts->draft,'FAQ veröffentlicht'=>(int)$faq->publish,'FAQ-Entwürfe'=>(int)$faq->draft] as $label=>$value)echo '<div style="border:1px solid #c3c4c7;background:white;padding:13px 20px;min-width:135px"><strong style="font-size:24px">'.(int)$value.'</strong><br>'.esc_html($label).'</div>';
    echo '</div><h3>Redaktionelle Freigabe</h3><p>Entwürfe bleiben unsichtbar, bis ihre Inhalte und Quellen fachlich geprüft wurden. Aktualisierte Versionen werden nicht automatisch freigegeben.</p>';
    $docs=get_posts(['post_type'=>ABHN_WEB_TYPE,'post_status'=>'draft','numberposts'=>30,'orderby'=>'modified','order'=>'DESC']);
    foreach($docs as $p){
        $id=$p->ID;$text=wp_strip_all_tags($p->post_content);$flags=abhn_quality_flags($text,(bool)get_post_meta($id,'_abhn_web_truncated',true));$legacy=(string)get_post_meta($id,'_abhn_web_quality_version',true)!==ABHN_QUALITY_VERSION;
        if($legacy)$flags[]='Alter Import – Neuimport empfohlen';if(!abhn_quality_source_allowed($p,$sources))$flags[]='Quelle nicht aktiv oder nicht berechtigt';
        $topic=abhn_quality_topics()[abhn_quality_topic($p->post_title.' '.$text)];$url=get_post_meta($id,'_abhn_web_url',true);
        echo '<details style="border:1px solid #c3c4c7;background:white;padding:12px;margin:8px 0"><summary><strong>'.esc_html($p->post_title).'</strong> · '.esc_html($topic).' · '.count(abhn_quality_sections($text)).' Abschnitte · '.esc_html($flags?'Prüfhinweis':'Redaktionell prüfen').'</summary><p>'.esc_html($flags?implode(' · ',$flags):'Automatische Qualitätsprüfung ohne Auffälligkeit (keine fachliche Freigabe).').'</p><p>Quelle: <a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.esc_html($url?:get_post_meta($id,'_abhn_web_label',true)).'</a> · Erfasst '.esc_html(get_post_meta($id,'_abhn_web_date',true)).'</p><pre style="white-space:pre-wrap;max-height:300px;overflow:auto;background:#f6f7f7;padding:12px">'.esc_html($text).'</pre><p><a class="button" href="'.esc_url(get_edit_post_link($id)).'">Im Editor öffnen</a></p>';
        if(!$flags){echo '<form method="post">';wp_nonce_field('abhn_web_admin');echo '<input type="hidden" name="document_id" value="'.(int)$id.'"><input type="hidden" name="document_hash" value="'.esc_attr(hash('sha256',$p->post_title."\n".$p->post_content)).'"><label><input type="checkbox" name="review_confirmed" required> Inhalt und Quelle fachlich geprüft</label> <button class="button button-primary" name="abhn_action" value="approve_doc">Freigeben</button></form>';}
        echo '</details>';
    }
    if(!$docs)echo '<p>Keine Entwürfe vorhanden.</p>';
    $gaps=get_option('abhn_gap_counts_v1',[]);echo '<h3>Wissenslücken – grobe Monatsstatistik</h3><p>Nur fest definierte Themen, höchstens eine Stichprobe pro Minute. Keine Frageverläufe oder personenbezogenen Angaben.</p><ul>';
    foreach(($gaps['month']??'')===gmdate('Y-m')?(array)($gaps['counts']??[]):[] as $topic=>$n)if(isset(abhn_quality_topics()[$topic]))echo '<li>'.esc_html(abhn_quality_topics()[$topic]).': '.(int)$n.'</li>';
    if(empty($gaps['counts'])||($gaps['month']??'')!==gmdate('Y-m'))echo '<li>Noch keine Stichproben im aktuellen Monat.</li>';
    echo '</ul>';
}

<?php
defined('ABSPATH') || exit;
/** Local, deterministic retrieval: no outbound requests or question logging. */
function abhsa_normalize($s) {
    $s=abhsa_text_lower(wp_strip_all_tags($s));
    $s=strtr($s,array('ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss','Ä'=>'ae','Ö'=>'oe','Ü'=>'ue'));
    return trim(preg_replace('/[^a-z0-9]+/',' ',$s));
}
function abhsa_terms($s) {
    $stop=explode(' ','was wie wo wer wann warum welche welcher welches welchen kann koennen ich sie wir mir mich uns mein meine fuer zum zur von der die das den dem des ein eine einen einem einer ist sind hat haben mit auf in im an am zu bei und oder auch noch bitte gibt sich man ihr ihre abh solutions assist nutzi');
    $syn=array('schulung'=>'training','schulungen'=>'training','profitraining'=>'training','trainings'=>'training','kurs'=>'training','seminar'=>'training','werkstattwagen'=>'servicefahrzeug','servicewagen'=>'servicefahrzeug','kundendienst'=>'servicefahrzeug','regalsysteme'=>'regalsystem','kuehlwagen'=>'kuehlfahrzeug','kuehltransporter'=>'kuehlfahrzeug','preis'=>'kosten','preise'=>'kosten','kostet'=>'kosten','anmelden'=>'anmeldung','registrieren'=>'anmeldung','monatsspecial'=>'monatsangebot','monatsaktion'=>'monatsangebot');
    $out=array(); foreach(explode(' ',abhsa_normalize($s)) as $t){if(strlen($t)<3||in_array($t,$stop,true))continue;$out[]=$syn[$t]??$t;} return array_values(array_unique($out));
}
function abhsa_term_match($t,$words){
    if(in_array($t,$words,true))return 1.0;
    foreach($words as $w){if(strlen($t)>=5&&strlen($w)>=5&&(strpos($w,$t)===0||strpos($t,$w)===0))return .7;}
    if(strlen($t)>=5&&strlen($t)<=35)foreach($words as $w){if(abs(strlen($w)-strlen($t))<=1&&levenshtein($t,$w)===1)return .55;}
    return 0;
}
function abhsa_rank_faq($q){
    $terms=abhsa_terms($q); if(!$terms)return array(); $rank=array(); $normalized=abhsa_normalize($q);
    foreach(get_posts(array('post_type'=>'abhsa_faq','post_status'=>'publish','has_password'=>false,'numberposts'=>1000,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>true)) as $p){
        if($p->post_password!=='')continue; $answer=trim(wp_strip_all_tags($p->post_content)); if(!$answer)continue;
        $title=abhsa_terms($p->post_title.' '.get_post_meta($p->ID,'_abhn_keywords',true));$body=abhsa_terms($answer);$score=0;$matched=0;$titlehits=0;
        foreach($terms as $t){$a=abhsa_term_match($t,$title);$b=abhsa_term_match($t,$body);$score+=4*$a+$b;if(max($a,$b)>=.55)$matched++;if($a>=.55)$titlehits++;}
        $coverage=$matched/count($terms);$score=($score/count($terms))*($coverage);
        if($normalized===abhsa_normalize($p->post_title))$score+=20;
        if($titlehits===0||$coverage<.45||$score<1.6)continue;
        $rank[]=array('id'=>$p->ID,'title'=>$p->post_title,'answer'=>$answer,'score'=>$score);
    }
    usort($rank,function($a,$b){return $b['score']<=>$a['score'];});return array_slice($rank,0,6);
}
function abhsa_local_answer($q,$o,$context=[]){
    $n=abhsa_normalize($q);$links=array();$answer='';$direct=false;$source='local';$sources=[];
    $link=function($label,$key)use($o){return array('label'=>$label,'url'=>home_url($o[$key]));};
    if(preg_match('/\b(angebot des monats|monatsangebot|monatsaktion|monatsspecial|angebot im monat)\b/',$n)){
        $ctx=abhsa_offer_context(); $answer='Das aktuelle Angebot des Monats finden Sie auf unserer Angebotsseite. Dort erhalten Sie die veröffentlichten Details; Preis und Verfügbarkeit bitte direkt prüfen.';
        if(is_array($ctx)&&!empty($ctx['title'])&&is_string($ctx['title'])){$answer='Aktuelles Angebot: '.sanitize_text_field($ctx['title']).'.';if(!empty($ctx['description'])&&is_string($ctx['description']))$answer.=' '.sanitize_textarea_field($ctx['description']);}
        if(is_array($ctx) && isset($ctx['active']) && !$ctx['active']) { $answer='Aktuell ist kein Monatsangebot für NUTZI freigegeben. Entdecken Sie unsere Fahrzeuglösungen oder fragen Sie direkt bei ABH nach.'; $links[]=$link('Fahrzeugfinder öffnen','vehicles_url'); } elseif(!empty($ctx['url'])) { $links[]=array('label'=>'Angebotenes Fahrzeug ansehen','url'=>esc_url_raw($ctx['url'])); } else { $links[]=$link('Angebot des Monats ansehen','offer_url'); } $direct=true;
    }elseif(preg_match('/\b(training|profitraining|schulung|seminar|kurs)\b/',$n)&&preg_match('/\b(termin|termine|wann|wo|anmeldung|anmelden|datum|schwerin)\b/',$n)){
        $answer='Die aktuellen Termine, Veranstaltungsorte und Anmeldemöglichkeiten finden Sie beim ABH-Profitraining. Bitte wählen Sie dort die gewünschte Veranstaltung.';$links[]=$link('Zum Profitraining','training_url');$direct=true;
    }elseif(preg_match('/\b(fahrzeugfinder|fahrzeuge finden|fahrzeug suchen|fahrzeuge ansehen)\b/',$n)){
        $answer='Im Fahrzeugfinder finden Sie die veröffentlichten Fahrzeuglösungen. Wählen Sie dort das passende Angebot oder lassen Sie sich persönlich beraten.';$links[]=$link('Fahrzeugfinder öffnen','vehicles_url');$direct=true;
    }else{
        if(function_exists('abhn_quality_lawref')&&abhn_quality_lawref($q)&&($web=abhn_web_answer($q))){$web['links'][]=$link('Kontakt zu ABH','home_contact_url');return $web;}
        if(function_exists('abhptc_nutzi_answer')&&($coach=abhptc_nutzi_answer($q,$context))){$coach['links'][]=$link('Kontakt zu ABH','home_contact_url');return $coach;}
        if(function_exists('abhn_expert_answer')){$expert=abhn_expert_answer($q,$context);if($expert){$expert['links'][]=$link('Kontakt zu ABH','home_contact_url');return $expert;}}
        $rank=abhsa_rank_faq($q);
        if($rank){$answer=$rank[0]['answer'];$source='knowledge';if(function_exists('abhn_faq_source'))$sources[] = abhn_faq_source($rank[0]['id'],$rank[0]['title']);}
        else{if(function_exists('abhn_web_answer')&&($web=abhn_web_answer($q))){$web['links'][]=$link('Kontakt zu ABH','home_contact_url');return $web;}$answer='Dazu habe ich keine ausreichend passende freigegebene Antwort gefunden. Geht es um Fahrzeuglösungen, Profitraining oder eine persönliche Beratung? Wählen Sie den passenden Einstieg.';$source='fallback';$links[]=$link('Fahrzeuglösungen','vehicles_url');$links[]=$link('Profitraining','training_url');}
    }
    if($direct&&function_exists('abhn_source'))foreach($links as $l)$sources[]=abhn_source($l['label'],$l['url']);$links[]=$link('Kontakt zu ABH','home_contact_url');return array('answer'=>$answer,'source'=>$source,'sources'=>$sources,'links'=>$links,'direct'=>$direct);
}

<?php
if (!defined('ABSPATH')) exit;
function abhpta_register(){
    register_post_type('abh_training_lesson',array('labels'=>array('name'=>'Academy-Lernmodule','singular_name'=>'Lernmodul','add_new_item'=>'Lernmodul anlegen','edit_item'=>'Lernmodul bearbeiten'),'public'=>false,'show_ui'=>true,'show_in_menu'=>'abhpt-cockpit','show_in_rest'=>false,'exclude_from_search'=>true,'rewrite'=>false,'query_var'=>false,'supports'=>array('title','editor','excerpt','thumbnail','revisions','page-attributes'),'capabilities'=>array_fill_keys(array('edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'),'manage_options'),'map_meta_cap'=>false));
}
add_action('init','abhpta_register');
function abhpta_topics(){return array('beratung'=>'Verkauf & Bedarfsermittlung','fahrzeug'=>'Fahrzeug & Aufbau','loesung'=>'Systemlösungen','praxis'=>'Praxis & Übergabe');}
function abhpta_meta($id,$key){return (string)get_post_meta($id,'_abhpta_'.$key,true);}
function abhpta_questions($raw){
    if(!is_string($raw)||strlen($raw)>40000)return array();
    $result=array();
    foreach(preg_split('/\r?\n/',trim($raw)) as $line){
        if(trim($line)==='')continue;
        $parts=array_map('trim',explode('|',$line));
        if(count($parts)!==6||in_array('', $parts,true)||!in_array($parts[4],array('1','2','3'),true)||count(array_unique(array_slice($parts,1,3)))!==3)return array();
        if(count($result)>=15)return array();
        $result[]=array('question'=>$parts[0],'options'=>array_slice($parts,1,3),'answer'=>(int)$parts[4]-1,'explanation'=>$parts[5]);
    }
    return $result;
}
function abhpta_public($p){
    return $p instanceof WP_Post&&$p->post_type==='abh_training_lesson'&&$p->post_status==='publish'&&$p->post_password===''&&trim($p->post_content)!==''&&isset(abhpta_topics()[abhpta_meta($p->ID,'topic')])&&count(abhpta_questions(abhpta_meta($p->ID,'quiz')))>=2;
}
// Read-only integration seam for a later NUTZI release; no automatic ingestion.
function abhpta_public_lessons(){
    return array_values(array_filter(get_posts(array('post_type'=>'abh_training_lesson','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'orderby'=>array('menu_order'=>'ASC','ID'=>'ASC'))),'abhpta_public'));
}
function abhpta_link($id=0){$url=add_query_arg('abhpt_view','academy',abhpt_pages()['overview']);return $id?add_query_arg('abhpta_lesson',absint($id),$url):$url;}
function abhpta_revision($p){return substr(hash('sha256',$p->post_title.'|'.$p->post_content.'|'.abhpta_meta($p->ID,'task').'|'.abhpta_meta($p->ID,'quiz')),0,20);}
function abhpta_key($p){return $p->ID.'-'.abhpta_revision($p);}
function abhpta_meta_box($p){
    wp_nonce_field('abhpta_save','abhpta_nonce');
    echo '<p><label> Themenwelt <select name="abhpta_topic">';foreach(abhpta_topics() as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected(abhpta_meta($p->ID,'topic'),$key,false).'>'.esc_html($label).'</option>';echo '</select></label></p>';
    echo '<p><label>Lernzeit in Minuten <input type="number" min="1" max="120" name="abhpta_minutes" value="'.esc_attr(abhpta_meta($p->ID,'minutes')?:'8').'"></label></p>';
    echo '<p><label>Niveau <select name="abhpta_level">';foreach(array('basis'=>'Grundlagen','vertiefung'=>'Vertiefung') as $k=>$label)echo '<option value="'.esc_attr($k).'" '.selected(abhpta_meta($p->ID,'level'),$k,false).'>'.esc_html($label).'</option>';echo '</select></label></p>';
    foreach(array('task'=>'Praxisaufgabe','materials'=>'Materialien (Titel | freigegebener HTTPS-Link, eine Zeile pro Material)','quiz'=>'Wissenstest (Frage | Antwort 1 | Antwort 2 | Antwort 3 | richtige Nummer 1–3 | Erklärung)') as $key=>$label)echo '<p><label>'.esc_html($label).'<textarea class="widefat" rows="'.($key==='quiz'?8:4).'" name="abhpta_'.esc_attr($key).'">'.esc_textarea(abhpta_meta($p->ID,$key)).'</textarea></label></p>';
    echo '<p>Mindestens zwei gültige Fragen erforderlich. Nur veröffentlichte, vollständige Module erscheinen. Keine technischen Freigaben oder Zertifikate ohne fachliche Prüfung.</p>';
}
add_action('add_meta_boxes_abh_training_lesson',function(){add_meta_box('abhpta-data','Lernmodul, Praxis und Wissenstest','abhpta_meta_box','abh_training_lesson','normal','high');});
add_action('save_post_abh_training_lesson',function($id){
    if(!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id)||!isset($_POST['abhpta_nonce'])||!is_string($_POST['abhpta_nonce'])||!wp_verify_nonce(wp_unslash($_POST['abhpta_nonce']),'abhpta_save'))return;
    foreach(array('topic','minutes','level','task','materials','quiz') as $key){
        if(!isset($_POST['abhpta_'.$key])||!is_string($_POST['abhpta_'.$key]))continue;
        $v=sanitize_textarea_field(wp_unslash($_POST['abhpta_'.$key]));
        if($key==='topic'&&!isset(abhpta_topics()[$v]))$v='';
        if($key==='minutes')$v=(string)max(1,min(120,(int)$v));
        if($key==='level'&&!in_array($v,array('basis','vertiefung'),true))$v='basis';
        update_post_meta($id,'_abhpta_'.$key,$v);
    }
});
add_action('admin_notices',function(){
    $screen=get_current_screen();if(!$screen||$screen->post_type!=='abh_training_lesson'||!current_user_can('manage_options'))return;
    $id=isset($_GET['post'])&&is_string($_GET['post'])?absint($_GET['post']):0;
    $p=$id?get_post($id):null;if($p&&$p->post_status==='publish'&&!abhpta_public($p))echo '<div class="notice notice-warning"><p>Dieses veröffentlichte Lernmodul ist noch unvollständig und im Frontend nicht sichtbar. Bitte Themenwelt, Lerninhalt und mindestens zwei gültige Fragen ergänzen.</p></div>';
});
function abhpta_materials($p){
    $html='';foreach(preg_split('/\r?\n/',abhpta_meta($p->ID,'materials')) as $line){$parts=explode('|',$line,2);if(count($parts)!==2)continue;$url=abhpt_url(trim($parts[1]));if($url&&trim($parts[0])!=='')$html.='<li><a href="'.esc_url($url).'">'.esc_html(trim($parts[0])).'</a></li>';}
    return $html?'<section class="abhpt-panel"><h3>Lernmaterialien</h3><ul>'.$html.'</ul></section>':'';
}
function abhpta_render_lesson($p){
    if(!abhpta_public($p))return '<div class="abhpt-panel"><h2>Lernmodul nicht verfügbar</h2>'.abhpt_button(abhpta_link(),'Zur Lernübersicht').'</div>';
    $qs=abhpta_questions(abhpta_meta($p->ID,'quiz'));$key=abhpta_key($p);
    $html=abhpt_button(abhpta_link(),'Zur Lernübersicht').'<header class="abhpt-hero"><div><p>'.esc_html(abhpta_topics()[abhpta_meta($p->ID,'topic')]).' · '.esc_html(max(1,(int)abhpta_meta($p->ID,'minutes'))).' Min.</p><h2>'.esc_html(get_the_title($p)).'</h2></div></header>';
    $html.='<section class="abhpt-panel">'.wpautop(wp_kses_post($p->post_content)).'</section>'.abhpt_section('Praxisaufgabe',abhpta_meta($p->ID,'task')).abhpta_materials($p);
    $html.='<section class="abhpt-panel"><h3>Wissenstest</h3><p>Beantworten Sie alle Fragen. Ab 75 % gilt die Übung als bestanden. Dies ist ein Selbsttest, kein offizieller Qualifikationsnachweis.</p><form class="abhpta-quiz" data-lesson="'.esc_attr($key).'">';
    foreach($qs as $i=>$q){$html.='<fieldset data-answer="'.esc_attr($q['answer']).'"><legend>'.esc_html(($i+1).'. '.$q['question']).'</legend>';
        foreach($q['options'] as $j=>$opt)$html.='<label><input type="radio" name="q'.esc_attr($i).'" value="'.esc_attr($j).'" required> '.esc_html($opt).'</label>';
        $html.='<p class="abhpta-explanation" hidden>'.esc_html($q['explanation']).'</p></fieldset>';
    }
    $html.='<label class="abhpta-store"><input type="checkbox" class="abhpta-remember"> Ergebnis freiwillig auf diesem Gerät merken</label><p class="abhpta-result" role="status" aria-live="polite"></p><button class="abhpt-btn primary" type="submit">Antworten auswerten</button><button type="reset" class="abhpt-btn">Neu versuchen</button></form><noscript>Für die Auswertung benötigen Sie JavaScript. Die Lerninhalte sind auch ohne JavaScript lesbar.</noscript></section>';
    return $html.(function_exists('abhptc_link')?'<section class="abhpt-panel"><h3>Das Gelernte anwenden</h3>'.abhpt_button(abhptc_link(),'Mit NUTZI üben',true).'</section>':'');
}
function abhpta_render(){
    wp_enqueue_script('abhpta-academy',ABHSP_URL.'assets/profitraining-academy.js',array(),ABHSP_VERSION,true);
    $id=absint(abhpt_query('abhpta_lesson'));if($id)return abhpta_render_lesson(get_post($id));
    $lessons=abhpta_public_lessons();$topic=abhpt_query('abhpta_topic');if(!isset(abhpta_topics()[$topic]))$topic='';
    $html='<header class="abhpt-hero"><div><h2>ABH Digital Academy</h2><p>Verkaufswissen für die Praxis. Lernen Sie in Ihrem Tempo – ohne Benutzerkonto.</p></div></header><div class="abhpt-panel"><h3>Ihr Lernfortschritt</h3><p class="abhpta-progress" role="status" data-total="'.esc_attr(count($lessons)).'">Lokal gespeicherte Ergebnisse werden hier angezeigt.</p><p>Ergebnisse bleiben ausschließlich auf diesem Browser, wenn Sie das Speichern aktivieren.</p><button type="button" class="abhpt-btn abhpta-clear">Gespeicherten Lernfortschritt löschen</button></div><div class="abhpt-years">'.abhpt_button(abhpta_link(),'Alle Themen',$topic==='');
    if(function_exists('abhptc_link'))$html.='</div><section class="abhpt-panel"><h3>Üben mit NUTZI</h3><p>Trainieren Sie Kundengespräche, erhalten Sie Feedback und entdecken Sie passende Lernmodule.</p>'.abhpt_button(abhptc_link(),'Lerncoach starten',true).'</section><div class="abhpt-years">';
    foreach(abhpta_topics() as $k=>$label)$html.=abhpt_button(add_query_arg('abhpta_topic',$k,abhpta_link()),$label,$topic===$k);
    $html.='</div><div class="abhpt-grid abhpta-grid">';
    $shown=0;foreach($lessons as $p){$k=abhpta_meta($p->ID,'topic');if($topic!==''&&$topic!==$k)continue;$shown++;$html.='<article class="abhpt-card" data-lesson="'.esc_attr(abhpta_key($p)).'">'.abhpt_image(get_post_thumbnail_id($p)).'<div class="abhpt-card-body"><p class="abhpt-meta">'.esc_html(abhpta_topics()[$k]).' · '.esc_html(max(1,(int)abhpta_meta($p->ID,'minutes'))).' Min. · '.(abhpta_meta($p->ID,'level')==='vertiefung'?'Vertiefung':'Grundlagen').'</p><h3>'.esc_html(get_the_title($p)).'</h3><p>'.esc_html($p->post_excerpt).'</p><p class="abhpta-state" role="status"></p>'.abhpt_button(abhpta_link($p->ID),'Lernmodul starten',true).'</div></article>';}
    if(!$shown)$html.='<p>In dieser Themenwelt sind noch keine Lernmodule veröffentlicht.</p>';
    // All current revision keys, including filtered-out modules, for correct progress counter.
    return $html.'</div><div hidden class="abhpta-keys" data-keys="'.esc_attr(wp_json_encode(array_map('abhpta_key',$lessons))).'"></div>';
}

// Original, brand-neutral starter content. Imported only by an explicitly approved deployment.
function abhpta_starters(){
    return array(
        array('slug'=>'bedarf-zuerst','title'=>'Kundenbedarf richtig ermitteln','excerpt'=>'Vom ersten Kundengespräch zu einem belastbaren Anforderungsprofil.','topic'=>'beratung','minutes'=>'8','level'=>'basis','order'=>10,
        'content'=>'<h3>Das Gespräch beginnt beim Einsatz</h3><p>Ein gutes Beratungsgespräch startet nicht mit der Lieblingsmarke oder einem vorhandenen Fahrzeug. Es startet mit der Arbeit, die der Kunde erledigen muss. Fragen Sie nach typischen Aufträgen, Transportgut, Einsatzort, Fahrprofil und den Personen, die das Fahrzeug nutzen.</p><h3>Wünsche und Anforderungen unterscheiden</h3><p>Ein Wunsch ist beispielsweise eine bevorzugte Ausstattungsvariante. Eine Anforderung beschreibt die Aufgabe, die das Fahrzeug erfüllen muss. Klären Sie, was zwingend, optional oder noch offen ist. Fragen Sie nach einem typischen und einem schwierigen Arbeitstag.</p><h3>Zusammenfassen und bestätigen</h3><p>Spiegeln Sie das Verständnis in eigenen Worten zurück. Dokumentieren Sie offene Fragen, statt Annahmen als Fakten ins Angebot zu übernehmen. Erst danach vergleichen Sie mögliche Fahrzeug- und Aufbaulösungen.</p>',
        'task'=>'Ein Handwerksbetrieb möchte einen Transporter ersetzen. Formulieren Sie fünf offene Fragen über Einsatz, Werkzeug, Material, Mitarbeiter und tägliche Abläufe. Sortieren Sie die Antworten in zwingend, optional und noch zu klären.',
        'quiz'=>"Was steht am Anfang eines Beratungsgesprächs? | Die tatsächlichen Arbeitsaufgaben erfragen | Sofort ein vorhandenes Fahrzeug anbieten | Eine Farbe auswählen | 1 | Der Einsatz bestimmt das Anforderungsprofil.\nWie behandeln Sie eine unklare Kundenanforderung? | Als bereits bestätigt dokumentieren | Rückfrage stellen und als offen kennzeichnen | Unbemerkt weglassen | 2 | Offene Punkte bleiben sichtbar bis der Kunde sie bestätigt.\nWas gehört ans Ende der Bedarfsermittlung? | Eine unkommentierte Preisliste | Ein Markenvergleich ohne Kriterien | Zusammenfassung und Bestätigung der Anforderungen | 3 | Ein bestätigtes Profil macht weitere Beratung nachvollziehbar."),
        array('slug'=>'fahrzeug-und-aufbau','title'=>'Fahrzeug und Aufbau gemeinsam denken','excerpt'=>'Die richtigen Fragen zur Abstimmung von Basisfahrzeug und Aufbau stellen.','topic'=>'fahrzeug','minutes'=>'10','level'=>'basis','order'=>20,
        'content'=>'<h3>Ein Fahrzeug erfüllt eine Arbeitsaufgabe</h3><p>Das Basisfahrzeug und der Aufbau sollten nicht isoliert betrachtet werden. Ermitteln Sie zuerst die erforderlichen Funktionen, beispielsweise Zugang zum Transportgut, Ladeprozess, Arbeitsfläche und Fahrzeugnutzung. Halten Sie auch Abmessungen oder Gewichte fest, wenn der Kunde verlässliche Angaben zur Verfügung hat.</p><h3>Planungswerte sind keine Freigabe</h3><p>Unterscheiden Sie Kundenangaben, dokumentierte Herstellerdaten und offene Planungswerte. Eine Produktempfehlung oder ein Fahrzeugfinder-Treffer ersetzt keine bestätigte technische Kompatibilität. Fordern Sie konkrete Unterlagen von Fahrzeug- und Aufbauhersteller an.</p><h3>Übergabe an Fachpartner</h3><p>Übergeben Sie den bestätigten Bedarf inklusive offener Fragen an die zuständigen Fachpartner. Halten Sie deren Rückmeldungen nachvollziehbar fest. Versprechen Sie keine technische Eignung, solange sie nicht überprüft wurde.</p>',
        'task'=>'Ein Kunde benötigt ein Fahrzeug zur täglichen Materialauslieferung. Erstellen Sie eine kurze Aufgabenbeschreibung und eine Liste der noch zu prüfenden Fahrzeug- und Aufbaudaten. Markieren Sie jede Information als bestätigt oder offen.',
        'quiz'=>"Wann gilt eine Aufbaukompatibilität als geklärt? | Wenn ein ähnliches Fahrzeug online gezeigt wird | Wenn zuständige Fachpartner sie anhand konkreter Daten bestätigen | Sobald der Kunde zustimmt | 2 | Technische Freigaben müssen auf konkreten, verifizierten Angaben beruhen.\nWas ist ein offener Planungswert? | Ein noch nicht bestätigter Wert | Ein verbindlicher Herstellerwert | Eine zugesicherte Produkteigenschaft | 1 | Planungswerte müssen überprüft werden.\nWelche Informationen sollen an den Aufbaupartner gehen? | Nur die Wunschfarbe | Nur ein Preisziel | Bestätigter Einsatzbedarf und offene Prüfungen | 3 | Das schafft eine nachvollziehbare Grundlage für die fachliche Abstimmung."),
        array('slug'=>'systemloesung-beraten','title'=>'Systemlösungen statt Einzelprodukte beraten','excerpt'=>'Zubehör und Einrichtung anhand des Arbeitsablaufs auswählen.','topic'=>'loesung','minutes'=>'8','level'=>'basis','order'=>30,
        'content'=>'<h3>Arbeitsabläufe verstehen</h3><p>Fahrzeugeinrichtung und Zubehör sollen den tatsächlichen Arbeitsablauf unterstützen. Gehen Sie den Weg vom Beladen über den Einsatz bis zum Entladen mit dem Kunden durch. Welche Gegenstände werden häufig verwendet? Welche Arbeitsschritte kosten Zeit? Was soll sich gegenüber dem bisherigen Fahrzeug verbessern?</p><h3>Optionen nachvollziehbar vergleichen</h3><p>Erstellen Sie eine kleine Auswahl, deren Unterschiede sich auf den bestätigten Bedarf beziehen. Beschreiben Sie Nutzen, offene Voraussetzungen und mögliche Einschränkungen. Trennen Sie Herstellerangaben von eigenen Einschätzungen.</p><h3>Gemeinsam entscheiden</h3><p>Besprechen Sie, welche Fragen mit Systempartnern geklärt werden müssen. Dokumentieren Sie Alternativen und die Entscheidung des Kunden. Eine Option, deren Eignung noch ungeklärt ist, bleibt als Prüfpunkt gekennzeichnet.</p>',
        'task'=>'Ein Servicetechniker möchte Werkzeuge schneller finden. Beschreiben Sie seinen heutigen Ablauf und zwei mögliche Lösungsrichtungen, ohne eine konkrete technische Kompatibilität anzunehmen. Nennen Sie die noch benötigten Partnerinformationen.',
        'quiz'=>"Woran orientiert sich die Auswahl einer Einrichtung? | Am teuersten verfügbaren Produkt | An der Farbe des Fahrzeugs | An den bestätigten Arbeitsabläufen | 3 | Die Einrichtung soll den täglichen Einsatz unterstützen.\nWie vergleichen Sie Lösungen? | Nutzen, Voraussetzungen und offene Fragen gegenüberstellen | Ausschließlich Produktnamen nennen | Nur die Marge vergleichen | 1 | Ein nachvollziehbarer Vergleich hilft dem Kunden, informiert zu entscheiden.\nWie behandeln Sie ungeklärte Eignung? | Als sichere Eigenschaft ausgeben | Als Prüfpunkt für den Fachpartner kennzeichnen | Den Kunden nicht informieren | 2 | Ungeklärte Eignung darf nicht als bestätigt dargestellt werden."),
        array('slug'=>'beratung-dokumentieren','title'=>'Beratung dokumentieren und sauber übergeben','excerpt'=>'Aus dem Gespräch eine klare, überprüfbare nächste Aktion machen.','topic'=>'praxis','minutes'=>'7','level'=>'basis','order'=>40,
        'content'=>'<h3>Ein verständliches Beratungsprotokoll</h3><p>Fassen Sie das Kundenanliegen, bestätigte Anforderungen und diskutierte Optionen in einer kurzen, verständlichen Übersicht zusammen. Eine gute Dokumentation zeigt auch, was noch nicht entschieden ist. Schreiben Sie so, dass ein anderer Verkäufer oder Fachpartner den Vorgang übernehmen kann.</p><h3>Verantwortlichkeiten vereinbaren</h3><p>Notieren Sie für jeden Prüfpunkt, wer ihn klärt und bis wann eine Rückmeldung geplant ist. Vereinbaren Sie den nächsten Kontakt mit dem Kunden. Ein konkreter Termin oder eine klare Aufgabe ist hilfreicher als ein unverbindliches Versprechen.</p><h3>Vor dem Angebot noch einmal prüfen</h3><p>Vergleichen Sie die geplante Lösung mit dem bestätigten Bedarf. Prüfen Sie die aufgelisteten Annahmen und offenen Punkte. Korrigieren Sie Abweichungen und erläutern Sie dem Kunden relevante Änderungen nachvollziehbar.</p>',
        'task'=>'Erstellen Sie aus einem fiktiven Beratungsgespräch eine kurze Übergabe: Kundenbedarf, bestätigte Anforderungen, offene Punkte, verantwortliche Personen und nächste Schritte.',
        'quiz'=>"Was gehört in ein Beratungsprotokoll? | Nur der Endpreis | Bedarf, bestätigte Anforderungen und offene Punkte | Nur die Telefonnummer des Verkäufers | 2 | Die Dokumentation macht den Beratungsstand nachvollziehbar.\nWas hilft bei offenen Prüfpunkten? | Verantwortliche Person und Rückmeldetermin vereinbaren | Den Punkt aus der Dokumentation streichen | Stillschweigend eine Lösung versprechen | 1 | Zuständigkeit und Termin unterstützen die Weiterbearbeitung.\nWas prüfen Sie vor dem Angebot? | Nur die Überschrift | Ob der Kunde den Verkäufer kennt | Abgleich mit den bestätigten Anforderungen und offenen Punkten | 3 | So lassen sich Abweichungen vor einer Zusage erkennen.")
    );
}

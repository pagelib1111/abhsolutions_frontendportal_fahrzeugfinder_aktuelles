<?php
if (!defined('ABSPATH')) exit;
function abhptc_link(){return add_query_arg('abhpt_view','coach',abhpt_pages()['overview']);}
function abhptc_tools(){
    $routes=array('wizard'=>array('Sales Wizard','sales-wizard'),'finder'=>array('Fahrzeugfinder','fahrzeugfinder'),'systems'=>array('Systempartner Center','systempartner-center'));
    $out=array();foreach($routes as $key=>$r){$p=get_page_by_path($r[1]);if($p&&$p->post_status==='publish'&&$p->post_password==='')$out[$key]=array('label'=>$r[0],'url'=>get_permalink($p));}
    // The vehicle finder is a public CPT archive, not necessarily a WordPress page.
    if(!isset($out['finder'])){$type=get_post_type_object('abh_vehicle');if($type&&$type->publicly_queryable&&$type->has_archive&&($url=get_post_type_archive_link('abh_vehicle')))$out['finder']=array('label'=>'Fahrzeugfinder','url'=>$url);}
    return $out;
}
function abhptc_option($text,$points,$feedback,$reply){return array('text'=>$text,'points'=>$points,'feedback'=>$feedback,'reply'=>$reply);}
function abhptc_step($topic,$customer,$question,$options){return array('topic'=>$topic,'customer'=>$customer,'question'=>$question,'options'=>$options);}
function abhptc_scenarios(){
    return array(
        array('id'=>'handwerk','title'=>'Handwerk: Werkzeug und Material','intro'=>'Ein Elektrofachbetrieb benötigt ein Ersatzfahrzeug für wechselnde Baustellen.','tools'=>array('wizard','systems'),'steps'=>array(
            abhptc_step('beratung','„Wir brauchen schnell einen neuen Transporter. Unser alter ist zu klein.“','Wie beginnen Sie das Beratungsgespräch?',array(
                abhptc_option('Welches Material, Werkzeug und welche Mitarbeiter sind täglich unterwegs?',2,'Sie ermitteln den Arbeitsbedarf statt ein Fahrzeug vorzugeben.','„Zwei Monteure, Werkzeug und wechselnde Materialkisten.“'),
                abhptc_option('Welche Fahrzeugmarke bevorzugen Sie?',1,'Eine Markenpräferenz kann später helfen, ersetzt aber keine Bedarfsanalyse.','„Mir ist wichtiger, dass unsere Kisten gut hineinpassen.“'),
                abhptc_option('Ich kann Ihnen sofort das größte Fahrzeug anbieten.',0,'Ohne bestätigte Anforderungen ist die Auswahl nicht belastbar.','„Ob das überhaupt zu unseren Baustellen passt?“'))),
            abhptc_step('loesung','„Wir verlieren Zeit, wenn wir auf der Baustelle etwas suchen.“','Welche Lösung besprechen Sie zuerst?',array(
                abhptc_option('Ich verspreche, dass eine beliebige Einrichtung passt.',0,'Kompatibilität darf erst nach konkreter Prüfung zugesichert werden.','„Können Sie mir das wirklich garantieren?“'),
                abhptc_option('Wir gehen den Arbeitsablauf durch und vergleichen passende Einrichtungsrichtungen.',2,'Sie knüpfen Systemlösungen an den tatsächlichen Nutzen.','„Wir brauchen schnellen Zugriff auf Verbrauchsmaterial und Messgeräte.“'),
                abhptc_option('Wir schauen uns erst Zubehörbilder an.',1,'Bilder können inspirieren; Kriterien müssen vor der Auswahl klar sein.','„Mir fehlt dabei noch der Bezug zu unserem Alltag.“'))),
            abhptc_step('praxis','„Wie geht es jetzt weiter?“','Was ist der beste nächste Schritt?',array(
                abhptc_option('Ich schicke Ihnen eine allgemeine Preisliste.',1,'Preise allein dokumentieren weder Anforderungen noch offene Prüfungen.','„Und was davon ist für uns geeignet?“'),
                abhptc_option('Ich sichere alle Wünsche ohne Prüfung verbindlich zu.',0,'Keine unbestätigten Eigenschaften versprechen.','„Darauf müssten wir uns verlassen können.“'),
                abhptc_option('Wir bestätigen die Anforderungen, prüfen die offenen Punkte mit Fachpartnern und vereinbaren einen Rückmeldetermin.',2,'Ein überprüfbarer nächster Schritt schafft Vertrauen.','„Gut, dann wissen wir, was noch geprüft werden muss.“'))))),
        array('id'=>'logistik','title'=>'Logistik: Auslieferung im Stadtgebiet','intro'=>'Ein regionaler Lieferdienst sucht ein Nutzfahrzeug für täglich mehrere Stopps.','tools'=>array('wizard','finder'),'steps'=>array(
            abhptc_step('beratung','„Wir fahren täglich viele Lieferadressen an und möchten effizienter werden.“','Was fragen Sie?',array(
                abhptc_option('Können Sie die bisherige Tour, das Transportgut und typische Stopps beschreiben?',2,'Die täglichen Aufgaben und Abläufe sind der Ausgangspunkt.','„Viele kurze Stopps, unterschiedlich große Sendungen und enge Zufahrten.“'),
                abhptc_option('Welchen Motor möchten Sie?',1,'Eine Antriebspräferenz allein berücksichtigt den Einsatz noch nicht.','„Ich weiß noch nicht, was für die Touren geeignet ist.“'),
                abhptc_option('Ich suche das Fahrzeug mit dem höchsten Listenpreis.',0,'Preis und Einsatznutzen sind nicht dasselbe.','„Ich brauche eine Lösung für die Route.“'))),
            abhptc_step('fahrzeug','„Kann das Fahrzeug unsere gesamte Ladung aufnehmen?“','Wie antworten Sie?',array(
                abhptc_option('Bei diesem Fahrzeugtyp passt das normalerweise.',0,'Pauschale Angaben reichen für eine technische Eignung nicht aus.','„Ich brauche eine verlässliche Aussage.“'),
                abhptc_option('Wir benötigen bestätigte Angaben zu Ladung, Aufbaumaßen und relevanten Fahrzeugdaten; die Eignung muss geprüft werden.',2,'Sie unterscheiden Anforderungen von geprüften Daten.','„Ich stelle Ihnen unsere bestätigten Ladeangaben zusammen.“'),
                abhptc_option('Wir schauen nur nach dem Außenmaß des Fahrzeugs.',1,'Außenmaße sind allein kein Nachweis für die Einsatzanforderungen.','„Und die tatsächliche Ladeaufgabe?“'))),
            abhptc_step('praxis','„Können Sie mir heute ein Angebot machen?“','Wie gehen Sie mit offenen Angaben um?',array(
                abhptc_option('Ich nenne eine mögliche Vorauswahl und markiere ungeklärte Punkte ausdrücklich.',2,'Transparenz ermöglicht einen sinnvollen nächsten Schritt ohne unbelegte Zusage.','„Das hilft mir bei der Planung.“'),
                abhptc_option('Ich warte ohne Rückmeldung, bis sämtliche Daten vorliegen.',1,'Prüfung ist nötig, aber ein vereinbarter Zwischenstand hilft dem Kunden.','„Wann kann ich wieder mit Ihnen rechnen?“'),
                abhptc_option('Ich behaupte, alle Fahrzeuge in der Vorauswahl seien geeignet.',0,'Eine Vorauswahl ist keine technische Freigabe.','„Das müsste ich später nachvollziehen können.“'))))),
        array('id'=>'service','title'=>'Mobiler Service: Arbeitsplatz im Fahrzeug','intro'=>'Ein Außendienstteam benötigt einen gut organisierten mobilen Arbeitsplatz.','tools'=>array('systems','wizard'),'steps'=>array(
            abhptc_step('beratung','„Unser Serviceteam arbeitet oft direkt beim Kunden und braucht bessere Organisation.“','Wie präzisieren Sie die Aufgabe?',array(
                abhptc_option('Wir entscheiden direkt nach dem Produktfoto.',0,'Ein Foto liefert keine bestätigten Einsatzdaten.','„Das Foto sagt nichts über unseren Ablauf.“'),
                abhptc_option('Welche Tätigkeiten, Geräte und Materialzugriffe sind unterwegs besonders wichtig?',2,'Konkrete Arbeitsabläufe bilden die Grundlage.','„Diagnosegeräte, Kleinteile und häufig genutzte Werkzeuge müssen schnell erreichbar sein.“'),
                abhptc_option('Welches Budget ist vorhanden?',1,'Budget ist wichtig, aber ohne Arbeitsprofil fehlt die Vergleichsbasis.','„Ich möchte zuerst wissen, welche Funktionen wir brauchen.“'))),
            abhptc_step('loesung','„Wir wollen zwei Einrichtungsangebote vergleichen.“','Welche Kriterien nutzen Sie?',array(
                abhptc_option('Nur den Gesamtpreis.',1,'Kosten sind relevant, aber Funktionen und Voraussetzungen gehören dazu.','„Sind die Angebote überhaupt vergleichbar?“'),
                abhptc_option('Eine pauschale Rangliste aller Anbieter.',0,'Ohne konkreten Bedarf wäre eine solche Rangliste nicht belastbar.','„Welche Lösung passt denn zu uns?“'),
                abhptc_option('Arbeitsnutzen, bestätigte Produktdaten, offene Prüfungen und Unterschiede nachvollziehbar darstellen.',2,'Der Vergleich wird nachvollziehbar und neutral.','„Dann können wir intern besser entscheiden.“'))),
            abhptc_step('fahrzeug','„Kann das System in unseren vorhandenen Fahrzeugen eingebaut werden?“','Was antworten Sie?',array(
                abhptc_option('Das muss anhand konkreter Fahrzeug- und Produktdaten durch zuständige Fachpartner bestätigt werden.',2,'Sie vermeiden eine unbelegte Kompatibilitätszusage.','„Ich liefere die Fahrzeugdaten für die Prüfung.“'),
                abhptc_option('Es müsste passen, weil die Fahrzeugmarke stimmt.',0,'Die Marke allein belegt keine Kompatibilität.','„Welche konkreten Daten brauchen Sie denn?“'),
                abhptc_option('Ich verweise nur auf den Katalog.',1,'Der Katalog hilft bei der Recherche, die erforderliche Prüfung fehlt jedoch.','„Wie geht es nach dem Katalog weiter?“'))))),
        array('id'=>'kommunal','title'=>'Kommunalbetrieb: wechselnde Einsatzaufgaben','intro'=>'Ein kommunaler Betrieb benötigt eine Lösung für unterschiedliche Arbeitseinsätze.','tools'=>array('wizard','finder','systems'),'steps'=>array(
            abhptc_step('beratung','„Wir brauchen möglichst ein Fahrzeug für verschiedene Aufgaben.“','Was klären Sie?',array(
                abhptc_option('Die häufigsten und schwierigsten Einsätze, Nutzer, Transportgut und Prioritäten.',2,'Sie trennen Kernaufgaben von Sonderfällen.','„Ganzjähriger Materialtransport, gelegentlich spezielle Außeneinsätze.“'),
                abhptc_option('Nur die gewünschte Farbe und Marke.',0,'Diese Wünsche erfassen die Einsatzanforderungen nicht.','„Es geht uns vor allem um die Arbeitseinsätze.“'),
                abhptc_option('Nur die Zahl der Fahrzeuge.',1,'Die Flottengröße ist relevant, aber nicht ausreichend.','„Die Aufgaben unterscheiden sich je Team.“'))),
            abhptc_step('fahrzeug','„Können wir alle Sonderaufgaben mit derselben Lösung abdecken?“','Wie strukturieren Sie die Prüfung?',array(
                abhptc_option('Ich garantiere universelle Eignung.',0,'Unterschiedliche Aufgaben erfordern konkrete Prüfung und keine allgemeine Garantie.','„Darauf wollen wir uns nicht ungeprüft verlassen.“'),
                abhptc_option('Ich dokumentiere Einsatzvarianten, stelle Muss- und Kann-Anforderungen gegenüber und markiere technische Prüfungen.',2,'Sie schaffen eine überprüfbare Anforderungsmatrix.','„So können unsere Teams die Prioritäten bestätigen.“'),
                abhptc_option('Wir betrachten nur den häufigsten Einsatz.',1,'Der Haupteinsatz ist wichtig, Sonderaufgaben dürfen aber nicht unbemerkt wegfallen.','„Die gelegentlichen Aufgaben müssen wir auch berücksichtigen.“'))),
            abhptc_step('praxis','„Wir müssen unsere Entscheidung im Team erklären können.“','Welche Übergabe hilft?',array(
                abhptc_option('Eine mündliche Empfehlung ohne Begründung.',0,'Der Entscheidungsweg bleibt nicht nachvollziehbar.','„Das reicht für die interne Abstimmung nicht.“'),
                abhptc_option('Eine Liste von Produktnamen.',1,'Die Kriterien und Prüfpunkte fehlen noch.','„Warum sind gerade diese Optionen ausgewählt?“'),
                abhptc_option('Ein Beratungsprotokoll mit Anforderungen, Alternativen, Quellen, offenen Punkten und Zuständigkeiten.',2,'Damit kann das Team die Entscheidung und weitere Prüfung nachvollziehen.','„Das ist eine gute Grundlage für die Abstimmung.“')))))
    );
}
function abhptc_lessons(){
    $out=array();foreach(abhpta_public_lessons() as $p)$out[]=array('key'=>abhpta_key($p),'topic'=>abhpta_meta($p->ID,'topic'),'title'=>get_the_title($p),'url'=>abhpta_link($p->ID));return $out;
}
function abhptc_nutzi_answer($q,$context=array()){
    if(function_exists('abhk_nutzi_answer')&&($knowledge=abhk_nutzi_answer($q)))return $knowledge;
    if(function_exists('abhe_nutzi_answer')&&($discovery=abhe_nutzi_answer($q)))return $discovery;
    if(!is_string($q)||!function_exists('abhsa_normalize')||!function_exists('abhpta_public_lessons')||!function_exists('abhn_link')||!function_exists('abhn_source'))return null;
    $n=abhsa_normalize($q);
    // Explicit learning intent only; law/technical/catalogue questions keep their existing routes.
    if(!preg_match('/\b(digital academy|academy|lerncoach|lernempfehlung|lernempfehlungen|lernmodul|lernmodule|lernpfad|wissenstest|wissenstests|verkaufssimulation|verkaufssimulationen|verkaufsuebung|verkaufstraining|wissensluecken|kundengespraech ueben|kundengespraeche ueben|lerne|lernen|lernstand)\b/',$n))return null;
    if(preg_match('/\b(termin|termine|anmeldung|anmelden|preis|kosten|verfuegbar|kompatibilitaet|gesetz|paragraph)\b/',$n))return null;
    $selected='';
    foreach(array('beratung'=>'bedarf|beratung|kundengespraech','fahrzeug'=>'fahrzeug|aufbau|nutzfahrzeug','loesung'=>'systemloesung|einrichtung|zubehoer','praxis'=>'uebergabe|dokumentation|protokoll') as $key=>$regex)if(preg_match('/\b('.$regex.')\b/',$n)){$selected=$key;break;}
    $links=array(abhn_link('NUTZI Lerncoach starten',abhptc_link()),abhn_link('Digital Academy',abhpta_link()));
    $lessons=abhptc_lessons();$titles=array();foreach($lessons as $l){if($selected!==''&&$selected!==$l['topic'])continue;$titles[]=$l['title'];$links[]=abhn_link($l['title'],$l['url']);if(count($titles)>=4)break;}
    $answer='Mit dem NUTZI Lerncoach können Sie fiktive Kundengespräche in vier Branchen üben. Ihre gewählten Antworten werden anhand redaktioneller Regeln bewertet; Sie erhalten Feedback und passende Lernmodule. Eine persönliche Bewertung Ihres Lernstands findet nur im Lerncoach auf Ihrem Gerät statt – der Chat kennt Ihre Ergebnisse nicht.';
    if($titles)$answer.="\nPassende veröffentlichte Lernmodule:\n- ".implode("\n- ",$titles);
    return array('answer'=>$answer,'source'=>'expert','sources'=>array(abhn_source('ABH Digital Academy',abhpta_link())),'links'=>array_values(array_filter($links)),'direct'=>true);
}
function abhptc_render(){
    wp_enqueue_script('abhptc-coach',ABHSP_URL.'assets/profitraining-coach.js',array(),ABHSP_VERSION,true);
    $data=array('scenarios'=>abhptc_scenarios(),'topics'=>abhpta_topics(),'lessons'=>abhptc_lessons(),'tools'=>abhptc_tools());
    $json=wp_json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    $h='<header class="abhpt-hero"><div><p>ABH Profitraining</p><h2>NUTZI – Ihr Lerncoach</h2><p>Trainieren Sie Verkaufsgespräche, treffen Sie Entscheidungen und erhalten Sie gezielte Lernempfehlungen.</p></div></header>';
    $h.='<section class="abhpt-panel"><p>Die Szenarien sind fiktiv und redaktionell vorgegeben. Die Auswertung erfolgt regelbasiert im Browser, ohne externe KI, Konto oder Übertragung Ihrer Antworten. Technische Eignung bleibt eine Aufgabe der Fachpartner.</p>'.abhpt_button(abhpta_link(),'Zur Digital Academy').'</section>';
    $h.='<div class="abhptc" data-coach="'.esc_attr($json).'"><section class="abhpt-panel"><h3>Wählen Sie Ihr Kundengespräch</h3><div class="abhptc-scenarios abhpt-grid">';
    foreach($data['scenarios'] as $s)$h.='<article class="abhpt-card"><div class="abhpt-card-body"><h3>'.esc_html($s['title']).'</h3><p>'.esc_html($s['intro']).'</p><button class="abhpt-btn primary abhptc-start" type="button" data-id="'.esc_attr($s['id']).'">Gespräch starten</button></div></article>';
    $h.='</div><p><label><input class="abhptc-use-progress" type="checkbox"> Bereits freiwillig gespeicherten Academy-Lernfortschritt berücksichtigen (nur auf diesem Gerät)</label></p><div class="abhptc-readiness" aria-live="polite"></div></section><section class="abhpt-panel abhptc-session" hidden aria-label="Verkaufssimulation"><div class="abhptc-stage"></div></section><noscript>Für die interaktiven Gespräche benötigen Sie JavaScript. Die Academy ist auch ohne JavaScript lesbar.</noscript></div>';
    $h.='<section class="abhpt-panel"><h3>Von der Übung in die Praxis</h3><p>Nutzen Sie die bestehenden ABH-Werkzeuge zur realen Beratung – ohne fiktive Kundendaten automatisch zu übertragen.</p>';
    foreach($data['tools'] as $tool)$h.=abhpt_button($tool['url'],$tool['label']);return $h.'</section>';
}

<?php
defined('ABSPATH') || exit;
/** Branch-specific interview prompts. Drafts only; no claims about approved fit or applicable law. */
function abhn_review_entries(){
    $industries=[
      ['Elektroservice','Messgeräte, Kabeltrommeln und Kleinteile','trockene und geordnete Lagerung','Ladepunkte für Akkus und Messgeräte','Werkzeugzugriff am Einsatzort','Material für häufige Störungsfahrten','Zugriff während des Außendiensts'],
      ['SHK-Handwerk','Rohrmaterial, Fittings und Presswerkzeuge','Trennung sauberer und verschmutzter Werkzeuge','Anschlussmöglichkeiten für Arbeitsgeräte','lange Rohre und schwere Maschinen','Ersatzteile für Wartungsaufträge','Entnahme langer Bauteile'],
      ['Gebäudetechnik','Filter, Ersatzmodule und Prüfgeräte','empfindliche Bauteile und Verbrauchsmaterial','Strombedarf für Diagnosegeräte','Zugriff auf Ersatzmodule','wechselnde Wartungsobjekte','Trennung von Geräten und Rückläufern'],
      ['Bauhandwerk','Baumaschinen, Werkzeuge und Schüttgut','verschmutzte Ausrüstung und empfindliches Material','Bedarf für Baustrom unabhängig vom Fahrzeug','Beladung auf wechselndem Untergrund','Material für verschiedene Baustellen','Zugang mit Baustellenausrüstung'],
      ['Garten- und Landschaftsbau','Gartengeräte, Pflanzen und Schüttgut','nasse oder verschmutzte Geräte','Akkuladung für Gartengeräte','Verladen schwerer Maschinen','saisonale Gerätekombinationen','Reinigung nach Einsätzen'],
      ['Kommunalservice','Absperrmaterial, Geräte und Verbrauchsmaterial','witterungsgeschützte Ablage','Strombedarf für Arbeits- und Warnsysteme','häufiger Zugriff an Einsatzorten','unterschiedliche saisonale Aufgaben','sichere Arbeitsorganisation im Außeneinsatz'],
      ['Kurierdienst','Pakete unterschiedlicher Größe','übersichtliche Tourenreihenfolge','Strombedarf von Mobilgeräten','häufiges Be- und Entladen','wechselnde Sendungsvolumen','schneller Zugriff bei Stopps'],
      ['Lebensmittellogistik','verpackte Waren und Transportbehälter','geforderte Hygiene und Temperaturführung','Energiebedarf der Kühltechnik','Türöffnungen und Entladezeiten','beladene und leere Rückfahrten','Reinigung und Temperaturdokumentation'],
      ['Pharmalogistik','empfindliche Sendungen und Transportbehälter','vorgegebene Lagerbedingungen und Rückverfolgbarkeit','Energiebedarf der Temperaturüberwachung','Übergabe und Dokumentation','Touren mit definierten Bedingungen','Nachweis der Transportanforderungen'],
      ['Möbeltransport','Möbel, Schutzmaterial und Transporthilfen','Schutz empfindlicher Oberflächen','Strombedarf von Ladehilfen','große und sperrige Teile','Rücktransport von Verpackungsmaterial','Entnahme ohne Beschädigung'],
      ['Facility Management','Reinigungsgeräte, Werkzeuge und Ersatzteile','Trennung von Reinigungsmitteln und Arbeitsgeräten','Akkuladung für Geräte','Zugang zu Geräten bei kurzen Stopps','mehrere Objektarten pro Tour','Reinigung und Nachfüllen'],
      ['Mobiler Maschinenservice','Diagnosegeräte, Ersatzteile und schweres Werkzeug','stoßgeschützte Lagerung empfindlicher Instrumente','Strombedarf für Diagnose und Reparatur','Entnahme schweren Werkzeugs','Aufträge an wechselnden Maschinen','Arbeiten am Fahrzeug und beim Kunden'],
      ['Reifenservice','Räder, Werkzeuge und Hebehilfen','Trennung von Rädern und Präzisionswerkzeugen','Energiebedarf von Arbeitsgeräten','sperrige und schwere Räder','saisonale Spitzen und Materialwechsel','Zugriff auf Werkzeug und Transporthilfen'],
      ['Veranstaltungstechnik','Leuchten, Kabel, Cases und Stative','Schutz empfindlicher Technik','Ladebedarf und Stromschnittstellen','schwere rollbare Cases','wechselnde Veranstaltungspakete','Reihenfolge beim Auf- und Abbau'],
      ['Telekommunikationsservice','Messgeräte, Kabel und Installationsmaterial','geschützte Lagerung empfindlicher Messgeräte','Akkuladung und Diagnosebetrieb','lange Materialien und Werkzeuge','Störungs- und Installationseinsätze','Zugriff auf Kleinteile'],
      ['Schädlingsbekämpfung','Arbeitsgeräte, Schutzkleidung und Verbrauchsmaterial','Trennung von Material und persönlicher Ausrüstung','Ladebedarf von Messgeräten','Entnahme benötigter Ausrüstung','wechselnde Einsatzprofile','Reinigung und fachlich geprüfte Lagerung'],
      ['Handelslogistik','Kartons, Behälter und Waren','Sortierung nach Filiale oder Auftrag','Strombedarf digitaler Hilfsmittel','Verladung an unterschiedlichen Rampen','Retouren und schwankende Mengen','Tourenablauf und Übergabe'],
    ];
    $out=[];foreach($industries as [$name,$goods,$storage,$power,$loading,$variance,$access]){
        $rows=[
          ['Welche Ladung transportiert ein Betrieb im Bereich %s?','ladungsprofil packmass material',"Erfassen Sie konkret: $goods. Fragen Sie nach Stückzahl, Abmessungen, Einzelgewichten, Verpackung und maximaler gleichzeitiger Ladung. Ohne reale Angaben keine Fahrzeuggröße festlegen."],
          ['Welche Nutzlast muss ich für %s klären?','nutzlast gewicht reserve',"Ermitteln Sie die tatsächlichen Gewichte für $goods sowie Personen, Einbauten und zusätzliche Ausrüstung. Klären Sie das Gewicht am konkret angebotenen Fahrzeug anhand seiner dokumentierten Daten; keine pauschale Nutzlast zusagen."],
          ['Welche Einrichtung ist für %s zu prüfen?','einrichtung regale ordnung',"Klären Sie $storage. Lassen Sie den Kunden typische Gegenstände zeigen, dokumentieren Sie Zugriffsorte und prüfen Sie mit dem Systempartner geeignete Einrichtung, Befestigung und Gewichtsangaben."],
          ['Welche Energiefragen gehören zur Beratung für %s?','energie strom akku',"Besprechen Sie $power. Ermitteln Sie Geräte, Leistungsaufnahme, gleichzeitige Nutzung und Betriebsdauer. Elektrische Auslegung und Freigabe müssen Fachpartner anhand konkreter Komponenten prüfen."],
          ['Welche Verladehilfe braucht ein Kunde im Bereich %s?','verladung rampen ladehilfe',"Besprechen Sie $loading. Erheben Sie Einzelgewichte, Ladehöhe, verfügbare Fläche, Bedienpersonen und Abstellbedingungen; prüfen Sie passende Hilfen anhand dokumentierter Tragfähigkeit und Einbaubedingungen."],
          ['Wie ermittle ich das erforderliche Ladevolumen für %s?','ladevolumen abmessung',"Fragen Sie nach $variance. Lassen Sie einen typischen und einen maximalen Einsatz packen oder skizzieren; messen Sie die größte Einheit, benötigte Durchgänge und zusätzliche Hilfsmittel."],
          ['Welche Zugänge sind bei %s wichtig?','tuer zugang ergonomie',"Besprechen Sie $access. Fragen Sie, von welcher Seite und in welcher Reihenfolge entnommen wird; berücksichtigen Sie Stellflächen, Abstände und vorhandene Ladebedingungen."],
          ['Wie kläre ich Ladungssicherung für %s?','ladungssicherung sicherung',"Dokumentieren Sie $goods mit Gewichten, Formen und Verpackung. Fragen Sie nach bisherigen Sicherungsmethoden. Die geeigneten Sicherungsmittel und zulässigen Belastungen sind anhand konkreter Herstellerangaben fachlich zu bestimmen."],
          ['Welche offenen Punkte muss ich vor einem Angebot für %s dokumentieren?','angebot prueffragen',"Fassen Sie $storage, $power und $loading als Anforderungen zusammen. Kennzeichnen Sie unbestätigte Maße, Gewichte, Schnittstellen, Liefertermine und technische Freigaben als offen; vereinbaren Sie Zuständigkeiten für die Prüfung."],
          ['Wie führe ich ein Erstgespräch für %s?','verkauf erstgespraech beratung',"Lassen Sie einen typischen Arbeitstag beschreiben: $variance, $access. Fragen Sie nach heutigen Problemen, Muss-Kriterien, Budgetrahmen und gewünschtem Termin. Danach den Sales Wizard zur strukturierten Dokumentation nutzen."],
        ];
        foreach($rows as [$question,$keywords,$answer])$out[]=[sprintf($question,$name),$answer,$name,$name.' '.$keywords];
    }return $out;
}
function abhn_seed_review(){
    if(!current_user_can('manage_options'))return new WP_Error('forbidden','Keine Berechtigung.');
    $created=[];$skipped=0;
    $existing=[];foreach(get_posts(['post_type'=>'abhsa_faq','post_status'=>['publish','draft','pending','private','future','trash'],'numberposts'=>-1]) as $p)$existing[abhsa_normalize($p->post_title)]=true;
    foreach(abhn_review_entries() as [$title,$answer,$theme,$keys]){
        $key=abhsa_normalize($title);if(isset($existing[$key])){$skipped++;continue;}
        $id=wp_insert_post(['post_type'=>'abhsa_faq','post_status'=>'draft','post_title'=>wp_slash($title),'post_content'=>wp_slash($answer),'meta_input'=>['_abhn_seed'=>'0911a2','_abhn_category'=>$theme,'_abhn_keywords'=>$keys,'_abhn_source_label'=>'ABH Sales Wizard – redaktioneller Beratungsentwurf (keine technische Norm)','_abhn_source_url'=>abhn_page('sales-wizard'),'_abhn_source_date'=>gmdate('Y-m-d')]],true);
        if(is_wp_error($id))return ['created'=>$created,'error'=>$id->get_error_message(),'skipped'=>$skipped];
        $created[]=$id;$existing[$key]=true;
    }return ['created'=>$created,'error'=>'','skipped'=>$skipped];
}

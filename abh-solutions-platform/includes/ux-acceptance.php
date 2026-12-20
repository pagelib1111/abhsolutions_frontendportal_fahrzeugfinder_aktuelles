<?php
/** Beta 3: manual acceptance plan; no automatic sign-off, no persistence. */
defined('ABSPATH') || exit;
function abhux_plan(){
    return [
        ['Sales Cockpit','cockpit','Beratung, Plattformsuche, Vergleich, Arbeitsunterlage und Merkliste über die direkten Abschnittslinks erreichen. Suche nach VW Caddy, Treffer öffnen, zurück zum Cockpit.'],
        ['Sales Wizard','wizard','Branche Lebensmittel / Kühltransport wählen, Pflichtfragen offen lassen, Phase wechseln, zurückgehen, Seite neu laden, Ergebnis und offene Fragen prüfen. Neustart nur nach Bestätigung.'],
        ['Fahrzeugfinder','finder','Mindestens zwei vorhandene Fahrzeuge in die Merkliste übernehmen und vergleichen. Fehlende Nutzlast/Gewichte bleiben offen; keine technische Eignung ableiten.'],
        ['Systempartner Center','systems','Produktwelten und Leerzustände prüfen. Echte Produkte erst nach redaktioneller Freigabe und dokumentierter Zuordnung testen.'],
        ['NUTZI','nutzi','Fachfrage, unbekannte Frage und ABH-Suche prüfen; Quellen und Hinweise kontrollieren. Keine vertraulichen Kundendaten eingeben.'],
        ['Profitraining','events','Jahresrückblick und vergangene Veranstaltung öffnen. Anmeldeformular erst an einem autorisierten, separaten Testtermin inklusive Mail und Warteliste prüfen.'],
        ['Digital Academy','academy','Lernmodul starten, Quiz beantworten, Fehlerkorrektur und Fortschritt ohne Benutzerkonto prüfen.'],
        ['Lerncoach','coach','Übungsgespräch durchführen und Feedback prüfen, ohne personenbezogene Angaben zu speichern.'],
        ['News Center','news','Nachricht und Rücknavigation prüfen. Importierte Quelle und Redaktion getrennt abnehmen.'],
        ['PDF & Druck','wizard','Beratungsprotokoll sowie Arbeitsunterlage im Cockpit als PDF öffnen, Umlaute, lange Texte, Seitenumbrüche und Freigabehinweise prüfen.'],
        ['Mobil & Tastatur','cockpit','320, 375, 390, 768 und Desktop: kein horizontaler Seitenüberlauf, sichtbarer Fokus, erreichbare Bedienelemente, keine Überdeckung durch NUTZI.'],
        ['Backend & Rechte','','Content-Readiness-CSV im angemeldeten Browser herunterladen; unberechtigten Zugriff, Herstellerrollen, Passwortschutz und Formularübermittlung separat testen.'],
    ];
}
add_action('admin_menu',function(){add_submenu_page('abhe-cockpit','ABH UX & Abnahme','UX & Abnahme','manage_options','abhux-cockpit','abhux_admin');},31);
function abhux_admin(){
    if(!current_user_can('manage_options'))return;
    $routes=abhr_route_checks();
    echo '<div class="wrap"><h1>ABH User Experience &amp; Acceptance</h1><p>Version '.esc_html(ABHSP_VERSION).' · Abnahmeszenarien für Nutzfahrzeugverkäufer. Die formale Routenkontrolle ist keine echte End-to-End-Abnahme. Kein Test wird automatisch als bestanden markiert oder gespeichert.</p><p><a class="button" href="'.esc_url(abhd_url()).'">Content &amp; Data Readiness</a> <a class="button" href="'.esc_url(abhr_url()).'">Platform Readiness</a></p>';
    echo '<table class="widefat striped"><thead><tr><th>Szenario</th><th>Prüfschritte</th><th>Route / manuelle Abnahme</th></tr></thead><tbody>';
    foreach(abhux_plan() as $item){$r=$routes[$item[1]]??null;$url=$r['url']??'';echo '<tr><th>'.esc_html($item[0]).'</th><td>'.esc_html($item[2]).'</td><td>'.esc_html($r?($r['state']==='ok'?'Route formal vorhanden':'Route prüfen'):'Manueller Test').' · Abnahme offen';if($url&&abhr_link_is_local($url))echo ' <a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">Öffnen</a>';echo '</td></tr>';}
    echo '</tbody></table><p>Keine echte Anmeldung, keine Mail, kein persönlicher Kundendatensatz und keine fachliche Freigabe durch diese Ansicht. Ergebnisse der Abnahme separat dokumentieren.</p></div>';
}

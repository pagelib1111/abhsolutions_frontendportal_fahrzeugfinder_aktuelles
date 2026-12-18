<?php
if (!defined('ABSPATH')) exit;

function abhcp_page_url($path) {
    $p = get_page_by_path($path);
    return $p && $p->post_status === 'publish' && $p->post_password === '' ? get_permalink($p) : '';
}

function abhcp_modules() {
    $tools = abhptc_tools();
    $training = abhcp_page_url('profitraining');
    $items = array(
        'wizard'=>array('Bedarf ermitteln','Sales Wizard','Geführte Kundenberatung und strukturierte Bedarfsermittlung.',$tools['wizard']['url']??'','Verkauf'),
        'finder'=>array('Fahrzeuge finden','Fahrzeugfinder','Veröffentlichte Fahrzeuge und Aufbauten vergleichen.',$tools['finder']['url']??'','Verkauf'),
        'systems'=>array('Lösungen ergänzen','Systempartner Center','Produkte und Systemlösungen recherchieren.',$tools['systems']['url']??'','Verkauf'),
        'nutzi'=>array('Fachwissen abrufen','NUTZI','Fachfragen stellen und Wissensquellen entdecken.',home_url('/#nutzi'),'Wissen'),
        'academy'=>array('Wissen vertiefen','Digital Academy','Lernmodule und Wissenschecks aufrufen.',$training?add_query_arg('abhpt_view','academy',$training):'','Wissen'),
        'coach'=>array('Gespräche üben','NUTZI Lerncoach','Verkaufsgespräche simulieren und gezielt trainieren.',$training?add_query_arg('abhpt_view','coach',$training):'','Wissen'),
        'events'=>array('Veranstaltungen','ABH Profitraining','Termine, Teilnahme und Jahresrückblicke entdecken.',$training,'Weiterbildung'),
        'news'=>array('Branche im Blick','Aktuelles','Veröffentlichte Branchen- und Herstellermeldungen lesen.',abhcp_page_url('aktuelles'),'Aktuelles')
    );
    return array_filter($items,function($v){return !empty($v[3]);});
}
function abhcp_steps() {
    return array(
        'bedarf'=>array('Kundenbedarf ermitteln','Einsatz, Ladegut, Personal, Arbeitsabläufe und Anforderungen klären.','wizard'),
        'fahrzeug'=>array('Fahrzeug und Aufbau eingrenzen','Verfügbare Daten recherchieren; offene Maße und Gewichte kennzeichnen.','finder'),
        'system'=>array('Systemlösungen berücksichtigen','Zubehör und Einrichtung auf den Bedarf abstimmen; Eignung prüfen lassen.','systems'),
        'fachwissen'=>array('Offene Fachfragen klären','Quellen prüfen und notwendige Bestätigungen bei Fachpartnern einholen.','nutzi'),
        'abschluss'=>array('Beratung dokumentieren','Offene Punkte und nächste Schritte vereinbaren; Beratungsexport im Wizard nutzen.','wizard')
    );
}
function abhcp_next_event(){
    $posts=abhpt_collect(false);
    if(!$posts)return null;
    $p=reset($posts); $d=abhpt_data($p->ID);
    return array('title'=>get_the_title($p),'date'=>abhpt_date_label($d),'venue'=>$d['venue'],'link'=>abhpt_event_link($p->ID),'register'=>$d['can_register']?'Anmeldung geöffnet':($d['status']==='closed'?'Anmeldung geschlossen':'Anmeldung noch nicht freigegeben'));
}
function abhcp_assets(){
    wp_enqueue_style('abh-sales-cockpit',ABHSP_URL.'assets/sales-cockpit.css',array(),ABHSP_VERSION);
    wp_enqueue_script('abh-sales-cockpit',ABHSP_URL.'assets/sales-cockpit.js',array(),ABHSP_VERSION,true);
}
function abhcp_render(){
    abhcp_assets(); $m=abhcp_modules(); $steps=abhcp_steps(); $event=abhcp_next_event();
    ob_start(); ?>
    <div class="abhcp" data-abhcp>
      <header class="abhcp-hero"><div><p class="abhcp-kicker">ABH Solutions</p><h1>Sales Cockpit</h1><p>Von der ersten Kundenfrage bis zur fundierten Beratung. Alle Werkzeuge an einem Ort.</p></div>
      <?php if(isset($m['wizard'])): ?><a class="abhcp-button abhcp-white" href="<?php echo esc_url($m['wizard'][3]); ?>">Neue Beratung starten &rarr;</a><?php endif; ?></header>
      <div class="abhcp-layout">
        <section class="abhcp-panel abhcp-workflow">
          <div class="abhcp-heading"><div><h2>Mein Beratungsablauf</h2><p>Welche Schritte haben Sie bereits erledigt?</p></div><strong data-abhcp-count aria-live="polite">0 / 5</strong></div>
          <progress data-abhcp-progress aria-label="Erledigte Beratungsschritte" max="5" value="0"></progress>
          <div data-abhcp-next class="abhcp-next" aria-live="polite">Beginnen Sie mit der Bedarfsermittlung.</div>
          <?php foreach($steps as $key=>$step): ?>
          <div class="abhcp-step"><label><input type="checkbox" data-abhcp-step="<?php echo esc_attr($key); ?>"><span><strong><?php echo esc_html($step[0]); ?></strong><small><?php echo esc_html($step[1]); ?></small></span></label><?php if(isset($m[$step[2]])): ?><a href="<?php echo esc_url($m[$step[2]][3]); ?>"><?php echo esc_html($m[$step[2]][1]); ?> &rarr;</a><?php endif; ?></div>
          <?php endforeach; ?>
          <div class="abhcp-settings"><label><input type="checkbox" data-abhcp-save> Checkliste &amp; Favoriten auf diesem Gerät speichern</label><p>Ohne Speicherung bleiben Auswahlen nur auf dieser Seite. Keine Kundendaten eingeben.</p><button type="button" class="abhcp-secondary" data-abhcp-reset>Checkliste zurücksetzen</button><span data-abhcp-status role="status"></span></div>
        </section>
        <aside class="abhcp-side">
          <section class="abhcp-panel"><h2>Merkliste</h2><p>Markieren Sie Ihre häufig genutzten Werkzeuge mit einem Stern.</p><ul data-abhcp-pins class="abhcp-pin-list"></ul><p data-abhcp-empty>Noch keine Favoriten ausgewählt.</p></section>
          <section class="abhcp-panel abhcp-event"><h2>Nächstes Profitraining</h2>
          <?php if($event): ?><p class="abhcp-date"><?php echo esc_html($event['date']); ?></p><h3><?php echo esc_html($event['title']); ?></h3><p><?php echo esc_html($event['venue']); ?></p><p><?php echo esc_html($event['register']); ?></p><a class="abhcp-button" href="<?php echo esc_url($event['link']); ?>">Veranstaltung ansehen</a>
          <?php else: ?><p>Derzeit ist kein kommender Termin veröffentlicht.</p><?php if(isset($m['events'])): ?><a href="<?php echo esc_url($m['events'][3]); ?>">Profitraining öffnen &rarr;</a><?php endif; endif; ?></section>
        </aside>
      </div>
      <section class="abhcp-tools"><div class="abhcp-heading"><div><h2>Ihre Verkaufswerkzeuge</h2><p>Direkt zur passenden Anwendung.</p></div><label class="abhcp-search">Werkzeuge filtern<input type="search" data-abhcp-search placeholder="z. B. Fahrzeug, Training"></label></div>
      <div class="abhcp-grid">
      <?php foreach($m as $key=>$v): ?><article class="abhcp-card" data-abhcp-module="<?php echo esc_attr($key); ?>">
        <div class="abhcp-card-top"><span><?php echo esc_html($v[4]); ?></span><button type="button" data-abhcp-pin="<?php echo esc_attr($key); ?>" aria-pressed="false" aria-label="<?php echo esc_attr($v[1].' als Favorit markieren'); ?>">☆</button></div>
        <h3><?php echo esc_html($v[1]); ?></h3><p><?php echo esc_html($v[2]); ?></p><a data-abhcp-link href="<?php echo esc_url($v[3]); ?>"><?php echo esc_html($v[0]); ?> &rarr;</a>
      </article><?php endforeach; ?>
      </div><p data-abhcp-noresults hidden>Keine passenden Werkzeuge gefunden.</p></section>
      <p class="abhcp-note">Das Cockpit ist eine Arbeitshilfe, keine technische Freigabe. Daten und Eignung sind im jeweiligen Werkzeug bzw. beim Fachpartner zu prüfen.</p>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('abh_sales_cockpit','abhcp_render');

// Existing pages and menu items remain unchanged; contextual entry on the wizard.
add_filter('the_content',function($content){
    if(!is_singular('page') || !in_the_loop() || !is_main_query() || !is_page('sales-wizard'))return $content;
    $url=abhcp_page_url('sales-cockpit');
    return $url?'<p class="abhcp-back"><a href="'.esc_url($url).'">&larr; Zum Sales Cockpit</a></p>'.$content:$content;
},20);

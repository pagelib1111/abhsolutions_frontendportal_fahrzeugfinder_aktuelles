<?php
if (!defined('ABSPATH')) exit;

function abhcp_page_url($path) {
    $p = get_page_by_path($path);
    return $p && $p->post_status === 'publish' && $p->post_password === '' ? get_permalink($p) : '';
}

function abhcp_modules() {
    $cached=abhr_cache_get('modules');if($cached!==null)return $cached;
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
    return abhr_cache_set('modules',array_filter($items,function($v){return !empty($v[3]);}));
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
    wp_enqueue_script('abhsp-guided-sales',ABHSP_URL.'assets/guided-sales.js',array(),ABHSP_VERSION,true);
    wp_enqueue_script('abh-sales-cockpit',ABHSP_URL.'assets/sales-cockpit.js',array('abhsp-guided-sales'),ABHSP_VERSION,true);
}
function abhcp_catalog(){
    $cached=abhr_cache_get('catalog');if($cached!==null)return $cached;
    $out=array('vehicles'=>array(),'products'=>array(),'makers'=>array(),'lessons'=>abhptc_lessons());
    $q=new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'posts_per_page'=>200,'no_found_rows'=>true));
    foreach($q->posts as $p)if(abhsp_detail_public_vehicle($p))$out['vehicles'][]=array('id'=>$p->ID,'title'=>wp_strip_all_tags($p->post_title),'url'=>get_permalink($p));
    $q=new WP_Query(array('post_type'=>'abh_systemproduct','post_status'=>'publish','has_password'=>false,'posts_per_page'=>200,'no_found_rows'=>true));
    foreach($q->posts as $p)if(abhsc_public_product($p->ID))$out['products'][]=array('id'=>$p->ID,'title'=>wp_strip_all_tags($p->post_title),'url'=>abhsc_url(array('abhsc_view'=>'product','abhsc_id'=>$p->ID)));
    foreach(array_slice(abhsp_maker_posts(),0,200) as $p)$out['makers'][]=array('id'=>$p->ID,'title'=>wp_strip_all_tags($p->post_title),'url'=>abhsp_maker_url($p->ID));
    $public=abhsp_guided_sales_catalog();
    $out['news']=function_exists('abhnc_public_news_catalog')?abhnc_public_news_catalog():array();
    $out['comparison']=$public['vehicles'];
    $out['comparison_limited']=$public['limited'];
    $out['product_candidates']=$public['systems']['products']??array();
    return abhr_cache_set('catalog',$out);
}
function abhcp_render(){
    abhcp_assets(); $m=abhcp_modules(); $steps=abhcp_steps(); $event=abhcp_next_event(); $catalog=abhcp_catalog();
    ob_start(); ?>
    <div class="abhcp" data-abhcp data-catalog="<?php echo esc_attr(wp_json_encode($catalog)); ?>">
      <header class="abhcp-hero"><div><p class="abhcp-kicker">ABH Solutions</p><h1>Sales Cockpit</h1><p>Von der ersten Kundenfrage bis zur fundierten Beratung. Alle Werkzeuge an einem Ort.</p></div>
      <?php if(isset($m['wizard'])): ?><a class="abhcp-button abhcp-white" href="<?php echo esc_url($m['wizard'][3]); ?>">Sales Wizard öffnen &rarr;</a><?php endif; ?></header>
      <nav class="abhcp-section-nav" aria-label="Sales Cockpit Bereiche">
        <a href="#abhcp-current">Beratung</a><a href="#abh-ecosystem">Plattformsuche</a><a href="#abhcp-compare">Fahrzeugvergleich</a><a href="#abhcp-offer">Arbeitsunterlage</a><a href="#abhcp-selection">Merkliste</a><a href="#abhcp-tools">Werkzeuge</a>
      </nav>
      <?php echo abhin_render($catalog,$event); ?>
      <?php echo abhe_render($catalog); ?>
      <section id="abhcp-current" class="abhcp-panel abhcp-draft" aria-label="Aktuelle Beratung">
        <div class="abhcp-heading"><div><h2>Aktuelle Beratung</h2><p data-abhcp-draft-status>Der Beratungsentwurf wird lokal geprüft.</p></div><strong data-abhcp-draft-count></strong></div>
        <div class="abhcp-draft-grid" data-abhcp-draft-detail hidden>
          <div><progress data-abhcp-draft-progress aria-label="Geklärte Fragen" value="0" max="1"></progress><p data-abhcp-phase></p><p data-abhcp-industry></p></div>
          <div><h3>Offene Fragen</h3><ul data-abhcp-gaps></ul><p data-abhcp-more></p></div>
          <div><h3>Beratungshinweise</h3><ul data-abhcp-warnings></ul><p>Keine bestätigte Eignung oder technische Freigabe.</p></div>
        </div>
        <?php if(isset($m['wizard'])): ?><div class="abhcp-actions"><a class="abhcp-button" data-abhcp-resume href="<?php echo esc_url($m['wizard'][3]); ?>">Beratung öffnen</a><a class="abhcp-secondary" data-abhcp-report href="<?php echo esc_url(add_query_arg('abhgs_mode','report',$m['wizard'][3])); ?>" hidden>Beratungsprotokoll &amp; PDF</a><a class="abhcp-secondary" href="<?php echo esc_url(add_query_arg('abhgs_mode','new',$m['wizard'][3])); ?>">Neue Beratung beginnen</a></div><?php endif; ?>
        <small>Nur Fragenstatus und Kategorien werden angezeigt. Der Entwurf bleibt im Browser. Beim Neustart erfolgt eine Sicherheitsabfrage im Wizard.</small>
      </section>
      <section class="abhcp-panel abhcp-intelligence" aria-label="Intelligenter Verkaufsworkflow">
        <h2>Ihr nächster sinnvoller Schritt</h2>
        <div class="abhcp-recommend" data-abhcp-recommend aria-live="polite"></div>
        <div class="abhcp-workflow-grid">
          <div><h3>Gespräch vorbereiten</h3><div data-abhcp-preparation></div></div>
          <div><h3>Gespräch nachbereiten</h3><div data-abhcp-followup></div></div>
        </div>
        <p class="abhcp-note">Die Arbeitscheckliste gilt für diesen Browser-Tab, nicht als technische Freigabe. Bei einer neuen Beratung bitte zurücksetzen.</p>
        <button type="button" class="abhcp-secondary" data-abhcp-work-reset>Arbeitscheckliste zurücksetzen</button>
      </section>
      <section id="abhcp-compare" class="abhcp-panel abhcp-compare">
        <div class="abhcp-heading"><div><h2>Fahrzeugvergleich</h2><p>Bis zu drei veröffentlichte Fahrzeuge gegenüberstellen. Die Beratung dient als Orientierung, nicht als Eignungsnachweis.</p></div></div>
        <button class="abhcp-secondary" type="button" data-abhcp-compare-import>Aus Beratung &amp; Merkliste übernehmen</button>
        <div class="abhcp-compare-controls" data-abhcp-compare-controls></div>
        <div data-abhcp-comparison class="abhcp-comparison" aria-live="polite"></div>
        <p data-abhcp-compare-status role="status"></p>
        <?php if(!empty($catalog['comparison_limited'])): ?><small>Auszug aus bis zu 200 Katalogfahrzeugen.</small><?php endif; ?>
      </section>
      <section id="abhcp-offer" class="abhcp-panel abhcp-offer">
        <h2>Angebotsvorbereitung</h2><p>Erstellen Sie eine interne Arbeitsunterlage aus Beratungsstatus, Fahrzeugvergleich, Produktvorauswahl und offenen Aufgaben. Kein Kundenangebot, keine Preis- oder Lieferzusage.</p>
        <div data-abhcp-offer-summary></div>
        <button type="button" class="abhcp-button" data-abhcp-offer-pdf>Arbeitsunterlage als PDF</button>
        <p data-abhcp-offer-status role="status"></p>
      </section>
      <div class="abhcp-layout">
        <section class="abhcp-panel abhcp-workflow">
          <div class="abhcp-heading"><div><h2>Meine Beratungsetappen</h2><p>Übergeordnete Schritte abhaken; die Detailaufgaben finden Sie oben in der Gesprächsvor- und -nachbereitung.</p></div><strong data-abhcp-count aria-live="polite">0 / 5</strong></div>
          <progress data-abhcp-progress aria-label="Erledigte Beratungsschritte" max="5" value="0"></progress>
          <div data-abhcp-next class="abhcp-next" aria-live="polite">Beginnen Sie mit der Bedarfsermittlung.</div>
          <?php foreach($steps as $key=>$step): ?>
          <div class="abhcp-step"><label><input type="checkbox" data-abhcp-step="<?php echo esc_attr($key); ?>"><span><strong><?php echo esc_html($step[0]); ?></strong><small><?php echo esc_html($step[1]); ?></small></span></label><?php if(isset($m[$step[2]])): ?><a href="<?php echo esc_url($m[$step[2]][3]); ?>"><?php echo esc_html($m[$step[2]][1]); ?> &rarr;</a><?php endif; ?></div>
          <?php endforeach; ?>
          <div class="abhcp-settings"><label><input type="checkbox" data-abhcp-save> Checkliste &amp; Werkzeug-/Herstellerfavoriten auf diesem Gerät speichern</label><p>Ohne Speicherung bleiben Auswahlen nur auf dieser Seite. Keine Kundendaten eingeben.</p><button type="button" class="abhcp-secondary" data-abhcp-reset>Checkliste zurücksetzen</button><span data-abhcp-status role="status"></span></div>
        </section>
        <aside class="abhcp-side">
          <section class="abhcp-panel"><h2>Werkzeugfavoriten</h2><p>Markieren Sie Ihre häufig genutzten Werkzeuge mit einem Stern.</p><ul data-abhcp-pins class="abhcp-pin-list"></ul><p data-abhcp-empty>Noch keine Favoriten ausgewählt.</p></section>
          <details class="abhcp-panel abhcp-event abhvp-disclosure"><summary>Nächstes Profitraining</summary>
          <?php if($event): ?><p class="abhcp-date"><?php echo esc_html($event['date']); ?></p><h3><?php echo esc_html($event['title']); ?></h3><p><?php echo esc_html($event['venue']); ?></p><p><?php echo esc_html($event['register']); ?></p><a class="abhcp-button" href="<?php echo esc_url($event['link']); ?>">Veranstaltung ansehen</a>
          <?php else: ?><p>Derzeit ist kein kommender Termin veröffentlicht.</p><?php if(isset($m['events'])): ?><a href="<?php echo esc_url($m['events'][3]); ?>">Profitraining öffnen &rarr;</a><?php endif; endif; ?></details>
          <?php if(function_exists('abhnc_cockpit_news'))echo '<details class="abhvp-news-disclosure abhvp-disclosure"><summary>Weitere Nachrichten</summary>'.abhnc_cockpit_news().'</details>'; ?>
        </aside>
      </div>
      <div class="abhcp-workspace">
        <section id="abhcp-selection" class="abhcp-panel"><h2>Meine Fahrzeug- &amp; Produktmerkliste</h2><p>Bestehende Merkliste und Beratungsauswahl, ohne zusätzliche Kopien.</p>
          <div class="abhcp-collection">
            <div><h3>Fahrzeuge</h3><ul data-abhcp-vehicles class="abhcp-pin-list"></ul><p data-abhcp-vehicles-empty>Noch keine Fahrzeuge gemerkt.</p><?php if(isset($m['finder'])): ?><a href="<?php echo esc_url(add_query_arg('abh_my_selection','1',$m['finder'][3])); ?>" data-abhcp-vehicle-link>Fahrzeugauswahl bearbeiten &rarr;</a><?php endif; ?></div>
            <div><h3>Systemprodukte</h3><ul data-abhcp-products class="abhcp-pin-list"></ul><p data-abhcp-products-empty>Noch keine Produkte gemerkt.</p><?php if(isset($m['systems'])): ?><a href="<?php echo esc_url($m['systems'][3]); ?>" data-abhcp-product-link>Systempartner Center öffnen &rarr;</a><?php endif; ?></div>
            <div><h3>Aufbauhersteller</h3><label>Hersteller merken<select data-abhcp-maker><option value="">Hersteller auswählen</option><?php foreach($catalog['makers'] as $maker): ?><option value="<?php echo esc_attr($maker['id']); ?>"><?php echo esc_html($maker['title']); ?></option><?php endforeach; ?></select></label><button class="abhcp-secondary" type="button" data-abhcp-maker-add>Merken</button><ul data-abhcp-makers class="abhcp-pin-list"></ul><p data-abhcp-makers-empty>Noch keine Hersteller gemerkt.</p></div>
          </div><small>Merklisten stammen aus diesem Browser; nicht verfügbare oder außerhalb der 200 aktuellen Katalogeinträge liegende Einträge bleiben in den Originalmerklisten erhalten.</small>
        </section>
        <section class="abhcp-panel abhcp-learning"><h2>Fachwissen &amp; Weiterbildung</h2><p data-abhcp-learning-intro>Passende Lernmodule für Ihre Beratung.</p><ul data-abhcp-lessons class="abhcp-pin-list"></ul><label class="abhcp-local"><input type="checkbox" data-abhcp-learning-opt> Freiwillig gespeicherten Academy-Lernstand berücksichtigen</label><p data-abhcp-nutzi-tip>Klärungsbedarf mit NUTZI besprechen.</p><div class="abhcp-actions"><a class="abhcp-button" data-abhcp-nutzi href="<?php echo esc_url($m['nutzi'][3]); ?>">NUTZI fragen</a><?php if(isset($m['coach'])): ?><a class="abhcp-secondary" href="<?php echo esc_url($m['coach'][3]); ?>">Gespräch trainieren</a><?php endif; ?></div><small>Keine automatische Übermittlung von Beratungsantworten oder Lernstand.</small></section>
      </div>
      <section id="abhcp-tools" class="abhcp-tools"><div class="abhcp-heading"><div><h2>Ihre Verkaufswerkzeuge</h2><p>Direkt zur passenden Anwendung.</p></div><label class="abhcp-search">Werkzeuge filtern<input type="search" data-abhcp-search placeholder="z. B. Fahrzeug, Training"></label></div>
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
add_filter('the_content',function($content){if(function_exists('abhu_navigation'))return $content;
    if(is_admin() || post_password_required() || get_post_status()!=='publish' || !is_singular('page') || !in_the_loop() || !is_main_query() || !is_page('sales-wizard'))return $content;
    $url=abhcp_page_url('sales-cockpit');
    return $url?'<p class="abhcp-back"><a href="'.esc_url($url).'">&larr; Zum Sales Cockpit</a></p>'.$content:$content;
},20);

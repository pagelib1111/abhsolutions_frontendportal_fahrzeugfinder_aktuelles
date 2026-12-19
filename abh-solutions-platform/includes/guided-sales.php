<?php
if (!defined('ABSPATH')) exit;

/** No submissions or customer records: consultation data stays in the browser. */
function abhsp_guided_sales_url() {
    $page = get_page_by_path('sales-wizard');
    return $page && $page->post_status === 'publish' && $page->post_password === '' ? get_permalink($page) : '';
}

/** Public catalog, only verified fields. No consultation submissions. */
function abhsp_guided_sales_catalog() {
    $cached=abhr_cache_get('guided_catalog');if($cached!==null)return $cached;
    $rows = [];
    $schema = abhsp_attr_schema();
    $query = new WP_Query(['post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'posts_per_page'=>200,'no_found_rows'=>false,'ignore_sticky_posts'=>true]);
    foreach ($query->posts as $p) {
        if (!abhsp_detail_public_vehicle($p)) continue;
        [$status,$status_label] = abhsp_detail_status($p->ID);
        if (!in_array($status,['available','on_request','preparing'],true)) continue;
        $row=['id'=>$p->ID,'title'=>wp_strip_all_tags($p->post_title),'url'=>get_permalink($p->ID),'image'=>get_the_post_thumbnail_url($p->ID,'medium')?:'','status'=>$status,'status_label'=>$status_label];
        foreach (['vehicle_type','body_type','application','base_vehicle'] as $k) {
            $value=get_post_meta($p->ID,'_abhsp_'.$k,true);
            $row[$k]=is_scalar($value)?(string)$value:'';
        }
        foreach (['antriebsart','zulaessiges_gesamtgewicht','nutzlast','fahrzeughoehe','laderaumlaenge','fahrzeugzustand','zielbranche','ladebordwand_vorhanden','kuehltechnik','anhaengerkupplung','anzahl_sitzplaetze','fuehrerscheinklasse'] as $k) {
            if (!isset($schema[$k]) || (!abhsp_attr_enabled($schema[$k],'detail') && !abhsp_attr_enabled($schema[$k],'finder'))) { $row[$k]=''; continue; }
            $value=abhsp_attr_get($p->ID,$k);
            $row[$k]=is_array($value)?array_values(array_map('strval',array_filter($value,'is_scalar'))):(is_scalar($value)?(string)$value:'');
        }
        $rows[]=$row;
    }
    return abhr_cache_set('guided_catalog',['schema'=>1,'vehicles'=>$rows,'limited'=>$query->found_posts>200,'system_categories'=>abhsp_guided_sales_system_categories(),'systems'=>abhi_catalog()]);
}

/** Extension point for future Systempartner Center: no partner claims without verified product data. */
function abhsp_guided_sales_system_categories() {
    return apply_filters('abhsp_guided_sales_system_categories',['storage'=>'Fahrzeugeinrichtung','secure'=>'Ladungssicherung','cooling'=>'Kühltechnik','loading'=>'Verladetechnik','power'=>'Energieversorgung','security'=>'Zugangsschutz','lighting'=>'Beleuchtung']);
}
function abhsp_guided_sales_shortcode() {
    wp_enqueue_style('abhsp-guided-sales', ABHSP_URL . 'assets/guided-sales.css', [], ABHSP_VERSION);
    wp_enqueue_script('abhsp-guided-sales', ABHSP_URL . 'assets/guided-sales.js', [], ABHSP_VERSION, true);
    $url = function_exists('abhsp_finder_archive_url') ? abhsp_finder_archive_url() : get_post_type_archive_link('abh_vehicle');
    if (!$url) {
        $finder = get_page_by_path('abh-fahrzeuge');
        $url = $finder && $finder->post_status === 'publish' ? get_permalink($finder) : '';
    }
    return '<section class="abhgs" data-catalog="' . esc_attr(wp_json_encode(abhsp_guided_sales_catalog())) . '" data-finder="' . esc_url($url) . '" data-systemcenter="' . esc_url(function_exists('abhsc_url') ? abhsc_url() : '') . '" aria-label="ABH Sales Wizard"><div class="abhgs-header"><div><p class="abhgs-brand">ABH Sales Wizard</p><h2>Ihr digitaler Verkaufscoach.</h2><p>Vom ersten Kundengespräch bis zur begründeten Fahrzeugauswahl.</p></div><div class="abhgs-progress" aria-live="polite"></div></div><noscript>Bitte aktivieren Sie JavaScript, um den Beratungsassistenten zu verwenden.</noscript><div class="abhgs-layout"><nav class="abhgs-nav" aria-label="Beratungsphasen"></nav><div class="abhgs-main"></div><aside class="abhgs-aside"></aside></div><p class="abhgs-privacy">Keine Anmeldung. Keine Übertragung Ihrer Antworten. Entwürfe werden in diesem Browser gespeichert; bitte keine personenbezogenen Kundendaten eingeben.</p></section>';
}
add_shortcode('abh_sales_wizard', 'abhsp_guided_sales_shortcode');

function abhsp_guided_sales_vehicle_link($html, $id) {
    $url = abhsp_guided_sales_url();
    $vehicle = get_post((int)$id);
    if (!$url || !$vehicle || $vehicle->post_status !== 'publish' || $vehicle->post_password !== '') return $html;
    return $html . '<section class="abhsp-detail-section"><h2>Beratung zu diesem Fahrzeug</h2><p>Prüfen Sie gemeinsam mit Ihrem Kunden, welche Anforderungen das Fahrzeug erfüllen soll.</p><a class="button primary" href="' . esc_url(add_query_arg('vehicle', (int)$id, $url)) . '">Sales Wizard starten</a></section>';
}
add_filter('abhsp_vehicle_saleswizard_html', 'abhsp_guided_sales_vehicle_link', 10, 2);

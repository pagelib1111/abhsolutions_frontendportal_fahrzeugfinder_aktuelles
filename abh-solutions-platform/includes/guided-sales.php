<?php
if (!defined('ABSPATH')) exit;

/** No submissions or customer records: consultation data stays in the browser. */
function abhsp_guided_sales_url() {
    $page = get_page_by_path('sales-wizard');
    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}

function abhsp_guided_sales_shortcode() {
    wp_enqueue_style('abhsp-guided-sales', ABHSP_URL . 'assets/guided-sales.css', [], ABHSP_VERSION);
    wp_enqueue_script('abhsp-guided-sales', ABHSP_URL . 'assets/guided-sales.js', [], ABHSP_VERSION, true);
    $url = function_exists('abhsp_finder_archive_url') ? abhsp_finder_archive_url() : get_post_type_archive_link('abh_vehicle');
    if (!$url) {
        $finder = get_page_by_path('abh-fahrzeuge');
        $url = $finder && $finder->post_status === 'publish' ? get_permalink($finder) : '';
    }
    return '<section class="abhgs" data-finder="' . esc_url($url) . '" aria-label="ABH Sales Wizard"><div class="abhgs-header"><div><p class="abhgs-brand">ABH Sales Wizard</p><h2>Schritt für Schritt zur passenden Fahrzeuglösung.</h2><p>Die richtigen Fragen stellen, Zusammenhänge verstehen und nichts Wesentliches vergessen.</p></div><div class="abhgs-progress" aria-live="polite"></div></div><noscript>Bitte aktivieren Sie JavaScript, um den Beratungsassistenten zu verwenden.</noscript><div class="abhgs-layout"><nav class="abhgs-nav" aria-label="Beratungsphasen"></nav><main class="abhgs-main"></main><aside class="abhgs-aside"></aside></div><p class="abhgs-privacy">Keine Anmeldung. Keine Übertragung Ihrer Antworten. Entwürfe werden in diesem Browser gespeichert; bitte keine personenbezogenen Kundendaten eingeben.</p></section>';
}
add_shortcode('abh_sales_wizard', 'abhsp_guided_sales_shortcode');

function abhsp_guided_sales_vehicle_link($html, $id) {
    $url = abhsp_guided_sales_url();
    $vehicle = get_post((int)$id);
    if (!$url || !$vehicle || $vehicle->post_status !== 'publish') return $html;
    return $html . '<section class="abhsp-detail-section"><h2>Beratung zu diesem Fahrzeug</h2><p>Prüfen Sie gemeinsam mit Ihrem Kunden, welche Anforderungen das Fahrzeug erfüllen soll.</p><a class="button primary" href="' . esc_url(add_query_arg('vehicle', (int)$id, $url)) . '">Sales Wizard starten</a></section>';
}
add_filter('abhsp_vehicle_saleswizard_html', 'abhsp_guided_sales_vehicle_link', 10, 2);

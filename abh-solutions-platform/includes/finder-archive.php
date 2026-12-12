<?php
/** Dedicated vehicle archive, sharing the existing finder engine. */
defined('ABSPATH') || exit;
function abhsp_finder_archive_url(){return get_post_type_archive_link('abh_vehicle') ?: home_url('/fahrzeugfinder/');}
function abhsp_finder_archive_mode(){return is_post_type_archive('abh_vehicle') && !is_feed() && !is_embed();}
function abhsp_finder_layout($value){return $value==='list'?'list':'grid';}
function abhsp_finder_archive_header($manufacturer_id){
    $p=$manufacturer_id?get_post(absint($manufacturer_id)):null;
    $public=abhsp_maker_public($p);
    $title=$public?'Fahrzeugangebote von '.$p->post_title:'Das passende Fahrzeug für Ihren Kunden.';
    $intro=$public?'Entdecken Sie die Fahrzeuglösungen dieses Aufbauherstellers.':'Entdecken Sie professionelle Nutzfahrzeuge und spezialisierte Aufbaulösungen aus unserem Netzwerk.';
    $html='<div data-abh-archive-heading><nav class="abhsp-d-breadcrumb" aria-label="Brotkrumennavigation"><a href="'.esc_url(home_url('/')).'">Startseite</a> <span>›</span> <a href="'.esc_url(abhsp_finder_archive_url()).'">Fahrzeugfinder</a>'.($public?' <span>›</span> <span aria-current="page">'.esc_html($p->post_title).'</span>':'').'</nav><header class="abhsp-archive-hero"><div><span class="abhsp-archive-kicker">ABH FAHRZEUGFINDER</span><h1>'.esc_html($title).'</h1><p>'.esc_html($intro).'</p>'.($public?'<a href="'.esc_url(abhsp_maker_url($p->ID)).'">Herstellerprofil entdecken →</a>':'').'</div>';
    if($public)$html.='<div class="abhsp-archive-logo">'.abhsp_maker_logo($p).'</div>';
    return $html.'</header></div>';
}
function abhsp_finder_archive_layout_links($layout,$params,$base){
    $html='<nav class="abhsp-archive-views" aria-label="Ergebnisdarstellung">';
    foreach(array('grid'=>'Raster','list'=>'Liste') as $key=>$label){$args=$params;unset($args['abh_layout']);if($key==='list')$args['abh_layout']='list';$html.='<a data-abh-layout href="'.esc_url(add_query_arg($args,$base)).'"'.($layout===$key?' aria-current="true"':'').'><span aria-hidden="true">'.($key==='grid'?'▦':'☰').'</span> '.esc_html($label).'</a>';}
    return $html.'</nav>';
}
add_filter('template_include',function($template){return abhsp_finder_archive_mode()?ABHSP_DIR.'templates/archive-vehicle.php':$template;},100);
add_action('wp_enqueue_scripts',function(){if(abhsp_finder_archive_mode()){wp_enqueue_style('abhsp-platform');wp_enqueue_script('abhsp-platform');wp_enqueue_style('abhsp-finder-archive',ABHSP_URL.'assets/finder-archive.css',array('abhsp-platform'),ABHSP_VERSION);}},40);

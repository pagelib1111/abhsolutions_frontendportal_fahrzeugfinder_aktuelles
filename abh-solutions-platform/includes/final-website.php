<?php
/** Final public website experience. No database or theme-builder changes. */
defined('ABSPATH') || exit;

function abhf_public_page($path) {
    $p=get_page_by_path($path);
    return $p instanceof WP_Post && $p->post_status==='publish' && $p->post_password==='' ? get_permalink($p) : '';
}
function abhf_page_path() {
    if(is_admin()||is_feed()||is_embed()||is_preview()||!is_page()||post_password_required())return '';
    $p=get_queried_object();
    return $p instanceof WP_Post && $p->post_status==='publish' && $p->post_password==='' ? get_page_uri($p) : '';
}
function abhf_landing_paths() {
    return ['produkte','produkte/fahrzeugloesungen','produkte/aufbauloesungen','produkte/zubehoer','produkte/fahrzeugfinder','produkte/angebot-des-monats','aktuelles','kontakt'];
}
function abhf_landing($path) {
    if(!in_array($path,abhf_landing_paths(),true))return '';
    $routes=abhu_routes();
    $finder=$routes['finder']['url']??'';
    $systems=$routes['systems']['url']??'';
    $wizard=$routes['wizard']['url']??'';
    $maker=abhf_public_page('aufbauhersteller');
    $products=abhf_public_page('produkte');
    $contact=abhf_public_page('kontakt');
    $map=[
      'produkte'=>['ABH-Produkte','Entdecken Sie Fahrzeuglösungen, Aufbauten und passende Systemlösungen.'],
      'produkte/fahrzeugloesungen'=>['Fahrzeuglösungen','Fahrzeuge nach Einsatz, Aufbau und Basisfahrzeug recherchieren.'],
      'produkte/fahrzeugfinder'=>['Fahrzeugfinder','Vergleichen Sie die veröffentlichten Fahrzeugangebote im vollständigen Fahrzeugfinder.'],
      'produkte/aufbauloesungen'=>['Aufbaulösungen','Finden Sie Aufbauhersteller und recherchieren Sie passende Lösungen für Ihren Einsatz.'],
      'produkte/zubehoer'=>['Zubehör & Ausstattung','Entdecken Sie die Produktwelten des Systempartner Centers.'],
      'produkte/angebot-des-monats'=>['Angebot des Monats','Das aktuell freigegebene Angebot aus dem ABH-Netzwerk.'],
      'aktuelles'=>['Aktuelles','Nachrichten, Veranstaltungen und Neuigkeiten aus dem ABH-Netzwerk.'],
      'kontakt'=>['Kontakt','Sie haben Fragen zu Fahrzeugen, Aufbauten, Systemlösungen oder Profitraining?']
    ];
    [$title,$intro]=$map[$path];
    $card=function($url,$title,$desc,$label='Ansehen'){
        if(!$url || !abhe_row('module',$title,$url))return '';
        return '<a class="abhf-card" href="'.esc_url($url).'"><h2>'.esc_html($title).'</h2><p>'.esc_html($desc).'</p><span>'.esc_html($label).' <span aria-hidden="true">→</span></span></a>';
    };
    $primary=function($url,$label){return $url&&abhe_row('module',$label,$url)?'<a class="abhf-button" href="'.esc_url($url).'">'.esc_html($label).'</a>':'';};
    $html='<div class="abhf-landing" data-abhf-landing><header class="abhf-hero"><h1>'.esc_html($title).'</h1><p>'.esc_html($intro).'</p>';
    if($path==='produkte/fahrzeugfinder'||$path==='produkte/fahrzeugloesungen')$html.=$primary($finder,'Zum vollständigen Fahrzeugfinder');
    if($path==='produkte/aufbauloesungen')$html.=$primary($maker,'Aufbauhersteller entdecken');
    if($path==='produkte/zubehoer')$html.=$primary($systems,'Zum Systempartner Center');
    $html.='</header>';
    if($path==='produkte'){
        $html.='<div class="abhf-grid">';
        foreach([
            ['produkte/fahrzeugloesungen','Fahrzeuglösungen','Veröffentlichte Fahrzeuge und Aufbauten nach Bedarf recherchieren.'],
            ['produkte/aufbauloesungen','Aufbaulösungen','Unsere Aufbauhersteller entdecken.'],
            ['produkte/zubehoer','Zubehör & Ausstattung','Produktwelten und Systempartner recherchieren.'],
            ['produkte/fahrzeugfinder','Fahrzeugfinder','Angebote filtern, merken und vergleichen.'],
            ['produkte/angebot-des-monats','Angebot des Monats','Das aktuell veröffentlichte Angebot entdecken.']
        ] as $r)$html.=$card(abhf_public_page($r[0]),$r[1],$r[2]);
        $html.=$card($wizard,'Sales Wizard','Anforderungen im Kundengespräch strukturiert ermitteln.','Beratung starten').'</div>';
    }elseif($path==='produkte/fahrzeugloesungen'){
        $html.=do_shortcode('[abh_fahrzeugfinder mode="home" limit="3" heading="Aktuelle Fahrzeuglösungen"]');
        $html.='<div class="abhf-grid">'.$card($wizard,'Beratung vorbereiten','Schritt für Schritt Anforderungen klären.','Zum Sales Wizard').$card($systems,'Systemlösungen ergänzen','Produktwelten und Systempartner recherchieren.','Zum Systempartner Center').'</div>';
    }elseif($path==='produkte/fahrzeugfinder'){
        // Retain the published nested page as a useful entry; canonical archive owns all filters.
        $html.='<div class="abhf-grid">'.$card($finder,'Fahrzeuge vergleichen','Vollständige Filter, Merkliste und Vergleich im Fahrzeugfinder.','Fahrzeugfinder öffnen').$card($wizard,'Bedarf klären','Eine neue oder bestehende Beratung im Sales Wizard bearbeiten.','Sales Wizard öffnen').'</div>';
        $html.=do_shortcode('[abh_fahrzeugfinder mode="home" limit="3" heading="Aktuelle Fahrzeugangebote"]');
    }elseif($path==='produkte/aufbauloesungen'){
        $html.=do_shortcode('[abh_aufbauhersteller mode="full" heading="Unsere Aufbauhersteller"]');
        $html.='<div class="abhf-grid">'.$card($finder,'Fahrzeugangebote','Aufbauten anhand veröffentlichter Fahrzeugangebote recherchieren.','Zum Fahrzeugfinder').$card($systems,'Systempartner','Produkte und Zubehör im Systempartner Center entdecken.').'</div>';
    }elseif($path==='produkte/zubehoer'){
        $html.='<div class="abhf-grid">';
        if($systems)foreach(abhsc_worlds() as $slug=>$world)$html.=$card(add_query_arg('abhsc_world',$slug,$systems),$world[0],$world[1],'Produktwelt ansehen');
        $html.='</div><p class="abhf-note">Die Produktwelten dienen der Orientierung. Es werden nur redaktionell freigegebene Produkte angezeigt; technische Eignung bitte im Einzelfall bestätigen lassen.</p>';
    }elseif($path==='produkte/angebot-des-monats'){
        $offer=abhsp_offer_banner();
        $html.=$offer?:'<p class="abhf-note">Aktuell ist kein Angebot des Monats freigegeben.</p>';
        $html.=$primary($finder,'Weitere Fahrzeuge entdecken');
    }elseif($path==='aktuelles'){
        $html.=do_shortcode('[abh_aktuelles mode="full" limit="12" heading="Meldungen und Termine"]');
    }elseif($path==='kontakt'){
        $html.='<section class="abhf-contact"><h2>Persönliche Beratung</h2><p>Nutzen Sie das vorhandene ABH-Kontaktformular für Ihr Anliegen. Fachfragen ohne persönliche Daten können Sie direkt mit NUTZI klären.</p><div class="abhf-actions"><button type="button" class="abhf-button" data-abhf-contact hidden>Kontaktformular öffnen</button>';
        if(isset($routes['nutzi']))$html.=abhu_nutzi_link('contact',$routes['nutzi']);
        $html.=$primary(abhf_public_page('impressum'),'Kontaktdaten im Impressum').'</div></section>';
        $html.='<div class="abhf-grid">'.$card($finder,'Fahrzeuganfrage','Fahrzeug auswählen und die Anfrage direkt am Fahrzeug starten.').$card($routes['events']['url']??'','Profitraining','Veranstaltungen und freigegebene Anmeldemöglichkeiten ansehen.').'</div>';
    }
    return $html.'</div>';
}
add_filter('the_content',function($content){
    if(!in_the_loop()||!is_main_query()||get_the_ID()!==get_queried_object_id())return $content;
    $path=abhf_page_path();
    // Never replace a manually maintained page or a builder section.
    if(!in_array($path,abhf_landing_paths(),true)||trim((string)get_post_field('post_content',get_queried_object_id()))!==''||trim($content)!=='')return $content;
    return abhf_landing($path);
},32);

function abhf_local_path($url) {
    if(!is_string($url)||$url===''||strpos($url,'//')===0)return '';
    $parts=wp_parse_url($url);$home=wp_parse_url(home_url('/'));
    if(!$parts||isset($parts['query'])||isset($parts['fragment'])||isset($parts['user'])||isset($parts['pass']))return '';
    if(isset($parts['host']) && (strtolower($parts['host'])!==strtolower($home['host'])||($parts['scheme']??'')!==$home['scheme']||($parts['port']??null)!==($home['port']??null)))return '';
    if(isset($parts['scheme'])&&!isset($parts['host']))return '';
    return '/'.trim($parts['path']??'','/').'/';
}
function abhf_canonical_link($url) {
    $map=['/fahrzeugloesungen/'=>'produkte/fahrzeugloesungen','/aufbauloesungen/'=>'produkte/aufbauloesungen','/zubehoer/'=>'produkte/zubehoer','/angebot-des-monats/'=>'produkte/angebot-des-monats'];
    $path=abhf_local_path($url);
    if($path==='/abh-fahrzeuge/')return abhsp_finder_archive_url()?:$url;
    if($path==='/hersteller-aktuelles/')return abhf_public_page('aktuelles')?:$url;
    return isset($map[$path])?(abhf_public_page($map[$path])?:$url):$url;
}
// Correct only exact legacy internal URLs in the rendered builder, not the saved page.
add_filter('do_shortcode_tag',function($output,$tag){
    if(!abhu_route_kind()||!in_array($tag,['ux_banner','button','ux_html','ux_text','section','row','col','text_box'],true)||!class_exists('WP_HTML_Tag_Processor')||strpos($output,'href=')===false)return $output;
    $p=new WP_HTML_Tag_Processor($output);
    while($p->next_tag('A')){
        $old=$p->get_attribute('href');
        $new=abhf_canonical_link($old);
        if(is_string($old)&&$new!==$old)$p->set_attribute('href',$new);
        // Flatsome banner overlays are otherwise unnamed keyboard/screen-reader links.
        if(is_front_page()&&$tag==='ux_banner'&&preg_match('/(?:^|\s)fill(?:\s|$)/',(string)$p->get_attribute('class'))&&!$p->get_attribute('aria-label')&&!$p->get_attribute('aria-labelledby')){
            $labels=['/profitraining/'=>'Zum Profitraining','/produkte/fahrzeugloesungen/'=>'Zu den Fahrzeuglösungen'];
            $path=abhf_local_path($new);
            if(isset($labels[$path]))$p->set_attribute('aria-label',$labels[$path]);
        }
    }
    return $p->get_updated_html();
},20,2);
// NUTZI's existing settings are not written: only obsolete frontend targets are normalized.
add_filter('option_abhsa_settings',function($v){
    if(is_admin()||!is_array($v))return $v;
    foreach(['vehicles_url'=>['/abh-fahrzeuge/','/produkte/fahrzeugfinder/'],'offer_url'=>['/abh-fahrzeuge/'],'training_url'=>['/abh-profitraining/']] as $key=>$old){
        if(!in_array(abhf_local_path($v[$key]??''),$old,true))continue;
        $url=$key==='vehicles_url'?abhsp_finder_archive_url():abhf_public_page($key==='offer_url'?'produkte/angebot-des-monats':'profitraining');
        if($url)$v[$key]=wp_make_link_relative($url);
    }
    return $v;
});
// Keep the existing desktop header on one row; add NUTZI to its advisory submenu.
add_filter('wp_nav_menu_objects',function($items,$args){
    if(!abhu_route_kind()||!in_array($args->theme_location??'',['primary','mobile','mobile_nav'],true)||!function_exists('abhsa_homepage'))return $items;
    foreach($items as $item){$item->url=abhf_canonical_link($item->url);}
    $url=home_url('/#nutzi');$wizard=abhf_public_page('sales-wizard');$parent=null;$example=null;
    foreach($items as $item){if($item->url===$url)return $items;if($wizard&&untrailingslashit($item->url)===untrailingslashit($wizard))$parent=$item;}
    if(!$parent)return $items;
    foreach($items as $item)if((int)$item->menu_item_parent===(int)$parent->ID){$example=$item;break;}
    if(!$example)$example=$parent;
    $item=clone $example;
    $item->ID=-91801;$item->db_id=-91801;$item->menu_item_parent=(string)$parent->ID;
    $item->object_id=0;$item->object='custom';$item->type='custom';$item->type_label='Individueller Link';
    $item->title='NUTZI – Fachassistent';$item->post_title=$item->title;$item->url=$url;
    $item->target='';$item->attr_title='';$item->description='';$item->xfn='';
    $item->classes=['menu-item','menu-item-type-custom','abhf-menu-nutzi'];
    $item->current=false;$item->current_item_ancestor=false;$item->current_item_parent=false;
    $items[]=$item;return $items;
},30,2);
add_filter('nav_menu_link_attributes',function($atts,$item){
    if((int)$item->ID===-91801&&!is_front_page()){$atts['data-abhu-nutzi']='true';$atts['data-abhu-prompt']='';}
    return $atts;
},30,2);
add_action('flatsome_footer',function(){
    if(!abhu_route_kind())return;
    $routes=abhu_routes();
    if(!$routes)return;
    echo '<nav class="abhf-footer" aria-label="ABH Verkaufswerkzeuge im Footer"><div><strong>ABH-Verkaufswerkzeuge</strong>';
    foreach(['wizard','systems','cockpit','search'] as $key)if(isset($routes[$key]))echo '<a href="'.esc_url($routes[$key]['url']).'">'.esc_html($routes[$key]['title']).'</a>';
    echo '</div></nav>';
},5);
add_filter('body_class',function($classes){if(abhu_route_kind())$classes[]='abhf-public';return $classes;});
add_action('wp_enqueue_scripts',function(){
    if(!abhu_route_kind())return;
    wp_enqueue_style('abhf-website',ABHSP_URL.'assets/final-website.css',['abhu-platform'],ABHSP_VERSION.'-1');
    wp_enqueue_script('abhf-website',ABHSP_URL.'assets/final-website.js',['abhu-platform'],ABHSP_VERSION,true);
    if(in_array(abhf_page_path(),abhf_landing_paths(),true)){wp_enqueue_style('abhsp-platform');wp_enqueue_script('abhsp-platform');}
},30);

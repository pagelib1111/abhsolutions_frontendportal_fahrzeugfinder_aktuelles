<?php
/** Public, read-only integration of existing ABH tools. */
defined('ABSPATH') || exit;

function abhu_route_kind() {
    if (is_admin() || is_feed() || is_embed() || is_preview() || post_password_required()) return '';
    if (is_singular() && get_post_status(get_queried_object_id()) !== 'publish') return '';
    if (is_front_page()) return 'home';
    if (is_singular('abh_vehicle')) return 'vehicle';
    if (is_post_type_archive('abh_vehicle') || is_page(['fahrzeugfinder','produkte','fahrzeugloesungen','aufbauloesungen','zubehoer','angebot-des-monats','aufbauhersteller','abh-fahrzeuge'])) return 'finder';
    if (is_page('sales-wizard')) return 'wizard';
    if (is_page('sales-cockpit')) return 'cockpit';
    if (is_page('systempartner-center')) return 'systems';
    if (is_page('kontakt')) return 'contact';
    if (is_page(['profitraining','anmeldung'])) return 'events';
    if (is_page(['aktuelles','hersteller-aktuelles']) || is_singular('abh_update')) return 'news';
    if (is_page()) {
        $ancestors = get_post_ancestors(get_queried_object_id());
        foreach (['profitraining'=>'events','produkte'=>'finder','aktuelles'=>'news'] as $slug=>$kind) {
            $page = get_page_by_path($slug);
            if ($page && in_array((int)$page->ID, $ancestors, true)) return $kind;
        }
    }
    return '';
}
function abhu_routes() {
    $out = [];
    foreach (abhcp_modules() as $key=>$m) {
        if (abhe_row('module',$m[1],$m[3])) $out[$key] = ['title'=>$m[1],'action'=>$m[0],'description'=>$m[2],'url'=>$m[3]];
    }
    $cockpit = abhcp_page_url('sales-cockpit');
    if ($cockpit && abhe_row('module','Sales Cockpit',$cockpit)) {
        $out['cockpit'] = ['title'=>'Sales Cockpit','action'=>'Beratung organisieren','description'=>'Beratungsentwurf, Merkliste und Vergleich zusammen nutzen.','url'=>$cockpit];
        $out['search'] = ['title'=>'Plattformsuche','action'=>'Übergreifend suchen','description'=>'Öffentlich verfügbare Inhalte durchsuchen.','url'=>$cockpit.'#abh-ecosystem'];
    }
    if (!function_exists('abhsa_homepage')) unset($out['nutzi']);
    return $out;
}
function abhu_context_actions($kind, $routes) {
    $mapping = [
        'wizard'=>['finder','systems','events'],'finder'=>['wizard','systems','events'],
        'vehicle'=>['wizard','systems','finder'],'systems'=>['wizard','finder','academy'],
        'events'=>['wizard','coach','finder'],'news'=>['finder','events','cockpit'],
        'cockpit'=>['wizard','finder','systems'],'contact'=>['finder','events']
    ];
    $out = [];
    foreach ($mapping[$kind] ?? [] as $key) if (isset($routes[$key])) $out[$key] = $routes[$key];
    if ($kind==='vehicle' && isset($out['wizard'])) {
        $id = get_queried_object_id(); $p=get_post($id);
        if ($p && abhsp_detail_public_vehicle($p)) {
            [$status] = abhsp_detail_status($id);
            if (in_array($status,['available','on_request','preparing'],true)) {
                $out['wizard']['url']=add_query_arg('vehicle',$id,$out['wizard']['url']);
                $out['wizard']['action']='Dieses Fahrzeug in die Beratung übernehmen';
            }
        }
    }
    if ($kind==='systems' && isset($out['wizard']) && abhsc_get('abhsc_view')==='product') {
        $id=absint(abhsc_get('abhsc_id'));
        if (abhsc_public_product($id)) {
            $out['wizard']['url']=add_query_arg('system_product',$id,$out['wizard']['url']);
            $out['wizard']['action']='Dieses Produkt in die Beratung übernehmen';
        }
    }
    return $out;
}
function abhu_nutzi_link($kind,$route) {
    $prompts=['finder'=>'Wie grenze ich die passenden Nutzfahrzeuge ein?','wizard'=>'Welche Angaben fehlen häufig bei einer Nutzfahrzeugberatung?','events'=>'Welche Fachthemen sollte ich als Nutzfahrzeugverkäufer vertiefen?','systems'=>'Wie wähle ich geeignete Systemlösungen aus?','news'=>'Welche technischen Entwicklungen sind für Nutzfahrzeugverkäufer relevant?','cockpit'=>'Wie strukturiere ich ein Verkaufsgespräch für Nutzfahrzeuge?'];
    $label = $kind==='vehicle'?'NUTZI zu diesem Fahrzeug fragen':'NUTZI fragen';
    $prompt = $prompts[$kind] ?? '';
    if ($kind==='systems' && abhsc_get('abhsc_view')==='product' && abhsc_public_product(absint(abhsc_get('abhsc_id')))) {
        $label='NUTZI zu diesem Produkt fragen'; $prompt='';
    }
    return '<a class="abhu-ask" href="'.esc_url($route['url']).'" data-abhu-nutzi data-abhu-prompt="'.esc_attr($prompt).'">'.esc_html($label).'</a>';
}
function abhu_navigation($kind) {
    $routes=abhu_routes(); if (!$routes || !$kind) return '';
    $current=$kind==='vehicle'?'finder':$kind;
    $keys=$kind==='home'?['news']:['cockpit','wizard','finder','systems','nutzi','events','news'];
    ob_start(); ?>
    <section class="abhu abhu-nav" data-abhu aria-label="ABH-Verkaufswerkzeuge">
      <?php if($kind!=='home'): ?><details class="abhu-menu" data-abhf-menu open><summary>Alle ABH-Werkzeuge</summary><?php endif; ?>
      <nav class="abhu-tabs" aria-label="ABH-Werkzeuge">
        <?php foreach($keys as $key): if(!isset($routes[$key]))continue; ?>
          <a href="<?php echo esc_url($routes[$key]['url']); ?>"<?php if($key===$current)echo ' aria-current="location"'; ?>><?php echo esc_html($routes[$key]['title']); ?></a>
        <?php endforeach; ?>
        <?php if(isset($routes['search'])): ?><a href="<?php echo esc_url($routes['search']['url']); ?>">Plattformsuche</a><?php endif; ?>
      </nav><?php if($kind!=='home'): ?></details><?php endif; ?>
      <?php if($kind==='home'): ?>
        <div class="abhu-home"><h2>Ihre ABH-Werkzeuge</h2><div class="abhu-grid">
        <?php foreach(['wizard','finder','systems','nutzi','events','cockpit'] as $key): if(!isset($routes[$key]))continue; $m=$routes[$key]; ?>
          <a class="abhu-card" href="<?php echo esc_url($m['url']); ?>"><strong><?php echo esc_html($m['action']); ?></strong><span><?php echo esc_html($m['title']); ?></span><small><?php echo esc_html($m['description']); ?></small></a>
        <?php endforeach; ?></div></div>
      <?php else: ?>
        <div class="abhu-next"><strong>Direkt weiter</strong>
        <?php foreach(abhu_context_actions($kind,$routes) as $m): ?><a href="<?php echo esc_url($m['url']); ?>"><?php echo esc_html($m['action']); ?></a><?php endforeach; ?>
        <?php if(isset($routes['nutzi']))echo abhu_nutzi_link($kind,$routes['nutzi']); ?>
        </div>
      <?php endif; ?>
      <?php if(isset($routes['wizard'])): ?><div class="abhu-resume" data-abhu-draft hidden><span data-abhu-status role="status"></span> <a href="<?php echo esc_url($routes['wizard']['url']); ?>">Beratung fortsetzen</a></div><?php endif; ?>
    </section>
    <?php return ob_get_clean();
}
add_action('wp_enqueue_scripts',function(){
    if(!abhu_route_kind())return;
    wp_enqueue_style('abhu-platform',ABHSP_URL.'assets/unified-platform.css',[],ABHSP_VERSION.'-1');
    wp_enqueue_script('abhsp-guided-sales',ABHSP_URL.'assets/guided-sales.js',[],ABHSP_VERSION,true);
    wp_enqueue_script('abhu-platform',ABHSP_URL.'assets/unified-platform.js',['abhsp-guided-sales'],ABHSP_VERSION,true);
});
add_filter('the_content',function($content){
    if(!in_the_loop()||!is_main_query()||!is_page()||strpos($content,'data-abhu')!==false)return $content;
    $kind=abhu_route_kind(); if(!$kind)return $content;
    if($kind==='home') {
        if(has_shortcode(get_post_field('post_content',get_queried_object_id()),'abh_nutzi_homepage'))return $content;
        return $content.abhu_navigation($kind);
    }
    return abhu_navigation($kind).$content;
},40);
add_filter('do_shortcode_tag',function($output,$tag){
    $kind=abhu_route_kind();
    if($kind==='home'&&$tag==='abh_nutzi_homepage')return $output.abhu_navigation('home');
    if($kind==='finder'&&is_post_type_archive('abh_vehicle')&&$tag==='abh_fahrzeugfinder')return abhu_navigation('finder').$output;
    return $output;
},10,2);
add_filter('abhsp_vehicle_detail_extensions',function($html,$id){
    return abhu_route_kind()==='vehicle' && (int)$id===get_queried_object_id() ? $html.abhu_navigation('vehicle') : $html;
},99,2);
add_filter('the_content',function($content){
    return abhu_route_kind()==='news'&&is_singular('abh_update')&&in_the_loop()&&is_main_query()&&strpos($content,'data-abhu')===false ? $content.abhu_navigation('news') : $content;
},41);

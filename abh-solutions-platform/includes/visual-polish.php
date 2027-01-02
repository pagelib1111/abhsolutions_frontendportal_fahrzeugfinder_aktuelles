<?php
/** ABH Solutions 1.0.1 – narrowly scoped visual refinement; no data migration. */
defined('ABSPATH') || exit;

function abhvp_is_frontend() {
    return !is_admin() && !is_preview() && !is_feed() && !is_embed() && !post_password_required();
}
function abhvp_legacy_banner($tag,$attrs) {
    return $tag==='ux_banner' && in_array($attrs['label']??'',[
        'ABH Hero Desktop und Tablet','ABH Hero Desktop Fallback','ABH Hero Mobile','ABH Hero Mobile Fallback'
    ],true);
}
add_filter('do_shortcode_tag',function($output,$tag,$attrs){
    if(!abhvp_is_frontend())return $output;
    // The old videos and fallback slides remain intact and editable in the builder.
    if(is_front_page() && abhvp_legacy_banner($tag,(array)$attrs))return '';
    // Footer UX Block is not overwritten; change only the exact copyright phrase at render time.
    if($tag==='ux_text' && strpos($output,'2026 ABH Solutions. Alle Rechte vorbehalten.')!==false)
        return str_replace('2026 ABH Solutions. Alle Rechte vorbehalten.',wp_date('Y').' ABH Solutions. Alle Rechte vorbehalten.',$output);
    return $output;
},40,3);

// On dedicated module pages only, promote the first existing content heading when no H1 exists.
// Preserve inner markup, attributes and all downstream headings.
function abhvp_promote_heading($html) {
    if(preg_match('/<h1(?:\s|>)/i',$html))return $html;
    return preg_replace_callback('/<h([23])\b([^>]*)>(.*?)<\/h\1\s*>/is',function($m){
        $atts=$m[2];
        if(preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/is',$atts)){
            $atts=preg_replace('/\bclass\s*=\s*(["\'])(.*?)\1/is','class="$2 abhvp-title abhvp-from-h'.$m[1].'"',$atts,1);
        }else $atts.=' class="abhvp-title abhvp-from-h'.$m[1].'"';
        return '<h1'.$atts.'>'.$m[3].'</h1>';
    },$html,1);
}
add_filter('the_content',function($html){
    if(!abhvp_is_frontend()||!is_page()||is_front_page()||!in_the_loop()||!is_main_query()||get_the_ID()!==get_queried_object_id())return $html;
    $path=abhf_page_path();
    if(!in_array($path,['sales-wizard','systempartner-center','systempartner-portal','profitraining','profitraining/trainingsangebote','profitraining/trainingstermine','profitraining/trainingsanmeldung','anmeldung','aufbauhersteller','herstellerportal','haendlerportal','hersteller-aktuelles','abh-fahrzeuge','datenschutzerklaerung','impressum'],true))return $html;
    return abhvp_promote_heading($html);
},99);
add_action('wp_enqueue_scripts',function(){
    if(!abhvp_is_frontend())return;
    if(!abhu_route_kind()&&!is_page(['herstellerportal','haendlerportal','systempartner-portal','impressum','datenschutzerklaerung']))return;
    wp_enqueue_style('abh-visual-polish',ABHSP_URL.'assets/visual-polish.css',[],ABHSP_VERSION);
},99);

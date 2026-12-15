<?php
if (!defined('ABSPATH')) exit;

/** Alpha 4: administrator-only account management; existing partner roles and ownership remain authoritative. */
function abhsp_pm_manageable($user) {
    return $user instanceof WP_User && count($user->roles) === 1 && in_array('abh_partner', $user->roles, true);
}
function abhsp_pm_suspended($id) {
    return get_user_meta($id, '_abhsp_access_state', true) === 'suspended';
}
add_action('admin_menu', function () {
    add_submenu_page('abhsp-dashboard', 'Partnerverwaltung', 'Partnerverwaltung', 'manage_options', 'abhsp-partner-management', 'abhsp_pm_page');
}, 30);
function abhsp_pm_page() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', array('response'=>403));
    $makers = get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
    $maker = absint($_GET['manufacturer'] ?? 0);
    $page = max(1, absint($_GET['paged'] ?? 1));
    $args = array('role'=>'abh_partner','number'=>30,'offset'=>($page-1)*30,'orderby'=>'display_name','order'=>'ASC','count_total'=>true);
    if ($maker) $args['meta_query']=array(array('key'=>'_abhsp_manufacturer_id','value'=>$maker,'compare'=>'='));
    $query=new WP_User_Query($args);
    $url=admin_url('admin.php?page=abhsp-partner-management');
    $messages=array('suspended'=>'Partnerzugang gesperrt.','reactivated'=>'Partnerzugang reaktiviert.','invalid'=>'Aktion nicht zulässig oder Zugang bereits geändert.','busy'=>'Der Zugang wird gerade bearbeitet. Bitte erneut versuchen.');
    $notice=sanitize_key($_GET['pm_notice']??'');
    echo '<div class="wrap"><h1>ABH Partnerverwaltung</h1><p>Verwalten Sie die aktiven und gesperrten Mitarbeiterzugänge der Aufbauhersteller. Die Zuordnung zum Unternehmen bleibt bei einer Sperrung erhalten.</p>';
    if(isset($messages[$notice])) echo '<div class="notice notice-info"><p>'.esc_html($messages[$notice]).'</p></div>';
    echo '<p><a class="button" href="'.esc_url(admin_url('admin.php?page=abhsp-partners')).'">Offene Zugangs-Anfragen</a></p><form method="get"><input type="hidden" name="page" value="abhsp-partner-management"><label for="abhsp-pm-maker">Unternehmen </label><select id="abhsp-pm-maker" name="manufacturer"><option value="0">Alle Aufbauhersteller</option>';
    foreach($makers as $m) echo '<option value="'.esc_attr($m->ID).'" '.selected($maker,$m->ID,false).'>'.esc_html($m->post_title).'</option>';
    echo '</select> <button class="button">Filtern</button></form><p>'.esc_html(number_format_i18n($query->get_total())).' Partnerkonten</p><table class="widefat striped"><thead><tr><th>Mitarbeiter</th><th>Unternehmen</th><th>Status</th><th>Aktion</th></tr></thead><tbody>';
    foreach($query->get_results() as $u) {
        $mid=absint(get_user_meta($u->ID,'_abhsp_manufacturer_id',true));
        $suspended=abhsp_pm_suspended($u->ID);
        $valid=abhsp_safety_manufacturer_valid($mid);
        $status=$suspended?'Gesperrt':($valid?'Aktiv':'Zuordnung fehlt oder ist ungültig');
        echo '<tr><td><strong>'.esc_html($u->display_name).'</strong><br>'.esc_html($u->user_email).'</td><td>'.esc_html($valid?get_the_title($mid):'Nicht zugeordnet').'</td><td>'.esc_html($status).'</td><td>';
        if(abhsp_pm_manageable($u) && current_user_can('edit_user',$u->ID) && $u->ID!==get_current_user_id() && !is_super_admin($u->ID)){
            echo '<a class="button" href="'.esc_url(get_edit_user_link($u->ID)).'">Konto bearbeiten</a> ';
            if(!$suspended || $valid){
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline-block"><input type="hidden" name="action" value="abhsp_pm_access"><input type="hidden" name="user_id" value="'.esc_attr($u->ID).'"><input type="hidden" name="decision" value="'.($suspended?'reactivate':'suspend').'">';
                wp_nonce_field('abhsp_pm_access_'.$u->ID);
                echo '<button class="button">'.($suspended?'Reaktivieren':'Sperren').'</button></form>';
            }
        }
        echo '</td></tr>';
    }
    if(!$query->get_results()) echo '<tr><td colspan="4">Keine Partnerkonten gefunden.</td></tr>';
    echo '</tbody></table><p>';
    $pages=(int)ceil($query->get_total()/30);
    if($page>1) echo '<a class="button" href="'.esc_url(add_query_arg(array('manufacturer'=>$maker,'paged'=>$page-1),$url)).'">Zurück</a> ';
    if($page<$pages) echo '<a class="button" href="'.esc_url(add_query_arg(array('manufacturer'=>$maker,'paged'=>$page+1),$url)).'">Weiter</a>';
    echo '</p></div>';
}
add_action('admin_post_abhsp_pm_access', function () {
    if(!current_user_can('manage_options')) wp_die('Keine Berechtigung.','',array('response'=>403));
    $id=absint($_POST['user_id']??0);
    check_admin_referer('abhsp_pm_access_'.$id);
    if(!$id || $id===get_current_user_id() || is_super_admin($id) || !current_user_can('edit_user',$id)) wp_die('Keine Berechtigung.','',array('response'=>403));
    $decision=sanitize_key($_POST['decision']??'');
    $lock=abhsp_safety_lock('partner',$id);
    clean_user_cache($id);
    $user=get_user_by('id',$id);
    $notice='invalid';
    if(abhsp_pm_manageable($user)){
        if($decision==='suspend' && !abhsp_pm_suspended($id)){
            update_user_meta($id,'_abhsp_pm_previous_state',get_user_meta($id,'_abhsp_access_state',true));
            update_user_meta($id,'_abhsp_access_state','suspended');
            WP_Session_Tokens::get_instance($id)->destroy_all();
            $notice='suspended';
        } elseif($decision==='reactivate' && abhsp_pm_suspended($id) && abhsp_safety_manufacturer_valid(get_user_meta($id,'_abhsp_manufacturer_id',true))){
            $previous=get_user_meta($id,'_abhsp_pm_previous_state',true);
            if($previous==='approved'||$previous===''){
                if($previous==='') delete_user_meta($id,'_abhsp_access_state'); else update_user_meta($id,'_abhsp_access_state',$previous);
                delete_user_meta($id,'_abhsp_pm_previous_state');
                $notice='reactivated';
            }
        }
        if($notice!=='invalid'){
            update_user_meta($id,'_abhsp_pm_last_action',array('action'=>$notice,'by'=>get_current_user_id(),'at'=>current_time('mysql',true)));
        }
    }
    $lock->release();
    wp_safe_redirect(add_query_arg('pm_notice',$notice,admin_url('admin.php?page=abhsp-partner-management')));
    exit;
});
add_filter('wp_authenticate_user',function($user){
    if(abhsp_pm_manageable($user)&&abhsp_pm_suspended($user->ID)) return new WP_Error('abhsp_suspended','Ihr Partnerzugang ist derzeit gesperrt. Bitte wenden Sie sich an ABH Solutions.');
    return $user;
}, 30);

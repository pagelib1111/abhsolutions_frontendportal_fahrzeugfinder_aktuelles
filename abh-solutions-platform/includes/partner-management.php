<?php
if (!defined('ABSPATH')) exit;

/** Alpha 4: administrator-only account management; existing partner roles and ownership remain authoritative. */
function abhsp_pm_manageable($user) {
    return $user instanceof WP_User && count((array)$user->roles) === 1 && in_array('abh_partner', $user->roles, true);
}
/** Capability boundaries: account administration stays separate from content review. */
function abhsp_pm_can_manage() {
    return current_user_can('manage_options') && current_user_can('edit_users');
}
function abhsp_pm_suspended($id) {
    return get_user_meta($id, '_abhsp_access_state', true) === 'suspended';
}
add_action('admin_menu', function () {
    add_submenu_page('abhsp-dashboard', 'Partnerverwaltung', 'Partnerverwaltung', 'manage_options', 'abhsp-partner-management', 'abhsp_pm_page');
}, 30);
function abhsp_pm_page() {
    if (!abhsp_pm_can_manage()) wp_die('Keine Berechtigung.', '', array('response'=>403));
    $makers = get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
    $maker = absint($_GET['manufacturer'] ?? 0);
    $page = max(1, min(100000, absint($_GET['paged'] ?? 1)));
    $args = array('role'=>'abh_partner','number'=>30,'offset'=>($page-1)*30,'orderby'=>'display_name','order'=>'ASC','count_total'=>true);
    if ($maker) $args['meta_query']=array(array('key'=>'_abhsp_manufacturer_id','value'=>$maker,'compare'=>'='));
    $query=new WP_User_Query($args);
    $url=admin_url('admin.php?page=abhsp-partner-management');
    $messages=array('suspended'=>'Partnerzugang gesperrt.','reactivated'=>'Partnerzugang reaktiviert.','invalid'=>'Aktion nicht zulässig oder Zugang bereits geändert.','busy'=>'Der Zugang wird gerade bearbeitet. Bitte erneut versuchen.','invited'=>'Einladung versendet.','mail_failed'=>'Konto angelegt, E-Mail konnte nicht gesendet werden. Bitte Bestätigungslink unter Partnerzugänge erneut senden.','exists'=>'Diese E-Mail-Adresse ist bereits registriert.');
    $notice=sanitize_key($_GET['pm_notice']??'');
    echo '<div class="wrap"><h1>ABH Partnerverwaltung</h1><p>Verwalten Sie die aktiven und gesperrten Mitarbeiterzugänge der Aufbauhersteller. Die Zuordnung zum Unternehmen bleibt bei einer Sperrung erhalten.</p>';
    if(isset($messages[$notice])) echo '<div class="notice notice-info"><p>'.esc_html($messages[$notice]).'</p></div>';
    echo '<details style="margin:16px 0;padding:16px;background:white;border:1px solid #ccd0d4"><summary><strong>Mitarbeiter einladen</strong></summary><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="abhsp_pm_invite">';
    wp_nonce_field('abhsp_pm_invite');
    echo '<p><label>Name <input name="display_name" required maxlength="120"></label> <label>E-Mail <input type="email" name="email" required></label></p><p><label>Unternehmen <select name="manufacturer" required><option value="">Bitte auswählen</option>';
    foreach($makers as $m) echo '<option value="'.esc_attr($m->ID).'">'.esc_html($m->post_title).'</option>';
    echo '</select></label></p><p>Die Einladung verwendet die vorhandene E-Mail-Bestätigung und anschließende zentrale Freigabe.</p><button class="button button-primary">Einladung versenden</button></form></details>';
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
    if(!abhsp_pm_can_manage()) wp_die('Keine Berechtigung.','',array('response'=>403));
    $id=absint($_POST['user_id']??0);
    check_admin_referer('abhsp_pm_access_'.$id);
    if(!$id || $id===get_current_user_id() || is_super_admin($id) || !current_user_can('edit_user',$id)) wp_die('Keine Berechtigung.','',array('response'=>403));
    $decision=sanitize_key($_POST['decision']??'');
    $lock=abhsp_safety_lock('partner',$id);
    clean_user_cache($id);
    $user=get_user_by('id',$id);
    $notice='invalid';
    if(abhsp_pm_manageable($user)){
        if($decision==='suspend' && !abhsp_pm_suspended($id) && in_array(get_user_meta($id,'_abhsp_access_state',true),array('','approved'),true)){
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
    if($user instanceof WP_User && in_array('abh_partner',(array)$user->roles,true) && abhsp_pm_suspended($user->ID)) return new WP_Error('abhsp_suspended','Ihr Partnerzugang ist derzeit gesperrt. Bitte wenden Sie sich an ABH Solutions.');
    return $user;
}, 30);

add_action('admin_post_abhsp_pm_invite',function(){
    if(!abhsp_pm_can_manage() || !current_user_can('create_users')) wp_die('Keine Berechtigung.','',array('response'=>403));
    check_admin_referer('abhsp_pm_invite');
    $name=sanitize_text_field(wp_unslash($_POST['display_name']??''));
    $email=sanitize_email(wp_unslash($_POST['email']??''));
    $mid=absint($_POST['manufacturer']??0);
    $url=admin_url('admin.php?page=abhsp-partner-management');
    if(!$name||strlen($name)>480||strlen($email)>190||!is_email($email)||!abhsp_safety_manufacturer_valid($mid)||!get_role('abh_partner_pending')) wp_die('Bitte gültige Angaben machen.');
    if(email_exists($email)){wp_safe_redirect(add_query_arg('pm_notice','exists',$url));exit;}
    $login='abh-'.strtolower(wp_generate_password(20,false,false));
    $lock=abhsp_safety_lock('invite',hash('sha256',strtolower($email)));
    if(email_exists($email)){$lock->release();wp_safe_redirect(add_query_arg('pm_notice','exists',$url));exit;}
    $id=wp_insert_user(array('user_login'=>$login,'user_pass'=>wp_generate_password(40,true,true),'user_email'=>$email,'display_name'=>$name,'role'=>'abh_partner_pending'));
    if(is_wp_error($id)) wp_die('Einladung konnte nicht angelegt werden.');
    update_user_meta($id,'_abhsp_manufacturer_id',$mid);
    update_user_meta($id,'_abhsp_contact_name',$name);
    update_user_meta($id,'_abhsp_email_verified','0');
    update_user_meta($id,'_abhsp_access_state','email_pending');
    update_user_meta($id,'_abhsp_pm_invited_by',get_current_user_id());
    $token=wp_generate_password(40,false,false);
    update_user_meta($id,'_abhsp_email_token_hash',wp_hash($token,'abhsp_partner_email'));
    update_user_meta($id,'_abhsp_email_token_expires',time()+DAY_IN_SECONDS);
    $verify=add_query_arg(array('action'=>'abhsp_verify_partner','uid'=>$id,'token'=>$token),admin_url('admin-post.php'));
    $body='<div style="font-family:Arial,sans-serif;color:#14233f;max-width:640px"><div style="background:#005eab;color:white;padding:20px"><strong>ABH SOLUTIONS · PARTNERPORTAL</strong></div><div style="padding:24px;border:1px solid #e3e9f0"><h2>Ihre Einladung zum Partnerportal</h2><p>Guten Tag '.esc_html($name).',</p><p>ABH Solutions hat Sie eingeladen, das Partnerportal für <strong>'.esc_html(get_the_title($mid)).'</strong> zu nutzen.</p><p><a href="'.esc_url($verify).'" style="display:inline-block;background:#005eab;color:white;padding:12px 18px">E-Mail-Adresse bestätigen</a></p><p>Der Link ist 24 Stunden gültig. Nach Bestätigung und Freigabe erhalten Sie Ihre Zugangsinformationen.</p></div></div>';
    $lock->release();
    $sent=wp_mail($email,'Ihre Einladung zum ABH Partnerportal',$body,array('Content-Type: text/html; charset=UTF-8'));
    wp_safe_redirect(add_query_arg('pm_notice',$sent?'invited':'mail_failed',$url));exit;
});

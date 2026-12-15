<?php
/** Beta 2 | Editorial monitoring, read-only by default. */
defined('ABSPATH') || exit;
function abhsp_monitor_sanitize_policy($raw){
    if(!is_array($raw))$raw=array();
    return array('stale'=>max(7,min(365,is_scalar($raw['stale']??null)?(int)$raw['stale']:60)),'reserved'=>max(1,min(90,is_scalar($raw['reserved']??null)?(int)$raw['reserved']:14)));
}
function abhsp_monitor_policy(){
    $raw=get_option('abhsp_monitor_policy',array());if(!is_array($raw))$raw=array();
    return abhsp_monitor_sanitize_policy($raw);
}
function abhsp_monitor_flags($age,$status,$missing,$policy){
    $flags=array();
    if($status==='sold')return $flags;
    if($age!==null&&$age>=$policy['stale'])$flags['stale']='Angebot länger nicht aktualisiert';
    if($status==='reserved'&&$age!==null&&$age>=$policy['reserved'])$flags['reserved']='Reserviertes Angebot prüfen';
    if($missing)$flags['incomplete']='Angaben ergänzen: '.implode(', ',$missing);
    return $flags;
}
function abhsp_monitor_rows($page=1,$limit=50){
    $policy=abhsp_monitor_policy();$page=max(1,(int)$page);$limit=max(1,min(100,(int)$limit));
    $q=new WP_Query(array('post_type'=>'abh_vehicle','post_status'=>'publish','has_password'=>false,'posts_per_page'=>$limit,'paged'=>$page,'orderby'=>'modified','order'=>'ASC'));
    $rows=array();$now=time();
    foreach($q->posts as $p){
        if(!abhsp_detail_public_vehicle($p))continue;
        $id=$p->ID;$status=get_post_meta($id,'_abhsp_availability',true);if($status==='sold')continue;
        $modified=get_post_modified_time('U',true,$p);$age=$modified?max(0,(int)floor(($now-$modified)/86400)):null;
        $missing=array();foreach(array('body_type'=>'Aufbauart','application'=>'Einsatzbereich','availability'=>'Verfügbarkeit','base_vehicle'=>'Basisfahrzeug','location'=>'Standort') as $key=>$label){$v=get_post_meta($id,'_abhsp_'.$key,true);if(!is_scalar($v)||trim((string)$v)==='')$missing[]=$label;}
        if(!abhsp_detail_gallery_ids($id))$missing[]='Fahrzeugbild';
        $flags=abhsp_monitor_flags($age,$status,$missing,$policy);if(!$flags)continue;
        $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));$maker=get_post($mid);
        $rows[]=array('id'=>$id,'title'=>$p->post_title,'manufacturer_id'=>$mid,'manufacturer'=>$maker&&$maker->post_type==='abh_manufacturer'?$maker->post_title:'Nicht zugeordnet','age'=>$age,'flags'=>$flags,'status'=>$status);
    }
    return array('rows'=>$rows,'pages'=>max(1,(int)$q->max_num_pages),'page'=>$page);
}
add_action('admin_menu',function(){add_submenu_page('abhsp-dashboard','Angebotsmonitor','Angebotsmonitor','manage_options','abhsp-offer-monitor','abhsp_monitor_page');},30);
function abhsp_monitor_page(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.');
    $policy=abhsp_monitor_policy();$page=isset($_GET['monitor_page'])&&is_scalar($_GET['monitor_page'])?max(1,absint($_GET['monitor_page'])):1;$data=abhsp_monitor_rows($page);
    echo '<div class="wrap"><h1>ABH Angebotsmonitor</h1><p>Handlungsbedarf bei veröffentlichten Fahrzeugen. Keine automatische Änderung und kein E-Mail-Versand.</p><p>Aktualitätsprüfung: '.esc_html($policy['stale']).' Tage. Reservierungsprüfung: '.esc_html($policy['reserved']).' Tage seit letzter Angebotsänderung (nicht seit Reservierungsbeginn).</p><table class="widefat striped"><thead><tr><th>Fahrzeug</th><th>Aufbauhersteller</th><th>Seit Änderung</th><th>Empfehlung</th></tr></thead><tbody>';
    foreach($data['rows'] as $r){echo '<tr><td><a href="'.esc_url(admin_url('admin.php?page=abhsp-edit-entry&entry='.$r['id'])).'">'.esc_html($r['title']).'</a></td><td>'.esc_html($r['manufacturer']).'</td><td>'.esc_html($r['age']===null?'Unbekannt':$r['age'].' Tage').'</td><td>'.esc_html(implode(' · ',$r['flags'])).'</td></tr>';}
    if(!$data['rows'])echo '<tr><td colspan="4">Auf dieser Seite besteht kein erkannter Handlungsbedarf.</td></tr>';
    echo '</tbody></table><p>Seite '.esc_html($data['page']).' von '.esc_html($data['pages']).' (Fahrzeugbestand vor Prüfung)</p>';
    foreach(array('Zurück'=>$page-1,'Weiter'=>$page+1) as $label=>$n)if($n>=1&&$n<=$data['pages'])echo '<a class="button" href="'.esc_url(admin_url('admin.php?page=abhsp-offer-monitor&monitor_page='.$n)).'">'.esc_html($label).'</a> ';
    abhsp_monitor_settings_html($policy);
    abhsp_monitor_preview_html();
    echo '</div>';
}

/** Settings are written only after explicit admin POST and nonce validation. */
add_action('admin_post_abhsp_monitor_settings',function(){
    if(!current_user_can('manage_options'))wp_die('Keine Berechtigung.', '',array('response'=>403));
    check_admin_referer('abhsp_monitor_settings');
    $raw=isset($_POST['policy'])&&is_array($_POST['policy'])?wp_unslash($_POST['policy']):array();
    update_option('abhsp_monitor_policy',abhsp_monitor_sanitize_policy($raw),false);
    wp_safe_redirect(admin_url('admin.php?page=abhsp-offer-monitor&monitor_saved=1'));exit;
});
function abhsp_monitor_settings_html($policy){
    if(isset($_GET['monitor_saved'])&&$_GET['monitor_saved']==='1')echo '<div class="notice notice-success inline"><p>Einstellungen gespeichert.</p></div>';
    echo '<hr><h2>Prüfintervalle</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="abhsp_monitor_settings">';
    wp_nonce_field('abhsp_monitor_settings');
    echo '<table class="form-table"><tr><th><label for="abh-monitor-stale">Aktualität (Tage)</label></th><td><input id="abh-monitor-stale" type="number" name="policy[stale]" min="7" max="365" required value="'.esc_attr($policy['stale']).'"></td></tr><tr><th><label for="abh-monitor-reserved">Reservierungen (Tage)</label></th><td><input id="abh-monitor-reserved" type="number" name="policy[reserved]" min="1" max="90" required value="'.esc_attr($policy['reserved']).'"></td></tr></table><button class="button button-primary">Prüfintervalle speichern</button></form>';
}
/** Preview only: no recipient resolution from customer inquiry addresses; no mail function. */
function abhsp_monitor_groups($rows){
    $groups=array();$unassigned=array();
    foreach($rows as $r){
        $mid=(int)($r['manufacturer_id']??0);
        if($mid<1){$unassigned[]=$r;continue;}
        if(!isset($groups[$mid]))$groups[$mid]=array('manufacturer'=>$r['manufacturer'],'rows'=>array());
        $groups[$mid]['rows'][]=$r;
    }
    return array('groups'=>$groups,'unassigned'=>$unassigned);
}
function abhsp_monitor_digest_text($group){
    $lines=array('Guten Tag,','','bitte überprüfen Sie die folgenden Fahrzeugangebote im ABH Partnerportal:','');
    foreach($group['rows'] as $r){$lines[]=wp_strip_all_tags($r['title']).' (Angebot #'.(int)$r['id'].')';foreach($r['flags'] as $flag)$lines[]='- '.wp_strip_all_tags($flag);$lines[]='';}
    $lines[]='Vielen Dank für Ihre Unterstützung.';$lines[]='Ihr ABH Solutions Team';
    return implode("\n",$lines);
}
function abhsp_monitor_preview_html(){
    echo '<hr><h2>Herstellererinnerungen – Testmodus</h2><p>Es werden keine E-Mails versendet. Vorschau für maximal 500 veröffentlichte Fahrzeuge. Empfänger werden erst nach ausdrücklicher Einrichtung einer separaten Erinnerungsadresse freigegeben.</p>';
    if(!isset($_GET['monitor_preview'])||$_GET['monitor_preview']!=='1'){echo '<p><a class="button" href="'.esc_url(admin_url('admin.php?page=abhsp-offer-monitor&monitor_preview=1')).'">Erinnerungsvorschau erstellen</a></p>';return;}
    $rows=array();$pages=1;for($i=1;$i<=min(5,$pages);$i++){$d=abhsp_monitor_rows($i,100);$pages=$d['pages'];$rows=array_merge($rows,$d['rows']);}
    if($pages>5)echo '<div class="notice notice-warning inline"><p>Vorschau begrenzt: Nicht alle Angebote wurden geprüft. Kein Versand zulässig.</p></div>';
    $grouped=abhsp_monitor_groups($rows);
    if(!$grouped['groups'])echo '<p>Keine herstellerbezogenen Erinnerungen in der Vorschau.</p>';
    foreach($grouped['groups'] as $mid=>$group){
        $maker=get_post($mid);if(!$maker||$maker->post_type!=='abh_manufacturer'||$maker->post_status!=='publish'||$maker->post_password!==''){echo '<p>Herstellerzuordnung #'.esc_html($mid).' prüfen.</p>';continue;}
        echo '<details style="margin:12px 0;padding:12px;border:1px solid #ccd0d4;background:#fff"><summary><strong>'.esc_html($group['manufacturer']).' – '.esc_html(count($group['rows'])).' Angebote</strong></summary><p>Betreff: ABH Solutions | Bitte Fahrzeugangebote prüfen</p><pre style="white-space:pre-wrap">'.esc_html(abhsp_monitor_digest_text($group)).'</pre></details>';
    }
    if($grouped['unassigned'])echo '<p>'.esc_html(count($grouped['unassigned'])).' Angebote ohne Herstellerzuordnung. Nur redaktionell prüfen.</p>';
}

<?php
/** Beta 2 | Editorial monitoring, read-only by default. */
defined('ABSPATH') || exit;
function abhsp_monitor_policy(){
    $raw=get_option('abhsp_monitor_policy',array());if(!is_array($raw))$raw=array();
    return array('stale'=>max(7,min(365,(int)($raw['stale']??60))),'reserved'=>max(1,min(90,(int)($raw['reserved']??14))));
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
        $rows[]=array('id'=>$id,'title'=>$p->post_title,'manufacturer'=>$maker&&$maker->post_type==='abh_manufacturer'?$maker->post_title:'Nicht zugeordnet','age'=>$age,'flags'=>$flags,'status'=>$status);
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
    echo '</div>';
}

<?php
/** Alpha 2: read-only dashboard rendering. All write operations remain in Alpha 1 handlers. */
if (!defined('ABSPATH')) exit;

function abhsp_pc_param($key,$default='') {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
}
function abhsp_pc_scope($user,$admin,$requested) {
    // Never use a requested manufacturer for a partner. Null means access denied; 0 means admin overview only.
    if (!$admin) {
        if (!$user || empty($user->ID)) return null;
        $id=absint(get_user_meta($user->ID,'_abhsp_manufacturer_id',true));
        return abhsp_safety_partner_allowed($user,$id) ? $id : null;
    }
    if ($requested==='' || $requested==='all') return 0;
    if (!is_string($requested) || !ctype_digit($requested)) return null;
    $id=absint($requested);
    return abhsp_safety_manufacturer_valid($id) ? $id : null;
}
function abhsp_pc_query_args($scope,$admin,$type,$state='',$search='',$sort='recent',$page=1,$limit=12) {
    if ($scope===null || (!$admin && !$scope) || ($scope && !abhsp_safety_manufacturer_valid($scope))) return null;
    if (!in_array($type,array('abh_vehicle','abh_update','abh_submission'),true)) return null;
    $args=array('post_type'=>$type,'post_status'=>$type==='abh_submission'?array('pending','publish'):'publish','posts_per_page'=>$limit,'paged'=>max(1,$page),'ignore_sticky_posts'=>true,'no_found_rows'=>false,'orderby'=>$sort==='title'?array('title'=>'ASC','ID'=>'ASC'):array('modified'=>'DESC','ID'=>'DESC'));
    if ($scope) $args['meta_query'][]=array('key'=>'_abhsp_manufacturer_id','value'=>$scope,'compare'=>'=','type'=>'NUMERIC');
    if ($type==='abh_submission' && $state!=='') {
        if (!in_array($state,array('pending','changes','approved','rejected'),true)) return null;
        $args['meta_query'][]=array('key'=>'_abhsp_review_state','value'=>$state,'compare'=>'=');
        if ($state==='pending'||$state==='changes') {
            $args['meta_query'][]=array('relation'=>'OR',array('key'=>'_abhsp_published_id','compare'=>'NOT EXISTS'),array('key'=>'_abhsp_published_id','value'=>'0','compare'=>'=','type'=>'NUMERIC'),array('key'=>'_abhsp_published_id','value'=>'','compare'=>'='));
        }
    }
    if ($search!=='') $args['s']=$search;
    return $args;
}
function abhsp_pc_query($scope,$admin,$type,$state='',$search='',$sort='recent',$page=1,$limit=12) {
    $args=abhsp_pc_query_args($scope,$admin,$type,$state,$search,$sort,$page,$limit);
    return $args===null?null:new WP_Query($args);
}
function abhsp_pc_count($scope,$admin,$type,$state='') {
    $args=abhsp_pc_query_args($scope,$admin,$type,$state,'','recent',1,1);
    if ($args===null) return 0;
    $args['fields']='ids';$args['update_post_meta_cache']=false;$args['update_post_term_cache']=false;
    $q=new WP_Query($args);return (int)$q->found_posts;
}
function abhsp_pc_url($scope,$admin,$params=array()) {
    if ($admin) $params=array_merge(array('abpc_scope'=>$scope?(string)$scope:'all'),$params);
    return $params?add_query_arg($params,get_permalink()):get_permalink();
}
function abhsp_pc_icon($name) {
    $paths=array(
        'truck'=>'<path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'news'=>'<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16h.01"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'arrow'=>'<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'shield'=>'<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6zM9 12l2 2 4-4"/>',
        'history'=>'<path d="M3 12a9 9 0 1 1 3 7M3 5v7h7M12 7v6l4 2"/>',
        'search'=>'<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>'
    );
    return '<svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['news']).'</svg>';
}
function abhsp_pc_state_label($state) {
    return array('pending'=>'In Prüfung','changes'=>'Überarbeitung nötig','approved'=>'Freigegeben','rejected'=>'Abgelehnt','submitted'=>'Eingereicht')[$state]??'Unbekannter Status';
}
function abhsp_pc_state_class($state) {
    return in_array($state,array('pending','changes','approved','rejected','submitted','available','reserved','sold','on_request','preparing'),true)?$state:'unknown';
}
function abhsp_pc_badge($state,$label) {
    return '<span class="abpc-badge abpc-badge--'.esc_attr(abhsp_pc_state_class($state)).'">'.esc_html($label).'</span>';
}
function abhsp_pc_maker($id) {
    $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
    return abhsp_safety_manufacturer_valid($mid)?get_the_title($mid):'Ohne gültige Herstellerzuordnung';
}
function abhsp_pc_entry_card($entry,$scope,$admin) {
    $id=$entry->ID;$vehicle=$entry->post_type==='abh_vehicle';$mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));
    $state=$vehicle?get_post_meta($id,'_abhsp_availability',true):'approved';
    $state=is_string($state)?$state:'';
    $label=$vehicle?(abhsp_safety_availability_labels()[$state]??'Nicht hinterlegt'):'Veröffentlicht';
    $image=get_the_post_thumbnail($id,'medium_large',array('loading'=>'lazy','decoding'=>'async','class'=>'abpc-thumb-img'));
    $editable=abhsp_safety_manufacturer_valid($mid);
    $url=abhsp_pc_url($scope,$admin,array('abhsp_edit'=>$id)).'#abhsp-neueinreichung';
    echo '<article class="abpc-entry"><div class="abpc-thumb">'.($image?:'<div class="abpc-thumb-empty">'.abhsp_pc_icon($vehicle?'truck':'news').'<span>Kein Bild hinterlegt</span></div>').'</div><div class="abpc-entry-body"><div class="abpc-entry-meta"><span>'.esc_html($vehicle?'FAHRZEUG':'AKTUELLES').'</span>'.abhsp_pc_badge($state,$label).'</div><h3>'.esc_html($entry->post_title).'</h3>';
    if ($admin) echo '<p class="abpc-maker">'.esc_html(abhsp_pc_maker($id)).'</p>';
    $description=get_post_meta($id,'_abhsp_summary',true)?:$entry->post_excerpt;
    if ($description) echo '<p class="abpc-excerpt">'.esc_html(wp_trim_words(wp_strip_all_tags($description),22,' …')).'</p>';
    echo '<p class="abpc-date">Geändert: '.esc_html(get_the_modified_date('d.m.Y',$entry)).'</p><div class="abpc-entry-actions"><a class="abpc-link" href="'.esc_url(get_permalink($id)).'">Ansehen '.abhsp_pc_icon('arrow').'</a>';
    if ($editable) echo '<a class="abpc-btn abpc-btn-small" href="'.esc_url($url).'">Bearbeiten</a>';
    else echo '<span class="abpc-date">Zuordnung in Redaktion klären</span>';
    echo '</div>';
    if ($vehicle && $editable) {
        echo '<details class="abpc-status-change"><summary>Verfügbarkeit ändern</summary><form method="post" action="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>'vehicles'))).'">'.wp_nonce_field('abhsp_quick_status_'.$id,'abhsp_quick_status_nonce',true,false).'<input type="hidden" name="abhsp_quick_status_submit" value="1"><input type="hidden" name="vehicle_id" value="'.esc_attr($id).'"><label class="abpc-field">Neuer Status '.abhsp_safety_status_select('availability',$state).'</label><button class="abpc-btn abpc-btn-small" type="submit">Zur Freigabe senden</button></form></details>';
    }
    echo '</div></article>';
}
function abhsp_pc_submission_card($entry,$scope,$admin,$history=false) {
    $id=$entry->ID;$state=get_post_meta($id,'_abhsp_review_state',true);$state=is_string($state)?$state:'';$kind=get_post_meta($id,'_abhsp_type',true)==='vehicle'?'Fahrzeug':'Aktuelles';
    $log=get_post_meta($id,'_abhsp_review_log',true);$log=is_array($log)?$log:array();$last=$log?end($log):array();$note=get_post_meta($id,'_abhsp_review_note',true);
    $valid=abhsp_safety_manufacturer_valid(get_post_meta($id,'_abhsp_manufacturer_id',true));
    echo '<article class="abpc-request"><div class="abpc-request-icon">'.abhsp_pc_icon($state==='changes'?'alert':'history').'</div><div class="abpc-request-body"><div class="abpc-entry-meta"><span>'.esc_html($kind.($admin?' · '.abhsp_pc_maker($id):'')).'</span>'.abhsp_pc_badge($state,abhsp_pc_state_label($state)).'</div><h3>'.esc_html($entry->post_title).'</h3><p class="abpc-date">'.esc_html(get_the_modified_date('d.m.Y H:i',$entry)).'</p>';
    if ($note || !empty($last['note'])) echo '<p class="abpc-review-note">'.esc_html($note?:$last['note']).'</p>';
    if ($history && $log) {
        echo '<details class="abpc-history"><summary>Verlauf anzeigen ('.count($log).')</summary><ol>';
        foreach(array_reverse($log) as $event) echo '<li><strong>'.esc_html(abhsp_pc_state_label($event['state']??'')).'</strong><span>'.esc_html($event['date']??'').'</span>'.(!empty($event['note'])?'<p>'.esc_html($event['note']).'</p>':'').'</li>';
        echo '</ol></details>';
    }
    if ($state==='changes' && $valid && !absint(get_post_meta($id,'_abhsp_published_id',true))) echo '<a class="abpc-btn abpc-btn-small" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abhsp_correct'=>$id)).'#abhsp-neueinreichung').'">Überarbeiten '.abhsp_pc_icon('arrow').'</a>';
    if ($admin && abhsp_safety_review_open($entry)) echo '<a class="abpc-link" href="'.esc_url(admin_url('admin.php?page=abhsp-review&submission='.$id)).'">In der Redaktion prüfen '.abhsp_pc_icon('arrow').'</a>';
    echo '</div></article>';
}
function abhsp_pc_search_form($scope,$admin,$view,$search,$sort,$state) {
    echo '<form method="get" class="abpc-toolbar" action="'.esc_url(get_permalink()).'">';
    if (get_option('permalink_structure')==='') echo '<input type="hidden" name="page_id" value="'.esc_attr(get_the_ID()).'">';
    if ($admin) echo '<input type="hidden" name="abpc_scope" value="'.esc_attr($scope?:'all').'">';
    echo '<input type="hidden" name="abpc_view" value="'.esc_attr($view).'"><label class="abpc-field abpc-search">Suchen<span>'.abhsp_pc_icon('search').'<input type="search" name="abpc_q" maxlength="120" value="'.esc_attr($search).'" placeholder="Titel oder Stichwort"></span></label>';
    if ($view==='reviews'||$view==='history') {
        $states=$view==='reviews'?array(''=>'Alle offenen Vorgänge','pending'=>'In Prüfung','changes'=>'Handlungsbedarf'):array(''=>'Alle Vorgänge','pending'=>'In Prüfung','changes'=>'Handlungsbedarf','approved'=>'Freigegeben','rejected'=>'Abgelehnt');
        echo '<label class="abpc-field">Status<select name="abpc_state">';foreach($states as $key=>$label)echo '<option value="'.esc_attr($key).'"'.selected($state,$key,false).'>'.esc_html($label).'</option>';echo '</select></label>';
    }
    echo '<label class="abpc-field">Sortierung<select name="abpc_sort"><option value="recent"'.selected($sort,'recent',false).'>Zuletzt geändert</option><option value="title"'.selected($sort,'title',false).'>Titel A–Z</option></select></label><button class="abpc-btn abpc-btn-small" type="submit">Anwenden</button><a class="abpc-link" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>$view))).'">Zurücksetzen</a></form>';
}
function abhsp_pc_paginate($q,$scope,$admin,$params,$page) {
    if (!$q || $q->max_num_pages<2) return;
    echo '<nav class="abpc-pagination" aria-label="Seitennavigation">';
    if($page>1)echo '<a class="abpc-btn abpc-btn-small abpc-btn-outline" href="'.esc_url(abhsp_pc_url($scope,$admin,array_merge($params,array('abpc_page'=>$page-1)))).'">Zurück</a>';
    echo '<span>Seite '.esc_html($page).' von '.esc_html($q->max_num_pages).'</span>';
    if($page<$q->max_num_pages)echo '<a class="abpc-btn abpc-btn-small abpc-btn-outline" href="'.esc_url(abhsp_pc_url($scope,$admin,array_merge($params,array('abpc_page'=>$page+1)))).'">Weiter</a>';
    echo '</nav>';
}
function abhsp_pc_render($scope,$admin,$notice,$wizard_open) {
    $maker=$scope?get_the_title($scope):'ABH Administration';
    $view=abhsp_pc_param('abpc_view','overview');if(!in_array($view,array('overview','vehicles','news','reviews','history'),true))$view='overview';
    $search=substr(abhsp_pc_param('abpc_q'),0,120);$sort=abhsp_pc_param('abpc_sort')==='title'?'title':'recent';$state=abhsp_pc_param('abpc_state');
    if(!in_array($state,array('pending','changes','approved','rejected'),true)||($view==='reviews'&&!in_array($state,array('pending','changes'),true)))$state='';
    $page=max(1,min(100000,absint(abhsp_pc_param('abpc_page','1'))));
    echo '<header class="abpc-hero"><div class="abpc-hero-copy"><span class="abpc-kicker">ABH SOLUTIONS / PARTNER CENTER</span><h2>Willkommen, '.esc_html($maker).'.</h2><p>Ihr zentraler Arbeitsplatz für Fahrzeugangebote, Neuigkeiten und Freigaben.</p><div class="abpc-hero-actions"><a class="abpc-btn" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_new'=>'vehicle')).'#abhsp-neueinreichung').'">'.abhsp_pc_icon('plus').' Fahrzeug erstellen</a><a class="abpc-btn abpc-btn-ghost" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_new'=>'news')).'#abhsp-neueinreichung').'">'.abhsp_pc_icon('plus').' Neuigkeit erstellen</a></div></div><div class="abpc-hero-aside"><span class="abpc-secure">'.abhsp_pc_icon('shield').' Geschützter Partnerbereich</span><span>'.esc_html($admin?'Administrationsansicht':'Herstellerzugang').'</span><a href="'.esc_url(wp_logout_url(get_permalink())).'">Abmelden</a></div></header>';
    if($notice)echo $notice; // generated and escaped by the existing portal controller
    if($admin){
        echo '<div class="abpc-scope"><div><strong>Herstellerperspektive</strong><p>Administrationsansicht – kein Rollenwechsel.</p></div><form method="get" action="'.esc_url(get_permalink()).'">';
        if(get_option('permalink_structure')==='')echo '<input type="hidden" name="page_id" value="'.esc_attr(get_the_ID()).'">';
        echo '<input type="hidden" name="abpc_view" value="'.esc_attr($view).'"><label class="abpc-field"><span class="abpc-sr">Aufbauhersteller auswählen</span><select name="abpc_scope"><option value="all"'.selected($scope,0,false).'>Alle Aufbauhersteller</option>';
        foreach(get_posts(array('post_type'=>'abh_manufacturer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC')) as $m)echo '<option value="'.esc_attr($m->ID).'"'.selected($scope,$m->ID,false).'>'.esc_html($m->post_title).'</option>';
        echo '</select></label><button class="abpc-btn abpc-btn-small" type="submit">Anzeigen</button></form></div>';
    }
    $counts=array('vehicles'=>abhsp_pc_count($scope,$admin,'abh_vehicle'),'news'=>abhsp_pc_count($scope,$admin,'abh_update'),'pending'=>abhsp_pc_count($scope,$admin,'abh_submission','pending'),'changes'=>abhsp_pc_count($scope,$admin,'abh_submission','changes'));
    echo '<div class="abpc-kpis">';
    foreach(array(array('vehicles','truck','Fahrzeuge','Veröffentlicht'),array('news','news','Neuigkeiten','Veröffentlicht'),array('pending','clock','In Prüfung','Bei der ABH Redaktion'),array('changes','alert','Handlungsbedarf','Überarbeitung erforderlich')) as $k){
        $params=in_array($k[0],array('pending','changes'),true)?array('abpc_view'=>'reviews','abpc_state'=>$k[0]):array('abpc_view'=>$k[0]);
        echo '<a class="abpc-kpi" href="'.esc_url(abhsp_pc_url($scope,$admin,$params)).'"><span class="abpc-kpi-top"><span class="abpc-icon">'.abhsp_pc_icon($k[1]).'</span>'.abhsp_pc_icon('arrow').'</span><strong>'.esc_html($counts[$k[0]]).'</strong><span class="abpc-kpi-label">'.esc_html($k[2]).'</span><small>'.esc_html($k[3]).'</small></a>';
    }
    echo '</div><nav class="abpc-nav" aria-label="Partner Center Navigation">';
    foreach(array('overview'=>'Übersicht','vehicles'=>'Fahrzeuge','news'=>'Aktuelles','reviews'=>'Freigaben','history'=>'Historie') as $key=>$label)echo '<a'.($view===$key&&!$wizard_open?' aria-current="page"':'').' href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>$key))).'">'.esc_html($label).($key==='reviews'?' <span>'.esc_html($counts['pending']+$counts['changes']).'</span>':'').'</a>';
    if($admin && current_user_can('manage_options')) echo '<a href="'.esc_url(add_query_arg('manufacturer',$scope,admin_url('admin.php?page=abhsp-partner-management'))).'">Partnerverwaltung</a>';
    echo '</nav>';
    if($wizard_open)return;
    if($view==='overview'){
        echo '<div class="abpc-overview"><section class="abpc-surface"><div class="abpc-section-head"><div><span class="abpc-overline">IHRE NÄCHSTEN SCHRITTE</span><h3>Handlungsbedarf</h3></div><a class="abpc-link" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>'reviews'))).'">Alle Freigaben '.abhsp_pc_icon('arrow').'</a></div>';
        $q=abhsp_pc_query($scope,$admin,'abh_submission','changes','','recent',1,4);
        if($q&&$q->posts)foreach($q->posts as $item)abhsp_pc_submission_card($item,$scope,$admin);else echo '<div class="abpc-empty">'.abhsp_pc_icon('shield').'<strong>Alles auf dem aktuellen Stand.</strong><p>Aktuell sind keine Überarbeitungen erforderlich.</p></div>';
        echo '</section><section class="abpc-surface"><div class="abpc-section-head"><div><span class="abpc-overline">TRANSPARENZ</span><h3>Letzte Vorgänge</h3></div><a class="abpc-link" href="'.esc_url(abhsp_pc_url($scope,$admin,array('abpc_view'=>'history'))).'">Historie '.abhsp_pc_icon('arrow').'</a></div>';
        $q=abhsp_pc_query($scope,$admin,'abh_submission','','','recent',1,4);
        if($q&&$q->posts)foreach($q->posts as $item)abhsp_pc_submission_card($item,$scope,$admin);else echo '<div class="abpc-empty">'.abhsp_pc_icon('history').'<strong>Noch keine Vorgänge.</strong><p>Ihre Einreichungen erscheinen hier.</p></div>';
        echo '</section></div>';
    }else{
        $labels=array('vehicles'=>'Fahrzeugverwaltung','news'=>'Neuigkeiten verwalten','reviews'=>'Freigaben und Rückmeldungen','history'=>'Vorgangshistorie');
        echo '<section class="abpc-surface"><div class="abpc-section-head"><div><span class="abpc-overline">PARTNER CENTER</span><h3>'.esc_html($labels[$view]).'</h3></div></div>';
        abhsp_pc_search_form($scope,$admin,$view,$search,$sort,$state);
        $type=$view==='vehicles'?'abh_vehicle':($view==='news'?'abh_update':'abh_submission');
        $args=abhsp_pc_query_args($scope,$admin,$type,$type==='abh_submission'?$state:'',$search,$sort,$page,12);
        if($view==='reviews'&&$state===''){
            $args['meta_query'][]=array('key'=>'_abhsp_review_state','value'=>array('pending','changes'),'compare'=>'IN');
            $args['meta_query'][]=array('relation'=>'OR',array('key'=>'_abhsp_published_id','compare'=>'NOT EXISTS'),array('key'=>'_abhsp_published_id','value'=>'0','compare'=>'=','type'=>'NUMERIC'),array('key'=>'_abhsp_published_id','value'=>'','compare'=>'='));
        }
        $q=new WP_Query($args);
        if($page>max(1,$q->max_num_pages)){$page=max(1,$q->max_num_pages);$args['paged']=$page;$q=new WP_Query($args);}
        echo '<p class="abpc-result-count" role="status">'.esc_html($q->found_posts).' Einträge</p>';
        if($q->posts){echo '<div class="'.($type==='abh_submission'?'abpc-request-list':'abpc-entry-grid').'">';foreach($q->posts as $item){if($type==='abh_submission')abhsp_pc_submission_card($item,$scope,$admin,$view==='history');else abhsp_pc_entry_card($item,$scope,$admin);}echo '</div>';}
        else echo '<div class="abpc-empty">'.abhsp_pc_icon($type==='abh_vehicle'?'truck':($type==='abh_update'?'news':'history')).'<strong>Keine passenden Einträge.</strong><p>'.esc_html($search?'Passen Sie die Suche oder die Filter an.':'Hier erscheinen Ihre Inhalte und Vorgänge.').'</p></div>';
        abhsp_pc_paginate($q,$scope,$admin,array('abpc_view'=>$view,'abpc_q'=>$search,'abpc_sort'=>$sort,'abpc_state'=>$state),$page);
        echo '</section>';
    }
    echo '<aside class="abpc-help"><span class="abpc-icon">'.abhsp_pc_icon('shield').'</span><div><strong>Gemeinsam für hochwertige Inhalte.</strong><p>Alle Änderungen werden von der ABH Redaktion geprüft. Ihre bestehende Veröffentlichung bleibt bis zur Freigabe erhalten.</p></div><a class="abpc-link" href="'.esc_url(home_url('/kontakt/')).'">ABH kontaktieren '.abhsp_pc_icon('arrow').'</a></aside>';
}

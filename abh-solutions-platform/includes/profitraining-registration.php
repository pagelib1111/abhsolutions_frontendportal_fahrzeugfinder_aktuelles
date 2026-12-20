<?php
if (!defined('ABSPATH')) exit;

function abhptr_register(){
    register_post_type('abh_training_guest',array('label'=>'Profitraining-Teilnehmer','public'=>false,'show_ui'=>false,'show_in_rest'=>false,'exclude_from_search'=>true,'rewrite'=>false,'query_var'=>false,'supports'=>array(),
        'capabilities'=>array_fill_keys(array('edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'),'manage_options'),'map_meta_cap'=>false));
}
add_action('init','abhptr_register');
function abhptr_get($id,$key){return (string)get_post_meta($id,'_abhptr_'.$key,true);}
function abhptr_set($id,$key,$value){return update_post_meta($id,'_abhptr_'.$key,$value);}
function abhptr_open($id){
    $p=get_post($id);
    return $id>0 && abhpt_public($p) && abhpt_data($id)['can_register'] && abhptr_get($id,'mode')==='internal';
}
function abhptr_guests($event){
    return get_posts(array('post_type'=>'abh_training_guest','post_status'=>'private','numberposts'=>-1,'orderby'=>'ID','order'=>'ASC','meta_key'=>'_abhptr_event','meta_value'=>(string)absint($event),'suppress_filters'=>true));
}
function abhptr_counts($event){
    $n=array('confirmed'=>0,'waitlist'=>0,'cancelled'=>0,'checked_in'=>0);
    foreach(abhptr_guests($event) as $p){$s=abhptr_get($p->ID,'state');if(isset($n[$s]))$n[$s]++;if($s==='confirmed'&&abhptr_get($p->ID,'checked')==='1')$n['checked_in']++;}
    return $n;
}
function abhptr_label($state){return array('confirmed'=>'Bestätigt','waitlist'=>'Warteliste','cancelled'=>'Storniert')[$state]??'Unbekannt';}
function abhptr_lock($event,$fn){
    global $wpdb;
    $key='abhptr_'.substr(hash('sha256',$wpdb->prefix.'|'.$event),0,40);
    if((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)',$key))!=='1')return new WP_Error('busy','Die Anmeldung ist gerade beschäftigt. Bitte erneut versuchen.');
    try{return $fn();}finally{$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$key));}
}
function abhptr_text($v,$max=120){if(!is_string($v))return ''; $v=sanitize_text_field($v);return function_exists('mb_substr')?mb_substr($v,0,$max):wp_check_invalid_utf8(substr($v,0,$max));}
function abhptr_validate($data){
    $company=abhptr_text($data['company']??'');
    if($company===''||($data['privacy']??'')!=='1')return new WP_Error('required','Bitte Unternehmen und Datenschutzhinweis bestätigen.');
    $rows=$data['guests']??null;if(!is_array($rows)||count($rows)>5)return new WP_Error('rows','Bitte ein bis fünf Teilnehmer angeben.');
    $out=array();$seen=array();
    foreach($rows as $row){
        if(!is_array($row))return new WP_Error('rows','Ungültige Teilnehmerdaten.');
        $first=abhptr_text($row['first']??'');$last=abhptr_text($row['last']??'');$raw=$row['email']??'';
        if(!is_string($raw))return new WP_Error('email','Ungültige E-Mail-Adresse.');
        $email=strtolower(trim($raw));
        if($first===''&&$last===''&&$email==='')continue;
        if($first===''||$last===''||strlen($email)>190||!is_email($email))return new WP_Error('fields','Bitte für jeden Teilnehmer Vorname, Nachname und gültige E-Mail-Adresse eintragen.');
        if(isset($seen[$email]))return new WP_Error('duplicate','Jeder Teilnehmer benötigt eine eigene E-Mail-Adresse.');
        $seen[$email]=true;$out[]=array('first'=>$first,'last'=>$last,'email'=>$email,'company'=>$company);
    }
    return $out?:new WP_Error('rows','Bitte mindestens einen Teilnehmer eintragen.');
}
function abhptr_booking($event,$rows,$send=true){
    if(!is_array($rows)||!$rows||count($rows)>5)return new WP_Error('rows','Ungültige Teilnehmeranzahl.');
    $result=abhptr_lock($event,function()use($event,$rows){
        if(!abhptr_open($event))return new WP_Error('closed','Diese Veranstaltung ist nicht zur Anmeldung freigegeben.');
        $existing=abhptr_guests($event);$active=array();$confirmed=0;$waiting=0;
        foreach($existing as $p){$state=abhptr_get($p->ID,'state');if($state==='confirmed')$confirmed++;if($state==='waitlist')$waiting++;if($state!=='cancelled')$active[abhptr_get($p->ID,'email')]=true;}
        foreach($rows as $r)if(isset($active[$r['email']]))return new WP_Error('existing','Mindestens eine E-Mail-Adresse ist bereits angemeldet. Bitte wenden Sie sich bei Rückfragen an den Veranstalter.');
        $capacity=(int)abhpt_data($event)['capacity'];$created=array();$record=array();$group=wp_generate_uuid4();
        try{
            foreach($rows as $r){
                // Existing waiting guests keep priority even if the capacity was increased.
                $state=($waiting===0&&($capacity===0||$confirmed<$capacity))?'confirmed':'waitlist';
                $id=wp_insert_post(array('post_type'=>'abh_training_guest','post_status'=>'private','post_title'=>'Profitraining-Anmeldung'),true);
                if(is_wp_error($id)||!$id)throw new RuntimeException('insert');
                $created[]=$id;
                foreach(array_merge($r,array('event'=>(string)$event,'state'=>$state,'group'=>$group,'consent_at'=>gmdate('c'),'checked'=>'0')) as $k=>$v)if(abhptr_set($id,$k,$v)===false)throw new RuntimeException('meta');
                $record[]=array('id'=>$id,'state'=>$state);
                if($state==='confirmed')$confirmed++;else $waiting++;
            }
        }catch(Throwable $e){foreach($created as $id)wp_delete_post($id,true);return new WP_Error('save','Die Anmeldung konnte nicht gespeichert werden. Bitte erneut versuchen.');}
        return $record;
    });
    if(!is_wp_error($result)&&$send)foreach($result as $r)abhptr_mail($r['id'],'booking');
    return $result;
}
/** Non-production host/environment protection also works without the protection plugin. */
function abhptr_mail_allowed($host,$protected,$environment,$explicit){
    $host=strtolower(rtrim((string)$host,'.'));
    $test=$host==='abhsolutions.mast-ueberrascht.de'||substr($host,-strlen('.mast-ueberrascht.de'))==='.mast-ueberrascht.de'||$host===''||$protected||$environment!=='production';
    return !$test||$explicit==='1';
}
function abhptr_mail($id,$kind){
    $p=get_post($id);if(!$p||$p->post_type!=='abh_training_guest'||$p->post_status!=='private')return false;
    $event=(int)abhptr_get($id,'event');$e=get_post($event);
    if(!$e||$e->post_type!=='abh_training_event'||abhptr_get($event,'mail')!=='1'||!is_email(abhptr_get($id,'email')))return false;
    // Explicit separate test-domain safety switch; mail remains disabled by default.
    if(!abhptr_mail_allowed(wp_parse_url(home_url('/'),PHP_URL_HOST),(string)get_option('password_protected_status')==='1',wp_get_environment_type(),abhptr_get($event,'testmail')))return false;
    $state=abhptr_get($id,'state');
    $title=wp_strip_all_tags(get_the_title($event));$m=abhpt_data($event);$subject='ABH Profitraining – '.$title;
    $greeting='Guten Tag '.abhptr_get($id,'first').' '.abhptr_get($id,'last').",\n\n";
    $body=$greeting;
    if($kind==='reminder'){
        if($state!=='confirmed'||$m['past']||abhptr_get($id,'reminder_sent')==='1')return false;
        $body.='Wir erinnern Sie an Ihre bevorstehende Veranstaltung.';
    }elseif($kind==='feedback'){
        if($state!=='confirmed'||!$m['past']||abhptr_get($id,'checked')!=='1'||abhptr_get($id,'feedback_sent')==='1')return false;
        $token=bin2hex(random_bytes(24));abhptr_set($id,'feedback_hash',hash('sha256',$token));
        $body.="Vielen Dank für Ihre Teilnahme. Wir freuen uns über Ihre Rückmeldung:\n".add_query_arg(array('abhptr_feedback'=>$id,'abhptr_token'=>$token),abhpt_event_link($event));
    }else $body.='Ihr Anmeldestatus: '.abhptr_label($state).'.';
    $body.="\n\n".$title."\n".abhpt_date_label($m)."\n".$m['venue']."\n\nIhr ABH Profitraining-Team";
    $ok=wp_mail(abhptr_get($id,'email'),$subject,$body);
    abhptr_set($id,'mail_last',$ok?'accepted':'failed');
    if($ok&&in_array($kind,array('reminder','feedback'),true))abhptr_set($id,$kind.'_sent','1');
    return $ok;
}
function abhptr_promote($event){
    $ids=array();if(!abhptr_open($event))return $ids;
    $n=abhptr_counts($event);$capacity=(int)abhpt_data($event)['capacity'];
    foreach(abhptr_guests($event) as $p){if(abhptr_get($p->ID,'state')!=='waitlist')continue;if($capacity>0&&$n['confirmed']>=$capacity)break;
        if(abhptr_set($p->ID,'state','confirmed')!==false){$ids[]=$p->ID;$n['confirmed']++;}
    }return $ids;
}
function abhptr_transition($event,$id,$action){
    return abhptr_lock($event,function()use($event,$id,$action){
        $p=get_post($id);
        if(!$p||$p->post_type!=='abh_training_guest'||$p->post_status!=='private'||(int)abhptr_get($id,'event')!==$event)return new WP_Error('missing','Teilnehmer nicht gefunden.');
        $state=abhptr_get($id,'state');$changed=array();
        if($action==='cancel'&&$state!=='cancelled'){if(abhptr_set($id,'state','cancelled')===false)return new WP_Error('save','Stornierung konnte nicht gespeichert werden.');abhptr_set($id,'checked','0');$changed=array_merge(array($id),abhptr_promote($event));}
        elseif($action==='check'&&$state==='confirmed')abhptr_set($id,'checked','1');
        elseif($action==='uncheck'&&$state==='confirmed')abhptr_set($id,'checked','0');
        else return new WP_Error('state','Diese Aktion ist für den Status nicht möglich.');
        return $changed;
    });
}
function abhptr_settings_box($p){
    wp_nonce_field('abhptr_settings','abhptr_settings_nonce');
    echo '<p><label>Verfahren <select name="abhptr_mode"><option value="external" '.selected(abhptr_get($p->ID,'mode')!=='internal',true,false).'>Externer Anmeldelink (bisher)</option><option value="internal" '.selected(abhptr_get($p->ID,'mode'),'internal',false).'>Interne Online-Anmeldung</option></select></label></p><p>Kapazität 0 = unbegrenzt; bei ausgeschöpfter Kapazität erfolgt eine Wartelistenanmeldung. Der Anmeldestatus muss auf Offen stehen.</p>';
    foreach(array('mail'=>'Status- und Einladungs-Mails aktivieren','testmail'=>'Versand auf geschützten oder nichtproduktiven Websites ausdrücklich erlauben','reminder'=>'Automatische Erinnerung zwei Tage vor Beginn','feedback'=>'Automatische Feedback-Einladung nach Ende (nur eingecheckte Teilnehmer)') as $k=>$label)echo '<p><label><input type="checkbox" name="abhptr_'.esc_attr($k).'" value="1" '.checked(abhptr_get($p->ID,$k),'1',false).'> '.esc_html($label).'</label></p>';
    echo '<p>Vor produktiver Nutzung Datenschutzhinweis, Empfänger und E-Mail-Zustellung prüfen.</p>';
}
add_action('add_meta_boxes_abh_training_event',function(){add_meta_box('abhptr-settings','Interne Anmeldung & E-Mail','abhptr_settings_box','abh_training_event','normal');});
add_action('save_post_abh_training_event',function($id){
    if(!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id)||!isset($_POST['abhptr_settings_nonce'])||!is_string($_POST['abhptr_settings_nonce'])||!wp_verify_nonce(wp_unslash($_POST['abhptr_settings_nonce']),'abhptr_settings'))return;
    abhptr_set($id,'mode',isset($_POST['abhptr_mode'])&&$_POST['abhptr_mode']==='internal'?'internal':'external');
    foreach(array('mail','testmail','reminder','feedback') as $key)abhptr_set($id,$key,isset($_POST['abhptr_'.$key])&&$_POST['abhptr_'.$key]==='1'?'1':'0');
    // Reconcile capacity increases, without displacing earlier waiting participants.
    $promoted=abhptr_lock($id,function()use($id){return abhptr_promote($id);});if(is_array($promoted))foreach($promoted as $guest)abhptr_mail($guest,'booking');
    if(abhptr_get($id,'mail')==='1'&&(abhptr_get($id,'reminder')==='1'||abhptr_get($id,'feedback')==='1')&&!wp_next_scheduled('abhptr_daily'))wp_schedule_event(time()+300,'daily','abhptr_daily');
},20);
add_action('abhptr_daily',function(){
    $events=get_posts(array('post_type'=>'abh_training_event','post_status'=>'publish','numberposts'=>-1,'has_password'=>false,'meta_key'=>'_abhptr_mail','meta_value'=>'1'));
    $today=current_time('Y-m-d');$next=(new DateTimeImmutable('+2 days',wp_timezone()))->format('Y-m-d');
    foreach($events as $p){$m=abhpt_data($p->ID);if(!$m['valid']||abhptr_get($p->ID,'mode')!=='internal')continue;
        foreach(abhptr_guests($p->ID) as $g){
            if(abhptr_get($p->ID,'reminder')==='1'&&$m['start']>=$today&&$m['start']<=$next)abhptr_mail($g->ID,'reminder');
            if(abhptr_get($p->ID,'feedback')==='1'&&$m['past']&&$m['end']>=(new DateTimeImmutable('-14 days',wp_timezone()))->format('Y-m-d'))abhptr_mail($g->ID,'feedback');
        }
    }
});
function abhptr_form($p,$m){
    if(!$m['can_register']||!abhptr_open($p->ID))return '';
    $privacy=get_privacy_policy_url();if(!$privacy)return '<p>Die Online-Anmeldung wird nach Hinterlegung des Datenschutzhinweises freigeschaltet.</p>';
    $n=abhptr_counts($p->ID);$capacity=(int)$m['capacity'];
    $h='<section class="abhpt-panel" id="abhptr-registration"><h3>Jetzt anmelden</h3><p>'.esc_html(($n['waitlist']>0||($capacity>0&&$n['confirmed']>=$capacity))?'Derzeit Warteliste.':'Teilnehmer einzeln oder als Autohaus-Gruppe anmelden.').'</p>';
    $result=abhpt_query('abhptr_result');
    if($result==='ok')return $h.'<p role="status">Die Anmeldung wurde gespeichert. Der Status ergibt sich aus der Platzverfügbarkeit.</p></section>';
    if($result==='wait')return $h.'<p role="status">Die Anmeldung wurde gespeichert. Mindestens ein Teilnehmer steht auf der Warteliste.</p></section>';
    if($result==='error')$h.='<p role="alert">Die Anmeldung konnte nicht angenommen werden. Bitte Angaben prüfen oder den Veranstalter kontaktieren.</p>';
    $h.='<form method="post" action="'.esc_url(abhpt_event_link($p->ID)).'" class="abhptr-form">'.wp_nonce_field('abhptr_booking_'.$p->ID,'abhptr_nonce',true,false).'<input type="hidden" name="abhptr_action" value="book"><label>Unternehmen / Autohaus <input name="company" required maxlength="120"></label><div class="abhptr-hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>';
    for($i=0;$i<5;$i++){$req=$i===0?' required':'';$h.=($i>0?'<details><summary>Weiteren Teilnehmer hinzufügen ('.($i+1).')</summary>':'').'<fieldset><legend>Teilnehmer '.($i+1).'</legend><div class="abhptr-fields"><label>Vorname <input name="guests['.$i.'][first]" maxlength="120"'.$req.'></label><label>Nachname <input name="guests['.$i.'][last]" maxlength="120"'.$req.'></label><label>E-Mail <input type="email" name="guests['.$i.'][email]" maxlength="190"'.$req.'></label></div></fieldset>'.($i>0?'</details>':'');}
    return $h.'<p><label><input type="checkbox" name="privacy" value="1" required> Ich habe die <a href="'.esc_url($privacy).'">Datenschutzhinweise</a> zur Kenntnis genommen. Die Daten werden zur Organisation der Veranstaltung verwendet.</label></p><button class="abhpt-btn primary" type="submit">Verbindlich anmelden</button></form></section>';
}
function abhptr_feedback_guest($event,$id,$token){
    $p=get_post($id);if(!$p||$p->post_type!=='abh_training_guest'||$p->post_status!=='private'||(int)abhptr_get($id,'event')!==$event||abhptr_get($id,'state')!=='confirmed'||abhptr_get($id,'checked')!=='1'||!abhpt_public(get_post($event))||!abhpt_data($event)['past']||!is_string($token)||!preg_match('/^[a-f0-9]{48}$/D',$token))return false;
    $hash=abhptr_get($id,'feedback_hash');return $hash!==''&&hash_equals($hash,hash('sha256',$token));
}
function abhptr_feedback_form($event){
    $id=absint(abhpt_query('abhptr_feedback'));$token=abhpt_query('abhptr_token');
    if(!$id||!abhptr_feedback_guest($event,$id,$token))return '';
    if(abhptr_get($id,'feedback_rating')!=='')return '<section class="abhpt-panel"><p>Vielen Dank für Ihre Rückmeldung.</p></section>';
    return '<section class="abhpt-panel"><h3>Feedback zur Veranstaltung</h3><p>Ihre Rückmeldung wird Ihrer Teilnahme zugeordnet und ist nur für die Veranstaltungsverwaltung sichtbar.</p><form method="post" action="'.esc_url(abhpt_event_link($event)).'">'.wp_nonce_field('abhptr_feedback_'.$id,'abhptr_nonce',true,false).'<input type="hidden" name="abhptr_action" value="feedback"><input type="hidden" name="guest" value="'.esc_attr($id).'"><input type="hidden" name="token" value="'.esc_attr($token).'"><label>Bewertung <select name="rating" required><option value="">Bitte wählen</option><option value="5">5 – sehr gut</option><option value="4">4 – gut</option><option value="3">3 – befriedigend</option><option value="2">2 – ausreichend</option><option value="1">1 – unzufrieden</option></select></label><label>Kommentar (optional)<textarea name="comment" maxlength="1000"></textarea></label><button class="abhpt-btn primary">Feedback senden</button></form></section>';
}
add_action('template_redirect',function(){
    if(!is_page()||get_page_uri(get_queried_object_id())!=='profitraining'||post_password_required())return;
    $event=absint(abhpt_query('abhpt_event'));if(!$event)return;
    if(isset($_GET['abhptr_feedback'])||isset($_POST['abhptr_action'])){nocache_headers();header('Referrer-Policy: no-referrer');}
    if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!isset($_POST['abhptr_action'])||!is_string($_POST['abhptr_action']))return;
    $action=$_POST['abhptr_action'];$nonce=isset($_POST['abhptr_nonce'])&&is_string($_POST['abhptr_nonce'])?wp_unslash($_POST['abhptr_nonce']):'';
    $url=abhpt_event_link($event);$result='error';
    if($action==='book'&&wp_verify_nonce($nonce,'abhptr_booking_'.$event)&&abhptr_open($event)&&isset($_POST['website'])&&$_POST['website']===''&&get_privacy_policy_url()){
        // Short-lived pseudonymous rate limit, no raw IP stored.
        $key='abhptr_rate_'.substr(hash_hmac('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.$event,wp_salt('nonce')),0,40);
        $attempt=(int)get_transient($key);
        if($attempt<8){set_transient($key,$attempt+1,15*MINUTE_IN_SECONDS);$rows=abhptr_validate(wp_unslash($_POST));if(!is_wp_error($rows)){$r=abhptr_booking($event,$rows);if(!is_wp_error($r))$result=in_array('waitlist',array_column($r,'state'),true)?'wait':'ok';}}
    }elseif($action==='feedback'){
        $id=isset($_POST['guest'])&&is_string($_POST['guest'])?absint($_POST['guest']):0;$token=isset($_POST['token'])&&is_string($_POST['token'])?wp_unslash($_POST['token']):'';$rating=$_POST['rating']??'';
        if(wp_verify_nonce($nonce,'abhptr_feedback_'.$id)&&is_string($rating)&&in_array($rating,array('1','2','3','4','5'),true)){
            $saved=abhptr_lock($event,function()use($event,$id,$token,$rating){if(!abhptr_feedback_guest($event,$id,$token)||abhptr_get($id,'feedback_rating')!=='')return false;abhptr_set($id,'feedback_rating',$rating);abhptr_set($id,'feedback_comment',abhptr_text(wp_unslash($_POST['comment']??''),1000));return true;});
            if($saved===true){wp_safe_redirect(add_query_arg('abhptr_thanks','1',$url));exit;}
        }
        wp_safe_redirect($url);exit;
    }
    wp_safe_redirect(add_query_arg('abhptr_result',$result,$url).'#abhptr-registration');exit;
},99);
add_action('admin_menu',function(){add_submenu_page('abhpt-cockpit','Teilnehmerverwaltung','Teilnehmer & Check-in','manage_options','abhptr-guests','abhptr_admin');},20);
function abhptr_admin_url($event){return add_query_arg(array('page'=>'abhptr-guests','event'=>$event),admin_url('admin.php'));}
function abhptr_admin(){
    if(!current_user_can('manage_options'))return;
    $event=isset($_GET['event'])&&is_string($_GET['event'])?absint($_GET['event']):0;$p=get_post($event);
    echo '<div class="wrap"><h1>Profitraining – Teilnehmer & Check-in</h1><form method="get"><input type="hidden" name="page" value="abhptr-guests"><label>Veranstaltung <select name="event"><option value="0">Bitte wählen</option>';
    foreach(get_posts(array('post_type'=>'abh_training_event','post_status'=>array('publish','draft','private','pending','future'),'numberposts'=>-1)) as $e)echo '<option value="'.esc_attr($e->ID).'" '.selected($event,$e->ID,false).'>'.esc_html(get_the_title($e)).'</option>';
    echo '</select></label> <button class="button">Anzeigen</button></form>';
    if(!$event||!$p||$p->post_type!=='abh_training_event'){echo '</div>';return;}
    $n=abhptr_counts($event);echo '<h2>'.esc_html(get_the_title($p)).'</h2><p>Bestätigt: '.esc_html($n['confirmed']).' | Warteliste: '.esc_html($n['waitlist']).' | Storniert: '.esc_html($n['cancelled']).' | Eingecheckt: '.esc_html($n['checked_in']).'</p>';
    echo '<p><a class="button" href="'.esc_url(wp_nonce_url(add_query_arg(array('action'=>'abhptr_export','event'=>$event),admin_url('admin-post.php')),'abhptr_export_'.$event)).'">CSV für Excel herunterladen</a></p><table class="widefat striped"><thead><tr><th>Teilnehmer</th><th>Unternehmen</th><th>E-Mail</th><th>Status</th><th>Check-in</th><th>Feedback</th><th>Aktionen</th></tr></thead><tbody>';
    foreach(abhptr_guests($event) as $g){$id=$g->ID;$s=abhptr_get($id,'state');echo '<tr>';
        foreach(array(abhptr_get($id,'first').' '.abhptr_get($id,'last'),abhptr_get($id,'company'),abhptr_get($id,'email'),abhptr_label($s),abhptr_get($id,'checked')==='1'?'Ja':'Nein',abhptr_get($id,'feedback_rating').' '.abhptr_get($id,'feedback_comment')) as $v)echo '<td>'.esc_html($v).'</td>';
        echo '<td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('abhptr_manage_'.$id,'_wpnonce',true,false).'<input type="hidden" name="action" value="abhptr_manage"><input type="hidden" name="event" value="'.esc_attr($event).'"><input type="hidden" name="guest" value="'.esc_attr($id).'">';
        if($s!=='cancelled')echo '<button class="button" name="operation" value="cancel">Stornieren</button> ';
        if($s==='confirmed')echo '<button class="button" name="operation" value="'.(abhptr_get($id,'checked')==='1'?'uncheck':'check').'">'.(abhptr_get($id,'checked')==='1'?'Check-in zurücknehmen':'Check-in').'</button> ';
        if($s==='cancelled')echo '<label><input type="checkbox" name="erase_confirm" value="1"> Endgültige Löschung bestätigen</label> <button class="button" name="operation" value="erase">Datensatz löschen</button>';
        echo '</form></td></tr>';
    }
    echo '</tbody></table><p>Teilnehmerdaten nur zum Veranstaltungszweck nutzen; nach Ablauf der Aufbewahrungsfrist stornierte Datensätze gezielt löschen.</p></div>';
}
add_action('admin_post_abhptr_manage',function(){
    if(!current_user_can('manage_options'))wp_die('Nicht erlaubt.','',array('response'=>403));
    $id=isset($_POST['guest'])&&is_string($_POST['guest'])?absint($_POST['guest']):0;$event=isset($_POST['event'])&&is_string($_POST['event'])?absint($_POST['event']):0;$op=isset($_POST['operation'])&&is_string($_POST['operation'])?sanitize_key($_POST['operation']):'';
    check_admin_referer('abhptr_manage_'.$id);
    if($op==='erase'){$p=get_post($id);if(isset($_POST['erase_confirm'])&&$_POST['erase_confirm']==='1'&&$p&&$p->post_type==='abh_training_guest'&&$p->post_status==='private'&&(int)abhptr_get($id,'event')===$event&&abhptr_get($id,'state')==='cancelled')wp_delete_post($id,true);}
    else {$r=abhptr_transition($event,$id,$op);if(is_array($r))foreach($r as $changed)abhptr_mail($changed,'booking');}
    wp_safe_redirect(abhptr_admin_url($event));exit;
});
function abhptr_csv_cell($s){$s=(string)$s;return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$s)?"'".$s:$s;}
add_action('admin_post_abhptr_export',function(){
    if(!current_user_can('manage_options'))wp_die('Nicht erlaubt.','',array('response'=>403));
    $event=isset($_GET['event'])&&is_string($_GET['event'])?absint($_GET['event']):0;check_admin_referer('abhptr_export_'.$event);$p=get_post($event);if(!$event||!$p||$p->post_type!=='abh_training_event')wp_die('Veranstaltung nicht gefunden.','',array('response'=>404));
    nocache_headers();header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="profitraining-teilnehmer-'.$event.'.csv"');
    $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,array('Vorname','Nachname','E-Mail','Unternehmen','Status','Check-in','Bewertung'),';','"','');
    foreach(abhptr_guests($event) as $g){$row=array();foreach(array('first','last','email','company','state','checked','feedback_rating') as $k)$row[]=abhptr_csv_cell(abhptr_get($g->ID,$k));fputcsv($out,$row,';','"','');}fclose($out);exit;
});

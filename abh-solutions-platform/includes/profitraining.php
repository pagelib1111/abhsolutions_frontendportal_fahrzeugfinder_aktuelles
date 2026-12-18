<?php
if (!defined('ABSPATH')) exit;

function abhpt_register() {
    register_post_type('abh_training_event', array(
        'labels'=>array('name'=>'Veranstaltungen','singular_name'=>'Veranstaltung','add_new_item'=>'Veranstaltung anlegen','edit_item'=>'Veranstaltung bearbeiten'),
        'public'=>false,'show_ui'=>true,'show_in_menu'=>'abhpt-cockpit','show_in_rest'=>false,
        'supports'=>array('title','editor','excerpt','thumbnail','revisions'),
        'capabilities'=>array_fill_keys(array('edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'),'manage_options'),
        'map_meta_cap'=>false,'rewrite'=>false,'query_var'=>false,'exclude_from_search'=>true
    ));
    add_shortcode('abh_profitraining','abhpt_shortcode');
}
add_action('init','abhpt_register');

function abhpt_date($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)) return '';
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value,wp_timezone());
    return $date && $date->format('Y-m-d')===$value ? $value : '';
}
function abhpt_url($value) {
    if (!is_string($value)) return '';
    $value=trim($value);
    if ($value==='' || preg_match('/[\x00-\x20\x7f\\\\]/',$value)) return '';
    if (substr($value,0,1)==='/' && substr($value,0,2)!=='//') return esc_url_raw(home_url($value),array('http','https'));
    $parts=wp_parse_url($value);
    return is_array($parts) && isset($parts['scheme'],$parts['host']) && strtolower($parts['scheme'])==='https' && !isset($parts['user'],$parts['pass']) && !isset($parts['user']) && !isset($parts['pass']) ? esc_url_raw($value,array('https')) : '';
}
function abhpt_ids($raw) {
    if (!is_string($raw)) return array();
    return array_slice(array_values(array_unique(array_filter(array_map('absint',preg_split('/[\s,]+/',$raw))))),0,40);
}
function abhpt_image_allowed($id) {
    $p=get_post($id);
    if (!$p || $p->post_type!=='attachment' || !wp_attachment_is_image($id) || $p->post_status==='private' || $p->post_status==='trash' || $p->post_password!=='') return false;
    $parent=$p->post_parent ? get_post($p->post_parent) : null;
    return !$parent || ($parent->post_status==='publish' && $parent->post_password==='');
}
function abhpt_data($id) {
    $keys=array('start','end','time','venue','address','capacity','status','registration','programme','speakers','retrospective','gallery','materials','partners');
    $m=array(); foreach($keys as $k) $m[$k]=(string)get_post_meta($id,'_abhpt_'.$k,true);
    $m['start']=abhpt_date($m['start']); $m['end']=abhpt_date($m['end']) ?: $m['start'];
    $m['valid']=$m['start']!=='' && $m['end'] >= $m['start'];
    $m['past']=$m['valid'] && $m['end'] < current_time('Y-m-d');
    $m['status']=in_array($m['status'],array('planned','open','closed'),true)?$m['status']:'planned';
    $m['registration']=abhpt_url($m['registration']);
    $m['registration_mode']=get_post_meta($id,'_abhptr_mode',true)==='internal'?'internal':'external';
    if($m['registration_mode']==='internal')$m['registration']=add_query_arg('abhptr_form','1',abhpt_event_link($id)).'#abhptr-registration';
    $m['can_register']=$m['valid'] && !$m['past'] && $m['status']==='open' && $m['registration']!=='';
    return $m;
}
function abhpt_public($p) { return $p instanceof WP_Post && $p->post_type==='abh_training_event' && $p->post_status==='publish' && $p->post_password==='' && abhpt_data($p->ID)['valid']; }
function abhpt_collect($past) {
    $posts=get_posts(array('post_type'=>'abh_training_event','post_status'=>'publish','numberposts'=>-1,'orderby'=>'ID','order'=>'ASC','has_password'=>false));
    $result=array();
    foreach($posts as $p) if(abhpt_public($p) && abhpt_data($p->ID)['past']===$past) $result[]=$p;
    usort($result,function($a,$b)use($past){$cmp=strcmp(abhpt_data($a->ID)['start'],abhpt_data($b->ID)['start']);return ($past?-$cmp:$cmp) ?: ($a->ID <=> $b->ID);});
    return $result;
}
function abhpt_pages() {
    $paths=array('overview'=>'profitraining','offers'=>'profitraining/trainingsangebote','events'=>'profitraining/trainingstermine','registration'=>'profitraining/trainingsanmeldung');
    $links=array(); foreach($paths as $k=>$path){$p=get_page_by_path($path);$links[$k]=$p && $p->post_status==='publish' ? get_permalink($p) : home_url('/'.$path.'/');}
    $links['archive']=add_query_arg('abhpt_view','archive',$links['overview']);
    $links['academy']=add_query_arg('abhpt_view','academy',$links['overview']);
    $links['coach']=add_query_arg('abhpt_view','coach',$links['overview']);
    return $links;
}
function abhpt_event_link($id){return add_query_arg('abhpt_event',absint($id),abhpt_pages()['overview']);}
function abhpt_date_label($m){if(!$m['valid'])return ''; $a=wp_date('d.m.Y',strtotime($m['start'].' 12:00:00 UTC'),new DateTimeZone('UTC'));$b=wp_date('d.m.Y',strtotime($m['end'].' 12:00:00 UTC'),new DateTimeZone('UTC'));return $a.($a!==$b?' – '.$b:'');}
function abhpt_button($url,$label,$primary=false){return '<a class="abhpt-btn'.($primary?' primary':'').'" href="'.esc_url($url).'">'.esc_html($label).'</a>';}
function abhpt_copy($text){return wpautop(esc_html($text));}
function abhpt_section($title,$value){return trim($value)!==''?'<section class="abhpt-panel"><h3>'.esc_html($title).'</h3>'.abhpt_copy($value).'</section>':'';}
function abhpt_image($id,$size='medium_large'){
    return abhpt_image_allowed($id) ? wp_get_attachment_image($id,$size,false,array('loading'=>'lazy','decoding'=>'async')) : '';
}
function abhpt_detail($p){
    if(!abhpt_public($p))return '<div class="abhpt-panel"><h2>Veranstaltung nicht verfügbar</h2><p>Dieser Eintrag ist nicht veröffentlicht.</p>'.abhpt_button(abhpt_pages()['events'],'Alle Termine').'</div>';
    $m=abhpt_data($p->ID); $html=abhpt_button(abhpt_pages()[$m['past']?'archive':'events'],$m['past']?'Zu den Rückblicken':'Zu den Terminen');
    $html.='<article class="abhpt-detail"><header class="abhpt-hero"><div><p>'.esc_html(abhpt_date_label($m)).'</p><h2>'.esc_html(get_the_title($p)).'</h2><p>'.esc_html(trim($m['venue'].' · '.$m['address'],' ·')).'</p></div></header>';
    $html.=abhpt_image(get_post_thumbnail_id($p),'large');
    if($m['time']!=='')$html.=abhpt_section('Uhrzeit',$m['time']);
    if($p->post_content!=='')$html.='<section class="abhpt-panel">'.wpautop(wp_kses_post($p->post_content)).'</section>';
    $html.=abhpt_section('Programm',$m['programme']).abhpt_section('Referenten',$m['speakers']);
    $partners=array();foreach(abhpt_ids($m['partners']) as $id){$partner=get_post($id);if($partner && in_array($partner->post_type,array('abh_manufacturer','abh_systempartner'),true)&&$partner->post_status==='publish'&&$partner->post_password==='')$partners[]=get_the_title($partner);}
    if($partners)$html.=abhpt_section('Beteiligte Partner',implode("\n",$partners));
    if($m['past']){$html.=abhpt_section('Rückblick',$m['retrospective']);if(function_exists('abhptr_feedback_form'))$html.=abhptr_feedback_form($p->ID);if(abhpt_query('abhptr_thanks')==='1')$html.='<p>Vielen Dank für Ihre Rückmeldung.</p>';}
    else {$html.='<section class="abhpt-panel"><h3>Teilnahme & Anmeldung</h3>';if((int)$m['capacity']>0)$html.='<p>Geplante Teilnehmerkapazität: '.esc_html($m['capacity']).' (keine Live-Verfügbarkeit)</p>';
      $html.=$m['can_register']?abhpt_button($m['registration'],'Zur Anmeldung',true):'<p>'.esc_html($m['status']==='closed'?'Die Anmeldung ist geschlossen.':'Die Anmeldung ist derzeit nicht freigegeben.').'</p>'; $html.='</section>';if($m['registration_mode']==='internal' && function_exists('abhptr_form'))$html.=abhptr_form($p,$m);}
    $gallery='';foreach(abhpt_ids($m['gallery']) as $id){$img=abhpt_image($id);if($img)$gallery.='<a href="'.esc_url(wp_get_attachment_url($id)).'" aria-label="Foto in voller Größe öffnen">'.$img.'</a>';}
    if($gallery)$html.='<section class="abhpt-panel"><h3>Impressionen</h3><div class="abhpt-gallery">'.$gallery.'</div></section>';
    $materials='';foreach(preg_split('/\r?\n/',$m['materials']) as $line){$parts=explode('|',$line,2);if(count($parts)===2 && ($url=abhpt_url(trim($parts[1]))))$materials.='<li><a href="'.esc_url($url).'">'.esc_html(trim($parts[0])).'</a></li>';}
    if($materials)$html.='<section class="abhpt-panel"><h3>Materialien & Videos</h3><ul>'.$materials.'</ul></section>';
    return $html.'</article>';
}
function abhpt_card($p){$m=abhpt_data($p->ID);$html='<article class="abhpt-card">'.abhpt_image(get_post_thumbnail_id($p)).'<div class="abhpt-card-body"><p class="abhpt-meta">'.esc_html(abhpt_date_label($m)).($m['venue']?' · '.esc_html($m['venue']):'').'</p><h3>'.esc_html(get_the_title($p)).'</h3>';if($p->post_excerpt)$html.='<p>'.esc_html($p->post_excerpt).'</p>';
    $html.=abhpt_button(abhpt_event_link($p->ID),$m['past']?'Rückblick ansehen':'Veranstaltung ansehen',true);
    if($m['can_register'])$html.=abhpt_button($m['registration'],'Zur Anmeldung');
    return $html.'</div></article>';}
function abhpt_list($posts,$empty){if(!$posts)return '<div class="abhpt-panel"><p>'.esc_html($empty).'</p></div>';return '<div class="abhpt-grid">'.implode('',array_map('abhpt_card',$posts)).'</div>';}
function abhpt_query($key){return isset($_GET[$key])&&is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):'';}
function abhpt_shortcode($atts=array()){
    $atts=shortcode_atts(array('view'=>'overview'),$atts,'abh_profitraining');
    $view=in_array($atts['view'],array('overview','events','offers','archive','registration','academy','coach'),true)?$atts['view']:'overview';
    $links=abhpt_pages();$labels=array('overview'=>'Profitraining','offers'=>'Trainingsangebote','events'=>'Termine & Orte','registration'=>'Teilnahme & Anmeldung','archive'=>'Jahresrückblicke','academy'=>'Digital Academy','coach'=>'NUTZI Lerncoach');
    if($view==='overview'&&in_array(abhpt_query('abhpt_view'),array('archive','academy','coach'),true))$view=abhpt_query('abhpt_view');
    wp_enqueue_style('abhpt-profitraining',ABHSP_URL.'assets/profitraining.css',array(),ABHSP_VERSION);
    $html='<div class="abhpt"><nav class="abhpt-nav" aria-label="Profitraining">';
    foreach($labels as $key=>$label)$html.='<a'.($view===$key?' aria-current="page"':'').' href="'.esc_url($links[$key]).'">'.esc_html($label).'</a>';
    $html.='</nav>';
    if($view==='coach' && function_exists('abhptc_render'))return $html.abhptc_render().'</div>';
    if($view==='academy' && function_exists('abhpta_render'))return $html.abhpta_render().'</div>';
    if($view==='overview' && abhpt_query('abhpt_event')!=='')return $html.abhpt_detail(get_post(absint(abhpt_query('abhpt_event')))).'</div>';
    $up=abhpt_collect(false);$past=abhpt_collect(true);
    $heads=array('overview'=>array('ABH Profitraining','Fachwissen vertiefen, Praxis erleben und sich mit der Nutzfahrzeugbranche austauschen.'),'offers'=>array('Trainingsangebote','Entdecken Sie die Programme der geplanten Veranstaltungen.'),'events'=>array('Termine & Orte','Alle veröffentlichten bevorstehenden Veranstaltungen im Überblick.'),'registration'=>array('Teilnahme & Anmeldung','Zur Anmeldung gelangen Sie direkt über eine freigegebene Veranstaltung.'),'archive'=>array('Jahresrückblicke','Veranstaltungen, Eindrücke und Materialien vergangener Profitrainings.'));
    $html.='<header class="abhpt-hero"><div><h2>'.esc_html($heads[$view][0]).'</h2><p>'.esc_html($heads[$view][1]).'</p></div>'.($view==='overview'?abhpt_button($links['events'],'Termine entdecken',true):'').'</header>';
    if($view==='archive'){
       $years=array();foreach($past as $p)$years[substr(abhpt_data($p->ID)['start'],0,4)]=true;krsort($years);
       $year=abhpt_query('abhpt_year');if($year!==''&&!isset($years[$year]))$year='';
       if($years){$html.='<div class="abhpt-years">'.abhpt_button($links['archive'],'Alle Jahre',$year==='');foreach(array_keys($years) as $y)$html.=abhpt_button(add_query_arg('abhpt_year',$y,$links['archive']),(string)$y,(string)$y===$year);$html.='</div>';}
       foreach(array_keys($years) as $y){if($year!==''&&(string)$y!==$year)continue;$group=array_filter($past,function($p)use($y){return substr(abhpt_data($p->ID)['start'],0,4)===(string)$y;});$html.='<h3 class="abhpt-heading">'.esc_html($y).'</h3>'.abhpt_list($group,'');}
       if(!$past)$html.=abhpt_list(array(),'Noch keine veröffentlichten Jahresrückblicke vorhanden.');
    }elseif($view==='registration'){$open=array_filter($up,function($p){return abhpt_data($p->ID)['can_register'];});$html.=abhpt_list($open,'Derzeit ist keine Veranstaltung zur Anmeldung freigegeben.');$html.=abhpt_button($links['events'],'Alle Termine ansehen');}
    else {$html.='<h3 class="abhpt-heading">Kommende Veranstaltungen</h3>'.abhpt_list($view==='overview'?array_slice($up,0,3):$up,'Aktuell sind noch keine kommenden Termine veröffentlicht.');if($view==='overview')$html.='<section class="abhpt-panel"><h3>Digital Academy</h3><p>Praxisnahe Lernmodule und Wissenstests – jederzeit und ohne Anmeldung.</p>'.abhpt_button($links['academy'],'Jetzt lernen',true).'</section><h3 class="abhpt-heading">Vergangene Veranstaltungen</h3>'.abhpt_list(array_slice($past,0,3),'Noch keine Rückblicke veröffentlicht.').abhpt_button($links['archive'],'Zum Jahresarchiv');}
    return $html.'</div>';
}
function abhpt_page_content($content){
    if(is_admin()||!is_page()||!in_the_loop()||!is_main_query()||post_password_required()||has_shortcode($content,'abh_profitraining'))return $content;
    $p=get_queried_object(); if(!$p instanceof WP_Post||get_the_ID()!==$p->ID)return $content;
    $map=array('profitraining'=>'overview','profitraining/trainingsangebote'=>'offers','profitraining/trainingstermine'=>'events','profitraining/trainingsanmeldung'=>'registration','anmeldung'=>'registration');
    $path=get_page_uri($p);return isset($map[$path])?$content.abhpt_shortcode(array('view'=>$map[$path])):$content;
}
add_filter('the_content','abhpt_page_content',30);
// Styles must be queued before wp_head, including pages rendered by a theme.
add_action('wp_enqueue_scripts',function(){if(is_page()){ $path=get_page_uri(get_queried_object_id());if($path==='anmeldung'||$path==='profitraining'||strpos($path,'profitraining/')===0)wp_enqueue_style('abhpt-profitraining',ABHSP_URL.'assets/profitraining.css',array(),ABHSP_VERSION); }});

add_action('admin_menu',function(){add_menu_page('ABH Profitraining','ABH Profitraining','manage_options','abhpt-cockpit','abhpt_cockpit','dashicons-calendar-alt',28);add_submenu_page('abhpt-cockpit','Übersicht','Übersicht','manage_options','abhpt-cockpit','abhpt_cockpit');});
function abhpt_cockpit(){
    if(!current_user_can('manage_options'))return;
    $up=abhpt_collect(false);$past=abhpt_collect(true);$counts=wp_count_posts('abh_training_event');$open=count(array_filter($up,function($p){return abhpt_data($p->ID)['can_register'];}));
    $unlisted=max(0,(int)$counts->publish-count($up)-count($past));
    echo '<div class="wrap"><h1>ABH Profitraining – Event & Archive Center</h1><p><a class="button button-primary" href="'.esc_url(admin_url('post-new.php?post_type=abh_training_event')).'">Veranstaltung anlegen</a> <a class="button" href="'.esc_url(admin_url('edit.php?post_type=abh_training_event')).'">Alle Veranstaltungen</a> <a class="button" href="'.esc_url(abhpt_pages()['overview']).'">Frontend öffnen</a></p><div style="display:flex;flex-wrap:wrap;gap:12px">';
    foreach(array('Kommende Termine'=>count($up),'Rückblicke'=>count($past),'Anmeldung offen'=>$open,'Entwürfe'=>(int)$counts->draft,'Veröffentlicht, aber nicht sichtbar'=>$unlisted) as $label=>$n)echo '<div class="card" style="min-width:170px"><h2>'.esc_html($n).'</h2><p>'.esc_html($label).'</p></div>';
    echo '</div><h2>Kommende Veranstaltungen</h2><ul>';foreach($up as $p)echo '<li><a href="'.esc_url(get_edit_post_link($p->ID)).'">'.esc_html(get_the_title($p)).'</a> – '.esc_html(abhpt_date_label(abhpt_data($p->ID))).'</li>';
    if(!$up)echo '<li>Keine veröffentlichten Termine.</li>';echo '</ul><p>Je Veranstaltung kann eine externe oder die interne Anmeldung aktiviert werden. Teilnehmerverwaltung und Versandoptionen stehen im Backend bereit.</p></div>';
}
function abhpt_fields(){return array(
 'start'=>array('Beginn','date'),'end'=>array('Ende (optional)','date'),'time'=>array('Uhrzeit / Zeitplan','text'),'venue'=>array('Veranstaltungsort','text'),'address'=>array('Adresse','text'),'capacity'=>array('Geplante Kapazität (optional)','number'),'status'=>array('Anmeldestatus','select'),'registration'=>array('Freigegebener Anmeldelink (HTTPS oder lokaler Pfad)','text'),'programme'=>array('Programm / Themen','textarea'),'speakers'=>array('Referenten','textarea'),'retrospective'=>array('Rückblick nach der Veranstaltung','textarea'),'gallery'=>array('Fotogalerie (Medien-IDs)','media'),'materials'=>array('Freigegebene Materialien / PDFs / Videos – je Zeile Titel | HTTPS-Link','textarea'),'partners'=>array('Beteiligte Hersteller/Systempartner (IDs, kommagetrennt)','text')
);}
add_action('add_meta_boxes_abh_training_event',function(){add_meta_box('abhpt-details','Veranstaltung, Anmeldung und Rückblick','abhpt_metabox','abh_training_event','normal','high');});
function abhpt_metabox($p){
    wp_nonce_field('abhpt_save','abhpt_nonce');echo '<p>Nur bestätigte Termine und Medien eintragen. Das Archivjahr wird aus dem Beginn ermittelt. Ein offener Status benötigt einen gültigen externen Anmeldelink oder die aktivierte interne Anmeldung.</p>';
    foreach(abhpt_fields() as $key=>$field){$v=(string)get_post_meta($p->ID,'_abhpt_'.$key,true);$id='abhpt_'.$key;echo '<p><label for="'.esc_attr($id).'"><strong>'.esc_html($field[0]).'</strong></label><br>';
      if($field[1]==='textarea')echo '<textarea class="widefat" rows="4" id="'.esc_attr($id).'" name="'.esc_attr($id).'">'.esc_textarea($v).'</textarea>';
      elseif($field[1]==='select'){echo '<select id="'.esc_attr($id).'" name="'.esc_attr($id).'">';foreach(array('planned'=>'In Planung','open'=>'Offen','closed'=>'Geschlossen') as $k=>$label)echo '<option value="'.esc_attr($k).'" '.selected($v?:'planned',$k,false).'>'.esc_html($label).'</option>';echo '</select>';}
      else {echo '<input class="widefat" id="'.esc_attr($id).'" name="'.esc_attr($id).'" type="'.esc_attr($field[1]==='media'?'text':$field[1]).'" value="'.esc_attr($v).'" '.($field[1]==='number'?'min="0" max="100000"':'').'>';if($field[1]==='media')echo '<button type="button" class="button" id="abhpt-media">Bilder aus Mediathek wählen</button><span> Nur ausdrücklich zur Veröffentlichung freigegebene Bilder auswählen.</span>';}
      echo '</p>';
    }
}
add_action('admin_enqueue_scripts',function($hook){$screen=get_current_screen();if($screen&&$screen->post_type==='abh_training_event'&&in_array($hook,array('post.php','post-new.php'),true)){wp_enqueue_media();wp_enqueue_script('abhpt-admin',ABHSP_URL.'assets/profitraining-admin.js',array('jquery'),ABHSP_VERSION,true);}});
add_action('save_post_abh_training_event','abhpt_save',10,2);
function abhpt_save($id,$p){
    if(!isset($_POST['abhpt_nonce'])||!is_string($_POST['abhpt_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['abhpt_nonce'])),'abhpt_save')||!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id))return;
    foreach(abhpt_fields() as $key=>$field){$name='abhpt_'.$key;if(!isset($_POST[$name])||!is_string($_POST[$name]))continue;$v=wp_unslash($_POST[$name]);switch($key){
       case 'start':case 'end':$v=abhpt_date($v);break;
       case 'status':$v=in_array($v,array('planned','open','closed'),true)?$v:'planned';break;
       case 'registration':$v=abhpt_url($v);break;
       case 'capacity':$v=(string)min(100000,max(0,(int)$v));break;
       case 'gallery':case 'partners':$v=implode(',',abhpt_ids($v));break;
       default:$v=$field[1]==='textarea'?sanitize_textarea_field($v):sanitize_text_field($v);
    }update_post_meta($id,'_abhpt_'.$key,$v);}
}

<?php
/** ABH Systempartner Center: independent, editorially managed catalogue. */
defined('ABSPATH') || exit;

function abhsc_worlds() {
    return [
        'storage'=>['Fahrzeugeinrichtungen','Regale, Werkstattausbau und mobile Arbeitsplätze.','▤'],
        'secure'=>['Ladungssicherung','Zurrsysteme, Trennwände und Transporthalterungen.','↔'],
        'cooling'=>['Kühltechnik','Temperaturgeführte Transporte und Kühlkomponenten.','❄'],
        'power'=>['Energieversorgung','Zusatzbatterien, Wechselrichter und mobile Stromversorgung.','ϟ'],
        'loading'=>['Be- und Entladehilfen','Ladebordwände, Rampen und Verladetechnik.','⇅'],
        'security'=>['Sicherheit & Zubehör','Zugangsschutz, Diebstahlschutz und Fahrzeugzubehör.','◇'],
        'lighting'=>['Beleuchtung & Sicht','Arbeitsleuchten, Warnsysteme und Sichtunterstützung.','☀'],
    ];
}
function abhsc_register() {
    // No new public REST endpoints, author roles, rewrite rules or permissions.
    $caps = array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'], 'manage_options');
    foreach (['abh_systempartner'=>['Systempartner','Systempartner'],'abh_systemproduct'=>['Systemprodukte','Systemprodukt']] as $type=>$names) {
        register_post_type($type,[
            'labels'=>['name'=>$names[0],'singular_name'=>$names[1],'add_new_item'=>$names[1].' hinzufügen','edit_item'=>$names[1].' bearbeiten'],
            'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>false,
            'publicly_queryable'=>false,'exclude_from_search'=>true,'rewrite'=>false,'query_var'=>false,
            'supports'=>['title','editor','excerpt','thumbnail','revisions'],
            'capabilities'=>$caps,'map_meta_cap'=>false,'menu_icon'=>$type==='abh_systempartner'?'dashicons-groups':'dashicons-products',
        ]);
    }
    register_taxonomy('abh_systemworld',['abh_systempartner','abh_systemproduct'],[
        'labels'=>['name'=>'Produktwelten','singular_name'=>'Produktwelt'],
        'public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>false,'rewrite'=>false,'query_var'=>false,'hierarchical'=>true,
        'capabilities'=>array_fill_keys(['manage_terms','edit_terms','delete_terms','assign_terms'],'manage_options'),
    ]);
}
add_action('init','abhsc_register',20);
/** Explicit, idempotent install step; never rename or replace existing terms. */
function abhsc_seed_worlds() {
    $out=[];
    foreach (abhsc_worlds() as $slug=>$world) {
        $term=get_term_by('slug',$slug,'abh_systemworld');
        if (!$term) {
            $r=wp_insert_term($world[0],'abh_systemworld',['slug'=>$slug,'description'=>$world[1]]);
            $out[$slug]=is_wp_error($r)?$r->get_error_message():$r['term_id'];
        } else $out[$slug]=$term->term_id;
    }
    return $out;
}
function abhsc_meta($id,$key) {
    $value=get_post_meta($id,'_abhsc_'.$key,true);
    return is_scalar($value)?(string)$value:'';
}
function abhsc_public($post,$type) {
    return $post instanceof WP_Post && $post->post_type===$type && $post->post_status==='publish' && $post->post_password==='';
}
function abhsc_public_partner($id) {
    $id=absint($id);
    $p=$id?get_post($id):null;
    return abhsc_public($p,'abh_systempartner')?$p:null;
}
function abhsc_public_product($id) {
    $id=absint($id);
    $p=$id?get_post($id):null;
    return abhsc_public($p,'abh_systemproduct') && abhsc_public_partner(abhsc_meta($p->ID,'partner'))?$p:null;
}
function abhsc_fields($type) {
    if ($type==='abh_systempartner') return [
        'website'=>['Website','url'],'location'=>['Standort / Region','text'],
        'contact'=>['Öffentlicher Ansprechpartner','text'],'email'=>['Öffentliche Kontakt-E-Mail','email'],
        'phone'=>['Öffentliche Telefonnummer','text'],'competencies'=>['Kompetenzen und Leistungen','textarea'],
    ];
    return [
        'partner'=>['Systempartner (Pflicht für Kataloganzeige)','partner'],
        'sku'=>['Artikelnummer / Modell','text'],'specs'=>['Technische Daten (eine Angabe pro Zeile)','textarea'],
        'application'=>['Einsatzbereiche','textarea'],'document'=>['Datenblatt / Dokumentationslink','url'],
        'compatibility'=>['Dokumentierte Fahrzeug-/Aufbauzuordnung','textarea'],
        'source'=>['Quelle der Zuordnung (Herstellerdokumentation als URL)','url'],
        'source_date'=>['Stand der Dokumentation (z. B. 2026-12)','text'],
    ];
}
function abhsc_boxes() {
    foreach (['abh_systempartner','abh_systemproduct'] as $type) add_meta_box('abhsc_data','ABH Katalogdaten','abhsc_edit_box',$type,'normal','high');
}
add_action('add_meta_boxes','abhsc_boxes');
function abhsc_edit_box($post) {
    wp_nonce_field('abhsc_save_'.$post->ID,'abhsc_nonce');
    echo '<p>Nur zur Veröffentlichung freigegebene Angaben eintragen. Produkte erscheinen nur mit einem veröffentlichten, nicht passwortgeschützten Systempartner. Zuordnungen benötigen eine Dokumentationsquelle.</p>';
    foreach (abhsc_fields($post->post_type) as $key=>$field) {
        $value=abhsc_meta($post->ID,$key); $id='abhsc_'.$key;
        echo '<p><label for="'.esc_attr($id).'"><strong>'.esc_html($field[0]).'</strong></label><br>';
        if ($field[1]==='partner') {
            $partners=get_posts(['post_type'=>'abh_systempartner','post_status'=>['publish','draft','pending','private'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
            echo '<select class="widefat" id="'.esc_attr($id).'" name="'.esc_attr($id).'"><option value="">Bitte auswählen</option>';
            foreach ($partners as $p) echo '<option value="'.esc_attr($p->ID).'" '.selected((string)$p->ID,$value,false).'>'.esc_html($p->post_title.' ('.$p->post_status.')').'</option>';
            echo '</select>';
        } elseif ($field[1]==='textarea') echo '<textarea class="widefat" rows="4" id="'.esc_attr($id).'" name="'.esc_attr($id).'">'.esc_textarea($value).'</textarea>';
        else echo '<input class="widefat" type="'.esc_attr($field[1]).'" id="'.esc_attr($id).'" name="'.esc_attr($id).'" value="'.esc_attr($value).'">';
        echo '</p>';
    }
}
function abhsc_http_url($value) {
    $url=esc_url_raw($value,['http','https']);
    $parts=wp_parse_url($url);
    return is_array($parts) && !empty($parts['host']) && in_array($parts['scheme']??'',['http','https'],true)?$url:'';
}
function abhsc_save($id,$post) {
    if (!in_array($post->post_type,['abh_systempartner','abh_systemproduct'],true) || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('manage_options') || !current_user_can('edit_post',$id)) return;
    if (!isset($_POST['abhsc_nonce']) || !is_string($_POST['abhsc_nonce']) || !wp_verify_nonce(wp_unslash($_POST['abhsc_nonce']),'abhsc_save_'.$id)) return;
    foreach (abhsc_fields($post->post_type) as $key=>$field) {
        $name='abhsc_'.$key;
        if (!isset($_POST[$name]) || !is_string($_POST[$name])) continue;
        $value=wp_unslash($_POST[$name]);
        switch ($field[1]) {
            case 'url': $value=abhsc_http_url($value); break;
            case 'email': $value=sanitize_email($value); break;
            case 'textarea': $value=sanitize_textarea_field($value); break;
            case 'partner':
                $pid=absint($value); $partner=$pid?get_post($pid):null;
                $value=$partner && $partner->post_type==='abh_systempartner'?(string)$pid:''; break;
            default: $value=sanitize_text_field($value);
        }
        if ($value==='') delete_post_meta($id,'_abhsc_'.$key);
        else update_post_meta($id,'_abhsc_'.$key,wp_slash($value));
    }
}
add_action('save_post','abhsc_save',10,2);
function abhsc_url($args=[]) {
    $page=get_page_by_path('systempartner-center');
    if (!$page || $page->post_status!=='publish' || $page->post_password) return '';
    $url=get_permalink($page);
    return $args?add_query_arg($args,$url):$url;
}
function abhsc_get($key) {
    return isset($_GET[$key]) && is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):'';
}
function abhsc_query($type,$world='',$search='',$page=1,$partner=0) {
    $args=['post_type'=>$type,'post_status'=>'publish','has_password'=>false,'posts_per_page'=>12,'paged'=>max(1,$page),'orderby'=>'title','order'=>'ASC','ignore_sticky_posts'=>true];
    if ($world!=='') $args['tax_query']=[['taxonomy'=>'abh_systemworld','field'=>'slug','terms'=>$world]];
    if ($search!=='') $args['s']=$search;
    if ($type==='abh_systemproduct') {
        $ids=$partner?(abhsc_public_partner($partner)?[$partner]:[]):get_posts(['post_type'=>'abh_systempartner','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'fields'=>'ids']);
        $args['meta_query']=[['key'=>'_abhsc_partner','value'=>$ids?:[0],'compare'=>'IN','type'=>'NUMERIC']];
        if (!$ids) $args['post__in']=[0];
    }
    return new WP_Query($args);
}
function abhsc_compatibility($id) {
    $text=abhsc_meta($id,'compatibility'); $source=abhsc_meta($id,'source'); $date=abhsc_meta($id,'source_date');
    return $text!=='' && abhsc_http_url($source)!=='' && $date!==''?['text'=>$text,'source'=>$source,'date'=>$date]:null;
}
function abhsc_link($label,$args=[],$class='abhsc-link') {
    $url=abhsc_url($args);
    return $url?'<a class="'.esc_attr($class).'" href="'.esc_url($url).'">'.esc_html($label).'</a>':'';
}
function abhsc_external($label,$url) {
    $url=esc_url(abhsc_http_url($url),['http','https']);
    return $url?'<a class="abhsc-link" href="'.$url.'" rel="noopener noreferrer">'.esc_html($label).'</a>':'';
}
function abhsc_labels($id) {
    $terms=get_the_terms($id,'abh_systemworld');
    if (!$terms || is_wp_error($terms)) return '';
    $out='';
    foreach ($terms as $term) $out.='<span>'.esc_html($term->name).'</span>';
    return '<div class="abhsc-tags">'.$out.'</div>';
}
function abhsc_description($p) {
    $body=wp_kses_post($p->post_content);
    return $body!==''?'<div class="abhsc-copy">'.wpautop($body).'</div>':'';
}
function abhsc_image($p,$size='medium_large') {
    if (has_post_thumbnail($p->ID)) return get_the_post_thumbnail($p->ID,$size,['loading'=>'lazy','class'=>'abhsc-photo']);
    return '<div class="abhsc-photo abhsc-placeholder"><span aria-hidden="true">'.($p->post_type==='abh_systempartner'?'◇':'▤').'</span><small>Kein Bild hinterlegt</small></div>';
}
function abhsc_card($p,$type) {
    $partner=$type==='product'?abhsc_public_partner(abhsc_meta($p->ID,'partner')):null;
    if ($type==='product' && !$partner) return '';
    $summary=wp_trim_words(wp_strip_all_tags($p->post_excerpt?:$p->post_content),22);
    $subtitle=$partner?$partner->post_title:abhsc_meta($p->ID,'location');
    return '<article class="abhsc-card">'.abhsc_image($p).'<div class="abhsc-card-body">'.($subtitle?'<p class="abhsc-muted">'.esc_html($subtitle).'</p>':'').'<h3>'.esc_html($p->post_title).'</h3>'.abhsc_labels($p->ID).($summary?'<p>'.esc_html($summary).'</p>':'').abhsc_link($type==='product'?'Produkt ansehen':'Partnerprofil ansehen',['abhsc_view'=>$type,'abhsc_id'=>$p->ID]).($type==='product'&&function_exists('abhscp_selection_buttons')?abhscp_selection_buttons($p->ID):'').'</div></article>';
}
function abhsc_pagination($query,$args,$page) {
    if ($query->max_num_pages<2) return '';
    $out='<nav class="abhsc-pages" aria-label="Katalogseiten"><span>Seite '.esc_html($page).' von '.esc_html($query->max_num_pages).'</span>';
    if ($page>1) $out.=abhsc_link('Zurück',array_merge($args,['abhsc_pg'=>$page-1]),'abhsc-btn secondary');
    if ($page<$query->max_num_pages) $out.=abhsc_link('Weiter',array_merge($args,['abhsc_pg'=>$page+1]),'abhsc-btn secondary');
    return $out.'</nav>';
}
function abhsc_results($query,$type,$args,$page) {
    $cards='';
    foreach ($query->posts as $p) {
        if ($type==='product'?!abhsc_public_product($p->ID):!abhsc_public($p,'abh_systempartner')) continue;
        $cards.=abhsc_card($p,$type);
    }
    if ($cards==='') return '<div class="abhsc-empty"><h3>Keine Einträge gefunden</h3><p>Für diese Auswahl sind noch keine veröffentlichten '.($type==='product'?'Systemprodukte':'Systempartner').' hinterlegt.</p>'.abhsc_link('Alle Produktwelten ansehen',[],'abhsc-link').'</div>';
    return '<p class="abhsc-muted">'.esc_html($query->found_posts).' '.($type==='product'?'Produkte':'Systempartner').'</p><div class="abhsc-card-grid">'.$cards.'</div>'.abhsc_pagination($query,$args,$page);
}
function abhsc_catalog($view,$world,$search,$page) {
    $is_partner=$view==='partners';$worlds=abhsc_worlds();
    $out='<div class="abhsc-hero"><div><h2>Systempartner Center</h2><p>Finden Sie Fahrzeugeinrichtungen, Zubehör und Systemlösungen für den konkreten Beratungsbedarf.</p></div><div class="abhsc-hero-actions">'.abhsc_link('Produktkatalog',['abhsc_view'=>'products'],'abhsc-btn '.(!$is_partner?'primary':'light')).abhsc_link('Systempartner',['abhsc_view'=>'partners'],'abhsc-btn '.($is_partner?'primary':'light')).'</div></div>';
    $out.=function_exists('abhscp_selection_nav')?abhscp_selection_nav():'';
    $out.=abhi_navigation();
    if(function_exists('abhscp_url')&&abhscp_url())$out.='<p><a class="abhsc-link" href="'.esc_url(abhscp_url()).'">Zum Systempartner Portal</a></p>';
    $out.='<section class="abhsc-world-section"><h2>Produktwelten</h2><div class="abhsc-world-grid">';
    foreach ($worlds as $slug=>$category) {
        $url=abhsc_url(['abhsc_view'=>$view,'abhsc_world'=>$slug]);
        $out.='<a class="abhsc-world'.($world===$slug?' selected':'').'" href="'.esc_url($url).'"'.($world===$slug?' aria-current="true"':'').'><span class="abhsc-world-icon" aria-hidden="true">'.esc_html($category[2]).'</span><div><strong>'.esc_html($category[0]).'</strong><small>'.esc_html($category[1]).'</small></div><span aria-hidden="true">→</span></a>';
    }
    $out.='</div></section><section class="abhsc-catalog"><h2>'.($is_partner?'Systempartner entdecken':'Produktkatalog').'</h2>';
    $out.='<form class="abhsc-filters" method="get" action="'.esc_url(abhsc_url()).'"><input type="hidden" name="abhsc_view" value="'.esc_attr($view).'"><label>Suchbegriff<input type="search" name="abhsc_q" value="'.esc_attr($search).'" placeholder="'.($is_partner?'Unternehmen, Beschreibung':'Produktname, Beschreibung').'" /></label><label>Produktwelt<select name="abhsc_world"><option value="">Alle Produktwelten</option>';
    foreach ($worlds as $slug=>$category) $out.='<option value="'.esc_attr($slug).'" '.selected($world,$slug,false).'>'.esc_html($category[0]).'</option>';
    $out.='</select></label><button class="abhsc-btn primary" type="submit">Suchen</button>'.abhsc_link('Filter zurücksetzen',['abhsc_view'=>$view]).'</form>';
    $query=abhsc_query($is_partner?'abh_systempartner':'abh_systemproduct',$world,$search,$page);
    $out.=abhsc_results($query,$is_partner?'partner':'product',['abhsc_view'=>$view,'abhsc_world'=>$world,'abhsc_q'=>$search],$page).'</section>';
    return $out;
}
function abhsc_partner_detail($p,$page) {
    $id=$p->ID;
    $out=abhsc_link('← Alle Systempartner',['abhsc_view'=>'partners']).'<div class="abhsc-detail-head">'.abhsc_image($p).'<div><p class="abhsc-muted">Systempartner</p><h2>'.esc_html($p->post_title).'</h2>'.abhsc_labels($id).'<p>'.esc_html(abhsc_meta($id,'location')).'</p>'.abhsc_external('Website besuchen',abhsc_meta($id,'website')).'</div></div>';
    $out.=abhsc_description($p);
    if (abhsc_meta($id,'competencies')!=='') $out.='<section class="abhsc-panel"><h3>Kompetenzen und Leistungen</h3><p class="abhsc-pre">'.esc_html(abhsc_meta($id,'competencies')).'</p></section>';
    $contact='';
    foreach (['contact'=>'Ansprechpartner','phone'=>'Telefon','email'=>'E-Mail'] as $key=>$label) if (abhsc_meta($id,$key)!=='') $contact.='<dt>'.esc_html($label).'</dt><dd>'.esc_html(abhsc_meta($id,$key)).'</dd>';
    if ($contact) $out.='<section class="abhsc-panel"><h3>Kontakt</h3><dl class="abhsc-data">'.$contact.'</dl></section>';
    $out.='<section class="abhsc-catalog"><h3>Produkte und Systemlösungen</h3>'.abhsc_results(abhsc_query('abh_systemproduct','','',$page,$id),'product',['abhsc_view'=>'partner','abhsc_id'=>$id],$page).'</section>';
    return $out;
}
function abhsc_product_detail($p) {
    $id=$p->ID;$partner=abhsc_public_partner(abhsc_meta($id,'partner'));
    if (!$partner) return '';
    $out=abhi_navigation().abhsc_link('← Zum Produktkatalog',['abhsc_view'=>'products']).'<div class="abhsc-detail-head">'.abhsc_image($p,'large').'<div><p class="abhsc-muted">'.esc_html($partner->post_title).'</p><h2>'.esc_html($p->post_title).'</h2>'.abhsc_labels($id);
    if (abhsc_meta($id,'sku')!=='') $out.='<p>Modell / Artikelnummer: '.esc_html(abhsc_meta($id,'sku')).'</p>';
    $out.=abhsc_link('Systempartner ansehen',['abhsc_view'=>'partner','abhsc_id'=>$partner->ID],'abhsc-btn primary').'</div></div>'.abhsc_description($p);
    foreach (['specs'=>'Technische Daten','application'=>'Einsatzbereiche'] as $key=>$label) if (abhsc_meta($id,$key)!=='') $out.='<section class="abhsc-panel"><h3>'.esc_html($label).'</h3><p class="abhsc-pre">'.esc_html(abhsc_meta($id,$key)).'</p></section>';
    $compat=abhsc_compatibility($id);
    $out.='<section class="abhsc-panel"><h3>Fahrzeug- und Aufbauzuordnung</h3>';
    if ($compat) $out.='<p class="abhsc-pre">'.esc_html($compat['text']).'</p><p>Dokumentationsstand: '.esc_html($compat['date']).'</p>'.abhsc_external('Dokumentationsquelle öffnen',$compat['source']);
    else $out.='<p>Keine belegte Fahrzeugzuordnung hinterlegt.</p>';
    $out.='<p class="abhsc-muted">Die konkrete Einbausituation, technische Schnittstellen und Herstellerfreigaben sind mit dem Systempartner zu prüfen.</p></section>';
    if (abhsc_meta($id,'document')!=='') $out.='<section class="abhsc-panel"><h3>Unterlagen</h3>'.abhsc_external('Datenblatt / Dokumentation öffnen',abhsc_meta($id,'document')).'</section>';
    if(function_exists('abhscp_public_media'))$out.=abhscp_public_media($id).abhscp_selection_buttons($id).abhscp_selection_nav();
    if(abhsp_guided_sales_url())$out.='<p><a class="abhsc-btn primary" href="'.esc_url(add_query_arg('system_product',$id,abhsp_guided_sales_url())).'">In Beratung übernehmen</a></p>';
    return $out;
}
function abhsc_shortcode() {
    wp_enqueue_style('abhsp-systempartner-center',ABHSP_URL.'assets/systempartner-center.css',[],ABHSP_VERSION);
    wp_enqueue_script('abhsp-systempartner-selection',ABHSP_URL.'assets/systempartner-selection.js',[],ABHSP_VERSION,true);
    $world=abhsc_get('abhsc_world');$view=abhsc_get('abhsc_view');$id=absint(abhsc_get('abhsc_id'));$search=abhsc_get('abhsc_q');$page=max(1,min(10000,absint(abhsc_get('abhsc_pg'))));
    if ($world!=='' && !isset(abhsc_worlds()[$world])) $world='';
    if (in_array($view,['favorites','compare'],true)&&function_exists('abhscp_selection')) {
        $html=abhscp_selection($view,abhsc_get('abhsc_ids'));
    } elseif ($view==='partner' || $view==='product') {
        $p=$view==='partner'?abhsc_public_partner($id):abhsc_public_product($id);
        $html=$p?($view==='partner'?abhsc_partner_detail($p,$page):abhsc_product_detail($p)):'<div class="abhsc-empty"><h2>Eintrag nicht verfügbar</h2>'.abhsc_link('Zum Systempartner Center').'</div>';
    } else $html=abhsc_catalog($view==='partners'?'partners':'products',$world,$search,$page);
    return '<section class="abhsc" aria-label="ABH Systempartner Center">'.$html.'</section>';
}
add_shortcode('abh_systempartner_center','abhsc_shortcode');

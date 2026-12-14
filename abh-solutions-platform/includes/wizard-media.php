<?php
/** Alpha 3: gallery requests are stored on submissions and applied only on approval. */
if (!defined('ABSPATH')) exit;
function abhsp_wizard_steps($type='vehicle'){
    $h='<nav class="abhw-steps" aria-label="Eingabeschritte">';
    foreach(['Grunddaten',$type==='news'?'Meldungsdetails':'Fahrzeugdaten','Bilder & Medien','Vorschau & Freigabe'] as $i=>$label) $h.='<button type="button" data-abhw-step="'.($i+1).'"'.($i===0?' aria-current="step"':' disabled').'><span>'.($i+1).'</span><strong>'.esc_html($label).'</strong></button>';
    return $h.'</nav>';
}
function abhsp_wizard_attribute_groups($prefill){
    $groups=[];foreach(abhsp_attr_schema() as $key=>$a){if(abhsp_attr_enabled($a,'portal'))$groups[$a['group']?:'Weitere Fahrzeugdaten'][]=$key;}
    $h='<section class="abhw-tech"><h4>Technische Daten und Ausstattung</h4><p>Die Angaben fließen in die Fahrzeugsuche ein. Öffnen Sie die passenden Bereiche.</p>';$first=true;$schema=abhsp_attr_schema();
    foreach($groups as $group=>$keys){$filled=false;foreach($keys as $key)if(!empty($schema[$key]['required'])||!abhsp_attr_empty($prefill['abhx_'.$key]??''))$filled=true;
        $h.='<details class="abhw-technical"'.($first||$filled?' open':'').'><summary>'.esc_html($group).'<span>'.count($keys).' Felder</span></summary><div class="abhsp-form-grid">'.abhsp_attr_fields('portal',$prefill,true,$keys).'</div></details>';$first=false;}
    return $h.'</section>';
}
function abhsp_wizard_main_image($target,$submission,$type){
    if($submission)$target=absint(get_post_meta($submission,'_abhsp_target_id',true));
    $main=$submission?absint(get_post_meta($submission,'_abhsp_image_id',true)):0;
    if(!$main&&$target)$main=absint(get_post_thumbnail_id($target));
    $key=$type==='news'?'news_image':'vehicle_image';$label=$type==='news'?'Beitragsbild':'Hauptbild';
    $h='<div class="abhw-main-image"><h4>'.esc_html($label).'</h4>';
    if($main&&wp_attachment_is_image($main))$h.='<div class="abhw-current-main">'.wp_get_attachment_image($main,'thumbnail').'<span>Aktuelles Bild bleibt erhalten, wenn Sie kein neues auswählen.</span></div>';
    return $h.'<label class="abhsp-dropzone" data-abh-dropzone><input id="abhsp_'.esc_attr($key).'" type="file" name="'.esc_attr($key).'" accept="image/jpeg,image/png,image/webp"><span>Bild hier ablegen oder auswählen</span></label><small>JPG, PNG oder WebP, maximal 10 MB und 40 Megapixel. Querformat empfohlen.</small><div class="abhsp-image-preview" data-abh-image-preview></div><button type="button" class="abhsp-text-button" data-abhw-clear-main hidden>Neue Bildauswahl entfernen</button></div>';
}
function abhsp_wizard_gallery_base($target,$submission){
    if($submission){$p=get_post_meta($submission,'_abhsp_payload',true);if(is_array($p)&&array_key_exists('_gallery_ids',$p)) return is_array($p['_gallery_ids'])?array_values(array_unique(array_map('absint',$p['_gallery_ids']))):[];}
    $ids=$target?get_post_meta($target,'_abhsp_detail_gallery',true):[];
    return is_array($ids)?array_slice(array_values(array_unique(array_filter(array_map('absint',$ids)))),0,12):[];
}
function abhsp_wizard_gallery_valid($ids){
    if(!is_array($ids)||count($ids)>12)return false;
    $seen=[];foreach($ids as $id){if(!is_int($id)||$id<1||isset($seen[$id])||!wp_attachment_is_image($id))return false;$seen[$id]=true; $p=get_post($id);if(!$p||$p->post_type!=='attachment'||!in_array($p->post_status,['inherit','publish'],true)||!empty($p->post_password))return false;}
    return true;
}
function abhsp_wizard_media_fields($target,$submission){
    if($submission)$target=absint(get_post_meta($submission,'_abhsp_target_id',true));
    $ids=abhsp_wizard_gallery_base($target,$submission);
    $h='<div class="abhw-gallery"><input type="hidden" name="abhsp_gallery_form" value="1"><input type="hidden" name="abhsp_gallery_upload_count" value="">';
    $h.='<h4>Zusätzliche Bilder</h4><p>Bis zu 12 weitere Fahrzeugbilder. Markierte Bestandsbilder bleiben erhalten. Änderungen werden erst nach ABH-Freigabe im Fahrzeugfinder angezeigt. Neue Dateien werden hinter den beibehaltenen Bildern ergänzt.</p><div class="abhw-existing">';
    foreach($ids as $id){if(!abhsp_wizard_gallery_valid([$id]))continue;$h.='<label class="abhw-existing-card">'.wp_get_attachment_image($id,'thumbnail').'<span><input type="checkbox" name="abhsp_gallery_keep[]" value="'.esc_attr($id).'" checked> Behalten</span></label>';}
    return $h.'</div><label class="abhsp-dropzone abhw-gallery-zone" data-abh-dropzone><input type="file" name="abhsp_gallery_upload[]" multiple accept="image/jpeg,image/png,image/webp"><span>Weitere Bilder auswählen oder hier ablegen</span></label><small>JPG, PNG, WebP · maximal 10 MB und 40 Megapixel je Datei, insgesamt 40 MB je Galerie-Upload. Keine vertraulichen Bilder hochladen.</small><div class="abhw-gallery-preview" data-abhw-gallery-preview></div><p data-abhw-gallery-count aria-live="polite"></p></div>';
}
/** Verify actual uploaded bytes, not browser-supplied MIME or a posted attachment ID. */
function abhsp_wizard_validate_upload($file){
    if($file===null)return null;
    if(!is_array($file))return new WP_Error('gallery','Ungültiger Bild-Upload.');
    foreach(['name','type','tmp_name','error','size'] as $k)if(!isset($file[$k])||!is_scalar($file[$k]))return new WP_Error('gallery','Ungültige Bilddatei.');
    if((int)$file['error']===UPLOAD_ERR_NO_FILE&&$file['name']==='')return null;
    $limit=10*1024*1024;if(function_exists('wp_max_upload_size')){$host_limit=(int)wp_max_upload_size();if($host_limit>0)$limit=min($limit,$host_limit);}
    if(!is_string($file['name'])||!is_string($file['tmp_name'])||(int)$file['error']!==UPLOAD_ERR_OK||$file['size']<1||$file['size']>$limit||!is_uploaded_file($file['tmp_name']))return new WP_Error('gallery','Bild-Upload fehlgeschlagen oder Datei zu groß.');
    $actual=filesize($file['tmp_name']);if($actual===false||$actual<1||$actual>$limit)return new WP_Error('gallery','Bilddatei zu groß oder nicht lesbar.');
    $allowed=['image/jpeg','image/png','image/webp'];
    $check=wp_check_filetype_and_ext($file['tmp_name'],$file['name']);
    $image=@getimagesize($file['tmp_name']);$mime=$image['mime']??'';
    $extension=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));$ext_mime=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','jpe'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$extension]??'';
    if(!in_array($mime,$allowed,true)||($check['type']??'')!==$mime||$ext_mime!==$mime)return new WP_Error('gallery','Nur gültige JPG-, PNG- und WebP-Bilder sind erlaubt.');
    if(empty($image[0])||empty($image[1])||$image[0]*$image[1]>40000000)return new WP_Error('gallery','Bitte verkleinern Sie das Bild auf maximal 40 Megapixel.');
    $file['size']=$actual;return $file;
}
function abhsp_wizard_gallery_plan($target,$submission,$post,$files){
    // Legacy requests and status-only workflows must never modify an existing gallery.
    if(!isset($post['abhsp_gallery_form']))return null;
    if($post['abhsp_gallery_form']!=='1')return new WP_Error('gallery','Ungültiges Galerieformular.');
    $base=abhsp_wizard_gallery_base($target,$submission);$raw=$post['abhsp_gallery_keep']??[];
    if(!is_array($raw)||count($raw)>12)return new WP_Error('gallery','Ungültige Bildauswahl.');
    $keep=[];foreach($raw as $value){if(!is_scalar($value)||!ctype_digit((string)$value)||!in_array((int)$value,$base,true))return new WP_Error('gallery','Dieses Bild gehört nicht zur bearbeiteten Galerie.');$keep[]=(int)$value;}
    if(!abhsp_wizard_gallery_valid($keep))return new WP_Error('gallery','Bestandsbilder sind nicht verfügbar oder doppelt ausgewählt.');
    $group=$files['abhsp_gallery_upload']??null;$uploads=[];$total=0;
    if($group!==null){if(!is_array($group)||!isset($group['name'])||!is_array($group['name'])||count($group['name'])>12)return new WP_Error('gallery','Ungültiger Galerie-Upload.');
        foreach(['type','tmp_name','error','size'] as $k)if(!isset($group[$k])||!is_array($group[$k])||array_keys($group[$k])!==array_keys($group['name']))return new WP_Error('gallery','Unvollständige Bilddateien.');
        foreach($group['name'] as $i=>$name){$file=[];foreach(['name','type','tmp_name','error','size'] as $k){if(!isset($group[$k][$i])||!is_scalar($group[$k][$i]))return new WP_Error('gallery','Ungültige Bilddatei.');$file[$k]=$group[$k][$i];}if((int)$file['error']===UPLOAD_ERR_NO_FILE&&$name==='')continue;
            $valid=abhsp_wizard_validate_upload($file);if(is_wp_error($valid))return $valid;if($valid===null)continue;
            $total+=(int)$valid['size'];$uploads[]=$valid;
        }
    }
    $expected=$post['abhsp_gallery_upload_count']??'';if($expected!==''&&(!is_string($expected)||!ctype_digit($expected)||(int)$expected!==count($uploads)))return new WP_Error('gallery','Nicht alle gewählten Bilder wurden empfangen. Bitte prüfen Sie die Upload-Größe.');
    if(count($keep)+count($uploads)>12||$total>40*1024*1024)return new WP_Error('gallery','Maximal 12 zusätzliche Bilder und 40 MB pro Galerie-Upload.');
    return ['keep'=>$keep,'uploads'=>$uploads];
}
function abhsp_wizard_gallery_upload($plan){
    $ids=$plan['keep'];if(!$plan['uploads'])return $ids;
    require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
    $created=[];$key='abhsp_gallery_single';$old=$_FILES[$key]??null;
    try{foreach($plan['uploads'] as $file){$_FILES[$key]=$file;$id=media_handle_upload($key,0);if(is_wp_error($id)||!$id){foreach($created as $new)wp_delete_attachment($new,true);return new WP_Error('gallery','Ein Galeriebild konnte nicht gespeichert werden. Bitte erneut versuchen.');}$created[]=(int)$id;}}
    finally{if($old===null)unset($_FILES[$key]);else $_FILES[$key]=$old;}
    return array_merge($ids,$created);
}
function abhsp_wizard_review_gallery($ids){
    if(!is_array($ids))return '<p>Ungültige Galerie.</p>';
    $h='<h3>Vorgeschlagene Bildergalerie</h3><p>'.count($ids).' zusätzliche Bilder. Wird erst bei Freigabe übernommen.</p><div style="display:flex;flex-wrap:wrap;gap:12px">';
    foreach($ids as $id)if(abhsp_wizard_gallery_valid([$id]))$h.=wp_get_attachment_image($id,'thumbnail');
    return $h.'</div>';
}

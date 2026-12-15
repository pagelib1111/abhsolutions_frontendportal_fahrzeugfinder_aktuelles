<?php
/** 0.9.6 | Public vehicle PDF, locally sourced assets, no permanent PDF storage. */
if (!defined('ABSPATH')) exit;
function abhsp_pdf_encoded($text){
    $text=html_entity_decode((string)$text,ENT_QUOTES|ENT_HTML5,'UTF-8');
    if(function_exists('iconv')){$out=@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$text);if($out!==false)return $out;}
    return preg_replace('/[^\x20-\x7e\r\n\t]/','?',remove_accents($text));
}
function abhsp_pdf_literal($s){return str_replace(array('\\','(',')',"\r","\n"),array('\\\\','\\(','\\)',' ',' '),$s);}
function abhsp_pdf_line($line,$size,$x,$y,$bold=false,$rgb='0.06 0.09 0.16'){
    return "BT /".($bold?'F2':'F1')." $size Tf $rgb rg 1 0 0 1 $x $y Tm (".abhsp_pdf_literal($line).") Tj ET\n";
}
/** Helvetica / Helvetica-Bold glyph widths in points for WinAnsi text. */
function abhsp_pdf_wrap($text,$size,$width=500){
    static $widths=array(761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,761,278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,1015,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,761,556,600,278,556,500,1000,556,556,333,1000,667,333,1000,600,611,600,600,278,278,500,500,350,556,1000,333,1000,556,333,944,600,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556);$out=array();$measure=function($s)use($size,$widths){$w=0;foreach(str_split($s) as $ch)$w+=$widths[ord($ch)];return $w*$size/1000;};
    foreach(explode("\n",str_replace("\r",'', $text)) as $paragraph){$line='';foreach(preg_split('/[ \t]+/',trim($paragraph)) as $word){$candidate=$line===''?$word:$line.' '.$word;if($measure($candidate)<=$width){$line=$candidate;continue;}if($line!=='')$out[]=$line;$line='';foreach(str_split($word) as $ch){if($line!==''&&$measure($line.$ch)>$width){$out[]=$line;$line='';}$line.=$ch;}}$out[]=$line;}
    return $out;
}
/** Local attachment only; no external image fetching. Convert via WordPress image editor if necessary. */
function abhsp_pdf_image($id){
    if(!$id||get_post_type($id)!=='attachment'||in_array(get_post_status($id),array('private','trash','draft','pending'),true)||get_post_field('post_password',$id))return null;$file=get_attached_file($id);if(is_string($file)){$meta=get_post_meta($id,'_wp_attachment_metadata',true);$name=$meta['sizes']['large']['file']??'';if(is_string($name)&&$name!==''&&basename($name)===$name&&is_file(dirname($file).'/'.$name))$file=dirname($file).'/'.$name;}$file=is_string($file)?realpath($file):false;if(!$file||!is_file($file)||!is_readable($file)||filesize($file)>25*1024*1024)return null;
    $info=@getimagesize($file);if(!$info||$info[0]*$info[1]>16000000)return null;
    if($info[2]===IMAGETYPE_JPEG && ($info['channels']??3)===3 && max($info[0],$info[1])<=1800)return array('w'=>$info[0],'h'=>$info[1],'data'=>file_get_contents($file));
    if(function_exists('imagecreatefromstring')){try{$source=@imagecreatefromstring(file_get_contents($file));if($source){$ratio=min(1,1400/max($info[0],$info[1]));$w=max(1,(int)round($info[0]*$ratio));$h=max(1,(int)round($info[1]*$ratio));$canvas=imagecreatetruecolor($w,$h);imagefill($canvas,0,0,imagecolorallocate($canvas,255,255,255));imagecopyresampled($canvas,$source,0,0,0,0,$w,$h,$info[0],$info[1]);ob_start();imagejpeg($canvas,null,85);$data=ob_get_clean();imagedestroy($source);imagedestroy($canvas);if($data)return array('w'=>$w,'h'=>$h,'data'=>$data);}}catch(Throwable $e){/* fall back to WordPress editor */}}
    if(class_exists('Imagick')){try{$image=new Imagick($file);$image->setIteratorIndex(0);$image->setImageBackgroundColor('white');$flat=$image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);$flat->thumbnailImage(1400,1400,true,true);$flat->setImageColorspace(Imagick::COLORSPACE_SRGB);$flat->setImageFormat('jpeg');$flat->setImageCompressionQuality(85);$data=$flat->getImageBlob();$w=$flat->getImageWidth();$h=$flat->getImageHeight();$image->clear();$flat->clear();if($data&&$w&&$h)return array('w'=>$w,'h'=>$h,'data'=>$data);}catch(Throwable $e){/* fall back to WordPress editor */}}
    $editor=wp_get_image_editor($file);if(is_wp_error($editor))return null;if(max($info[0],$info[1])>1400){$resized=$editor->resize(1400,1400,false);if(is_wp_error($resized))return null;}$editor->set_quality(85);$tmp=tempnam(sys_get_temp_dir(),'abhpdf-');if(!$tmp)return null;$dest=$tmp.'.jpg';
    try{$result=$editor->save($dest,'image/jpeg');if(is_wp_error($result)||!is_readable($dest))return null;$info=@getimagesize($dest);if(!$info||$info[2]!==IMAGETYPE_JPEG||($info['channels']??3)!==3)return null;return array('w'=>$info[0],'h'=>$info[1],'data'=>file_get_contents($dest));}finally{if(is_file($tmp))unlink($tmp);if(is_file($dest))unlink($dest);}
}
function abhsp_pdf_image_draw($name,$image,$x,$top,$maxw,$maxh){$scale=min($maxw/$image['w'],$maxh/$image['h']);$w=$image['w']*$scale;$h=$image['h']*$scale;return sprintf("q %.3F 0 0 %.3F %.3F %.3F cm /%s Do Q\n",$w,$h,($name==='Vehicle'?$x+($maxw-$w)/2:$x),$top-$h,$name);}
/** Layout, images and link annotations assembled in memory. */
function abhsp_pdf_build($title,$items,$visual=array()){
    $rows=array();$fact_index=0;
    foreach(array_merge(array(array('title',$title)),$items) as $item){
        $style=$item[0];if($style==='pagebreak'){$rows[]=array('pagebreak',0,'');continue;}$size=$style==='title'?21:(in_array($style,array('heading','vehicle','status'),true)?12:10);
        if($style==='fact'){
            $label=abhsp_pdf_wrap(abhsp_pdf_encoded($item[1]),9,175);$value=abhsp_pdf_wrap(abhsp_pdf_encoded($item[2]),10,310);$count=max(count($label),count($value));
            for($i=0;$i<$count;$i++)$rows[]=array('fact',10,$value[$i]??'',$label[$i]??'',$fact_index%2===0);$fact_index++;continue;
        }
        $encoded=abhsp_pdf_encoded($item[1]);$encoded=preg_replace('/\n[ \t]*\n+/',"\n",$encoded);
        foreach(abhsp_pdf_wrap($encoded,$size,505) as $line){if(trim($line)==='')continue;$rows[]=array($style,$size,$line);}
    }
    $images=array();$objects=array(1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');$next=5;
    foreach(array('Logo','Vehicle','Maker','Gallery1','Gallery2','Gallery3','Gallery4') as $name){$im=$visual[$name]??null;if(!$im||empty($im['data']))continue;$images[$name]=$next;$objects[$next++]='<< /Type /XObject /Subtype /Image /Width '.(int)$im['w'].' /Height '.(int)$im['h'].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($im['data'])." >>\nstream\n".$im['data']."\nendstream";}
    $pages=array();$stream='';$y=752;$first=true;$url=$visual['url']??'';$image_height=205;
    $comparison=!empty($visual['comparison']);$vehicle_context='';
    // Keep comparison rows legible but tighter than single exposés, so compact fact sheets fit on one page.
    $fact_height=$comparison?13.5:15;$body_height=$comparison?12:13;$heading_before=$comparison?6:8;$heading_height=$comparison?15:17;$status_height=$comparison?19:21;
    $row_height=function($row)use($fact_height,$body_height,$heading_before,$heading_height,$status_height){
        $style=$row[0];return $style==='title'?25:(in_array($style,array('heading','vehicle'),true)?$heading_height+$heading_before:($style==='status'?$status_height:($style==='fact'?$fact_height:($style==='pagebreak'?0:$body_height))));
    };
    if(isset($images['Vehicle'])){$im=$visual['Vehicle'];$total=0;foreach($rows as $row)$total+=$row_height($row);$height=min(205,505*$im['h']/$im['w']);$overflow=$total+$height+14-647;if($overflow>0&&$overflow<=45&&$height>160)$image_height=max(160,$height-$overflow-2);}

    foreach($rows as $i=>$row){list($style,$size,$line)=$row;
        if($style==='pagebreak'){if($stream!=='')$pages[]=$stream;$stream='';$y=752;$vehicle_context='';continue;}
        $is_heading=in_array($style,array('heading','vehicle'),true);$before=$is_heading?$heading_before:0;$height=$row_height($row)-$before;
        if($style==='vehicle'&&preg_match('/^Fahrzeug [0-9]+/',$line,$context_match))$vehicle_context=$context_match[0];
        if($first&&$style!=='title'){if(isset($images['Vehicle'])){$im=$visual['Vehicle'];$stream.=abhsp_pdf_image_draw('Vehicle',$im,45,$y,505,$image_height);$y-=min($image_height,505*$im['h']/$im['w'])+14;}$first=false;}
        $new_section=false;if($style==='heading'&&$line==='Beschreibung'&&$stream!==''){$remaining=0;for($j=$i;$j<count($rows);$j++)$remaining+=$row_height($rows[$j]);$room=$y-105;if($remaining>$room&&$remaining-$room<90&&$remaining<647)$new_section=true;}
        $keep_with_next=$is_heading&&isset($rows[$i+1])&&$rows[$i+1][0]!=='pagebreak'?$row_height($rows[$i+1]):0;
        if($stream!==''&&($new_section||$y-$height-$before-$keep_with_next<105)){
            $pages[]=$stream;$stream='';$y=752;
            if($comparison&&$vehicle_context!==''&&$style!=='vehicle'){$stream.=abhsp_pdf_line(abhsp_pdf_encoded($vehicle_context.' | Fortsetzung'),12,45,$y,true,'0 0.4 0.8');$y-=23;}
        }
        $y-=$before;
        if($style==='fact'){
            if(!empty($row[4]))$stream.='0.96 0.97 0.98 rg 42 '.($y-4).' 510 '.$fact_height.' re f'."\n";
            $stream.=abhsp_pdf_line($row[3],9,49,$y,false,'0.28 0.33 0.41').abhsp_pdf_line($line,10,235,$y,true);
        }else{
            if($style==='status')$stream.='0.92 0.95 0.98 rg 42 '.($y-5).' 510 '.($status_height-3).' re f'."\n";
            $stream.=abhsp_pdf_line($line,$size,45,$y,$style!=='body',$is_heading?'0 0.4 0.8':'0.06 0.09 0.16');
        }$y-=$height;
    }
    if($stream!=='')$pages[]=$stream;
    $gallery=array();foreach(array('Gallery1','Gallery2','Gallery3','Gallery4') as $name)if(isset($images[$name]))$gallery[]=$name;
    if($gallery){$g=abhsp_pdf_line(abhsp_pdf_encoded('Weitere Fahrzeugansichten'),21,45,742,true);$g.=abhsp_pdf_line(abhsp_pdf_encoded('Originalbilder des veröffentlichten Fahrzeugangebots'),10,45,717,false,'0.28 0.33 0.41');foreach($gallery as $i=>$name){$x=45+($i%2)*260;$top=692-(int)floor($i/2)*275;$g.="0.96 0.97 0.98 rg $x ".($top-235)." 245 235 re f\n";$im=$visual[$name];$scale=min(229/$im['w'],211/$im['h']);$w=$im['w']*$scale;$h=$im['h']*$scale;$g.=sprintf("q %.3F 0 0 %.3F %.3F %.3F cm /%s Do Q\n",$w,$h,$x+(245-$w)/2,$top-(235+$h)/2,$name);$g.=abhsp_pdf_line('Fahrzeugansicht '.($i+2),9,$x,$top-250,false,'0.28 0.33 0.41');}$pages[]=$g;}
    $kids=array();$n=count($pages);$resources='';foreach($images as $name=>$oid)$resources.='/'.$name.' '.$oid.' 0 R ';
    foreach($pages as $i=>$body){$pid=$next++;$cid=$next++;$aid=$url?$next++:0;$kids[]=$pid.' 0 R';
        $header="0.92 0.95 0.98 rg 0 780 595 62 re f\n0 0.4 0.8 rg 0 778 595 2 re f\n";
        $header.=isset($images['Logo'])?abhsp_pdf_image_draw('Logo',$visual['Logo'],45,830,125,43):abhsp_pdf_line('ABH SOLUTIONS',19,45,807,true,'0.047 0.141 0.231');$header.=abhsp_pdf_line(!empty($visual['comparison'])?'FAHRZEUGVERGLEICH':'FAHRZEUGEXPOSE',10,425,807,true,'0 0.4 0.8');
        $footer="0.83 0.88 0.92 RG 45 97 m 550 97 l S\n";if(isset($images['Maker']))$footer.=abhsp_pdf_image_draw('Maker',$visual['Maker'],45,78,100,26);
        $footer.=abhsp_pdf_line(abhsp_pdf_encoded(!empty($visual['comparison'])?'Aktuelle Fahrzeugauswahl online öffnen':'Online-Angebot öffnen / Verfügbarkeit anfragen'),10,isset($images['Maker'])?155:45,64,true,'0 0.4 0.8');
        $footer.=abhsp_pdf_line(abhsp_pdf_encoded('ABH Solutions | Angaben ohne Gewähr. Verfügbarkeit bitte bestätigen.'),8,45,29,false,'0.28 0.33 0.41').abhsp_pdf_line(($i+1).' / '.$n,8,540,29,false,'0.28 0.33 0.41');if($url)$footer.=abhsp_qr_pdf($visual['qr_url']??$url,472,32,59);
        $content=$header.$body.$footer;$objects[$pid]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << '.$resources.' >> >> /Contents '.$cid.' 0 R '.($aid?'/Annots ['.$aid.' 0 R]':'').' >>';$objects[$cid]='<< /Length '.strlen($content)." >>\nstream\n".$content."endstream";
        if($aid)$objects[$aid]='<< /Type /Annot /Subtype /Link /Rect [45 52 450 78] /Border [0 0 0] /A << /S /URI /URI ('.abhsp_pdf_literal($url).') >> >>';
    }
    $objects[2]='<< /Type /Pages /Count '.$n.' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=array(0);foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$obj\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";foreach($objects as $id=>$obj)$pdf.=sprintf('%010d 00000 n ', $offsets[$id])."\n";return $pdf."trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
function abhsp_pdf_vehicle_items($p){
    $id=$p->ID;list($status,$status_label)=abhsp_detail_status($id);$items=array(array('status',$status_label==='Auf Anfrage'?'Preis und Verfügbarkeit auf Anfrage':'Preis auf Anfrage | '.$status_label),array('body','Aktualisiert am '.get_the_modified_date('d.m.Y',$id)));
    $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));$maker=$mid?get_post($mid):null;$maker_label=abhsp_vehicle_maker_label($id);if($maker_label!=='')$items[]=array('body','Aufbauhersteller: '.$maker_label);if(abhsp_maker_public($maker)){foreach(array('location'=>'Standort','website'=>'Webseite','contact'=>'Kontakt') as $key=>$label){$v=abhsp_maker_meta($mid,$key);if(is_string($v)&&$v!=='')$items[]=array('body',$label.': '.$v);}}
    $summary=get_post_meta($id,'_abhsp_summary',true)?:$p->post_excerpt;if($summary)$items[]=array('body',wp_strip_all_tags(strip_shortcodes($summary)));
    $highlights=abhsp_sales_highlight_values($id);if($highlights){$items[]=array('heading','Auf einen Blick');foreach($highlights as $v)$items[]=array('fact',$v['label'],$v['value']);}
    foreach(abhsp_detail_facts($id) as $group=>$facts){$items[]=array('heading',$group);foreach($facts as $label=>$value)$items[]=array('fact',$label,$value);}
    $description=trim(wp_strip_all_tags(strip_shortcodes(preg_replace('~</(?:p|li|h[1-6]|div)>|<br\s*/?>~i',"\n",preg_replace('~<li\b[^>]*>~i','• ',$p->post_content)))));if($description){$items[]=array('heading','Beschreibung');$items[]=array('body',$description);}
    
    return $items;
}
add_action('template_redirect',function(){
    if(!is_singular('abh_vehicle')||!isset($_GET['abh_fahrzeug_pdf'])||$_GET['abh_fahrzeug_pdf']!=='1')return;
    $p=get_queried_object();if(!abhsp_detail_public_vehicle($p))wp_die('Dieses Fahrzeugdatenblatt ist nicht öffentlich verfügbar.','ABH Fahrzeugdatenblatt',array('response'=>404));
     $id=$p->ID;$logo=absint(get_option('abhsp_pdf_logo_id',0))?:absint(get_theme_mod('custom_logo'));if(!$logo){$theme_logo=get_theme_mod('site_logo');if(is_numeric($theme_logo))$logo=absint($theme_logo);elseif(is_string($theme_logo)&&$theme_logo)$logo=attachment_url_to_postid($theme_logo);}$mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));$maker=get_post($mid);$visual=array('Logo'=>abhsp_pdf_image($logo),'Vehicle'=>abhsp_pdf_image(get_post_thumbnail_id($id)),'Maker'=>abhsp_maker_public($maker)?abhsp_pdf_image(absint(abhsp_maker_meta($mid,'logo'))):null,'url'=>esc_url_raw(get_permalink($id),array('http','https')));if(strlen($visual['url'])>271)$visual['qr_url']=esc_url_raw(add_query_arg('p',$id,home_url('/')),array('http','https'));$gallery=abhsp_detail_gallery_ids($id);$gallery=array_values(array_diff($gallery,array(get_post_thumbnail_id($id))));$n=0;foreach(array_slice($gallery,0,4) as $image_id){$image=abhsp_pdf_image($image_id);if($image)$visual['Gallery'.(++$n)]=$image;}$pdf=abhsp_pdf_build(get_the_title($id),abhsp_pdf_vehicle_items($p),$visual);$filename='ABH-Fahrzeugexpose-'.$p->ID.'.pdf';
    nocache_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.$filename.'"');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
},1);

/** Beta 2: bounded public comparison snapshot. No personal data or permanent file. */
function abhsp_pdf_comparison_ids($raw){
    if(!is_string($raw)||strlen($raw)>64||!preg_match('/^[1-9][0-9]*(,[1-9][0-9]*){0,2}$/D',$raw))return array();
    $ids=array();foreach(explode(',',$raw) as $v){$id=(int)$v;if($id<1||(string)$id!==$v)return array();$ids[]=$id;}
    return array_values(array_unique($ids));
}
function abhsp_pdf_comparison_items($ids){
    if(!is_array($ids)||count($ids)<1||count($ids)>3)return array();
    $items=array();$n=0;
    foreach($ids as $id){
        $p=get_post($id);if(!abhsp_detail_public_vehicle($p))return array();
        if($n++)$items[]=array('pagebreak','');
        $items[]=array('vehicle','Fahrzeug '.$n.' | '.wp_strip_all_tags($p->post_title));
        list($status,$label)=abhsp_detail_status($id);
        $items[]=array('status',$label.' | Preis auf Anfrage');
        $maker_label=abhsp_vehicle_maker_label($id);if($maker_label!=='')$items[]=array('fact','Aufbauhersteller',$maker_label);
        $items[]=array('body','Stand: '.get_the_modified_date('d.m.Y',$id));
        $items[]=array('body',get_permalink($id));
        foreach(abhsp_detail_facts($id) as $group=>$facts){$items[]=array('heading',$group);foreach($facts as $label=>$value)$items[]=array('fact',$label,$value);}
    }
    return $items;
}
add_action('template_redirect',function(){
    if(!isset($_GET['abh_compare_pdf'])||!is_post_type_archive('abh_vehicle'))return;
    $ids=abhsp_pdf_comparison_ids(wp_unslash($_GET['abh_compare_pdf']));
    $items=abhsp_pdf_comparison_items($ids);
    if(!$items)wp_die('Die Fahrzeugauswahl ist ungültig oder nicht mehr vollständig öffentlich verfügbar.','ABH Fahrzeugvergleich',array('response'=>404));
    $url=esc_url_raw(add_query_arg(array('abh_selection'=>implode(',',$ids),'abh_selection_mode'=>'compare'),abhsp_finder_archive_url()),array('http','https'));
    $logo=absint(get_option('abhsp_pdf_logo_id',0))?:absint(get_theme_mod('custom_logo'));
    if(!$logo){$theme_logo=get_theme_mod('site_logo');if(is_numeric($theme_logo))$logo=absint($theme_logo);elseif(is_string($theme_logo)&&$theme_logo)$logo=attachment_url_to_postid($theme_logo);}
    $pdf=abhsp_pdf_build('Ihre Fahrzeugauswahl',$items,array('comparison'=>true,'Logo'=>abhsp_pdf_image($logo),'url'=>$url,'qr_url'=>strlen($url)<=271?$url:abhsp_finder_archive_url()));
    nocache_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="ABH-Fahrzeugvergleich.pdf"');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
},1);

<?php
/** 0.9.2 | Dependency-free, transient PDF datasheet of public vehicle data. */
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
/** Conservative Helvetica width estimate in points, including WinAnsi bytes. */
function abhsp_pdf_wrap($text,$size,$width=500){
    $out=array();$measure=function($s)use($size){$w=0;foreach(str_split($s) as $ch){$o=ord($ch);if($ch===' ')$w+=.30;elseif(strpos('ilI.,:;!|\'', $ch)!==false)$w+=.36;elseif(strpos('WMwm@%&',$ch)!==false||$o>=128)$w+=1.02;elseif($o>=65&&$o<=90)$w+=.84;else $w+=.66;}return $w*$size;};
    foreach(explode("\n",str_replace("\r",'', $text)) as $paragraph){$line='';foreach(preg_split('/[ \t]+/',trim($paragraph)) as $word){$candidate=$line===''?$word:$line.' '.$word;if($measure($candidate)<=$width){$line=$candidate;continue;}if($line!=='')$out[]=$line;$line='';foreach(str_split($word) as $ch){if($line!==''&&$measure($line.$ch)>$width){$out[]=$line;$line='';}$line.=$ch;}}$out[]=$line;}
    return $out;
}
/** Each line is a style/text pair. Wrap before building pages; no disk writes. */
function abhsp_pdf_build($title,$items){
    $rows=array();
    foreach(array_merge(array(array('title',$title)),$items) as $item){
        $style=$item[0];$size=$style==='title'?20:($style==='heading'?13:10);
        $encoded=abhsp_pdf_encoded($item[1]);
        foreach(abhsp_pdf_wrap($encoded,$size) as $line)$rows[]=array($style,$size,$line);
    }
    $pages=array();$stream='';$y=746;
    foreach($rows as $row){list($style,$size,$line)=$row;$height=$style==='title'?29:($style==='heading'?20:15);$before=$style==='heading'?10:0;
        if($y-$height-$before<65||($style==='heading'&&$y-45<65)){$pages[]=$stream;$stream='';$y=746;}
        $y-=$before;$stream.=abhsp_pdf_line($line,$size,45,$y,$style!=='body',$style==='heading'?'0 0.4 0.8':'0.06 0.09 0.16');$y-=$height;
    }
    $pages[]=$stream;$objects=array(1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');$kids=array();$n=count($pages);
    foreach($pages as $i=>$body){$pid=5+$i*2;$cid=$pid+1;$kids[]=$pid.' 0 R';
        $content="0.047 0.141 0.231 rg 0 780 595 62 re f\n".abhsp_pdf_line('ABH SOLUTIONS',19,45,810,true,'1 1 1').abhsp_pdf_line('FAHRZEUGDATENBLATT',10,45,792,false,'0.77 0.86 0.94').$body."0.83 0.88 0.92 RG 45 52 m 550 52 l S\n".abhsp_pdf_line(abhsp_pdf_encoded('ABH Solutions | Angaben ohne Gewähr. Verfügbarkeit bitte bestätigen.'),9,45,36,false,'0.28 0.33 0.41').abhsp_pdf_line(($i+1).' / '.$n,9,518,36,false,'0.28 0.33 0.41');
        $objects[$pid]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$cid.' 0 R >>';$objects[$cid]='<< /Length '.strlen($content)." >>\nstream\n".$content."endstream";
    }
    $objects[2]='<< /Type /Pages /Count '.$n.' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=array(0);
    foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$obj\nendobj\n";}
    $xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";foreach($objects as $id=>$obj)$pdf.=sprintf('%010d 00000 n ', $offsets[$id])."\n";
    return $pdf."trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
function abhsp_pdf_vehicle_items($p){
    $id=$p->ID;list($status,$status_label)=abhsp_detail_status($id);$items=array(array('body','Preis auf Anfrage | '.$status_label),array('body','Aktualisiert am '.get_the_modified_date('d.m.Y',$id)));
    $mid=absint(get_post_meta($id,'_abhsp_manufacturer_id',true));$maker=get_post($mid);if(abhsp_maker_public($maker))$items[]=array('body','Aufbauhersteller: '.$maker->post_title);
    $summary=get_post_meta($id,'_abhsp_summary',true)?:$p->post_excerpt;if($summary)$items[]=array('body',wp_strip_all_tags(strip_shortcodes($summary)));
    foreach(abhsp_detail_facts($id) as $group=>$facts){$items[]=array('heading',$group);foreach($facts as $label=>$value)$items[]=array('body',$label.': '.$value);}
    $description=trim(wp_strip_all_tags(strip_shortcodes(preg_replace('~</(?:p|li|h[1-6]|div)>|<br\s*/?>~i',"\n",$p->post_content))));if($description){$items[]=array('heading','Beschreibung');$items[]=array('body',$description);}
    $items[]=array('heading','Online-Angebot & Anfrage');$items[]=array('body',get_permalink($id));
    return $items;
}
add_action('template_redirect',function(){
    if(!is_singular('abh_vehicle')||!isset($_GET['abh_fahrzeug_pdf'])||$_GET['abh_fahrzeug_pdf']!=='1')return;
    $p=get_queried_object();if(!abhsp_detail_public_vehicle($p))wp_die('Dieses Fahrzeugdatenblatt ist nicht öffentlich verfügbar.','ABH Fahrzeugdatenblatt',array('response'=>404));
    $pdf=abhsp_pdf_build(get_the_title($p->ID),abhsp_pdf_vehicle_items($p));$filename='ABH-Fahrzeug-'.$p->ID.'.pdf';
    nocache_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.$filename.'"');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
},1);

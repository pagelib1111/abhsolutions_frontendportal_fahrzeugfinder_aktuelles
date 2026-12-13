<?php
/** Shared transactional mail presentation. No customer data is persisted. */
if (!defined('ABSPATH')) exit;
function abhsp_mail_logo_url(){
    $id=absint(get_option('abhsp_pdf_logo_id',0)) ?: absint(get_theme_mod('custom_logo'));
    if(!$id){$v=get_theme_mod('site_logo');$id=is_numeric($v)?absint($v):(is_string($v)&&$v?attachment_url_to_postid($v):0);}
    return $id ? (wp_get_attachment_image_url($id,'medium') ?: '') : '';
}
function abhsp_mail_row($label,$value){return '<tr><td width="43%" valign="top" style="padding:9px 14px;border-bottom:1px solid #e1e8ef;color:#526174;font-size:13px;line-height:20px">'.esc_html($label).'</td><td valign="top" style="padding:9px 14px;border-bottom:1px solid #e1e8ef;color:#10243b;font-weight:bold;font-size:14px;line-height:20px;word-break:break-word">'.esc_html($value).'</td></tr>';}
function abhsp_mail_table($rows){$h='<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #d5e0ea;background:#f5f7fa;border-radius:8px">';foreach($rows as $k=>$v)$h.=abhsp_mail_row($k,$v);return $h.'</table>';}
function abhsp_mail_heading($s){return '<p style="margin:24px 0 10px;color:#0066cc;font-size:12px;line-height:18px;font-weight:bold;letter-spacing:1px">'.esc_html($s).'</p>';}
function abhsp_mail_button($text,$url){return '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:20px 0"><tr><td bgcolor="#0066cc" style="border-radius:6px;padding:14px 22px"><a href="'.esc_url($url).'" style="color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;display:block">'.esc_html($text).' &rarr;</a></td></tr></table>';}
function abhsp_inquiry_mail_body($d,$customer=false){
    $logo=abhsp_mail_logo_url();$photo=wp_get_attachment_image_url(get_post_thumbnail_id($d['id']),'medium_large');
    $title=$customer?'Vielen Dank für Ihre Anfrage!':'Eine neue Verkaufschance für Sie.';
    $lead=$customer?'Guten Tag '.$d['name'].', vielen Dank für Ihr Interesse an dieser Fahrzeuglösung. Ihre Anfrage wurde zum Versand an den zuständigen Ansprechpartner angenommen.':'Über ABH Solutions ist eine neue qualifizierte Fahrzeuganfrage eingegangen. Alle Angaben finden Sie nachfolgend auf einen Blick.';
    $vehicle=['Fahrzeug'=>$d['vehicle'],'Aufbauhersteller'=>$d['manufacturer']?:'ABH Solutions','Preis'=>'Auf Anfrage'];
    $contact=['Name'=>$d['name'],'E-Mail'=>$d['email'],'Unternehmen / Autohaus'=>$d['company']?:'Nicht angegeben','Telefon'=>$d['phone']?:'Nicht angegeben'];
    $extra=$d['extra'];$requirements=['Gewünschte Stückzahl'=>$extra['quantity']??'Nicht angegeben','Gewünschter Liefertermin'=>isset($extra['delivery_date'])?substr($extra['delivery_date'],8,2).'.'.substr($extra['delivery_date'],5,2).'.'.substr($extra['delivery_date'],0,4):'Nicht angegeben','Bevorzugte Kontaktaufnahme'=>isset($extra['contact_preference'])?($extra['contact_preference']==='phone'?'Telefon':'E-Mail'):'Keine Präferenz'];
    $h='<!doctype html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head><body style="margin:0;padding:0;background:#eaf3fa;font-family:Arial,Helvetica,sans-serif;color:#10243b"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#eaf3fa"><tr><td align="center" style="padding:24px 10px"><!--[if mso]><table role="presentation" width="640" align="center"><tr><td><![endif]--><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" style="max-width:640px;border:1px solid #d5e0ea">';
    $h.='<tr><td bgcolor="#ffffff" style="padding:20px 26px">'.($logo?'<img src="'.esc_url($logo).'" alt="ABH Solutions" width="155" style="display:block;width:155px;max-width:100%;height:auto;border:0">':'<span style="color:#0066cc;font-size:24px;font-weight:bold">ABH SOLUTIONS</span>').'</td></tr><tr><td bgcolor="#0c243b" style="padding:26px;color:#ffffff;border-top:4px solid #0066cc"><p style="margin:0 0 10px;color:#8dccff;font-weight:bold;font-size:12px;letter-spacing:1px">'.($customer?'IHRE FAHRZEUGANFRAGE &middot; EINGANGSBESTÄTIGUNG':'ABH SALES &middot; NEUE FAHRZEUGANFRAGE').'</p><h1 style="margin:0;font-size:26px;line-height:33px;color:#ffffff">'.esc_html($title).'</h1></td></tr><tr><td style="padding:24px 26px;font-size:15px;line-height:24px">';
    $h.='<p style="margin:0 0 18px">'.esc_html($lead).'</p>'.abhsp_mail_heading('01 | FAHRZEUGANGEBOT');
    if($photo)$h.='<a href="'.esc_url($d['url']).'"><img src="'.esc_url($photo).'" alt="'.esc_attr($d['vehicle']).'" width="586" style="display:block;width:100%;max-width:586px;height:auto;border:0;margin:0 0 12px"></a>';
    $h.=abhsp_mail_table($vehicle).abhsp_mail_heading('02 | KONTAKTDATEN').abhsp_mail_table($contact).abhsp_mail_heading('03 | ANFORDERUNGEN').abhsp_mail_table($requirements);
    // Do not echo arbitrary submitted message to an unverified third-party address.
    if(!$customer)$h.='<p style="margin:20px 0 8px;font-weight:bold">Ihre Nachricht / Kundenanforderungen</p><p style="margin:0;padding:14px;background:#f5f7fa;border-left:3px solid #0066cc;word-break:break-word">'.nl2br(esc_html($d['message'])).'</p>';
    if($customer){$h.=abhsp_mail_heading('04 | WIE GEHT ES WEITER?').'<p style="margin:0">Der zuständige Ansprechpartner kann sich über Ihre angegebenen Kontaktdaten bei Ihnen melden. Ihre Anfrage ist unverbindlich und stellt weder eine Bestellung noch eine Reservierung dar.</p>';}
    else{$h.=abhsp_mail_heading('04 | NÄCHSTER SCHRITT').'<p style="margin:0">Bitte nehmen Sie direkt Kontakt zum Interessenten auf und klären Sie Preis, Verfügbarkeit und die weiteren Anforderungen.</p>'.abhsp_mail_button('Interessenten antworten','mailto:'.$d['email']);}
    $h.=abhsp_mail_button('Fahrzeug online ansehen',$d['url']).'<p style="margin:22px 0 0">Viele Grüße<br><strong>Ihr ABH Solutions Team</strong></p></td></tr><tr><td bgcolor="#0c243b" style="padding:22px 26px;color:#d5e0ea;font-size:12px;line-height:19px"><strong style="color:#ffffff;font-size:15px">ABH Solutions</strong><br>Wissen. Beraten. Verkaufen.<br><a href="'.esc_url(home_url('/')).'" style="color:#8dccff;text-decoration:underline">Zur ABH Solutions Webseite</a><br>'.($customer?'Diese E-Mail wurde aufgrund einer Fahrzeuganfrage an diese Adresse versendet. Falls Sie keine Anfrage gestellt haben, können Sie diese Nachricht ignorieren.':'Diese Nachricht wurde automatisch über den ABH Fahrzeugfinder erstellt. Bitte verwenden Sie die Kontaktdaten ausschließlich zur Bearbeitung der Anfrage.').'</td></tr></table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>';
    return $h;
}
/** Local sender-name override only; keep configured SMTP envelope and From address. */
function abhsp_inquiry_send_branded($to,$subject,$body,$headers=[]){
    $headers[]='Content-Type: text/html; charset=UTF-8';$name=function($old){return 'ABH Solutions';};add_filter('wp_mail_from_name',$name,99);
    try{return wp_mail($to,$subject,$body,$headers);}finally{remove_filter('wp_mail_from_name',$name,99);}
}

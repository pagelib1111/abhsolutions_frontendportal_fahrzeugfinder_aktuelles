<?php
/** Local CLI-server fixture only. Do not deploy to WordPress. */
if(PHP_SAPI!=='cli-server'){http_response_code(403);return;}
define('ABSPATH',__DIR__.'/');
class WP_Error {private $message;function __construct($code,$message){$this->message=$message;}function get_error_message(){return $this->message;}}
function is_wp_error($v){return $v instanceof WP_Error;}function absint($v){return abs((int)$v);}function wp_max_upload_size(){return 20*1024*1024;}
function get_post_meta($id,$key,$single=true){return $id===21&&$key==='_abhsp_detail_gallery'?[56,57]:'';}
function get_post($id){return in_array($id,[56,57],true)?(object)['ID'=>$id,'post_type'=>'attachment','post_status'=>'inherit','post_password'=>'']:null;}
function wp_attachment_is_image($id){return in_array($id,[56,57],true);}
// Deliberately use an extension-only stub. The real helper must reject forged image bytes itself.
function wp_check_filetype_and_ext($path,$name){$type=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][strtolower(pathinfo($name,PATHINFO_EXTENSION))]??false;return ['type'=>$type];}
require __DIR__.'/../abh-solutions-platform/includes/wizard-media.php';
header('Content-Type: application/json');
$result=isset($_GET['main'])?abhsp_wizard_validate_upload($_FILES['main']??null):abhsp_wizard_gallery_plan((int)($_POST['target']??0),0,$_POST,$_FILES);
if(is_wp_error($result)){echo json_encode(['ok'=>false,'message'=>$result->get_error_message()]);return;}
if(isset($_GET['main'])){echo json_encode(['ok'=>true,'main'=>$result!==null]);return;}
echo json_encode(['ok'=>true,'keep'=>$result['keep']??[],'count'=>count($result['uploads']??[])]);

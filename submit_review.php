<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){flash('danger','Invalid request.');redirect('products.php');}
require_login(); require_csrf();
$product_id=(int)($_POST['product_id']??0); $order_id=(int)($_POST['order_id']??0); $rating=(int)($_POST['rating']??0); $comment=clean_text($_POST['comment']??'',2000); $user_id=(int)$_SESSION['user_id'];
if($product_id<=0||$rating<1||$rating>5||$comment===''){flash('danger','Please complete the review form correctly.');redirect('product.php?id='.$product_id);}
if($order_id>0){
    $own=$conn->prepare('SELECT id FROM orders WHERE id=? AND user_id=? AND (status LIKE "%Delivered%" OR status LIKE "%Completed%") LIMIT 1');
    $own->bind_param('ii',$order_id,$user_id); $own->execute(); $valid_order=$own->get_result()->fetch_assoc(); $own->close();
    if(!$valid_order){ $order_id=0; }
}
if($order_id>0){
    $stmt=$conn->prepare('INSERT INTO reviews (order_id,product_id,user_id,rating,comment) VALUES (?,?,?,?,?)');
    $stmt->bind_param('iiiis',$order_id,$product_id,$user_id,$rating,$comment);
} else {
    $stmt=$conn->prepare('INSERT INTO reviews (product_id,user_id,rating,comment) VALUES (?,?,?,?)');
    $stmt->bind_param('iiis',$product_id,$user_id,$rating,$comment);
}
$stmt->execute(); $review_id=$stmt->insert_id; $stmt->close();
function save_media($conn,$review_id,$field,$type,$folder,$exts,$max){ if(!isset($_FILES[$field])||empty($_FILES[$field]['name'])||$_FILES[$field]['error']!==0||$_FILES[$field]['size']>$max)return; $ext=strtolower(pathinfo($_FILES[$field]['name'],PATHINFO_EXTENSION)); if(!in_array($ext,$exts,true))return; $dir=__DIR__.'/'.$folder.'/'; if(!is_dir($dir))mkdir($dir,0777,true); $file=$type.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext; if(move_uploaded_file($_FILES[$field]['tmp_name'],$dir.$file)){ $path=$folder.'/'.$file; $stmt=$conn->prepare('INSERT INTO review_media (review_id,media_type,file_path) VALUES (?,?,?)'); $stmt->bind_param('iss',$review_id,$type,$path); $stmt->execute(); $stmt->close(); } }
save_media($conn,$review_id,'review_image','image','uploads/reviews',['jpg','jpeg','png','webp'],5*1024*1024);
save_media($conn,$review_id,'review_video','video','uploads/review_videos',['mp4','webm','ogg'],30*1024*1024);
flash('success','Thank you for your review.'); if($order_id>0){ redirect('order_review.php?order_id='.$order_id); } redirect('product.php?id='.$product_id);
?>
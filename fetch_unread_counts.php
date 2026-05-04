<?php
require_once 'config/database.php'; require_once 'includes/functions.php'; require_login();
header('Content-Type: application/json');
$uid=(int)$_SESSION['user_id']; $role=$_SESSION['role'] ?? 'user';
$notif=unread_notifications_count($conn,$uid);
if($role==='admin'||$role==='staff'){
 $msg=(int)$conn->query("SELECT COUNT(*) c FROM order_messages WHERE sender_role='user' AND is_read=0")->fetch_assoc()['c'];
}else{
 $stmt=$conn->prepare("SELECT COUNT(*) c FROM order_messages m JOIN orders o ON o.id=m.order_id WHERE o.user_id=? AND m.sender_role='admin' AND m.is_read=0"); $stmt->bind_param('i',$uid); $stmt->execute(); $msg=(int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();
}
echo json_encode(['notifications'=>$notif,'messages'=>$msg]);

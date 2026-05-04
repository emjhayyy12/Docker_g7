<?php
require_once 'config/database.php'; require_once 'includes/functions.php'; require_login();
$order_id=(int)($_GET['order_id']??0);
if($order_id<=0){ exit; }
$role=$_SESSION['role'] ?? 'user';
if($role==='admin' || $role==='staff'){
    $own=$conn->prepare('SELECT id FROM orders WHERE id=?'); $own->bind_param('i',$order_id);
}else{
    $uid=(int)$_SESSION['user_id']; $own=$conn->prepare('SELECT id FROM orders WHERE id=? AND user_id=?'); $own->bind_param('ii',$order_id,$uid);
}
$own->execute(); if($own->get_result()->num_rows===0){ http_response_code(403); exit('Access denied'); } $own->close();
$viewer=$role==='admin'||$role==='staff' ? 'admin' : 'user';
$up=$conn->prepare('UPDATE order_messages SET is_read=1, read_at=NOW() WHERE order_id=? AND sender_role<>?'); $up->bind_param('is',$order_id,$viewer); $up->execute(); $up->close();
$stmt=$conn->prepare('SELECT m.*, u.full_name FROM order_messages m JOIN users u ON u.id=m.sender_id WHERE m.order_id=? ORDER BY m.created_at ASC'); $stmt->bind_param('i',$order_id); $stmt->execute(); $res=$stmt->get_result();
while($m=$res->fetch_assoc()): ?>
<div class="mb-2 p-2 border rounded bg-light"><strong><?=e($m['full_name'])?> (<?=e($m['sender_role'])?>)</strong><div><?=nl2br(e($m['message']))?></div><?php if($m['attachment_path']): ?><a href="<?=e($m['attachment_path'])?>" target="_blank">View attachment/proof</a><?php endif; ?><div class="small text-muted"><?=e($m['created_at'])?></div></div>
<?php endwhile; ?>

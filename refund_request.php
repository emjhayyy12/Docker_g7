<?php
require_once 'config/database.php'; require_once 'includes/functions.php'; require_login();
$order_id=(int)($_GET['order_id']??$_POST['order_id']??0);
$stmt=$conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1"); $stmt->bind_param('ii',$order_id,$_SESSION['user_id']); $stmt->execute(); $order=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$order){ flash('danger','Order not found.'); redirect('my_orders.php'); }
$isDelivered=stripos($order['status'],'Delivered')!==false || stripos($order['status'],'Completed')!==false;
if(!$isDelivered){ flash('danger','Refund request is available only after delivery.'); redirect('my_orders.php'); }
$existing=null; $q=$conn->prepare("SELECT * FROM refunds WHERE order_id=? AND user_id=? ORDER BY id DESC LIMIT 1"); $q->bind_param('ii',$order_id,$_SESSION['user_id']); $q->execute(); $existing=$q->get_result()->fetch_assoc(); $q->close();
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $reason=clean_text($_POST['reason']??'',1000);
    if($reason===''){ flash('danger','Please select or enter refund reason.'); redirect('refund_request.php?order_id='.$order_id); }
    if($existing){ flash('warning','You already submitted a refund request for this order.'); redirect('refund_request.php?order_id='.$order_id); }
    $amount=(float)$order['total_amount']; $status='Pending';
    $ins=$conn->prepare("INSERT INTO refunds(order_id,user_id,amount,reason,status) VALUES(?,?,?,?,?)"); $ins->bind_param('iidss',$order_id,$_SESSION['user_id'],$amount,$reason,$status); $ins->execute(); $ins->close();
    $up=$conn->prepare("UPDATE orders SET refund_status='Pending' WHERE id=?"); $up->bind_param('i',$order_id); $up->execute(); $up->close();
    notify_admins($conn,'New refund request','Customer requested a refund for order '.($order['order_code'] ?: '#'.$order_id).'.','refund',$order_id,'admin/refunds.php?order_id='.$order_id);
    flash('success','Refund request submitted.'); redirect('my_orders.php');
}
require_once 'includes/header.php'; ?>
<div class="container py-4" style="max-width:760px"><a class="btn btn-outline-dark btn-sm mb-3" href="my_orders.php">← Back</a><div class="card p-4 shadow-sm"><h3>Refund Request</h3><p class="text-muted">Order: <strong><?php echo e($order['order_code'] ?: '#'.$order_id); ?></strong></p><?php if($existing): ?><div class="alert alert-info">You already requested a refund. Current status: <strong><?php echo e($existing['status']); ?></strong><br>Reason: <?php echo e($existing['reason']); ?></div><?php else: ?><form method="post"><?php echo csrf_input(); ?><input type="hidden" name="order_id" value="<?php echo $order_id; ?>"><label class="form-label">Refund Reason</label><select name="reason" class="form-select mb-3" required><option value="">Select reason</option><option>Wrong item received</option><option>Item is damaged or defective</option><option>Item is missing or incomplete</option><option>Product quality issue</option><option>Other valid reason</option></select><button class="btn btn-warning">Submit Refund Request</button></form><?php endif; ?></div></div><?php require_once 'includes/footer.php'; ?>

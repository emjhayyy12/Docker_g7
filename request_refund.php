<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
$id=(int)($_GET['id']??$_POST['id']??0);
$stmt=$conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii',$id,$_SESSION['user_id']);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$order){flash('danger','Order not found.');redirect('my_orders.php');}
if(strtolower($order['status'])!=='delivered' && stripos($order['status'],'completed')===false){flash('danger','Refund is available only after delivery.');redirect('order_details.php?id='.$id);}
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $reason=clean_text($_POST['reason']??'',1000);
    if($reason===''){flash('danger','Please select or enter a refund reason.');redirect('request_refund.php?id='.$id);}    
    $check=$conn->prepare("SELECT id FROM refunds WHERE order_id=? AND user_id=? AND status IN ('Pending','Approved','Refunded') LIMIT 1");
    $check->bind_param('ii',$id,$_SESSION['user_id']);$check->execute();$exists=$check->get_result()->fetch_assoc();$check->close();
    if($exists){flash('warning','You already have an active refund request for this order.');redirect('order_details.php?id='.$id);}    
    $amount=(float)$order['total_amount'];
    $ins=$conn->prepare("INSERT INTO refunds(order_id,user_id,amount,reason,status) VALUES(?,?,?,?, 'Pending')");
    $ins->bind_param('iids',$id,$_SESSION['user_id'],$amount,$reason);$ins->execute();$ins->close();
    $up=$conn->prepare("UPDATE orders SET refund_status='Pending' WHERE id=?");$up->bind_param('i',$id);$up->execute();$up->close();
    notify_admins($conn,'New refund request','Customer requested a refund for order '.($order['order_code']?:'#'.$id).'. Reason: '.$reason,'refund',$id,'admin/refunds.php?order_id='.$id);
    flash('success','Refund request submitted. Please wait for admin review.');redirect('order_details.php?id='.$id);
}
require_once 'includes/header.php';
?>
<div class="container py-4" style="max-width:760px">
<a class="btn btn-outline-dark btn-sm mb-3" href="order_details.php?id=<?php echo $id; ?>">← Back to Order</a>
<div class="card p-4 shadow-sm">
<h3 class="h5 fw-bold mb-3">Request Refund</h3>
<p class="text-muted small">Order: <strong><?php echo e($order['order_code']?:'#'.$id); ?></strong> | Amount: <strong>PHP <?php echo number_format((float)$order['total_amount'],2); ?></strong></p>
<form method="post">
<?php echo csrf_input(); ?><input type="hidden" name="id" value="<?php echo $id; ?>">
<label class="form-label fw-semibold">Refund Reason</label>
<select name="reason" class="form-select mb-3" required>
<option value="">Select reason</option><option>Wrong item received</option><option>Damaged product</option><option>Incomplete order</option><option>Product not working properly</option><option>Other valid concern</option>
</select>
<button class="btn btn-warning">Submit Refund Request</button>
</form>
</div></div>
<?php require_once 'includes/footer.php'; ?>

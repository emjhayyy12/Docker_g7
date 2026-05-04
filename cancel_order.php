<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_customer();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1');
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { flash('danger','Order not found.'); redirect('my_orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $reason = clean_text($_POST['reason'] ?? '', 1000);
    if (mb_strlen($reason) < 5) {
        flash('danger','Please provide a clear cancellation reason.');
        redirect('cancel_order.php?id='.$id);
    }
    try {
        cancel_order_transaction($conn, $id, (int)$_SESSION['user_id'], $reason, 'user');
        flash('success','Order cancelled successfully. Admin has been notified.');
        redirect('my_orders.php');
    } catch (Throwable $e) {
        flash('danger',$e->getMessage());
        redirect('order_details.php?id='.$id);
    }
}
require_once 'includes/header.php';
?>
<div class="mb-3"><a class="btn btn-outline-dark btn-sm" href="my_orders.php">← Back to My Orders</a></div>
<div class="card p-4 mx-auto" style="max-width:720px">
  <h3 class="fw-bold">Cancel Order</h3>
  <p class="text-muted mb-2">Order Code: <strong><?php echo e($order['order_code'] ?: '#'.$order['id']); ?></strong></p>
  <?php if(!order_can_be_cancelled($order['status'])): ?>
    <div class="alert alert-warning">This order can no longer be cancelled because its current status is <strong><?php echo e($order['status']); ?></strong>.</div>
    <a class="btn btn-dark" href="order_details.php?id=<?php echo (int)$order['id']; ?>">View Order</a>
  <?php else: ?>
    <div class="alert alert-info">You can cancel orders before they are delivered. Product stocks will be returned and admin will receive a notification.</div>
    <form method="post">
      <?php echo csrf_input(); ?>
      <input type="hidden" name="id" value="<?php echo (int)$order['id']; ?>">
      <label class="form-label">Reason for cancellation</label>
      <textarea name="reason" class="form-control" rows="5" required placeholder="Example: I placed a wrong product / wrong quantity / wrong address."></textarea>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-danger" onclick="return confirm('Cancel this order? This action cannot be undone.');">Submit Cancellation</button>
        <a class="btn btn-outline-dark" href="order_details.php?id=<?php echo (int)$order['id']; ?>">Keep Order</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
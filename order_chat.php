<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
$order_id = (int)($_GET['order_id'] ?? ($_GET['id'] ?? 0));
$stmt = $conn->prepare('SELECT o.*, u.full_name user_name FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=? AND o.user_id=?');
$stmt->bind_param('ii', $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { flash('danger','Order conversation not found.'); redirect('my_orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $message = clean_text($_POST['message'] ?? '', 2000);
    try {
        [$file, $mime] = save_uploaded_chat_file('attachment');
        if ($message === '' && !$file) throw new Exception('Please type a message or attach proof/image.');
        $role = 'user';
        $stmt = $conn->prepare('INSERT INTO order_messages(order_id,sender_id,sender_role,message,attachment_path,attachment_type) VALUES(?,?,?,?,?,?)');
        $stmt->bind_param('iissss', $order_id, $_SESSION['user_id'], $role, $message, $file, $mime);
        $stmt->execute(); $stmt->close();
        notify_admins($conn, 'New order message', ($_SESSION['full_name'] ?? 'Customer') . ' sent a message for order ' . ($order['order_code'] ?: '#'.$order_id), 'message', $order_id, 'admin/order_chat.php?order_id='.$order_id);
        flash('success','Message sent.');
    } catch (Exception $e) { flash('danger', $e->getMessage()); }
    redirect('order_chat.php?order_id='.$order_id);
}
$conn->query('UPDATE order_messages SET is_read=1 WHERE order_id='.(int)$order_id." AND sender_role='admin'");
$msgs = $conn->prepare('SELECT m.*, u.full_name FROM order_messages m LEFT JOIN users u ON u.id=m.sender_id WHERE m.order_id=? ORDER BY m.created_at ASC');
$msgs->bind_param('i', $order_id); $msgs->execute(); $messages=$msgs->get_result();
require_once 'includes/header.php';
?>
<div class="mb-3"><a class="btn btn-outline-dark btn-sm" href="order_details.php?id=<?php echo $order_id; ?>">← Back to Order</a></div>
<div class="card p-4 mb-3">
  <h3 class="fw-bold mb-1">Order Conversation</h3>
  <p class="text-muted mb-0">Order: <strong><?php echo e($order['order_code'] ?: '#'.$order_id); ?></strong> • Status: <?php echo e($order['status']); ?></p>
</div>
<div class="card p-3 mb-3" style="max-height:520px;overflow:auto;">
<?php if($messages->num_rows===0): ?><p class="text-muted text-center my-4">No messages yet. Start the conversation with admin.</p><?php endif; ?>
<?php while($m=$messages->fetch_assoc()): $mine=$m['sender_role']==='user'; ?>
  <div class="d-flex mb-3 <?php echo $mine?'justify-content-end':'justify-content-start'; ?>">
    <div class="p-3 rounded-4 <?php echo $mine?'bg-warning':'bg-light border'; ?>" style="max-width:75%;">
      <div class="small fw-bold mb-1"><?php echo $mine?'You':e($m['full_name'] ?: 'Admin'); ?> <span class="text-muted fw-normal">• <?php echo e($m['created_at']); ?></span></div>
      <?php if(trim($m['message'])!==''): ?><div style="white-space:pre-wrap"><?php echo e($m['message']); ?></div><?php endif; ?>
      <?php if(!empty($m['attachment_path'])): ?>
        <div class="mt-2">
        <?php if(strpos($m['attachment_type'],'image/')===0): ?>
          <a href="<?php echo e($m['attachment_path']); ?>" target="_blank"><img src="<?php echo e($m['attachment_path']); ?>" style="max-width:260px;max-height:220px;object-fit:cover;border-radius:10px;border:1px solid #ddd;"></a>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-dark" href="<?php echo e($m['attachment_path']); ?>" target="_blank">View Attachment</a>
        <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endwhile; $msgs->close(); ?>
</div>
<div class="card p-3">
<form method="post" enctype="multipart/form-data" class="row g-2">
  <?php echo csrf_input(); ?>
  <div class="col-12"><textarea name="message" class="form-control" rows="3" placeholder="Type your message, update request, or payment/proof details..."></textarea></div>
  <div class="col-md-8"><input type="file" name="attachment" class="form-control" accept="image/*,.pdf"><div class="small text-muted">Optional: attach image proof or PDF. Max 5MB.</div></div>
  <div class="col-md-4 d-grid"><button class="btn btn-warning">Send Message</button></div>
</form>
</div>
<?php require_once 'includes/footer.php'; ?>

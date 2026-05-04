<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (isset($_GET['open'])) {
    $id = (int)$_GET['open'];
    $stmt = $conn->prepare('SELECT * FROM notifications WHERE id=? AND user_id=? LIMIT 1');
    $stmt->bind_param('ii', $id, $_SESSION['user_id']);
    $stmt->execute();
    $n = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($n) {
        $up = $conn->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?');
        $up->bind_param('ii', $id, $_SESSION['user_id']);
        $up->execute();
        $up->close();
        redirect(notification_target_url($n));
    }
    flash('danger', 'Notification not found.');
    redirect('notifications.php');
}

if(isset($_GET['read'])){
    $up=$conn->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');
    $up->bind_param('i',$_SESSION['user_id']);
    $up->execute();
    $up->close();
    flash('success','Notifications marked as read.');
    redirect('notifications.php');
}

$stmt=$conn->prepare('SELECT n.*, o.order_code FROM notifications n LEFT JOIN orders o ON o.id=n.order_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 50');
$stmt->bind_param('i',$_SESSION['user_id']);
$stmt->execute();
$rows=$stmt->get_result();
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="fw-bold">Notifications</h2>
  <a class="btn btn-outline-dark btn-sm" href="notifications.php?read=1">Mark all as read</a>
</div>
<div class="card p-3 shadow-sm">
<?php if($rows->num_rows): while($n=$rows->fetch_assoc()): $target = notification_target_url($n); ?>
  <a class="text-decoration-none text-dark" href="notifications.php?open=<?php echo (int)$n['id']; ?>">
    <div class="p-3 border-bottom rounded-3 <?php echo (int)$n['is_read']===0?'bg-light':''; ?>">
      <div class="d-flex justify-content-between gap-3">
        <strong><?php echo e($n['title']); ?></strong>
        <span class="small text-muted text-nowrap"><?php echo e($n['created_at']); ?></span>
      </div>
      <div><?php echo e($n['message']); ?></div>
      <div class="small mt-1 text-primary">
        <?php if($n['type']==='message'): ?>Open conversation
        <?php elseif($n['type']==='order'): ?>View order <?php echo e($n['order_code'] ?? ''); ?>
        <?php elseif($n['type']==='appointment'): ?>View appointment
        <?php else: ?>Open details<?php endif; ?>
      </div>
    </div>
  </a>
<?php endwhile; else: ?><div class="text-center text-muted p-4">No notifications yet.</div><?php endif; ?>
</div>
<?php $stmt->close(); require_once 'includes/footer.php'; ?>

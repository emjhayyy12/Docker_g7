<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash('danger', 'Order not found.');
    redirect('my_orders.php');
}

if (strtolower($order['status']) !== 'delivered' && stripos($order['status'], 'completed') === false) {
    flash('danger', 'Order Received is available only after delivery.');
    redirect('order_details.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'review';

    if ($action === 'archive') {
        $up = $conn->prepare("UPDATE orders SET archived_by_user=1, archived_at=NOW() WHERE id=? AND user_id=?");
        $up->bind_param('ii', $id, $_SESSION['user_id']);
        $up->execute();
        $up->close();
        flash('success', 'Order moved to Archived section.');
        redirect('my_orders.php?view=archived');
    }

    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = clean_text($_POST['comment'] ?? '', 2000);
    $product_id = (int)($_POST['product_id'] ?? 0);

    if ($product_id > 0 && $comment !== '') {
        $ins = $conn->prepare("INSERT INTO reviews(product_id,user_id,rating,comment) VALUES(?,?,?,?)");
        $ins->bind_param('iiis', $product_id, $_SESSION['user_id'], $rating, $comment);
        $ins->execute();
        $ins->close();
        flash('success', 'Thank you. Your product feedback has been submitted.');
        redirect('order_details.php?id=' . $id);
    }

    flash('danger', 'Please complete the feedback form or choose Archive Without Review.');
    redirect('order_received.php?id=' . $id);
}

$items = $conn->prepare("SELECT oi.product_id, COALESCE(oi.product_name_snapshot,p.name) name FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");
$items->bind_param('i', $id);
$items->execute();
$products = $items->get_result();

require_once 'includes/header.php';
?>
<div class="container py-4" style="max-width:760px">
  <a href="order_details.php?id=<?php echo $id; ?>" class="btn btn-outline-dark btn-sm mb-3">← Back to Order</a>

  <div class="card p-4 shadow-sm">
    <h3 class="h5 fw-bold">Order Received / Product Review</h3>
    <p class="text-muted small mb-4">You may submit a review, or archive this order if you do not want to add feedback.</p>

    <form method="post" class="mb-3">
      <?php echo csrf_input(); ?>
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <input type="hidden" name="action" value="review">

      <label class="form-label">Product</label>
      <select name="product_id" class="form-select mb-3" required>
        <?php while($p = $products->fetch_assoc()): ?>
          <option value="<?php echo (int)$p['product_id']; ?>"><?php echo e($p['name']); ?></option>
        <?php endwhile; ?>
      </select>

      <label class="form-label">Rating</label>
      <select name="rating" class="form-select mb-3">
        <option>5</option><option>4</option><option>3</option><option>2</option><option>1</option>
      </select>

      <label class="form-label">Feedback</label>
      <textarea name="comment" class="form-control mb-3" rows="4" required placeholder="Write your product review or feedback"></textarea>

      <button class="btn btn-warning">Submit Review</button>
    </form>

    <form method="post" onsubmit="return confirm('Archive this order without adding a review?');">
      <?php echo csrf_input(); ?>
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <input type="hidden" name="action" value="archive">
      <button class="btn btn-outline-secondary">Archive Without Review</button>
    </form>
  </div>
</div>
<?php $items->close(); require_once 'includes/footer.php'; ?>

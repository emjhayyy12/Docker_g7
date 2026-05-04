<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { flash('danger','Order not found.'); redirect('my_orders.php'); }

$itemStmt = $conn->prepare("SELECT oi.*, COALESCE(oi.product_name_snapshot,p.name) AS name, COALESCE(p.image_url,'uploads/default.png') AS image_url FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");
$itemStmt->bind_param('i', $id); $itemStmt->execute(); $items_data = $itemStmt->get_result();
$item_subtotal = 0; $items_array = [];
while($row = $items_data->fetch_assoc()){ $item_subtotal += ((float)$row['unit_price'] * (int)$row['quantity']); $items_array[]=$row; }
$itemStmt->close();

$status = strtolower($order['status']);
$is_cancelled = ($status === 'cancelled');
$is_delivered = (strpos($status,'delivered') !== false || strpos($status,'completed') !== false);
$current_step = 1;
if (strpos($status, 'preparing') !== false) $current_step = 2;
if (strpos($status, 'shipped') !== false) $current_step = 3;
if (strpos($status, 'out for delivery') !== false) $current_step = 4;
if ($is_delivered) $current_step = 5;
$steps = [
 ['Order Placed','Order has been created',1],
 ['Seller is Preparing','Seller is preparing to ship your order',2],
 ['Shipped','Your order has been received by sorting center',3],
 ['Shipped','Your order has been received by delivery hub',3],
 ['Out for Delivery','Your order is out for delivery',4],
 ['Delivered','Your order has been delivered',5],
];
$progress_steps = [
 ['Order Placed',1],
 ['Seller is Preparing',2],
 ['Shipped',3],
 ['Out for Delivery',4],
 ['Delivered',5],
];
$display_method = $order['payment_method'];
if($order['payment_method'] === 'Online Payment') $display_method = !empty($order['online_option']) ? $order['online_option'] : 'Online Payment';
$transaction_number = "GTX-" . strtoupper(substr(md5($order['id'] . "SALT_KEY"), 0, 10));
$receipt_visible = isset($_GET['receipt']) && $is_delivered;
$delivery_fee = (float)($order['delivery_fee'] ?: 49);
$protection_fee = (float)($order['protection_fee'] ?: 0);
$online_fee = (float)($order['online_fee'] ?: 0);
require_once 'includes/header.php';
?>
<div class="container py-4">
  <div class="mb-3 no-print d-flex flex-wrap gap-2 justify-content-between align-items-center" style="max-width:980px;margin:auto;">
    <a href="my_orders.php" class="btn btn-outline-dark btn-sm">← Back to My Orders</a>
    <div class="d-flex gap-2 flex-wrap">
      <?php if(order_can_be_cancelled($order['status'])): ?><a class="btn btn-danger btn-sm" href="cancel_order.php?id=<?php echo $id; ?>">Cancel</a><?php endif; ?>
      <a class="btn btn-warning btn-sm" href="order_chat.php?order_id=<?php echo $id; ?>">Message Admin</a>
      <?php if($is_delivered): ?>
        <button class="btn btn-dark btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print Receipt</button>
      <?php else: ?>
        <button class="btn btn-secondary btn-sm" disabled>Receipt available after delivery</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm p-4 mb-4 no-print" style="max-width:980px;margin:auto;border-radius:12px;">
    <h6 class="text-uppercase fw-bold mb-4 text-muted small">Order Status</h6>
    <?php if($is_cancelled): ?>
      <div class="alert alert-danger"><strong>Order Cancelled</strong><?php if(!empty($order['cancellation_reason'])): ?><br>Reason: <?php echo e($order['cancellation_reason']); ?><?php endif; ?></div>
    <?php else: ?>
      <div class="track">
        <?php foreach($progress_steps as $progress_step): ?>
        <div class="step <?php echo ($current_step >= $progress_step[1]) ? 'active' : ''; ?>"><span class="icon"></span><span class="text"><?php echo e($progress_step[0]); ?></span></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card p-4 mb-4 no-print" style="max-width:980px;margin:auto;border-radius:12px;">
    <div class="row g-4">
      <div class="col-md-5"><h6 class="fw-bold">Package / Order Information</h6><div class="small text-muted">Tracking Number</div><div class="fw-semibold"><?php echo e($order['tracking_number'] ?: $order['order_code']); ?></div><div class="small text-muted mt-2">Courier</div><div><?php echo e($order['courier_name'] ?: 'GT Lights Delivery'); ?></div></div>
      <div class="col-md-7"><h6 class="fw-bold">Recipient Details</h6><div class="fw-semibold"><?php echo e($order['full_name'] ?: 'Customer'); ?></div><div><?php echo e($order['contact_number'] ?: ''); ?></div><div class="text-muted"><?php echo e($order['shipping_address']); ?></div></div>
    </div>
  </div>

  <div id="trackingDetails" class="card p-4 mb-4 no-print" style="max-width:980px;margin:auto;border-radius:12px;">
    <h6 class="fw-bold text-success mb-3"><?php echo $is_delivered ? 'Delivered' : 'Tracking Details'; ?></h6>
    <div class="vertical-timeline">
      <?php foreach(array_reverse($steps) as $st): if($current_step < $st[2]) continue; $idx = $st[2]-1; ?>
      <div class="vt-item"><div class="vt-time"><?php echo date('d M Y H:i:s', strtotime($order['created_at'].' +'.($idx*2).' hours')); ?></div><div class="vt-dot"></div><div class="vt-desc"><strong><?php echo e($st[0]); ?></strong><br><?php echo e($st[1]); ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card p-4 mb-4 no-print" style="max-width:980px;margin:auto;border-radius:12px;">
    <h6 class="fw-bold mb-3">Ordered Products</h6>
    <?php foreach($items_array as $item): ?><div class="d-flex align-items-center gap-3 border-bottom py-2"><img src="<?php echo e($item['image_url']); ?>" onerror="this.src='uploads/default.png'" style="width:58px;height:58px;object-fit:cover;border-radius:8px"><div class="flex-grow-1"><strong><?php echo e($item['name']); ?></strong><div class="small text-muted">Qty: <?php echo (int)$item['quantity']; ?> × PHP <?php echo number_format((float)$item['unit_price'],2); ?></div></div><div class="fw-bold">PHP <?php echo number_format((float)$item['unit_price']*(int)$item['quantity'],2); ?></div></div><?php endforeach; ?>
    <div class="text-end mt-3"><strong>Total: PHP <?php echo number_format((float)$order['total_amount'],2); ?></strong></div>
  </div>

  <div class="card p-5 receipt-print-area shadow-sm <?php echo $receipt_visible ? '' : 'receipt-screen-hidden'; ?>" style="max-width:980px;margin:auto;border:1px solid #eee;">
    <div class="receipt-header-line border-bottom pb-4 mb-4"><div class="row align-items-center"><div class="col-2"><img src="assets/images/gt-logo.png" alt="Logo" style="max-width:100px;max-height:80px;"></div><div class="col-7"><h3 class="fw-bold mb-1">GT CORPORATION</h3><div class="small">Alcaraz St, Quezon City, 1114 Metro Manila</div><div class="small">GT Lights Products | Contact: (02) 8123-4567</div></div><div class="col-3 text-end"><h4 class="fw-bold mb-0">OFFICIAL RECEIPT</h4><div class="small text-muted"><strong>Ref No:</strong> <?php echo strtoupper(substr(md5($order['id']),0,8)); ?></div><div class="small text-muted"><strong>Date:</strong> <?php echo date('M d, Y', strtotime($order['created_at'])); ?></div></div></div></div>
    <div class="row mb-5"><div class="col-7"><div class="mb-2 text-muted text-uppercase small fw-bold">Billed To:</div><div class="fw-bold fs-5"><?php echo e($order['full_name'] ?? 'Customer'); ?></div><div><?php echo e($order['contact_number'] ?? ''); ?></div><div class="small text-muted"><?php echo e($order['shipping_address']); ?></div></div><div class="col-5 text-end"><div class="mb-2 text-muted text-uppercase small fw-bold">Order Summary:</div><div><strong>Order ID:</strong> #<?php echo $id; ?></div><div><strong>Payment:</strong> <?php echo e($display_method); ?></div><div><strong>Status:</strong> <span class="badge bg-dark"><?php echo e(strtoupper($order['status'])); ?></span></div></div></div>
    <table class="table table-bordered receipt-table mb-4"><thead class="table-dark"><tr><th>Product Description</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Amount</th></tr></thead><tbody><?php foreach($items_array as $item): ?><tr><td><div class="d-flex align-items-center gap-2"><img src="<?php echo e($item['image_url']); ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px"><span><?php echo e($item['name']); ?></span></div></td><td class="text-center"><?php echo (int)$item['quantity']; ?></td><td class="text-end">PHP <?php echo number_format((float)$item['unit_price'],2); ?></td><td class="text-end">PHP <?php echo number_format((float)$item['unit_price']*(int)$item['quantity'],2); ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="row mt-4"><div class="col-7"><div class="p-3 border rounded bg-light" style="border-style:dashed!important"><h6 class="fw-bold border-bottom pb-2 mb-3">Reference Information</h6><div class="small"><strong>Payment Type:</strong> <?php echo $order['payment_method']==='COD'?'Cash Collection':'Online - '.e($display_method); ?></div><div class="small"><strong>Transaction No:</strong> <?php echo $transaction_number; ?></div><div class="small text-muted">* This serves as your official electronic proof of purchase.</div></div></div><div class="col-5"><table class="table table-sm table-borderless"><tr><td class="text-muted">Subtotal</td><td class="text-end">PHP <?php echo number_format($item_subtotal,2); ?></td></tr><tr><td class="text-muted">Delivery Fee</td><td class="text-end">PHP <?php echo number_format($delivery_fee,2); ?></td></tr><?php if($protection_fee>0): ?><tr><td class="text-muted">Product Protection</td><td class="text-end">PHP <?php echo number_format($protection_fee,2); ?></td></tr><?php endif; ?><?php if($online_fee>0): ?><tr><td class="text-muted">Online Processing Fee</td><td class="text-end">PHP <?php echo number_format($online_fee,2); ?></td></tr><?php endif; ?><tr class="border-top"><td class="fw-bold fs-4 pt-3">Total Amount</td><td class="text-end fw-bold fs-4 pt-3">PHP <?php echo number_format((float)$order['total_amount'],2); ?></td></tr></table></div></div>
  </div>
</div>
<style>
.track{position:relative;background:#eee;height:4px;display:flex;justify-content:space-between;margin:25px 0 40px}.track .step{flex:1;text-align:center;position:relative;margin-top:-12px}.track .step .icon{display:inline-block;width:28px;height:28px;background:#eee;border-radius:50%;border:5px solid #fff;z-index:2;position:relative}.track .step.active .icon{background:#000;box-shadow:0 0 0 2px #000}.track .step .text{display:block;font-size:.65rem;font-weight:700;color:#bbb;margin-top:12px;text-transform:uppercase}.track .step.active .text{color:#000}.track .step:not(:last-child):after{content:'';position:absolute;top:13px;left:50%;width:100%;height:4px;background:#eee;z-index:1}.track .step.active:not(:last-child):after{background:#000}.vertical-timeline{border-left:2px solid #ddd;margin-left:150px}.vt-item{display:grid;grid-template-columns:140px 24px 1fr;gap:10px;margin-left:-150px;margin-bottom:22px}.vt-time{font-size:.82rem;color:#6c757d;text-align:right}.vt-dot{width:14px;height:14px;background:#28a745;border-radius:50%;margin-top:3px}.vt-desc{font-size:.94rem}.receipt-screen-hidden{display:none}.receipt-table th{font-size:.85rem}.receipt-table td{font-size:.95rem}@media print{.no-print,.receipt-screen-hidden{display:none!important}body{background:white}.container{width:100%;max-width:100%;padding:0;margin:0}.receipt-print-area{display:block!important;border:none!important;box-shadow:none!important;padding:0!important;margin:0!important}}
</style>
<?php require_once 'includes/footer.php'; ?>

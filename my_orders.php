<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='confirm_delivery') {
    require_csrf();
    $id=(int)($_POST['id']??0);
    $s=$conn->prepare("UPDATE orders SET status='Delivered' WHERE id=? AND user_id=?");
    $s->bind_param('ii',$id,$_SESSION['user_id']);
    $s->execute();
    $s->close();
    flash('success','Delivery confirmed.');
    redirect('my_orders.php');
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='archive_order') {
    require_csrf();
    $id=(int)($_POST['id']??0);
    $s=$conn->prepare("UPDATE orders SET archived_by_user=1, archived_at=NOW() WHERE id=? AND user_id=? AND LOWER(status)='delivered'");
    $s->bind_param('ii',$id,$_SESSION['user_id']);
    $s->execute();
    $s->close();
    flash('success','Order moved to Archived section.');
    redirect('my_orders.php?view=archived');
}

$m=(int)($_GET['month']??0);
$y=(int)($_GET['year']??0);
$view = ($_GET['view'] ?? 'active') === 'archived' ? 'archived' : 'active';
$currentYear=(int)date('Y')+5;
$sql="SELECT * FROM orders WHERE user_id=?";
if($view==='archived'){ $sql.=" AND archived_by_user=1"; } else { $sql.=" AND archived_by_user=0"; }
$params=[$_SESSION['user_id']];
$types='i';
if($m>=1 && $m<=12){ $sql.=" AND MONTH(created_at)=?"; $params[]=$m; $types.='i'; }
if($y>=2010 && $y<=$currentYear){ $sql.=" AND YEAR(created_at)=?"; $params[]=$y; $types.='i'; }
$sql.=" ORDER BY created_at DESC";
$stmt=$conn->prepare($sql);
$stmt->bind_param($types,...$params);
$stmt->execute();
$orders=$stmt->get_result();
$months=[1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
function order_preview_images($conn, $orderId) {
    $q = $conn->prepare("SELECT COALESCE(p.image_url, 'uploads/default.png') image_url, COALESCE(oi.product_name_snapshot, p.name) name FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? LIMIT 3");
    $q->bind_param('i', $orderId);
    $q->execute();
    return $q->get_result();
}
require_once 'includes/header.php';
?>
<div class="mb-4"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">My Orders</h2><div class="btn-group"><a class="btn btn-sm <?php echo $view==='active'?'btn-dark':'btn-outline-dark'; ?>" href="my_orders.php">Active Orders</a><a class="btn btn-sm <?php echo $view==='archived'?'btn-dark':'btn-outline-dark'; ?>" href="my_orders.php?view=archived">All Orders</a></div></div>
<div class="card p-3 mb-4">
<form method="get" class="row g-3">
  <input type="hidden" name="view" value="<?php echo e($view); ?>">
  <div class="col-md-4">
    <select name="month" class="form-select">
      <option value="">Month</option>
      <?php foreach($months as $num=>$name): ?>
        <option value="<?php echo $num; ?>" <?php echo $m===$num?'selected':''; ?>><?php echo e($name); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <select name="year" class="form-select">
      <option value="">Year</option>
      <?php for($yr=2010;$yr<=$currentYear;$yr++): ?>
        <option value="<?php echo $yr; ?>" <?php echo $y===$yr?'selected':''; ?>><?php echo $yr; ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <div class="col-md-4 d-grid"><button class="btn btn-dark">Filter History</button></div>
</form>
</div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Order Code</th><th>Product Image</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th>Address</th><th>Action</th></tr></thead>
<tbody>
<?php if($orders->num_rows): while($r=$orders->fetch_assoc()): ?>
<tr>
  <td><strong><?php echo e($r['order_code'] ?: '#'.(int)$r['id']); ?></strong></td>
  <td>
    <div class="d-flex gap-1 flex-wrap">
    <?php $imgs = order_preview_images($conn, (int)$r['id']); while($img=$imgs->fetch_assoc()): ?>
      <img src="<?php echo e($img['image_url'] ?: 'uploads/default.png'); ?>" alt="<?php echo e($img['name']); ?>" title="<?php echo e($img['name']); ?>" style="width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #ddd;">
    <?php endwhile; ?>
    </div>
  </td>
  <td><?php echo e($r['created_at']); ?></td>
  <td>PHP <?php echo number_format($r['total_amount'],2); ?></td>
  <td><span class="badge <?php echo $r['status']==='Cancelled'?'text-bg-danger':'text-bg-secondary'; ?>"><?php echo e($r['status']); ?></span><?php if($r['status']==='Cancelled' && !empty($r['cancellation_reason'])): ?><div class="small text-muted">Reason: <?php echo e($r['cancellation_reason']); ?></div><?php endif; ?></td>
  <td><?php echo e($r['payment_method']??''); ?></td>
  <td><?php echo e($r['shipping_address']); ?></td>
  <td class="order-actions-cell">
    <?php $oid=(int)$r['id']; $isDelivered = stripos($r['status'],'Delivered') !== false; ?>
    <div class="order-action-group">
      <?php if($isDelivered): ?>
        <a class="btn btn-sm btn-success action-main" href="reorder_order.php?id=<?php echo $oid; ?>">Reorder</a>
      <?php else: ?>
        <a class="btn btn-sm btn-outline-dark action-main" href="order_details.php?id=<?php echo $oid; ?>">Track Order</a>
      <?php endif; ?>
      <div class="dropdown">
        <button class="btn btn-sm btn-light border dropdown-toggle action-more" type="button" data-bs-toggle="dropdown" aria-expanded="false">More</button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="order_details.php?id=<?php echo $oid; ?>">Track Order</a></li>
          <?php if($isDelivered): ?>
            <li><a class="dropdown-item" href="order_review.php?order_id=<?php echo $oid; ?>">Order Complete / Add Review</a></li>
            <li><a class="dropdown-item" href="request_refund.php?id=<?php echo $oid; ?>">Refund Request</a></li>
            <li>
              <form method="post" class="m-0" onsubmit="return confirm('Move this order to Archived without adding a review?');">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="archive_order">
                <input type="hidden" name="id" value="<?php echo $oid; ?>">
                <button type="submit" class="dropdown-item">Archive Order</button>
              </form>
            </li>
          <?php endif; ?>
          <?php if(order_can_be_cancelled($r['status'])): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="cancel_order.php?id=<?php echo $oid; ?>">Cancel Order</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </td>
</tr>
<?php endwhile; else: ?><tr><td colspan="8" class="text-center">No orders found.</td></tr><?php endif; ?>
</tbody></table></div></div>

<style>
.order-actions-cell{min-width:190px;}
.order-action-group{display:flex;gap:6px;align-items:center;justify-content:flex-start;flex-wrap:nowrap;}
.order-action-group .btn{border-radius:8px;font-weight:600;white-space:nowrap;}
.order-action-group .action-main{min-width:108px;}
.order-action-group .action-more{min-width:62px;}
.order-action-group .dropdown-menu{border-radius:12px;padding:8px;box-shadow:0 10px 24px rgba(15,23,42,.12);}
.order-action-group .dropdown-item{border-radius:8px;font-size:.9rem;padding:7px 10px;}
@media (max-width: 768px){.order-action-group{flex-direction:column;align-items:stretch}.order-action-group .btn{width:100%;}.order-actions-cell{min-width:145px;}}
</style>

<?php $stmt->close(); require_once 'includes/footer.php'; ?>

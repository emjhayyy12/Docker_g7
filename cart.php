<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_customer();
ensure_cart();

function load_cart_items(mysqli $conn): array {
    $items=[]; $total=0;
    if(!empty($_SESSION['cart'])){
        $ids=array_map('intval',array_keys($_SESSION['cart']));
        if($ids){
            $ph=implode(',',array_fill(0,count($ids),'?'));
            $types=str_repeat('i',count($ids));
            $stmt=$conn->prepare("SELECT * FROM products WHERE status='Active' AND id IN ($ph)");
            $stmt->bind_param($types,...$ids);
            $stmt->execute();
            $res=$stmt->get_result();
            while($p=$res->fetch_assoc()){
                $q=(int)($_SESSION['cart'][$p['id']]??0);
                if($q<=0) continue;
                $price=(float)($p['discount_price']?:$p['price']);
                $sub=$q*$price;
                $items[]=['p'=>$p,'q'=>$q,'sub'=>$sub,'price'=>$price];
                $total+=$sub;
            }
            $stmt->close();
        }
    }
    return [$items,$total];
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    foreach($_POST['qty']??[] as $id=>$qty){
        $id=(int)$id;
        $qty=max(0,(int)$qty);
        if($qty===0) unset($_SESSION['cart'][$id]);
        else $_SESSION['cart'][$id]=$qty;
    }

    $action=$_POST['action']??'update';
    if($action==='checkout'){
        $selected=array_values(array_unique(array_map('intval', $_POST['selected_items']??[])));
        $selected=array_values(array_filter($selected, fn($id)=>isset($_SESSION['cart'][$id]) && (int)$_SESSION['cart'][$id]>0));
        if(!$selected){
            unset($_SESSION['checkout_items']);
            flash('warning','Please select at least one product to checkout.');
            redirect('cart.php');
        }
        $_SESSION['checkout_items']=$selected;
        redirect('checkout.php');
    }

    flash('success','Cart updated.');
    redirect('cart.php');
}

[$items,$total]=load_cart_items($conn);
require_once 'includes/header.php';
?>
<div class="mb-3"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<h2>Your Cart</h2>
<div class="card p-3">
<?php if(!$items): ?>
    <p>Your cart is empty.</p>
<?php else: ?>
<form method="post" id="cartForm">
    <?php echo csrf_input(); ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th style="width:45px;"><input type="checkbox" id="selectAll" checked></th>
                    <th>Product</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($items as $it): $p=$it['p']; $img=$p['image_url']?:'uploads/default.png'; ?>
                <tr>
                    <td><input type="checkbox" class="form-check-input item-check" name="selected_items[]" value="<?php echo (int)$p['id']; ?>" data-subtotal="<?php echo htmlspecialchars((string)$it['sub']); ?>" checked onchange="updateSelectedTotal()"></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo e($img); ?>" alt="<?php echo e($p['name']); ?>" onerror="this.src='uploads/default.png';" style="width:70px;height:70px;object-fit:cover;border-radius:12px;border:1px solid #dee2e6;">
                            <div>
                                <strong><?php echo e($p['name']); ?></strong><br>
                                <small class="text-muted">SKU: <?php echo e($p['sku']??'N/A'); ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?php echo (int)$p['stock_qty']; ?></td>
                    <td>PHP <?php echo number_format($it['price'],2); ?></td>
                    <td><input type="number" min="0" max="<?php echo (int)$p['stock_qty']; ?>" class="form-control" name="qty[<?php echo (int)$p['id']; ?>]" value="<?php echo (int)$it['q']; ?>" style="max-width:140px;"></td>
                    <td>PHP <?php echo number_format($it['sub'],2); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div>
            <strong>Selected Total: <span id="selectedTotal">PHP <?php echo number_format($total,2); ?></span></strong><br>
            <small class="text-muted">Only checked products will be included in checkout.</small>
        </div>
        <div>
            <button class="btn btn-outline-dark" name="action" value="update" type="submit">Update Cart</button>
            <button class="btn btn-warning" name="action" value="checkout" type="submit">Proceed Selected to Checkout</button>
        </div>
    </div>
</form>
<?php endif; ?>
</div>
<script>
function money(n){ return 'PHP ' + Number(n || 0).toLocaleString(undefined,{minimumFractionDigits:2, maximumFractionDigits:2}); }
function updateSelectedTotal(){
    let total = 0;
    document.querySelectorAll('.item-check:checked').forEach(cb => total += parseFloat(cb.dataset.subtotal || '0'));
    const el = document.getElementById('selectedTotal');
    if(el) el.textContent = money(total);
    const all = document.getElementById('selectAll');
    const checks = document.querySelectorAll('.item-check');
    if(all) all.checked = checks.length > 0 && Array.from(checks).every(cb => cb.checked);
}
document.getElementById('selectAll')?.addEventListener('change', function(){
    document.querySelectorAll('.item-check').forEach(cb => cb.checked = this.checked);
    updateSelectedTotal();
});
updateSelectedTotal();
</script>
<?php require_once 'includes/footer.php'; ?>

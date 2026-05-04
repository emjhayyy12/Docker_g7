<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
$id=(int)($_GET['id']??0);
$stmt=$conn->prepare("SELECT p.*,c.name category_name,COALESCE(AVG(r.rating),0) avg_rating,COUNT(r.id) review_count FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN reviews r ON r.product_id=p.id WHERE p.id=? AND p.status='Active' GROUP BY p.id LIMIT 1");
$stmt->bind_param('i',$id);$stmt->execute();$p=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$p){echo '<div class="alert alert-danger">Product not found.</div>';exit;}
$img=$p['image_url']?:'uploads/default.png'; $stock=(int)$p['stock_qty']; $price=(float)($p['discount_price']?:$p['price']);
?>
<div class="row g-3">
    <div class="col-md-5"><img src="<?php echo e($img); ?>" style="width:100%;height:300px;object-fit:cover" onerror="this.src='uploads/default.png';"></div>
    <div class="col-md-7">
        <h3><?php echo e($p['name']); ?></h3>
        <p class="text-muted"><?php echo e($p['category_name']??''); ?> · SKU: <?php echo e($p['sku']?:'N/A'); ?></p>
        <h4>PHP <?php echo number_format($price,2); ?></h4>
        <p><strong>Stock:</strong> <?php echo $stock>0?$stock.' available':'Out of stock'; ?></p>
        <p><?php echo e(mb_strimwidth($p['description'],0,250,'...')); ?></p>
        <?php if(is_admin()): ?>
            <a class="btn btn-dark" href="admin/products.php?edit=<?php echo (int)$p['id']; ?>">Manage Product</a>
            <a class="btn btn-outline-dark" href="product.php?id=<?php echo (int)$p['id']; ?>">Full Details</a>
            <div class="small text-muted mt-2">Admin mode: cart and checkout are restricted.</div>
        <?php elseif($stock>0 || (int)$p['backorder_allowed']===1): ?>
            <form method="post" action="add_to_cart.php">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                <button class="btn btn-warning"><?php echo $stock>0?'Add to Cart':'Pre-order'; ?></button>
                <a class="btn btn-outline-dark" href="product.php?id=<?php echo (int)$p['id']; ?>">Full Details</a>
            </form>
        <?php else: ?>
            <button class="btn btn-secondary" disabled>Out of Stock</button>
        <?php endif; ?>
    </div>
</div>

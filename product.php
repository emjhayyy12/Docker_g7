<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
$id=(int)($_GET['id']??0); if($id<=0){flash('danger','Invalid product.');redirect('products.php');}
$stmt=$conn->prepare("SELECT p.*,c.name category_name,COALESCE(AVG(r.rating),0) avg_rating,COUNT(r.id) review_count FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN reviews r ON r.product_id=p.id WHERE p.id=? AND p.status='Active' GROUP BY p.id LIMIT 1");
$stmt->bind_param('i',$id); $stmt->execute(); $p=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$p){flash('danger','Product not found.');redirect('products.php');}
$img=$p['image_url']?:'uploads/default.png'; $stock=(int)$p['stock_qty']; $price=(float)($p['discount_price']?:$p['price']);
$reviewsStmt=$conn->prepare("SELECT r.*,u.full_name FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC"); $reviewsStmt->bind_param('i',$id); $reviewsStmt->execute(); $reviews=$reviewsStmt->get_result();
require_once 'includes/header.php'; ?>
<div class="mb-4"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<div class="row g-4">
    <div class="col-lg-6"><img src="<?php echo e($img); ?>" style="width:100%;min-height:420px;object-fit:cover" onerror="this.src='uploads/default.png';"></div>
    <div class="col-lg-6">
        <div class="card p-4">
            <p class="text-muted"><?php echo e($p['category_name']??''); ?> · <?php echo e($p['brand']?:'GT Lights'); ?></p>
            <h1><?php echo e($p['name']); ?></h1>
            <p>SKU: <?php echo e($p['sku']?:'N/A'); ?></p>
            <h3>PHP <?php echo number_format($price,2); ?></h3>
            <p><strong>Stock:</strong> <?php echo $stock>0?'In Stock':'Out of Stock'; ?> <?php echo $stock>0?'('.$stock.' available)':''; ?></p>
            <p><strong>Estimated Delivery:</strong> <?php echo (int)$p['estimated_delivery_days']; ?> day(s)</p>
            <p><strong>Rating:</strong> ★ <?php echo number_format((float)$p['avg_rating'],1); ?> / 5</p>
            <p><?php echo nl2br(e($p['description'])); ?></p>
            <?php if(is_admin()): ?>
                <a class="btn btn-dark btn-lg" href="admin/products.php?edit=<?php echo (int)$p['id']; ?>">Manage Product</a>
                <div class="small text-muted mt-2">Admin mode: cart and checkout are restricted.</div>
            <?php elseif($stock>0 || (int)$p['backorder_allowed']===1): ?>
                <form method="post" action="add_to_cart.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                    <button class="btn btn-warning btn-lg"><?php echo $stock>0?'Add to Cart':'Pre-order'; ?></button>
                </form>
            <?php else: ?>
                <button class="btn btn-secondary btn-lg" disabled>Out of Stock</button>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="row g-4 mt-4"><div class="col-lg-5"><div class="card p-4"><h4>Leave Feedback</h4><?php if(is_logged_in()): ?><form method="post" action="submit_review.php" enctype="multipart/form-data" class="row g-3"><?php echo csrf_input(); ?><input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>"><div class="col-12"><select name="rating" class="form-select" required><option value="">Rating</option><option value="5">5 - Excellent</option><option value="4">4 - Very Good</option><option value="3">3 - Good</option><option value="2">2 - Fair</option><option value="1">1 - Poor</option></select></div><div class="col-12"><textarea name="comment" class="form-control" rows="4" maxlength="2000" required placeholder="Your experience"></textarea></div><div class="col-12"><input type="file" name="review_image" accept=".jpg,.jpeg,.png,.webp" class="form-control"></div><div class="col-12"><input type="file" name="review_video" accept=".mp4,.webm,.ogg" class="form-control"></div><div class="col-12 d-grid"><button class="btn btn-dark">Submit Review</button></div></form><?php else: ?><div class="alert alert-secondary">Please <a href="login.php">login</a> to leave a review.</div><?php endif; ?></div></div><div class="col-lg-7"><div class="card p-4"><h4>Customer Reviews</h4><?php if($reviews->num_rows): while($r=$reviews->fetch_assoc()): ?><div class="border rounded p-3 mb-3"><strong><?php echo e($r['full_name']??'Customer'); ?></strong> <span class="text-warning">★ <?php echo (int)$r['rating']; ?>/5</span><p><?php echo nl2br(e($r['comment'])); ?></p></div><?php endwhile; else: ?><p class="text-muted">No reviews yet.</p><?php endif; ?></div></div></div>
<?php $reviewsStmt->close(); require_once 'includes/footer.php'; ?>

<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

$products = $conn->query("
    SELECT p.*, c.name AS category_name,
           COALESCE(AVG(r.rating),0) AS avg_rating,
           COUNT(r.id) AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE p.status = 'Active'
    GROUP BY p.id
    ORDER BY p.name ASC
");
?>

<div class="hero mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <h1 class="display-6 fw-bold">Automotive parts and appointment booking in one website</h1>
            <p class="lead mb-4">Browse all GT Lights products, place orders, track deliveries, and book appointments in one reliable system.</p>
            <a href="appointments.php" class="btn btn-outline-light btn-lg">Book Appointment</a>
        </div>
    </div>
</div>

<h2 class="h4 fw-bold mb-3">All Products</h2>

<div class="row g-4">
<?php if ($products && $products->num_rows > 0): ?>
    <?php while ($row = $products->fetch_assoc()): ?>
        <?php
            $image = $row['image_url'] ?: 'uploads/default.png';
            $stock = (int)$row['stock_qty'];
            $reorder = (int)$row['reorder_point'];
            if (function_exists('stock_label')) {
                [$stockLabel, $badge] = stock_label($stock, $reorder);
            } else {
                $stockLabel = $stock <= 0 ? 'Out of Stock' : (($reorder > 0 && $stock <= $reorder) ? 'Low Stock' : 'In Stock');
                $badge = $stock <= 0 ? 'text-bg-danger' : (($reorder > 0 && $stock <= $reorder) ? 'text-bg-warning' : 'text-bg-success');
            }
        ?>
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm product-card" data-product-id="<?php echo (int)$row['id']; ?>" style="cursor:pointer;">
                <img class="product-img" src="<?php echo e($image); ?>" alt="<?php echo e($row['name']); ?>" onerror="this.src='uploads/default.png';">
                <div class="card-body text-center">
                    <h5><?php echo e($row['name']); ?></h5>
                    <div class="small text-muted mb-2">★ <?php echo number_format((float)$row['avg_rating'],1); ?> / 5 · <?php echo (int)$row['review_count']; ?> reviews</div>
                    <span class="badge <?php echo $badge; ?>"><?php echo $stockLabel; ?></span>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="col-12"><div class="alert alert-secondary">No products available.</div></div>
<?php endif; ?>
</div>

<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content"><div class="modal-body" id="productModalBody">Loading...</div></div>
    </div>
</div>

<script>
document.querySelectorAll('.product-card').forEach(function(card){
    card.addEventListener('click', function(){
        fetch('product_popup.php?id=' + encodeURIComponent(card.dataset.productId))
            .then(function(r){ return r.text(); })
            .then(function(html){
                document.getElementById('productModalBody').innerHTML = html;
                new bootstrap.Modal(document.getElementById('productModal')).show();
            });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>

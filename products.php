<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
$search=trim($_GET['search']??''); $category_id=(int)($_GET['category_id']??0); $stock_filter=$_GET['stock_filter']??'';
$categories=get_categories($conn);
$sql="SELECT p.*,c.name AS category_name,COALESCE(AVG(r.rating),0) avg_rating,COUNT(r.id) review_count FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN reviews r ON r.product_id=p.id WHERE p.status='Active'";
$params=[]; $types='';
if($search!==''){ $sql.=" AND (p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ?)"; $like="%$search%"; $params=[$like,$like,$like]; $types='sss'; }
if($category_id>0){ $sql.=" AND p.category_id=?"; $params[]=$category_id; $types.='i';}
if($stock_filter==='in_stock') $sql.=" AND p.stock_qty>p.reorder_point";
elseif($stock_filter==='low_stock') $sql.=" AND p.stock_qty>0 AND p.stock_qty<=p.reorder_point";
elseif($stock_filter==='out_of_stock') $sql.=" AND p.stock_qty<=0";
$sql.=" GROUP BY p.id ORDER BY p.name ASC";
$stmt=$conn->prepare($sql); if($params) $stmt->bind_param($types,...$params); $stmt->execute(); $products=$stmt->get_result();
require_once 'includes/header.php'; ?>
<div class="mb-3"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<h2 class="h3 fw-bold mb-3">All Products</h2>
<div class="card p-3 mb-4"><form method="get" class="row g-3">
 <div class="col-md-4"><input name="search" class="form-control" placeholder="Search product, SKU, brand" value="<?php echo e($search); ?>"></div>
 <div class="col-md-3"><select name="category_id" class="form-select"><option value="0">All Categories</option><?php foreach($categories as $c): ?><option value="<?php echo (int)$c['id']; ?>" <?php echo $category_id===(int)$c['id']?'selected':''; ?>><?php echo e($c['name']); ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><select name="stock_filter" class="form-select"><option value="">All Stock Status</option><option value="in_stock" <?php echo $stock_filter==='in_stock'?'selected':''; ?>>In Stock</option><option value="low_stock" <?php echo $stock_filter==='low_stock'?'selected':''; ?>>Low Stock</option><option value="out_of_stock" <?php echo $stock_filter==='out_of_stock'?'selected':''; ?>>Out of Stock</option></select></div>
 <div class="col-md-2 d-grid"><button class="btn btn-dark">Filter</button></div>
</form></div>
<div class="row g-4">
<?php if($products->num_rows): while($row=$products->fetch_assoc()): $img=$row['image_url']?:'uploads/default.png'; $stock=(int)$row['stock_qty']; $reorder=(int)$row['reorder_point']; [$label,$badge]=stock_label($stock,$reorder); ?>
 <div class="col-md-6 col-lg-3"><div class="card h-100 border-0 shadow-sm product-card" data-product-id="<?php echo (int)$row['id']; ?>" style="cursor:pointer">
  <img class="product-img" src="<?php echo e($img); ?>" alt="<?php echo e($row['name']); ?>" onerror="this.src='uploads/default.png';">
  <div class="card-body text-center"><h5><?php echo e($row['name']); ?></h5><div class="small text-muted mb-2">★ <?php echo number_format((float)$row['avg_rating'],1); ?> / 5 · <?php echo (int)$row['review_count']; ?> reviews</div><span class="badge <?php echo $badge; ?>"><?php echo $label; ?></span></div>
 </div></div>
<?php endwhile; else: ?><div class="col-12"><div class="alert alert-secondary">No products found.</div></div><?php endif; ?>
</div>
<div class="modal fade" id="productModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-body" id="productModalBody">Loading...</div></div></div></div>
<script>
document.querySelectorAll('.product-card').forEach(c=>c.addEventListener('click',()=>fetch('product_popup.php?id='+c.dataset.productId).then(r=>r.text()).then(h=>{document.getElementById('productModalBody').innerHTML=h; new bootstrap.Modal(document.getElementById('productModal')).show();})));
</script>
<?php require_once 'includes/footer.php'; ?>
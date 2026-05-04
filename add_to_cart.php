<?php
require_once 'config/database.php'; require_once 'includes/functions.php'; 
require_customer();
ensure_cart();

if($_SERVER['REQUEST_METHOD']!=='POST'){flash('danger','Invalid request method.');
redirect('products.php');}

require_csrf(); $id=(int)($_POST['id']??0);
if($id>0){$stmt=$conn->prepare
("SELECT id,stock_qty,backorder_allowed,status FROM products WHERE id=? LIMIT 1");
$stmt->bind_param('i',$id);$stmt->execute();
$p=$stmt->get_result()->fetch_assoc();
$stmt->close(); 

if($p&&$p['status']==='Active'&&((int)$p['stock_qty']>0||
(int)$p['backorder_allowed']===1)){ $cur=$_SESSION['cart'][$id]??0; 

if((int)$p['stock_qty']<=0&&(int)$p['backorder_allowed']===1){$_SESSION['cart'][$id]=$cur+1; 
flash('success','Product added as pre-order.');} elseif($cur<(int)$p['stock_qty']){$_SESSION['cart'][$id]=$cur+1; flash('success','Product added to cart.');} else flash('warning','Cannot add more than available stock.'); } else flash('danger','Product unavailable or out of stock.');} else flash('danger','Invalid product.');
redirect('products.php');
?>
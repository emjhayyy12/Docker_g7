<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_customer();
ensure_cart();

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
    flash('danger', 'Invalid order selected for reorder.');
    redirect('my_orders.php');
}

// Confirm the order belongs to the logged-in user.
$orderStmt = $conn->prepare("SELECT id, order_code FROM orders WHERE id=? AND user_id=? LIMIT 1");
$orderStmt->bind_param('ii', $order_id, $_SESSION['user_id']);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();
$orderStmt->close();

if (!$order) {
    flash('danger', 'Order not found or you are not allowed to reorder it.');
    redirect('my_orders.php');
}

$itemStmt = $conn->prepare(
    "SELECT oi.product_id, oi.quantity, COALESCE(p.name, oi.product_name_snapshot) AS product_name, p.status, p.stock_qty, p.backorder_allowed
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id=?"
);
$itemStmt->bind_param('i', $order_id);
$itemStmt->execute();
$items = $itemStmt->get_result();

$added = 0;
$skipped = [];
$checkout_items = [];

while ($item = $items->fetch_assoc()) {
    $pid = (int)$item['product_id'];
    $qty = max(1, (int)$item['quantity']);
    $name = $item['product_name'] ?: ('Product #' . $pid);
    $active = ($item['status'] === 'Active');
    $stock = (int)($item['stock_qty'] ?? 0);
    $backorder = (int)($item['backorder_allowed'] ?? 0) === 1;

    if (!$active) {
        $skipped[] = $name . ' is no longer available.';
        continue;
    }

    if (!$backorder && $stock <= 0) {
        $skipped[] = $name . ' is out of stock.';
        continue;
    }

    if (!$backorder) {
        $existing = (int)($_SESSION['cart'][$pid] ?? 0);
        $qty = min($qty, max(0, $stock - $existing));
        if ($qty <= 0) {
            $skipped[] = $name . ' already reached available stock in your cart.';
            continue;
        }
    }

    $_SESSION['cart'][$pid] = (int)($_SESSION['cart'][$pid] ?? 0) + $qty;
    $checkout_items[] = $pid;
    $added++;
}
$itemStmt->close();

if ($added <= 0) {
    flash('warning', 'Unable to reorder. ' . ($skipped ? implode(' ', $skipped) : 'No products were found in this order.'));
    redirect('my_orders.php');
}

$_SESSION['checkout_items'] = array_values(array_unique($checkout_items));
$message = 'Same order items were added and prepared for checkout.';
if ($skipped) {
    $message .= ' Some items were skipped: ' . implode(' ', $skipped);
}
flash('success', $message);
redirect('checkout.php');

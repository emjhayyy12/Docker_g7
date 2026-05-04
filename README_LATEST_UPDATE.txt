LATEST UPDATE APPLIED

1. Homepage:
- Removed the Open Product Catalog button.
- All products are displayed directly on the homepage.

2. Inventory Management:
- Added delivered-order filtering by month and year.
- Shows only Delivered orders.
- Shows total delivered sales amount.
- Shows delivered order details and ordered items.

3. Order Management:
- Removed Month and Year filters.
- Kept date-only filter and order status update.

4. Official Receipt / Print Page:
- Redesigned order_details.php using official receipt format.
- Added GT Corporation logo.
- Added branch address: Alcaraz St, Quezon City, 1114 Metro Manila.
- Added customer details, shipping address, order number, date, payment method, ordered items, quantity, unit price, total amount, and overall total.
- Added delivered order mark.

ERROR FIX UPDATE:
- Fixed checkout.php unknown column error by adding the missing user address columns.
- config/database.php now auto-adds missing users/orders columns for older imported databases.
- database.sql was updated so new imports already include house_no, street_barangay, city, province, and zip_code.

LATEST NOTIFICATION + ORDER IMAGE UPDATE:
- Notifications are now clickable and redirect to conversations/orders/appointments.
- Message notifications route admin/user directly to the correct order conversation.
- My Orders page now shows purchased product image thumbnails.
- Updated database.sql and migration file included.

ADMIN ROLE RESTRICTION UPDATE
- Admin cart and checkout access disabled.
- Admin cart icon hidden from navbar.
- Admin product pages show Manage Product instead of Add to Cart.
- Direct admin access to cart.php, checkout.php, and add_to_cart.php is blocked and redirected to admin dashboard.
- Customer account cart, checkout, order images, clickable notifications, appointment payments, and messaging features remain included.

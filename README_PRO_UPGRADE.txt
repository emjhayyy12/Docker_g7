GT LIGHTS PRO UPGRADE

Main improvements added:
1. Complete database.sql with all required tables and relationships.
2. Secure login authentication with password hashing, CSRF token checks, account active/verified checks, and failed-login attempt limit.
3. Professional order code format: GTZNA22-YYMMDD-XXXXXX.
4. Orders now save customer name, address, payment, subtotal, delivery fee, protection fee, online fee, total amount, product quantity, unit price, line total, and product snapshots.
5. Admin order page now shows who ordered, order code, product ordered, SKU, quantity, unit price, line total, payment, total, and status update.
6. Admin dashboard now shows total products, orders, appointments, total sales, in-stock count, low-stock count, out-of-stock count, stock monitoring, and recent orders.
7. Notifications added for new orders and order status updates.
8. Auto database column repair remains in config/database.php for older imported databases.

Default accounts:
Admin: admin@gtlights.com
User: user@gtlights.com
Password for both: password123

Setup:
1. Create/import database using database.sql in phpMyAdmin.
2. Put the GTLIGHTS.G7 folder inside htdocs.
3. Open http://localhost/GTLIGHTS.G7/

LATEST CART CHECKOUT UPDATE:
- Cart now has selectable product checkboxes.
- Users can checkout only selected products instead of automatically checking out all cart items.
- Product images now show in cart, checkout order summary, and order details/receipt.
- Checkout removes only the selected purchased items from the cart after successful order.

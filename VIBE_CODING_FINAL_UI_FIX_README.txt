VIBE CODING FINAL UI FIX

Updated interface rules:
1. My Orders page action buttons now show only Track Order, Cancel Order, and Refund.
2. Cancel Order appears only when the order is still cancellable.
3. Refund appears only when the order status is Delivered or Completed.
4. Track Order / Order Details page action buttons now show only Print Receipt and Message Admin.
5. Print Receipt appears only when the order is Delivered or Completed.
6. Tracking details are vertical, newest to oldest, and show only timestamp + description.
7. Tracking descriptions no longer show separate titles like Order Placed, Shipped, or Delivered.
8. Refund request page was added for users.
9. Appointment timeslot logic now allows maximum 2 persons per date/time slot.
10. Database.sql and MIGRATION_VIBE_CODING_FINAL_UI_FIX.sql were updated for reschedule_requests and refund support.

For a fresh database, import database.sql.
For an existing database, run MIGRATION_VIBE_CODING_FINAL_UI_FIX.sql in phpMyAdmin.

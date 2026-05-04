-- Run this only if you already imported an older GT Lights database.
-- It adds the new notification link field used to redirect users/admins to the correct page.
ALTER TABLE notifications
ADD COLUMN IF NOT EXISTS link_url VARCHAR(255) NULL AFTER type;

-- Run this only if you are updating an existing/old GT Lights database.
ALTER TABLE orders
ADD COLUMN IF NOT EXISTS cancellation_reason TEXT NULL AFTER status,
ADD COLUMN IF NOT EXISTS cancellation_requested_at DATETIME NULL AFTER cancellation_reason,
ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL AFTER cancellation_requested_at,
ADD COLUMN IF NOT EXISTS cancelled_by ENUM('user','admin') NULL AFTER cancelled_at,
ADD COLUMN IF NOT EXISTS cancellation_status ENUM('None','Requested','Approved') NOT NULL DEFAULT 'None' AFTER cancelled_by,
ADD COLUMN IF NOT EXISTS refund_status VARCHAR(30) NOT NULL DEFAULT 'None' AFTER cancellation_status;

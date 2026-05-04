-- Adds user-side order archiving for delivered orders that users do not want to review.
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS archived_by_user TINYINT(1) NOT NULL DEFAULT 0 AFTER refund_status,
  ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL AFTER archived_by_user;

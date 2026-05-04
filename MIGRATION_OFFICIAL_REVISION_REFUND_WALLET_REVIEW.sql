-- OFFICIAL REVISION: Refund E-Wallet + Order Complete Reviews
-- Run this on the existing GT Lights database if you are updating an old installation.
-- This migration does not delete or reset products, orders, or users.

ALTER TABLE reviews
  ADD COLUMN IF NOT EXISTS order_id INT NULL AFTER id;

ALTER TABLE refunds
  ADD COLUMN IF NOT EXISTS refunded_to_wallet_at DATETIME NULL AFTER processed_at,
  ADD COLUMN IF NOT EXISTS wallet_transaction_id INT NULL AFTER refunded_to_wallet_at;

CREATE TABLE IF NOT EXISTS user_wallets(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL UNIQUE,
 balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wallet_transactions(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 refund_id INT NULL,
 order_id INT NULL,
 type ENUM('credit','debit') NOT NULL DEFAULT 'credit',
 amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
 description VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(user_id), INDEX(refund_id), INDEX(order_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

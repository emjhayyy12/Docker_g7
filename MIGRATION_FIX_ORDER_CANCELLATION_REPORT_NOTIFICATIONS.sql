ALTER TABLE orders
ADD COLUMN IF NOT EXISTS cancellation_reason TEXT NULL,
ADD COLUMN IF NOT EXISTS cancellation_requested_at DATETIME NULL,
ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL,
ADD COLUMN IF NOT EXISTS cancelled_by ENUM('user','admin') NULL,
ADD COLUMN IF NOT EXISTS cancellation_status ENUM('None','Requested','Approved') NOT NULL DEFAULT 'None';

CREATE TABLE IF NOT EXISTS order_cancellation_logs(
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 user_id INT NOT NULL,
 cancelled_by ENUM('user','admin') NOT NULL DEFAULT 'user',
 reason TEXT NOT NULL,
 old_status VARCHAR(80) NULL,
 new_status VARCHAR(80) NOT NULL DEFAULT 'Cancelled',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(order_id), INDEX(user_id),
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
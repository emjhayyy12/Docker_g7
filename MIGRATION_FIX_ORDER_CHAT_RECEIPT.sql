CREATE TABLE IF NOT EXISTS order_messages(
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 sender_id INT NOT NULL,
 sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
 message TEXT NOT NULL,
 attachment_path VARCHAR(255) NULL,
 attachment_type VARCHAR(80) NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(order_id), INDEX(sender_id), INDEX(is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

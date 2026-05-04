USE gtlights_g7_db;
ALTER TABLE users MODIFY role ENUM('user','staff','admin') NOT NULL DEFAULT 'user';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS refund_status VARCHAR(30) NOT NULL DEFAULT 'None' AFTER cancellation_status;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS tracking_number VARCHAR(80) NULL AFTER payment_reference;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS courier_name VARCHAR(100) NULL AFTER tracking_number;
ALTER TABLE order_messages ADD COLUMN IF NOT EXISTS read_at DATETIME NULL AFTER is_read;
CREATE TABLE IF NOT EXISTS system_logs(id INT AUTO_INCREMENT PRIMARY KEY, level VARCHAR(30) NOT NULL DEFAULT 'info', message TEXT NOT NULL, context TEXT NULL, ip_address VARCHAR(45) NULL, user_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(level), INDEX(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS audit_logs(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, role VARCHAR(30) NOT NULL DEFAULT 'guest', action VARCHAR(120) NOT NULL, target_type VARCHAR(80) NULL, target_id INT NULL, details TEXT NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), INDEX(action), INDEX(target_type)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS refunds(id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, user_id INT NOT NULL, amount DECIMAL(10,2) NOT NULL DEFAULT 0, reason TEXT NULL, status ENUM('Pending','Approved','Rejected','Refunded') NOT NULL DEFAULT 'Pending', processed_by INT NULL, processed_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(order_id), INDEX(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS delivery_tracking(id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, tracking_number VARCHAR(80) NULL, courier VARCHAR(100) NULL, current_location VARCHAR(180) NULL, delivery_status VARCHAR(80) NOT NULL DEFAULT 'Preparing', remarks TEXT NULL, updated_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP, INDEX(order_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS role_permissions(id INT AUTO_INCREMENT PRIMARY KEY, role VARCHAR(30) NOT NULL, permission VARCHAR(100) NOT NULL, UNIQUE KEY role_permission(role,permission)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO role_permissions(role, permission) VALUES
('admin','manage_products'),('admin','manage_orders'),('admin','manage_users'),('admin','view_reports'),('admin','process_refunds'),('admin','view_audit_logs'),
('staff','manage_orders'),('staff','view_reports'),('staff','reply_messages'),
('user','place_orders'),('user','book_appointments'),('user','send_messages');

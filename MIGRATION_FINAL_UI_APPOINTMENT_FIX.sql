USE gtlights_g7_db;
ALTER TABLE appointments DROP INDEX IF EXISTS unique_open_slot;
CREATE TABLE IF NOT EXISTS reschedule_requests(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 user_name VARCHAR(150) NULL,
 order_id INT NULL,
 appointment_id INT NULL,
 original_schedule VARCHAR(120) NOT NULL,
 requested_schedule VARCHAR(120) NOT NULL,
 reason TEXT NOT NULL,
 status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
 admin_remarks TEXT NULL,
 date_requested TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 INDEX(user_id), INDEX(order_id), INDEX(appointment_id), INDEX(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Run this ONLY if you already imported an older GTLIGHTS database and do not want to delete existing data.
-- If installing fresh, import database.sql instead.

ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS payment_required TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS service_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('Not Required','Unpaid','Partial','Paid','Refunded') NOT NULL DEFAULT 'Not Required',
  ADD COLUMN IF NOT EXISTS payment_method VARCHAR(80) NULL,
  ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(120) NULL,
  ADD COLUMN IF NOT EXISTS invoice_no VARCHAR(60) NULL;

CREATE TABLE IF NOT EXISTS appointment_payments(
 id INT AUTO_INCREMENT PRIMARY KEY,
 appointment_id INT NOT NULL,
 invoice_no VARCHAR(60) NOT NULL,
 payment_type ENUM('Full','Deposit') NOT NULL DEFAULT 'Deposit',
 payment_method VARCHAR(80),
 amount_due DECIMAL(10,2) NOT NULL DEFAULT 0,
 amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
 payment_reference VARCHAR(120),
 payment_status ENUM('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
 paid_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(appointment_id), INDEX(payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

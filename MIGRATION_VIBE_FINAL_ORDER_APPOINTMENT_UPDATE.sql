-- Final Vibe Coding update: order buttons/tracking/refund and approved appointment slot blocking
-- Safe for existing XAMPP/MariaDB databases.
SET @db = DATABASE();
SET @has_unique_slot = (
  SELECT COUNT(1) FROM information_schema.statistics
  WHERE table_schema=@db AND table_name='appointments' AND index_name='unique_open_slot'
);
SET @sql = IF(@has_unique_slot > 0, 'ALTER TABLE appointments DROP INDEX unique_open_slot', 'SELECT "unique_open_slot already removed" AS notice');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_schedule_index = (
  SELECT COUNT(1) FROM information_schema.statistics
  WHERE table_schema=@db AND table_name='appointments' AND index_name='appointment_schedule_status'
);
SET @sql = IF(@has_schedule_index = 0, 'ALTER TABLE appointments ADD INDEX appointment_schedule_status (appointment_date, appointment_time, status)', 'SELECT "appointment_schedule_status already exists" AS notice');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

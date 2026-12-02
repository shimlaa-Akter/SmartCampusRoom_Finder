-- phpMyAdmin -> campus_db -> SQL ট্যাবে একবার রান করো
USE campus_db;

-- (খ) রুমের তালিকা এখন ডাটাবেসে থাকবে
CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_name VARCHAR(100) NOT NULL UNIQUE
);

INSERT IGNORE INTO rooms (room_name) VALUES
  ('Room 301 (CSE Lab)'),
  ('Room 405 (Seminar Hall)'),
  ('Room 202 (Smart Classroom)'),
  ('Room 501 (AI & IoT Lab)');

-- (ক) বুকিংয়ের তারিখ রাখা, যাতে ক্লাসের পর রুম নিজে Free হয়
ALTER TABLE room_bookings ADD COLUMN booking_date DATE NULL;

-- phpMyAdmin -> campus_db -> SQL ট্যাবে একবার রান করো
ALTER TABLE room_bookings
  MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  ADD COLUMN verify_token VARCHAR(64) NULL,
  ADD COLUMN token_expires DATETIME NULL,
  ADD INDEX idx_verify_token (verify_token);

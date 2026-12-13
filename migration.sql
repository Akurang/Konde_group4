-- Run once in phpMyAdmin (database: study_spot)
ALTER TABLE rooms
  ADD COLUMN checkin_code  VARCHAR(12) NULL,
  ADD COLUMN checkout_code VARCHAR(12) NULL;

-- Gives every room its own random codes, e.g. IN-4827 and OUT-1953
UPDATE rooms SET
  checkin_code  = CONCAT('IN-',  LPAD(FLOOR(RAND()*10000), 4, '0')),
  checkout_code = CONCAT('OUT-', LPAD(FLOOR(RAND()*10000), 4, '0'))
WHERE checkin_code IS NULL;

-- To choose codes yourself:
-- UPDATE rooms SET checkin_code='IN-1234', checkout_code='OUT-5678' WHERE room_id=1;

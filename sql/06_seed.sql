-- StudySpot integrated sample data (dev).
-- All sample users: password123
-- Safe-ish to re-run for users/rooms (INSERT IGNORE). Check-ins/reviews use plain INSERT.

USE studyspot;

INSERT IGNORE INTO users (id, student_id, full_name, password_hash, gender, role) VALUES
 (1, '10001', 'Alex Mensah',   '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS', 'male',   'student'),
 (2, '10002', 'Maya Kumi',     '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS', 'female', 'student'),
 (3, '10003', 'Daniel Ofori',  '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS', 'male',   'student'),
 (4, '10004', 'Esi Boateng',   '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS', 'female', 'student'),
 (5, 'admin1', 'StudySpot Admin', '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS', 'prefer_not_to_say', 'admin');

INSERT IGNORE INTO user_preferences (user_id, temperature, room_type, study_time, needs_step_free, needs_elevator, needs_adjustable_desk, needs_low_sensory) VALUES
 (1, 'comfortable', 'quiet', 'afternoon', 1, 0, 0, 0),
 (2, 'cool',        'group', 'evening',   0, 0, 1, 0),
 (3, 'warm',        'quiet', 'morning',   0, 1, 0, 1),
 (4, 'comfortable', 'group', 'late_night',0, 0, 0, 0);

INSERT IGNORE INTO rooms (id, name, building, floor, room_type, capacity, current_occupancy, temperature,
                   is_step_free, has_elevator, has_adjustable_desk, is_low_sensory, status) VALUES
 (1, 'The Reading Nook',    'Central Library',  'Floor 2', 'quiet', 20, 0, 'comfortable', 1, 1, 0, 1, 'open'),
 (2, 'Cedar Collaboration', 'Innovation Hall',  'Floor 1', 'group',  6, 0, 'cool',        1, 0, 1, 0, 'open'),
 (3, 'Window Seat Studio',  'Arts Building',    'Floor 1', 'quiet', 12, 0, 'warm',        0, 0, 0, 1, 'open'),
 (4, 'The Commons',         'Student Center',   'Floor 1', 'group',  2, 0, 'comfortable', 1, 1, 0, 0, 'open'),
 (5, 'Maple Focus Room',    'Science Hall',     'Floor 1', 'quiet',  8, 0, 'cool',        1, 0, 1, 1, 'open'),
 (6, 'Think Tank 04',       'Innovation Hall',  'Floor 1', 'group', 10, 0, 'comfortable', 1, 1, 0, 0, 'open');

INSERT IGNORE INTO room_checkin_settings (room_id, code, token, latitude, longitude, radius_m) VALUES
 (1, 'RNK204', 'a1b2c3d4e5f60718293a4b5c6d7e8f90', 5.650000, -0.187000, 60),
 (2, 'CDR101', 'b2c3d4e5f60718293a4b5c6d7e8f90a1', NULL, NULL, 40),
 (3, 'WSS110', 'c3d4e5f60718293a4b5c6d7e8f90a1b2', NULL, NULL, 40),
 (4, 'CMN100', 'd4e5f60718293a4b5c6d7e8f90a1b2c3', NULL, NULL, 40),
 (5, 'MPL105', 'e5f60718293a4b5c6d7e8f90a1b2c3d4', NULL, NULL, 40),
 (6, 'TTK004', 'f60718293a4b5c6d7e8f90a1b2c3d4e5', NULL, NULL, 40);

-- Closed past visits (for verified reviews). Skip if you re-seed often.
INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at)
SELECT * FROM (
  SELECT 1 AS user_id, 1 AS room_id, 'qr' AS method,
         NOW() - INTERVAL 1 DAY AS checked_in_at,
         NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR AS checked_out_at
) AS t
WHERE NOT EXISTS (SELECT 1 FROM checkins LIMIT 1);

INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at)
SELECT 1, 2, 'code', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY + INTERVAL 1 HOUR
WHERE (SELECT COUNT(*) FROM checkins) < 2;

INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at)
SELECT 2, 1, 'qr', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY + INTERVAL 3 HOUR
WHERE (SELECT COUNT(*) FROM checkins) < 3;

INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at)
SELECT 3, 5, 'qr', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY + INTERVAL 2 HOUR
WHERE (SELECT COUNT(*) FROM checkins) < 4;

INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at)
SELECT 4, 6, 'qr', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR
WHERE (SELECT COUNT(*) FROM checkins) < 5;

INSERT INTO reviews (user_id, room_id, rating, comment, is_verified, created_at, updated_at)
SELECT * FROM (
  SELECT 2 AS user_id, 1 AS room_id, 5 AS rating,
         'My go-to spot between lectures. Great Wi-Fi and outlets at every desk.' AS comment,
         1 AS is_verified, NOW() - INTERVAL 2 DAY AS created_at, NOW() - INTERVAL 2 DAY AS updated_at
) AS t
WHERE NOT EXISTS (SELECT 1 FROM reviews LIMIT 1);

INSERT INTO reviews (user_id, room_id, rating, comment, is_verified)
SELECT 3, 1, 5, 'Bright and peaceful. Bring a layer, the AC can feel a little cool.', 1
WHERE (SELECT COUNT(*) FROM reviews) < 2;

INSERT INTO reviews (user_id, room_id, rating, comment, is_verified)
SELECT 3, 5, 4, 'Very quiet, but only a few outlets.', 1
WHERE (SELECT COUNT(*) FROM reviews) < 3;

INSERT INTO reviews (user_id, room_id, rating, comment, is_verified)
SELECT 4, 6, 3, 'Good for group work, gets loud in the evenings.', 1
WHERE (SELECT COUNT(*) FROM reviews) < 4;

INSERT IGNORE INTO rc_settings (setting_key, setting_value, description) VALUES
 ('period_hours',        '1',    'Default estimation period t in hours'),
 ('ref_temp_c',          '24',   'Reference AC set-point T_ref (deg C)'),
 ('ref_load_factor',     '0.50', 'AC load factor LF_ref at the reference temperature'),
 ('load_per_degree',     '0.06', 'k: extra AC load per deg C colder than T_ref'),
 ('min_load_factor',     '0.20', 'LF_min: lowest AC load factor'),
 ('max_load_factor',     '1.00', 'Highest AC load factor'),
 ('pref_weight',         '0.50', 'w: how strongly occupant preference pulls the effective AC temp'),
 ('default_ac_rated_kw', '1.20', 'Default AC rated power (kW) for new rooms'),
 ('ac_min_temp_c',       '16',   'Lowest allowed AC / preference temperature'),
 ('ac_max_temp_c',       '30',   'Highest allowed AC / preference temperature'),
 ('max_device_qty',      '200',  'Largest quantity allowed per device type per room');

INSERT IGNORE INTO rc_device_types (name, power_watts) VALUES
 ('Laptop',          65),
 ('Phone charger',   10),
 ('Tablet charger',  15),
 ('Monitor',         30),
 ('Desktop PC',     150),
 ('Desk lamp',       10),
 ('Fan',             50),
 ('Projector',      250),
 ('Printer',        400);

INSERT IGNORE INTO rc_room_conditions (room_id) SELECT id FROM rooms;
INSERT IGNORE INTO rc_ac_settings (room_id, rated_power_kw)
  SELECT id, CAST((SELECT setting_value FROM rc_settings WHERE setting_key='default_ac_rated_kw') AS DECIMAL(5,2))
  FROM rooms;

UPDATE rooms r SET current_occupancy =
  (SELECT COUNT(*) FROM checkins c WHERE c.room_id = r.id AND c.checked_out_at IS NULL);

-- =====================================================================
-- DEVELOPMENT SAMPLE DATA (rooms taken from the Figma dashboard).
-- Safe to skip in production. Shared rows (users, rooms) use INSERT IGNORE,
-- so this file and the other modules' sample files can all be run. Run after the 00_ and 01_ files.
-- All sample users have the password "password123".
-- The codes and tokens below are for testing only: generate real ones
-- with  php tools/generate_codes.php  before printing QR codes.
-- =====================================================================
USE studyspot;

INSERT IGNORE INTO users (id, student_id, full_name, password_hash) VALUES
 (1, '10001', 'Alex Mensah',   '$2y$10$jzrrOToxrUVPPXPnXa23cO.GSFbvHFylfXAP56Ul3FeyMj9e1lltS'),
 (2, '10002', 'Maya Kumi',     '$2y$10$jzrrOToxrUVPPXPnXa23cO.GSFbvHFylfXAP56Ul3FeyMj9e1lltS'),
 (3, '10003', 'Daniel Ofori',  '$2y$10$jzrrOToxrUVPPXPnXa23cO.GSFbvHFylfXAP56Ul3FeyMj9e1lltS'),
 (4, '10004', 'Esi Boateng',   '$2y$10$jzrrOToxrUVPPXPnXa23cO.GSFbvHFylfXAP56Ul3FeyMj9e1lltS');

INSERT IGNORE INTO rooms (id, name, building, floor, room_type, capacity, current_occupancy, temperature,
                   is_step_free, has_elevator, has_adjustable_desk, is_low_sensory) VALUES
 (1, 'The Reading Nook',    'Central Library',  'Floor 2', 'quiet', 20, 0, 'comfortable', 1, 1, 0, 1),
 (2, 'Cedar Collaboration', 'Innovation Hall',  'Floor 1', 'group',  6, 0, 'cool',        1, 0, 1, 0),
 (3, 'Window Seat Studio',  'Arts Building',    'Floor 1', 'quiet', 12, 0, 'warm',        0, 0, 0, 1),
 (4, 'The Commons',         'Student Center',   'Floor 1', 'group',  2, 0, 'comfortable', 1, 1, 0, 0),
 (5, 'Maple Focus Room',    'Science Hall',     'Floor 1', 'quiet',  8, 0, 'cool',        1, 0, 1, 1),
 (6, 'Think Tank 04',       'Innovation Hall',  'Floor 1', 'group', 10, 0, 'comfortable', 1, 1, 0, 0);

-- Room 1 has a sample location so "Use my location" can be tried.
INSERT IGNORE INTO room_checkin_settings (room_id, code, token, latitude, longitude, radius_m) VALUES
 (1, 'RNK204', 'a1b2c3d4e5f60718293a4b5c6d7e8f90', 5.650000, -0.187000, 60),
 (2, 'CDR101', 'b2c3d4e5f60718293a4b5c6d7e8f90a1', NULL, NULL, 40),
 (3, 'WSS110', 'c3d4e5f60718293a4b5c6d7e8f90a1b2', NULL, NULL, 40),
 (4, 'CMN100', 'd4e5f60718293a4b5c6d7e8f90a1b2c3', NULL, NULL, 40),
 (5, 'MPL105', 'e5f60718293a4b5c6d7e8f90a1b2c3d4', NULL, NULL, 40),
 (6, 'TTK004', 'f60718293a4b5c6d7e8f90a1b2c3d4e5', NULL, NULL, 40);

-- Past visits (closed) and two students in rooms right now (open).
INSERT INTO checkins (user_id, room_id, method, checked_in_at, checked_out_at) VALUES
 (1, 1, 'qr',   NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY + INTERVAL 135 MINUTE),
 (1, 2, 'code', NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY + INTERVAL 70 MINUTE),
 (2, 1, 'qr',   NOW() - INTERVAL 2 DAY,  NOW() - INTERVAL 2 DAY + INTERVAL 3 HOUR),
 (3, 5, 'qr',   NOW() - INTERVAL 5 DAY,  NOW() - INTERVAL 5 DAY + INTERVAL 2 HOUR),
 (2, 4, 'qr',   NOW() - INTERVAL 40 MINUTE, NULL),
 (3, 4, 'code', NOW() - INTERVAL 25 MINUTE, NULL);

-- Make rooms.current_occupancy match the open visits above.
UPDATE rooms r SET current_occupancy =
  (SELECT COUNT(*) FROM checkins c WHERE c.room_id = r.id AND c.checked_out_at IS NULL);

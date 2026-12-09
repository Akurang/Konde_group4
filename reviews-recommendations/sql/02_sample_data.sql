-- =====================================================================
-- DEVELOPMENT SAMPLE DATA (rooms taken from the Figma dashboard).
-- Safe to skip in production. Shared rows (users, rooms) use INSERT IGNORE,
-- so this file and the other modules' sample files can all be run. Run after 00_ and 01_ files.
-- All sample users have the password "password123".
-- =====================================================================
USE studyspot;

INSERT IGNORE INTO users (id, student_id, full_name, password_hash) VALUES
 (1, '10001', 'Alex Mensah',   '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS'),
 (2, '10002', 'Maya Kumi',     '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS'),
 (3, '10003', 'Daniel Ofori',  '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS'),
 (4, '10004', 'Esi Boateng',   '$2y$10$veQXzCrKJT1.vzFTXtj7AeDhl5ZP32AkVLETJAZY/pf6J0C6sjmNS');

INSERT IGNORE INTO user_preferences (user_id, temperature, room_type, study_time, needs_step_free) VALUES
 (1, 'comfortable', 'quiet', 'afternoon', 1),
 (2, 'cool',        'group', 'evening',   0);

INSERT IGNORE INTO rooms (id, name, building, floor, room_type, capacity, current_occupancy, temperature,
                   is_step_free, has_elevator, has_adjustable_desk, is_low_sensory) VALUES
 (1, 'The Reading Nook',    'Central Library',  'Floor 2', 'quiet', 20, 12, 'comfortable', 1, 1, 0, 1),
 (2, 'Cedar Collaboration', 'Innovation Hall',  'Floor 1', 'group',  6,  0, 'cool',        1, 0, 1, 0),
 (3, 'Window Seat Studio',  'Arts Building',    'Floor 1', 'quiet', 12,  4, 'warm',        0, 0, 0, 1),
 (4, 'The Commons',         'Student Center',   'Floor 1', 'group',  2,  2, 'comfortable', 1, 1, 0, 0),
 (5, 'Maple Focus Room',    'Science Hall',     'Floor 1', 'quiet',  8,  0, 'cool',        1, 0, 1, 1),
 (6, 'Think Tank 04',       'Innovation Hall',  'Floor 1', 'group', 10,  6, 'comfortable', 1, 1, 0, 0);

INSERT INTO checkins (user_id, room_id, checked_in_at, checked_out_at) VALUES
 (1, 1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR),
 (1, 2, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY + INTERVAL 1 HOUR),
 (2, 1, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY + INTERVAL 3 HOUR),
 (3, 1, NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY + INTERVAL 1 HOUR),
 (3, 5, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY + INTERVAL 2 HOUR),
 (4, 6, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR);

INSERT INTO reviews (user_id, room_id, rating, comment, is_verified, created_at, updated_at) VALUES
 (2, 1, 5, 'My go-to spot between lectures. Great Wi-Fi and outlets at every desk.', 1, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
 (3, 1, 5, 'Bright and peaceful. Bring a layer, the AC can feel a little cool.',     1, NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
 (3, 5, 4, 'Very quiet, but only a few outlets.',                                      1, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY),
 (4, 6, 3, 'Good for group work, gets loud in the evenings.',                          1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

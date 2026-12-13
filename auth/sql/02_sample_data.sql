-- =====================================================================
-- StudySpot - Person 1 sample users (safe for local/dev).
-- All sample accounts use password: password123
-- Hash matches the bcrypt string used by Persons 3 and 5 sample data.
-- =====================================================================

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

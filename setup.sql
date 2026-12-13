-- Study Spot: run this ONCE in phpMyAdmin (Import tab). It creates everything.
CREATE DATABASE IF NOT EXISTS study_spot;
USE study_spot;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;

CREATE TABLE rooms (
  room_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(100) NOT NULL,
  capacity INT NOT NULL,
  room_type ENUM('Hall','Classroom','Lounge','Library','Seminar Room') NOT NULL,
  layout VARCHAR(50),
  description TEXT,
  has_computers TINYINT(1) DEFAULT 0,
  status ENUM('available','occupied','maintenance') DEFAULT 'available',
  qr_token VARCHAR(40) NULL,
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL
);

INSERT INTO rooms (name, location, capacity, room_type, layout, description, has_computers) VALUES
('Nutor 100', 'Nutor Building', 200, 'Hall', 'Theater, Classroom', 'Large lecture hall suitable for major events and large classes', 0),
('Nutor 115', 'Nutor Building', 60, 'Classroom', 'Classroom, U-Shape', 'Medium-sized classroom for seminars and workshops', 0),
('Nutor 216', 'Nutor Building', 60, 'Classroom', 'Classroom, U-Shape', 'Classroom for seminars and workshops', 0),
('Norton Motulsky 207A', 'Engineering Building', 100, 'Classroom', 'Flexible, Classroom', 'First part of the 2-part Norton Motulsky Space', 0),
('Norton Motulsky 207 B', 'Engineering Building', 100, 'Classroom', 'Flexible, Classroom', 'Second part of the 2-part Norton Motulsky Space', 0),
('Databank 218', 'Beside Collins Courtyard', 60, 'Classroom', 'U-shape', '60 seater U-shaped classroom space', 0),
('D & B Jackson Hall 221', 'Beside Collins Courtyard', 60, 'Classroom', 'Classroom', '60-seater classroom space with Computers in the lab', 1),
('D & B Jackson Hall 222', 'Beside Collins Courtyard', 60, 'Classroom', 'Classroom', '60-seater classroom space with Computers in the lab', 1),
('D & B Jackson Hall 115', 'Beside the Admin Car park', 60, 'Classroom', 'U-shape', '60 seater U-shaped classroom space', 0),
('D & B Jackson Hall 116', 'Beside the Admin Car park', 60, 'Classroom', 'U-shape', '60 seater U-shaped classroom space', 0),
('Nana Araba Apt 216', 'Beside the Warren Library', 60, 'Classroom', 'U-Shape', '60 seater U-shaped classroom space', 0),
('Nana Araba Apt 217', 'Beside the Warren Library', 60, 'Classroom', 'U-Shape', '60 seater U-shaped classroom space', 0),
('Greene Lounge', 'Student Centre', 50, 'Lounge', 'Lounge, Flexible', 'Cozy lounge area for smaller gatherings and informal meetings', 0),
('Todd & Ruth Warren Library', 'Ashesi Campus', 100, 'Library', 'Open study area', 'Large library that comfortably holds about 100 students for quiet individual and group study', 0),
('Joseph and Miyuki Dadzie Seminar Room 1', 'Todd & Ruth Warren Library', 10, 'Seminar Room', 'Seminar', 'Small seminar room inside the library for group study and discussions', 0),
('Joseph and Miyuki Dadzie Seminar Room 2', 'Todd & Ruth Warren Library', 10, 'Seminar Room', 'Seminar', 'Small seminar room inside the library for group study and discussions', 0);

UPDATE rooms SET qr_token = CONCAT('ROOM-', room_id, '-', SUBSTRING(MD5(RAND()), 1, 6));

CREATE TABLE bookings (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  student_id INT NOT NULL,
  start_dt DATETIME NOT NULL,
  end_dt DATETIME NOT NULL,
  status ENUM('booked','checked_in','checked_out','no_show','cancelled') DEFAULT 'booked',
  checked_in_at DATETIME NULL,
  checked_out_at DATETIME NULL,
  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
  INDEX (room_id, start_dt),
  INDEX (student_id, start_dt)
);

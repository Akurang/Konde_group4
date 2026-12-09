-- =====================================================================
-- StudySpot - Person 3: Check-in / Check-out, QR codes & occupancy
-- Tables owned by this module.
--
-- Depends on the shared tables `users` (Person 1) and `rooms` (Person 2).
-- Run AFTER those tables exist (for local testing, run
-- 00_shared_tables_placeholder.sql first).
-- =====================================================================

-- One row per visit. A row with checked_out_at = NULL is a student who is
-- in the room right now.
CREATE TABLE IF NOT EXISTS checkins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    room_id        INT UNSIGNED NOT NULL,
    method         ENUM('qr','code','location') NOT NULL DEFAULT 'qr',
    checked_in_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checked_out_at TIMESTAMP NULL DEFAULT NULL,
    -- 1 when the system closed a visit the student forgot to check out of
    auto_closed    TINYINT(1) NOT NULL DEFAULT 0,
    -- Equals user_id while the visit is open, NULL once closed. The UNIQUE
    -- key on it means the database itself refuses a second open visit for
    -- the same student, even if two check-ins arrive at the same moment.
    open_user_id   INT UNSIGNED AS (IF(checked_out_at IS NULL, user_id, NULL)) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_one_open_visit (open_user_id),
    KEY idx_checkin_user_room (user_id, room_id),
    KEY idx_checkin_room_open (room_id, checked_out_at),
    CONSTRAINT fk_checkin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_checkin_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- How a student proves they are in a room.
--   token : secret inside the room's QR code (scanning it opens the check-in page)
--   code  : short code printed under the QR code, typed in by hand
--   latitude/longitude/radius_m : optional, for "Use my location" check-in
CREATE TABLE IF NOT EXISTS room_checkin_settings (
    room_id    INT UNSIGNED NOT NULL,
    code       CHAR(6)  NOT NULL,
    token      CHAR(32) NOT NULL,
    latitude   DECIMAL(9,6) NULL,
    longitude  DECIMAL(9,6) NULL,
    radius_m   SMALLINT UNSIGNED NOT NULL DEFAULT 40,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (room_id),
    UNIQUE KEY uq_room_code (code),
    UNIQUE KEY uq_room_token (token),
    CONSTRAINT fk_settings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Live occupancy for every room. Person 2's room cards can read this:
--   SELECT * FROM room_occupancy WHERE room_id = ?
CREATE OR REPLACE VIEW room_occupancy AS
SELECT
    r.id                                       AS room_id,
    r.capacity                                 AS capacity,
    COUNT(c.id)                                AS occupied,
    GREATEST(CAST(r.capacity AS SIGNED) - COUNT(c.id), 0) AS free_seats
FROM rooms r
LEFT JOIN checkins c ON c.room_id = r.id AND c.checked_out_at IS NULL
GROUP BY r.id, r.capacity;

-- StudySpot integrated schema — Person 3 (check-ins + occupancy)
-- Presence / occupancy / verified reviews use this table (not bookings).

USE studyspot;

CREATE TABLE IF NOT EXISTS checkins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    room_id        INT UNSIGNED NOT NULL,
    method         ENUM('qr','code','location') NOT NULL DEFAULT 'qr',
    checked_in_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checked_out_at TIMESTAMP NULL DEFAULT NULL,
    auto_closed    TINYINT(1) NOT NULL DEFAULT 0,
    open_user_id   INT UNSIGNED AS (IF(checked_out_at IS NULL, user_id, NULL)) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_one_open_visit (open_user_id),
    KEY idx_checkin_user_room (user_id, room_id),
    KEY idx_checkin_room_open (room_id, checked_out_at),
    CONSTRAINT fk_checkin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_checkin_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE OR REPLACE VIEW room_occupancy AS
SELECT
    r.id                                       AS room_id,
    r.capacity                                 AS capacity,
    COUNT(c.id)                                AS occupied,
    GREATEST(CAST(r.capacity AS SIGNED) - COUNT(c.id), 0) AS free_seats
FROM rooms r
LEFT JOIN checkins c ON c.room_id = r.id AND c.checked_out_at IS NULL
GROUP BY r.id, r.capacity;

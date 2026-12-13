-- StudySpot integrated schema — Person 2 (rooms + bookings)
-- Room PK is `id` (team contract). Bookings use user_id → users.id.

USE studyspot;

CREATE TABLE IF NOT EXISTS rooms (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name                VARCHAR(100) NOT NULL,
    building            VARCHAR(100) NOT NULL,
    floor               VARCHAR(30)  NULL,
    room_type           ENUM('quiet','group') NOT NULL,
    capacity            INT UNSIGNED NOT NULL,
    current_occupancy   INT UNSIGNED NOT NULL DEFAULT 0,
    temperature         ENUM('cool','comfortable','warm') NULL,
    photo_url           VARCHAR(255) NULL,
    layout              VARCHAR(80) NULL,
    description         TEXT NULL,
    has_computers       TINYINT(1) NOT NULL DEFAULT 0,
    status              ENUM('open','maintenance') NOT NULL DEFAULT 'open',
    is_step_free        TINYINT(1) NOT NULL DEFAULT 0,
    has_elevator        TINYINT(1) NOT NULL DEFAULT 0,
    has_adjustable_desk TINYINT(1) NOT NULL DEFAULT 0,
    is_low_sensory      TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    booking_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    room_id        INT UNSIGNED NOT NULL,
    user_id        INT UNSIGNED NOT NULL,
    start_dt       DATETIME NOT NULL,
    end_dt         DATETIME NOT NULL,
    status         ENUM('booked','checked_in','checked_out','cancelled','no_show') NOT NULL DEFAULT 'booked',
    checked_in_at  DATETIME NULL,
    checked_out_at DATETIME NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (booking_id),
    KEY idx_booking_room_time (room_id, start_dt, end_dt),
    KEY idx_booking_user_day (user_id, start_dt),
    CONSTRAINT fk_booking_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

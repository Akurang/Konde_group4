-- =====================================================================
-- DEVELOPMENT PLACEHOLDER ONLY - NOT the final shared schema.
--
-- These are the columns the reviews/recommendations module READS from
-- tables owned by other members. They exist here only so this module can
-- be run and tested on its own. When the team agrees the real schema,
-- delete this file and, if any name differs, update the queries listed
-- in reviews-recommendations/README.md ("What I need from other modules").
--
--   users            -> Person 1
--   user_preferences -> Person 1 (filled in on the Study preferences page)
--   rooms            -> Person 2
--   checkins         -> Person 3
-- =====================================================================

CREATE DATABASE IF NOT EXISTS studyspot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studyspot;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id    VARCHAR(30)  NOT NULL UNIQUE,
    full_name     VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Answers from the "Make yourself comfortable" sign-up step
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id               INT UNSIGNED NOT NULL,
    temperature           ENUM('cool','comfortable','warm') NULL,
    room_type             ENUM('quiet','group') NULL,
    study_time            ENUM('morning','afternoon','evening','late_night') NULL,
    needs_step_free       TINYINT(1) NOT NULL DEFAULT 0,
    needs_elevator        TINYINT(1) NOT NULL DEFAULT 0,
    needs_adjustable_desk TINYINT(1) NOT NULL DEFAULT 0,
    needs_low_sensory     TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_pref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    is_step_free        TINYINT(1) NOT NULL DEFAULT 0,
    has_elevator        TINYINT(1) NOT NULL DEFAULT 0,
    has_adjustable_desk TINYINT(1) NOT NULL DEFAULT 0,
    is_low_sensory      TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS checkins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    room_id        INT UNSIGNED NOT NULL,
    checked_in_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checked_out_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY idx_checkin_user_room (user_id, room_id),
    CONSTRAINT fk_checkin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_checkin_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

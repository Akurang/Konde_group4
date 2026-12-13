-- =====================================================================
-- StudySpot - Person 1: User Management & Authentication (authoritative)
--
-- Owns: users, user_preferences
-- Database: studyspot
--
-- Import this first (phpMyAdmin or mysql CLI), then 02_sample_data.sql.
-- Teammates' 00_shared_tables_placeholder.sql files can be deleted once
-- this schema is on the shared database.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS studyspot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studyspot;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id    VARCHAR(30)  NOT NULL,
    full_name     VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    gender        ENUM('female','male','other','prefer_not_to_say') NULL DEFAULT NULL,
    role          ENUM('student','staff','admin') NOT NULL DEFAULT 'student',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Answers from the "Make yourself comfortable" sign-up step (and Preferences page).
-- Used by Person 5 for room recommendations.
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id               INT UNSIGNED NOT NULL,
    temperature           ENUM('cool','comfortable','warm') NULL,
    room_type             ENUM('quiet','group') NULL,
    study_time            ENUM('morning','afternoon','evening','late_night') NULL,
    needs_step_free       TINYINT(1) NOT NULL DEFAULT 0,
    needs_elevator        TINYINT(1) NOT NULL DEFAULT 0,
    needs_adjustable_desk TINYINT(1) NOT NULL DEFAULT 0,
    needs_low_sensory     TINYINT(1) NOT NULL DEFAULT 0,
    updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_pref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

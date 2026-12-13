-- StudySpot integrated schema — Person 5 (reviews + rating summary)

USE studyspot;

CREATE TABLE IF NOT EXISTS reviews (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    room_id      INT UNSIGNED NOT NULL,
    rating       TINYINT UNSIGNED NOT NULL,
    comment      TEXT NULL,
    is_verified  TINYINT(1) NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_user_room (user_id, room_id),
    KEY idx_review_room (room_id, created_at),
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW room_rating_summary AS
SELECT
    r.id                                   AS room_id,
    COUNT(rv.id)                           AS review_count,
    ROUND(AVG(rv.rating), 1)               AS avg_rating,
    COALESCE(SUM(rv.is_verified = 1), 0)   AS verified_count
FROM rooms r
LEFT JOIN reviews rv ON rv.room_id = r.id
GROUP BY r.id;

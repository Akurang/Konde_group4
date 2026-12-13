-- StudySpot integrated schema — Person 4 (conditions / energy)
-- Column types use INT UNSIGNED to match users.id and rooms.id.

USE studyspot;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS rc_room_conditions (
  room_id         INT UNSIGNED NOT NULL,
  wifi_status     ENUM('good','average','poor')  NOT NULL DEFAULT 'good',
  lighting_status ENUM('good','poor')            NOT NULL DEFAULT 'good',
  power_status    ENUM('available','outage')     NOT NULL DEFAULT 'available',
  updated_by      INT UNSIGNED NULL,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (room_id),
  CONSTRAINT fk_rcc_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_condition_log (
  log_id         BIGINT NOT NULL AUTO_INCREMENT,
  room_id        INT UNSIGNED NOT NULL,
  condition_type ENUM('wifi','lighting','power') NOT NULL,
  old_value      VARCHAR(20) NULL,
  new_value      VARCHAR(20) NOT NULL,
  changed_by     INT UNSIGNED NULL,
  changed_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_log_room_time (room_id, changed_at),
  CONSTRAINT fk_rcl_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_device_types (
  device_type_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(60) NOT NULL,
  power_watts    DECIMAL(8,2) NOT NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (device_type_id),
  UNIQUE KEY uq_device_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_room_devices (
  room_id        INT UNSIGNED NOT NULL,
  device_type_id INT UNSIGNED NOT NULL,
  quantity       INT UNSIGNED NOT NULL DEFAULT 0,
  updated_by     INT UNSIGNED NULL,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (room_id, device_type_id),
  CONSTRAINT fk_rcd_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_rcd_type FOREIGN KEY (device_type_id) REFERENCES rc_device_types(device_type_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_ac_settings (
  room_id        INT UNSIGNED NOT NULL,
  has_ac         TINYINT(1)   NOT NULL DEFAULT 1,
  ac_on          TINYINT(1)   NOT NULL DEFAULT 0,
  set_temp_c     DECIMAL(4,1) NOT NULL DEFAULT 24.0,
  rated_power_kw DECIMAL(5,2) NOT NULL DEFAULT 1.20,
  updated_by     INT UNSIGNED NULL,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (room_id),
  CONSTRAINT fk_rca_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_temp_preferences (
  pref_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  room_id          INT UNSIGNED NOT NULL,
  preferred_temp_c DECIMAL(4,1) NOT NULL,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (pref_id),
  UNIQUE KEY uq_user_room (user_id, room_id),
  CONSTRAINT fk_rct_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_rct_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_settings (
  setting_key   VARCHAR(64)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  description   VARCHAR(255) NULL,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rc_energy_snapshots (
  snapshot_id   BIGINT NOT NULL AUTO_INCREMENT,
  room_id       INT UNSIGNED NOT NULL,
  estimated_kwh DECIMAL(10,3) NOT NULL,
  period_hours  DECIMAL(5,2)  NOT NULL DEFAULT 1.00,
  breakdown_json TEXT NULL,
  calculated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (snapshot_id),
  KEY idx_snap_room_time (room_id, calculated_at),
  CONSTRAINT fk_rce_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

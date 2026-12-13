-- =====================================================================
-- 01b_foreign_keys.sql  -  run ONCE, after 01_schema.sql
-- Links my rc_ tables to the other members' tables.
-- If you get "errno 150 / incompatible columns", the type of rooms.room_id
-- or users.user_id differs from INT (e.g. INT UNSIGNED, BIGINT). Change
-- the matching rc_ column type with ALTER TABLE, then re-run the failing line.
-- Edit table/column names here if the team's differ.
-- =====================================================================
USE studyspot;

ALTER TABLE rc_room_conditions  ADD CONSTRAINT fk_rcc_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;
ALTER TABLE rc_condition_log    ADD CONSTRAINT fk_rcl_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;
ALTER TABLE rc_room_devices     ADD CONSTRAINT fk_rcd_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;
ALTER TABLE rc_room_devices     ADD CONSTRAINT fk_rcd_type  FOREIGN KEY (device_type_id) REFERENCES rc_device_types(device_type_id) ON DELETE CASCADE;
ALTER TABLE rc_ac_settings      ADD CONSTRAINT fk_rca_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;
ALTER TABLE rc_temp_preferences ADD CONSTRAINT fk_rct_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;
ALTER TABLE rc_temp_preferences ADD CONSTRAINT fk_rct_user  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE;
ALTER TABLE rc_energy_snapshots ADD CONSTRAINT fk_rce_room  FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE;

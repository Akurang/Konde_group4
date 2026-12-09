-- =====================================================================
-- 02_seed.sql  -  default settings, device catalogue, and a row per
-- existing room. Safe to re-run (INSERT IGNORE).
-- =====================================================================
USE studyspot;

INSERT IGNORE INTO rc_settings (setting_key, setting_value, description) VALUES
 ('period_hours',        '1',    'Default estimation period t in hours'),
 ('ref_temp_c',          '24',   'Reference AC set-point T_ref (deg C)'),
 ('ref_load_factor',     '0.50', 'AC load factor LF_ref at the reference temperature'),
 ('load_per_degree',     '0.06', 'k: extra AC load per deg C colder than T_ref'),
 ('min_load_factor',     '0.20', 'LF_min: lowest AC load factor'),
 ('max_load_factor',     '1.00', 'Highest AC load factor'),
 ('pref_weight',         '0.50', 'w: how strongly occupant preference pulls the effective AC temp'),
 ('default_ac_rated_kw', '1.20', 'Default AC rated power (kW) for new rooms'),
 ('ac_min_temp_c',       '16',   'Lowest allowed AC / preference temperature'),
 ('ac_max_temp_c',       '30',   'Highest allowed AC / preference temperature'),
 ('max_device_qty',      '200',  'Largest quantity allowed per device type per room');

INSERT IGNORE INTO rc_device_types (name, power_watts) VALUES
 ('Laptop',          65),
 ('Phone charger',   10),
 ('Tablet charger',  15),
 ('Monitor',         30),
 ('Desktop PC',     150),
 ('Desk lamp',       10),
 ('Fan',             50),
 ('Projector',      250),
 ('Printer',        400);

-- One conditions row and one AC row for every room that already exists.
-- (Rooms added later are auto-initialised by the PHP adapter.)
INSERT IGNORE INTO rc_room_conditions (room_id) SELECT room_id FROM rooms;
INSERT IGNORE INTO rc_ac_settings (room_id, rated_power_kw)
  SELECT room_id, CAST((SELECT setting_value FROM rc_settings WHERE setting_key='default_ac_rated_kw') AS DECIMAL(5,2))
  FROM rooms;

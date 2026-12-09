# Room Conditions & Energy Monitoring Module (StudySpot, Member 4)

Self-contained PHP 7.4+ / MySQL / vanilla JS module. It only **reads** other members' tables and never changes them.

## 1. Where it goes
Copy the folder to `studyspot/modules/room_conditions/` (XAMPP: `C:\xampp\htdocs\studyspot\modules\room_conditions\`).

| Folder | Purpose |
|---|---|
| `config/module_config.php` | DB credentials, other members' table/column names, roles, layout switches. **The only file you normally edit.** |
| `includes/` | `bootstrap.php` (require this), DB, JSON helpers, validation, **`EnergyCalculator.php` (the formula)**, services, layout |
| `integration/` | The **only** files that touch other members' tables: `auth_adapter.php`, `rooms_adapter.php`, `occupancy_adapter.php` |
| `api/` | JSON endpoints used by the pages |
| `pages/` | `conditions.php`, `room_energy.php`, `admin_settings.php` |
| `components/condition_badges.php` | Embeddable widget for other members' pages |
| `assets/` | `css/rc-styles.css`, `js/rc-*.js` |
| `sql/` | `01_schema`, `01b_foreign_keys`, `02_seed` (needed); `00_dev_stubs_SOLO_ONLY`, `03_dev_sample_data` (solo testing only) |
| `tests/` | `db_test.php`, `energy_test.php`. Delete before production |

## 2. Install
**Solo (XAMPP):** start Apache + MySQL, open phpMyAdmin → SQL tab, run in order: `00_dev_stubs_SOLO_ONLY`, `01_schema`, `01b_foreign_keys`, `02_seed`, `03_dev_sample_data`.
**Shared team DB:** edit `USE studyspot;` to the team's database name in `01`, `01b`, `02`; run those three only (skip 00 and 03).
If `01b` reports errno 150, `rooms.room_id` / `users.user_id` is not plain `INT`; change the matching `rc_` column type to match, then re-run that line.

## 3. Tables this module owns (all prefixed `rc_`)
| Table | Key columns | Relationship |
|---|---|---|
| `rc_room_conditions` | room_id (PK), wifi_status, lighting_status, power_status | 1:1 → `rooms.room_id` |
| `rc_condition_log` | log_id, room_id, condition_type, old/new_value, changed_by | * : 1 → rooms |
| `rc_device_types` | device_type_id, name (unique), power_watts, is_active | catalogue |
| `rc_room_devices` | (room_id, device_type_id) PK, quantity | * : 1 → rooms, * : 1 → device_types |
| `rc_ac_settings` | room_id (PK), has_ac, ac_on, set_temp_c, rated_power_kw | 1:1 → rooms |
| `rc_temp_preferences` | (user_id, room_id) unique, preferred_temp_c | → rooms, → users |
| `rc_settings` | setting_key (PK), setting_value | formula constants |
| `rc_energy_snapshots` | room_id, estimated_kwh, breakdown_json, calculated_at | history |

`updated_by` / `changed_by` store a user id but have no foreign key, to avoid coupling.

## 4. What it needs from the other modules (all via `integration/`)
| Member | Needs | Config key |
|---|---|---|
| Rooms | table with id + name (building, floor, capacity optional) | `integration.rooms` |
| Auth | `$_SESSION['user_id']` and `$_SESSION['role']` (`student`/`staff`/`admin`) | `integration.session` |
| Check-in | table with room_id, user_id, check-out column that is NULL while the person is in the room | `integration.checkins` |
| Reviews | nothing | n/a |

New rooms created by the Rooms member get their `rc_` rows automatically the next time any page or API loads.

## 5. Integrating
1. Set the real DB credentials and table/column names in `config/module_config.php`.
2. Set `dev_fake_login.enabled` to `false` and `debug` to `false`.
3. Set `show_chrome` to `false` if the main app supplies its own header/sidebar, and set `app_home_url` / `login_url`.
4. Link to `modules/room_conditions/pages/conditions.php` from the main nav.
5. On the room details page add:
   ```php
   require_once __DIR__ . '/../modules/room_conditions/components/condition_badges.php';
   rc_render_condition_badges($roomId);   // also load rc-styles.css on that page
   ```
   For an energy link: `modules/room_conditions/pages/room_energy.php?room_id=<id>`.
6. Delete the `tests/` folder.

## 6. How it communicates
Pages → `fetch()` JSON → `api/*.php` → services → prepared statements. Other modules are read through the three adapters only; if their schema changes, edit the config (or one adapter), nothing else. The energy formula exists only in `EnergyCalculator.php`.

| Endpoint | Method | Who |
|---|---|---|
| `get_conditions.php` | GET | any logged-in user |
| `get_energy_estimate.php?room_id=` | GET | any logged-in user |
| `save_temp_preference.php` | POST | any logged-in user (own preference) |
| `update_condition.php`, `update_devices.php`, `update_ac.php` | POST | staff, admin |
| `admin_save.php` | POST | admin |

Write endpoints require `Content-Type: application/json`.

## 7. Formula (estimate, not a meter reading)
```
E_devices = Σ(watts × qty) / 1000 × t
T_eff     = T_set − max(0, T_set − T_pref_avg) × w      (AC on and occupants have saved preferences)
LF        = clamp(LF_ref + k × (T_ref − T_eff), LF_min, LF_max)
E_ac      = rated_kW × LF × t                            (0 if AC off or none installed)
E_total   = E_devices + E_ac                             (0 during a power outage)
```
Defaults: t = 1 h, T_ref = 24 °C, LF_ref = 0.50, k = 0.06, LF_min = 0.20, LF_max = 1.0, w = 0.5. Admins can change all of these, and every device's wattage, on the Energy settings page.

## 8. Test checklist (XAMPP)
Base URL: `http://localhost/studyspot/modules/room_conditions/`
1. `tests/db_test.php`: all ticks.
2. `tests/energy_test.php`: "all passed".
3. `pages/conditions.php`: 5 rooms, filters, search. Add `?dev_role=student|staff|admin` to switch roles in dev mode.
4. As staff/admin, open **Update conditions** on a card, change Wi-Fi, and the badge changes.
5. `pages/room_energy.php?room_id=1`: shows **1.84 kWh**. Change a device quantity or the AC set-point and the total updates. Open **How this is calculated** for the working.
6. As student: controls are disabled; save a temperature preference and the estimate updates.
7. `pages/admin_settings.php` as admin: change a wattage, then re-check a room's estimate. As student it returns 403.

# StudySpot – Check-in, Check-out & Occupancy (Person 3)

This folder is the check-in / check-out module. Students can:

- **check in** to a room by scanning its QR code, typing the 6-character code printed under it, or (where set up) using their phone's location
- **check out** when they leave, from the check-in page, Room details or *My check-ins*
- see a **live seat count** for every room, kept up to date by check-ins and check-outs
- see their **check-in log**: where they are now (with a timer), past visits and this week's totals

Staff can print a **QR code sheet** with one card per room.

Stack: HTML/CSS/JavaScript, PHP (PDO) and MySQL, the same as the rest of the project. The QR sheet loads the small `qrcodejs` library from cdnjs.

## Folder layout

```
checkin-checkout/
├── api/
│   ├── checkin.php       POST: check in (QR token, code or location)
│   ├── checkout.php      POST: check out
│   ├── status.php        GET: where the student is now + a room's live occupancy
│   ├── history.php       GET: the student's check-in log and weekly totals
│   ├── occupancy.php     GET: live occupancy of every room (public)
│   └── room-codes.php    GET: codes for the printable QR sheet (staff only)
├── includes/
│   ├── bootstrap.php     DB connection, session, JSON helpers
│   └── checkins.php      all check-in logic (reusable by other modules)
├── config/config.php     DB settings and options (or environment variables)
├── sql/
│   ├── 00_shared_tables_placeholder.sql   DEV ONLY: stand-in users/rooms tables
│   ├── 01_checkin_schema.sql              checkins + room_checkin_settings + room_occupancy view
│   └── 02_sample_data.sql                 DEV ONLY: sample rooms, codes and visits
├── tools/generate_codes.php   creates a code + QR token for every room
├── pages/
│   ├── check-in.html          the page a QR code opens (?room=1&t=<token>)
│   ├── my-checkins.html       current visit, timer, log, weekly totals
│   ├── qr-codes.html          printable QR code sheet (staff)
│   └── room-checkin-demo.html shows the check-in card as it will sit on Room details
└── assets/
    ├── css/checkin.css   colours are variables at the top
    └── js/               checkin-common.js + one script per page/widget
```

## Run it locally (XAMPP / WAMP)

1. Put the repo inside `htdocs` (XAMPP) or `www` (WAMP) and start Apache and MySQL.
2. In phpMyAdmin → **Import**, run these in order:
   `sql/00_shared_tables_placeholder.sql` → `sql/01_checkin_schema.sql` (select the `studyspot` database first) → `sql/02_sample_data.sql`.
3. Until Person 1's login is ready, pretend you're logged in as sample user 1: in `config/config.php`, replace the whole
   `'dev_user_id' => ...` setting with `'dev_user_id' => 1,`. **Set it back to `null` before the final merge.**
4. Open `http://localhost/<repo-folder>/checkin-checkout/pages/check-in.html` and type the code `RNK204`.

Sample codes: `RNK204` (The Reading Nook), `CDR101`, `WSS110`, `CMN100` (a full room, for testing), `MPL105`, `TTK004`.
For real use, run `php tools/generate_codes.php --regenerate` to replace them with random codes, then print `pages/qr-codes.html`.

## How checking in works

1. Each room has a secret **token** (inside its QR code) and a short **code** (printed under it), stored in `room_checkin_settings`.
2. Scanning the QR code with the phone's normal camera opens `check-in.html?room=<id>&t=<token>`. No scanner app is needed.
3. The student taps **Check in**. The server checks the token, then, in one database transaction:
   - locks the room so two students can't take the last seat at the same moment
   - refuses if the student is already checked in somewhere (they must check out first)
   - refuses if the room is full
   - records the visit and updates `rooms.current_occupancy`
4. **Check out** closes the visit and frees the seat.
5. A visit still open after **12 hours** (`max_visit_hours`) is closed automatically, so rooms never look full because of people who forgot to check out.

The database also enforces **one open visit per student** with a unique key, so even a double-tap can't create two visits.

**Location check-in** (optional): a room with `latitude`, `longitude` and `radius_m` in `room_checkin_settings` gets a *Use my location* button. The student must be within the radius (plus the phone's reported accuracy, capped at 50 m). Phones only share location on `https://` pages or `localhost`.

## API

All responses are JSON: `{"ok": true, "data": {...}}` or `{"ok": false, "error": "message"}`. POST requests must send JSON (`Content-Type: application/json`).

| Request | What it does |
|---|---|
| `POST api/checkin.php` `{"token":"..."}` / `{"code":"RNK204"}` / `{"room_id":1,"location":{"lat":..,"lng":..,"accuracy":..}}` | Checks in (201). Errors: wrong code (422), too far away (403), already checked in or room full (409) |
| `POST api/checkout.php` `{}` | Checks out; returns the visit and its length in minutes |
| `GET api/status.php[?room_id=1 \| ?t=<token> \| ?code=RNK204]` | The student's open visit, and that room's live occupancy |
| `GET api/history.php?limit=20` | The student's log, newest first, plus visits and minutes in the last 7 days |
| `GET api/occupancy.php[?room_id=1]` | Capacity, occupied, free seats and `is_full` for every room. No login needed |
| `GET api/room-codes.php` | Codes and tokens for the QR sheet. Staff only (`$_SESSION['is_admin']`) |

## Plugging into the other modules

**Room details page (Person 2):** add the "Your next focus session" card with

```html
<link rel="stylesheet" href="/checkin-checkout/assets/css/checkin.css">
<div data-checkin-room data-room-id="<?= (int) $room['id'] ?>"></div>
<script src="/checkin-checkout/assets/js/checkin-common.js"></script>
<script src="/checkin-checkout/assets/js/checkin-widget.js"></script>
```

**Room cards and dashboard (Person 2):** read live seats from the `room_occupancy` view (`SELECT occupied, free_seats FROM room_occupancy WHERE room_id = ?`), from `rooms.current_occupancy`, or from `GET api/occupancy.php`.

**Reviews (Person 5):** only students with a row in `checkins` for a room may review it. Person 5's module reads `checkins.user_id` and `checkins.room_id`.

**Login (Person 1):** after a successful login, set `$_SESSION['user_id'] = <users.id>;`, and `$_SESSION['is_admin'] = true;` for staff accounts (for the QR sheet).

## What this module needs from others

These columns are in `sql/00_shared_tables_placeholder.sql` as stand-ins. If the agreed schema uses different names, update the queries in `includes/checkins.php`.

| Table (owner) | Columns used |
|---|---|
| `users` (Person 1) | `id` |
| `rooms` (Person 2) | `id`, `name`, `building`, `floor`, `room_type`, `capacity`, `current_occupancy` (this module keeps it up to date) |

**Not covered yet:** the meeting notes mention showing occupants' gender. That needs a `gender` column on `users` (Person 1). Once it exists, a gender breakdown can be added to `room_summary()` in `includes/checkins.php`.

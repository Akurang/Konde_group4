# StudySpot (integrated)

Campus study-room app built by five teammates (HTML/CSS/PHP/JS/MySQL).

| Area | Owner | Path |
|------|-------|------|
| Auth, profiles, preferences | Person 1 | `auth/` |
| Room listings & bookings | Person 2 | `rooms/` |
| Check-in / check-out / QR | Person 3 | `checkin-checkout/` |
| Conditions & energy | Person 4 | `modules/room_conditions/` |
| Reviews & recommendations | Person 5 | `reviews-recommendations/` |

Home: [`index.php`](index.php)  
Shared DB config: [`includes/config.php`](includes/config.php)  
Canonical SQL: [`sql/`](sql/)

## Setup (XAMPP)

1. Start **Apache** and **MySQL**.
2. Import schema + seed (CLI or phpMyAdmin), in order:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/Konde_group4
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/01_users.sql
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/02_rooms_bookings.sql
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/03_checkins.sql
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/04_reviews.sql
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/05_room_conditions.sql
/Applications/XAMPP/xamppfiles/bin/mysql -u root < sql/06_seed.sql
```

3. Open http://localhost/Konde_group4/

Sample login: student ID **`10001`**, password **`password123`**  
Admin: student ID **`admin1`**, same password.

If your project folder name is not `Konde_group4`, set env `STUDYSPOT_APP_BASE` (or edit `includes/config.php` and `auth/config/config.php`).

## Smoke test checklist

1. Import `sql/01`–`06` on a fresh `studyspot` database.
2. Open `/Konde_group4/` → redirects to login when logged out.
3. Sign up or log in → lands on the home hub.
4. **Rooms** — list rooms, create a booking, cancel a booking.
5. **Check-in** — check in / out; room occupancy updates.
6. **Conditions** — view Wi‑Fi / lighting / power (admin can edit when role is admin).
7. **Reviews** — open recommendations; write a review after a prior check-in.
8. **Profile / Preferences** — edit name and study preferences.
9. Log out → protected pages ask you to log in again.

## Session contract (Person 1)

After login the app sets:

- `$_SESSION['user_id']` — `users.id`
- `$_SESSION['role']` — `student` | `staff` | `admin`
- `$_SESSION['is_admin']` — `true` when role is `admin`

Presence for occupancy and verified reviews uses Person 3’s `checkins` table (not booking status).

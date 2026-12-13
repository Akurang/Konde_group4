# StudySpot — Auth (Person 1)

User sign-up, login, profiles, and study preferences.

## What this module owns

| Table | Purpose |
|-------|---------|
| `users` | Student accounts (`id`, `student_id`, `full_name`, `password_hash`, `gender`, `role`, `created_at`) |
| `user_preferences` | Quiet/group, temperature, study time, accessibility flags |

Database name: **`studyspot`**

## Session contract (after login / sign-up)

Other modules should rely on these keys:

| Key | Type | Used by |
|-----|------|---------|
| `$_SESSION['user_id']` | int (`users.id`) | Persons 2, 3, 4, 5 |
| `$_SESSION['role']` | `student` \| `staff` \| `admin` | Person 4 |
| `$_SESSION['is_admin']` | bool (`true` when role is `admin`) | Person 3 QR admin |
| `$_SESSION['full_name']` | string | convenience |
| `$_SESSION['student_id']` | string | convenience |

## Setup (XAMPP)

1. Start **Apache** and **MySQL**.
2. Import SQL (phpMyAdmin → Import, or CLI):

```bash
mysql -u root < auth/sql/01_auth_schema.sql
mysql -u root < auth/sql/02_sample_data.sql
```

3. Open:

- http://localhost/Konde_group4/auth/pages/signup.php
- http://localhost/Konde_group4/auth/pages/login.php

Sample accounts (password **`password123`**):

| student_id | name | role |
|------------|------|------|
| 10001 | Alex Mensah | student |
| 10002 | Maya Kumi | student |
| admin1 | StudySpot Admin | admin |

## Pages

| Page | Path |
|------|------|
| Sign up (+ preferences step) | `auth/pages/signup.php` |
| Log in | `auth/pages/login.php` |
| Log out | `auth/pages/logout.php` |
| Profile | `auth/pages/profile.php` |
| Preferences | `auth/pages/preferences.php` |

## JSON APIs

Envelope: `{ "ok": true, "data": ... }` or `{ "ok": false, "error": "..." }`

| Endpoint | Method | Notes |
|----------|--------|-------|
| `auth/api/register.php` | POST | Creates user + preferences, starts session |
| `auth/api/login.php` | POST | `{ student_id, password, next? }` |
| `auth/api/logout.php` | POST | Clears session |
| `auth/api/me.php` | GET / POST | Current user; POST updates profile |
| `auth/api/preferences.php` | GET / POST | Read / save preferences |

## How teammates should require login

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['user_id'])) {
    // redirect to /Konde_group4/auth/pages/login.php
}
$userId = (int) $_SESSION['user_id'];
```

Person 4 can keep using `$_SESSION['role']`.  
Person 3 can use `$_SESSION['is_admin']` for the QR sheet.

## Config

`auth/config/config.php` uses XAMPP defaults (`root` / empty password / `studyspot`).  
Override with env vars: `STUDYSPOT_DB_HOST`, `STUDYSPOT_DB_PORT`, `STUDYSPOT_DB_NAME`, `STUDYSPOT_DB_USER`, `STUDYSPOT_DB_PASS`.

## Integration notes

- This schema replaces the DEV placeholders in check-in / reviews `00_shared_tables_placeholder.sql` for `users` and `user_preferences`.
- Person 2 currently uses DB name `study_spot` (underscore) — align to `studyspot` when integrating.
- Person 4’s adapter expects `users.user_id` in places; this module uses `users.id`. Update `module_config.php` integration map to `id` when merging.

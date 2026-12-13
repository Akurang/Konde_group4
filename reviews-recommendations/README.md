# StudySpot – Reviews, Ratings & Recommendations (Person 5)

This folder is the reviews, ratings and recommendations module. Students can:

- rate a room from 1 to 5 stars and write a review (one review per room, which they can edit or delete)
- see a room's average rating, star breakdown and reviews ("What students are saying" on Room details)
- see their own reviews on a **My reviews** page
- get **Recommended for you** rooms based on their study preferences, ratings and free seats

Stack: HTML/CSS/JavaScript, PHP (PDO) and MySQL, the same as the rest of the project. No libraries or build step are needed.

## Folder layout

```
reviews-recommendations/
├── api/
│   ├── reviews.php           GET / POST / DELETE reviews (JSON)
│   └── recommendations.php   GET ranked rooms for the logged-in student
├── includes/
│   ├── bootstrap.php         DB connection, session, JSON helpers
│   ├── reviews.php           review queries (reusable by other modules)
│   └── recommendations.php   scoring logic
├── config/config.php         DB settings (or environment variables)
├── sql/
│   ├── 00_shared_tables_placeholder.sql   DEV ONLY: stand-in users/rooms/checkins tables
│   ├── 01_reviews_schema.sql              reviews table + room_rating_summary view
│   └── 02_sample_data.sql                 DEV ONLY: sample rooms/reviews from the Figma
├── pages/
│   ├── recommendations.html  "Recommended for you"
│   ├── my-reviews.html       sidebar "Reviews" page
│   ├── write-review.html     write / edit a review (?room_id=1)
│   └── room-reviews-demo.html  shows the reviews card as it will sit on Room details
└── assets/
    ├── css/reviews.css       colours are variables at the top, so they're easy to change
    └── js/                   reviews-common.js + one script per page/widget
```

## Run it locally (XAMPP / WAMP)

1. Put the repo inside `htdocs` (XAMPP) or `www` (WAMP) and start Apache and MySQL.
2. In phpMyAdmin → **Import**, run these in order:
   `sql/00_shared_tables_placeholder.sql` → `sql/01_reviews_schema.sql` (select the `studyspot` database first) → `sql/02_sample_data.sql`.
3. Until Person 1's login is ready, pretend you're logged in as sample user 1: in `config/config.php`, replace the whole
   `'dev_user_id' => ...` setting with `'dev_user_id' => 1,`. **Set it back to `null` before the final merge.**
4. Open `http://localhost/<repo-folder>/reviews-recommendations/pages/recommendations.html`.

Person 3's check-in module uses the same `users`, `rooms` and `checkins` tables. Both modules' SQL files can be run in any order, into the same database.

Default DB login is `root` with an empty password on `127.0.0.1`, database `studyspot`. Change it in `config/config.php` or with the environment variables `STUDYSPOT_DB_HOST`, `STUDYSPOT_DB_PORT`, `STUDYSPOT_DB_NAME`, `STUDYSPOT_DB_USER`, `STUDYSPOT_DB_PASS`.

## API

All responses are JSON: `{"ok": true, "data": {...}}` or `{"ok": false, "error": "message"}`. POST and DELETE requests must send JSON (`Content-Type: application/json`).

| Request | What it does |
|---|---|
| `GET api/reviews.php?room_id=1&limit=20&offset=0` | Room's rating summary (`avg_rating`, `review_count`, `verified_count`, 5→1 `distribution`), newest reviews, the viewer's own review, and whether they can review |
| `GET api/reviews.php?mine=1` | All reviews by the logged-in student, with room details |
| `POST api/reviews.php` `{"room_id":1,"rating":5,"comment":"..."}` | Creates the review (201), or updates it if the student already reviewed that room (200) |
| `DELETE api/reviews.php` `{"id":12}` | Deletes one of the student's own reviews |
| `GET api/recommendations.php?limit=5` | Rooms ranked for the student, each with a `score` (0–100) and `reasons` |

Rules: ratings are whole numbers from 1 to 5; comments are optional, up to 1000 characters. A student can only review a room they have checked in to (`require_checkin_to_review` in the config). Reviews from students who checked in are marked **Verified visit**. Names are shown as "Maya K.", never in full.

## How recommendations are scored (out of 100)

| Factor | Points |
|---|---|
| Room type matches preference (quiet / group) | 35 |
| Average student rating | 25 (no reviews yet = 12.5) |
| Share of seats free right now | 20 |
| Temperature matches preference | 10 |
| Number of reviews (up to 20) | 10 |

Full rooms are never recommended. Rooms that don't meet an accessibility need the student ticked (step-free, elevator, adjustable desk, low-sensory) are left out. Students who haven't set preferences get the best-rated rooms with free seats. The weights are constants at the top of `includes/recommendations.php`.

## Plugging into the other modules

**Room details page (Person 2):** add the reviews card with

```html
<link rel="stylesheet" href="/reviews-recommendations/assets/css/reviews.css">
<div data-room-reviews data-room-id="<?= (int) $room['id'] ?>"></div>
<script src="/reviews-recommendations/assets/js/reviews-common.js"></script>
<script src="/reviews-recommendations/assets/js/room-reviews-widget.js"></script>
```

**Room dashboard (Person 2):** add recommended rooms with `<div data-recommendations data-limit="3" data-room-link="/rooms/details.php?id={id}"></div>` and `recommendations-widget.js`. To show a rating on each room card, read the `room_rating_summary` view: `SELECT avg_rating, review_count FROM room_rating_summary WHERE room_id = ?`.

**Login (Person 1):** after a successful login, set `$_SESSION['user_id'] = <users.id>;`. This module reads only that.

## What I need from other modules

These are the columns this module reads. They're in `sql/00_shared_tables_placeholder.sql` as stand-ins. If the agreed schema uses different names, tell me and I'll update the queries (they're all in `includes/`).

| Table (owner) | Columns used |
|---|---|
| `users` (Person 1) | `id`, `full_name` |
| `user_preferences` (Person 1) | `user_id`, `room_type` (quiet/group), `temperature` (cool/comfortable/warm), `needs_step_free`, `needs_elevator`, `needs_adjustable_desk`, `needs_low_sensory` |
| `rooms` (Person 2) | `id`, `name`, `building`, `floor`, `room_type`, `capacity`, `current_occupancy`, `temperature`, `photo_url`, `is_step_free`, `has_elevator`, `has_adjustable_desk`, `is_low_sensory` |
| `checkins` (Person 3) | `user_id`, `room_id` |

`rooms.current_occupancy` should be updated by Person 3's check-in/check-out. A room's `temperature` category could come from Person 4's room conditions instead, if that's where the team stores it.

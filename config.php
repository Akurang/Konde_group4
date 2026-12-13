<?php
define('DEBUG', true);   // set to false when the site goes live
date_default_timezone_set('Africa/Accra');
session_start();

$pdo = new PDO('mysql:host=localhost;dbname=study_spot;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

define('MAX_PER_DAY', 3);        // max bookings per student per day
define('GRACE_MIN', 10);         // minutes after start before a no-show is released
define('CAMPUS_LAT', 5.7600);    // PLACEHOLDER: check on Google Maps and adjust
define('CAMPUS_LNG', -0.2196);
define('CAMPUS_RADIUS_M', 600);  // used when a room has no own coordinates
define('ROOM_RADIUS_M', 60);     // used when a room has lat/lng set

// Person 1's login should set $_SESSION['user_id']. Until then we use student 1 for testing.
function student_id() { return $_SESSION['user_id'] ?? 1; }

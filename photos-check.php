<?php
// Shows which photo folder each room picked up. Open it in the browser, then delete this file.
require 'config.php'; require 'functions.php';
$rooms = q("SELECT room_id, name FROM rooms ORDER BY name")->fetchAll();
$used = [];
echo '<meta charset="utf-8"><body style="font:15px system-ui;padding:20px"><h2>Photo check</h2><table cellpadding="6" border="1" style="border-collapse:collapse"><tr><th>Room in database</th><th>Folder used</th><th>Photos</th></tr>';
foreach ($rooms as $r) {
    $d = room_dir($r['room_id'], $r['name']); if ($d !== null) $used[$d] = 1;
    $n = count(room_photos($r['room_id'], $r['name']));
    echo '<tr style="background:' . ($n ? '#e8f6ec' : '#fde8e8') . '"><td>' . htmlspecialchars($r['name']) . '</td><td>' . htmlspecialchars($d ?? 'none found') . '</td><td>' . $n . '</td></tr>';
}
echo '</table><h3>Folders no room is using</h3><ul>';
foreach (photo_dirs() as $d) if (!isset($used[$d])) echo '<li>' . htmlspecialchars($d) . '</li>';
echo '</ul>';

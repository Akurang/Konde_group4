<?php
/**
 * components/condition_badges.php
 * Embeddable widget for OTHER members' pages (e.g. the room details page).
 *
 *   require_once __DIR__ . '/../room_conditions/components/condition_badges.php';
 *   rc_render_condition_badges($roomId);
 *
 * The host page must also load  room_conditions/assets/css/rc-styles.css
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

function rc_render_condition_badges(int $roomId): void
{
    rc_ensure_room_rows($roomId);
    $st = rc_db()->prepare('SELECT wifi_status, lighting_status, power_status FROM rc_room_conditions WHERE room_id = ?');
    $st->execute([$roomId]);
    $c = $st->fetch();
    if (!$c) { return; }
    $items = [
        'wifi'     => ['Wi-Fi', 'wifi', $c['wifi_status']],
        'lighting' => ['Lighting', 'bulb', $c['lighting_status']],
        'power'    => ['Electricity', 'bolt', $c['power_status']],
    ];
    echo '<div class="rc-badges">';
    foreach ($items as $type => [$label, $icon, $value]) {
        [$text, $cls] = rc_status_meta($type, $value);
        echo '<span class="rc-badge ' . rc_h($cls) . '">' . rc_icon($icon, 14)
            . '<span class="rc-badge-label">' . rc_h($label) . ': </span><strong>' . rc_h($text) . '</strong></span>';
    }
    echo '</div>';
}

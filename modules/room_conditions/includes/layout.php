<?php
/** includes/layout.php - page shell (sidebar, header) and small UI helpers shared by pages and the badge component. */
declare(strict_types=1);

function rc_h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** URL path of the module root (parent of pages/ and api/), e.g. /studyspot/modules/room_conditions */
function rc_base_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return rtrim(dirname(dirname($script)), '/');
}

function rc_icon(string $name, int $size = 16): string
{
    $paths = [
        'wifi'  => '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>',
        'bulb'  => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z"/>',
        'bolt'  => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'grid'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'cog'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'back'  => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
    ];
    return '<span class="rc-icon"><svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size
        . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg></span>';
}

/** @return array [label, css class] for a condition value */
function rc_status_meta(string $type, string $value): array
{
    $map = [
        'wifi'     => ['good' => ['Good', 'good'], 'average' => ['Average', 'warn'], 'poor' => ['Poor', 'bad']],
        'lighting' => ['good' => ['Good', 'good'], 'poor' => ['Poor', 'bad']],
        'power'    => ['available' => ['Available', 'good'], 'outage' => ['Power Outage', 'bad']],
    ];
    return $map[$type][$value] ?? [ucfirst($value), 'warn'];
}

function rc_page_start(string $title, string $active = '', bool $adminOnly = false): void
{
    $cfg  = rc_config();
    $user = rc_current_user();
    $base = rc_base_url();

    if ($user === null) {
        http_response_code(401);
        header('Content-Type: text/html; charset=utf-8');
        echo '<p style="font-family:sans-serif;padding:2rem">Please <a href="' . rc_h($cfg['login_url']) . '">log in</a> to view room conditions.</p>';
        exit;
    }
    if ($adminOnly && !rc_is_admin($user)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<p style="font-family:sans-serif;padding:2rem">This page is for admins only. <a href="' . rc_h($base) . '/pages/conditions.php">Back to room conditions</a></p>';
        exit;
    }

    set_exception_handler(function (Throwable $e) use ($cfg) {
        error_log('[room_conditions] ' . $e);
        http_response_code(500);
        echo '<p style="font-family:sans-serif;padding:2rem">Something went wrong loading this page.'
            . (!empty($cfg['debug']) ? ' <code>' . rc_h($e->getMessage()) . '</code>' : ' Please try again.') . '</p>';
    });

    $boot = ['base' => $base, 'role' => $user['role'], 'userId' => $user['id'], 'canManage' => rc_can_manage($user)];
    header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= rc_h($title) ?> · StudySpot</title>
<link rel="stylesheet" href="<?= rc_h($base) ?>/assets/css/rc-styles.css">
</head>
<body>
<div class="rc-app<?= empty($cfg['show_chrome']) ? ' rc-embedded' : '' ?>">
<?php if (!empty($cfg['show_chrome'])): ?>
  <aside class="rc-side">
    <a class="rc-logo" href="<?= rc_h($cfg['app_home_url']) ?>"><span class="rc-logo-mark">S</span> StudySpot</a>
    <nav class="rc-nav" aria-label="Room conditions">
      <a href="<?= rc_h($base) ?>/pages/conditions.php" class="<?= $active === 'conditions' ? 'active' : '' ?>"><?= rc_icon('grid') ?> Room conditions</a>
      <a href="<?= rc_h($base) ?>/pages/room_energy.php" class="<?= $active === 'energy' ? 'active' : '' ?>"><?= rc_icon('bolt') ?> Energy estimate</a>
      <?php if (rc_is_admin($user)): ?>
      <a href="<?= rc_h($base) ?>/pages/admin_settings.php" class="<?= $active === 'admin' ? 'active' : '' ?>"><?= rc_icon('cog') ?> Energy settings</a>
      <?php endif; ?>
    </nav>
    <a class="rc-back" href="<?= rc_h($cfg['app_home_url']) ?>"><?= rc_icon('back') ?> Back to StudySpot</a>
    <?php if (!empty($user['dev'])): ?>
    <div class="rc-dev">Dev login: <strong><?= rc_h($user['role']) ?></strong><br>
      <a href="?dev_role=student">student</a> · <a href="?dev_role=staff">staff</a> · <a href="?dev_role=admin">admin</a></div>
    <?php endif; ?>
  </aside>
<?php endif; ?>
  <main class="rc-main" id="main">
<?php
    echo '<script>window.RC = ' . json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>' . "\n";
}

function rc_page_end(array $scripts = []): void
{
    $base = rc_base_url();
    echo "  </main>\n</div>\n";
    echo '<script src="' . rc_h($base) . '/assets/js/rc-common.js"></script>' . "\n";
    foreach ($scripts as $s) {
        echo '<script src="' . rc_h($base) . '/assets/js/' . rc_h($s) . '"></script>' . "\n";
    }
    echo "</body>\n</html>";
}

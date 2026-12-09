<?php
/** includes/bootstrap.php - require this ONE file from every page and endpoint. */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/EnergyCalculator.php';
require_once __DIR__ . '/../integration/auth_adapter.php';
require_once __DIR__ . '/../integration/rooms_adapter.php';
require_once __DIR__ . '/../integration/occupancy_adapter.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/layout.php';

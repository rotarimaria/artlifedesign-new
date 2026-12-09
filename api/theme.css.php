<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ald_theme.php';
header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo aldThemeCss(aldThemeRead());

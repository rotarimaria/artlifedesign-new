<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/clients.php';
ensureClientsSchema($pdo);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $clients = array_map(static fn (array $client): array => [
        'id' => (int) $client['id'],
        'name' => (string) $client['name'],
        'alt' => (string) ($client['alt_text'] ?: $client['name']),
        'src' => (string) $client['image_path'],
        'row' => (int) $client['row_number'],
        'x' => (float) ($client['logo_x'] ?? 50),
        'y' => (float) ($client['logo_y'] ?? 50),
        'zoom' => (float) ($client['logo_zoom'] ?? 1),
        'fit' => in_array((string)($client['logo_fit'] ?? 'contain'), ['contain','cover'], true) ? (string)$client['logo_fit'] : 'contain',
        'rotation' => (int) ($client['logo_rotation'] ?? 0),
    ], getClients($pdo, true));

    echo json_encode(['ok' => true, 'clients' => $clients],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Clients API: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'clients' => []], JSON_UNESCAPED_UNICODE);
}

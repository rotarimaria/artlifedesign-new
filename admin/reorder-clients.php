<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/clients.php';

requireAdmin();
ensureClientsSchema($pdo);
header('Content-Type: application/json; charset=utf-8');

$data = json_decode((string) file_get_contents('php://input'), true) ?: [];
$ids = $data['ids'] ?? null;
$row = max(1, min(2, (int) ($data['row'] ?? 0)));

if (!verifyCsrf($data['csrf'] ?? null) || !is_array($ids) || !$ids || !in_array($row, [1, 2], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
if (!$ids) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$pdo->beginTransaction();
try {
    // Modifică ordinea doar în rândul selectat. Logo-urile din celălalt rând nu sunt atinse.
    $check = $pdo->prepare('SELECT COUNT(*) FROM clients WHERE id = ? AND `row_number` = ?');
    $update = $pdo->prepare('UPDATE clients SET sort_order = ? WHERE id = ? AND `row_number` = ?');
    $order = 10;

    foreach ($ids as $id) {
        $check->execute([$id, $row]);
        if ((int) $check->fetchColumn() !== 1) {
            throw new RuntimeException('Logo invalid pentru rândul selectat.');
        }
        $update->execute([$order, $id, $row]);
        $order += 10;
    }

    $pdo->commit();
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false]);
}

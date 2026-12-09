<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Metodă neacceptată.');
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        throw new RuntimeException('Sesiunea a expirat. Reîncarcă pagina.');
    }

    $ids = json_decode((string)($_POST['ids'] ?? '[]'), true);
    if (!is_array($ids) || !$ids) {
        throw new RuntimeException('Ordinea serviciilor nu este validă.');
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));

    $existing = $pdo->query('SELECT id FROM services ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
    $existing = array_map('intval', $existing);

    if (count($ids) !== count($existing) || array_diff($ids, $existing) || array_diff($existing, $ids)) {
        throw new RuntimeException('Lista serviciilor s-a schimbat. Reîncarcă pagina și încearcă din nou.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE services SET sort_order = ? WHERE id = ?');

    foreach ($ids as $index => $id) {
        $stmt->execute([($index + 1) * 10, $id]);
    }

    $pdo->commit();

    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

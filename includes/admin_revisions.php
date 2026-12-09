<?php
declare(strict_types=1);

// Istoric simplu: se păstrează doar versiunea anterioară a fiecărui element.
function ensureAdminRevisions(PDO $pdo): void
{
    static $ready = false;
    if ($ready) return;
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_revisions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            entity_type VARCHAR(40) NOT NULL,
            entity_key VARCHAR(120) NOT NULL,
            snapshot LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_revision_entity (entity_type, entity_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $ready = true;
}

function saveAdminRevision(PDO $pdo, string $type, string $key, array $snapshot): void
{
    ensureAdminRevisions($pdo);
    $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Nu s-a putut crea versiunea anterioară.');
    }
    $stmt = $pdo->prepare(
        'INSERT INTO admin_revisions (entity_type, entity_key, snapshot)
         VALUES (:type, :key, :snapshot)
         ON DUPLICATE KEY UPDATE snapshot = VALUES(snapshot), created_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute(['type'=>$type, 'key'=>$key, 'snapshot'=>$json]);
}

function getAdminRevision(PDO $pdo, string $type, string $key): ?array
{
    ensureAdminRevisions($pdo);
    $stmt = $pdo->prepare('SELECT snapshot, created_at FROM admin_revisions WHERE entity_type=? AND entity_key=? LIMIT 1');
    $stmt->execute([$type, $key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $data = json_decode((string)$row['snapshot'], true);
    if (!is_array($data)) return null;
    return ['data'=>$data, 'created_at'=>(string)$row['created_at']];
}

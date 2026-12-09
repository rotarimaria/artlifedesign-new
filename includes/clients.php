<?php
declare(strict_types=1);

// Funcții pentru logo-urile clienților din carousel.
function ensureClientsSchema(PDO $pdo): void
{
    // Creează tabela dacă nu există. Dacă există dintr-o versiune mai veche,
    // adaugă doar coloanele lipsă, fără să șteargă datele existente.
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(160) NOT NULL,
        alt_text VARCHAR(255) NOT NULL DEFAULT '',
        image_path VARCHAR(500) NOT NULL,
        original_name VARCHAR(255) NOT NULL DEFAULT '',
        `row_number` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        logo_x DECIMAL(5,2) NOT NULL DEFAULT 50.00,
        logo_y DECIMAL(5,2) NOT NULL DEFAULT 50.00,
        logo_zoom DECIMAL(5,2) NOT NULL DEFAULT 1.00,
        logo_fit VARCHAR(12) NOT NULL DEFAULT 'contain',
        logo_rotation SMALLINT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $required = [
        'name' => "ALTER TABLE clients ADD COLUMN name VARCHAR(160) NOT NULL DEFAULT ''",
        'alt_text' => "ALTER TABLE clients ADD COLUMN alt_text VARCHAR(255) NOT NULL DEFAULT ''",
        'image_path' => "ALTER TABLE clients ADD COLUMN image_path VARCHAR(500) NOT NULL DEFAULT ''",
        'original_name' => "ALTER TABLE clients ADD COLUMN original_name VARCHAR(255) NOT NULL DEFAULT ''",
        'row_number' => "ALTER TABLE clients ADD COLUMN `row_number` TINYINT UNSIGNED NOT NULL DEFAULT 1",
        'sort_order' => "ALTER TABLE clients ADD COLUMN sort_order INT NOT NULL DEFAULT 0",
        'is_active' => "ALTER TABLE clients ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1",
        'logo_x' => "ALTER TABLE clients ADD COLUMN logo_x DECIMAL(5,2) NOT NULL DEFAULT 50.00",
        'logo_y' => "ALTER TABLE clients ADD COLUMN logo_y DECIMAL(5,2) NOT NULL DEFAULT 50.00",
        'logo_zoom' => "ALTER TABLE clients ADD COLUMN logo_zoom DECIMAL(5,2) NOT NULL DEFAULT 1.00",
        'logo_fit' => "ALTER TABLE clients ADD COLUMN logo_fit VARCHAR(12) NOT NULL DEFAULT 'contain'",
        'logo_rotation' => "ALTER TABLE clients ADD COLUMN logo_rotation SMALLINT NOT NULL DEFAULT 0",
    ];

    $columns = $pdo->query('SHOW COLUMNS FROM clients')->fetchAll(PDO::FETCH_COLUMN);
    $known = array_fill_keys(array_map('strval', $columns), true);
    foreach ($required as $column => $sql) {
        if (!isset($known[$column])) {
            $pdo->exec($sql);
        }
    }

    // Completează o ordine inițială doar pentru înregistrările fără ordine.
    $ids = $pdo->query('SELECT id FROM clients WHERE sort_order = 0 ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
    if ($ids) {
        $next = (int) $pdo->query('SELECT COALESCE(MAX(sort_order),0) FROM clients')->fetchColumn();
        $stmt = $pdo->prepare('UPDATE clients SET sort_order = ? WHERE id = ?');
        foreach ($ids as $id) {
            $next += 10;
            $stmt->execute([$next, (int)$id]);
        }
    }
}

function getClients(PDO $pdo, bool $activeOnly = false): array
{
    ensureClientsSchema($pdo);
    $sql = 'SELECT * FROM clients'
         . ($activeOnly ? ' WHERE is_active = 1' : '')
         . ' ORDER BY `row_number` ASC, sort_order ASC, id ASC';

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function deleteClientUpload(string $path): void
{
    if ($path === '' || !str_starts_with($path, 'uploads/clients/')) {
        return;
    }

    $file = dirname(__DIR__) . '/' . $path;
    if (is_file($file)) {
        @unlink($file);
    }
}

function saveClientUpload(array $file): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Selectează un logo.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Logo-ul nu s-a încărcat corect.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $original = trim((string) ($file['name'] ?? 'logo'));
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > 5 * 1024 * 1024) {
        throw new RuntimeException('Logo-ul trebuie să aibă maximum 5 MB.');
    }

    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/svg+xml' => 'svg',
        'application/svg+xml' => 'svg',
        'text/xml' => 'svg',
        'application/xml' => 'svg',
        'text/plain' => 'svg',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format neacceptat. Sunt acceptate SVG, PNG, JPG/JPEG, WEBP, GIF, AVIF și BMP.');
    }

    $ext = $allowed[$mime];
    if ($ext === 'svg') {
        $svg = file_get_contents($tmp);
        if ($svg === false || stripos($svg, '<svg') === false) {
            throw new RuntimeException('Fișierul SVG nu este valid.');
        }
        if (preg_match('/<\s*(script|foreignObject)\b|\bon\w+\s*=|javascript\s*:/i', $svg)) {
            throw new RuntimeException('SVG-ul conține elemente care nu sunt permise.');
        }
    }

    $dir = dirname(__DIR__) . '/uploads/clients';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nu s-a putut crea folderul uploads/clients.');
    }

    $name = 'client-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $dir . '/' . $name;

    if ($ext === 'svg') {
        if (file_put_contents($target, (string) file_get_contents($tmp)) === false) {
            throw new RuntimeException('Logo-ul nu a putut fi salvat.');
        }
    } elseif (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Logo-ul nu a putut fi salvat.');
    }

    return [
        'path' => 'uploads/clients/' . $name,
        'original_name' => mb_substr($original, 0, 255),
    ];
}

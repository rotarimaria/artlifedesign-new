<?php
declare(strict_types=1);

// Funcții comune pentru proiecte: categorii, taguri, upload și afișarea media.

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Se iau categoriile din serviciile active din BD.
function projectCategories(PDO $pdo): array
{
    require_once __DIR__ . '/services.php';

    try {
        $categories = serviceCategories($pdo);
        if ($categories) {
            return $categories;
        }
    } catch (Throwable) {
        // Se folosește lista de rezervă dacă serviciile nu pot fi citite.
    }

    return [
        'poligrafie' => 'Poligrafie',
        'volum' => 'Litere & Standuri',
        'posm' => 'P.O.S.M.',
        'auto' => 'Branding Auto',
        'laser' => 'Laser / Plotter',
    ];
}

function projectUploadDir(): string
{
    return dirname(__DIR__) . '/uploads/projects';
}

function ensureProjectUploadDir(): void
{
    $dir = projectUploadDir();

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nu s-a putut crea folderul pentru fișiere.');
    }
}

// Se curăță tagurile și se păstrează maximum 14.
function normalizeTags(string $tags): string
{
    $items = preg_split('/[,;\n]+/u', $tags) ?: [];
    $items = array_values(array_unique(array_filter(
        array_map('trim', $items),
        static fn(string $tag): bool => $tag !== ''
    )));

    return implode(', ', array_slice($items, 0, 14));
}

function clampFloat(float $value, float $min, float $max): float
{
    return max($min, min($max, $value));
}

function normalizeRotation(int $value): int
{
    $value %= 360;

    if ($value > 180) {
        $value -= 360;
    } elseif ($value < -180) {
        $value += 360;
    }

    return $value;
}

// Se normalizează poziția, zoomul, modul și rotirea.
function normalizeMediaDisplay(array $settings, int|string $key): array
{
    $fit = (string) ($settings['fit'][$key] ?? 'contain');

    return [
        'crop_x' => clampFloat((float) ($settings['x'][$key] ?? 50), 0, 100),
        'crop_y' => clampFloat((float) ($settings['y'][$key] ?? 50), 0, 100),
        'crop_zoom' => clampFloat((float) ($settings['zoom'][$key] ?? 1), 1, 3),
        'fit_mode' => in_array($fit, ['cover', 'contain'], true) ? $fit : 'contain',
        'rotation' => normalizeRotation((int) ($settings['rotation'][$key] ?? 0)),
    ];
}

function getProjectImages(int $projectId, PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM project_images
         WHERE project_id = :project_id
         ORDER BY is_primary DESC, sort_order ASC, id ASC'
    );
    $stmt->execute(['project_id' => $projectId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Se verifică tipul fișierului și limita lui.
function detectUploadedMedia(string $tmpPath): array
{
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

    $allowed = [
        'image/jpeg' => ['type' => 'image', 'ext' => 'jpg', 'max' => 8 * 1024 * 1024],
        'image/png' => ['type' => 'image', 'ext' => 'png', 'max' => 8 * 1024 * 1024],
        'image/webp' => ['type' => 'image', 'ext' => 'webp', 'max' => 8 * 1024 * 1024],
        'image/gif' => ['type' => 'image', 'ext' => 'gif', 'max' => 8 * 1024 * 1024],
        'video/mp4' => ['type' => 'video', 'ext' => 'mp4', 'max' => 80 * 1024 * 1024],
        'video/webm' => ['type' => 'video', 'ext' => 'webm', 'max' => 80 * 1024 * 1024],
        'video/quicktime' => ['type' => 'video', 'ext' => 'mov', 'max' => 80 * 1024 * 1024],
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException(
            'Format neacceptat. Folosește JPG, PNG, WEBP, GIF, MP4, WEBM sau MOV.'
        );
    }

    return $allowed[$mime];
}

// Se salvează maximum 4 imagini/video pentru proiect.
function saveUploadedProjectMedia(
    array $files,
    int $projectId,
    PDO $pdo,
    array $detailSettings = [],
    int $maxFiles = 4,
    array $cardSettings = []
): array {
    ensureProjectUploadDir();

    if (!isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total,
                COALESCE(MAX(sort_order), -1) + 1 AS next_order,
                MAX(is_primary) AS has_primary
         FROM project_images
         WHERE project_id = :project_id'
    );
    $stmt->execute(['project_id' => $projectId]);
    $info = $stmt->fetch(PDO::FETCH_ASSOC);

    $remaining = max(0, $maxFiles - (int) ($info['total'] ?? 0));
    $sortOrder = (int) ($info['next_order'] ?? 0);
    $hasPrimary = (int) ($info['has_primary'] ?? 0) === 1;

    if ($remaining === 0) {
        return [];
    }

    $insert = $pdo->prepare(
        'INSERT INTO project_images
            (project_id, image_path, alt_text, sort_order, is_primary,
             crop_x, crop_y, crop_zoom, fit_mode, media_type, rotation,
             card_crop_x, card_crop_y, card_crop_zoom, card_fit_mode, card_rotation)
         VALUES
            (:project_id, :image_path, :alt_text, :sort_order, :is_primary,
             :crop_x, :crop_y, :crop_zoom, :fit_mode, :media_type, :rotation,
             :card_crop_x, :card_crop_y, :card_crop_zoom, :card_fit_mode, :card_rotation)'
    );

    $saved = [];

    foreach ($files['name'] as $i => $originalName) {
        if (count($saved) >= $remaining) {
            break;
        }

        $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE || trim((string) $originalName) === '') {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                'Un fișier nu s-a încărcat corect. Verifică limita PHP pentru upload.'
            );
        }

        $tmp = (string) ($files['tmp_name'][$i] ?? '');
        $size = (int) ($files['size'][$i] ?? 0);
        $media = detectUploadedMedia($tmp);

        if ($size <= 0 || $size > $media['max']) {
            $limit = $media['type'] === 'video' ? '80 MB' : '8 MB';
            throw new RuntimeException("Fișierul depășește limita de {$limit}.");
        }

        $filename = sprintf(
            'project-%d-%s.%s',
            $projectId,
            bin2hex(random_bytes(8)),
            $media['ext']
        );

        if (!move_uploaded_file($tmp, projectUploadDir() . '/' . $filename)) {
            throw new RuntimeException('Fișierul nu a putut fi salvat.');
        }

        $detail = normalizeMediaDisplay($detailSettings, $i);
        $card = normalizeMediaDisplay($cardSettings, $i);
        $isPrimary = $hasPrimary ? 0 : 1;

        $insert->execute([
            'project_id' => $projectId,
            'image_path' => 'uploads/projects/' . $filename,
            'alt_text' => mb_substr(basename((string) $originalName), 0, 255),
            'sort_order' => $sortOrder++,
            'is_primary' => $isPrimary,
            'crop_x' => $detail['crop_x'],
            'crop_y' => $detail['crop_y'],
            'crop_zoom' => $detail['crop_zoom'],
            'fit_mode' => $detail['fit_mode'],
            'media_type' => $media['type'],
            'rotation' => $detail['rotation'],
            'card_crop_x' => $card['crop_x'],
            'card_crop_y' => $card['crop_y'],
            'card_crop_zoom' => $card['crop_zoom'],
            'card_fit_mode' => $card['fit_mode'],
            'card_rotation' => $card['rotation'],
        ]);

        $hasPrimary = true;
        $saved[(int) $i] = [
            'id' => (int) $pdo->lastInsertId(),
            'filename' => $filename,
        ];
    }

    return $saved;
}

// Se salvează separat ajustarea pentru modal și cardul mic.
function updateExistingProjectMediaDisplays(
    int $projectId,
    PDO $pdo,
    array $detailSettings,
    array $cardSettings = []
): void {
    if (!isset($detailSettings['x']) || !is_array($detailSettings['x'])) {
        return;
    }

    $update = $pdo->prepare(
        'UPDATE project_images
         SET crop_x = :crop_x,
             crop_y = :crop_y,
             crop_zoom = :crop_zoom,
             fit_mode = :fit_mode,
             rotation = :rotation,
             card_crop_x = :card_crop_x,
             card_crop_y = :card_crop_y,
             card_crop_zoom = :card_crop_zoom,
             card_fit_mode = :card_fit_mode,
             card_rotation = :card_rotation
         WHERE id = :id AND project_id = :project_id'
    );

    foreach ($detailSettings['x'] as $mediaId => $_) {
        $mediaId = (int) $mediaId;

        if ($mediaId <= 0) {
            continue;
        }

        $detail = normalizeMediaDisplay($detailSettings, $mediaId);
        $card = normalizeMediaDisplay($cardSettings, $mediaId);

        $update->execute([
            'crop_x' => $detail['crop_x'],
            'crop_y' => $detail['crop_y'],
            'crop_zoom' => $detail['crop_zoom'],
            'fit_mode' => $detail['fit_mode'],
            'rotation' => $detail['rotation'],
            'card_crop_x' => $card['crop_x'],
            'card_crop_y' => $card['crop_y'],
            'card_crop_zoom' => $card['crop_zoom'],
            'card_fit_mode' => $card['fit_mode'],
            'card_rotation' => $card['rotation'],
            'id' => $mediaId,
            'project_id' => $projectId,
        ]);
    }
}

// Se înlocuiește fișierul și se păstrează slotul și ajustările.
function replaceProjectMedia(
    int $mediaId,
    int $projectId,
    array $file,
    PDO $pdo
): void {
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error === UPLOAD_ERR_NO_FILE) {
        return;
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Fișierul nou nu s-a încărcat corect.');
    }

    $stmt = $pdo->prepare(
        'SELECT image_path FROM project_images
         WHERE id = :id AND project_id = :project_id LIMIT 1'
    );
    $stmt->execute(['id' => $mediaId, 'project_id' => $projectId]);
    $oldPath = $stmt->fetchColumn();

    if (!$oldPath) {
        throw new RuntimeException('Fișierul de înlocuit nu a fost găsit.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $media = detectUploadedMedia($tmp);

    if ($size <= 0 || $size > $media['max']) {
        $limit = $media['type'] === 'video' ? '80 MB' : '8 MB';
        throw new RuntimeException("Fișierul depășește limita de {$limit}.");
    }

    ensureProjectUploadDir();

    $filename = sprintf(
        'project-%d-%s.%s',
        $projectId,
        bin2hex(random_bytes(8)),
        $media['ext']
    );

    $target = projectUploadDir() . '/' . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Fișierul nou nu a putut fi salvat.');
    }

    try {
        $pdo->prepare(
            'UPDATE project_images
             SET image_path = :path, media_type = :type
             WHERE id = :id AND project_id = :project_id'
        )->execute([
            'path' => 'uploads/projects/' . $filename,
            'type' => $media['type'],
            'id' => $mediaId,
            'project_id' => $projectId,
        ]);
    } catch (Throwable $e) {
        @unlink($target);
        throw $e;
    }

    // Fișierul anterior se păstrează pentru funcția „Revino”.
}

function deleteProjectImageFile(string $mediaPath): void
{
    $file = projectUploadDir() . '/' . basename($mediaPath);

    if (is_file($file)) {
        @unlink($file);
    }
}

// Se șterge media și se alege automat altă media principală.
function deleteProjectImageById(int $mediaId, int $projectId, PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'SELECT image_path, is_primary FROM project_images
         WHERE id = :id AND project_id = :project_id LIMIT 1'
    );
    $stmt->execute(['id' => $mediaId, 'project_id' => $projectId]);
    $media = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$media) {
        return;
    }

    $pdo->prepare(
        'DELETE FROM project_images
         WHERE id = :id AND project_id = :project_id'
    )->execute(['id' => $mediaId, 'project_id' => $projectId]);

    // Fișierul eliminat din listă se păstrează pentru funcția „Revino”.

    if ((int) $media['is_primary'] !== 1) {
        return;
    }

    $next = $pdo->prepare(
        'SELECT id FROM project_images
         WHERE project_id = :project_id
         ORDER BY sort_order ASC, id ASC LIMIT 1'
    );
    $next->execute(['project_id' => $projectId]);
    $nextId = $next->fetchColumn();

    if ($nextId) {
        $pdo->prepare(
            'UPDATE project_images SET is_primary = 1 WHERE id = :id'
        )->execute(['id' => $nextId]);
    }
}

// Se setează media principală a proiectului.
function setPrimaryProjectImage(int $mediaId, int $projectId, PDO $pdo): void
{
    $check = $pdo->prepare(
        'SELECT 1 FROM project_images
         WHERE id = :id AND project_id = :project_id LIMIT 1'
    );
    $check->execute(['id' => $mediaId, 'project_id' => $projectId]);

    if (!$check->fetchColumn()) {
        return;
    }

    $pdo->prepare(
        'UPDATE project_images
         SET is_primary = (id = :id)
         WHERE project_id = :project_id'
    )->execute([
        'id' => $mediaId,
        'project_id' => $projectId,
    ]);
}
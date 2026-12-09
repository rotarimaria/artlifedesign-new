<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/services.php';
require_once __DIR__ . '/../../includes/admin_revisions.php';

requireAdmin();
ensureAdminRevisions($pdo);

$error = '';
$success = trim((string) ($_GET['success'] ?? ''));

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Se pregătește imaginea selectată pentru slotul cerut.
function uploadedImage(int $slot): ?array
{
    $error = $_FILES['images']['error'][$slot] ?? UPLOAD_ERR_NO_FILE;

    if ((int) $error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return [
        'name' => $_FILES['images']['name'][$slot] ?? '',
        'type' => $_FILES['images']['type'][$slot] ?? '',
        'tmp_name' => $_FILES['images']['tmp_name'][$slot] ?? '',
        'error' => $error,
        'size' => $_FILES['images']['size'][$slot] ?? 0,
    ];
}

// Se șterge doar un fișier încărcat pentru servicii.
function deleteServiceUpload(string $path): void
{
    if ($path === '' || !str_starts_with($path, 'uploads/homepage/')) {
        return;
    }

    $file = dirname(__DIR__, 2) . '/' . $path;

    if (is_file($file)) {
        @unlink($file);
    }
}

// Se normalizează valorile editorului de imagine.
function mediaValues(string $prefix): array
{
    $fit = (string) ($_POST["{$prefix}_fit"] ?? 'cover');

    return [
        'crop_x' => max(0, min(100, (float) ($_POST["{$prefix}_crop_x"] ?? 50))),
        'crop_y' => max(0, min(100, (float) ($_POST["{$prefix}_crop_y"] ?? 50))),
        'zoom' => max(1, min(3, (float) ($_POST["{$prefix}_zoom"] ?? 1))),
        'rotation' => max(-180, min(180, (int) ($_POST["{$prefix}_rotation"] ?? 0))),
        'fit' => in_array($fit, ['cover', 'contain'], true) ? $fit : 'cover',
    ];
}

// Se salvează sau se actualizează serviciul în BD.
function saveService(PDO $pdo, int $id): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $slug = $id > 0
        ? trim((string) ($_POST['slug'] ?? ''))
        : serviceSlug($name);

    if ($name === '' || $slug === '') {
        throw new RuntimeException('Numele serviciului este obligatoriu.');
    }

    $existing = null;

    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            throw new RuntimeException('Serviciul nu există.');
        }
    }

    $fields = [
        'slug' => $slug,
        'name' => $name,
        'card_title' => trim((string) ($_POST['card_title'] ?? '')),
        'card_text' => trim((string) ($_POST['card_text'] ?? '')),
        'detail_title' => trim((string) ($_POST['detail_title'] ?? '')),
        'detail_text' => trim((string) ($_POST['detail_text'] ?? '')),
        'examples' => trim((string) ($_POST['examples'] ?? '')),
        'btn_examples' => trim((string) ($_POST['btn_examples'] ?? 'Vezi exemple')),
        'btn_quote' => trim((string) ($_POST['btn_quote'] ?? 'Solicită o ofertă')),
        'sort_order' => $id > 0
            ? (int) ($_POST['sort_order'] ?? ($existing['sort_order'] ?? 0))
            : (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM services')->fetchColumn(),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];

    $filesToDelete = [];
    $firstImageUploaded = false;

    for ($i = 1; $i <= 3; $i++) {
        $oldPath = (string) ($existing["image{$i}"] ?? '');
        $fields["image{$i}"] = $oldPath;

        $file = uploadedImage($i);
        $delete = (string) ($_POST['delete_image'][$i] ?? '') === '1';

        if ($file) {
            $newPath = saveServiceUpload($file);
            $fields["image{$i}"] = $newPath;

            if ($oldPath !== '' && $oldPath !== $newPath) {
                $filesToDelete[] = $oldPath;
            }

            if ($i === 1) {
                $firstImageUploaded = true;
            }
        } elseif ($delete) {
            $fields["image{$i}"] = '';

            if ($oldPath !== '') {
                $filesToDelete[] = $oldPath;
            }
        }

        $detail = mediaValues("image{$i}");

        if ($delete && !$file) {
            $detail = [
                'crop_x' => 50,
                'crop_y' => 50,
                'zoom' => 1,
                'rotation' => 0,
                'fit' => 'cover',
            ];
        }

        $fields["image{$i}_crop_x"] = $detail['crop_x'];
        $fields["image{$i}_crop_y"] = $detail['crop_y'];
        $fields["image{$i}_zoom"] = $detail['zoom'];
        $fields["image{$i}_rotation"] = $detail['rotation'];
        $fields["image{$i}_fit"] = $detail['fit'];
    }

    // Prima imagine are o ajustare separată pentru cardul mic.
    $card = mediaValues('image1_card');
    $deleteFirst = (string) ($_POST['delete_image'][1] ?? '') === '1';

    if ($deleteFirst && !$firstImageUploaded) {
        $card = [
            'crop_x' => 50,
            'crop_y' => 50,
            'zoom' => 1,
            'rotation' => 0,
            'fit' => 'cover',
        ];
    }

    $fields['image1_card_crop_x'] = $card['crop_x'];
    $fields['image1_card_crop_y'] = $card['crop_y'];
    $fields['image1_card_zoom'] = $card['zoom'];
    $fields['image1_card_rotation'] = $card['rotation'];
    $fields['image1_card_fit'] = $card['fit'];

    if ($id > 0) {
        saveAdminRevision($pdo, 'service', (string)$id, $existing ?: []);
        $set = implode(', ', array_map(
            static fn (string $key): string => "{$key} = :{$key}",
            array_keys($fields)
        ));

        $fields['id'] = $id;
        $pdo->prepare("UPDATE services SET {$set} WHERE id = :id")->execute($fields);
    } else {
        $columns = implode(', ', array_keys($fields));
        $values = implode(', ', array_map(
            static fn (string $key): string => ":{$key}",
            array_keys($fields)
        ));

        $pdo->prepare("INSERT INTO services ({$columns}) VALUES ({$values})")
            ->execute($fields);
    }

    // Dacă denumirea serviciului se schimbă, proiectele din aceeași categorie rămân sincronizate.
    $pdo->prepare('UPDATE projects SET service = ? WHERE category = ?')->execute([$name, $slug]);

    // Fișierele anterioare se păstrează pentru funcția simplă „Revino”.
}

// Se elimină serviciul doar dacă nu are proiecte asociate.
function deleteService(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        throw new RuntimeException('Serviciul nu există.');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE category = ?');
    $stmt->execute([(string) $service['slug']]);

    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuntimeException(
            'Serviciul are proiecte asociate. Mută sau șterge proiectele mai întâi.'
        );
    }

    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);

    for ($i = 1; $i <= 3; $i++) {
        deleteServiceUpload((string) ($service["image{$i}"] ?? ''));
    }
}


// Se restaurează ultima versiune a unui serviciu.
function restoreService(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    $revision = getAdminRevision($pdo, 'service', (string)$id);
    if (!$current || !$revision) {
        throw new RuntimeException('Nu există o versiune anterioară pentru acest serviciu.');
    }

    $old = $revision['data'];
    saveAdminRevision($pdo, 'service', (string)$id, $current);

    $allowed = [
        'slug','name','card_title','card_text','detail_title','detail_text','examples',
        'btn_examples','btn_quote','image1','image1_crop_x','image1_crop_y','image1_zoom',
        'image1_rotation','image1_fit','image1_card_crop_x','image1_card_crop_y',
        'image1_card_zoom','image1_card_rotation','image1_card_fit','image2','image2_crop_x',
        'image2_crop_y','image2_zoom','image2_rotation','image2_fit','image3','image3_crop_x',
        'image3_crop_y','image3_zoom','image3_rotation','image3_fit','sort_order','is_active'
    ];
    $fields = [];
    foreach ($allowed as $key) {
        if (array_key_exists($key, $old)) $fields[$key] = $old[$key];
    }
    if (!$fields) throw new RuntimeException('Versiunea anterioară nu este validă.');
    $set = implode(', ', array_map(static fn(string $key): string => "{$key} = :{$key}", array_keys($fields)));
    $fields['id'] = $id;
    $pdo->prepare("UPDATE services SET {$set} WHERE id = :id")->execute($fields);
}

// Se procesează formularul de servicii.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesiunea a expirat.';
    } else {
        try {
            $id = (int) ($_POST['id'] ?? 0);
            $action = (string) ($_POST['action'] ?? 'save');

            if ($action === 'undo') {
                restoreService($pdo, $id);
                $message = 'Serviciul a revenit la versiunea anterioară.';
            } elseif ($action === 'delete') {
                deleteService($pdo, $id);
                $message = 'Serviciul a fost eliminat.';
            } else {
                saveService($pdo, $id);
                $message = 'Serviciile au fost actualizate.';
            }

            header('Location: services.php?success=' . rawurlencode($message));
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$services = getServices($pdo);

// Se afișează un slot pentru imaginea serviciului.
function mediaCard(array $service, int $index): void
{
    $src = (string) ($service["image{$index}"] ?? '');

    $detail = [
        'x' => (string) ($service["image{$index}_crop_x"] ?? '50'),
        'y' => (string) ($service["image{$index}_crop_y"] ?? '50'),
        'zoom' => (string) ($service["image{$index}_zoom"] ?? '1'),
        'rotation' => (string) ($service["image{$index}_rotation"] ?? '0'),
        'fit' => (string) ($service["image{$index}_fit"] ?? 'cover'),
    ];

    $card = $index === 1 ? [
        'x' => (string) ($service['image1_card_crop_x'] ?? $detail['x']),
        'y' => (string) ($service['image1_card_crop_y'] ?? $detail['y']),
        'zoom' => (string) ($service['image1_card_zoom'] ?? $detail['zoom']),
        'rotation' => (string) ($service['image1_card_rotation'] ?? $detail['rotation']),
        'fit' => (string) ($service['image1_card_fit'] ?? $detail['fit']),
    ] : null;
?>
<article class="media-card" data-media-card data-slot="<?= $index ?>">
    <div class="media-card-head">
        <strong>Imagine <?= $index ?></strong>

        <div class="media-card-buttons">
            <?php if ($index === 1): ?>
                <button class="mini-btn" type="button" data-adjust-media="card">Card mic</button>
                <button class="mini-btn" type="button" data-adjust-media="detail">Detalii</button>
            <?php else: ?>
                <button class="mini-btn" type="button" data-adjust-media="detail">Ajustează</button>
            <?php endif; ?>

            <button
                class="mini-btn media-delete-btn"
                type="button"
                data-delete-media
                <?= $src === '' ? 'hidden' : '' ?>
            >
                Șterge
            </button>
        </div>
    </div>

    <div class="media-preview service-drop-zone" data-media-preview data-drop-zone tabindex="0" role="button" aria-label="Adaugă sau schimbă imaginea">
        <img
            <?= $src !== '' ? 'src="../../' . h($src) . '"' : '' ?>
            alt=""
            data-preview-element
            style="
                --crop-x:<?= h($detail['x']) ?>%;
                --crop-y:<?= h($detail['y']) ?>%;
                --crop-zoom:<?= h($detail['zoom']) ?>;
                --crop-rotation:<?= h($detail['rotation']) ?>deg;
                --crop-fit:<?= h($detail['fit']) ?>;
            "
        >
    </div>

    <div class="media-card-foot">
        <label class="upload-btn">
            Schimbă imaginea
            <input
                type="file"
                name="images[<?= $index ?>]"
                accept="image/*"
                data-media-input
            >
        </label>

        <small data-file-name><?= h(basename($src)) ?></small>
    </div>

    <input type="hidden" name="delete_image[<?= $index ?>]" value="0" data-delete-input>

    <input type="hidden" name="image<?= $index ?>_crop_x" value="<?= h($detail['x']) ?>" data-meta="detail_crop_x">
    <input type="hidden" name="image<?= $index ?>_crop_y" value="<?= h($detail['y']) ?>" data-meta="detail_crop_y">
    <input type="hidden" name="image<?= $index ?>_zoom" value="<?= h($detail['zoom']) ?>" data-meta="detail_zoom">
    <input type="hidden" name="image<?= $index ?>_rotation" value="<?= h($detail['rotation']) ?>" data-meta="detail_rotation">
    <input type="hidden" name="image<?= $index ?>_fit" value="<?= h($detail['fit']) ?>" data-meta="detail_fit">

    <?php if ($index === 1): ?>
        <input type="hidden" name="image1_card_crop_x" value="<?= h($card['x']) ?>" data-meta="card_crop_x">
        <input type="hidden" name="image1_card_crop_y" value="<?= h($card['y']) ?>" data-meta="card_crop_y">
        <input type="hidden" name="image1_card_zoom" value="<?= h($card['zoom']) ?>" data-meta="card_zoom">
        <input type="hidden" name="image1_card_rotation" value="<?= h($card['rotation']) ?>" data-meta="card_rotation">
        <input type="hidden" name="image1_card_fit" value="<?= h($card['fit']) ?>" data-meta="card_fit">
    <?php endif; ?>
</article>
<?php
}
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Servicii | ArtLife Admin</title>

<?php require __DIR__ . '/../_admin_styles.php'; ?>
<link rel="stylesheet" href="style.css?v=70">

<style>
.services-admin{width:min(var(--admin-content),calc(100% - (var(--admin-gutter) * 2)));margin:auto;padding:32px 0 100px}
.service-form{margin-top:14px;padding:18px;border:1px solid var(--border);border-radius:16px;background:var(--panel);transition:border-color .18s ease,opacity .18s ease}
.service-form summary{cursor:pointer;font-weight:600}
.services-sort-list{display:grid;gap:12px}
.services-sort-list .service-form{margin-top:0}
.service-sort-summary{display:flex;align-items:center;gap:10px;min-height:42px}
.service-sort-handle{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:1px solid var(--border);border-radius:10px;color:var(--muted);cursor:grab;user-select:none;touch-action:none;font-size:18px;line-height:1}
.service-sort-handle:active{cursor:grabbing}
.service-sort-name{flex:1;min-width:0}
.service-sort-position{font-size:12px;color:var(--muted);font-weight:500}
.service-form.is-dragging{opacity:.45}
.service-form.is-drag-over{border-color:var(--accent)}
.service-sort-status{min-height:20px;margin:10px 2px 0;color:var(--muted);font-size:13px}
.service-sort-status.is-success{color:var(--accent)}
.service-sort-status.is-error{color:#ff8c8c}
.service-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px}
.service-fields label{display:grid;gap:6px}
.service-fields label.full{grid-column:1/-1}
.service-fields textarea{min-height:90px}
.service-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:14px}
.add-service{margin-bottom:22px}

/* Butoanele imaginilor */
.media-card-buttons{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.media-delete-btn{color:#ff8c8c}
.media-delete-btn:hover{border-color:#ff8c8c!important;color:#fff}

@media(max-width:700px){
  .service-fields{grid-template-columns:1fr}
  .service-fields label.full{grid-column:auto}
}

/* v66: imagini servicii mai simplu de adăugat și ajustat */
.service-media-grid{gap:12px!important}
.service-media-grid .media-card{position:relative;border-radius:16px!important;transition:border-color .18s ease,transform .18s ease}
.service-media-grid .media-card:hover{border-color:rgba(220,220,223,.38)!important;transform:translateY(-1px)}
.service-media-grid .media-preview{border-radius:0;background:#040407}
.service-media-grid .media-preview::after{content:"Schimbă / ajustează imaginea";position:absolute;inset:0;z-index:5;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(4,4,7,.58);color:#fff;font-size:13px;font-weight:700;opacity:0;transition:opacity .2s ease;pointer-events:none}
.service-media-grid .media-card:hover .media-preview::after{opacity:1}
.service-media-grid .media-card:hover .media-preview img{filter:brightness(.72);transform:translate(calc(50% - var(--crop-x,50%)),calc(50% - var(--crop-y,50%))) rotate(var(--crop-rotation,0deg)) scale(calc(var(--crop-zoom,1) * 1.02))}
.service-media-grid .media-card-head{min-height:48px;padding:10px 12px}
.service-media-grid .media-card-foot{padding:10px 12px}
.service-media-grid .upload-btn{background:rgba(220,220,223,.07);border-color:rgba(220,220,223,.25);font-weight:600}
.service-media-grid .media-card:not(:has(img[src])){border-style:dashed}
.service-media-grid .media-card:not(:has(img[src])) .media-preview::before{content:"+ Adaugă imagine";position:absolute;inset:0;display:grid;place-items:center;color:var(--green);font-size:15px;font-weight:700}
@media(max-width:780px){.service-media-grid .media-preview::after{display:none}.service-media-grid .media-card:hover{transform:none}}

/* v68: încărcare comodă prin drag & drop pentru imaginile serviciilor */
.service-drop-zone{position:relative;outline:none;transition:border-color .18s ease,background .18s ease,box-shadow .18s ease}
.service-drop-zone.is-drag-over{background:rgba(220,220,223,.07)!important;box-shadow:inset 0 0 0 2px rgba(220,220,223,.72)}
.service-drop-zone.is-drag-over::after{content:"Eliberează imaginea aici"!important;opacity:1!important;background:rgba(6,6,9,.78)!important;color:var(--green)!important}
.service-media-grid .media-card:not(:has(img[src])) .service-drop-zone::before{content:"Trage imaginea aici\A sau apasă pentru a selecta"!important;white-space:pre-line;text-align:center;line-height:1.55;padding:20px}
.service-drop-zone:focus-visible{box-shadow:inset 0 0 0 2px rgba(220,220,223,.72)}

</style>

<style>
/* v71 - zona goală pentru imagine rămâne curată, fără text ajutător */
.service-media-grid .media-card:not(:has(img[src])) .service-drop-zone::before{content:none!important;display:none!important}
</style>
</head>
<body>

<header class="topbar admin-fixed-bar">
  <div class="admin-fixed-left">
    <a class="admin-back" href="index.php" aria-label="Înapoi">←</a>
    <a class="brand admin-text-brand" href="../index.php">ArtLife <span>Admin</span></a>
  </div>
  <div class="top-actions">
    <a class="btn btn-ghost" href="../../index.html" target="_blank" rel="noopener">Vezi site-ul ↗</a>
    <a class="btn btn-ghost" href="../logout.php">Ieșire</a>
  </div>
</header>

<main class="services-admin">
    <span class="eyebrow">Servicii</span>
    <h1>Servicii</h1>
    

    <?php if ($success !== ''): ?>
        <div class="notice"><?= h($success) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-box"><?= h($error) ?></div>
    <?php endif; ?>

    <input type="hidden" id="serviceReorderCsrf" value="<?= h(csrfToken()) ?>">
    <div class="service-sort-status" id="serviceSortStatus" aria-live="polite"></div>

    <details class="service-form add-service">
        <summary>+ Adaugă serviciu nou</summary>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="is_active" value="1">

            <div class="service-fields">
                <label>
                    <span>Nume serviciu</span>
                    <input name="name" required>
                </label>

                <label class="full">
                    <span>Titlu card</span>
                    <input name="card_title">
                </label>

                <label class="full">
                    <span>Descriere card</span>
                    <textarea name="card_text"></textarea>
                </label>

                <label class="full">
                    <span>Titlu detalii</span>
                    <input name="detail_title">
                </label>

                <label class="full">
                    <span>Descriere detalii</span>
                    <textarea name="detail_text"></textarea>
                </label>

                <label class="full">
                    <span>4 puncte principale — câte unul pe rând</span>
                    <textarea name="examples"></textarea>
                </label>
            </div>

            <div class="service-media-grid media-grid">
                <?php for ($i = 1; $i <= 3; $i++) mediaCard([], $i); ?>
            </div>

            <div class="service-actions">
                <button class="btn btn-primary" type="submit" name="action" value="save">
                    Adaugă serviciul
                </button>
            </div>
        </form>
    </details>

    <div class="services-sort-list" id="servicesSortList">
    <?php foreach ($services as $index => $service): ?>
        <details class="service-form" data-service-sort-item data-service-id="<?= (int) $service['id'] ?>">
            <summary class="service-sort-summary">
                <span class="service-sort-handle" data-service-drag-handle title="Mută serviciul" aria-label="Mută serviciul">⠿</span>
                <span class="service-sort-name"><?= h((string) $service['name']) ?></span>
                <span class="service-sort-position" data-service-position><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
            </summary>

            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
                <input type="hidden" name="slug" value="<?= h((string) $service['slug']) ?>">
                <input type="hidden" name="sort_order" value="<?= (int) $service['sort_order'] ?>">

                <div class="service-fields">
                    <label>
                        <span>Nume serviciu</span>
                        <input name="name" value="<?= h((string) $service['name']) ?>">
                    </label>

                    <label class="full">
                        <span>Titlu card</span>
                        <input name="card_title" value="<?= h((string) $service['card_title']) ?>">
                    </label>

                    <label class="full">
                        <span>Descriere card</span>
                        <textarea name="card_text"><?= h((string) $service['card_text']) ?></textarea>
                    </label>

                    <label class="full">
                        <span>Titlu detalii</span>
                        <input name="detail_title" value="<?= h((string) $service['detail_title']) ?>">
                    </label>

                    <label class="full">
                        <span>Descriere detalii</span>
                        <textarea name="detail_text"><?= h((string) $service['detail_text']) ?></textarea>
                    </label>

                    <label class="full">
                        <span>4 puncte principale — câte unul pe rând</span>
                        <textarea name="examples"><?= h((string) $service['examples']) ?></textarea>
                    </label>

                    <label>
                        <span>Buton exemple</span>
                        <input name="btn_examples" value="<?= h((string) $service['btn_examples']) ?>">
                    </label>

                    <label>
                        <span>Buton ofertă</span>
                        <input name="btn_quote" value="<?= h((string) $service['btn_quote']) ?>">
                    </label>

                    <label>
                        <span>Activ</span>
                        <input
                            type="checkbox"
                            name="is_active"
                            <?= (int) $service['is_active'] === 1 ? 'checked' : '' ?>
                        >
                    </label>
                </div>

                <div class="service-media-grid media-grid">
                    <?php for ($i = 1; $i <= 3; $i++) mediaCard($service, $i); ?>
                </div>

                <div class="service-actions">
                    <?php if (getAdminRevision($pdo, 'service', (string)$service['id'])): ?>
                        <button class="btn btn-ghost" type="submit" name="action" value="undo" onclick="return confirm('Revii la versiunea anterioară a acestui serviciu?')">Revino</button>
                    <?php endif; ?>
                    <button
                        class="btn btn-ghost"
                        type="submit"
                        name="action"
                        value="delete"
                        onclick="return confirm('Sigur vrei să elimini acest serviciu?')"
                    >
                        Elimină serviciul
                    </button>

                    <button class="btn btn-primary" type="submit" name="action" value="save">
                        Salvează serviciul
                    </button>
                </div>
            </form>
        </details>
    <?php endforeach; ?>
    </div>
</main>

<div class="media-editor" id="mediaEditor" hidden>
    <div class="editor-box">
        <div class="editor-head">
            <h2 id="editorTitle">Ajustează imaginea</h2>
            <button type="button" class="btn" data-editor-close>Închide</button>
        </div>

        <div class="editor-stage" id="editorStage">
            <img id="editorImage" alt="">
        </div>

        <div class="fit-switch">
            <button type="button" data-fit="cover">Umple cadrul</button>
            <button type="button" data-fit="contain">Fișier întreg</button>
        </div>

        <label class="range-row">
            <span>Zoom</span>
            <input id="editorZoom" type="range" min="1" max="3" step=".01">
            <output id="editorZoomValue"></output>
        </label>

        <label class="range-row">
            <span>Rotire</span>
            <input id="editorRotation" type="range" min="-180" max="180" step="1">
            <output id="editorRotationValue"></output>
        </label>

        <div class="editor-actions">
            <button type="button" class="btn" data-editor-reset>Reset</button>
            <button type="button" class="btn btn-primary" data-editor-apply>Aplică</button>
            <button type="button" class="btn btn-primary" data-editor-save>Aplică și salvează</button>
        </div>
    </div>
</div>

<script>
// v68: imaginile serviciilor pot fi selectate prin click sau trase direct în slot.
document.querySelectorAll('[data-media-card]').forEach(card=>{
  const zone=card.querySelector('[data-drop-zone]');
  const input=card.querySelector('[data-media-input]');
  if(!zone||!input)return;

  const openPicker=()=>input.click();
  zone.addEventListener('click',openPicker);
  zone.addEventListener('keydown',e=>{
    if(e.key==='Enter'||e.key===' '){e.preventDefault();openPicker();}
  });

  ['dragenter','dragover'].forEach(type=>zone.addEventListener(type,e=>{
    e.preventDefault();e.stopPropagation();zone.classList.add('is-drag-over');
    if(e.dataTransfer)e.dataTransfer.dropEffect='copy';
  }));
  ['dragleave','dragend'].forEach(type=>zone.addEventListener(type,e=>{
    e.preventDefault();e.stopPropagation();zone.classList.remove('is-drag-over');
  }));
  zone.addEventListener('drop',e=>{
    e.preventDefault();e.stopPropagation();zone.classList.remove('is-drag-over');
    const files=[...(e.dataTransfer?.files||[])].filter(file=>file.type.startsWith('image/'));
    if(!files.length)return;
    const transfer=new DataTransfer();
    transfer.items.add(files[0]);
    input.files=transfer.files;
    input.dispatchEvent(new Event('change',{bubbles:true}));
  });
});
</script>
<script src="homepage.js?v=71"></script>
<script src="services-reorder.js?v=71"></script>
<script src="../admin-media-drop.js?v=76"></script>
</body>
</html>

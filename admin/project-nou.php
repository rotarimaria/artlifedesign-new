<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/project_helpers.php';

requireAdmin();

$categories = projectCategories($pdo);
$error = '';

$data = [
    'title' => '',
    'category' => array_key_first($categories) ?: '',
    'description' => '',
    'tags' => '',
    'is_published' => 1,
];

// Se iau ajustările trimise de formular.
function postedDisplay(string $prefix): array
{
    return [
        'x' => $_POST["{$prefix}_crop_x"] ?? [],
        'y' => $_POST["{$prefix}_crop_y"] ?? [],
        'zoom' => $_POST["{$prefix}_crop_zoom"] ?? [],
        'fit' => $_POST["{$prefix}_fit_mode"] ?? [],
        'rotation' => $_POST["{$prefix}_rotation"] ?? [],
    ];
}

// Se validează formularul și se salvează proiectul.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'category' => trim((string) ($_POST['category'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'tags' => normalizeTags((string) ($_POST['tags'] ?? '')),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
    ];

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesiunea a expirat. Reîncarcă pagina.';
    } elseif ($data['title'] === '') {
        $error = 'Titlul proiectului este obligatoriu.';
    } elseif (!isset($categories[$data['category']])) {
        $error = 'Categoria selectată nu este validă.';
    } elseif ($data['description'] === '') {
        $error = 'Descrierea este obligatorie.';
    } else {
        try {
            $pdo->beginTransaction();

            // Proiectul nou apare automat primul în portofoliu.
            $nextOrder = (int) $pdo->query('SELECT COALESCE(MIN(sort_order), 10) - 10 FROM projects')->fetchColumn();

            $stmt = $pdo->prepare(
                'INSERT INTO projects
                    (title, service, category, description, focus_x, focus_y,
                     tags, sort_order, is_published, published_at)
                 VALUES
                    (:title, :service, :category, :description, 50, 50,
                     :tags, :sort_order, :is_published, :published_at)'
            );

            $stmt->execute([
                'title' => $data['title'],
                'service' => $categories[$data['category']],
                'category' => $data['category'],
                'description' => $data['description'],
                'tags' => $data['tags'],
                'sort_order' => $nextOrder,
                'is_published' => $data['is_published'],
                'published_at' => $data['is_published'] ? date('Y-m-d H:i:s') : null,
            ]);

            $projectId = (int) $pdo->lastInsertId();
            $savedMedia = [];

            if (isset($_FILES['media'])) {
                $savedMedia = saveUploadedProjectMedia(
                    $_FILES['media'],
                    $projectId,
                    $pdo,
                    postedDisplay('new'),
                    4,
                    postedDisplay('new_card')
                );
            }

            // Se setează fișierul principal ales.
            $primaryIndex = $_POST['new_primary_index'] ?? '';

            if ($primaryIndex !== '' && isset($savedMedia[(int) $primaryIndex]['id'])) {
                setPrimaryProjectImage(
                    (int) $savedMedia[(int) $primaryIndex]['id'],
                    $projectId,
                    $pdo
                );
            }

            $pdo->commit();
            header('Location: project.php?success=' . rawurlencode('Proiectul a fost adăugat cu succes.'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Proiectul nu a putut fi salvat: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Proiect nou | ArtLife Admin</title>
    <?php require __DIR__ . '/_admin_styles.php'; ?>
    <style>
        /* Acțiunile media se țin compacte și aliniate. */
        .delete-wrap{display:flex;justify-content:flex-end;margin-top:8px}
        .delete-wrap .btn{width:auto;padding:8px 12px}
        .slot-actions{gap:8px}
        .slot-actions .js-card-adjust[style*="display: none"]{display:none!important}
    </style>
</head>
<body>

<header class="topbar admin-fixed-bar">
  <div class="admin-fixed-left">
    <a class="admin-back" href="project.php" aria-label="Înapoi">←</a>
    <a class="brand admin-text-brand" href="index.php">ArtLife <span>Admin</span></a>
  </div>
  <div class="top-actions">
    <a class="btn btn-ghost" href="../index.html" target="_blank" rel="noopener">Vezi site-ul ↗</a>
    <a class="btn btn-ghost" href="logout.php">Ieșire</a>
  </div>
</header>

<main class="container">
    <div class="page-head">
        <div>
            <span class="eyebrow">Proiect nou</span>
            <h1>Adaugă o lucrare</h1>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="error-box"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="form-layout">
        <form class="card form-card" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="new_primary_index" id="newPrimaryIndex" value="">

            <div class="form-grid">
                <div class="field">
                    <label for="title">Titlu proiect *</label>
                    <input id="title" name="title" value="<?= e($data['title']) ?>" required>
                </div>

                <div class="field">
                    <label for="category">Categorie / Serviciu *</label>
                    <select id="category" name="category" required>
                        <?php foreach ($categories as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $data['category'] === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field field-full">
                    <label for="description">Descriere *</label>
                    <textarea id="description" name="description" required><?= e($data['description']) ?></textarea>
                </div>

                <div class="field field-full">
                    <label>Cuvinte cheie</label>
                    <input type="hidden" id="tags" name="tags" value="<?= e($data['tags']) ?>">

                    <div class="tag-editor">
                        <div class="tag-list" id="tagList"></div>

                        <div class="tag-add-row">
                            <input id="tagInput" type="text" placeholder="Ex: carte de vizită" autocomplete="off">
                            <button class="btn" type="button" id="tagAdd">Adaugă</button>
                        </div>

                        <div class="tag-count" id="tagCount">0/14</div>
                    </div>
                </div>

                <div class="field field-full">
                    <label class="checkbox">
                        <input type="checkbox" name="is_published" value="1" <?= $data['is_published'] ? 'checked' : '' ?>>
                        Publică proiectul pe site
                    </label>
                </div>

                <div class="field field-full">
                    <div class="media-title">
                        <label>Imagini / video</label>
                        <span class="muted">4 sloturi</span>
                    </div>

                    <div class="upload-grid">
                        <?php for ($i = 0; $i < 4; $i++): ?>
                            <div class="media-slot" data-media-slot>
                                <div class="slot-empty">
                                    <div>
                                        <strong>+ Fișier <?= $i + 1 ?></strong>
                                        Imagine sau video
                                    </div>
                                </div>

                                <input
                                    type="file"
                                    name="media[<?= $i ?>]"
                                    accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                >

                                <!-- Ajustarea pentru modalul mare -->
                                <input type="hidden" name="new_crop_x[<?= $i ?>]" value="50" data-detail-x>
                                <input type="hidden" name="new_crop_y[<?= $i ?>]" value="50" data-detail-y>
                                <input type="hidden" name="new_crop_zoom[<?= $i ?>]" value="1" data-detail-zoom>
                                <input type="hidden" name="new_fit_mode[<?= $i ?>]" value="contain" data-detail-fit>
                                <input type="hidden" name="new_rotation[<?= $i ?>]" value="0" data-detail-rotation>

                                <!-- Ajustarea pentru cardul mic -->
                                <input type="hidden" name="new_card_crop_x[<?= $i ?>]" value="50" data-card-x>
                                <input type="hidden" name="new_card_crop_y[<?= $i ?>]" value="50" data-card-y>
                                <input type="hidden" name="new_card_crop_zoom[<?= $i ?>]" value="1" data-card-zoom>
                                <input type="hidden" name="new_card_fit_mode[<?= $i ?>]" value="contain" data-card-fit>
                                <input type="hidden" name="new_card_rotation[<?= $i ?>]" value="0" data-card-rotation>

                                <label class="primary-wrap new-primary-wrap new-media-control" style="display:none">
                                    <input type="radio" class="js-new-primary" value="<?= $i ?>">
                                    Principal
                                </label>

                                <div class="delete-wrap new-delete-wrap new-media-control" style="display:none">
                                    <button type="button" class="btn btn-ghost js-remove-new">Șterge</button>
                                </div>

                                <div class="slot-actions">
                                    <button type="button" class="js-adjust js-card-adjust new-media-control" data-adjust-mode="card" style="display:none">
                                        Card mic
                                    </button>
                                    <button type="button" class="js-adjust new-media-control" data-adjust-mode="detail" style="display:none">
                                        Modal mare
                                    </button>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit" name="action" value="save">Salvează proiectul</button>
                <a class="btn" href="project.php">Anulează</a>
            </div>
        </form>

        <aside class="preview-panel">
            <section class="preview-box">
                <h3>Previzualizare card</h3>

                <article class="preview-small">
                    <div class="preview-media" id="smallMedia">
                        <div class="preview-placeholder">Media principală va apărea aici</div>
                    </div>
                    <div class="preview-body">
                        <div class="preview-kicker" id="smallCategory">Categorie</div>
                        <h2 class="preview-title" id="smallTitle">Titlul proiectului</h2>
                        <div class="preview-link">Vezi exemple →</div>
                    </div>
                </article>
            </section>

            <section class="preview-box">
                <h3>Previzualizare modal real</h3>

                <article class="site-modal-preview">
                    <div class="site-modal-left">
                        <div class="site-modal-main" id="siteMain">
                            <div class="preview-placeholder">Media principală va apărea aici</div>
                        </div>
                        <div class="site-modal-thumbs" id="siteThumbs"></div>
                    </div>

                    <aside class="site-modal-side">
                        <div class="site-modal-category" id="siteCategory">Categorie</div>
                        <h2 class="site-modal-title" id="siteTitle">Titlul proiectului</h2>
                        <p class="site-modal-description" id="siteDescription">
                            Descrierea proiectului va apărea aici.
                        </p>
                        <div class="site-modal-tags" id="siteTags"></div>
                        <div class="site-modal-cta">Cere ofertă pentru un proiect similar ↗</div>
                    </aside>
                </article>
            </section>
        </aside>
    </div>
</main>

<div class="crop-modal" id="cropModal">
    <div class="crop-box">
        <div class="crop-head">
            <h3 id="cropTitle">Ajustează media</h3>
            <button class="btn btn-ghost" type="button" id="cropCancel">Închide</button>
        </div>

        <div class="crop-stage" id="cropStage"></div>

        <div class="crop-controls">
            <div class="fit-switch">
                <button type="button" data-fit="cover">Umple cadrul</button>
                <button type="button" data-fit="contain" class="active">Fișier întreg</button>
            </div>

            <div class="slider-row">
                <span>Zoom</span>
                <input id="cropZoom" type="range" min="1" max="3" step="0.01" value="1">
                <strong id="cropZoomValue">1.00×</strong>
            </div>

            <div class="slider-row">
                <span>Rotire</span>
                <input id="cropRotation" type="range" min="-180" max="180" step="1" value="0">
                <strong id="cropRotationValue">0°</strong>
            </div>
        </div>

        <div class="crop-foot">
            <div class="crop-foot-actions">
                <button class="btn" type="button" id="cropReset">Reset</button>
                <button class="btn" type="button" id="cropApply">Aplică</button>
                <button class="btn btn-primary" type="button" id="cropSave">Aplică și salvează</button>
            </div>
        </div>
    </div>
</div>

<script src="project-form.js?v=71"></script>
<script src="admin-media-drop.js?v=76"></script>
</body>
</html>
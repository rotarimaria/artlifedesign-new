<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/clients.php';
require_once __DIR__ . '/../includes/project_helpers.php';
require_once __DIR__ . '/../includes/admin_revisions.php';

requireAdmin();
ensureAdminRevisions($pdo);
ensureClientsSchema($pdo);

$error = '';
$success = trim((string) ($_GET['success'] ?? ''));

function clientFloat(mixed $value, float $default, float $min, float $max): float
{
    $number = is_numeric($value) ? (float) $value : $default;
    return max($min, min($max, $number));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesiunea a expirat. Reîncarcă pagina.';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? 'save');
            $id = (int) ($_POST['id'] ?? 0);

            if ($action === 'undo' && $id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
                $stmt->execute([$id]);
                $current = $stmt->fetch(PDO::FETCH_ASSOC);
                $revision = getAdminRevision($pdo, 'client', (string) $id);
                if (!$current || !$revision) {
                    throw new RuntimeException('Nu există o versiune anterioară pentru acest logo.');
                }

                $old = $revision['data'];
                saveAdminRevision($pdo, 'client', (string) $id, $current);
                $pdo->prepare('UPDATE clients SET name=?, alt_text=?, image_path=?, original_name=?, `row_number`=?, sort_order=?, is_active=?, logo_x=?, logo_y=?, logo_zoom=?, logo_fit=?, logo_rotation=? WHERE id=?')
                    ->execute([
                        (string) ($old['name'] ?? ''),
                        (string) ($old['alt_text'] ?? ''),
                        (string) ($old['image_path'] ?? ''),
                        (string) ($old['original_name'] ?? ''),
                        (int) ($old['row_number'] ?? 1),
                        (int) ($old['sort_order'] ?? 0),
                        (int) ($old['is_active'] ?? 1),
                        clientFloat($old['logo_x'] ?? 50, 50, 0, 100),
                        clientFloat($old['logo_y'] ?? 50, 50, 0, 100),
                        clientFloat($old['logo_zoom'] ?? 1, 1, .5, 3),
                        in_array((string) ($old['logo_fit'] ?? 'contain'), ['contain', 'cover'], true) ? (string) $old['logo_fit'] : 'contain',
                        (int) clientFloat($old['logo_rotation'] ?? 0, 0, -180, 180),
                        $id,
                    ]);
                $message = 'Logo-ul a revenit la versiunea anterioară.';
            } elseif ($action === 'delete' && $id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
                $stmt->execute([$id]);
                $client = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$client) {
                    throw new RuntimeException('Logo-ul nu există.');
                }

                $pdo->prepare('DELETE FROM clients WHERE id = ?')->execute([$id]);
                deleteClientUpload((string) $client['image_path']);
                $message = 'Logo-ul a fost șters.';
            } else {
                $name = trim((string) ($_POST['name'] ?? ''));
                $alt = trim((string) ($_POST['alt_text'] ?? ''));
                $row = max(1, min(2, (int) ($_POST['row_number'] ?? 1)));
                $active = isset($_POST['is_active']) ? 1 : 0;
                $logoX = clientFloat($_POST['logo_x'] ?? 50, 50, 0, 100);
                $logoY = clientFloat($_POST['logo_y'] ?? 50, 50, 0, 100);
                $logoZoom = clientFloat($_POST['logo_zoom'] ?? 1, 1, .5, 3);
                $logoFit = in_array((string) ($_POST['logo_fit'] ?? 'contain'), ['contain', 'cover'], true)
                    ? (string) $_POST['logo_fit']
                    : 'contain';
                $logoRotation = (int) clientFloat($_POST['logo_rotation'] ?? 0, 0, -180, 180);

                if ($name === '') {
                    throw new RuntimeException('Denumirea internă este obligatorie.');
                }

                $current = null;
                if ($id > 0) {
                    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
                    $stmt->execute([$id]);
                    $current = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$current) {
                        throw new RuntimeException('Logo-ul nu există.');
                    }
                }

                $path = (string) ($current['image_path'] ?? '');
                $originalName = (string) ($current['original_name'] ?? '');
                $file = $_FILES['logo'] ?? null;

                if ($file && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $saved = saveClientUpload($file);
                    // Fișierul anterior se păstrează pentru funcția „Revino”.
                    $path = $saved['path'];
                    $originalName = $saved['original_name'];
                }

                if ($path === '') {
                    throw new RuntimeException('Logo-ul este obligatoriu.');
                }

                if ($id > 0) {
                    saveAdminRevision($pdo, 'client', (string) $id, $current);
                    $sortOrder = (int) ($current['sort_order'] ?? 0);
                    if ((int) ($current['row_number'] ?? 1) !== $row) {
                        $stmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0)+10 FROM clients WHERE `row_number` = ?');
                        $stmt->execute([$row]);
                        $sortOrder = (int) $stmt->fetchColumn();
                    }
                    $pdo->prepare('UPDATE clients SET name=?, alt_text=?, image_path=?, original_name=?, `row_number`=?, sort_order=?, is_active=?, logo_x=?, logo_y=?, logo_zoom=?, logo_fit=?, logo_rotation=? WHERE id=?')
                        ->execute([$name, $alt, $path, $originalName, $row, $sortOrder, $active, $logoX, $logoY, $logoZoom, $logoFit, $logoRotation, $id]);
                    $message = 'Logo-ul a fost actualizat.';
                } else {
                    $next = (int) $pdo->query('SELECT COALESCE(MAX(sort_order),0)+10 FROM clients')->fetchColumn();
                    $pdo->prepare('INSERT INTO clients (name, alt_text, image_path, original_name, `row_number`, sort_order, is_active, logo_x, logo_y, logo_zoom, logo_fit, logo_rotation) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$name, $alt, $path, $originalName, $row, $next, $active, $logoX, $logoY, $logoZoom, $logoFit, $logoRotation]);
                    $message = 'Logo-ul a fost adăugat.';
                }
            }

            header('Location: clients.php?success=' . rawurlencode($message));
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$clients = getClients($pdo);
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Logo-uri clienți | ArtLife Admin</title>
<?php require __DIR__ . '/_admin_styles.php'; ?>
<style>
.clients-head{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:22px}.clients-head p{max-width:720px;margin:8px 0 0;line-height:1.55}.client-row-block{margin-top:24px}.client-row-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 10px;padding:0 2px}.client-row-head h2{margin:0;font-size:17px}.client-row-count{font-size:12px;color:var(--muted)}.client-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.client-card{border:1px solid var(--border);border-radius:14px;background:#0c0c0f;overflow:hidden;transition:border-color .16s ease,transform .16s ease,opacity .16s ease}.client-card[draggable="true"]{cursor:grab}.client-card[draggable="true"]:active{cursor:grabbing}.client-preview{height:130px;display:grid;place-items:center;background:#060609;border-bottom:1px solid var(--border);overflow:hidden}.client-preview-card,.dialog-preview-card{width:170px;height:92px;position:relative;overflow:hidden;border:1px solid rgba(244,244,247,.10);border-radius:13px;background-color:#ababae;background-image:linear-gradient(45deg,#d9d9dc 25%,transparent 25%),linear-gradient(-45deg,#d9d9dc 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#d9d9dc 75%),linear-gradient(-45deg,transparent 75%,#d9d9dc 75%);background-size:18px 18px;background-position:0 0,0 9px,9px -9px,-9px 0}.client-preview-inner,.dialog-preview-inner{position:absolute;inset:14px;overflow:hidden;display:grid;place-items:center}.client-preview img,.dialog-preview img{position:absolute;inset:0;width:100%;height:100%;max-width:none;max-height:none;display:block;transform-origin:center}.client-body{padding:14px}.client-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.client-top strong{font-size:15px}.client-state{font-size:10px;color:var(--muted);white-space:nowrap}.client-file{margin-top:5px;color:var(--muted);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.client-actions{display:flex;align-items:center;flex-wrap:wrap;gap:7px;margin-top:14px}.client-order{display:inline-flex;align-items:center;gap:7px;margin-right:auto;color:var(--muted);font-size:12px;user-select:none}.client-order strong{display:grid;place-items:center;min-width:27px;height:27px;padding:0 7px;border:1px solid var(--border);border-radius:8px;color:var(--green);font-size:11px}.drag-handle{display:inline-flex;align-items:center;gap:5px;cursor:grab;color:var(--muted);font-size:12px;user-select:none}.dragging{opacity:.38;transform:scale(.985)}.drop-target{border-color:rgba(220,220,223,.72);box-shadow:0 0 0 1px rgba(220,220,223,.14) inset}.order-status{min-height:18px;margin-top:9px;font-size:12px;color:var(--muted)}.order-status.is-ok{color:var(--green)}.order-status.is-error{color:#ff8c8c}.add-box{margin-bottom:20px}.add-box summary{cursor:pointer;padding:16px 18px;font-weight:600}.add-box form{padding:0 18px 18px}.empty-clients{padding:48px 20px;text-align:center;color:var(--muted)}
.client-dialog{width:min(680px,calc(100% - 24px));max-height:calc(100vh - 24px);padding:0;border:1px solid var(--border);border-radius:16px;background:#0c0c0f;color:var(--white);overflow:auto}.client-dialog::backdrop{background:rgba(0,0,3,.78);backdrop-filter:blur(6px)}.dialog-head{position:sticky;top:0;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:16px 18px;border-bottom:1px solid var(--border);background:#0c0c0f}.dialog-head h2{margin:0;font-size:19px}.dialog-body{padding:18px}.dialog-preview{height:126px;display:grid;place-items:center;margin-bottom:18px;border:1px solid var(--border);border-radius:12px;background:#060609;overflow:hidden}.dialog-preview-tools{display:flex;justify-content:flex-end;margin:-9px 0 16px}.dialog-footer{display:flex;gap:9px;justify-content:flex-end;flex-wrap:wrap;margin-top:20px}
.logo-adjust{position:fixed;inset:0;z-index:2500;display:none;place-items:center;padding:14px;background:rgba(0,0,3,.82);backdrop-filter:blur(7px)}.logo-adjust.open{display:grid}.logo-adjust-panel{width:min(720px,100%);max-height:calc(100vh - 28px);overflow:auto;border:1px solid var(--border);border-radius:16px;background:#0c0c0f;padding:16px}.logo-adjust-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:14px}.logo-adjust-head h2{font-size:19px;margin:0}.logo-stage-wrap{display:grid;place-items:center;padding:22px 12px;background:#050508;border:1px solid var(--border);border-radius:13px}.logo-stage{width:min(510px,100%);aspect-ratio:170/92;position:relative;overflow:hidden;border:1px solid rgba(244,244,247,.10);border-radius:13px;background-color:#ababae;background-image:linear-gradient(45deg,#d9d9dc 25%,transparent 25%),linear-gradient(-45deg,#d9d9dc 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#d9d9dc 75%),linear-gradient(-45deg,transparent 75%,#d9d9dc 75%);background-size:28px 28px;background-position:0 0,0 14px,14px -14px,-14px 0;touch-action:none;cursor:grab}.logo-stage.dragging{cursor:grabbing}.logo-stage-inner{position:absolute;inset:42px;overflow:hidden}.logo-stage img{position:absolute;inset:0;width:100%;height:100%;max-width:none;max-height:none;transform-origin:center;pointer-events:none;user-select:none}.logo-fit{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:11px}.logo-fit button.active{border-color:#dcdcdf;color:#dcdcdf}.logo-control{display:grid;grid-template-columns:78px 1fr 64px;gap:11px;align-items:center;margin-top:13px}.logo-control input{width:100%}.logo-control.is-disabled{opacity:.42}.logo-control.is-disabled input{pointer-events:none}.logo-adjust-actions{display:flex;justify-content:flex-end;flex-wrap:wrap;gap:9px;margin-top:17px}.adjust-note{margin:10px 0 0;color:var(--muted);font-size:11px;line-height:1.45}.preview-note{margin:0 0 12px;color:var(--muted);font-size:11px}.btn-icon-danger{color:var(--danger)}
@media(max-width:980px){.client-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.clients-head{align-items:flex-start;flex-direction:column}.client-grid{grid-template-columns:1fr}.logo-control{grid-template-columns:66px 1fr 52px}.logo-adjust{padding:7px}.logo-adjust-panel{max-height:calc(100vh - 14px);padding:12px}.logo-stage-wrap{padding:14px 6px}.client-preview{height:112px}}
</style>
</head>
<body>
<header class="topbar admin-fixed-bar">
  <div class="admin-fixed-left">
    <a class="admin-back" href="homepage/" aria-label="Înapoi">←</a>
    <a class="brand admin-text-brand" href="index.php">ArtLife <span>Admin</span></a>
  </div>
  <div class="top-actions">
    <a class="btn btn-ghost" href="../index.html" target="_blank" rel="noopener">Vezi site-ul ↗</a>
    <a class="btn btn-ghost" href="logout.php">Ieșire</a>
  </div>
</header>
<main class="container">
<div class="clients-head"><div><span class="eyebrow">Pagina principală</span><h1>Logo-uri clienți</h1></div></div>
<?php if ($success): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error-box"><?= e($error) ?></div><?php endif; ?>

<details class="card add-box">
<summary>+ Adaugă logo nou</summary>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="logo_x" value="50"><input type="hidden" name="logo_y" value="50"><input type="hidden" name="logo_zoom" value="1"><input type="hidden" name="logo_fit" value="contain"><input type="hidden" name="logo_rotation" value="0">
<div class="form-grid"><div class="field"><label>Denumire internă</label><input name="name" required placeholder="ex. Mozza"></div><div class="field"><label>Rând carousel</label><select name="row_number"><option value="1">Rândul 1 →</option><option value="2">Rândul 2 ←</option></select></div><div class="field"><label>Imagine / logo</label><input type="file" name="logo" accept="image/*,.svg,.png,.jpg,.jpeg,.webp,.gif,.avif,.bmp" required></div><div class="field"><label>Text alternativ</label><input name="alt_text" placeholder="opțional"></div><div class="field field-full"><label class="checkbox"><input type="checkbox" name="is_active" checked> Vizibil pe site</label></div></div><div class="form-actions"><button class="btn btn-primary" type="submit" name="action" value="save">Salvează logo-ul</button></div>
</form>
</details>

<?php foreach ([1, 2] as $rowNumber):
    $rowClients = array_values(array_filter($clients, static fn(array $item): bool => (int)($item['row_number'] ?? 1) === $rowNumber));
?>
<section class="client-row-block">
  <div class="client-row-head"><h2>Rândul <?= $rowNumber ?> <?= $rowNumber === 1 ? '→' : '←' ?></h2><span class="client-row-count"><?= count($rowClients) ?> logo-uri</span></div>
  <div class="client-grid js-client-row" data-row="<?= $rowNumber ?>" data-csrf="<?= e(csrfToken()) ?>">
  <?php if (!$rowClients): ?><div class="card empty-clients">Niciun logo pe acest rând.</div><?php endif; ?>
  <?php foreach ($rowClients as $position => $client):
    $fit = in_array((string)($client['logo_fit'] ?? 'contain'), ['contain','cover'], true) ? (string)$client['logo_fit'] : 'contain';
    $x = clientFloat($client['logo_x'] ?? 50, 50, 0, 100);
    $y = clientFloat($client['logo_y'] ?? 50, 50, 0, 100);
    $zoom = clientFloat($client['logo_zoom'] ?? 1, 1, .5, 3);
    $rotation = (int) clientFloat($client['logo_rotation'] ?? 0, 0, -180, 180);
    $dialogId = 'clientDialog' . (int)$client['id'];
    $formId = 'clientForm' . (int)$client['id'];
?>
<article class="client-card" draggable="true" data-id="<?= (int)$client['id'] ?>" data-row="<?= $rowNumber ?>">
  <div class="client-preview"><div class="client-preview-card"><div class="client-preview-inner"><img src="../<?= e((string)$client['image_path']) ?>" alt="" style="object-fit:contain;object-position:<?= $fit === 'contain' ? 'center' : ($x . '% ' . $y . '%') ?>;transform:<?= $fit === 'contain' ? 'none' : ('scale(' . $zoom . ') rotate(' . $rotation . 'deg)') ?>"></div></div></div>
  <div class="client-body">
    <div class="client-top"><div><strong><?= e((string)$client['name']) ?></strong><div class="client-file"><?= e((string)($client['original_name'] ?: basename((string)$client['image_path']))) ?></div></div><span class="client-state">Rând <?= (int)$client['row_number'] ?> · <?= (int)$client['is_active']===1?'Vizibil':'Ascuns' ?></span></div>
    <div class="client-actions"><span class="client-order"><strong class="js-order-number"><?= str_pad((string)($position + 1), 2, '0', STR_PAD_LEFT) ?></strong><span class="drag-handle" title="Trage pentru a schimba ordinea">⠿ Mută</span></span><button type="button" class="btn js-open-edit" data-dialog="<?= e($dialogId) ?>">Editează</button><button type="button" class="btn js-adjust-logo">Ajustează</button><button type="submit" class="btn btn-danger" name="action" value="delete" form="<?= e($formId) ?>" onclick="return confirm('Ștergi logo-ul «<?= e((string)$client['name']) ?>»?')">Șterge</button></div>
  </div>
  <dialog class="client-dialog" id="<?= e($dialogId) ?>">
    <form method="post" enctype="multipart/form-data" class="client-form" id="<?= e($formId) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$client['id'] ?>"><input type="hidden" name="logo_x" value="<?= $x ?>"><input type="hidden" name="logo_y" value="<?= $y ?>"><input type="hidden" name="logo_zoom" value="<?= $zoom ?>"><input type="hidden" name="logo_fit" value="<?= e($fit) ?>"><input type="hidden" name="logo_rotation" value="<?= $rotation ?>">
      <div class="dialog-head"><h2>Editează „<?= e((string)$client['name']) ?>”</h2><button class="btn btn-ghost js-close-dialog" type="button">Închide</button></div>
      <div class="dialog-body">
        <div class="dialog-preview"><div class="dialog-preview-card"><div class="dialog-preview-inner"><img src="../<?= e((string)$client['image_path']) ?>" alt="" style="object-fit:contain;object-position:<?= $fit === 'contain' ? 'center' : ($x . '% ' . $y . '%') ?>;transform:<?= $fit === 'contain' ? 'none' : ('scale(' . $zoom . ') rotate(' . $rotation . 'deg)') ?>"></div></div></div>
        <div class="dialog-preview-tools"><button class="btn js-adjust-from-dialog" type="button">Ajustează imaginea</button></div>
        <div class="form-grid"><div class="field"><label>Denumire</label><input name="name" value="<?= e((string)$client['name']) ?>" required></div><div class="field"><label>Rând carousel</label><select name="row_number"><option value="1" <?= (int)$client['row_number']===1?'selected':'' ?>>Rândul 1 →</option><option value="2" <?= (int)$client['row_number']===2?'selected':'' ?>>Rândul 2 ←</option></select></div><div class="field"><label>Schimbă imaginea</label><input type="file" name="logo" accept="image/*,.svg,.png,.jpg,.jpeg,.webp,.gif,.avif,.bmp"><small style="color:var(--muted);display:block;margin-top:6px">După alegere, apasă „Ajustează imaginea” pentru încadrare.</small></div><div class="field"><label>Text alternativ</label><input name="alt_text" value="<?= e((string)$client['alt_text']) ?>"></div><div class="field field-full"><label class="checkbox"><input type="checkbox" name="is_active" <?= (int)$client['is_active']===1?'checked':'' ?>> Vizibil pe site</label></div></div>
        <div class="dialog-footer"><button class="btn btn-primary" type="submit" name="action" value="save">Salvează</button><?php if (getAdminRevision($pdo, 'client', (string)$client['id'])): ?><button class="btn btn-ghost" type="submit" name="action" value="undo" onclick="return confirm('Revii la versiunea anterioară a acestui logo?')">Revino</button><?php endif; ?><button class="btn btn-danger" type="submit" name="action" value="delete" onclick="return confirm('Ștergi logo-ul «<?= e((string)$client['name']) ?>»?')">Șterge</button></div>
      </div>
    </form>
  </dialog>
</article>
<?php endforeach; ?>
  </div>
  <div class="order-status js-order-status" aria-live="polite"></div>
</section>
<?php endforeach; ?>
</main>

<div class="logo-adjust" id="logoAdjust" aria-hidden="true">
  <div class="logo-adjust-panel" role="dialog" aria-modal="true" aria-labelledby="logoAdjustTitle">
    <div class="logo-adjust-head"><h2 id="logoAdjustTitle">Ajustează logo-ul</h2><button class="btn btn-ghost" type="button" id="logoAdjustClose">Închide</button></div>
    <p class="preview-note">Previzualizare 1:1 cu proporția și spațiul interior al cardului din carousel.</p>
    <div class="logo-stage-wrap"><div class="logo-stage" id="logoStage"><div class="logo-stage-inner"><img id="logoStageImage" alt=""></div></div></div>
    <div class="logo-fit"><button class="btn" type="button" data-logo-fit="contain">Încadrare automată</button><button class="btn" type="button" data-logo-fit="cover">Ajustează dimensiunea</button></div>
    <p class="adjust-note" id="logoAdjustNote">Încadrarea automată păstrează logo-ul complet. Pentru reglaje fine poți micșora, mări sau poziționa imaginea fără tăiere automată.</p>
    <label class="logo-control"><span>Zoom</span><input id="logoZoom" type="range" min="0.50" max="3" step="0.05" value="1"><strong id="logoZoomValue">1.00×</strong></label>
    <label class="logo-control"><span>Rotire</span><input id="logoRotation" type="range" min="-180" max="180" step="1" value="0"><strong id="logoRotationValue">0°</strong></label>
    <div class="logo-adjust-actions"><button class="btn btn-ghost" type="button" id="logoReset">Reset</button><button class="btn" type="button" id="logoApply">Aplică</button><button class="btn btn-primary" type="button" id="logoSave">Aplică și salvează</button></div>
  </div>
</div>

<script>
const clamp=(value,min,max)=>Math.max(min,Math.min(max,value));
function applyPreview(img,state){if(!img)return;img.style.objectFit='contain';img.style.objectPosition=state.fit==='contain'?'center':`${state.x}% ${state.y}%`;img.style.transform=state.fit==='contain'?'none':`scale(${state.zoom}) rotate(${state.rotation}deg)`;}

// Editarea se deschide într-o fereastră compactă, nu mai lungește cardul.
document.querySelectorAll('.js-open-edit').forEach(button=>button.addEventListener('click',()=>document.getElementById(button.dataset.dialog)?.showModal()));
document.querySelectorAll('.js-close-dialog').forEach(button=>button.addEventListener('click',()=>button.closest('dialog')?.close()));
document.querySelectorAll('.client-dialog').forEach(dialog=>dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close()}));

// Previzualizare imediată când se alege alt fișier. Imaginea nouă poate fi ajustată înainte de salvare.
document.querySelectorAll('input[type=file][name=logo]').forEach(input=>input.addEventListener('change',()=>{
  const file=input.files?.[0];if(!file)return;
  const form=input.closest('form');if(!form)return;
  if(form.dataset.previewUrl)URL.revokeObjectURL(form.dataset.previewUrl);
  const url=URL.createObjectURL(file);form.dataset.previewUrl=url;
  // La o imagine nouă pornim de la încadrarea sigură: logo complet, centrat, fără tăiere.
  if(form.elements.logo_fit){form.elements.logo_fit.value='contain';form.elements.logo_x.value='50';form.elements.logo_y.value='50';form.elements.logo_zoom.value='1';form.elements.logo_rotation.value='0';}
  const card=form.closest('.client-card');
  const safeState={x:50,y:50,zoom:1,fit:'contain',rotation:0};
  const cardImg=card?.querySelector('.client-preview img');const dialogImg=form.querySelector('.dialog-preview img');
  if(cardImg){cardImg.setAttribute('src',url);applyPreview(cardImg,safeState);}
  if(dialogImg){dialogImg.setAttribute('src',url);applyPreview(dialogImg,safeState);}
}));


// Ordinea logo-urilor se schimbă prin tragere cu mouse-ul, separat pe fiecare rând.
document.querySelectorAll('.js-client-row').forEach(row => {
  let dragged = null;
  const status = row.parentElement?.querySelector('.js-order-status');

  const renumber = () => {
    row.querySelectorAll('.client-card').forEach((card, index) => {
      const number = card.querySelector('.js-order-number');
      if (number) number.textContent = String(index + 1).padStart(2, '0');
    });
  };

  const saveOrder = async () => {
    const ids = [...row.querySelectorAll('.client-card')].map(card => Number(card.dataset.id));
    if (!ids.length) return;
    if (status) { status.textContent = 'Se salvează ordinea…'; status.className = 'order-status js-order-status'; }
    try {
      const response = await fetch('reorder-clients.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf: row.dataset.csrf, row: Number(row.dataset.row), ids})
      });
      if (!response.ok) throw new Error('save');
      const data = await response.json();
      if (!data.ok) throw new Error('save');
      if (status) { status.textContent = 'Ordinea a fost salvată.'; status.className = 'order-status js-order-status is-ok'; }
      window.setTimeout(() => { if (status?.classList.contains('is-ok')) status.textContent = ''; }, 1600);
    } catch (_) {
      if (status) { status.textContent = 'Ordinea nu s-a putut salva.'; status.className = 'order-status js-order-status is-error'; }
    }
  };

  row.addEventListener('dragstart', event => {
    const card = event.target.closest('.client-card');
    if (!card || event.target.closest('button,input,select,label,dialog')) { event.preventDefault(); return; }
    dragged = card;
    card.classList.add('dragging');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', card.dataset.id || '');
  });

  row.addEventListener('dragover', event => {
    if (!dragged) return;
    event.preventDefault();
    const target = event.target.closest('.client-card');
    row.querySelectorAll('.drop-target').forEach(card => card.classList.remove('drop-target'));
    if (!target || target === dragged) return;
    target.classList.add('drop-target');
    const rect = target.getBoundingClientRect();
    const before = event.clientY < rect.top + rect.height / 2 || (Math.abs(event.clientY - (rect.top + rect.height / 2)) < rect.height * .22 && event.clientX < rect.left + rect.width / 2);
    row.insertBefore(dragged, before ? target : target.nextSibling);
    renumber();
  });

  row.addEventListener('drop', event => { if (dragged) event.preventDefault(); });
  row.addEventListener('dragend', async () => {
    if (!dragged) return;
    dragged.classList.remove('dragging');
    row.querySelectorAll('.drop-target').forEach(card => card.classList.remove('drop-target'));
    dragged = null;
    renumber();
    await saveOrder();
  });
});

// Editorul folosește exact aceleași valori ca imaginea din carousel.
const modal=document.querySelector('#logoAdjust'),stage=document.querySelector('#logoStage'),stageImage=document.querySelector('#logoStageImage'),zoomInput=document.querySelector('#logoZoom'),rotationInput=document.querySelector('#logoRotation'),zoomValue=document.querySelector('#logoZoomValue'),rotationValue=document.querySelector('#logoRotationValue'),fitButtons=[...document.querySelectorAll('[data-logo-fit]')],adjustNote=document.querySelector('#logoAdjustNote'),zoomControl=zoomInput.closest('.logo-control'),rotationControl=rotationInput.closest('.logo-control');
let activeCard=null,activeForm=null,returnDialog=null,drag=null,state={x:50,y:50,zoom:1,fit:'contain',rotation:0};
function readState(form){return{x:Number(form.elements.logo_x?.value||50),y:Number(form.elements.logo_y?.value||50),zoom:Number(form.elements.logo_zoom?.value||1),fit:form.elements.logo_fit?.value==='cover'?'cover':'contain',rotation:Number(form.elements.logo_rotation?.value||0)};}
function renderLogoEditor(){const automatic=state.fit==='contain';applyPreview(stageImage,state);zoomInput.value=String(state.zoom);rotationInput.value=String(state.rotation);zoomValue.textContent=automatic?'Auto':`${state.zoom.toFixed(2)}×`;rotationValue.textContent=automatic?'Auto':`${Math.round(state.rotation)}°`;fitButtons.forEach(b=>b.classList.toggle('active',b.dataset.logoFit===state.fit));zoomInput.disabled=automatic;rotationInput.disabled=automatic;zoomControl?.classList.toggle('is-disabled',automatic);rotationControl?.classList.toggle('is-disabled',automatic);stage.style.cursor=automatic?'default':'grab';if(adjustNote)adjustNote.textContent=automatic?'Logo-ul este încadrat automat complet în card, centrat și fără tăiere.':'Poți micșora, mări, roti și poziționa logo-ul. Imaginea pornește încadrată complet, fără tăiere automată.';}
function openLogoEditor(card,form=null,source=null,dialog=null){
  form=form||card?.querySelector('.client-form');
  source=source||form?.querySelector('.dialog-preview img')||card?.querySelector('.client-preview img');
  if(!form||!source)return;
  activeCard=card||form.closest('.client-card');activeForm=form;returnDialog=dialog||null;state=readState(form);
  stageImage.src=form.dataset.previewUrl||source.currentSrc||source.src;
  if(returnDialog?.open)returnDialog.close();
  renderLogoEditor();modal.classList.add('open');modal.setAttribute('aria-hidden','false');
}
function closeLogoEditor(reopen=false){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');drag=null;stage?.classList.remove('dragging');const dialog=returnDialog;returnDialog=null;if(reopen&&dialog&&!dialog.open)dialog.showModal();activeCard=null;activeForm=null;}
function writeState(){if(!activeForm)return;activeForm.elements.logo_x.value=state.x.toFixed(2);activeForm.elements.logo_y.value=state.y.toFixed(2);activeForm.elements.logo_zoom.value=state.zoom.toFixed(2);activeForm.elements.logo_fit.value=state.fit;activeForm.elements.logo_rotation.value=String(Math.round(state.rotation));applyPreview(activeCard?.querySelector('.client-preview img'),state);applyPreview(activeForm?.querySelector('.dialog-preview img'),state);}
function applyLogo(save=false){if(!activeForm)return;const form=activeForm;writeState();if(save){closeLogoEditor(false);const saveBtn=form.querySelector('button[type="submit"][name="action"][value="save"]')||form.querySelector('button[type="submit"]');saveBtn?form.requestSubmit(saveBtn):form.requestSubmit();}else{closeLogoEditor(true);}}
document.querySelectorAll('.js-adjust-logo').forEach(button=>button.addEventListener('click',()=>openLogoEditor(button.closest('.client-card'))));
document.querySelectorAll('.js-adjust-from-dialog').forEach(button=>button.addEventListener('click',()=>{const form=button.closest('form');const card=form?.closest('.client-card');const source=form?.querySelector('.dialog-preview img');const dialog=button.closest('dialog');openLogoEditor(card,form,source,dialog);}));
fitButtons.forEach(button=>button.addEventListener('click',()=>{state.fit=button.dataset.logoFit==='cover'?'cover':'contain';if(state.fit==='contain'){state.x=50;state.y=50;state.zoom=1;state.rotation=0;}renderLogoEditor()}));
zoomInput.addEventListener('input',()=>{state.zoom=Number(zoomInput.value);renderLogoEditor()});rotationInput.addEventListener('input',()=>{state.rotation=Number(rotationInput.value);renderLogoEditor()});
document.querySelector('#logoReset').addEventListener('click',()=>{state={x:50,y:50,zoom:1,fit:'contain',rotation:0};renderLogoEditor()});document.querySelector('#logoApply').addEventListener('click',()=>applyLogo(false));document.querySelector('#logoSave').addEventListener('click',()=>applyLogo(true));document.querySelector('#logoAdjustClose').addEventListener('click',()=>closeLogoEditor(true));modal.addEventListener('click',e=>{if(e.target===modal)closeLogoEditor(true)});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&modal.classList.contains('open'))closeLogoEditor(true)});
stage.addEventListener('pointerdown',e=>{if(state.fit==='contain')return;if(e.button!==undefined&&e.button!==0)return;stage.setPointerCapture(e.pointerId);stage.classList.add('dragging');drag={startX:e.clientX,startY:e.clientY,x:state.x,y:state.y};e.preventDefault()});stage.addEventListener('pointermove',e=>{if(!drag)return;const r=stage.getBoundingClientRect();state.x=clamp(drag.x-((e.clientX-drag.startX)/r.width)*100,0,100);state.y=clamp(drag.y-((e.clientY-drag.startY)/r.height)*100,0,100);renderLogoEditor();e.preventDefault()});function stopDrag(){drag=null;stage.classList.remove('dragging')}stage.addEventListener('pointerup',stopDrag);stage.addEventListener('pointercancel',stopDrag);stage.addEventListener('lostpointercapture',stopDrag);
</script>
<script src="admin-media-drop.js?v=76"></script>
</body></html>

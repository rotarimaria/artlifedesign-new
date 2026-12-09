<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/project_helpers.php';

requireAdmin();

$categories = projectCategories($pdo);
$q = '';
$category = '';
$success = trim((string) ($_GET['success'] ?? ''));

$where = [];
$params = [];

// Se ia imaginea principală și numărul de fișiere.
$sql = '
    SELECT
        p.*,
        pi.image_path AS primary_media,
        pi.media_type,
        pi.crop_x,
        pi.crop_y,
        pi.crop_zoom,
        pi.fit_mode,
        pi.rotation,
        pi.alt_text AS primary_name,
        COALESCE(mc.media_count, 0) AS media_count
    FROM projects p
    LEFT JOIN project_images pi ON pi.id = (
        SELECT pi1.id
        FROM project_images pi1
        WHERE pi1.project_id = p.id
        ORDER BY pi1.is_primary DESC, pi1.sort_order ASC, pi1.id ASC
        LIMIT 1
    )
    LEFT JOIN (
        SELECT project_id, COUNT(*) AS media_count
        FROM project_images
        GROUP BY project_id
    ) mc ON mc.project_id = p.id
';

$sql .= ' ORDER BY p.sort_order ASC, COALESCE(p.published_at, p.created_at) DESC, p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Proiecte | ArtLife Admin</title>
    <?php require __DIR__ . '/_admin_styles.php'; ?>
</head>
<body>

<header class="topbar admin-fixed-bar">
  <div class="admin-fixed-left">
    <a class="admin-back" href="index.php" aria-label="Înapoi">←</a>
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
            <span class="eyebrow">Portofoliu</span>
            <h1>Lucrări / Carduri</h1>
            
        </div>

        <a class="btn btn-primary" href="project-nou.php">+ Adaugă proiect</a>
    </div>

    <?php if ($success !== ''): ?>
        <div class="notice"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="toolbar">
        <form method="get" action="project.php" id="projectFilters">
            <input
                class="search"
                type="search"
                name="q"
                value=""
                placeholder="Caută proiect..."
            >

            <select name="category" style="width:auto;min-width:190px">
                <option value="">Toate categoriile</option>

                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn-ghost" type="button" id="resetProjectFilters" hidden>Resetează</button>
        </form>

        <span class="muted" id="projectCount"><?= count($projects) ?> lucrări</span>
    </div>

    <p class="muted" id="filterHint" style="margin:0 0 12px" hidden>Pentru reordonare, golește căutarea și selectează „Toate categoriile”.</p>

    <section class="card table-wrap">
        <?php if (!$projects): ?>
            <div class="empty">Nu s-au găsit proiecte.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th style="width:36px">Ordine</th>
                        <th>Media</th>
                        <th>Proiect</th>
                        <th>Categorie / Serviciu</th>
                        <th>Fișiere</th>
                        <th>Status</th>
                        <th>Acțiuni</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($projects as $project): ?>
                    <tr draggable="true" data-project-id="<?= (int) $project['id'] ?>" data-category="<?= e((string)$project['category']) ?>" data-search="<?= e((string)($project['title'].' '.$project['description'].' '.$project['service'].' '.$project['tags'].' '.($project['primary_name'] ?? ''))) ?>">
                        <td class="drag-handle" title="Trage pentru a schimba ordinea">☰</td>
                        <td>
                            <?php if (!empty($project['primary_media'])): ?>
                                <?php
                                $mediaStyle = sprintf(
                                    '--crop-x:%s%%;--crop-y:%s%%;--zoom:%s;--fit:%s;--rotation:%sdeg;',
                                    (float) ($project['crop_x'] ?? 50),
                                    (float) ($project['crop_y'] ?? 50),
                                    (float) ($project['crop_zoom'] ?? 1),
                                    e((string) ($project['fit_mode'] ?? 'contain')),
                                    (int) ($project['rotation'] ?? 0)
                                );
                                ?>

                                <div class="table-media">
                                    <?php if (($project['media_type'] ?? 'image') === 'video'): ?>
                                        <video
                                            src="../<?= e((string) $project['primary_media']) ?>"
                                            muted loop autoplay playsinline
                                            style="<?= $mediaStyle ?>"
                                        ></video>
                                    <?php else: ?>
                                        <img
                                            src="../<?= e((string) $project['primary_media']) ?>"
                                            alt=""
                                            style="<?= $mediaStyle ?>"
                                        >
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="no-thumb">Fără media</div>
                            <?php endif; ?>
                        </td>

                        <td class="title-cell">
                            <strong><?= e((string) $project['title']) ?></strong>
                            <span><?= e((string) ($project['description'] ?? '')) ?></span>
                            <?php if (!empty($project['primary_name'])): ?><span class="file-label">Fișier: <?= e((string)$project['primary_name']) ?></span><?php endif; ?>
                        </td>

                        <td><?= e($categories[$project['category']] ?? (string) $project['category']) ?></td>
                        <td><?= (int) $project['media_count'] ?>/4</td>

                        <td>
                            <?php if ((int) $project['is_published'] === 1): ?>
                                <span class="badge badge-green">Publicat</span>
                            <?php else: ?>
                                <span class="badge">Ciornă</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="row-actions">
                                <a class="btn" href="project-edit.php?id=<?= (int) $project['id'] ?>">
                                    Editează
                                </a>
                                <a class="btn btn-danger" href="project-sterge.php?id=<?= (int) $project['id'] ?>">
                                    Șterge
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<script>
// Click pe imagine deschide direct editorul proiectului.
document.querySelectorAll('tr[data-project-id]').forEach(row=>{
  const media=row.querySelector('.table-media,.no-thumb');
  if(!media)return;
  media.style.cursor='pointer';
  media.setAttribute('title','Editează proiectul și imaginile');
  media.addEventListener('click',()=>{ location.href=`project-edit.php?id=${row.dataset.projectId}`; });
});

// Căutare instantanee, fără reîncărcarea paginii.
const filters=document.querySelector('#projectFilters');
const search=filters?.querySelector('input[name="q"]');
const category=filters?.querySelector('select[name="category"]');
const resetFilters=document.querySelector('#resetProjectFilters');
const countLabel=document.querySelector('#projectCount');
const filterHint=document.querySelector('#filterHint');
const rows=[...document.querySelectorAll('tr[data-project-id]')];

const normalizeText=(value='')=>String(value)
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g,'')
  .toLowerCase()
  .trim();

function filterProjects(){
  const q=normalizeText(search?.value);
  const cat=category?.value || '';
  let visible=0;
  rows.forEach(row=>{
    const matchesText=!q || normalizeText(row.dataset.search).includes(q);
    const matchesCategory=!cat || row.dataset.category===cat;
    const show=matchesText && matchesCategory;
    row.hidden=!show;
    if(show) visible++;
  });
  const filtered=Boolean(q || cat);
  resetFilters.hidden=!filtered;
  filterHint.hidden=!filtered;
  if(countLabel) countLabel.textContent=`${visible} ${visible===1?'lucrare':'lucrări'}`;
  rows.forEach(row=>row.draggable=!filtered);
}

filters?.addEventListener('submit',event=>event.preventDefault());
search?.addEventListener('input',filterProjects);
category?.addEventListener('change',filterProjects);
resetFilters?.addEventListener('click',()=>{
  if(search) search.value='';
  if(category) category.value='';
  filterProjects();
  search?.focus();
});

// Ordinea proiectelor se schimbă prin tragere cu mouse-ul.
const tbody=document.querySelector('.table-wrap tbody');let dragged=null;
tbody?.addEventListener('dragstart',e=>{dragged=e.target.closest('tr[data-project-id]');dragged?.classList.add('dragging')});
tbody?.addEventListener('dragend',()=>{dragged?.classList.remove('dragging');dragged=null;saveProjectOrder()});
tbody?.addEventListener('dragover',e=>{e.preventDefault();const target=e.target.closest('tr[data-project-id]');if(!target||target===dragged)return;const r=target.getBoundingClientRect();tbody.insertBefore(dragged,e.clientY<r.top+r.height/2?target:target.nextSibling)});
function saveProjectOrder(){const ids=[...tbody.querySelectorAll('tr[data-project-id]')].map(row=>row.dataset.projectId);fetch('reorder-projects.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({ids,csrf:'<?= e(csrfToken()) ?>'})}).catch(()=>{});}
</script>

<script src="admin-media-drop.js?v=76"></script>
</body>
</html>
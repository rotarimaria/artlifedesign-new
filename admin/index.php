<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/clients.php';
requireAdmin();

$totalProjects = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$publishedProjects = (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE is_published = 1')->fetchColumn();
ensureClientsSchema($pdo);
$clientLogos = (int) $pdo->query('SELECT COUNT(*) FROM clients WHERE is_active = 1')->fetchColumn();
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Administrare | Art Life Design</title>
<?php require __DIR__ . '/_admin_styles.php'; ?>
<style>
/* Dashboard compact: încape pe ecranul laptopului fără derulare. */
body.admin-dashboard-page{overflow-x:hidden;padding-top:78px}

.admin-dashboard-topbar{
  min-height:78px;
  padding:0 30px;
}

.admin-dashboard{
  width:min(1285px,calc(100% - 56px));
  margin:0 auto;
  padding:44px 0 34px;
}

.admin-dashboard-head{margin:0 0 30px}
.admin-dashboard-head .eyebrow{margin-bottom:14px}
.admin-dashboard-head h1{
  margin:0;
  font-size:58px;
  line-height:.98;
  font-weight:650;
  letter-spacing:-.045em;
}
.admin-dashboard-head p{
  margin:15px 0 0;
  color:var(--muted);
  font-size:16px;
}

.dashboard-stats{
  display:grid;
  grid-template-columns:repeat(2,minmax(0,1fr));
  gap:16px;
  margin:0 0 28px;
}
.dashboard-stat{
  min-height:120px;
  padding:24px 26px;
  border:1px solid var(--border);
  border-radius:20px;
  background:#0d0d10;
  display:flex;
  flex-direction:column;
  justify-content:center;
}
.dashboard-stat strong{
  font-size:34px;
  line-height:1;
  color:var(--white);
  letter-spacing:-.035em;
}
.dashboard-stat span{
  margin-top:12px;
  color:rgba(242,242,245,.72);
  font-size:15px;
}

.dashboard-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:16px;
}
.dashboard-card{
  min-height:240px;
  padding:26px 24px 24px;
  border:1px solid var(--border);
  border-radius:20px;
  background:#0d0d10;
  display:flex;
  flex-direction:column;
  transition:border-color .18s ease,background .18s ease,transform .18s ease;
}
.dashboard-card:hover,.dashboard-card:focus-visible{
  transform:translateY(-2px);
  border-color:rgba(220,220,223,.38);
  background:#0f0f12;
  outline:none;
}
.dashboard-card .eyebrow{
  font-size:11px;
  letter-spacing:.03em;
}
.dashboard-card h2{
  margin:15px 0 11px;
  font-size:24px;
  line-height:1.15;
  letter-spacing:-.025em;
}
.dashboard-card p{
  margin:0;
  color:var(--muted);
  font-size:14px;
  line-height:1.5;
}
.dashboard-card .dashboard-link{
  margin-top:auto;
  color:var(--green);
  font-size:13px;
  font-weight:600;
}
.dashboard-card .dashboard-link::after{content:" →"}

/* Pe dashboard nu există buton Înapoi. */
.admin-dashboard-page .admin-back,.admin-dashboard-page .admin-back-btn{display:none!important}

/* Ajustare pentru laptopuri cu ecran mai scund. */
@media(max-height:760px) and (min-width:901px){
  .admin-dashboard{padding:34px 0 28px}
  .admin-dashboard-head{margin-bottom:24px}
  .admin-dashboard-head h1{font-size:50px}
  .admin-dashboard-head p{margin-top:11px;font-size:14px}
  .dashboard-stats{margin-bottom:20px}
  .dashboard-stat{min-height:100px;padding:19px 22px}
  .dashboard-stat strong{font-size:31px}
  .dashboard-stat span{margin-top:8px;font-size:14px}
  .dashboard-card{min-height:200px;padding:22px}
  .dashboard-card h2{font-size:22px}
  .dashboard-card p{font-size:13px}
}

@media(max-width:900px){
  body.admin-dashboard-page{overflow:auto}
  .admin-dashboard{width:min(100% - 30px,1285px);padding:36px 0 54px}
  .admin-dashboard-head h1{font-size:46px}
  .dashboard-stats{grid-template-columns:1fr;margin-bottom:18px}
  .dashboard-grid{grid-template-columns:1fr}
  .dashboard-card{min-height:180px}
}
</style>
</head>
<body class="admin-dashboard-page">
<header class="topbar admin-fixed-bar admin-dashboard-topbar">
  <a class="brand admin-text-brand" href="index.php">ArtLife <span>Admin</span></a>
  <div class="top-actions">
    <a class="btn btn-ghost" href="../index.html" target="_blank" rel="noopener">Vezi site-ul ↗</a>
    <a class="btn btn-ghost" href="logout.php">Ieșire</a>
  </div>
</header>

<main class="admin-dashboard">
  <section class="admin-dashboard-head">
    <div class="eyebrow">Panou administrativ</div>
    <h1>Bun venit.</h1>
    <p>De aici administrezi conținutul site-ului și proiectele.</p>
  </section>

  <section class="dashboard-stats" aria-label="Rezumat">
    <div class="dashboard-stat"><strong><?= $totalProjects ?></strong><span>Proiecte în total</span></div>
    <div class="dashboard-stat"><strong><?= $publishedProjects ?></strong><span>Proiecte publicate</span></div>
  </section>

  <section class="dashboard-grid" aria-label="Administrare">
    <a class="dashboard-card" href="homepage/">
      <div class="eyebrow">Homepage</div>
      <h2>Pagina principală</h2>
      <p>Texte, imagini, servicii și secțiuni.</p>
      <span class="dashboard-link">Editează pagina</span>
    </a>

    <a class="dashboard-card" href="lucrari/">
      <div class="eyebrow">Portofoliu</div>
      <h2>Pagina Lucrări</h2>
      <p>Textele și opțiunile paginii de portofoliu.</p>
      <span class="dashboard-link">Editează pagina</span>
    </a>

    <a class="dashboard-card" href="project.php">
      <div class="eyebrow">Proiecte</div>
      <h2>Lucrări / Carduri</h2>
      <p>Adaugă, editează și gestionează proiectele, imaginile și video.</p>
      <span class="dashboard-link">Deschide proiectele</span>
    </a>
    <a class="dashboard-card" href="design.php">
      <div class="eyebrow">Aspect website</div>
      <h2>Design și culori</h2>
      <p>Personalizează fundalurile, textele, butoanele și efectele de lumină pe fiecare pagină.</p>
      <span class="dashboard-link">Editează designul</span>
    </a>
  </section>
</main>
<script src="admin-media-drop.js?v=76"></script>
</body>
</html>

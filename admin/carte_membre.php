<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Carte Membre — Bibliothèque Nationale de Djibouti</title>
<?php
require_once '../config.php';
requireLogin('admin','bibliothecaire','superadmin');
$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo '<script>alert("ID requis");window.close();</script>'; exit; }
$pdo = getDB();
$stmt = $pdo->prepare("SELECT m.*,u.nom AS univ_nom,u.code AS univ_code,u.logo_emoji FROM membre m JOIN universite u ON u.id_univ=m.id_univ WHERE m.id_membre=?");
$stmt->execute([$id]);
$m = $stmt->fetch();
if (!$m) { echo '<p>Membre non trouvé</p>'; exit; }

// Compter emprunts actifs
$ea = (int)$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_membre=? AND statut!='rendu'")->execute([$id]) ? $pdo->query("SELECT COUNT(*) FROM emprunt WHERE id_membre=$id AND statut!='rendu'")->fetchColumn() : 0;
?>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap');
  * { margin:0; padding:0; box-sizing:border-box; }
  body { background:#f0f4fc; display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:100vh; padding:20px; font-family:'DM Sans',sans-serif; }
  .controls { margin-bottom:20px; display:flex; gap:10px; }
  .btn { padding:10px 20px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; border:none; font-family:'DM Sans',sans-serif; transition:all .15s; }
  .btn-print { background:#0E47A1; color:#fff; }
  .btn-print:hover { background:#083580; }
  .btn-back  { background:#fff; border:1.5px solid #D4DDF5; color:#2C3E6B; }

  /* CARTE RECTO */
  .card-wrap { display:flex; flex-direction:column; gap:16px; }
  .card {
    width: 340px;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 16px 48px rgba(14,71,161,.25);
    page-break-inside: avoid;
  }

  /* Recto */
  .card-front {
    background: linear-gradient(140deg, #071535 0%, #0E47A1 45%, #1B8B3B 100%);
    padding: 22px;
    color: #fff;
    position: relative;
    height: 210px;
  }
  .card-front::before {
    content: '';
    position: absolute;
    inset: 0;
    background: repeating-linear-gradient(45deg,rgba(255,255,255,.02) 0,rgba(255,255,255,.02) 1px,transparent 0,transparent 50%);
    background-size: 16px 16px;
  }
  .flag-bar { position:absolute; top:0; left:0; right:0; height:4px; background:linear-gradient(to right,#0E47A1 33.33%,#1B8B3B 33.33% 66.66%,#fff 66.66%); }
  .cf-top { display:flex; justify-content:space-between; align-items:flex-start; margin-top:6px; position:relative; }
  .cf-logo { font-size:28px; }
  .cf-brand { text-align:right; }
  .cf-brand-name { font-family:'Playfair Display',serif; font-size:11px; font-weight:700; line-height:1.3; }
  .cf-brand-sub  { font-size:8px; opacity:.5; letter-spacing:1px; text-transform:uppercase; }
  .cf-univ { font-size:9px; opacity:.6; text-transform:uppercase; letter-spacing:1.5px; margin-top:12px; position:relative; }
  .cf-name { font-family:'Playfair Display',serif; font-size:20px; font-weight:900; margin-top:4px; position:relative; line-height:1.2; }
  .cf-type { margin-top:6px; position:relative; }
  .cf-chip { display:inline-block; background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.25); border-radius:99px; padding:2px 10px; font-size:9px; text-transform:uppercase; letter-spacing:1px; }
  .cf-bottom { position:absolute; bottom:18px; left:22px; right:22px; display:flex; justify-content:space-between; align-items:flex-end; }
  .cf-carte { font-family:'JetBrains Mono',monospace; font-size:14px; font-weight:500; letter-spacing:2px; }
  .cf-exp { font-size:8px; opacity:.5; text-transform:uppercase; }

  /* Verso */
  .card-back {
    background: #fff;
    padding: 18px 22px;
    border-top: none;
  }
  .cb-row { display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid #EEF3FB; font-size:11.5px; }
  .cb-row:last-child { border:none; }
  .cb-lbl { color:#7B90BE; font-weight:500; }
  .cb-val { font-weight:600; color:#0A1628; }
  .cb-rule { font-size:9px; color:#7B90BE; line-height:1.6; margin-top:10px; padding-top:8px; border-top:1px dashed #D4DDF5; }

  @media print {
    body { background:white; }
    .controls { display:none; }
    .card { box-shadow:none; }
  }
</style>
</head>
<body>
<div class="controls">
  <button class="btn btn-back" onclick="window.close()">← Retour</button>
  <button class="btn btn-print" onclick="window.print()">🖨️ Imprimer la carte</button>
</div>

<div class="card-wrap">
  <!-- RECTO -->
  <div class="card">
    <div class="card-front">
      <div class="flag-bar"></div>
      <div class="cf-top">
        <div class="cf-logo">📚</div>
        <div class="cf-brand">
          <div class="cf-brand-name">Bibliothèque Nationale de Djibouti<br>Djibouti</div>
          <div class="cf-brand-sub"><?= h($m['logo_emoji'].' '.$m['univ_code']) ?></div>
        </div>
      </div>
      <div class="cf-univ"><?= h($m['univ_nom']) ?></div>
      <div class="cf-name"><?= h($m['prenom'].' '.$m['nom']) ?></div>
      <div class="cf-type"><span class="cf-chip"><?= ucfirst($m['type_membre']) ?></span><?php if($m['filiere']): ?>&nbsp;<span class="cf-chip"><?= h($m['filiere']) ?></span><?php endif; ?></div>
      <div class="cf-bottom">
        <div>
          <div class="cf-exp">N° Carte</div>
          <div class="cf-carte"><?= h($m['numero_carte']) ?></div>
        </div>
        <div style="text-align:right">
          <div class="cf-exp">Inscrit le</div>
          <div style="font-size:11px;opacity:.75"><?= date('d/m/Y', strtotime($m['date_inscription'])) ?></div>
        </div>
      </div>
    </div>

    <!-- VERSO -->
    <div class="card-back">
      <div class="cb-row"><span class="cb-lbl">Email</span><span class="cb-val"><?= h($m['email'] ?? '—') ?></span></div>
      <div class="cb-row"><span class="cb-lbl">Téléphone</span><span class="cb-val"><?= h($m['telephone'] ?? '—') ?></span></div>
      <div class="cb-row"><span class="cb-lbl">Filière</span><span class="cb-val"><?= h($m['filiere'] ?? '—') ?></span></div>
      <div class="cb-row"><span class="cb-lbl">Niveau</span><span class="cb-val"><?= h($m['niveau'] ?? '—') ?></span></div>
      <div class="cb-row"><span class="cb-lbl">Emprunts actifs</span><span class="cb-val"><?= $ea ?></span></div>
      <div class="cb-rule">
        Cette carte est la propriété de <?= h($m['univ_nom']) ?>.
        En cas de perte, contactez immédiatement la bibliothèque.
        Durée d'emprunt : <?= DUREE_STD ?> jours • Amende : <?= TARIF_JOUR ?> FDJ/jour de retard.
      </div>
    </div>
  </div>
</div>
</body>
</html>

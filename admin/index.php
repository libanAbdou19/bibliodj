<?php
require_once '../config.php';
requireLogin('admin','superadmin');
updateRetards(getUnivId());
$page='dashboard';$pdo=getDB();$idUniv=getUnivId();$isSA=isSuperAdmin();

// KPIs
$w  = ($idUniv&&!$isSA)?" WHERE id_univ=$idUniv":'';
$wa = ($idUniv&&!$isSA)?" AND id_univ=$idUniv":'';
$nb_livres  = (int)$pdo->query("SELECT COUNT(*) FROM livre$w")->fetchColumn();
$nb_membres = (int)$pdo->query("SELECT COUNT(*) FROM membre WHERE actif=1".($idUniv&&!$isSA?" AND id_univ=$idUniv":''))->fetchColumn();
$nb_actifs  = (int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE e.statut!='rendu'$wa")->fetchColumn();
$nb_retards = (int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE e.statut='retard'$wa")->fetchColumn();
$amendes    = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM amende WHERE statut='impayee'".($idUniv&&!$isSA?" AND id_univ=$idUniv":''))->fetchColumn();
$nb_dem     = (int)$pdo->query("SELECT COUNT(*) FROM inscription_demande WHERE statut='en_attente'".($idUniv&&!$isSA?" AND id_univ=$idUniv":''))->fetchColumn();

// Emprunts récents
$wj = ($idUniv&&!$isSA)?" AND e.id_univ=$idUniv":'';
$emprunts = $pdo->query("SELECT e.*,CONCAT(m.prenom,' ',m.nom) AS mnom,l.titre AS ltitre,u.code AS univ FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre JOIN livre l ON l.id_livre=e.id_livre JOIN universite u ON u.id_univ=e.id_univ WHERE 1=1$wj ORDER BY e.id_emprunt DESC LIMIT 8")->fetchAll();

// Demandes en attente
$wdi = ($idUniv&&!$isSA)?" AND d.id_univ=$idUniv":'';
$demandes = $pdo->query("SELECT d.*,u.nom AS univ_nom FROM inscription_demande d JOIN universite u ON u.id_univ=d.id_univ WHERE d.statut='en_attente'$wdi ORDER BY d.date_demande DESC LIMIT 5")->fetchAll();

// Stats par université (super admin)
$stats_univ = [];
if($isSA){
  $stats_univ = $pdo->query("SELECT u.*,COUNT(DISTINCT l.id_livre) AS nb_livres,COUNT(DISTINCT m.id_membre) AS nb_membres,(SELECT COUNT(*) FROM emprunt e WHERE e.id_univ=u.id_univ AND e.statut!='rendu') AS nb_actifs FROM universite u LEFT JOIN livre l ON l.id_univ=u.id_univ LEFT JOIN membre m ON m.id_univ=u.id_univ AND m.actif=1 WHERE u.actif=1 GROUP BY u.id_univ ORDER BY u.id_univ")->fetchAll();
}
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Admin — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title"><?= $isSA?'Tableau de bord — Toutes universités':'Tableau de bord Administrateur' ?></div>
      <div class="tb-sub"><?= $isSA?'Vue nationale — Bibliothèque Nationale de Djibouti':h(getUniv()['nom']??'') ?></div>
    </div>
    <div class="tb-right">
      <?php if($nb_dem>0): ?>
      <a href="inscriptions.php" class="btn btn-gold btn-sm">📝 <?= $nb_dem ?> demande<?= $nb_dem>1?'s':'' ?> en attente</a>
      <?php endif; ?>
      <a href="../index.php" class="btn btn-outline btn-sm" target="_blank">🌐 Site public</a>
    </div>
  </header>
  <div class="content">

    <!-- KPIs -->
    <div class="kpi-row">
      <div class="kpi kpi-b"><div class="kpi-ico">📚</div><div class="kpi-val"><?= $nb_livres ?></div><div class="kpi-lbl">Livres au catalogue</div></div>
      <div class="kpi kpi-g"><div class="kpi-ico">👥</div><div class="kpi-val"><?= $nb_membres ?></div><div class="kpi-lbl">Membres actifs</div></div>
      <div class="kpi kpi-o"><div class="kpi-ico">🔄</div><div class="kpi-val"><?= $nb_actifs ?></div><div class="kpi-lbl">Emprunts en cours</div></div>
      <div class="kpi kpi-r"><div class="kpi-ico">⚠️</div><div class="kpi-val"><?= $nb_retards ?></div><div class="kpi-lbl">Retards</div></div>
    </div>

    <?php if($isSA&&!empty($stats_univ)): ?>
    <!-- Vue universités (super admin) -->
    <div class="card" style="margin-bottom:16px">
      <div class="card-head"><div><div class="card-title">🏛️ Vue par université</div><div class="card-sub">Statistiques nationales en temps réel</div></div></div>
      <div class="tw">
        <table>
          <thead><tr><th>Université</th><th>Code</th><th>Livres</th><th>Membres</th><th>Emprunts actifs</th><th>Statut</th></tr></thead>
          <tbody>
            <?php foreach($stats_univ as $su): ?>
            <tr>
              <td><strong><?= h($su['logo_emoji'].' '.$su['nom']) ?></strong></td>
              <td><span class="badge b-blue"><?= h($su['code']) ?></span></td>
              <td><?= $su['nb_livres'] ?></td>
              <td><?= $su['nb_membres'] ?></td>
              <td><?= $su['nb_actifs'] ?></td>
              <td><span class="badge b-green">Active</span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <div class="g2">
      <!-- Emprunts récents -->
      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Emprunts récents</div><div class="card-sub">8 derniers enregistrements</div></div>
          <a href="emprunts.php" class="btn btn-outline btn-sm">Voir tout</a>
        </div>
        <div class="tw">
          <table>
            <thead><tr><?= $isSA?'<th>Univ.</th>':'' ?><th>Membre</th><th>Livre</th><th>Limite</th><th>Statut</th></tr></thead>
            <tbody>
              <?php foreach($emprunts as $e):
                $cls=['actif'=>'b-green','retard'=>'b-red','rendu'=>'b-gray'];
              ?>
              <tr>
                <?= $isSA?"<td><span class='badge b-blue'>".h($e['univ'])."</span></td>":'' ?>
                <td><strong><?= h($e['mnom']) ?></strong></td>
                <td><?= h(mb_substr($e['ltitre'],0,26)).'…' ?></td>
                <td><?= $e['date_retour_prevue'] ?></td>
                <td><span class="badge <?= $cls[$e['statut']]??'' ?>"><?= $e['statut'] ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($emprunts)): ?>
              <tr><td colspan="5"><div class="empty"><div class="empty-ico">🔄</div><p>Aucun emprunt</p></div></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Résumé + Demandes -->
      <div style="display:flex;flex-direction:column;gap:14px">
        <div class="card">
          <div class="card-head"><div class="card-title">Résumé financier</div></div>
          <div class="srow"><span>Amendes impayées</span><span class="sv" style="color:var(--dj-red)"><?= number_format($amendes,0,'.',' ') ?> FDJ</span></div>
          <div class="srow"><span>Tarif retard</span><span class="sv"><?= TARIF_JOUR ?> FDJ/jour</span></div>
          <div class="srow"><span>Durée emprunt</span><span class="sv"><?= DUREE_STD ?> jours</span></div>
          <div class="srow"><span>Max. simultanés</span><span class="sv"><?= MAX_EMPRUNTS ?> livres</span></div>
          <a href="amendes.php" class="btn btn-red btn-sm btn-block" style="margin-top:12px">💰 Gérer les amendes</a>
        </div>

        <?php if($nb_dem>0): ?>
        <div class="card">
          <div class="card-head"><div class="card-title">📝 Demandes en attente</div><a href="inscriptions.php" class="btn btn-outline btn-sm">Voir tout</a></div>
          <?php foreach($demandes as $d): ?>
          <div class="srow" style="flex-direction:column;align-items:flex-start;gap:6px">
            <div style="font-weight:600"><?= h($d['prenom'].' '.$d['nom']) ?></div>
            <div style="display:flex;gap:6px;align-items:center">
              <span class="badge b-blue"><?= $d['type_membre'] ?></span>
              <?php if($isSA): ?><span class="badge b-gray"><?= h($d['univ_nom']) ?></span><?php endif; ?>
              <button class="btn btn-green btn-xs" onclick="approuver(<?= $d['id_demande'] ?>)">✓</button>
              <button class="btn btn-red btn-xs" onclick="rejeter(<?= $d['id_demande'] ?>)">✗</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
<div id="toasts"></div>
<script>
function toast(m,t='ok'){const i={ok:'✅',err:'❌',info:'ℹ️'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}
async function approuver(id){
  const r=await fetch('../api/inscriptions.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_demande:id,action:'approuver'})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)setTimeout(()=>location.reload(),1500);
}
async function rejeter(id){
  if(!confirm('Rejeter cette demande ?'))return;
  const r=await fetch('../api/inscriptions.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_demande:id,action:'rejeter'})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)setTimeout(()=>location.reload(),1200);
}
</script>
</body></html>

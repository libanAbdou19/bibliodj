<?php // etudiant/index.php
require_once '../config.php';requireLogin('etudiant','enseignant');
updateRetards(getUnivId());
$page='dashboard';$pdo=getDB();$idM=getMembreId();
$membre=$pdo->prepare("SELECT * FROM membre WHERE id_membre=?");$membre->execute([$idM]);$membre=$membre->fetch();
$nb_actifs=(int)$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_membre=? AND statut!='rendu'")->execute([$idM])?$pdo->query("SELECT COUNT(*) FROM emprunt WHERE id_membre=$idM AND statut!='rendu'")->fetchColumn():0;
$nb_total =(int)$pdo->query("SELECT COUNT(*) FROM emprunt WHERE id_membre=$idM")->fetchColumn();
$amendes  =(float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM amende WHERE id_membre=$idM AND statut='impayee'")->fetchColumn();
$emprunts =$pdo->query("SELECT e.*,l.titre,l.auteur,DATEDIFF(CURRENT_DATE,e.date_retour_prevue) AS jours FROM emprunt e JOIN livre l ON l.id_livre=e.id_livre WHERE e.id_membre=$idM ORDER BY e.id_emprunt DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mon espace — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.welcome{background:linear-gradient(135deg,var(--dj-blue),var(--dj-green));border-radius:var(--rad-lg);padding:26px;color:#fff;position:relative;overflow:hidden;margin-bottom:18px;}
.welcome::after{content:'📚';position:absolute;right:16px;top:50%;transform:translateY(-50%);font-size:80px;opacity:.12;}
.wt{font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:700;margin-bottom:4px;}
.ws{font-size:13px;opacity:.8;margin-bottom:14px;}
.wb{display:flex;gap:10px;flex-wrap:wrap;}
.wbg{background:rgba(255,255,255,.14);padding:5px 14px;border-radius:99px;font-size:11px;}
</style>
</head><body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Mon tableau de bord</div><div class="tb-sub">Bienvenue sur votre espace bibliothèque</div></div>
    <div class="tb-right"><a href="catalogue.php" class="btn btn-primary btn-sm">📖 Explorer le catalogue</a></div>
  </header>
  <div class="content">
    <?php if($membre): ?>
    <div class="welcome">
      <div class="wt">Bonjour, <?=h($membre['prenom'].' '.$membre['nom'])?> 👋</div>
      <div class="ws">Votre espace bibliothèque — <?=h(getUniv()['nom']??'') ?></div>
      <div class="wb">
        <span class="wbg"><?=ucfirst($membre['type_membre'])?></span>
        <span class="wbg"><?=h($membre['filiere']??'—')?></span>
        <span class="wbg">🪪 <?=h($membre['numero_carte'])?></span>
      </div>
    </div>
    <?php endif; ?>

    <?php if($amendes>0): ?>
    <div class="alert a-danger">⚠️ Vous avez <strong><?=number_format($amendes,0).' FDJ'?></strong> d'amendes impayées. Présentez-vous à la bibliothèque pour les régler — tout nouvel emprunt est bloqué.</div>
    <?php endif; ?>

    <div class="kpi-row kpi-row3">
      <div class="kpi kpi-b"><div class="kpi-ico">🔄</div><div class="kpi-val"><?=$nb_actifs?></div><div class="kpi-lbl">Emprunts en cours</div></div>
      <div class="kpi kpi-g"><div class="kpi-ico">📚</div><div class="kpi-val"><?=$nb_total?></div><div class="kpi-lbl">Total emprunts</div></div>
      <div class="kpi kpi-r"><div class="kpi-ico">💰</div><div class="kpi-val"><?=number_format($amendes,0)?></div><div class="kpi-lbl">Amendes FDJ</div></div>
    </div>

    <div class="g2">
      <div class="card">
        <div class="card-head"><div><div class="card-title">Mes derniers emprunts</div></div><a href="emprunts.php" class="btn btn-outline btn-sm">Voir tout</a></div>
        <div class="tw">
          <table>
            <thead><tr><th>Livre</th><th>Emprunté le</th><th>Limite</th><th>Statut</th></tr></thead>
            <tbody>
              <?php foreach($emprunts as $e):$j=max(0,(int)$e['jours']);$cls=['actif'=>'b-green','retard'=>'b-red','rendu'=>'b-gray','en_attente'=>'b-blue'];?>
              <tr>
                <td><strong><?=h(mb_substr($e['titre'],0,28))?>…</strong><br><small style="color:var(--muted)"><?=h($e['auteur'])?></small></td>
                <td><?=$e['date_emprunt']?></td>
                <td><?=$e['date_retour_prevue']?><?=$j>0?" <span class='badge b-red'>+{$j}j</span>":''?></td>
                <td><span class="badge <?=$cls[$e['statut']]?>"><?=$e['statut']?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($emprunts)):?><tr><td colspan="4"><div class="empty"><div class="empty-ico">📖</div><p>Aucun emprunt. <a href="catalogue.php" style="color:var(--dj-blue)">Explorer le catalogue →</a></p></div></td></tr><?php endif;?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><div class="card-title">📋 Règlement bibliothèque</div></div>
        <div class="srow"><span>Durée d'emprunt</span><span class="sv"><?=DUREE_STD?> jours</span></div>
        <div class="srow"><span>Amende retard</span><span class="sv"><?=TARIF_JOUR?> FDJ/jour</span></div>
        <div class="srow"><span>Max. simultanés</span><span class="sv"><?=MAX_EMPRUNTS?> livres</span></div>
        <div class="srow"><span>Horaires</span><span class="sv">8h — 17h</span></div>
        <div class="srow"><span>Jours de fermeture</span><span class="sv">Vendredi, Dimanche</span></div>
        <a href="catalogue.php" class="btn btn-primary btn-sm btn-block" style="margin-top:14px">📖 Voir le catalogue</a>
      </div>
    </div>
  </div>
</div>
</body></html>

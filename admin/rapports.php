<?php
require_once '../config.php';
requireLogin('admin','superadmin');
$page='rapports';$isSA=isSuperAdmin();$idUniv=getUnivId();$pdo=getDB();
$w=($idUniv&&!$isSA)?" WHERE id_univ=$idUniv":'';
$wa=($idUniv&&!$isSA)?" AND e.id_univ=$idUniv":'';
// Stats globales
$nb_livres  =(int)$pdo->query("SELECT COUNT(*) FROM livre$w")->fetchColumn();
$nb_membres =(int)$pdo->query("SELECT COUNT(*) FROM membre WHERE actif=1".($idUniv&&!$isSA?" AND id_univ=$idUniv":''))->fetchColumn();
$nb_emprunts=(int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE 1=1$wa")->fetchColumn();
$total_am   =(float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM amende WHERE statut='payee'".($idUniv&&!$isSA?" AND id_univ=$idUniv":''))->fetchColumn();
// Top livres
$topL=$pdo->query("SELECT l.titre,l.auteur,COUNT(e.id_emprunt) AS nb FROM emprunt e JOIN livre l ON l.id_livre=e.id_livre WHERE 1=1$wa GROUP BY e.id_livre ORDER BY nb DESC LIMIT 8")->fetchAll();
// Emprunts par mois (6 derniers mois)
$mois=$pdo->query("SELECT DATE_FORMAT(e.date_emprunt,'%Y-%m') AS m,COUNT(*) AS nb FROM emprunt e WHERE e.date_emprunt>=DATE_SUB(CURRENT_DATE,INTERVAL 6 MONTH)$wa GROUP BY m ORDER BY m")->fetchAll();
// Par catégorie
$cats=$pdo->query("SELECT l.categorie,COUNT(e.id_emprunt) AS nb FROM emprunt e JOIN livre l ON l.id_livre=e.id_livre WHERE l.categorie IS NOT NULL$wa GROUP BY l.categorie ORDER BY nb DESC LIMIT 8")->fetchAll();
// Par type membre
$types=$pdo->query("SELECT m.type_membre,COUNT(e.id_emprunt) AS nb FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre WHERE 1=1$wa GROUP BY m.type_membre")->fetchAll();
// Top membres
$topM=$pdo->query("SELECT CONCAT(m.prenom,' ',m.nom) AS nom,m.numero_carte,COUNT(e.id_emprunt) AS nb FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre WHERE 1=1$wa GROUP BY e.id_membre ORDER BY nb DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rapports — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.chart-wrap{position:relative;height:260px;}
</style>
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Rapports & Statistiques</div><div class="tb-sub">Analyse complète de l'activité bibliothèque</div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="window.print()">🖨️ Imprimer</button>
    </div>
  </header>
  <div class="content">

    <!-- KPIs -->
    <div class="kpi-row" style="margin-bottom:22px">
      <div class="kpi kpi-b"><div class="kpi-bg">📚</div><div class="kpi-ico">📚</div><div class="kpi-val"><?=$nb_livres?></div><div class="kpi-lbl">Livres au catalogue</div></div>
      <div class="kpi kpi-g"><div class="kpi-bg">👥</div><div class="kpi-ico">👥</div><div class="kpi-val"><?=$nb_membres?></div><div class="kpi-lbl">Membres actifs</div></div>
      <div class="kpi kpi-o"><div class="kpi-bg">🔄</div><div class="kpi-ico">🔄</div><div class="kpi-val"><?=$nb_emprunts?></div><div class="kpi-lbl">Emprunts total</div></div>
      <div class="kpi kpi-r"><div class="kpi-bg">💰</div><div class="kpi-ico">💰</div><div class="kpi-val"><?=number_format($total_am,0)?></div><div class="kpi-lbl">FDJ encaissés</div></div>
    </div>

    <!-- Graphiques -->
    <div class="g22" style="margin-bottom:18px">
      <div class="card">
        <div class="card-head"><div><div class="card-title">📈 Emprunts par mois</div><div class="card-sub">6 derniers mois</div></div></div>
        <div class="chart-wrap"><canvas id="chartMois"></canvas></div>
      </div>
      <div class="card">
        <div class="card-head"><div><div class="card-title">🗂️ Par catégorie</div><div class="card-sub">Répartition des emprunts</div></div></div>
        <div class="chart-wrap"><canvas id="chartCat"></canvas></div>
      </div>
    </div>

    <div class="g22" style="margin-bottom:18px">
      <div class="card">
        <div class="card-head"><div><div class="card-title">🎓 Par type de membre</div></div></div>
        <div class="chart-wrap" style="height:200px"><canvas id="chartTypes"></canvas></div>
      </div>
      <div class="card">
        <div class="card-head"><div><div class="card-title">🏆 Top membres emprunteurs</div></div></div>
        <?php foreach($topM as $i=>$m): ?>
        <div class="srow">
          <div style="display:flex;align-items:center;gap:8px">
            <div class="av av-b av-sm" style="font-size:10px"><?=$i+1?></div>
            <div><div style="font-weight:600;font-size:12px"><?=h($m['nom'])?></div><div style="font-size:10px;color:var(--muted)"><?=h($m['numero_carte'])?></div></div>
          </div>
          <span class="badge b-blue"><?=$m['nb']?> emprunt<?=$m['nb']>1?'s':''?></span>
        </div>
        <?php endforeach; ?>
        <?php if(empty($topM)):?><div class="empty"><div class="empty-ico">👥</div><p>Pas de données</p></div><?php endif;?>
      </div>
    </div>

    <!-- Top livres -->
    <div class="card">
      <div class="card-head"><div><div class="card-title">📚 Livres les plus empruntés</div><div class="card-sub">Classement par nombre d'emprunts</div></div></div>
      <div class="tw">
        <table>
          <thead><tr><th>Rang</th><th>Titre</th><th>Auteur</th><th>Nb. emprunts</th><th>Popularité</th></tr></thead>
          <tbody>
            <?php
            $max=$topL[0]['nb']??1;
            foreach($topL as $i=>$l):$pct=round($l['nb']/$max*100);
            ?>
            <tr>
              <td><span class="badge <?=$i===0?'b-gold':($i===1?'b-gray':'b-blue')?>">#<?=$i+1?></span></td>
              <td><strong><?=h($l['titre'])?></strong></td>
              <td><?=h($l['auteur'])?></td>
              <td class="tc"><strong><?=$l['nb']?></strong></td>
              <td style="min-width:120px">
                <div style="background:var(--surface2);border-radius:99px;height:6px;overflow:hidden">
                  <div style="background:linear-gradient(90deg,var(--dj-blue),var(--dj-blue3));height:100%;width:<?=$pct?>%;border-radius:99px;transition:width .5s"></div>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($topL)):?><tr><td colspan="5"><div class="empty"><div class="empty-ico">📚</div><p>Aucun emprunt enregistré</p></div></td></tr><?php endif;?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
<div id="toasts"></div>
<script>
const BLUE='#0E47A1',GREEN='#1B8B3B',RED='#C62828',GOLD='#E8A020';
Chart.defaults.font.family="'DM Sans',sans-serif";
Chart.defaults.color='#4A5C8A';

// Graphique mois
const moisData=<?=json_encode(array_values($mois))?>;
new Chart(document.getElementById('chartMois'),{
  type:'bar',
  data:{
    labels:moisData.map(m=>m.m),
    datasets:[{label:'Emprunts',data:moisData.map(m=>m.nb),backgroundColor:BLUE+'33',borderColor:BLUE,borderWidth:2,borderRadius:6,borderSkipped:false}]
  },
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'#f0f4fc'},ticks:{precision:0}},x:{grid:{display:false}}}}
});

// Graphique catégories
const catData=<?=json_encode(array_values($cats))?>;
const palette=[BLUE,GREEN,RED,GOLD,'#7B2FBE','#006D77','#E76F51','#264653'];
new Chart(document.getElementById('chartCat'),{
  type:'doughnut',
  data:{
    labels:catData.map(c=>c.categorie),
    datasets:[{data:catData.map(c=>c.nb),backgroundColor:palette,borderWidth:2,borderColor:'#fff',hoverOffset:6}]
  },
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'right',labels:{boxWidth:10,padding:12,font:{size:11}}}}}
});

// Types membres
const typesData=<?=json_encode(array_values($types))?>;
new Chart(document.getElementById('chartTypes'),{
  type:'pie',
  data:{
    labels:typesData.map(t=>t.type_membre),
    datasets:[{data:typesData.map(t=>t.nb),backgroundColor:[BLUE,GREEN,GOLD],borderWidth:2,borderColor:'#fff'}]
  },
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:10,font:{size:11}}}}}
});
</script>
</body></html>

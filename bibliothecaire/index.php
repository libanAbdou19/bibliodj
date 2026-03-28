<?php // bibliothecaire/index.php
require_once '../config.php';
requireLogin('admin','bibliothecaire','superadmin');
updateRetards(getUnivId());
$page='dashboard';
$pdo=getDB();
$idUniv=getUnivId();
$wa=($idUniv)?"AND e.id_univ=$idUniv":'';
$nb_actifs =(int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE e.statut!='rendu'$wa")->fetchColumn();
$nb_retards=(int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE e.statut='retard'$wa")->fetchColumn();
$nb_amendes=(int)$pdo->query("SELECT COUNT(*) FROM amende WHERE statut='impayee'".($idUniv?" AND id_univ=$idUniv":''))->fetchColumn();
$nb_livres =(int)$pdo->query("SELECT COUNT(*) FROM livre".($idUniv?" WHERE id_univ=$idUniv":" "))->fetchColumn();
$emprunts  = $pdo->query("SELECT e.*,CONCAT(m.prenom,' ',m.nom) AS mnom,m.numero_carte,l.titre AS ltitre,DATEDIFF(CURRENT_DATE,e.date_retour_prevue) AS jours FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre JOIN livre l ON l.id_livre=e.id_livre WHERE e.statut!='rendu'".(($idUniv)?" AND e.id_univ=$idUniv":'')." ORDER BY e.statut DESC,e.date_retour_prevue ASC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bibliothécaire — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_biblio.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Tableau de bord Bibliothécaire</div><div class="tb-sub"><?= date('l d F Y') ?></div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" id="btn-emp" onclick="openEmp()">+ Nouvel emprunt</button>
      <a href="isbn.php" class="btn btn-outline btn-sm">🔍 ISBN</a>
    </div>
  </header>
  <div class="content">
    <div class="kpi-row">
      <div class="kpi kpi-b"><div class="kpi-ico">📚</div><div class="kpi-val"><?=$nb_livres?></div><div class="kpi-lbl">Livres catalogue</div></div>
      <div class="kpi kpi-g"><div class="kpi-ico">🔄</div><div class="kpi-val"><?=$nb_actifs?></div><div class="kpi-lbl">Emprunts actifs</div></div>
      <div class="kpi kpi-r"><div class="kpi-ico">⚠️</div><div class="kpi-val"><?=$nb_retards?></div><div class="kpi-lbl">En retard</div></div>
      <div class="kpi kpi-o"><div class="kpi-ico">💰</div><div class="kpi-val"><?=$nb_amendes?></div><div class="kpi-lbl">Amendes impayées</div></div>
    </div>
    <div class="card">
      <div class="card-head">
        <div><div class="card-title">Emprunts en cours — Actions rapides</div><div class="card-sub">Cliquez "Retour" pour enregistrer un retour de livre</div></div>
        <a href="emprunts.php" class="btn btn-outline btn-sm">Voir tout</a>
      </div>
      <div class="tw">
        <table>
          <thead><tr><th>Membre</th><th>Livre</th><th>Date emprunt</th><th>Date limite</th><th>Retard</th><th>Statut</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach($emprunts as $e):$j=max(0,(int)$e['jours']); ?>
            <tr>
              <td><strong><?=h($e['mnom'])?></strong><br><small style="color:var(--muted);font-size:10px"><?=h($e['numero_carte'])?></small></td>
              <td><?=h(mb_substr($e['ltitre'],0,28))?>…</td>
              <td><?=$e['date_emprunt']?></td>
              <td><?=$e['date_retour_prevue']?></td>
              <td><?=$j>0?"<span class='badge b-red'>+{$j} j</span>":"<span class='badge b-green'>À jour</span>"?></td>
              <td><span class="badge <?=$e['statut']==='retard'?'b-red':'b-green'?>"><?=$e['statut']?></span></td>
              <td><button class="btn btn-primary btn-xs" onclick="openRetour(<?=$e['id_emprunt']?>)">↩ Retour</button></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($emprunts)):?><tr><td colspan="7"><div class="empty"><div class="empty-ico">✅</div><p>Aucun emprunt actif</p></div></td></tr><?php endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal emprunt -->
<div class="backdrop" id="m-emp">
  <div class="modal">
    <div class="mhead"><div><div class="mtitle">🔄 Enregistrer un emprunt</div></div><span class="mclose" onclick="closeM('m-emp')">×</span></div>
    <div class="fg"><label>Membre *</label><select id="e-m"><option value="">— Sélectionner le membre —</option></select></div>
    <div id="alert-amende" class="alert a-danger" style="display:none">⚠️ Ce membre a des amendes impayées. L'emprunt est bloqué.</div>
    <div class="fg"><label>Livre *</label><select id="e-l"><option value="">— Sélectionner le livre —</option></select></div>
    <div class="fr2">
      <div class="fg"><label>Date emprunt</label><input type="date" id="e-de"></div>
      <div class="fg"><label>Date retour prévue</label><input type="date" id="e-dr"></div>
    </div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-emp')">Annuler</button>
      <button class="btn btn-primary" id="btn-save-emp" onclick="saveEmp()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- Modal retour -->
<div class="backdrop" id="m-ret">
  <div class="modal" style="max-width:380px">
    <div class="mhead"><div><div class="mtitle">↩️ Enregistrer le retour</div></div><span class="mclose" onclick="closeM('m-ret')">×</span></div>
    <input type="hidden" id="ret-id">
    <div class="fg"><label>Date de retour effective</label><input type="date" id="ret-date"></div>
    <p style="font-size:13px;color:var(--muted);line-height:1.7">Une amende de <strong><?=TARIF_JOUR?> FDJ/jour</strong> sera automatiquement calculée si le livre est rendu en retard.</p>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-ret')">Annuler</button>
      <button class="btn btn-green" onclick="saveRetour()">✓ Confirmer le retour</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌',info:'ℹ️'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),5000);}

async function openEmp(){
  const [rm,rl]=await Promise.all([fetch('../api/membres.php').then(r=>r.json()),fetch('../api/livres.php').then(r=>r.json())]);
  const sm=document.getElementById('e-m');sm.innerHTML='<option value="">— Sélectionner le membre —</option>';
  (rm.data||[]).forEach(m=>sm.innerHTML+=`<option value="${m.id_membre}" data-amendes="${m.amendes_dues}">${m.prenom} ${m.nom} (${m.numero_carte})${m.amendes_dues>0?' ⚠️ AMENDE':''}</option>`);
  const sl=document.getElementById('e-l');sl.innerHTML='<option value="">— Sélectionner le livre —</option>';
  (rl.data||[]).filter(l=>l.nb_disponibles>0).forEach(l=>sl.innerHTML+=`<option value="${l.id_livre}">${l.titre} [${l.nb_disponibles} dispo]</option>`);
  const now=new Date();const ret=new Date();ret.setDate(ret.getDate()+<?=DUREE_STD?>);
  document.getElementById('e-de').value=now.toISOString().slice(0,10);
  document.getElementById('e-dr').value=ret.toISOString().slice(0,10);
  openM('m-emp');
}
document.getElementById('e-m')?.addEventListener('change',function(){
  const opt=this.options[this.selectedIndex];
  const am=parseFloat(opt.dataset.amendes||0);
  document.getElementById('alert-amende').style.display=am>0?'flex':'none';
  document.getElementById('btn-save-emp').disabled=am>0;
});

async function saveEmp(){
  const body={id_membre:parseInt(document.getElementById('e-m').value),id_livre:parseInt(document.getElementById('e-l').value),date_emprunt:document.getElementById('e-de').value,date_retour_prevue:document.getElementById('e-dr').value};
  if(!body.id_membre||!body.id_livre){toast('Sélectionnez membre et livre','err');return;}
  const r=await fetch('../api/emprunts.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-emp');setTimeout(()=>location.reload(),1500);}
}
function openRetour(id){document.getElementById('ret-id').value=id;document.getElementById('ret-date').value=new Date().toISOString().slice(0,10);openM('m-ret');}
async function saveRetour(){
  const body={id_emprunt:parseInt(document.getElementById('ret-id').value),date_retour_reelle:document.getElementById('ret-date').value};
  const r=await fetch('../api/emprunts.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-ret');setTimeout(()=>location.reload(),1500);}
}
</script>
</body></html>

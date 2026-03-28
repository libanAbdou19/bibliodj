<?php
require_once '../config.php';
requireLogin('admin', 'superadmin');
updateRetards(getUnivId());
$page = 'emprunts';
$isSA = isSuperAdmin();
$idUniv = getUnivId();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Emprunts — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title">Gestion des emprunts</div>
      <div class="tb-sub">Suivi de tous les emprunts en cours et historique</div>
    </div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Nouvel emprunt</button>
    </div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Membre, livre, carte…" oninput="ft()"></div>
      <select class="fsel" id="fs" onchange="ft()">
        <option value="">Tous statuts</option>
        <option value="actif">Actif</option>
        <option value="retard">En retard</option>
        <option value="rendu">Rendu</option>
      </select>
      <?php if ($isSA): ?>
      <select class="fsel" id="fu" onchange="ft()">
        <option value="">Toutes universités</option>
      </select>
      <?php endif; ?>
      <button class="btn btn-outline btn-sm" onclick="exportCSV()">📥 Exporter CSV</button>
    </div>

    <!-- Compteurs rapides -->
    <div class="kpi-row" style="margin-bottom:18px">
      <div class="kpi kpi-g"><div class="kpi-bg">🔄</div><div class="kpi-ico">🔄</div><div class="kpi-val" id="cnt-actif">—</div><div class="kpi-lbl">Emprunts actifs</div></div>
      <div class="kpi kpi-r"><div class="kpi-bg">⚠️</div><div class="kpi-ico">⚠️</div><div class="kpi-val" id="cnt-retard">—</div><div class="kpi-lbl">En retard</div></div>
      <div class="kpi kpi-b"><div class="kpi-bg">✅</div><div class="kpi-ico">✅</div><div class="kpi-val" id="cnt-rendu">—</div><div class="kpi-lbl">Rendus</div></div>
      <div class="kpi kpi-o"><div class="kpi-bg">📊</div><div class="kpi-ico">📊</div><div class="kpi-val" id="cnt-total">—</div><div class="kpi-lbl">Total</div></div>
    </div>

    <div class="card">
      <div class="tw">
        <table id="tbl">
          <thead>
            <tr>
              <?= $isSA ? '<th>Univ.</th>' : '' ?>
              <th>#</th>
              <th>Membre</th>
              <th>Livre</th>
              <th>Date emprunt</th>
              <th>Date limite</th>
              <th>Retour réel</th>
              <th>Retard</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="tbody">
            <tr><td colspan="10" style="text-align:center;padding:32px;color:var(--muted)">⏳ Chargement…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Nouvel emprunt -->
<div class="backdrop" id="m-add">
  <div class="modal">
    <div class="mhead">
      <div><div class="mtitle">🔄 Nouvel emprunt</div><div class="msub">Enregistrer un prêt de livre</div></div>
      <span class="mclose" onclick="closeM('m-add')">×</span>
    </div>
    <div id="alert-amende" class="alert a-danger" style="display:none">⚠️ Ce membre a des amendes impayées. Emprunt bloqué jusqu'au paiement.</div>
    <div class="fg"><label>Membre *</label><select id="e-m" onchange="checkAmende(this)"><option value="">— Sélectionner le membre —</option></select></div>
    <div class="fg"><label>Livre disponible *</label><select id="e-l"><option value="">— Sélectionner le livre —</option></select></div>
    <div class="fr2">
      <div class="fg"><label>Date d'emprunt</label><input type="date" id="e-de"></div>
      <div class="fg"><label>Date retour prévue</label><input type="date" id="e-dr"></div>
    </div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-save" onclick="saveEmp()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- Modal Retour -->
<div class="backdrop" id="m-ret">
  <div class="modal modal-sm">
    <div class="mhead">
      <div><div class="mtitle">↩️ Enregistrer le retour</div><div class="msub" id="ret-info"></div></div>
      <span class="mclose" onclick="closeM('m-ret')">×</span>
    </div>
    <input type="hidden" id="ret-id">
    <div class="fg"><label>Date de retour effective</label><input type="date" id="ret-date"></div>
    <p style="font-size:13px;color:var(--muted);line-height:1.7;margin-bottom:10px">
      Une amende de <strong><?= TARIF_JOUR ?> FDJ/jour</strong> sera calculée automatiquement en cas de retard.
    </p>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-ret')">Annuler</button>
      <button class="btn btn-green" onclick="saveRetour()">✓ Confirmer le retour</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
const isSA = <?= $isSA ? 'true' : 'false' ?>;
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){
  const icons={ok:'✅',err:'❌',info:'ℹ️'};
  const el=document.createElement('div');el.className=`toast ${t}`;
  el.innerHTML=`<span>${icons[t]||'ℹ️'}</span><span style="flex:1">${m}</span><span class="toast-close" onclick="this.parentElement.remove()">×</span>`;
  document.getElementById('toasts').appendChild(el);
  setTimeout(()=>el.remove(),5000);
}

let all=[];
async function load(){
  const r=await fetch('../api/emprunts.php');const d=await r.json();
  all=d.data||[];
  document.getElementById('cnt-actif').textContent  = all.filter(e=>e.statut==='actif').length;
  document.getElementById('cnt-retard').textContent = all.filter(e=>e.statut==='retard').length;
  document.getElementById('cnt-rendu').textContent  = all.filter(e=>e.statut==='rendu').length;
  document.getElementById('cnt-total').textContent  = all.length;
  render(all);

  // Charger univs pour filter
  if(isSA){
    const ru=await fetch('../api/public.php?action=univs');const du=await ru.json();
    const sel=document.getElementById('fu');
    (du.data||[]).forEach(u=>{sel.innerHTML+=`<option value="${u.code}">${u.code}</option>`;});
  }
}
const cls={actif:'b-green',retard:'b-red',rendu:'b-gray'};
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML=`<tr><td colspan="10"><div class="empty"><div class="empty-ico">🔄</div><p>Aucun emprunt trouvé</p></div></td></tr>`;return;}
  tb.innerHTML=rows.map(e=>{
    const j=e.jours_retard>0?e.jours_retard:0;
    return `<tr>
      ${isSA?`<td><span class="badge b-blue">${e.univ_code}</span></td>`:''}
      <td><code style="font-size:11px;color:var(--muted)">#${e.id_emprunt}</code></td>
      <td>
        <div style="display:flex;align-items:center;gap:8px">
          <div class="av av-b av-sm">${(e.membre_nom||'?')[0]}</div>
          <div><div style="font-weight:600;font-size:12.5px">${e.membre_nom}</div>
          <div style="font-size:10.5px;color:var(--muted)">${e.numero_carte}</div></div>
        </div>
      </td>
      <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${e.livre_titre}">${e.livre_titre}</td>
      <td>${e.date_emprunt}</td>
      <td>${e.date_retour_prevue}</td>
      <td>${e.date_retour_reelle||'<span style="color:var(--muted)">—</span>'}</td>
      <td>${j>0?`<span class="badge b-red">+${j}j / ${j*<?= TARIF_JOUR ?>} FDJ</span>`:'<span class="badge b-green">À jour</span>'}</td>
      <td><span class="badge ${cls[e.statut]||'b-gray'}">${e.statut}</span></td>
      <td>
        ${e.statut!=='rendu'?`<button class="btn btn-primary btn-xs" onclick="openRetour(${e.id_emprunt},'${e.membre_nom}','${e.livre_titre}')">↩ Retour</button>`:''}
      </td>
    </tr>`;
  }).join('');
}
function ft(){
  const q=document.getElementById('q').value.toLowerCase();
  const s=document.getElementById('fs').value;
  const u=document.getElementById('fu')?.value||'';
  render(all.filter(e=>{
    const str=`${e.membre_nom} ${e.livre_titre} ${e.numero_carte} ${e.isbn}`.toLowerCase();
    return(!q||str.includes(q))&&(!s||e.statut===s)&&(!u||e.univ_code===u);
  }));
}

async function openAdd(){
  const [rm,rl]=await Promise.all([
    fetch('../api/membres.php').then(r=>r.json()),
    fetch('../api/livres.php').then(r=>r.json())
  ]);
  const sm=document.getElementById('e-m');
  sm.innerHTML='<option value="">— Sélectionner le membre —</option>';
  (rm.data||[]).forEach(m=>sm.innerHTML+=`<option value="${m.id_membre}" data-am="${m.amendes_dues}">${m.prenom} ${m.nom} (${m.numero_carte})${parseFloat(m.amendes_dues)>0?' ⚠️':''}</option>`);
  const sl=document.getElementById('e-l');
  sl.innerHTML='<option value="">— Sélectionner le livre —</option>';
  (rl.data||[]).filter(l=>l.nb_disponibles>0).forEach(l=>sl.innerHTML+=`<option value="${l.id_livre}">${l.titre} — ${l.nb_disponibles} dispo</option>`);
  const now=new Date();
  const ret=new Date(now);ret.setDate(ret.getDate()+<?= DUREE_STD ?>);
  document.getElementById('e-de').value=now.toISOString().slice(0,10);
  document.getElementById('e-dr').value=ret.toISOString().slice(0,10);
  document.getElementById('alert-amende').style.display='none';
  document.getElementById('btn-save').disabled=false;
  openM('m-add');
}
function checkAmende(sel){
  const am=parseFloat(sel.options[sel.selectedIndex].dataset.am||0);
  document.getElementById('alert-amende').style.display=am>0?'flex':'none';
  document.getElementById('btn-save').disabled=am>0;
}
async function saveEmp(){
  const body={id_membre:parseInt(document.getElementById('e-m').value),id_livre:parseInt(document.getElementById('e-l').value),date_emprunt:document.getElementById('e-de').value,date_retour_prevue:document.getElementById('e-dr').value};
  if(!body.id_membre||!body.id_livre){toast('Sélectionnez membre et livre','err');return;}
  const r=await fetch('../api/emprunts.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');
  if(d.success){closeM('m-add');load();}
}
function openRetour(id,nom,titre){
  document.getElementById('ret-id').value=id;
  document.getElementById('ret-info').textContent=`${nom} — ${titre.substring(0,30)}`;
  document.getElementById('ret-date').value=new Date().toISOString().slice(0,10);
  openM('m-ret');
}
async function saveRetour(){
  const body={id_emprunt:parseInt(document.getElementById('ret-id').value),date_retour_reelle:document.getElementById('ret-date').value};
  const r=await fetch('../api/emprunts.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');
  if(d.success){closeM('m-ret');load();}
}
function exportCSV(){
  if(!all.length){toast('Aucune donnée','err');return;}
  const h=['ID','Membre','Carte','Livre','Date emprunt','Date limite','Retour réel','Statut','Retard (j)'];
  const rows=all.map(e=>[e.id_emprunt,e.membre_nom,e.numero_carte,e.livre_titre,e.date_emprunt,e.date_retour_prevue,e.date_retour_reelle||'',e.statut,Math.max(0,e.jours_retard||0)]);
  const csv=[h,...rows].map(r=>r.map(v=>`"${v}"`).join(',')).join('\n');
  const a=document.createElement('a');a.href='data:text/csv;charset=utf-8,\uFEFF'+encodeURIComponent(csv);
  a.download='emprunts_bibliodj_'+new Date().toISOString().slice(0,10)+'.csv';a.click();
  toast('Export CSV téléchargé','ok');
}
document.querySelector('[onclick="openM(\'m-add\')"]').onclick=openAdd;
load();
</script>
</body>
</html>

<?php // bibliothecaire/emprunts.php
require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');
updateRetards(getUnivId());$page='emprunts';$idUniv=getUnivId();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Emprunts — Bibliothécaire</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_biblio.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Gestion des emprunts</div><div class="tb-sub">Enregistrer et suivre les emprunts</div></div>
    <div class="tb-right"><button class="btn btn-primary btn-sm" onclick="openAdd()">+ Nouvel emprunt</button></div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Nom, livre, carte…" oninput="ft()"></div>
      <select class="fsel" id="fs" onchange="ft()">
        <option value="">Tous</option><option value="actif">Actif</option><option value="retard">En retard</option><option value="rendu">Rendu</option>
      </select>
    </div>
    <div class="card"><div class="tw">
      <table>
        <thead><tr><th>Membre</th><th>Livre</th><th>Emprunté le</th><th>Limite</th><th>Retard</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody id="tbody"><tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
      </table>
    </div></div>
  </div>
</div>

<!-- Modal nouvel emprunt -->
<div class="backdrop" id="m-add">
  <div class="modal">
    <div class="mhead"><div><div class="mtitle">🔄 Nouvel emprunt</div></div><span class="mclose" onclick="closeM('m-add')">×</span></div>
    <div id="alert-am" class="alert a-danger" style="display:none">⚠️ Amende impayée — emprunt bloqué</div>
    <div class="fg"><label>Membre *</label><select id="e-m" onchange="chkAm(this)"><option value="">— Choisir le membre —</option></select></div>
    <div class="fg"><label>Livre *</label><select id="e-l"><option value="">— Choisir le livre (disponible) —</option></select></div>
    <div class="fr2">
      <div class="fg"><label>Date emprunt</label><input type="date" id="e-de"></div>
      <div class="fg"><label>Date retour prévue</label><input type="date" id="e-dr"></div>
    </div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-sv" onclick="save()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- Modal retour -->
<div class="backdrop" id="m-ret">
  <div class="modal modal-sm">
    <div class="mhead"><div><div class="mtitle">↩️ Enregistrer retour</div><div class="msub" id="ret-lbl"></div></div><span class="mclose" onclick="closeM('m-ret')">×</span></div>
    <input type="hidden" id="ret-id">
    <div class="fg"><label>Date de retour</label><input type="date" id="ret-d"></div>
    <p style="font-size:13px;color:var(--muted);margin-bottom:10px">Amende auto: <?=TARIF_JOUR?> FDJ/jour de retard.</p>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-ret')">Annuler</button>
      <button class="btn btn-green" onclick="doRetour()">✓ Confirmer</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span style="flex:1">${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),5000);}
const cls={actif:'b-green',retard:'b-red',rendu:'b-gray',en_attente:'b-gold'};
let all=[];
async function load(){
  const r=await fetch('../api/emprunts.php');const d=await r.json();all=d.data||[];render(all);
}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="7"><div class="empty"><div class="empty-ico">🔄</div><p>Aucun emprunt</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(e=>{
    const j=Math.max(0,parseInt(e.jours_retard||0));
    return `<tr>
      <td><div style="display:flex;align-items:center;gap:8px"><div class="av av-b av-sm">${(e.membre_nom[0]||'?')}</div><div><div style="font-weight:600">${e.membre_nom}</div><div style="font-size:10.5px;color:var(--muted)">${e.numero_carte}</div></div></div></td>
      <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${e.livre_titre}</td>
      <td>${e.date_emprunt}</td>
      <td>${e.date_retour_prevue}</td>
      <td>${j>0?`<span class="badge b-red">+${j}j</span>`:'<span class="badge b-green">OK</span>'}</td>
      <td><span class="badge ${cls[e.statut]}">${e.statut}</span></td>
      <td>
        ${e.statut==='actif'?`<button class="btn btn-primary btn-xs" onclick="openRet(${e.id_emprunt},'${e.livre_titre.replace(/'/g,"\\'")}')">↩</button>`:''}
        ${e.statut==='retard'?`<button class="btn btn-red btn-xs" onclick="openRet(${e.id_emprunt},'${e.livre_titre.replace(/'/g,"\\'")}')">↩</button>`:''}
      </td>
    </tr>`;
  }).join('');
}
function ft(){const q=document.getElementById('q').value.toLowerCase();const s=document.getElementById('fs').value;render(all.filter(e=>(!q||`${e.membre_nom} ${e.livre_titre} ${e.numero_carte}`.toLowerCase().includes(q))&&(!s||e.statut===s)));}
async function openAdd(){
  const [rm,rl]=await Promise.all([fetch('../api/membres.php').then(r=>r.json()),fetch('../api/livres.php').then(r=>r.json())]);
  const sm=document.getElementById('e-m');sm.innerHTML='<option value="">— Choisir le membre —</option>';
  (rm.data||[]).forEach(m=>sm.innerHTML+=`<option value="${m.id_membre}" data-am="${m.amendes_dues}">${m.prenom} ${m.nom} (${m.numero_carte})${parseFloat(m.amendes_dues)>0?' ⚠️':''}</option>`);
  const sl=document.getElementById('e-l');sl.innerHTML='<option value="">— Choisir le livre (disponible) —</option>';
  (rl.data||[]).filter(l=>l.nb_disponibles>0).forEach(l=>sl.innerHTML+=`<option value="${l.id_livre}">${l.titre} [${l.nb_disponibles}]</option>`);
  const now=new Date();const ret=new Date();ret.setDate(ret.getDate()+<?=DUREE_STD?>);
  document.getElementById('e-de').value=now.toISOString().slice(0,10);
  document.getElementById('e-dr').value=ret.toISOString().slice(0,10);
  document.getElementById('alert-am').style.display='none';
  document.getElementById('btn-sv').disabled=false;
  openM('m-add');
}
function chkAm(sel){const am=parseFloat(sel.options[sel.selectedIndex].dataset.am||0);document.getElementById('alert-am').style.display=am>0?'flex':'none';document.getElementById('btn-sv').disabled=am>0;}
async function save(){
  const body={id_membre:parseInt(document.getElementById('e-m').value),id_livre:parseInt(document.getElementById('e-l').value),date_emprunt:document.getElementById('e-de').value,date_retour_prevue:document.getElementById('e-dr').value};
  if(!body.id_membre||!body.id_livre){toast('Choisissez membre et livre','err');return;}
  const r=await fetch('../api/emprunts.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-add');load();}
}
function openRet(id,titre){document.getElementById('ret-id').value=id;document.getElementById('ret-lbl').textContent=titre.substring(0,35);document.getElementById('ret-d').value=new Date().toISOString().slice(0,10);openM('m-ret');}
async function doRetour(){
  const r=await fetch('../api/emprunts.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_emprunt:parseInt(document.getElementById('ret-id').value),date_retour_reelle:document.getElementById('ret-d').value})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-ret');load();}
}
async function doValider(id){
  if(!confirm('Valider cet emprunt ? Le livre sera marqué comme sorti.'))return;
  const r=await fetch('../api/emprunts.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_emprunt:id,action:'valider'})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)load();
}
load();
</script>
</body></html>

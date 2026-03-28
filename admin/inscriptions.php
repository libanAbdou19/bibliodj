<?php // admin/inscriptions.php
require_once '../config.php';requireLogin('admin','superadmin');
$page='inscriptions';$isSA=isSuperAdmin();$idUniv=getUnivId();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inscriptions — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Demandes d'inscription</div><div class="tb-sub">Approuvez ou rejetez les demandes d'accès</div></div>
  </header>
  <div class="content">
    <div class="toolbar">
      <select class="fsel" id="fs" onchange="ft()">
        <option value="">Tous statuts</option>
        <option value="en_attente">En attente</option>
        <option value="approuvee">Approuvée</option>
        <option value="rejetee">Rejetée</option>
      </select>
    </div>
    <div class="alert a-info">ℹ️ Lors de l'approbation, un compte est créé automatiquement. Le mot de passe par défaut est <strong>password</strong> — l'étudiant devra le changer.</div>
    <div class="card">
      <div class="tw">
        <table>
          <thead><tr><?=$isSA?'<th>Univ.</th>':''?><th>Nom complet</th><th>Email</th><th>Type</th><th>Filière/Niveau</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody id="tbody"><tr><td colspan="8" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal résultat approbation -->
<div class="backdrop" id="m-ok">
  <div class="modal" style="max-width:380px;text-align:center">
    <div class="mhead" style="border:none;margin-bottom:0;padding-bottom:0"><span class="mclose" style="margin-left:auto" onclick="closeM('m-ok')">×</span></div>
    <div style="font-size:56px;margin-bottom:16px">✅</div>
    <div style="font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:700;margin-bottom:8px">Compte créé !</div>
    <div class="alert a-success" id="m-ok-msg" style="text-align:left;margin-top:14px"></div>
    <button class="btn btn-primary btn-block" style="margin-top:8px" onclick="closeM('m-ok')">Fermer</button>
  </div>
</div>

<div id="toasts"></div>
<script>
const isSA=<?=$isSA?'true':'false'?>;
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),5000);}
let all=[];
async function load(){
  const r=await fetch('../api/inscriptions.php');const d=await r.json();
  all=d.data||[];render(all);
}
function render(rows){
  const cls={en_attente:'b-gold',approuvee:'b-green',rejetee:'b-red'};
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="8"><div class="empty"><div class="empty-ico">📝</div><p>Aucune demande</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(d=>`<tr>
    ${isSA?`<td><span class='badge b-blue'>${d.univ_code||d.id_univ}</span></td>`:''}
    <td><strong>${d.prenom} ${d.nom}</strong></td>
    <td>${d.email}</td>
    <td><span class="badge b-blue">${d.type_membre}</span></td>
    <td>${d.filiere||'—'}${d.niveau?' · '+d.niveau:''}</td>
    <td>${new Date(d.date_demande).toLocaleDateString('fr-FR')}</td>
    <td><span class="badge ${cls[d.statut]||'b-gray'}">${d.statut.replace('_',' ')}</span></td>
    <td>${d.statut==='en_attente'?`<div style="display:flex;gap:5px"><button class="btn btn-green btn-xs" onclick="traiter(${d.id_demande},'approuver')">✓ Approuver</button><button class="btn btn-red btn-xs" onclick="traiter(${d.id_demande},'rejeter')">✗ Rejeter</button></div>`:'<span style="font-size:12px;color:var(--muted)">Traité</span>'}</td>
  </tr>`).join('');
}
function ft(){const s=document.getElementById('fs').value;render(s?all.filter(d=>d.statut===s):all);}
async function traiter(id,action){
  if(action==='rejeter'&&!confirm('Rejeter cette demande ?'))return;
  const r=await fetch('../api/inscriptions.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_demande:id,action})});
  const d=await r.json();
  if(d.success&&action==='approuver'){
    document.getElementById('m-ok-msg').innerHTML=`Login: <strong>${d.data.username}</strong><br>Mot de passe: <strong>${d.data.password}</strong><br>N° carte: <strong>${d.data.carte}</strong>`;
    openM('m-ok');load();
  }else{toast(d.message,d.success?'ok':'err');if(d.success)load();}
}
load();
</script>
</body></html>

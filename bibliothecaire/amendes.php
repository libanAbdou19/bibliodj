<?php // bibliothecaire/amendes.php
require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');
$page='amendes';
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Amendes — Bibliothécaire</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_biblio.php';?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Gestion des amendes</div><div class="tb-sub">Encaissement des amendes de retard</div></div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Nom, carte…" oninput="ft()"></div>
      <select class="fsel" id="fs" onchange="ft()"><option value="impayee">Impayées</option><option value="">Toutes</option><option value="payee">Payées</option></select>
    </div>
    <div class="card"><div class="tw"><table>
      <thead><tr><th>Membre</th><th>Livre emprunté</th><th>Jours retard</th><th>Montant</th><th>Date</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody id="tbody"><tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
    </table></div></div>
  </div>
</div>
<div id="toasts"></div>
<script>
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span style="flex:1">${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),5000);}
let all=[];
async function load(){
  const r=await fetch('../api/amendes.php?statut=impayee');const d=await r.json();
  all=d.data||[];render(all);
}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="7"><div class="empty"><div class="empty-ico">✅</div><p>Aucune amende trouvée</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(a=>`<tr>
    <td><div style="display:flex;align-items:center;gap:8px"><div class="av av-r av-sm">${(a.membre_nom[0]||'?')}</div><div><div style="font-weight:600">${a.membre_nom}</div><div style="font-size:10.5px;color:var(--muted)">${a.numero_carte}</div></div></div></td>
    <td style="font-size:12px;max-width:150px;overflow:hidden;text-overflow:ellipsis">${a.livre_titre}</td>
    <td class="tc"><strong>${a.jours_retard}</strong> j</td>
    <td><strong style="color:${a.statut==='impayee'?'var(--dj-red)':'var(--dj-green)'}">${parseFloat(a.montant).toLocaleString()} FDJ</strong></td>
    <td>${a.date_creation}</td>
    <td><span class="badge ${a.statut==='impayee'?'b-red':'b-green'}">${a.statut}</span></td>
    <td>${a.statut==='impayee'?`<button class="btn btn-green btn-xs" onclick="payer(${a.id_amende},${a.montant})">💳 Encaisser</button>`:'✓ Payée'}</td>
  </tr>`).join('');
}
function ft(){
  const q=document.getElementById('q').value.toLowerCase();
  const s=document.getElementById('fs').value;
  render(all.filter(a=>(!q||`${a.membre_nom} ${a.numero_carte}`.toLowerCase().includes(q))&&(!s||a.statut===s)));
}
async function payer(id,m){
  if(!confirm(`Encaisser ${parseFloat(m).toLocaleString()} FDJ ?`))return;
  const r=await fetch('../api/amendes.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_amende:id})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)load();
}
load();
</script></body></html>

<?php require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');$page='membres';$idUniv=getUnivId();?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Membres — Bibliothécaire</title><link rel="stylesheet" href="../assets/css/app.css"></head><body>
<?php include '../includes/sidebar_biblio.php';?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Consultation des membres</div><div class="tb-sub">Liste des membres inscrits à votre bibliothèque</div></div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Nom, prénom, carte…" oninput="ft()"></div>
      <select class="fsel" id="ft" onchange="ft()"><option value="">Tous types</option><option value="etudiant">Étudiant</option><option value="enseignant">Enseignant</option></select>
    </div>
    <div class="card"><div class="tw"><table>
      <thead><tr><th>N° Carte</th><th>Nom complet</th><th>Type</th><th>Filière</th><th>Email</th><th>Emprunts actifs</th><th>Amendes</th></tr></thead>
      <tbody id="tbody"><tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
    </table></div></div>
  </div>
</div>
<div id="toasts"></div>
<script>
let all=[];
async function load(){const r=await fetch('../api/membres.php');const d=await r.json();all=d.data||[];render(all);}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="7"><div class="empty"><div class="empty-ico">👥</div><p>Aucun membre</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(m=>`<tr>
    <td><code style="font-size:11px">${m.numero_carte}</code></td>
    <td><div style="display:flex;align-items:center;gap:8px"><div class="av av-b av-sm">${(m.prenom[0]||'?')}</div><strong>${m.prenom} ${m.nom}</strong></div></td>
    <td><span class="badge ${m.type_membre==='enseignant'?'b-green':'b-blue'}">${m.type_membre}</span></td>
    <td>${m.filiere||'—'}</td>
    <td>${m.email||'—'}</td>
    <td class="tc"><strong>${m.nb_actifs||0}</strong></td>
    <td><span class="badge ${parseFloat(m.amendes_dues)>0?'b-red':'b-green'}">${parseFloat(m.amendes_dues)>0?parseFloat(m.amendes_dues).toLocaleString()+' FDJ':'—'}</span></td>
  </tr>`).join('');
}
function ft(){const q=document.getElementById('q').value.toLowerCase();const t=document.getElementById('ft').value;render(all.filter(m=>(!q||`${m.nom} ${m.prenom} ${m.numero_carte}`.toLowerCase().includes(q))&&(!t||m.type_membre===t)));}
load();
</script></body></html>

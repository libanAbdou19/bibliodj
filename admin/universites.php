<?php
require_once '../config.php';
requireLogin('admin','superadmin');
if (!isSuperAdmin()) {
    header('Location: index.php');
    exit;
}
$page='universites';
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Universités — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">🏛️ Universités</div><div class="tb-sub">Gestion des établissements partenaires</div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Nouvelle université</button>
    </div>
  </header>
  <div class="content">

    <!-- Grille KPI -->
    <div id="kpi-row" class="kpi-row" style="margin-bottom:22px"></div>

    <!-- Tableau -->
    <div class="card">
      <div class="card-head">
        <div><div class="card-title">📋 Liste des universités</div><div class="card-sub" id="sub-count"></div></div>
        <div style="display:flex;gap:8px">
          <input class="search-in" type="text" id="q" placeholder="🔍 Rechercher…" oninput="filterRows()">
          <select id="f-actif" onchange="filterRows()">
            <option value="">Toutes</option>
            <option value="1">Actives</option>
            <option value="0">Inactives</option>
          </select>
        </div>
      </div>
      <div class="tw">
        <table>
          <thead><tr><th>Logo</th><th>Nom</th><th>Code</th><th>Ville</th><th>Membres</th><th>Livres</th><th>Emprunts</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody id="tbody"><tr><td colspan="9"><div class="empty"><div class="empty-ico">⏳</div><p>Chargement…</p></div></td></tr></tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- Modal : Ajouter -->
<div class="backdrop" id="m-add">
  <div class="modal" style="max-width:480px">
    <div class="mhead">
      <div><div class="mtitle">🏛️ Nouvelle université</div></div>
      <span class="mclose" onclick="closeM('m-add')">×</span>
    </div>
    <div class="fg"><label>Nom complet *</label><input type="text" id="a-nom" placeholder="Université de Djibouti"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="fg"><label>Code *</label><input type="text" id="a-code" placeholder="UDD" style="text-transform:uppercase"></div>
      <div class="fg"><label>Nom court</label><input type="text" id="a-ncourt" placeholder="UDD"></div>
    </div>
    <div class="fg"><label>Ville</label><input type="text" id="a-ville" placeholder="Djibouti"></div>
    <div class="fg"><label>Emoji logo</label><input type="text" id="a-emoji" placeholder="🏛️" style="font-size:22px;width:80px"></div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-add" onclick="addUniv()">✓ Créer</button>
    </div>
  </div>
</div>

<!-- Modal : Modifier -->
<div class="backdrop" id="m-edit">
  <div class="modal" style="max-width:480px">
    <div class="mhead">
      <div><div class="mtitle">✏️ Modifier l'université</div></div>
      <span class="mclose" onclick="closeM('m-edit')">×</span>
    </div>
    <input type="hidden" id="e-id">
    <div class="fg"><label>Nom complet *</label><input type="text" id="e-nom"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="fg"><label>Code *</label><input type="text" id="e-code" style="text-transform:uppercase"></div>
      <div class="fg"><label>Nom court</label><input type="text" id="e-ncourt"></div>
    </div>
    <div class="fg"><label>Ville</label><input type="text" id="e-ville"></div>
    <div class="fg"><label>Emoji logo</label><input type="text" id="e-emoji" style="font-size:22px;width:80px"></div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-edit')">Annuler</button>
      <button class="btn btn-primary" onclick="saveEdit()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}

let all=[];

async function load(){
  const r=await fetch('../api/universites.php');const d=await r.json();
  if(!d.success){toast(d.message||'Erreur','err');return;}
  all=d.data||[];
  buildKpi(all);
  render(all);
}

function buildKpi(rows){
  const actives=rows.filter(u=>parseInt(u.actif)===1).length;
  const totalMembres=rows.reduce((s,u)=>s+parseInt(u.nb_membres||0),0);
  const totalLivres=rows.reduce((s,u)=>s+parseInt(u.nb_livres||0),0);
  const totalEmp=rows.reduce((s,u)=>s+parseInt(u.nb_emprunts||0),0);
  document.getElementById('kpi-row').innerHTML=`
    <div class="kpi kpi-b"><div class="kpi-bg">🏛️</div><div class="kpi-ico">🏛️</div><div class="kpi-val">${rows.length}</div><div class="kpi-lbl">Universités totales</div></div>
    <div class="kpi kpi-g"><div class="kpi-bg">✅</div><div class="kpi-ico">✅</div><div class="kpi-val">${actives}</div><div class="kpi-lbl">Actives</div></div>
    <div class="kpi kpi-o"><div class="kpi-bg">👥</div><div class="kpi-ico">👥</div><div class="kpi-val">${totalMembres}</div><div class="kpi-lbl">Membres total</div></div>
    <div class="kpi kpi-r"><div class="kpi-bg">📚</div><div class="kpi-ico">📚</div><div class="kpi-val">${totalLivres}</div><div class="kpi-lbl">Livres total</div></div>`;
}

function filterRows(){
  const q=document.getElementById('q').value.toLowerCase();
  const fa=document.getElementById('f-actif').value;
  const filtered=all.filter(u=>{
    const match=(u.nom||'').toLowerCase().includes(q)||(u.code||'').toLowerCase().includes(q)||(u.ville||'').toLowerCase().includes(q);
    const actifOk=fa===''||String(u.actif)===fa;
    return match&&actifOk;
  });
  render(filtered);
}

function render(rows){
  document.getElementById('sub-count').textContent=rows.length+' établissement'+(rows.length>1?'s':'');
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="9"><div class="empty"><div class="empty-ico">🏛️</div><p>Aucune université trouvée</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(u=>`<tr>
    <td style="font-size:28px;text-align:center">${u.logo_emoji||'🏛️'}</td>
    <td><strong>${u.nom}</strong><div style="font-size:11px;color:var(--muted)">${u.nom_court||''}</div></td>
    <td><code class="badge b-blue">${u.code}</code></td>
    <td>${u.ville||'—'}</td>
    <td class="tc"><span class="badge b-blue">${u.nb_membres||0}</span></td>
    <td class="tc"><span class="badge b-green">${u.nb_livres||0}</span></td>
    <td class="tc"><span class="badge b-gold">${u.nb_emprunts||0}</span></td>
    <td><span class="badge ${parseInt(u.actif)?'b-green':'b-red'}">${parseInt(u.actif)?'Active':'Inactive'}</span></td>
    <td style="display:flex;gap:5px">
      <button class="btn btn-ghost btn-xs" title="Modifier" onclick="openEdit(${JSON.stringify(u).replace(/"/g,'&quot;')})">✏️</button>
      <button class="btn ${parseInt(u.actif)?'btn-red':'btn-primary'} btn-xs" onclick="toggleActif(${u.id_univ},${u.actif})">${parseInt(u.actif)?'🚫':'✅'}</button>
    </td>
  </tr>`).join('');
}

function openEdit(u){
  document.getElementById('e-id').value=u.id_univ;
  document.getElementById('e-nom').value=u.nom||'';
  document.getElementById('e-code').value=u.code||'';
  document.getElementById('e-ncourt').value=u.nom_court||'';
  document.getElementById('e-ville').value=u.ville||'';
  document.getElementById('e-emoji').value=u.logo_emoji||'🏛️';
  openM('m-edit');
}

async function saveEdit(){
  const body={
    id_univ:parseInt(document.getElementById('e-id').value),
    nom:document.getElementById('e-nom').value.trim(),
    code:document.getElementById('e-code').value.trim().toUpperCase(),
    nom_court:document.getElementById('e-ncourt').value.trim(),
    ville:document.getElementById('e-ville').value.trim(),
    logo_emoji:document.getElementById('e-emoji').value.trim()||'🏛️',
  };
  const r=await fetch('../api/universites.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');
  if(d.success){closeM('m-edit');load();}
}

async function addUniv(){
  const btn=document.getElementById('btn-add');btn.disabled=true;
  const body={
    nom:document.getElementById('a-nom').value.trim(),
    code:document.getElementById('a-code').value.trim().toUpperCase(),
    nom_court:document.getElementById('a-ncourt').value.trim(),
    ville:document.getElementById('a-ville').value.trim(),
    logo_emoji:document.getElementById('a-emoji').value.trim()||'🏛️',
  };
  const r=await fetch('../api/universites.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();btn.disabled=false;toast(d.message,d.success?'ok':'err');
  if(d.success){
    closeM('m-add');
    document.getElementById('a-nom').value='';document.getElementById('a-code').value='';
    document.getElementById('a-ncourt').value='';document.getElementById('a-ville').value='';
    document.getElementById('a-emoji').value='';
    load();
  }
}

async function toggleActif(id,current){
  const actif=parseInt(current)?0:1;
  const msg=actif?'Réactiver cette université ?':'Désactiver cette université ?';
  if(!confirm(msg))return;
  const r=await fetch('../api/universites.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_univ:id,actif})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)load();
}

load();
</script>
</body></html>

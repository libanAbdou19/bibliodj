<?php // admin/membres.php
require_once '../config.php';requireLogin('admin','superadmin');
$page='membres';$pdo=getDB();$idUniv=getUnivId();$isSA=isSuperAdmin();
$univs=$pdo->query("SELECT * FROM universite WHERE actif=1 ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Membres — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Gestion des membres</div><div class="tb-sub">Étudiants, enseignants et personnel</div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Ajouter membre</button>
    </div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Nom, prénom, carte, email…" oninput="ft()"></div>
      <select class="fsel" id="ft-type" onchange="ft()">
        <option value="">Tous types</option>
        <option value="etudiant">Étudiant</option>
        <option value="enseignant">Enseignant</option>
        <option value="personnel">Personnel</option>
      </select>
      <?php if($isSA): ?>
      <select class="fsel" id="ft-univ" onchange="ft()">
        <option value="">Toutes universités</option>
        <?php foreach($univs as $u): ?><option value="<?= $u['id_univ'] ?>"><?= h($u['code']) ?></option><?php endforeach; ?>
      </select>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="tw">
        <table id="tbl">
          <thead><tr><?= $isSA?'<th>Univ.</th>':'' ?><th>N° Carte</th><th>Nom complet</th><th>Email</th><th>Type</th><th>Filière</th><th>Emprunts</th><th>Amendes</th><th>Actions</th></tr></thead>
          <tbody id="tbody">
            <tr><td colspan="9" style="text-align:center;padding:30px;color:var(--muted)">⏳ Chargement…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal ajouter -->
<div class="backdrop" id="m-add">
  <div class="modal">
    <div class="mhead">
      <div><div class="mtitle">👤 Ajouter un membre</div><div class="msub">Créer un nouveau profil membre</div></div>
      <span class="mclose" onclick="closeM('m-add')">×</span>
    </div>
    <?php if($isSA): ?>
    <div class="fg"><label>Université *</label>
      <select id="a-univ">
        <?php foreach($univs as $u): ?><option value="<?= $u['id_univ'] ?>"><?= h($u['logo_emoji'].' '.$u['nom']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="fr2">
      <div class="fg"><label>Nom *</label><input type="text" id="a-nom" placeholder="Nom de famille"></div>
      <div class="fg"><label>Prénom *</label><input type="text" id="a-prenom" placeholder="Prénom"></div>
    </div>
    <div class="fg"><label>Email</label><input type="email" id="a-email" placeholder="email@univ.dj"></div>
    <div class="fr2">
      <div class="fg"><label>Téléphone</label><input type="text" id="a-tel" placeholder="77 XX XX XX"></div>
      <div class="fg"><label>Type *</label>
        <select id="a-type"><option value="etudiant">Étudiant</option><option value="enseignant">Enseignant</option><option value="personnel">Personnel</option></select>
      </div>
    </div>
    <div class="fr2">
      <div class="fg"><label>Filière</label><input type="text" id="a-fil" placeholder="Ex: Informatique"></div>
      <div class="fg"><label>Niveau</label>
        <select id="a-niv"><option value="">—</option><option>Licence 1</option><option>Licence 2</option><option>Licence 3</option><option>Master 1</option><option>Master 2</option><option>Doctorat</option></select>
      </div>
    </div>
    <div class="fg"><label>N° carte (auto si vide)</label><input type="text" id="a-carte" placeholder="Auto-généré"></div>
    <div style="background:#EEF5FF;border-radius:8px;padding:12px;margin-bottom:14px">
      <div style="font-size:12px;font-weight:700;color:var(--dj-blue);margin-bottom:8px">Compte utilisateur</div>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
        <input type="checkbox" id="a-cu" checked> Créer un compte de connexion automatiquement
      </label>
      <div class="fg" style="margin-top:10px;margin-bottom:0" id="pwd-row">
        <label>Mot de passe</label>
        <input type="text" id="a-pwd" value="password" placeholder="Mot de passe initial">
        <div class="hint">Ce mot de passe sera visible par l'administrateur</div>
      </div>
    </div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-add" onclick="saveMembre()">✓ Ajouter</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
const isSA=<?= $isSA?'true':'false' ?>;
const univId=<?= $idUniv??'null' ?>;
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌',info:'ℹ️'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}

let allData=[];
async function loadData(){
  const r=await fetch('../api/membres.php');const d=await r.json();
  allData=d.data||[];renderTable(allData);
}
function renderTable(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML=`<tr><td colspan="9"><div class="empty"><div class="empty-ico">👥</div><p>Aucun membre trouvé</p></div></td></tr>`;return;}
  tb.innerHTML=rows.map(m=>`
    <tr>
      ${isSA?`<td><span class="badge b-blue">${m.univ_code||''}</span></td>`:''}
      <td><code style="font-size:11px">${m.numero_carte}</code></td>
      <td><div style="display:flex;align-items:center;gap:9px">
        <div class="av ${m.type_membre==='enseignant'?'av-g':'av-b'}">${(m.prenom||'?')[0].toUpperCase()}</div>
        <div><strong>${m.prenom} ${m.nom}</strong><br><small style="color:var(--muted)">${m.niveau||''}</small></div>
      </div></td>
      <td>${m.email||'—'}</td>
      <td><span class="badge ${m.type_membre==='enseignant'?'b-green':'b-blue'}">${m.type_membre}</span></td>
      <td>${m.filiere||'—'}</td>
      <td class="tc">${m.nb_actifs||0}</td>
      <td><span class="badge ${m.amendes_dues>0?'b-red':'b-green'}">${m.amendes_dues>0?parseFloat(m.amendes_dues).toLocaleString()+' FDJ':'—'}</span></td>
      <td style="display:flex;gap:5px">
        <button class="btn btn-ghost btn-xs" onclick="window.open('carte_membre.php?id=${m.id_membre}','_blank')">🪪 Carte</button>
        <button class="btn btn-red btn-xs" onclick="delM(${m.id_membre},'${m.prenom} ${m.nom}')">🗑</button>
      </td>
    </tr>`).join('');
}
function ft(){
  const q=document.getElementById('q').value.toLowerCase();
  const t=document.getElementById('ft-type')?.value||'';
  const u=document.getElementById('ft-univ')?.value||'';
  renderTable(allData.filter(m=>{
    const s=`${m.nom} ${m.prenom} ${m.email||''} ${m.numero_carte} ${m.type_membre}`.toLowerCase();
    return (!q||s.includes(q))&&(!t||m.type_membre===t)&&(!u||String(m.id_univ)===u);
  }));
}
async function saveMembre(){
  const btn=document.getElementById('btn-add');btn.disabled=true;
  const body={
    nom:document.getElementById('a-nom').value.trim(),
    prenom:document.getElementById('a-prenom').value.trim(),
    email:document.getElementById('a-email').value.trim(),
    telephone:document.getElementById('a-tel').value.trim(),
    type_membre:document.getElementById('a-type').value,
    filiere:document.getElementById('a-fil').value.trim(),
    niveau:document.getElementById('a-niv').value,
    numero_carte:document.getElementById('a-carte').value.trim(),
    create_user:document.getElementById('a-cu').checked,
    password:document.getElementById('a-pwd').value.trim()||'password',
    id_univ:isSA?parseInt(document.getElementById('a-univ').value):univId,
  };
  if(!body.nom||!body.prenom){toast('Nom et prénom requis','err');btn.disabled=false;return;}
  const r=await fetch('../api/membres.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();btn.disabled=false;
  toast(d.message,d.success?'ok':'err');
  if(d.success){closeM('m-add');loadData();}
}
async function delM(id,nom){
  if(!confirm(`Supprimer le membre "${nom}" ?`))return;
  const r=await fetch(`../api/membres.php?id=${id}`,{method:'DELETE'});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)loadData();
}
loadData();
</script>
</body></html>

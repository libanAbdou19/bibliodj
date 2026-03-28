<?php // admin/utilisateurs.php
require_once '../config.php';requireLogin('admin','superadmin');
$page='utilisateurs';$isSA=isSuperAdmin();$idUniv=getUnivId();
$univs=getDB()->query("SELECT * FROM universite WHERE actif=1")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Utilisateurs — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Gestion des utilisateurs</div><div class="tb-sub">Comptes de connexion — mots de passe visibles</div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Créer un compte</button>
    </div>
  </header>
  <div class="content">
    <div class="alert a-warn">🔒 Les mots de passe sont affichés en clair pour faciliter la gestion. Seuls les administrateurs peuvent voir cette page.</div>
    <div class="card">
      <div class="tw">
        <table>
          <thead><tr><?=$isSA?'<th>Univ.</th>':''?><th>Username</th><th>Mot de passe</th><th>Rôle</th><th>Membre lié</th><th>Dernière connexion</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody id="tbody"><tr><td colspan="8" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal créer compte -->
<div class="backdrop" id="m-add">
  <div class="modal" style="max-width:420px">
    <div class="mhead">
      <div><div class="mtitle">🔐 Créer un compte</div></div>
      <span class="mclose" onclick="closeM('m-add')">×</span>
    </div>
    <?php if($isSA): ?>
    <div class="fg"><label>Université</label><select id="nu"><option value="">— Toutes —</option><?php foreach($univs as $u): ?><option value="<?=$u['id_univ']?>"><?=h($u['logo_emoji'].' '.$u['nom'])?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="fg"><label>Username *</label><input type="text" id="nu-user" placeholder="prenom.nom"></div>
    <div class="fg"><label>Mot de passe *</label><input type="text" id="nu-pwd" value="password" placeholder="Mot de passe"></div>
    <div class="fg"><label>Rôle *</label>
      <select id="nu-role">
        <?=$isSA?'<option value="admin">Admin</option>':''?>
        <option value="bibliothecaire">Bibliothécaire</option>
        <option value="etudiant">Étudiant</option>
        <option value="enseignant">Enseignant</option>
      </select>
    </div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-cu" onclick="createUser()">✓ Créer</button>
    </div>
  </div>
</div>

<!-- Modal changer MDP -->
<div class="backdrop" id="m-pwd">
  <div class="modal" style="max-width:360px">
    <div class="mhead">
      <div><div class="mtitle">🔑 Changer le mot de passe</div><div class="msub" id="pwd-who"></div></div>
      <span class="mclose" onclick="closeM('m-pwd')">×</span>
    </div>
    <input type="hidden" id="pwd-uid">
    <div class="fg"><label>Nouveau mot de passe</label><input type="text" id="new-pwd" placeholder="Saisir le nouveau mot de passe"></div>
    <div class="hint" style="margin-bottom:14px">Le mot de passe sera visible ici après modification.</div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-pwd')">Annuler</button>
      <button class="btn btn-primary" onclick="savePwd()">✓ Changer</button>
    </div>
  </div>
</div>

<div id="toasts"></div>
<script>
const isSA=<?=$isSA?'true':'false'?>;const univId=<?=$idUniv??'null'?>;
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}
const roleCls={superadmin:'b-red',admin:'b-blue',bibliothecaire:'b-green',etudiant:'b-gold',enseignant:'b-orange'};
let all=[];
async function load(){
  const r=await fetch('../api/utilisateurs.php');const d=await r.json();
  all=d.data||[];render(all);
}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="8"><div class="empty"><div class="empty-ico">🔐</div><p>Aucun utilisateur</p></div></td></tr>';return;}
  tb.innerHTML=rows.map(u=>`<tr>
    ${isSA?`<td><span class='badge b-blue'>${u.univ_nom?u.univ_nom.substring(0,10):'Global'}</span></td>`:''}
    <td><code style="font-size:12px;font-weight:600">${u.username}</code></td>
    <td>
      <span style="font-family:monospace;background:#EEF5FF;padding:3px 9px;border-radius:6px;font-size:12px;color:#0a3482">
        ${u.password_clair||'••••••••'}
      </span>
    </td>
    <td><span class="badge ${roleCls[u.role]||'b-gray'}">${u.role}</span></td>
    <td>${u.membre_nom||'—'}</td>
    <td style="font-size:11px;color:var(--muted)">${u.derniere_connexion?new Date(u.derniere_connexion).toLocaleString('fr-FR'):'Jamais'}</td>
    <td><span class="badge ${u.actif?'b-green':'b-red'}">${u.actif?'Actif':'Inactif'}</span></td>
    <td style="display:flex;gap:5px">
      <button class="btn btn-ghost btn-xs" onclick="openPwd(${u.id_user},'${u.username}')">🔑</button>
      ${isSA&&u.role!=='superadmin'?`<button class="btn btn-red btn-xs" onclick="disableU(${u.id_user})">🚫</button>`:''}
    </td>
  </tr>`).join('');
}
function openPwd(id,uname){
  document.getElementById('pwd-uid').value=id;
  document.getElementById('pwd-who').textContent='Compte : '+uname;
  document.getElementById('new-pwd').value='';
  openM('m-pwd');
}
async function savePwd(){
  const id=document.getElementById('pwd-uid').value;
  const pwd=document.getElementById('new-pwd').value.trim();
  if(!pwd){toast('Mot de passe requis','err');return;}
  const r=await fetch('../api/utilisateurs.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify({id_user:parseInt(id),password:pwd})});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-pwd');load();}
}
async function createUser(){
  const btn=document.getElementById('btn-cu');btn.disabled=true;
  const body={
    username:document.getElementById('nu-user').value.trim(),
    password:document.getElementById('nu-pwd').value.trim()||'password',
    role:document.getElementById('nu-role').value,
    id_univ:isSA?(document.getElementById('nu').value||null):univId,
  };
  const r=await fetch('../api/utilisateurs.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();btn.disabled=false;toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-add');load();}
}
async function disableU(id){
  if(!confirm('Désactiver ce compte ?'))return;
  const r=await fetch(`../api/utilisateurs.php?id=${id}`,{method:'DELETE'});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)load();
}
load();
</script>
</body></html>

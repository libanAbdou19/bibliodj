<?php // admin/livres.php
require_once '../config.php';requireLogin('admin','superadmin');
$page='livres';$isSA=isSuperAdmin();$idUniv=getUnivId();
$categories=['Informatique','Droit','Économie','Mathématiques','Histoire','Littérature','Sciences','Sciences Soc.','Médecine','Langue'];
$univs=getDB()->query("SELECT * FROM universite WHERE actif=1 ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Livres — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head><body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Catalogue des livres</div><div class="tb-sub">Gestion de la collection documentaire</div></div>
    <div class="tb-right">
      <button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Ajouter livre</button>
      <button class="btn btn-outline btn-sm" onclick="openM('m-isbn')">🔍 Recherche ISBN</button>
    </div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Titre, auteur, ISBN…" oninput="ft()"></div>
      <select class="fsel" id="fc" onchange="ft()">
        <option value="">Toutes catégories</option>
        <?php foreach($categories as $c): ?><option><?= h($c) ?></option><?php endforeach; ?>
      </select>
      <?php if($isSA): ?>
      <select class="fsel" id="fu" onchange="ft()">
        <option value="">Toutes universités</option>
        <?php foreach($univs as $u): ?><option value="<?= $u['id_univ'] ?>"><?= h($u['code']) ?></option><?php endforeach; ?>
      </select>
      <?php endif; ?>
    </div>
    <div class="card">
      <div class="tw">
        <table>
          <thead><tr><?=$isSA?'<th>Univ.</th>':''?><th>ISBN</th><th>Titre</th><th>Auteur</th><th>Catégorie</th><th>Dispo</th><th>Actions</th></tr></thead>
          <tbody id="tbody"><tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal ajouter livre -->
<div class="backdrop" id="m-add">
  <div class="modal">
    <div class="mhead">
      <div><div class="mtitle">📖 Ajouter un livre</div></div>
      <span class="mclose" onclick="closeM('m-add')">×</span>
    </div>
    <?php if($isSA): ?>
    <div class="fg"><label>Université *</label><select id="l-univ"><?php foreach($univs as $u): ?><option value="<?=$u['id_univ']?>"><?=h($u['logo_emoji'].' '.$u['nom'])?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="fg"><label>ISBN *</label><input type="text" id="l-isbn" placeholder="978-X-XX-XXXXXX-X"></div>
    <div class="fg"><label>Titre *</label><input type="text" id="l-titre" placeholder="Titre de l'ouvrage"></div>
    <div class="fg"><label>Auteur *</label><input type="text" id="l-auteur" placeholder="Prénom Nom"></div>
    <div class="fr2">
      <div class="fg"><label>Éditeur</label><input type="text" id="l-edit"></div>
      <div class="fg"><label>Année</label><input type="number" id="l-annee" min="1900" max="2030"></div>
    </div>
    <div class="fr2">
      <div class="fg"><label>Catégorie</label><select id="l-cat"><option value="">—</option><?php foreach($categories as $c): ?><option><?=h($c)?></option><?php endforeach; ?></select></div>
      <div class="fg"><label>Nb exemplaires</label><input type="number" id="l-ex" value="1" min="1"></div>
    </div>
    <div class="fg"><label>Description</label><textarea id="l-desc" placeholder="Résumé…"></textarea></div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button>
      <button class="btn btn-primary" id="btn-add" onclick="saveLivre()">✓ Ajouter</button>
    </div>
  </div>
</div>

<!-- Modal ISBN -->
<div class="backdrop" id="m-isbn">
  <div class="modal" style="max-width:380px">
    <div class="mhead">
      <div><div class="mtitle">🔍 Recherche ISBN</div></div>
      <span class="mclose" onclick="closeM('m-isbn')">×</span>
    </div>
    <div class="fg"><label>Numéro ISBN</label><input type="text" id="isbn-q" placeholder="Saisir l'ISBN…"></div>
    <button class="btn btn-primary btn-block" onclick="searchISBN()">Rechercher</button>
    <div id="isbn-res" style="margin-top:14px"></div>
  </div>
</div>

<div id="toasts"></div>
<script>
const isSA=<?=$isSA?'true':'false'?>;const univId=<?=$idUniv??'null'?>;
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}
const icons={'Informatique':'💻','Droit':'⚖️','Économie':'📈','Mathématiques':'📐','Histoire':'🏛️','Littérature':'📜','Sciences':'🔬','Sciences Soc.':'👥','Médecine':'🏥','Langue':'🗣️'};
let all=[];
async function loadData(){
  const r=await fetch('../api/livres.php');const d=await r.json();
  all=d.data||[];render(all);
}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML=`<tr><td colspan="7"><div class="empty"><div class="empty-ico">📖</div><p>Aucun livre</p></div></td></tr>`;return;}
  tb.innerHTML=rows.map(l=>`<tr>
    ${isSA?`<td><span class='badge b-blue'>${l.univ_code||''}</span></td>`:''}
    <td><code style="font-size:10px">${l.isbn}</code></td>
    <td><strong>${l.titre}</strong></td>
    <td>${l.auteur}</td>
    <td>${icons[l.categorie]||'📖'} ${l.categorie||'—'}</td>
    <td><span class="badge ${l.nb_disponibles>0?'b-green':'b-red'}">${l.nb_disponibles}/${l.nb_exemplaires}</span></td>
    <td><button class="btn btn-red btn-xs" onclick="delL(${l.id_livre})">🗑</button></td>
  </tr>`).join('');
}
function ft(){
  const q=document.getElementById('q').value.toLowerCase();
  const c=document.getElementById('fc').value;
  const u=document.getElementById('fu')?.value||'';
  render(all.filter(l=>{
    const s=`${l.titre} ${l.auteur} ${l.isbn} ${l.categorie||''}`.toLowerCase();
    return(!q||s.includes(q))&&(!c||l.categorie===c)&&(!u||String(l.id_univ)===u);
  }));
}
async function saveLivre(){
  const btn=document.getElementById('btn-add');btn.disabled=true;
  const body={
    isbn:document.getElementById('l-isbn').value.trim(),
    titre:document.getElementById('l-titre').value.trim(),
    auteur:document.getElementById('l-auteur').value.trim(),
    editeur:document.getElementById('l-edit').value.trim(),
    annee_pub:document.getElementById('l-annee').value||null,
    categorie:document.getElementById('l-cat').value,
    nb_exemplaires:parseInt(document.getElementById('l-ex').value)||1,
    description:document.getElementById('l-desc').value.trim(),
    id_univ:isSA?parseInt(document.getElementById('l-univ').value):univId,
  };
  const r=await fetch('../api/livres.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();btn.disabled=false;
  toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-add');loadData();}
}
async function delL(id){
  if(!confirm('Supprimer ce livre ?'))return;
  const r=await fetch(`../api/livres.php?id=${id}`,{method:'DELETE'});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success)loadData();
}
async function searchISBN(){
  const isbn=document.getElementById('isbn-q').value.trim();
  if(!isbn)return;
  const r=await fetch(`../api/livres.php?action=search_isbn&isbn=${encodeURIComponent(isbn)}`);
  const d=await r.json();
  const el=document.getElementById('isbn-res');
  if(d.success&&d.data.id_livre){
    const l=d.data;
    el.innerHTML=`<div class="alert a-success"><strong>${l.titre}</strong><br>${l.auteur} — ${l.isbn}<br>Dispo: ${l.nb_disponibles}/${l.nb_exemplaires}</div>`;
  }else{el.innerHTML='<div class="alert a-danger">Livre non trouvé pour cet ISBN.</div>';}
}
loadData();
</script>
</body></html>

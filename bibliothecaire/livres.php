<?php require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');$page='livres';?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Livres — Bibliothécaire</title><link rel="stylesheet" href="../assets/css/app.css"></head><body>
<?php include '../includes/sidebar_biblio.php';?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Catalogue des livres</div><div class="tb-sub">Consultation et disponibilité</div></div>
    <div class="tb-right"><button class="btn btn-primary btn-sm" onclick="openM('m-add')">+ Ajouter livre</button><a href="isbn.php" class="btn btn-outline btn-sm">🔍 ISBN</a></div>
  </header>
  <div class="content">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Titre, auteur, ISBN…" oninput="ft()"></div>
      <select class="fsel" id="fd" onchange="ft()"><option value="">Tous</option><option value="1">Disponibles</option><option value="0">Indisponibles</option></select>
    </div>
    <div class="card"><div class="tw"><table>
      <thead><tr><th>ISBN</th><th>Titre</th><th>Auteur</th><th>Catégorie</th><th>Disponibles</th><th>Total</th></tr></thead>
      <tbody id="tbody"><tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement…</td></tr></tbody>
    </table></div></div>
  </div>
</div>
<div class="backdrop" id="m-add">
  <div class="modal modal-sm">
    <div class="mhead"><div><div class="mtitle">📖 Ajouter un livre</div></div><span class="mclose" onclick="closeM('m-add')">×</span></div>
    <div class="fg"><label>ISBN *</label><input type="text" id="l-i" placeholder="978-X-XX-XXXXXX-X"></div>
    <div class="fg"><label>Titre *</label><input type="text" id="l-t"></div>
    <div class="fg"><label>Auteur *</label><input type="text" id="l-a"></div>
    <div class="fr2"><div class="fg"><label>Éditeur</label><input type="text" id="l-e"></div><div class="fg"><label>Exemplaires</label><input type="number" id="l-ex" value="1" min="1"></div></div>
    <div class="mfoot"><button class="btn btn-outline" onclick="closeM('m-add')">Annuler</button><button class="btn btn-primary" onclick="saveL()">✓ Ajouter</button></div>
  </div>
</div>
<div id="toasts"></div>
<script>
function openM(id){document.getElementById(id).classList.add('open');}
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span style="flex:1">${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}
let all=[];
async function load(){const r=await fetch('../api/livres.php');const d=await r.json();all=d.data||[];render(all);}
function render(rows){
  const tb=document.getElementById('tbody');
  if(!rows.length){tb.innerHTML='<tr><td colspan="6"><div class="empty"><div class="empty-ico">📖</div><p>Aucun livre</p></div></td></tr>';return;}
  const icons={'Informatique':'💻','Droit':'⚖️','Économie':'📈','Mathématiques':'📐','Histoire':'🏛️','Littérature':'📜','Sciences':'🔬'};
  tb.innerHTML=rows.map(l=>`<tr>
    <td><code style="font-size:10px">${l.isbn}</code></td>
    <td><strong>${l.titre}</strong></td>
    <td>${l.auteur}</td>
    <td>${(icons[l.categorie]||'📖')+' '+(l.categorie||'—')}</td>
    <td><span class="badge ${l.nb_disponibles>0?'b-green':'b-red'}">${l.nb_disponibles}</span></td>
    <td>${l.nb_exemplaires}</td>
  </tr>`).join('');
}
function ft(){const q=document.getElementById('q').value.toLowerCase();const d=document.getElementById('fd').value;render(all.filter(l=>(!q||`${l.titre} ${l.auteur} ${l.isbn}`.toLowerCase().includes(q))&&(d===''||(d==='1'?l.nb_disponibles>0:l.nb_disponibles===0))));}
async function saveL(){
  const body={isbn:document.getElementById('l-i').value.trim(),titre:document.getElementById('l-t').value.trim(),auteur:document.getElementById('l-a').value.trim(),editeur:document.getElementById('l-e').value.trim(),nb_exemplaires:parseInt(document.getElementById('l-ex').value)||1};
  if(!body.isbn||!body.titre||!body.auteur){toast('ISBN, titre, auteur requis','err');return;}
  const r=await fetch('../api/livres.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const d=await r.json();toast(d.message,d.success?'ok':'err');if(d.success){closeM('m-add');load();}
}
load();
</script></body></html>

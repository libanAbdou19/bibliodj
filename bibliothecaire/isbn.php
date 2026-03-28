<?php // bibliothecaire/isbn.php
require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');$page='isbn';
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recherche ISBN — Bibliothécaire</title>
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.isbn-big{display:flex;gap:12px;margin-bottom:24px;}
.isbn-big input{flex:1;padding:14px 18px;border:2px solid var(--border);border-radius:12px;font-size:18px;font-family:var(--font-mono);letter-spacing:2px;outline:none;transition:all .15s;background:var(--surface);}
.isbn-big input:focus{border-color:var(--dj-blue);box-shadow:0 0 0 4px rgba(14,71,161,.1);}
.isbn-big button{padding:14px 28px;border-radius:12px;font-size:15px;}
.result-card{background:linear-gradient(135deg,var(--dj-blue) 0%,#0d3d8a 60%,var(--dj-green) 100%);border-radius:var(--r-xl);padding:28px;color:#fff;display:none;animation:mUp .3s ease;position:relative;overflow:hidden;}
.result-card::before{content:'📚';position:absolute;right:16px;top:50%;transform:translateY(-50%);font-size:100px;opacity:.08;}
.rc-title{font-family:var(--font-display);font-size:26px;font-weight:700;margin-bottom:6px;line-height:1.3;}
.rc-author{font-size:16px;opacity:.8;margin-bottom:18px;}
.rc-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;}
.rc-chip{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:99px;padding:4px 14px;font-size:12px;}
.rc-dispo{font-size:32px;font-weight:700;font-family:var(--font-mono);}
.rc-dispo-lbl{font-size:12px;opacity:.7;}
@keyframes mUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.not-found{background:var(--surface);border:2px dashed var(--border);border-radius:var(--r-xl);padding:40px;text-align:center;display:none;}
.history-item{display:flex;justify-content:space-between;align-items:center;padding:11px 0;border-bottom:1px solid var(--surface3);font-size:13px;}
.history-item:last-child{border:none;}
</style>
</head><body>
<?php include '../includes/sidebar_biblio.php';?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Recherche par ISBN</div><div class="tb-sub">Vérifier la disponibilité d'un livre instantanément</div></div>
  </header>
  <div class="content" style="max-width:720px">

    <div class="isbn-big">
      <input type="text" id="isbn-inp" placeholder="978-2-XX-XXXXXX-X" maxlength="20"
        onkeydown="if(event.key==='Enter')search()">
      <button class="btn btn-primary" onclick="search()">🔍 Rechercher</button>
    </div>

    <!-- Résultat trouvé -->
    <div class="result-card" id="res-found">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px">
        <div style="flex:1">
          <div class="rc-title" id="r-titre"></div>
          <div class="rc-author" id="r-auteur"></div>
          <div class="rc-chips" id="r-chips"></div>
        </div>
        <div style="text-align:center;flex-shrink:0">
          <div class="rc-dispo" id="r-dispo"></div>
          <div class="rc-dispo-lbl">exemplaires disponibles</div>
          <div style="font-size:12px;opacity:.6;margin-top:4px" id="r-total"></div>
        </div>
      </div>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid rgba(255,255,255,.15)">
        <div id="r-desc" style="font-size:13px;opacity:.75;line-height:1.7"></div>
      </div>
    </div>

    <!-- Non trouvé -->
    <div class="not-found" id="res-none">
      <div style="font-size:52px;margin-bottom:12px;opacity:.3">🔍</div>
      <div style="font-weight:700;font-size:17px;margin-bottom:6px;color:var(--ink)">Livre non trouvé</div>
      <div style="color:var(--muted);font-size:13px">Cet ISBN n'existe pas dans le catalogue.<br>Voulez-vous <button class="btn btn-primary btn-sm" style="margin-top:8px" onclick="window.location='livres.php'">+ Ajouter ce livre</button></div>
    </div>

    <!-- Historique recherches -->
    <div class="card" style="margin-top:20px" id="hist-box">
      <div class="card-head"><div class="card-title">Recherches récentes</div><button class="btn btn-outline btn-sm" onclick="clearHist()">Effacer</button></div>
      <div id="hist-list"><div style="color:var(--muted);font-size:13px;padding:8px 0">Aucune recherche récente</div></div>
    </div>
  </div>
</div>
<div id="toasts"></div>
<script>
function toast(m,t='ok'){const i={ok:'✅',err:'❌'};const el=document.createElement('div');el.className=`toast ${t}`;el.innerHTML=`<span>${i[t]}</span><span>${m}</span>`;document.getElementById('toasts').appendChild(el);setTimeout(()=>el.remove(),4000);}
let hist=JSON.parse(localStorage.getItem('isbn_hist')||'[]');
renderHist();

async function search(){
  const isbn=document.getElementById('isbn-inp').value.trim();
  if(!isbn){toast('Entrez un ISBN','err');return;}
  document.getElementById('res-found').style.display='none';
  document.getElementById('res-none').style.display='none';
  const r=await fetch(`../api/livres.php?action=search_isbn&isbn=${encodeURIComponent(isbn)}`);
  const d=await r.json();
  if(d.success&&d.data.id_livre){
    const l=d.data;
    document.getElementById('r-titre').textContent=l.titre;
    document.getElementById('r-auteur').textContent=l.auteur+(l.editeur?' · '+l.editeur:'')+(l.annee_pub?' ('+l.annee_pub+')':'');
    document.getElementById('r-dispo').textContent=l.nb_disponibles;
    document.getElementById('r-total').textContent='sur '+l.nb_exemplaires+' total';
    document.getElementById('r-desc').textContent=l.description||'';
    document.getElementById('r-chips').innerHTML=`
      <span class="rc-chip">${l.isbn}</span>
      ${l.categorie?`<span class="rc-chip">${l.categorie}</span>`:''}
      <span class="rc-chip">${l.nb_disponibles>0?'✅ DISPONIBLE':'❌ INDISPONIBLE'}</span>
    `;
    document.getElementById('res-found').style.display='block';
    // Ajouter à l'historique
    hist=hist.filter(h=>h.isbn!==isbn);
    hist.unshift({isbn,titre:l.titre,dispo:l.nb_disponibles,date:new Date().toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'})});
    hist=hist.slice(0,6);
    localStorage.setItem('isbn_hist',JSON.stringify(hist));
    renderHist();
  }else{
    document.getElementById('res-none').style.display='block';
  }
}
function renderHist(){
  const el=document.getElementById('hist-list');
  if(!hist.length){el.innerHTML='<div style="color:var(--muted);font-size:13px;padding:8px 0">Aucune recherche récente</div>';return;}
  el.innerHTML=hist.map(h=>`
    <div class="history-item">
      <div><div style="font-weight:600;font-size:12.5px">${h.titre}</div><code style="font-size:10.5px;color:var(--muted)">${h.isbn}</code></div>
      <div style="display:flex;align-items:center;gap:10px">
        <span class="badge ${h.dispo>0?'b-green':'b-red'}">${h.dispo} dispo</span>
        <span style="font-size:10px;color:var(--muted)">${h.date}</span>
        <button class="btn btn-ghost btn-xs" onclick="document.getElementById('isbn-inp').value='${h.isbn}';search()">🔍</button>
      </div>
    </div>`).join('');
}
function clearHist(){hist=[];localStorage.removeItem('isbn_hist');renderHist();}
document.getElementById('isbn-inp').focus();
</script>
</body></html>

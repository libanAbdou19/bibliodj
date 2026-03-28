<?php // etudiant/catalogue.php
require_once '../config.php';requireLogin('etudiant','enseignant');
$page='catalogue';$pdo=getDB();$idUniv=getUnivId();$idM=getMembreId();
$q=trim($_GET['q']??'');$cat=trim($_GET['cat']??'');
$sql="SELECT * FROM livre WHERE id_univ=?";$params=[$idUniv];
if($q){$sql.=" AND (titre LIKE ? OR auteur LIKE ? OR isbn LIKE ?)";$params=array_merge($params,["%$q%","%$q%","%$q%"]);}
if($cat){$sql.=" AND categorie=?";$params[]=$cat;}
$livres=$pdo->prepare($sql." ORDER BY titre");$livres->execute($params);$livres=$livres->fetchAll();
$cats=$pdo->prepare("SELECT DISTINCT categorie FROM livre WHERE id_univ=? AND categorie IS NOT NULL ORDER BY categorie");$cats->execute([$idUniv]);$cats=$cats->fetchAll(PDO::FETCH_COLUMN);
$icons=['Informatique'=>'💻','Droit'=>'⚖️','Économie'=>'📈','Mathématiques'=>'📐','Histoire'=>'🏛️','Littérature'=>'📜','Sciences'=>'🔬','Sciences Soc.'=>'👥','Médecine'=>'🏥','Langue'=>'🗣️'];
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Catalogue — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.books{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:18px;}
.bk{background:rgba(20,30,50,0.6);border-radius:16px;border:1px solid var(--glass-border);overflow:hidden;cursor:pointer;transition:all .3s cubic-bezier(0.2,0.8,0.2,1); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px); box-shadow:0 8px 24px rgba(0,0,0,0.4);}
.bk:hover{box-shadow:0 16px 40px rgba(0,0,0,0.6);transform:translateY(-5px); border-color:rgba(255,255,255,0.2); background:rgba(30,45,75,0.8);}
.bk-cov{height:140px;display:flex;align-items:center;justify-content:center;font-size:60px;background:linear-gradient(135deg,rgba(0,0,0,0.6),rgba(0,0,0,0.2)); border-bottom: 1px solid var(--glass-border); filter: drop-shadow(0 4px 10px rgba(0,0,0,0.5));}
.bk-body{padding:16px;}
.bk-t{font-weight:700;font-size:14px;line-height:1.4;margin-bottom:6px; color:#fff;}
.bk-a{font-size:12px;color:var(--ink2);margin-bottom:12px;}
.bk-ft{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;}
</style>
</head><body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Catalogue des livres</div><div class="tb-sub"><?=count($livres)?> ouvrage(s) trouvé(s)</div></div>
  </header>
  <div class="content">
    <form method="GET" style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" name="q" value="<?=h($q)?>" placeholder="Titre, auteur, ISBN…" style="width:260px"></div>
      <select name="cat" class="fsel">
        <option value="">Toutes catégories</option>
        <?php foreach($cats as $c): ?><option value="<?=h($c)?>" <?=$cat===$c?'selected':''?>><?=h($c)?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
      <?php if($q||$cat): ?><a href="catalogue.php" class="btn btn-outline btn-sm">✕ Réinitialiser</a><?php endif; ?>
    </form>

    <?php if(empty($livres)): ?>
    <div class="card"><div class="empty"><div class="empty-ico">📚</div><p>Aucun livre trouvé.</p></div></div>
    <?php else: ?>
    <div class="books">
      <?php foreach($livres as $l):$ico=$icons[$l['categorie']]??'📖';?>
      <div class="bk" onclick='showBook(<?=json_encode($l,JSON_HEX_APOS|JSON_UNESCAPED_UNICODE)?>)'>
        <div class="bk-cov"><?=$ico?></div>
        <div class="bk-body">
          <div class="bk-t"><?=h(mb_substr($l['titre'],0,40))?></div>
          <div class="bk-a"><?=h($l['auteur'])?></div>
          <div class="bk-ft">
            <span class="badge <?=$l['nb_disponibles']>0?'b-green':'b-red'?>"><?=$l['nb_disponibles']>0?'✅ '.$l['nb_disponibles'].' dispo':'❌ Indispo'?></span>
            <?php if($l['categorie']): ?><span class="badge b-blue"><?=h($l['categorie'])?></span><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Détail livre -->
<div class="backdrop" id="m-bk">
  <div class="modal">
    <div class="mhead">
      <div><div class="mtitle" id="bk-t">—</div><div class="msub" id="bk-a"></div></div>
      <span class="mclose" onclick="closeM('m-bk')">×</span>
    </div>
    <div style="display:flex;gap:16px;margin-bottom:16px">
      <div style="font-size:60px;width:70px;text-align:center" id="bk-ico">📖</div>
      <div style="flex:1">
        <div id="bk-isbn" style="font-family:monospace;font-size:11px;color:var(--muted);margin-bottom:8px"></div>
        <div id="bk-meta" style="display:flex;gap:6px;flex-wrap:wrap"></div>
      </div>
    </div>
    <p id="bk-desc" style="font-size:13px;color:var(--muted);line-height:1.75;margin-bottom:14px"></p>
    <div class="fr2">
      <div class="srow"><span>Exemplaires totaux</span><span class="sv" id="bk-ex"></span></div>
      <div class="srow"><span>Disponibles</span><span class="sv" id="bk-dispo"></span></div>
    </div>
    <div id="bk-action-msg" class="alert" style="display:none;margin-top:14px;"></div>
    <div class="mfoot">
      <button class="btn btn-outline" onclick="closeM('m-bk')">Fermer</button>
      <button class="btn btn-primary" id="btn-reserver" onclick="doReserve()">Réserver cet ouvrage</button>
    </div>
  </div>
</div>
<div id="toasts"></div>
<script>
function closeM(id){document.getElementById(id).classList.remove('open');}
document.querySelectorAll('.backdrop').forEach(b=>b.addEventListener('click',e=>{if(e.target===b)b.classList.remove('open');}));
const icons={'Informatique':'💻','Droit':'⚖️','Économie':'📈','Mathématiques':'📐','Histoire':'🏛️','Littérature':'📜','Sciences':'🔬','Sciences Soc.':'👥','Médecine':'🏥','Langue':'🗣️'};
let activeBook = null;
function showBook(l){
  activeBook = l;
  document.getElementById('bk-ico').textContent=icons[l.categorie]||'📖';
  document.getElementById('bk-t').textContent=l.titre;
  document.getElementById('bk-a').textContent=l.auteur+(l.editeur?' · '+l.editeur:'')+(l.annee_pub?' ('+l.annee_pub+')':'');
  document.getElementById('bk-isbn').textContent='ISBN: '+l.isbn;
  document.getElementById('bk-desc').textContent=l.description||'Aucune description disponible.';
  document.getElementById('bk-ex').textContent=l.nb_exemplaires;
  document.getElementById('bk-dispo').innerHTML=`<span class="badge ${l.nb_disponibles>0?'b-green':'b-red'}">${l.nb_disponibles>0?l.nb_disponibles+' disponible(s)':'Indisponible'}</span>`;
  document.getElementById('bk-meta').innerHTML=(l.categorie?`<span class="badge b-blue">${l.categorie}</span>`:'')+`<span class="badge b-gray">Année: ${l.annee_pub||'—'}</span>`;
  document.getElementById('m-bk').classList.add('open');
  document.getElementById('bk-action-msg').style.display = 'none';
  document.getElementById('btn-reserver').disabled = (l.nb_disponibles<=0);
}

async function doReserve(){
  const btn = document.getElementById('btn-reserver');
  const msg = document.getElementById('bk-action-msg');
  btn.disabled = true;
  msg.style.display = 'none';
  msg.className = 'alert a-info';
  msg.textContent = 'Envoi de la demande...';
  msg.style.display = 'block';

  try {
    const res = await fetch('../api/emprunts.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id_livre: activeBook.id_livre, id_membre: <?=$idM?> })
    });
    const data = await res.json();
    if(data.success){
      msg.className = 'alert a-success';
      msg.textContent = '✅ ' + data.message;
      btn.style.display = 'none'; // Hide button on success
    } else {
      msg.className = 'alert a-danger';
      msg.textContent = '❌ ' + (data.message || 'Erreur inconnue');
      btn.disabled = false;
    }
  } catch(e) {
    msg.className = 'alert a-danger';
    msg.textContent = '❌ Erreur de connexion au serveur.';
    btn.disabled = false;
  }
}
</script>
</body></html>

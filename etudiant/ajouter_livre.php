<?php // etudiant/ajouter_livre.php
require_once '../config.php';requireLogin('enseignant');
$page='ajouter_livre';
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ajouter un livre — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.form-container { max-width: 600px; margin: 0 auto; }
.card-form { padding: 30px; }
.m-title { font-family: 'Cormorant Garamond', serif; font-size: 24px; font-weight: 700; color: var(--dj-blue); margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
</style>
</head><body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left"><div class="tb-title">Ajouter un livre</div><div class="tb-sub">En tant qu'enseignant, vous pouvez enrichir le catalogue</div></div>
  </header>
  <div class="content">
    <div class="form-container">
        <div class="card card-form">
            <div class="m-title">📖 Informations du livre</div>
            
            <div class="fg">
                <label>ISBN *</label>
                <input type="text" id="l-i" placeholder="978-X-XX-XXXXXX-X">
                <small style="color:var(--muted)">Format standard ISBN-13 recommandé</small>
            </div>
            
            <div class="fg">
                <label>Titre *</label>
                <input type="text" id="l-t" placeholder="Le titre complet de l'ouvrage">
            </div>
            
            <div class="fg">
                <label>Auteur *</label>
                <input type="text" id="l-a" placeholder="Nom de l'auteur">
            </div>

            <div class="g2">
                <div class="fg">
                    <label>Éditeur</label>
                    <input type="text" id="l-e">
                </div>
                <div class="fg">
                    <label>Catégorie</label>
                    <select id="l-c">
                        <option value="Informatique">💻 Informatique</option>
                        <option value="Droit">⚖️ Droit</option>
                        <option value="Économie">📈 Économie</option>
                        <option value="Mathématiques">📐 Mathématiques</option>
                        <option value="Sciences">🔬 Sciences</option>
                        <option value="Littérature">📜 Littérature</option>
                        <option value="Histoire">🏛️ Histoire</option>
                        <option value="Autre">📖 Autre</option>
                    </select>
                </div>
            </div>

            <div class="g2">
                <div class="fg">
                    <label>Année de publication</label>
                    <input type="number" id="l-y" min="1900" max="<?=date('Y')?>" value="<?=date('Y')?>">
                </div>
                <div class="fg">
                    <label>Nombre d'exemplaires</label>
                    <input type="number" id="l-ex" value="1" min="1">
                </div>
            </div>

            <div class="fg">
                <label>Description / Résumé</label>
                <textarea id="l-d" rows="3" style="width:100%; border-radius:8px; border:1px solid #dce8f5; padding:10px; font-family:inherit;"></textarea>
            </div>

            <div style="margin-top:20px; display:flex; gap:10px;">
                <button class="btn btn-primary" style="flex:1" onclick="saveL()">✓ Ajouter au catalogue</button>
                <a href="index.php" class="btn btn-outline">Annuler</a>
            </div>
        </div>
    </div>
  </div>
</div>

<div id="toasts"></div>

<script>
function toast(m,t='ok'){
    const i={ok:'✅',err:'❌'};
    const el=document.createElement('div');
    el.className=`toast ${t}`;
    el.innerHTML=`<span>${i[t]}</span><span style="flex:1">${m}</span>`;
    document.getElementById('toasts').appendChild(el);
    setTimeout(()=>el.remove(),4000);
}

async function saveL(){
    const body = {
        isbn: document.getElementById('l-i').value.trim(),
        titre: document.getElementById('l-t').value.trim(),
        auteur: document.getElementById('l-a').value.trim(),
        editeur: document.getElementById('l-e').value.trim(),
        categorie: document.getElementById('l-c').value,
        annee_pub: document.getElementById('l-y').value,
        nb_exemplaires: parseInt(document.getElementById('l-ex').value) || 1,
        description: document.getElementById('l-d').value.trim()
    };
    
    if(!body.isbn || !body.titre || !body.auteur){
        toast('L\'ISBN, le titre et l\'auteur sont obligatoires','err');
        return;
    }

    try {
        const r = await fetch('../api/livres.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(body)
        });
        const d = await r.json();
        toast(d.message, d.success ? 'ok' : 'err');
        if(d.success){
            setTimeout(() => window.location='catalogue.php', 1500);
        }
    } catch(e) {
        toast('Erreur lors de la connexion à l\'API', 'err');
    }
}
</script>
</body></html>

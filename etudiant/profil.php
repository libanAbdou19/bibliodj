<?php // etudiant/profil.php
require_once '../config.php';
requireLogin('etudiant','enseignant');
$page='profil'; $pdo=getDB(); $idM=getMembreId(); $userId=getUserId();
$membre = $pdo->prepare("SELECT * FROM membre WHERE id_membre=?");
$membre->execute([$idM]); $membre=$membre->fetch();
$user = $pdo->prepare("SELECT username,password_clair,derniere_connexion,photo FROM utilisateur WHERE id_user=?");
$user->execute([$userId]); $user=$user->fetch();
$photoUrl = $user['photo'] ?? null;
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['np'])){
  $np=trim($_POST['np']??'');$cp=trim($_POST['cp']??'');
  if(!$np||!$cp){$msg='<div class="alert a-danger">Remplissez les deux champs.</div>';}
  elseif($np!==$cp){$msg='<div class="alert a-danger">Les mots de passe ne correspondent pas.</div>';}
  elseif(strlen($np)<4){$msg='<div class="alert a-danger">Minimum 4 caractères.</div>';}
  else{
    $pdo->prepare("UPDATE utilisateur SET password=?,password_clair=? WHERE id_user=?")->execute([password_hash($np,PASSWORD_DEFAULT),$np,$userId]);
    $msg='<div class="alert a-success">✅ Mot de passe modifié avec succès.</div>';
  }
}
$avatarInitial = strtoupper(mb_substr($membre['prenom'] ?? getNom(), 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mon profil — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.avatar-upload-wrap { position:relative; display:inline-block; cursor:pointer; }
.avatar-upload-wrap:hover .avatar-overlay { opacity:1; }
.avatar-overlay {
    position:absolute; inset:0; border-radius:50%;
    background:rgba(0,0,0,.45); opacity:0;
    transition:opacity .2s; display:flex; align-items:center; justify-content:center;
    font-size:22px; color:#fff;
}
.avatar-big {
    width:90px; height:90px; border-radius:50%;
    background:linear-gradient(135deg,var(--dj-blue),var(--dj-green));
    display:flex; align-items:center; justify-content:center;
    font-size:36px; color:#fff; font-weight:700; overflow:hidden;
    box-shadow:0 4px 20px rgba(0,0,0,.3);
    border:3px solid var(--border);
}
.avatar-big img { width:100%; height:100%; object-fit:cover; }
#upload-progress { display:none; margin-top:8px; font-size:12px; color:var(--muted); }
</style>
</head>
<body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title">Mon profil</div>
      <div class="tb-sub">Informations personnelles et sécurité</div>
    </div>
  </header>
  <div class="content">
    <?= $msg ?>
    <div class="g2">
      <!-- Left card: info + photo -->
      <div class="card">
        <div class="card-head"><div class="card-title">Mes informations</div></div>
        <?php if($membre): ?>
        <div style="display:flex;align-items:center;gap:18px;margin-bottom:20px;padding-bottom:18px;border-bottom:1px solid var(--border)">
          <!-- Avatar with upload -->
          <div>
            <label for="photo-input" class="avatar-upload-wrap" title="Cliquer pour changer la photo">
              <div class="avatar-big" id="avatar-preview">
                <?php if($photoUrl): ?>
                  <img src="<?= h($photoUrl) ?>" alt="Photo profil" id="avatar-img">
                <?php else: ?>
                  <span id="avatar-initial"><?= $avatarInitial ?></span>
                <?php endif; ?>
              </div>
              <div class="avatar-overlay">📷</div>
            </label>
            <input type="file" id="photo-input" accept="image/*" style="display:none">
            <div id="upload-progress">⏳ Envoi en cours...</div>
          </div>
          <div>
            <div style="font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:700"><?= h($membre['prenom'].' '.$membre['nom']) ?></div>
            <span class="badge b-blue"><?= ucfirst($membre['type_membre']) ?></span>
            <div style="font-size:11px;color:var(--muted);margin-top:4px">Cliquer sur la photo pour la changer</div>
          </div>
        </div>
        <div class="srow"><span>N° de carte</span><span class="sv"><code><?= h($membre['numero_carte']) ?></code></span></div>
        <div class="srow"><span>Email</span><span class="sv"><?= h($membre['email']??'—') ?></span></div>
        <div class="srow"><span>Téléphone</span><span class="sv"><?= h($membre['telephone']??'—') ?></span></div>
        <div class="srow"><span>Filière</span><span class="sv"><?= h($membre['filiere']??'—') ?></span></div>
        <div class="srow"><span>Niveau</span><span class="sv"><?= h($membre['niveau']??'—') ?></span></div>
        <div class="srow"><span>Inscrit le</span><span class="sv"><?= date('d/m/Y',strtotime($membre['date_inscription'])) ?></span></div>
        <div class="srow"><span>Université</span><span class="sv"><?= h(getUniv()['nom']??'—') ?></span></div>
        <?php endif; ?>
        <?php if($user): ?>
        <div class="srow"><span>Login</span><span class="sv"><code><?= h($user['username']??'—') ?></code></span></div>
        <div class="srow"><span>Dernière connexion</span><span class="sv" style="font-size:11px"><?= $user['derniere_connexion'] ? date('d/m/Y H:i',strtotime($user['derniere_connexion'])) : '—' ?></span></div>
        <?php endif; ?>
      </div>

      <!-- Right card: password -->
      <div class="card">
        <div class="card-head"><div class="card-title">🔐 Changer le mot de passe</div></div>
        <form method="POST">
          <div class="fg"><label>Nouveau mot de passe</label><input type="password" name="np" placeholder="Minimum 4 caractères" required></div>
          <div class="fg"><label>Confirmer le mot de passe</label><input type="password" name="cp" placeholder="Répéter le mot de passe" required></div>
          <button type="submit" class="btn btn-primary btn-block">✓ Changer le mot de passe</button>
        </form>
        <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border)">
          <div class="alert a-info">ℹ️ En cas de problème, contactez le bibliothécaire ou l'administration.</div>
        </div>
      </div>
    </div>
  </div>
</div>
<div id="toasts"></div>

<script>
(function() {
    function toast(m, t='ok') {
        const icons = {ok:'✅', err:'❌'};
        const el = document.createElement('div');
        el.className = `toast ${t}`;
        el.innerHTML = `<span>${icons[t]||''}</span><span style="flex:1">${m}</span>`;
        const c = document.getElementById('toasts');
        if (c) { c.appendChild(el); setTimeout(() => el.remove(), 5000); }
    }

    document.getElementById('photo-input').addEventListener('change', async function() {
        const file = this.files[0];
        if (!file) return;

        // Preview locally first
        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.getElementById('avatar-preview');
            const init = document.getElementById('avatar-initial');
            if (init) init.style.display = 'none';
            let img = document.getElementById('avatar-img');
            if (!img) {
                img = document.createElement('img');
                img.id = 'avatar-img';
                img.style.cssText = 'width:100%;height:100%;object-fit:cover';
                preview.appendChild(img);
            }
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);

        // Upload
        const progress = document.getElementById('upload-progress');
        progress.style.display = 'block';

        const formData = new FormData();
        formData.append('photo', file);

        try {
            const r = await fetch('../api/upload_photo.php', { method: 'POST', body: formData });
            const d = await r.json();
            if (d.success) {
                toast(d.message, 'ok');
                // Update all sidebar avatars
                document.querySelectorAll('.sb-av-photo').forEach(el => {
                    el.style.backgroundImage = `url(${d.url})`;
                    el.style.backgroundSize = 'cover';
                    el.textContent = '';
                });
            } else {
                toast(d.message, 'err');
            }
        } catch(e) {
            toast('Erreur de connexion', 'err');
        } finally {
            progress.style.display = 'none';
        }
    });
})();
</script>
</body>
</html>

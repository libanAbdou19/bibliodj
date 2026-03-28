<?php
// ============================================================
//  BiblioNational Djibouti — Script d'installation automatique
//  Accès : http://localhost/bibliodj/install.php
//  ⚠️  SUPPRIMER CE FICHIER après l'installation !
// ============================================================

// Sécurité : accès local uniquement
$clientIP = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!in_array($clientIP, ['127.0.0.1', '::1'])) {
    http_response_code(403);
    die('403 Accès refusé — Ce script est réservé à l\'installation locale.');
}

// Paramètres de connexion (modifiables via le formulaire)
$host   = $_POST['host']   ?? 'localhost';
$user   = $_POST['user']   ?? 'root';
$pass   = $_POST['pass']   ?? '';
$dbname = $_POST['dbname'] ?? 'bibliodj';

$step   = $_POST['step']   ?? 'form';
$errors = [];
$success = [];

// ── Étape : exécution de l'installation ──────────────────────
if ($step === 'install') {
    $sqlFile = __DIR__ . '/database.sql';
    if (!file_exists($sqlFile)) {
        $errors[] = 'Fichier database.sql introuvable dans le répertoire du projet.';
    } else {
        try {
            // 1. Connexion sans nom de base (pour créer la DB)
            $pdo = new PDO(
                "mysql:host=$host;charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $success[] = "✅ Connexion MySQL réussie ($host)";

            // 2. Créer la base si elle n'existe pas
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $success[] = "✅ Base de données <strong>$dbname</strong> créée (ou déjà existante)";

            // 3. Sélectionner la base
            $pdo->exec("USE `$dbname`");

            // 4. Lire et exécuter le SQL (ignorer les lignes CREATE DATABASE / USE)
            $sql = file_get_contents($sqlFile);

            // Supprimer les lignes CREATE DATABASE et USE (on gère cela nous-mêmes)
            $sql = preg_replace('/^\s*CREATE DATABASE.*?;\s*$/im', '', $sql);
            $sql = preg_replace('/^\s*USE\s+\S+;\s*$/im', '', $sql);

            // Découper en requêtes individuelles
            $queries = array_filter(
                array_map('trim', explode(';', $sql)),
                fn($q) => strlen($q) > 5
            );

            $nbTables = 0;
            $nbInserts = 0;
            foreach ($queries as $query) {
                $pdo->exec($query);
                if (stripos($query, 'CREATE TABLE') !== false) $nbTables++;
                if (stripos($query, 'INSERT INTO')  !== false) $nbInserts++;
            }

            $success[] = "✅ $nbTables tables créées";
            $success[] = "✅ $nbInserts blocs de données insérés";
            $success[] = "✅ Installation terminée avec succès !";

            // 5. Mettre à jour config.php automatiquement si les credentials diffèrent
            $configFile = __DIR__ . '/config.php';
            $configContent = file_get_contents($configFile);
            $configContent = preg_replace("/define\('DB_HOST',\s*'[^']*'\)/", "define('DB_HOST', '$host')", $configContent);
            $configContent = preg_replace("/define\('DB_USER',\s*'[^']*'\)/", "define('DB_USER', '$user')", $configContent);
            $configContent = preg_replace("/define\('DB_PASS',\s*'[^']*'\)/", "define('DB_PASS', '$pass')", $configContent);
            $configContent = preg_replace("/define\('DB_NAME',\s*'[^']*'\)/", "define('DB_NAME', '$dbname')", $configContent);
            file_put_contents($configFile, $configContent);
            $success[] = "✅ config.php mis à jour avec les paramètres de connexion";

        } catch (PDOException $e) {
            $errors[] = '❌ Erreur MySQL : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation — Bibliothèque Nationale de Djibouti</title>
<style>
  *, *::before, *::after { box-sizing: border-box; }
  body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; }
  .card { background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 40px; width: 100%; max-width: 560px; box-shadow: 0 20px 60px rgba(0,0,0,.5); }
  h1 { font-size: 22px; margin: 0 0 4px; color: #0ea5e9; }
  .sub { font-size: 13px; color: #94a3b8; margin-bottom: 32px; }
  label { display: block; font-size: 13px; font-weight: 600; color: #94a3b8; margin-bottom: 6px; margin-top: 16px; }
  input { width: 100%; padding: 10px 14px; background: #0f172a; border: 1px solid #334155; border-radius: 8px; color: #e2e8f0; font-size: 14px; outline: none; transition: border .2s; }
  input:focus { border-color: #0ea5e9; }
  button { margin-top: 24px; width: 100%; padding: 12px; background: #0ea5e9; border: none; border-radius: 10px; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; transition: background .2s; }
  button:hover { background: #0284c7; }
  .alert { padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 6px; }
  .a-ok  { background: rgba(16,185,129,.15); border: 1px solid #10b981; color: #6ee7b7; }
  .a-err { background: rgba(239,68,68,.15);  border: 1px solid #ef4444; color: #fca5a5; }
  .warn  { background: rgba(245,158,11,.12); border: 1px solid #f59e0b; color: #fde68a; border-radius: 8px; padding: 12px 14px; font-size: 13px; margin-bottom: 20px; }
  .go    { display: block; text-align: center; margin-top: 20px; color: #0ea5e9; font-weight: 600; text-decoration: none; }
  .go:hover { text-decoration: underline; }
</style>
</head>
<body>
<div class="card">
  <h1>📚 Installation BiblioNational Djibouti</h1>
  <p class="sub">Ce script crée automatiquement la base de données MySQL.</p>

  <?php if ($step === 'install'): ?>
    <?php foreach ($errors  as $e): ?><div class="alert a-err"><?= $e ?></div><?php endforeach; ?>
    <?php foreach ($success as $s): ?><div class="alert a-ok"><?= $s ?></div><?php endforeach; ?>

    <?php if (empty($errors)): ?>
      <div class="warn" style="margin-top:20px">
        ⚠️ <strong>Supprimez ce fichier</strong> après l'installation pour des raisons de sécurité.<br>
        Chemin : <code>c:\wamp64\www\bibliodj\install.php</code>
      </div>
      <a href="login.php" class="go">➡️ Aller à la page de connexion</a>
      <br>
      <p style="font-size:12px; color:#64748b; text-align:center; margin-top:8px">
        Comptes par défaut : <strong>superadmin / password</strong> — <strong>admin.ud / password</strong>
      </p>
    <?php else: ?>
      <a href="install.php" class="go">↩ Réessayer</a>
    <?php endif; ?>

  <?php else: ?>
    <div class="warn">
      ⚠️ Ce script va créer la base de données <strong>bibliodj</strong> et insérer les données initiales.<br>
      Assurez-vous que WAMP est en cours d'exécution.
    </div>

    <form method="POST">
      <input type="hidden" name="step" value="install">
      <label>Hôte MySQL</label>
      <input type="text" name="host" value="localhost" required>
      <label>Utilisateur MySQL</label>
      <input type="text" name="user" value="root" required>
      <label>Mot de passe MySQL</label>
      <input type="password" name="pass" value="" placeholder="(vide pour WAMP par défaut)">
      <label>Nom de la base de données</label>
      <input type="text" name="dbname" value="bibliodj" required>
      <button type="submit">🚀 Lancer l'installation</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>

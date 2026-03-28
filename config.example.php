<?php
// ============================================================
//  BiblioNational Djibouti — Configuration (EXEMPLE)
//  Copier ce fichier vers config.php et remplissez vos valeurs
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Base de données ──────────────────────────────────────────
// WAMP (local) :
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bibliodj');

// InfinityFree : remplacez les valeurs ci-dessus par celles de votre cPanel
// define('DB_HOST', 'sqlXXX.infinityfree.com');
// define('DB_USER', 'if0_XXXXXXXX');
// define('DB_PASS', 'votre_mot_de_passe');
// define('DB_NAME', 'if0_XXXXXXXX_bibliodj');

// ── Application ──────────────────────────────────────────────
define('APP_NAME',    'Bibliothèque Nationale de Djibouti');
define('APP_VERSION', '1.0.0');
define('TARIF_JOUR',  50);   // Francs Djibouti / jour de retard
define('DUREE_STD',   14);   // Jours d'emprunt standard
define('MAX_EMPRUNTS', 3);   // Maximum de livres simultanés
define('REQUEST_TIMEOUT', 8000);
define('APP_DEBUG', false);

// ── URL de base ──────────────────────────────────────────────
if (strpos($_SERVER['HTTP_HOST'] ?? '', 'infinityfreeapp') !== false) {
    define('BASE_URL', 'https://VOTRE_USERNAME.infinityfreeapp.com/bibliodj/');
} else {
    define('BASE_URL', 'http://localhost/bibliodj/');
}

// ── Connexion PDO ─────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 10,
            ]);
            $pdo->exec('SET SESSION sql_mode="STRICT_TRANS_TABLES"');
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success'=>false,'error'=>'Connexion impossible. Vérifiez config.php']));
        }
    }
    return $pdo;
}

function jsonResp(bool $ok, $data = [], string $msg = ''): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success'=>$ok,'message'=>$msg,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

function isLogged(): bool      { return isset($_SESSION['user_id']); }
function getRole(): string     { return $_SESSION['role'] ?? ''; }
function getUserId(): int      { return (int)($_SESSION['user_id'] ?? 0); }
function getUnivId(): ?int     { return $_SESSION['id_univ'] ?? null; }
function getMembreId(): ?int   { return $_SESSION['id_membre'] ?? null; }
function getNom(): string      { return $_SESSION['nom_complet'] ?? 'Utilisateur'; }
function isSuperAdmin(): bool  { return getRole() === 'superadmin'; }
function getPhoto(): ?string   { return $_SESSION['photo'] ?? null; }

function requireLogin(string ...$roles): void {
    if (!isLogged()) { header('Location: '.BASE_URL.'login.php'); exit; }
    if (!empty($roles) && !in_array(getRole(), $roles)) { header('Location: '.BASE_URL.'login.php?err=acces'); exit; }
}

function updateRetards(?int $idUniv = null): void {
    $pdo = getDB();
    $sql = "UPDATE emprunt SET statut='retard' WHERE statut='actif' AND date_retour_prevue < CURRENT_DATE";
    if ($idUniv) { $pdo->prepare($sql.' AND id_univ=?')->execute([$idUniv]); }
    else { $pdo->exec($sql); }
}

function getUniv(?int $id = null): ?array {
    $id = $id ?? getUnivId();
    if (!$id) return null;
    $stmt = getDB()->prepare("SELECT * FROM universite WHERE id_univ=?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function genCarte(int $idUniv, string $type): string {
    $pdo = getDB();
    $univ = getUniv($idUniv);
    $code = $univ['code'] ?? 'UNI';
    $prefix = strtoupper($type === 'enseignant' ? 'ENS' : ($type === 'personnel' ? 'PER' : 'ETU'));
    $cnt = $pdo->prepare("SELECT COUNT(*)+1 FROM membre WHERE id_univ=?");
    $cnt->execute([$idUniv]);
    return $code.'-'.$prefix.'-'.str_pad($cnt->fetchColumn(), 3, '0', STR_PAD_LEFT);
}

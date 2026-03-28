<?php
require_once '../config.php';
requireLogin('admin','superadmin');
header('Content-Type: application/json; charset=utf-8');

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if (!isSuperAdmin()) {
    jsonResp(false,[],'Accès réservé au Super Admin.');
}

// ── GET : liste des universités ────────────────────────────────
if ($method === 'GET') {
    $rows = $pdo->query(
        "SELECT u.*,
            (SELECT COUNT(*) FROM membre m WHERE m.id_univ=u.id_univ) AS nb_membres,
            (SELECT COUNT(*) FROM livre  l WHERE l.id_univ=u.id_univ) AS nb_livres,
            (SELECT COUNT(*) FROM emprunt e WHERE e.id_univ=u.id_univ) AS nb_emprunts
         FROM universite u ORDER BY u.nom"
    )->fetchAll();
    jsonResp(true, $rows);
}

// ── POST : créer une université ────────────────────────────────
if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $nom  = trim($d['nom']  ?? '');
    $code = strtoupper(trim($d['code'] ?? ''));
    $ville= trim($d['ville'] ?? '');
    $emoji= trim($d['logo_emoji'] ?? '🏛️');
    $nom_court = trim($d['nom_court'] ?? '');

    if (!$nom || !$code) jsonResp(false,[],'Nom et code obligatoires.');

    // vérifier unicité du code
    $exist = $pdo->prepare("SELECT id_univ FROM universite WHERE code=?");
    $exist->execute([$code]);
    if ($exist->fetch()) jsonResp(false,[],'Ce code université existe déjà.');

    $stmt = $pdo->prepare(
        "INSERT INTO universite (nom, code, ville, logo_emoji, nom_court, actif)
         VALUES (?,?,?,?,?,1)"
    );
    $stmt->execute([$nom, $code, $ville, $emoji ?: '🏛️', $nom_court ?: $code]);
    jsonResp(true, ['id'=>$pdo->lastInsertId()], 'Université créée avec succès.');
}

// ── PUT : modifier une université ─────────────────────────────
if ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($d['id_univ'] ?? 0);
    $nom  = trim($d['nom']  ?? '');
    $code = strtoupper(trim($d['code'] ?? ''));
    $ville= trim($d['ville'] ?? '');
    $emoji= trim($d['logo_emoji'] ?? '🏛️');
    $nom_court = trim($d['nom_court'] ?? '');
    $actif = isset($d['actif']) ? (int)(bool)$d['actif'] : null;

    if (!$id) jsonResp(false,[],'ID manquant.');

    if ($nom && $code) {
        // vérifier unicité du code (exclut self)
        $exist = $pdo->prepare("SELECT id_univ FROM universite WHERE code=? AND id_univ!=?");
        $exist->execute([$code, $id]);
        if ($exist->fetch()) jsonResp(false,[],'Ce code est déjà utilisé par une autre université.');

        $pdo->prepare(
            "UPDATE universite SET nom=?,code=?,ville=?,logo_emoji=?,nom_court=? WHERE id_univ=?"
        )->execute([$nom, $code, $ville, $emoji ?: '🏛️', $nom_court ?: $code, $id]);
    }

    if ($actif !== null) {
        $pdo->prepare("UPDATE universite SET actif=? WHERE id_univ=?")->execute([$actif, $id]);
    }
    jsonResp(true,[],'Université mise à jour.');
}

// ── DELETE : désactiver (soft delete) ─────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonResp(false,[],'ID manquant.');
    $pdo->prepare("UPDATE universite SET actif=0 WHERE id_univ=?")->execute([$id]);
    jsonResp(true,[],'Université désactivée.');
}

jsonResp(false,[],'Méthode non supportée.');

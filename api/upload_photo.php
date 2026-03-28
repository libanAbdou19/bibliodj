<?php // api/upload_photo.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResp(false, [], 'Méthode non autorisée');
}
requireLogin();

$pdo = getDB();
$userId = getUserId();
$idM = getMembreId();

// Validate uploaded file
if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    jsonResp(false, [], 'Aucun fichier reçu ou erreur d\'upload');
}

$file = $_FILES['photo'];
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!in_array($mimeType, $allowedTypes)) {
    jsonResp(false, [], 'Format non autorisé. Utilisez JPG, PNG, GIF ou WebP');
}

if ($file['size'] > 2 * 1024 * 1024) { // 2MB max
    jsonResp(false, [], 'Fichier trop volumineux (max 2 Mo)');
}

// Generate unique filename
$ext = match($mimeType) {
    'image/jpeg', 'image/jpg' => 'jpg',
    'image/png'               => 'png',
    'image/gif'               => 'gif',
    'image/webp'              => 'webp',
    default                   => 'jpg'
};

$filename = 'user_' . $userId . '_' . time() . '.' . $ext;
$uploadDir = __DIR__ . '/../assets/uploads/profiles/';
$destPath  = $uploadDir . $filename;
$publicUrl = BASE_URL . 'assets/uploads/profiles/' . $filename;

// Remove old photo if exists
$oldStmt = $pdo->prepare("SELECT photo FROM utilisateur WHERE id_user=?");
$oldStmt->execute([$userId]);
$oldPhoto = $oldStmt->fetchColumn();
if ($oldPhoto && file_exists($uploadDir . basename($oldPhoto))) {
    @unlink($uploadDir . basename($oldPhoto));
}

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    jsonResp(false, [], 'Erreur lors de la sauvegarde du fichier');
}

// Update utilisateur table
$pdo->prepare("UPDATE utilisateur SET photo=? WHERE id_user=?")->execute([$publicUrl, $userId]);

// Also update membre table if linked
if ($idM) {
    // Remove old photo from membre
    $oldM = $pdo->prepare("SELECT photo FROM membre WHERE id_membre=?");
    $oldM->execute([$idM]);
    $oldMPhoto = $oldM->fetchColumn();
    if ($oldMPhoto && $oldMPhoto !== $oldPhoto && file_exists($uploadDir . basename($oldMPhoto))) {
        @unlink($uploadDir . basename($oldMPhoto));
    }
    $pdo->prepare("UPDATE membre SET photo=? WHERE id_membre=?")->execute([$publicUrl, $idM]);
}

// Update session cache
$_SESSION['photo'] = $publicUrl;

jsonResp(true, ['url' => $publicUrl], 'Photo de profil mise à jour !');

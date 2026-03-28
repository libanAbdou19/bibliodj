<?php // api/amendes.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$idUniv = getUnivId();

// Helper: send a notification to all librarians/admins of a given university
function notifyBiblios(PDO $pdo, int $idUniv, string $msg, string $type = 'info', string $ico = '🔔'): void {
    $stmt = $pdo->prepare("SELECT id_user FROM utilisateur WHERE role IN('bibliothecaire','admin') AND id_univ=? AND actif=1");
    $stmt->execute([$idUniv]);
    $ins = $pdo->prepare("INSERT INTO notification(id_user,message,type) VALUES(?,?,?)");
    foreach ($stmt->fetchAll() as $u) {
        $ins->execute([$u['id_user'], $ico . ' ' . $msg, $type]);
    }
}

if ($method === 'GET') {
    $sql = "SELECT a.*, CONCAT(m.prenom,' ',m.nom) AS membre_nom, m.numero_carte, l.titre AS livre_titre, u.code AS univ_code
            FROM amende a
            JOIN membre m ON m.id_membre = a.id_membre
            JOIN emprunt e ON e.id_emprunt = a.id_emprunt
            JOIN livre l ON l.id_livre = e.id_livre
            JOIN universite u ON u.id_univ = a.id_univ
            WHERE 1=1";
    $params = [];
    if ($idUniv && !isSuperAdmin()) { $sql .= " AND a.id_univ=:u"; $params[':u'] = $idUniv; }
    if (!empty($_GET['statut']))    { $sql .= " AND a.statut=:s";   $params[':s'] = $_GET['statut']; }
    if (!empty($_GET['id_membre'])) { $sql .= " AND a.id_membre=:m"; $params[':m'] = $_GET['id_membre']; }
    if (!empty($_GET['q'])) {
        $sql .= " AND (m.nom LIKE :q OR m.prenom LIKE :q OR m.numero_carte LIKE :q)";
        $params[':q'] = '%' . $_GET['q'] . '%';
    }
    $sql .= " ORDER BY a.date_creation DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResp(true, $stmt->fetchAll());
}

// === STUDENT: request online payment ===
if ($method === 'POST') {
    requireLogin('etudiant','enseignant');
    $d = json_decode(file_get_contents('php://input'), true);
    $id = (int)($d['id_amende'] ?? 0);

    $chk = $pdo->prepare("SELECT a.*, CONCAT(m.prenom,' ',m.nom) AS membre_nom FROM amende a JOIN membre m ON m.id_membre=a.id_membre WHERE a.id_amende=?");
    $chk->execute([$id]);
    $a = $chk->fetch();

    if (!$a) jsonResp(false, [], 'Amende introuvable');
    if ($a['id_membre'] != getMembreId()) jsonResp(false, [], 'Accès refusé');
    if ($a['statut'] === 'payee') jsonResp(false, [], 'Cette amende est déjà payée');
    if ($a['statut'] === 'en_attente_paiement') jsonResp(false, [], 'Paiement déjà demandé, en attente de validation par la bibliothèque');

    $pdo->prepare("UPDATE amende SET statut='en_attente_paiement' WHERE id_amende=?")->execute([$id]);

    // Notify librarians
    $memberName = $a['membre_nom'];
    $montant = number_format((float)$a['montant'], 0, '.', ' ');
    notifyBiblios($pdo, (int)$a['id_univ'],
        "Paiement en ligne demandé : {$memberName} souhaite payer son amende de {$montant} FDJ (Amende #{$id}). Veuillez confirmer.",
        'info', '💳'
    );

    jsonResp(true, [], "Demande de paiement envoyée ! La bibliothèque va confirmer votre paiement.");
}

// === ADMIN/BIBLIO: confirm payment or cancel ===
if ($method === 'PUT') {
    requireLogin('admin', 'bibliothecaire', 'superadmin');
    $d = json_decode(file_get_contents('php://input'), true);
    $id = (int)($d['id_amende'] ?? 0);
    $action = $d['action'] ?? 'encaisser'; // 'encaisser' or 'annuler'

    $chk = $pdo->prepare("SELECT * FROM amende WHERE id_amende=?");
    $chk->execute([$id]);
    $a = $chk->fetch();
    if (!$a) jsonResp(false, [], 'Amende non trouvée');
    if ($a['statut'] === 'payee') jsonResp(false, [], 'Déjà payée');

    if ($action === 'annuler') {
        $pdo->prepare("UPDATE amende SET statut='impayee' WHERE id_amende=?")->execute([$id]);
        jsonResp(true, [], 'Demande de paiement annulée, amende repassée en impayée');
    }

    // encaisser (default)
    $pdo->prepare("UPDATE amende SET statut='payee', date_paiement=CURRENT_DATE WHERE id_amende=?")->execute([$id]);
    jsonResp(true, [], 'Amende de ' . $a['montant'] . ' FDJ encaissée ✓');
}

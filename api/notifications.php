<?php // api/notifications.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isLogged()) jsonResp(true, ['notifications' => [], 'nb_unread' => 0]);
    $userId = getUserId();
    $idUniv = getUnivId();
    $isSA   = isSuperAdmin();
    $role   = getRole();

    $notifs = [];

    // === DB-PERSISTED NOTIFICATIONS (returns & payment requests for librarians) ===
    if (in_array($role, ['bibliothecaire','admin','superadmin'])) {
        $dbStmt = $pdo->prepare("SELECT id_notif, message, type, lu, created_at FROM notification WHERE id_user=? ORDER BY created_at DESC LIMIT 20");
        $dbStmt->execute([$userId]);
        foreach ($dbStmt->fetchAll() as $n) {
            $notifs[] = [
                'id'     => $n['id_notif'],
                'ico'    => '🔔',
                'msg'    => $n['message'],
                'type'   => $n['type'],
                'time'   => date('H:i', strtotime($n['created_at'])),
                'unread' => !$n['lu'],
                'db'     => true
            ];
        }
    }

    // === SYSTEM AUTO-GENERATED NOTIFICATIONS ===
    // Retards
    $wa = ($idUniv && !$isSA) ? " AND e.id_univ=$idUniv" : '';
    $retards = (int)$pdo->query("SELECT COUNT(*) FROM emprunt e WHERE e.statut='retard'$wa")->fetchColumn();
    if ($retards > 0) {
        $notifs[] = ['ico' => '⚠️', 'msg' => "$retards emprunt(s) en retard en attente de retour", 'type' => 'warn', 'time' => 'Système', 'unread' => true];
    }

    // Demandes inscription (admin only)
    if (in_array($role, ['admin', 'superadmin'])) {
        $wdi = ($idUniv && !$isSA) ? " AND id_univ=$idUniv" : '';
        $dem = (int)$pdo->query("SELECT COUNT(*) FROM inscription_demande WHERE statut='en_attente'$wdi")->fetchColumn();
        if ($dem > 0) {
            $notifs[] = ['ico' => '📝', 'msg' => "$dem demande(s) d'inscription à traiter", 'type' => 'info', 'time' => 'Système', 'unread' => true];
        }
    }

    // Amendes en attente paiement en ligne (pour librarian)
    if (in_array($role, ['bibliothecaire','admin','superadmin'])) {
        $wa2 = ($idUniv && !$isSA) ? " AND a.id_univ=$idUniv" : '';
        $enAttente = (int)$pdo->query("SELECT COUNT(*) FROM amende a WHERE a.statut='en_attente_paiement'$wa2")->fetchColumn();
        if ($enAttente > 0) {
            $notifs[] = ['ico' => '💳', 'msg' => "$enAttente paiement(s) en ligne à valider", 'type' => 'info', 'time' => 'Système', 'unread' => true];
        }
    }

    // Amendes impayées (pour étudiant)
    if (in_array($role, ['etudiant','enseignant']) && getMembreId()) {
        $idM = getMembreId();
        $am = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM amende WHERE id_membre=$idM AND statut='impayee'")->fetchColumn();
        if ($am > 0) {
            $notifs[] = ['ico' => '💰', 'msg' => "Amende impayée de " . number_format($am, 0) . " FDJ — Emprunts bloqués", 'type' => 'danger', 'unread' => true, 'time' => 'Rappel'];
        }
    }

    $unread = count(array_filter($notifs, fn($n) => $n['unread']));
    jsonResp(true, ['notifications' => $notifs, 'nb_unread' => $unread]);
}

// Mark all DB notifications as read
if ($method === 'POST' && ($_GET['action'] ?? '') === 'mark_read') {
    if (!isLogged()) jsonResp(false, [], 'Non connecté');
    $pdo->prepare("UPDATE notification SET lu=1 WHERE id_user=?")->execute([getUserId()]);
    jsonResp(true, [], 'Lu');
}

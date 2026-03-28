<?php // api/public.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$action=$_GET['action']??'';

if($action==='univs'){
  $stmt=$pdo->query("SELECT id_univ,code,nom,nom_court,logo_emoji,couleur FROM universite WHERE actif=1 ORDER BY id_univ");
  jsonResp(true,$stmt->fetchAll());
}

if($action==='stats'){
  $nb_livres   = (int)$pdo->query("SELECT COUNT(*) FROM livre")->fetchColumn();
  $nb_membres  = (int)$pdo->query("SELECT COUNT(*) FROM membre WHERE actif=1")->fetchColumn();
  $nb_emprunts = (int)$pdo->query("SELECT COUNT(*) FROM emprunt WHERE statut!='rendu'")->fetchColumn();
  $nb_univs    = (int)$pdo->query("SELECT COUNT(*) FROM universite WHERE actif=1")->fetchColumn();

  $univs=$pdo->query("
    SELECT u.id_univ,u.code,u.nom,u.logo_emoji,u.couleur,
      COUNT(DISTINCT l.id_livre) AS nb_livres,
      COUNT(DISTINCT m.id_membre) AS nb_membres
    FROM universite u
    LEFT JOIN livre l ON l.id_univ=u.id_univ
    LEFT JOIN membre m ON m.id_univ=u.id_univ AND m.actif=1
    WHERE u.actif=1 GROUP BY u.id_univ ORDER BY u.id_univ
  ")->fetchAll();

  jsonResp(true,compact('nb_livres','nb_membres','nb_emprunts','nb_univs','univs'));
}

jsonResp(false,[],'Action inconnue');

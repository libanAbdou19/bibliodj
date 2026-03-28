<?php // api/dashboard.php
require_once '../config.php';header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$idUniv=getUnivId();updateRetards($idUniv);
$w=$idUniv&&!isSuperAdmin()?' AND id_univ='.$idUniv:'';
$w2=$idUniv&&!isSuperAdmin()?' WHERE id_univ='.$idUniv:'';
$stats=[
  'nb_livres'   =>(int)$pdo->query("SELECT COUNT(*) FROM livre".$w2)->fetchColumn(),
  'nb_membres'  =>(int)$pdo->query("SELECT COUNT(*) FROM membre WHERE actif=1".($idUniv&&!isSuperAdmin()?' AND id_univ='.$idUniv:''))->fetchColumn(),
  'nb_actifs'   =>(int)$pdo->query("SELECT COUNT(*) FROM emprunt WHERE statut!='rendu'".$w)->fetchColumn(),
  'nb_retards'  =>(int)$pdo->query("SELECT COUNT(*) FROM emprunt WHERE statut='retard'".$w)->fetchColumn(),
  'amendes_dues'=>(float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM amende WHERE statut='impayee'".($idUniv&&!isSuperAdmin()?' AND id_univ='.$idUniv:''))->fetchColumn(),
  'nb_demandes' =>(int)$pdo->query("SELECT COUNT(*) FROM inscription_demande WHERE statut='en_attente'".($idUniv&&!isSuperAdmin()?' AND id_univ='.$idUniv:''))->fetchColumn(),
];
$wj=$idUniv&&!isSuperAdmin()?" AND e.id_univ=$idUniv":'';
$stats['emprunts_recents']=$pdo->query("SELECT e.*,CONCAT(m.prenom,' ',m.nom) AS membre_nom,l.titre AS livre_titre FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre JOIN livre l ON l.id_livre=e.id_livre WHERE 1=1$wj ORDER BY e.id_emprunt DESC LIMIT 7")->fetchAll();
jsonResp(true,$stats);

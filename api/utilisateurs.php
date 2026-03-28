<?php // api/utilisateurs.php
require_once '../config.php';header('Content-Type: application/json; charset=utf-8');
requireLogin('admin','superadmin');
$pdo=getDB();$method=$_SERVER['REQUEST_METHOD'];$idUniv=getUnivId();

if($method==='GET'){
  $sql="SELECT u.id_user,u.username,u.password_clair,u.role,u.actif,u.derniere_connexion,u.id_univ,u.id_membre,CONCAT(m.prenom,' ',m.nom) AS membre_nom,univ.nom AS univ_nom FROM utilisateur u LEFT JOIN membre m ON m.id_membre=u.id_membre LEFT JOIN universite univ ON univ.id_univ=u.id_univ WHERE 1=1";
  $params=[];
  if($idUniv&&!isSuperAdmin()){$sql.=" AND u.id_univ=:u";$params[':u']=$idUniv;}
  $sql.=" ORDER BY u.role,u.username";
  $stmt=$pdo->prepare($sql);$stmt->execute($params);jsonResp(true,$stmt->fetchAll());
}

// Réinitialiser mot de passe
if($method==='PUT'){
  $d=json_decode(file_get_contents('php://input'),true);
  $id=(int)($d['id_user']??0);
  $newpwd=trim($d['password']??'password');
  if(!$newpwd)jsonResp(false,[],'Mot de passe requis');
  if($idUniv && !isSuperAdmin()){
      $chk=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE id_user=? AND id_univ=?");
      $chk->execute([$id, $idUniv]);
      if(!$chk->fetchColumn())jsonResp(false,[],'Accès refusé');
  }
  $pdo->prepare("UPDATE utilisateur SET password=?,password_clair=? WHERE id_user=?")->execute([password_hash($newpwd,PASSWORD_DEFAULT),$newpwd,$id]);
  jsonResp(true,[],"Mot de passe mis à jour : $newpwd");
}

// Créer utilisateur
if($method==='POST'){
  $d=json_decode(file_get_contents('php://input'),true);
  if(empty($d['username'])||empty($d['role']))jsonResp(false,[],'Username et rôle requis');
  $pwd=trim($d['password']??'password');
  $uid=(int)($d['id_univ']??$idUniv);
  $chk=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE username=?");$chk->execute([$d['username']]);
  if($chk->fetchColumn())jsonResp(false,[],'Username déjà utilisé');
  $pdo->prepare("INSERT INTO utilisateur(id_univ,username,password,password_clair,role) VALUES(?,?,?,?,?)")
      ->execute([$uid,$d['username'],password_hash($pwd,PASSWORD_DEFAULT),$pwd,$d['role']]);
  jsonResp(true,['id_user'=>$pdo->lastInsertId()],"Utilisateur créé. Mot de passe: $pwd");
}

// Désactiver/supprimer
if($method==='DELETE'){
  requireLogin('admin','superadmin');
  $id=(int)($_GET['id']??0);
  if($idUniv && !isSuperAdmin()){
      $chk=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE id_user=? AND id_univ=?");
      $chk->execute([$id, $idUniv]);
      if(!$chk->fetchColumn())jsonResp(false,[],'Accès refusé');
  }
  $pdo->prepare("UPDATE utilisateur SET actif=0 WHERE id_user=?")->execute([$id]);
  jsonResp(true,[],'Compte désactivé');
}

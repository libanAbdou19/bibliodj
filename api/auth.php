<?php // api/auth.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

if($_SERVER['REQUEST_METHOD']==='POST'){
  $d=json_decode(file_get_contents('php://input'),true);
  $username=trim($d['username']??'');
  $password=$d['password']??'';
  if(!$username||!$password)jsonResp(false,[],'Champs requis');

  $pdo=getDB();
  $stmt=$pdo->prepare("SELECT u.*,univ.nom AS univ_nom,univ.code AS univ_code FROM utilisateur u LEFT JOIN universite univ ON univ.id_univ=u.id_univ WHERE u.username=? AND u.actif=1");
  $stmt->execute([$username]);$user=$stmt->fetch();

  if(!$user||!password_verify($password,$user['password']))jsonResp(false,[],'Identifiants incorrects');

  $_SESSION['user_id']    = $user['id_user'];
  $_SESSION['username']   = $user['username'];
  $_SESSION['role']       = $user['role'];
  $_SESSION['id_univ']    = $user['id_univ'];
  $_SESSION['id_membre']  = $user['id_membre'];
  $_SESSION['univ_nom']   = $user['univ_nom']??'Toutes universités';
  $_SESSION['univ_code']  = $user['univ_code']??'ALL';

  if($user['id_membre']){
    $m=$pdo->prepare("SELECT * FROM membre WHERE id_membre=?");$m->execute([$user['id_membre']]);$m=$m->fetch();
    $_SESSION['nom_complet']  = ($m['prenom']??'').' '.($m['nom']??'');
    $_SESSION['numero_carte'] = $m['numero_carte']??'';
    $_SESSION['photo']        = $m['photo'] ?? $user['photo'] ?? null;
  }else{
    $_SESSION['nom_complet'] = ucfirst($user['role']);
    $_SESSION['photo']       = $user['photo'] ?? null;
  }

  // Mettre à jour dernière connexion
  $pdo->prepare("UPDATE utilisateur SET derniere_connexion=NOW() WHERE id_user=?")->execute([$user['id_user']]);

  jsonResp(true,['role'=>$user['role'],'username'=>$user['username']],'Connexion réussie');
}

if($_SERVER['REQUEST_METHOD']==='GET'&&($_GET['action']??'')==='logout'){
  session_destroy();
  header('Location: '.BASE_URL.'login.php');exit;
}

<?php // api/livres.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$method=$_SERVER['REQUEST_METHOD'];$idUniv=getUnivId();

if($method==='GET'){
  if(($_GET['action']??'')==='search_isbn'){
    $isbn=trim($_GET['isbn']??'');
    $sql="SELECT * FROM livre WHERE REPLACE(isbn,'-','')=REPLACE(?,'-','')";
    $params=[$isbn];
    if($idUniv&&!isSuperAdmin()){
        $sql.=" AND id_univ=?";$params[]=$idUniv;
    }
    $stmt=$pdo->prepare($sql);
    $stmt->execute($params);$l=$stmt->fetch();
    jsonResp((bool)$l,$l?:[],$l?'':'Livre non trouvé');
  }
  $sql="SELECT * FROM livre WHERE 1=1";$params=[];
  if($idUniv&&!isSuperAdmin()){$sql.=" AND id_univ=:u";$params[':u']=$idUniv;}
  if(!empty($_GET['q'])){$sql.=" AND (isbn LIKE :q OR titre LIKE :q OR auteur LIKE :q)";$params[':q']='%'.$_GET['q'].'%';}
  if(!empty($_GET['categorie'])){$sql.=" AND categorie=:c";$params[':c']=$_GET['categorie'];}
  $stmt=$pdo->prepare($sql." ORDER BY titre");$stmt->execute($params);
  jsonResp(true,$stmt->fetchAll());
}
if($method==='POST'){
  requireLogin('admin','bibliothecaire','superadmin','enseignant');
  $d=json_decode(file_get_contents('php://input'),true);
  if(empty($d['isbn'])||empty($d['titre'])||empty($d['auteur']))jsonResp(false,[],'ISBN, titre, auteur requis');
  $uid=(int)($d['id_univ']??$idUniv);
  $ex=max(1,(int)($d['nb_exemplaires']??1));
  $pdo->prepare("INSERT INTO livre(id_univ,isbn,titre,auteur,editeur,annee_pub,categorie,description,nb_exemplaires,nb_disponibles) VALUES(?,?,?,?,?,?,?,?,?,?)")
      ->execute([$uid,trim($d['isbn']),trim($d['titre']),trim($d['auteur']),$d['editeur']??null,$d['annee_pub']??null,$d['categorie']??null,$d['description']??null,$ex,$ex]);
  jsonResp(true,['id_livre'=>$pdo->lastInsertId()],'Livre ajouté');
}
if($method==='DELETE'){
  requireLogin('admin','superadmin');
  $id=(int)($_GET['id']??0);
  if($idUniv && !isSuperAdmin()){
      $chkU=$pdo->prepare("SELECT COUNT(*) FROM livre WHERE id_livre=? AND id_univ=?");
      $chkU->execute([$id, $idUniv]);
      if(!$chkU->fetchColumn())jsonResp(false,[],'Accès refusé');
  }
  $chk=$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_livre=? AND statut!='rendu'");$chk->execute([$id]);
  if($chk->fetchColumn())jsonResp(false,[],'Exemplaires en cours d\'emprunt');
  $pdo->prepare("DELETE FROM livre WHERE id_livre=?")->execute([$id]);
  jsonResp(true,[],'Livre supprimé');
}

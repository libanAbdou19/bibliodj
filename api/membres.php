<?php // api/membres.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$method=$_SERVER['REQUEST_METHOD'];
$idUniv=getUnivId();

if($method==='GET'){
  $sql="SELECT m.*,COUNT(DISTINCT e.id_emprunt) AS nb_actifs,COALESCE(SUM(CASE WHEN a.statut='impayee' THEN a.montant END),0) AS amendes_dues FROM membre m LEFT JOIN emprunt e ON e.id_membre=m.id_membre AND e.statut!='rendu' LEFT JOIN amende a ON a.id_membre=m.id_membre WHERE m.actif=1";
  $params=[];
  if($idUniv&&!isSuperAdmin()){$sql.=" AND m.id_univ=:u";$params[':u']=$idUniv;}
  if(!empty($_GET['q'])){$sql.=" AND (m.nom LIKE :q OR m.prenom LIKE :q OR m.email LIKE :q OR m.numero_carte LIKE :q)";$params[':q']='%'.$_GET['q'].'%';}
  if(!empty($_GET['type'])){$sql.=" AND m.type_membre=:t";$params[':t']=$_GET['type'];}
  $sql.=" GROUP BY m.id_membre ORDER BY m.nom,m.prenom";
  $stmt=$pdo->prepare($sql);$stmt->execute($params);
  jsonResp(true,$stmt->fetchAll());
}
if($method==='POST'){
  requireLogin('admin','bibliothecaire','superadmin');
  $d=json_decode(file_get_contents('php://input'),true);
  if(empty($d['nom'])||empty($d['prenom']))jsonResp(false,[],'Nom et prénom requis');
  $uid=(int)($d['id_univ']??$idUniv);
  $type=$d['type_membre']??'etudiant';
  $carte=$d['numero_carte']?:genCarte($uid,$type);
  $chk=$pdo->prepare("SELECT id_membre FROM membre WHERE numero_carte=?");$chk->execute([$carte]);
  if($chk->fetch())jsonResp(false,[],'Numéro de carte déjà utilisé');
  $pdo->beginTransaction();
  try{
    $pdo->prepare("INSERT INTO membre(id_univ,numero_carte,nom,prenom,email,telephone,type_membre,filiere,niveau,date_inscription) VALUES(?,?,?,?,?,?,?,?,?,CURDATE())")
        ->execute([$uid,$carte,trim($d['nom']),trim($d['prenom']),$d['email']??null,$d['telephone']??null,$type,$d['filiere']??null,$d['niveau']??null]);
    $idM=$pdo->lastInsertId();
    if(!empty($d['create_user'])){
      $uname=strtolower(preg_replace('/[^a-z0-9.]/','',($d['prenom']??'').'.'.($d['nom']??'')));
      $chku=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE username=?");$chku->execute([$uname]);
      if($chku->fetchColumn())$uname.=rand(10,99);
      $pwd=trim($d['password']??'password');
      $pdo->prepare("INSERT INTO utilisateur(id_univ,username,password,password_clair,role,id_membre) VALUES(?,?,?,?,?,?)")
          ->execute([$uid,$uname,password_hash($pwd,PASSWORD_DEFAULT),$pwd,$type==='enseignant'?'enseignant':'etudiant',$idM]);
    }
    $pdo->commit();
    jsonResp(true,['id_membre'=>$idM,'numero_carte'=>$carte,'username'=>$uname??null],'Membre ajouté avec succès');
  }catch(Exception $e){$pdo->rollBack();jsonResp(false,[],'Erreur: '.$e->getMessage());}
}
if($method==='DELETE'){
  requireLogin('admin','superadmin');
  $id=(int)($_GET['id']??0);
  if($idUniv && !isSuperAdmin()){
      $chkU=$pdo->prepare("SELECT COUNT(*) FROM membre WHERE id_membre=? AND id_univ=?");
      $chkU->execute([$id, $idUniv]);
      if(!$chkU->fetchColumn())jsonResp(false,[],'Accès refusé');
  }
  $chk=$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_membre=? AND statut!='rendu'");$chk->execute([$id]);
  if($chk->fetchColumn())jsonResp(false,[],'Membre avec emprunts actifs — impossible de supprimer');
  $pdo->prepare("DELETE FROM membre WHERE id_membre=?")->execute([$id]);
  jsonResp(true,[],'Membre supprimé');
}

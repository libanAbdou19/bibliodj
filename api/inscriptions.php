<?php // api/inscriptions.php
require_once '../config.php';header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$method=$_SERVER['REQUEST_METHOD'];

if($method==='POST'){
  $d=json_decode(file_get_contents('php://input'),true);
  if(empty($d['nom'])||empty($d['prenom'])||empty($d['email'])||empty($d['id_univ']))jsonResp(false,[],'Champs requis manquants');
  $chk=$pdo->prepare("SELECT COUNT(*) FROM inscription_demande WHERE email=? AND id_univ=? AND statut='en_attente'");
  $chk->execute([$d['email'],$d['id_univ']]);
  if($chk->fetchColumn())jsonResp(false,[],'Une demande est déjà en cours pour cet email');
  $pdo->beginTransaction();
  try {
    $type = $d['type_membre'] ?? 'etudiant';
    $role = $type === 'enseignant' ? 'enseignant' : 'etudiant';

    // 1. Ajouter la demande et la marquer approuvée
    $pdo->prepare("INSERT INTO inscription_demande(id_univ,nom,prenom,email,telephone,type_membre,filiere,niveau,message,statut) VALUES(?,?,?,?,?,?,?,?,?,'approuvee')")
        ->execute([$d['id_univ'],$d['nom'],$d['prenom'],$d['email'],$d['telephone']??null,$type,$d['filiere']??null,$d['niveau']??null,$d['message']??null]);
    
    // 2. Créer le membre
    $carte = genCarte($d['id_univ'], $type);
    $pdo->prepare("INSERT INTO membre(id_univ,numero_carte,nom,prenom,email,telephone,type_membre,filiere,niveau) VALUES(?,?,?,?,?,?,?,?,?)")
        ->execute([$d['id_univ'],$carte,$d['nom'],$d['prenom'],$d['email'],$d['telephone']??null,$type,$d['filiere']??null,$d['niveau']??null]);
    $idM=$pdo->lastInsertId();

    // 3. Créer l'utilisateur
    $uname=strtolower(preg_replace('/[^a-z0-9.]/','',($d['prenom']).'.'.($d['nom'])));
    $chku=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE username=?");$chku->execute([$uname]);
    if($chku->fetchColumn()) $uname.=rand(10,99);
    $pwd='password';

    $pdo->prepare("INSERT INTO utilisateur(id_univ,username,password,password_clair,role,id_membre) VALUES(?,?,?,?,?,?)")
        ->execute([$d['id_univ'],$uname,password_hash($pwd,PASSWORD_DEFAULT),$pwd,$role,$idM]);

    $pdo->commit();
    jsonResp(true,['username'=>$uname,'carte'=>$carte,'password'=>$pwd],'Demande validée automatiquement !');
  } catch(Exception $e) {
    $pdo->rollBack();
    jsonResp(false,[],'Erreur: '.$e->getMessage());
  }
}

if($method==='PUT'){
  requireLogin('admin','superadmin');
  $d=json_decode(file_get_contents('php://input'),true);
  $id=(int)($d['id_demande']??0);$action=$d['action']??'';
  $dem=$pdo->prepare("SELECT * FROM inscription_demande WHERE id_demande=?");$dem->execute([$id]);$dem=$dem->fetch();
  if(!$dem)jsonResp(false,[],'Demande non trouvée');
  if($action==='rejeter'){$pdo->prepare("UPDATE inscription_demande SET statut='rejetee' WHERE id_demande=?")->execute([$id]);jsonResp(true,[],'Demande rejetée');}
  if($action==='approuver'){
    $pdo->beginTransaction();
    try{
      $carte=genCarte($dem['id_univ'],$dem['type_membre']);
      $pdo->prepare("INSERT INTO membre(id_univ,numero_carte,nom,prenom,email,telephone,type_membre,filiere,niveau) VALUES(?,?,?,?,?,?,?,?,?)")
          ->execute([$dem['id_univ'],$carte,$dem['nom'],$dem['prenom'],$dem['email'],$dem['telephone'],$dem['type_membre'],$dem['filiere'],$dem['niveau']]);
      $idM=$pdo->lastInsertId();
      $uname=strtolower(preg_replace('/[^a-z0-9.]/','',($dem['prenom']).'.'.($dem['nom'])));
      $chku=$pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE username=?");$chku->execute([$uname]);
      if($chku->fetchColumn())$uname.=rand(10,99);
      $pwd='password';
      $pdo->prepare("INSERT INTO utilisateur(id_univ,username,password,password_clair,role,id_membre) VALUES(?,?,?,?,?,?)")
          ->execute([$dem['id_univ'],$uname,password_hash($pwd,PASSWORD_DEFAULT),$pwd,$dem['type_membre']==='enseignant'?'enseignant':'etudiant',$idM]);
      $pdo->prepare("UPDATE inscription_demande SET statut='approuvee' WHERE id_demande=?")->execute([$id]);
      $pdo->commit();
      jsonResp(true,['username'=>$uname,'carte'=>$carte,'password'=>$pwd],"✅ Approuvé ! Login: $uname | Mot de passe: $pwd");
    }catch(Exception $e){$pdo->rollBack();jsonResp(false,[],'Erreur: '.$e->getMessage());}
  }
}

if($method==='GET'){
  requireLogin('admin','superadmin');
  $idUniv=getUnivId();
  $sql="SELECT * FROM inscription_demande WHERE 1=1";$params=[];
  if($idUniv&&!isSuperAdmin()){$sql.=" AND id_univ=:u";$params[':u']=$idUniv;}
  if(!empty($_GET['statut'])){$sql.=" AND statut=:s";$params[':s']=$_GET['statut'];}
  $sql.=" ORDER BY FIELD(statut,'en_attente','approuvee','rejetee'),date_demande DESC";
  $stmt=$pdo->prepare($sql);$stmt->execute($params);jsonResp(true,$stmt->fetchAll());
}

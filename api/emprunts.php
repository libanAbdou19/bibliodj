<?php // api/emprunts.php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
$pdo=getDB();$method=$_SERVER['REQUEST_METHOD'];$idUniv=getUnivId();
updateRetards($idUniv);

// Helper: notify all librarians/admins of a university
function notifyBiblios(PDO $pdo, int $idUniv, string $msg, string $type = 'info'): void {
    $stmt = $pdo->prepare("SELECT id_user FROM utilisateur WHERE role IN('bibliothecaire','admin') AND id_univ=? AND actif=1");
    $stmt->execute([$idUniv]);
    $ins = $pdo->prepare("INSERT INTO notification(id_user,message,type) VALUES(?,?,?)");
    foreach ($stmt->fetchAll() as $u) {
        $ins->execute([$u['id_user'], $msg, $type]);
    }
}

if($method==='GET'){
  $sql="SELECT e.*,CONCAT(m.prenom,' ',m.nom) AS membre_nom,m.numero_carte,l.titre AS livre_titre,l.isbn,DATEDIFF(CURRENT_DATE,e.date_retour_prevue) AS jours_retard,u.code AS univ_code FROM emprunt e JOIN membre m ON m.id_membre=e.id_membre JOIN livre l ON l.id_livre=e.id_livre JOIN universite u ON u.id_univ=e.id_univ WHERE 1=1";
  $params=[];
  if($idUniv&&!isSuperAdmin()){$sql.=" AND e.id_univ=:u";$params[':u']=$idUniv;}
  if(!empty($_GET['statut'])){$sql.=" AND e.statut=:s";$params[':s']=$_GET['statut'];}
  if(!empty($_GET['id_membre'])){$sql.=" AND e.id_membre=:m";$params[':m']=$_GET['id_membre'];}
  if(!empty($_GET['q'])){$sql.=" AND (m.nom LIKE :q OR m.prenom LIKE :q OR l.titre LIKE :q OR l.isbn LIKE :q)";$params[':q']='%'.$_GET['q'].'%';}
  $sql.=" ORDER BY e.date_emprunt DESC";
  $stmt=$pdo->prepare($sql);$stmt->execute($params);
  jsonResp(true,$stmt->fetchAll());
}
if($method==='POST'){
  requireLogin('admin','bibliothecaire','superadmin','etudiant','enseignant');
  $d=json_decode(file_get_contents('php://input'),true);
  if(empty($d['id_membre'])||empty($d['id_livre']))jsonResp(false,[],'Membre et livre requis');
  $idM=(int)$d['id_membre'];$idL=(int)$d['id_livre'];
  // Vérifier amende impayée
  $chkA=$pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM amende WHERE id_membre=? AND statut='impayee'");
  $chkA->execute([$idM]);
  if($chkA->fetchColumn()>0)jsonResp(false,[],'Emprunt impossible : vous avez une amende impayée. Veuillez d\'abord régler votre amende à la bibliothèque.');
  
  // Pour les étudiants/enseignants : pas d'emprunt simultané autorisé
  $roleActuel = getRole();
  if(in_array($roleActuel, ['etudiant','enseignant'])){
    $chkE=$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_membre=? AND statut IN('actif','retard','en_attente')");
    $chkE->execute([$idM]);
    if($chkE->fetchColumn()>0)jsonResp(false,[],'Emprunt impossible : vous avez déjà un emprunt en cours. Retournez votre livre avant d\'en emprunter un nouveau.');
  } else {
    // Pour admin/bibliothecaire : vérifier la limite max
    $chkE=$pdo->prepare("SELECT COUNT(*) FROM emprunt WHERE id_membre=? AND statut IN('actif','retard','en_attente')");
    $chkE->execute([$idM]);
    if($chkE->fetchColumn()>=MAX_EMPRUNTS)jsonResp(false,[],'Quota maximum d\'emprunts atteint (MAX: '.MAX_EMPRUNTS.')');
  }
  // Vérifier dispo
  $chkL=$pdo->prepare("SELECT nb_disponibles,id_univ FROM livre WHERE id_livre=?");$chkL->execute([$idL]);$l=$chkL->fetch();
  if(!$l||$l['nb_disponibles']<=0)jsonResp(false,[],'Aucun exemplaire disponible');
  $de=$d['date_emprunt']??date('Y-m-d');
  $dr=$d['date_retour_prevue']??date('Y-m-d',strtotime($de.' +'.DUREE_STD.' days'));
  
  $role = getRole();
  $isDirect = true; // Auto-validation / Agent Bibliothécaire Actif
  $statut = 'actif'; // Toujours actif
  $idBiblio = in_array($role, ['admin','bibliothecaire','superadmin']) ? getUserId() : null;

  $pdo->beginTransaction();
  try{
    $pdo->prepare("INSERT INTO emprunt(id_univ,id_membre,id_livre,id_bibliothecaire,date_emprunt,date_retour_prevue,statut) VALUES(?,?,?,?,?,?,?)")
        ->execute([$l['id_univ'],$idM,$idL,$idBiblio,$de,$dr,$statut]);
    $idE=$pdo->lastInsertId();
    
    // Si validation directe, on décrémente les dispos
    if($isDirect){
      $pdo->prepare("UPDATE livre SET nb_disponibles=nb_disponibles-1 WHERE id_livre=?")->execute([$idL]);
      $msg = 'Emprunt validé automatiquement ! Vous pouvez récupérer votre livre.';
    }
    
    $pdo->commit();jsonResp(true,['id_emprunt'=>$idE],$msg);
  }catch(Exception $e){$pdo->rollBack();jsonResp(false,[],'Erreur: '.$e->getMessage());}
}
if($method==='PUT'){
  requireLogin('admin','bibliothecaire','superadmin','etudiant','enseignant');
  $d=json_decode(file_get_contents('php://input'),true);
  $id=(int)($d['id_emprunt']??0);
  $action=$d['action']??'retour'; // 'retour' (default) or 'valider'
  
  $chk=$pdo->prepare("SELECT * FROM emprunt WHERE id_emprunt=?");$chk->execute([$id]);$emp=$chk->fetch();
  if(!$emp)jsonResp(false,[],'Emprunt non trouvé');
  
  // Pour les étudiants/enseignants, ils ne peuvent retourner que leurs propres emprunts
  $roleActuel = getRole();
  if(in_array($roleActuel, ['etudiant','enseignant'])){
    $membreActuel = getMembreId();
    if($emp['id_membre'] != $membreActuel) jsonResp(false,[],'Accès refusé : vous ne pouvez retourner que vos propres emprunts');
    // Les étudiants ne peuvent que faire des retours, pas des validations
    $action = 'retour';
  }

  if($action==='valider'){
    if($emp['statut']!=='en_attente')jsonResp(false,[],'Cet emprunt n\'est pas en attente de validation');
    
    $pdo->beginTransaction();
    try {
      // Passer de en_attente à actif
      $now = date('Y-m-d');
      $dr = date('Y-m-d', strtotime($now.' +'.DUREE_STD.' days'));
      $pdo->prepare("UPDATE emprunt SET statut='actif', id_bibliothecaire=?, date_emprunt=?, date_retour_prevue=? WHERE id_emprunt=?")
          ->execute([getUserId(), $now, $dr, $id]);
      
      // Décrémenter le stock (car il n'avait pas été décrémenté lors de la demande de réservation)
      $pdo->prepare("UPDATE livre SET nb_disponibles=nb_disponibles-1 WHERE id_livre=? AND nb_disponibles > 0")
          ->execute([$emp['id_livre']]);
          
      $pdo->commit();
      jsonResp(true,[],'Réservation validée avec succès !');
    } catch(Exception $e){$pdo->rollBack();jsonResp(false,[],'Erreur: '.$e->getMessage());}
  } else {
    // Action retour par défaut
    if($emp['statut']==='rendu')jsonResp(false,[],'Déjà clôturé');
    if($emp['statut']==='en_attente')jsonResp(false,[],'Impossible de retourner une réservation non validée');
    
    $dr=$d['date_retour_reelle']??date('Y-m-d');
    $jours=max(0,(int)((strtotime($dr)-strtotime($emp['date_retour_prevue']))/86400));
    $pdo->beginTransaction();
    try{
      $pdo->prepare("UPDATE emprunt SET statut='rendu',date_retour_reelle=? WHERE id_emprunt=?")->execute([$dr,$id]);
      $pdo->prepare("UPDATE livre SET nb_disponibles=nb_disponibles+1 WHERE id_livre=?")->execute([$emp['id_livre']]);
      if($jours>0){
        $chkAmende=$pdo->prepare("SELECT COUNT(*) FROM amende WHERE id_emprunt=?");$chkAmende->execute([$id]);
        if(!$chkAmende->fetchColumn())
          $pdo->prepare("INSERT INTO amende(id_univ,id_emprunt,id_membre,jours_retard,montant,date_creation) VALUES(?,?,?,?,?,?)") 
              ->execute([$emp['id_univ'],$id,$emp['id_membre'],$jours,$jours*TARIF_JOUR,date('Y-m-d')]);
      }
      
      // Récupérer le nom du membre pour la notification
      $memInfo = $pdo->prepare("SELECT CONCAT(prenom,' ',nom) AS nom_complet FROM membre WHERE id_membre=?");
      $memInfo->execute([$emp['id_membre']]);
      $memNom = $memInfo->fetchColumn() ?: 'Membre #'.$emp['id_membre'];
      
      // Récupérer le titre du livre
      $livreInfo = $pdo->prepare("SELECT titre FROM livre WHERE id_livre=?");
      $livreInfo->execute([$emp['id_livre']]);
      $livreTitre = $livreInfo->fetchColumn() ?: 'Livre #'.$emp['id_livre'];
      
      // Notifier les bibliothécaires
      $notifMsg = $jours > 0
        ? "↩️ Retour du livre \"$livreTitre\" par $memNom — {$jours} jour(s) de retard, amende de ".($jours*TARIF_JOUR)." FDJ générée"
        : "↩️ Retour du livre \"$livreTitre\" par $memNom — Rendu à temps ✓";
      notifyBiblios($pdo, (int)$emp['id_univ'], $notifMsg, $jours > 0 ? 'warn' : 'success');
      
      $pdo->commit();
      jsonResp(true,['jours'=>$jours,'amende'=>$jours*TARIF_JOUR],$jours>0?"↩ Retour enregistré — Amende de ".($jours*TARIF_JOUR)." FDJ":"↩ Retour enregistré — Aucun retard ✓");
    }catch(Exception $e){$pdo->rollBack();jsonResp(false,[],'Erreur: '.$e->getMessage());}
  }
}

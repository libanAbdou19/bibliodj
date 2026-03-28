<?php
$page=$page??'';$nom=getNom();$univ=getUniv();$isSA=isSuperAdmin();$pdo2=getDB();$photo=getPhoto();
$nb_dem=0;
if(getUnivId()||$isSA){
  $q2=$isSA?"SELECT COUNT(*) FROM inscription_demande WHERE statut='en_attente'":"SELECT COUNT(*) FROM inscription_demande WHERE statut='en_attente' AND id_univ=?";
  $s2=$pdo2->prepare($q2);$isSA?$s2->execute():$s2->execute([getUnivId()]);$nb_dem=(int)$s2->fetchColumn();
}
$wret=(!$isSA&&getUnivId())?' AND id_univ='.getUnivId():'';
$nb_ret=(int)$pdo2->query("SELECT COUNT(*) FROM emprunt WHERE statut='retard'$wret")->fetchColumn();
?>
<style>:root{--page-bg: url('../img/bg_admin_1773004051694.png');}</style>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo" style="font-size: 28px; background: linear-gradient(135deg, var(--dj-blue), var(--dj-green)); border-radius: 12px; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 16px rgba(10,132,255,0.4);">📚</div>
    <div><div class="sb-name">Bibliothèque Nationale de Djibouti</div><div class="sb-sub">Djibouti</div></div>
  </div>
  <div class="sb-role">
    <div class="sb-role-dot"></div>
    <div class="sb-role-txt"><?=$isSA?'🔑 Super Admin':'🛡️ Administrateur'?></div>
  </div>
  <?php if($univ):?><div class="sb-univ"><span><?=h($univ['logo_emoji'])?></span><span><?=h($univ['nom_court']??$univ['code'])?></span></div>
  <?php elseif($isSA):?><div class="sb-univ"><span>🌐</span><span>Toutes universités</span></div><?php endif;?>
  <nav class="sb-nav">
    <div class="sb-section">Tableau de bord</div>
    <a href="index.php" class="sb-link <?=$page==='dashboard'?'active':''?>"><span class="sb-ico">🏠</span><span>Dashboard</span></a>
    <div class="sb-section">Gestion</div>
    <a href="membres.php"      class="sb-link <?=$page==='membres'?'active':''?>"><span class="sb-ico">👥</span><span>Membres</span></a>
    <a href="livres.php"       class="sb-link <?=$page==='livres'?'active':''?>"><span class="sb-ico">📖</span><span>Catalogue livres</span></a>
    <a href="emprunts.php"     class="sb-link <?=$page==='emprunts'?'active':''?>"><span class="sb-ico">🔄</span><span>Emprunts</span></a>
    <a href="amendes.php"      class="sb-link <?=$page==='amendes'?'active':''?>"><span class="sb-ico">💰</span><span>Amendes</span></a>
    <a href="inscriptions.php" class="sb-link <?=$page==='inscriptions'?'active':''?>">
      <span class="sb-ico">📝</span><span>Inscriptions</span>
      <?php if($nb_dem>0):?><span class="sb-badge"><?=$nb_dem?></span><?php endif;?>
    </a>
    <a href="utilisateurs.php" class="sb-link <?=$page==='utilisateurs'?'active':''?>"><span class="sb-ico">🔐</span><span>Utilisateurs</span></a>
    <div class="sb-section">Rapports</div>
    <a href="rapports.php"    class="sb-link <?=$page==='rapports'?'active':''?>"><span class="sb-ico">📊</span><span>Rapports & Stats</span></a>
    <?php if($isSA):?><a href="universites.php" class="sb-link <?=$page==='universites'?'active':''?>"><span class="sb-ico">🏛️</span><span>Universités</span></a><?php endif;?>
    <?php if($nb_ret>0):?>
    <div class="sb-section">⚠️ Alertes</div>
    <a href="emprunts.php" class="sb-link" style="background:rgba(198,40,40,.18);color:#ff9090">
      <span class="sb-ico">⚠️</span><span><?=$nb_ret?> retard(s)</span>
    </a>
    <?php endif;?>
  </nav>
  <div class="sb-user">
    <?php if($photo): ?>
      <div class="sb-av" style="background-image:url(<?=h($photo)?>);background-size:cover;background-position:center;color:transparent;overflow:hidden"></div>
    <?php else: ?>
      <div class="sb-av"><?=strtoupper(mb_substr($nom,0,1))?></div>
    <?php endif; ?>
    <div><div class="sb-uname"><?=h($nom)?></div><div class="sb-urole"><?=$isSA?'Super Admin':'Admin'?></div></div>
    <a href="../api/auth.php?action=logout" class="sb-logout" title="Déconnexion">🚪</a>
  </div>
</aside>

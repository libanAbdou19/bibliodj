<?php // includes/sidebar_etudiant.php
$page=$page??'';$nom=getNom();$role=getRole();$univ=getUniv();$photo=getPhoto();
$ico=$role==='enseignant'?'👨‍🏫':'🎓';
?>
<style>:root{--page-bg: url('../img/bg_etudiant_1773003952270.png');}</style>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">📚</div>
    <div><div class="sb-name">Bibliothèque Nationale de Djibouti</div><div class="sb-sub">Djibouti</div></div>
  </div>
  <div class="sb-role">
    <div class="sb-role-dot" style="background:var(--dj-gold)"></div>
    <div class="sb-role-txt"><?= $ico ?> <?= ucfirst($role) ?></div>
  </div>
  <?php if($univ): ?>
  <div class="sb-univ"><span><?= h($univ['logo_emoji']) ?></span><span><?= h($univ['nom_court']??$univ['code']) ?></span></div>
  <?php endif; ?>
  <nav class="sb-nav">
    <div class="sb-section">Mon espace</div>
    <a href="index.php"    class="sb-link <?= $page==='dashboard'?'active':'' ?>"><span class="sb-ico">🏠</span><span>Mon tableau de bord</span></a>
    <a href="catalogue.php"class="sb-link <?= $page==='catalogue'?'active':'' ?>"><span class="sb-ico">📖</span><span>Catalogue des livres</span></a>
    <?php if($role==='enseignant'): ?>
    <a href="ajouter_livre.php" class="sb-link <?= $page==='ajouter_livre'?'active':'' ?>"><span class="sb-ico">➕</span><span>Ajouter un livre</span></a>
    <?php endif; ?>
    <a href="emprunts.php" class="sb-link <?= $page==='emprunts'?'active':'' ?>"><span class="sb-ico">🔄</span><span>Mes emprunts</span></a>
    <a href="amendes.php"  class="sb-link <?= $page==='amendes'?'active':'' ?>"><span class="sb-ico">💰</span><span>Mes amendes</span></a>
    <a href="profil.php"   class="sb-link <?= $page==='profil'?'active':'' ?>"><span class="sb-ico">👤</span><span>Mon profil</span></a>
  </nav>
  <div class="sb-user">
    <?php if($photo): ?>
      <div class="sb-av" style="background-image:url(<?=h($photo)?>);background-size:cover;background-position:center;color:transparent;overflow:hidden"></div>
    <?php else: ?>
      <div class="sb-av av-o"><?= strtoupper(mb_substr($nom,0,1)) ?></div>
    <?php endif; ?>
    <div>
      <div class="sb-uname"><?= h($nom) ?></div>
      <div class="sb-urole"><?= h($_SESSION['numero_carte']??'') ?></div>
    </div>
    <a href="../api/auth.php?action=logout" class="sb-logout" title="Déconnexion">🚪</a>
  </div>
</aside>

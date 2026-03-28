<?php // includes/sidebar_biblio.php
$page=$page??'';$nom=getNom();$univ=getUniv();
?>
<style>:root{--page-bg: url('../img/bg_biblio_1773004093690.png');}</style>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">📚</div>
    <div><div class="sb-name">Bibliothèque Nationale de Djibouti</div><div class="sb-sub">Djibouti</div></div>
  </div>
  <div class="sb-role">
    <div class="sb-role-dot" style="background:#27ae60"></div>
    <div class="sb-role-txt">👩‍💼 Bibliothécaire</div>
  </div>
  <?php if($univ): ?>
  <div class="sb-univ"><span><?= h($univ['logo_emoji']) ?></span><span><?= h($univ['nom_court']??$univ['code']) ?></span></div>
  <?php endif; ?>
  <nav class="sb-nav">
    <div class="sb-section">Navigation</div>
    <a href="index.php"    class="sb-link <?= $page==='dashboard'?'active':'' ?>"><span class="sb-ico">🏠</span><span>Tableau de bord</span></a>
    <a href="emprunts.php" class="sb-link <?= $page==='emprunts'?'active':'' ?>"><span class="sb-ico">🔄</span><span>Emprunts</span></a>
    <a href="retours.php"  class="sb-link <?= $page==='retours'?'active':'' ?>"><span class="sb-ico">↩️</span><span>Retours</span></a>
    <a href="livres.php"   class="sb-link <?= $page==='livres'?'active':'' ?>"><span class="sb-ico">📖</span><span>Catalogue</span></a>
    <a href="membres.php"  class="sb-link <?= $page==='membres'?'active':'' ?>"><span class="sb-ico">👥</span><span>Membres</span></a>
    <a href="amendes.php"  class="sb-link <?= $page==='amendes'?'active':'' ?>"><span class="sb-ico">💰</span><span>Amendes</span></a>
    <a href="isbn.php"     class="sb-link <?= $page==='isbn'?'active':'' ?>"><span class="sb-ico">🔍</span><span>Recherche ISBN</span></a>
  </nav>
  <div class="sb-user">
    <div class="sb-av" style="background:var(--dj-green)"><?= strtoupper(mb_substr($nom,0,1)) ?></div>
    <div><div class="sb-uname"><?= h($nom) ?></div><div class="sb-urole">Bibliothécaire</div></div>
    <a href="../api/auth.php?action=logout" class="sb-logout" title="Déconnexion">🚪</a>
  </div>
</aside>

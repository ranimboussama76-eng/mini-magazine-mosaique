  <!-- ===== Pied de page ===== -->
  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="footer-about">
        <a href="index.php" class="logo">
          <span class="logo-text">Mosaïque</span>
        </a>
        <p>Le magazine qui explique la tech et le numérique simplement, pour les étudiants et les curieux.</p>
      </div>
      <div>
        <h2 class="footer-title">Rubriques</h2>
        <ul class="footer-links">
<?php foreach (categories() as $categorie): ?>
          <li><a href="categorie.php?rubrique=<?= e($categorie['slug']) ?>"><?= e($categorie['nom']) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h2 class="footer-title">Le magazine</h2>
        <ul class="footer-links">
          <li><a href="index.php">Accueil</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <p>© <?= date('Y') ?> Mosaïque. Mini projet web FIA3, ISSAT Sousse, réalisé par Ranim Boussama et Yasmine Mtawaa.</p>
    </div>
  </footer>

</body>
</html>

<?php
/* =========================================================
   Page rubrique (version PHP) : categorie.php?rubrique=ia
   ========================================================= */
require_once __DIR__ . '/includes/fonctions.php';

$slug = (string) filter_input(INPUT_GET, 'rubrique');
$requete = bd()->prepare('SELECT * FROM categories WHERE slug = ?');
$requete->execute([$slug]);
$rubrique = $requete->fetch();

if (!$rubrique) {
    // Rubrique inconnue : retour à l'accueil
    header('Location: index.php');
    exit;
}

$requete = bd()->prepare(SQL_ARTICLES . ' WHERE a.categorie_id = ? ORDER BY a.date_publication DESC, a.id DESC');
$requete->execute([$rubrique['id']]);
$articles = $requete->fetchAll();
$nombre = count($articles);

$titrePage = $rubrique['titre'] . ', Mosaïque';
$descriptionPage = $rubrique['description'];
$pageActive = 'rubrique';
$rubriqueActive = $rubrique['slug'];
require __DIR__ . '/includes/en-tete.php';
?>

  <!-- ===== Contenu principal ===== -->
  <main id="contenu">

    <!-- Présentation de la rubrique -->
    <section class="container page-intro" aria-labelledby="titre-rubrique">
      <span class="tag tag-<?= e($rubrique['slug']) ?>"><?= $nombre ?> article<?= $nombre > 1 ? 's' : '' ?></span>
      <h1 id="titre-rubrique"><?= e($rubrique['titre']) ?></h1>
      <p><?= e($rubrique['description']) ?></p>
    </section>

    <!-- Les autres rubriques -->
    <nav class="container filters" aria-label="Rubriques">
      <ul class="topic-list">
          <li><a href="index.php#articles" class="topic-all">Toutes</a></li>
<?php foreach (categories() as $categorie): ?>
<?php   $active = ($categorie['slug'] === $rubrique['slug']); ?>
          <li><a href="categorie.php?rubrique=<?= e($categorie['slug']) ?>" class="tag-<?= e($categorie['slug']) ?><?= $active ? ' is-active" aria-current="page' : '' ?>"><?= e($categorie['nom']) ?></a></li>
<?php endforeach; ?>
      </ul>
    </nav>

    <!-- Articles de la rubrique -->
    <section class="container articles" aria-labelledby="titre-liste">
      <h2 class="visually-hidden" id="titre-liste">Articles de la rubrique <?= e($rubrique['nom']) ?></h2>
<?php if ($articles): ?>
      <div class="grid">
<?php foreach ($articles as $i => $article): ?>
<?= carteArticle($article, $i >= 3) ?>

<?php endforeach; ?>
      </div>
<?php else: ?>
      <p>Aucun article dans cette rubrique pour l'instant.</p>
<?php endif; ?>
    </section>
  </main>

<?php require __DIR__ . '/includes/pied.php'; ?>

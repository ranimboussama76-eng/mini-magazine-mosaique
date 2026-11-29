<?php
/* =========================================================
   Page article (version PHP) : article.php?id=3
   ========================================================= */
require_once __DIR__ . '/includes/fonctions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$requete = bd()->prepare(SQL_ARTICLES . ' WHERE a.id = ?');
$requete->execute([$id]);
$article = $requete->fetch();

if (!$article) {
    http_response_code(404);
    $titrePage = 'Article introuvable, Mosaïque';
    $descriptionPage = "Cet article n'existe pas ou a été supprimé.";
    $pageActive = 'article';
    require __DIR__ . '/includes/en-tete.php';
    echo '
  <main id="contenu">
    <section class="container page-intro">
      <h1>Article introuvable</h1>
      <p>Cet article n\'existe pas ou a été supprimé.</p>
      <a href="index.php" class="back-link">Retour à l\'accueil</a>
    </section>
  </main>
';
    require __DIR__ . '/includes/pied.php';
    exit;
}

// Commentaires, du plus ancien au plus récent
$requete = bd()->prepare('SELECT id, nom, texte, date_creation FROM commentaires WHERE article_id = ? ORDER BY date_creation, id');
$requete->execute([$id]);
$commentaires = $requete->fetchAll();

// « À lire aussi » : d'abord la même rubrique, puis les plus récents
$requete = bd()->prepare(SQL_ARTICLES . ' WHERE a.id <> ? ORDER BY (a.categorie_id = ?) DESC, a.date_publication DESC LIMIT 3');
$requete->execute([$id, $article['categorie_id']]);
$suggestions = $requete->fetchAll();

$titrePage = $article['titre'] . ', Mosaïque';
$descriptionPage = $article['chapo'];
$pageActive = 'article';
$rubriqueActive = $article['categorie_slug'];
require __DIR__ . '/includes/en-tete.php';
?>

  <!-- ===== Contenu principal ===== -->
  <main id="contenu">
    <article>

      <!-- En-tête de l'article -->
      <header class="container article-header">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
          <ol>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="categorie.php?rubrique=<?= e($article['categorie_slug']) ?>"><?= e($article['categorie_nom']) ?></a></li>
            <li aria-current="page">Article</li>
          </ol>
        </nav>
        <a href="categorie.php?rubrique=<?= e($article['categorie_slug']) ?>" class="tag tag-<?= e($article['categorie_slug']) ?>"><?= e($article['categorie_nom']) ?></a>
        <h1><?= e($article['titre']) ?></h1>
        <p class="article-lead"><?= e($article['chapo']) ?></p>
        <div class="author">
          <span class="author-avatar" aria-hidden="true"><?= e(initiales($article['auteur'])) ?></span>
          <div>
            <p class="author-name"><?= e($article['auteur']) ?></p>
            <p class="author-date"><time datetime="<?= e($article['date_publication']) ?>"><?= e(dateFr($article['date_publication'])) ?></time>, <?= (int) $article['temps_lecture'] ?> min de lecture</p>
          </div>
        </div>
      </header>

      <!-- Image principale -->
      <figure class="container article-figure">
        <img <?= attributsImage($article['image'], '(max-width: 1200px) 100vw, 1136px') ?> alt="<?= e($article['image_alt']) ?>" width="800" height="500" fetchpriority="high">
        <figcaption><?= e($article['image_alt']) ?>.</figcaption>
      </figure>

      <!-- Texte de l'article (mise en forme : includes/fonctions.php) -->
      <div class="container article-body">
        <?= formaterContenu($article['contenu']) ?>

        <a href="index.php" class="back-link">Retour à l'accueil</a>
      </div>
    </article>

    <!-- Réactions des lecteurs : « J'aime » et commentaires enregistrés dans la base.
         js/reactions.js les envoie aux scripts PHP du dossier api/ avec fetch. -->
    <section class="container reactions" aria-labelledby="titre-reactions" data-article="<?= (int) $article['id'] ?>" data-api="api/">
      <h2 class="reactions-title" id="titre-reactions">Vos réactions</h2>
      <button type="button" class="like-btn" aria-pressed="false" data-likes="<?= (int) $article['likes'] ?>">
        <span class="like-icon" aria-hidden="true">♥</span>
        <span class="like-label">J'aime</span>
        <span class="like-count"><?= (int) $article['likes'] ?></span>
      </button>

      <h3 class="comments-title">Commentaires (<span class="comment-count"><?= count($commentaires) ?></span>)</h3>
      <p class="comment-empty"<?= $commentaires ? ' hidden' : '' ?>>Aucun commentaire pour l'instant. Donnez votre avis !</p>
      <ol class="comment-list">
<?php foreach ($commentaires as $commentaire): ?>
        <li class="comment">
          <p class="comment-meta"><strong><?= e($commentaire['nom']) ?></strong> · <time datetime="<?= e(date('c', strtotime($commentaire['date_creation']))) ?>"><?= e(dateFr($commentaire['date_creation'])) ?></time></p>
          <p class="comment-text"><?= e($commentaire['texte']) ?></p>
        </li>
<?php endforeach; ?>
      </ol>

      <form class="comment-form" method="post" action="api/commentaires.php">
        <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
        <div class="form-field">
          <label for="commentaire-nom">Votre nom</label>
          <input type="text" id="commentaire-nom" name="nom" class="input" autocomplete="name" required>
        </div>
        <div class="form-field">
          <label for="commentaire-texte">Votre commentaire</label>
          <textarea id="commentaire-texte" name="commentaire" class="input" rows="4" required></textarea>
        </div>
        <button type="submit" class="btn">Publier le commentaire</button>
      </form>
    </section>

<?php if ($suggestions): ?>
    <!-- Articles liés -->
    <section class="container related" aria-labelledby="titre-lies">
      <h2 class="section-title" id="titre-lies">À lire aussi</h2>
      <div class="grid">
<?php foreach ($suggestions as $suggestion): ?>
<?= carteArticle($suggestion) ?>

<?php endforeach; ?>
      </div>
    </section>
<?php endif; ?>
  </main>

<?php require __DIR__ . '/includes/pied.php'; ?>

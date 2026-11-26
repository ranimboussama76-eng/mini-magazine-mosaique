<?php
/* =========================================================
   Accueil (version PHP) : les articles viennent de la base
   ========================================================= */
require_once __DIR__ . '/includes/fonctions.php';

// Carrousel : les articles marqués « à la une » (3 au maximum)
$aLaUne = bd()->query(SQL_ARTICLES . ' WHERE a.a_la_une = 1 ORDER BY a.date_publication DESC LIMIT 3')->fetchAll();
// Grille : les 9 derniers articles
$derniers = bd()->query(SQL_ARTICLES . ' ORDER BY a.date_publication DESC, a.id DESC LIMIT 9')->fetchAll();

$titrePage = 'Mosaïque, le magazine tech et numérique';
$descriptionPage = "Mosaïque, mini magazine en ligne sur la tech, l'IA, les gadgets, les jeux vidéo et la cybersécurité.";
$pageActive = 'accueil';
require __DIR__ . '/includes/en-tete.php';
?>

  <!-- ===== Contenu principal ===== -->
  <main id="contenu">
    <h1 class="visually-hidden">Mosaïque, le magazine tech et numérique</h1>

<?php if ($aLaUne): ?>
    <!-- Articles à la une : carrousel d'images (js/carrousel.js).
         Sans JavaScript, les articles s'affichent l'un sous l'autre. -->
    <section class="container carousel" aria-roledescription="carrousel" aria-labelledby="titre-une">
      <h2 class="visually-hidden" id="titre-une">À la une</h2>
      <div class="carousel-viewport">
        <div class="carousel-track">
<?php foreach ($aLaUne as $i => $article): ?>
          <div class="carousel-slide hero" role="group" aria-roledescription="diapositive" aria-label="<?= $i + 1 ?> sur <?= count($aLaUne) ?>">
            <a href="article.php?id=<?= (int) $article['id'] ?>" class="hero-media">
              <img <?= attributsImage($article['image'], '(max-width: 900px) 100vw, 660px') ?> alt="<?= e($article['image_alt']) ?>" width="800" height="500"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
            </a>
            <div class="hero-text">
              <p class="hero-label">À la une</p>
              <span class="tag tag-<?= e($article['categorie_slug']) ?>"><?= e($article['categorie_nom']) ?></span>
              <h3 class="hero-title"><a href="article.php?id=<?= (int) $article['id'] ?>"><?= e($article['titre']) ?></a></h3>
              <p class="hero-lead"><?= e($article['chapo']) ?></p>
              <p class="hero-meta">Par <?= e($article['auteur']) ?>, le <?= e(dateFr($article['date_publication'])) ?>, <?= (int) $article['temps_lecture'] ?> min de lecture</p>
              <a href="article.php?id=<?= (int) $article['id'] ?>" class="btn">Lire l'article</a>
            </div>
          </div>
<?php endforeach; ?>
        </div>
      </div>
      <!-- Commandes du carrousel (cachées sans JavaScript) -->
      <div class="carousel-controls">
        <button type="button" class="carousel-btn carousel-prev" aria-label="Article précédent">←</button>
        <div class="carousel-dots"></div>
        <button type="button" class="carousel-btn carousel-next" aria-label="Article suivant">→</button>
        <p class="visually-hidden carousel-status" aria-live="polite"></p>
      </div>
    </section>
<?php endif; ?>

    <!-- Rubriques -->
    <section class="container topics" aria-labelledby="titre-rubriques">
      <h2 class="topics-title" id="titre-rubriques">Explorer par rubrique</h2>
      <ul class="topic-list">
          <li><a href="index.php#articles" class="topic-all is-active">Toutes</a></li>
<?php foreach (categories() as $categorie): ?>
          <li><a href="categorie.php?rubrique=<?= e($categorie['slug']) ?>" class="tag-<?= e($categorie['slug']) ?>"><?= e($categorie['nom']) ?></a></li>
<?php endforeach; ?>
      </ul>
    </section>

    <!-- Grille des 9 derniers articles -->
    <section class="container articles" id="articles" aria-labelledby="titre-articles">
      <h2 class="section-title" id="titre-articles" aria-live="polite">Derniers articles</h2>
      <div class="grid">
<?php foreach ($derniers as $article): ?>
<?= carteArticle($article) ?>

<?php endforeach; ?>
      </div>
    </section>

    <!-- Témoignages des lecteurs : défilement automatique (js/temoignages.js).
         Les témoignages sont lus avec fetch dans data/temoignages.json ;
         le premier est écrit ici pour s'afficher même sans JavaScript. -->
    <section class="testimonials" aria-labelledby="titre-temoignages" data-source="data/temoignages.json">
      <div class="container">
        <h2 class="section-title" id="titre-temoignages">Ce qu'en disent nos lecteurs</h2>
        <div class="testimonial-stage">
          <figure class="testimonial is-active">
            <blockquote>
              <p>« Les articles vont droit au but. J'ai enfin compris CSS Grid grâce à Mosaïque ! »</p>
            </blockquote>
            <figcaption><span class="testimonial-name">Amira K.</span>, étudiante en informatique</figcaption>
          </figure>
        </div>
        <div class="testimonial-controls">
          <div class="testimonial-dots"></div>
          <button type="button" class="testimonial-pause">Pause</button>
        </div>
      </div>
    </section>

    <!-- Newsletter : validée en JavaScript, puis enregistrée par api/newsletter.php -->
    <section class="container newsletter-section" aria-labelledby="titre-newsletter">
      <div class="newsletter">
        <div>
          <h2 id="titre-newsletter">Une lettre par semaine, pas plus</h2>
          <p>Les meilleurs articles de la semaine, directement dans votre boîte mail.</p>
        </div>
        <form class="newsletter-form" method="post" action="api/newsletter.php">
          <label for="email-newsletter" class="visually-hidden">Adresse e-mail</label>
          <input type="email" id="email-newsletter" name="email" class="input" placeholder="vous@exemple.com" required>
          <button type="submit" class="btn">S'abonner</button>
        </form>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pied.php'; ?>

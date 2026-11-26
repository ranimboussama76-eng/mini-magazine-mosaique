<?php
/* =========================================================
   En-tête commun aux pages publiques.
   Variables attendues (définies par la page avant l'include) :
   - $titrePage        titre de l'onglet
   - $descriptionPage  balise meta description
   - $pageActive       'accueil', 'rubrique', 'article' ou 'contact'
   - $rubriqueActive   slug de la rubrique à surligner (ou null)
   ========================================================= */

$rubriqueActive = $rubriqueActive ?? null;
// Sur une page article, la rubrique est surlignée mais ce n'est pas « la page courante »
$rubriqueEstLaPage = ($pageActive === 'rubrique');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titrePage) ?></title>
  <meta name="description" content="<?= e($descriptionPage) ?>">
  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,400&amp;display=swap" rel="stylesheet">
  <!-- Feuille de style du site -->
  <link rel="stylesheet" href="css/style.css">
  <!-- Script du site : module JavaScript, exécuté après la lecture du HTML -->
  <script type="module" src="js/main.js"></script>
</head>
<body>
  <a href="#contenu" class="skip-link">Aller au contenu</a>

  <!-- ===== En-tête ===== -->
  <header class="site-header">
    <!-- Bandeau du haut : date + slogan -->
    <div class="top-bar">
      <div class="container top-bar-inner">
        <p><time datetime="<?= date('Y-m-d') ?>"><?= e(dateDuJour()) ?></time></p>
        <p>Le magazine des esprits curieux</p>
      </div>
    </div>
    <div class="container header-inner">
      <a href="index.php" class="logo" aria-label="Mosaïque, retour à l'accueil">
        <span class="logo-text">Mosaïque</span>
      </a>

      <nav class="main-nav" aria-label="Navigation principale">
        <!-- Case cachée + label : menu burger sans JavaScript -->
        <input type="checkbox" id="menu-toggle" class="nav-toggle">
        <label for="menu-toggle" class="nav-burger">
          <span class="burger-lines" aria-hidden="true"></span>
          <span class="visually-hidden">Ouvrir le menu</span>
        </label>
        <ul class="nav-list">
          <li><a href="index.php" class="nav-link<?= $pageActive === 'accueil' ? ' is-active" aria-current="page' : '' ?>">Accueil</a></li>
          <!-- Menu déroulant des rubriques (lues dans la base) -->
          <li class="nav-dropdown">
            <button type="button" class="nav-link dropdown-toggle<?= $rubriqueActive ? ' is-active' : '' ?>" aria-haspopup="true">Catégories</button>
            <ul class="dropdown-menu">
<?php foreach (categories() as $categorie): ?>
<?php   $active = ($categorie['slug'] === $rubriqueActive); ?>
              <li><a href="categorie.php?rubrique=<?= e($categorie['slug']) ?>" class="dropdown-link<?= $active ? ' is-active' : '' ?>"<?= $active && $rubriqueEstLaPage ? ' aria-current="page"' : '' ?>><?= e($categorie['nom']) ?></a></li>
<?php endforeach; ?>
            </ul>
          </li>
          <li><a href="contact.php" class="nav-link<?= $pageActive === 'contact' ? ' is-active" aria-current="page' : '' ?>">Contact</a></li>
        </ul>
      </nav>
    </div>
  </header>

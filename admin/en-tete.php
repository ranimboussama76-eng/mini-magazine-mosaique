<?php
/* =========================================================
   En-tête des pages d'administration
   Variables : $titrePage, $pageAdmin ('articles', 'commentaires', 'messages')
   ========================================================= */
$pageAdmin = $pageAdmin ?? '';
$liensAdmin = [
    'articles' => ['index.php', 'Articles'],
    'commentaires' => ['commentaires.php', 'Commentaires'],
    'messages' => ['messages.php', 'Messages'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($titrePage) ?>, administration Mosaïque</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Playfair+Display:wght@700;800&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin">
  <a href="#contenu" class="skip-link">Aller au contenu</a>

  <header class="admin-header">
    <div class="admin-header-inner">
      <a href="index.php" class="logo"><span class="logo-text">Mosaïque</span> <span class="admin-badge">Admin</span></a>
<?php if (estConnecte()): ?>
      <nav aria-label="Administration">
        <ul class="admin-nav">
<?php foreach ($liensAdmin as $cle => [$lien, $libelle]): ?>
          <li><a href="<?= $lien ?>"<?= $cle === $pageAdmin ? ' class="is-active" aria-current="page"' : '' ?>><?= $libelle ?></a></li>
<?php endforeach; ?>
          <li><a href="../index.php">Voir le site</a></li>
        </ul>
      </nav>
      <form method="post" action="deconnexion.php" class="admin-logout">
        <?= champJeton() ?>
        <button type="submit" class="admin-link-btn">Se déconnecter (<?= e($_SESSION['admin_nom']) ?>)</button>
      </form>
<?php endif; ?>
    </div>
  </header>

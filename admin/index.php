<?php
/* =========================================================
   Administration : liste des articles (tableau de bord)
   ========================================================= */
require_once __DIR__ . '/securite.php';
exigerConnexion();

$articles = bd()->query('SELECT a.id, a.titre, a.auteur, a.date_publication, a.likes, a.a_la_une,
        c.nom AS rubrique, COUNT(co.id) AS nb_commentaires
    FROM articles a
    JOIN categories c ON c.id = a.categorie_id
    LEFT JOIN commentaires co ON co.article_id = a.id
    GROUP BY a.id
    ORDER BY a.date_publication DESC, a.id DESC')->fetchAll();

// Chiffres du tableau de bord
$chiffres = [
    'Articles' => count($articles),
    'Commentaires' => bd()->query('SELECT COUNT(*) FROM commentaires')->fetchColumn(),
    'Messages' => bd()->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
    'Abonnés' => bd()->query('SELECT COUNT(*) FROM abonnes')->fetchColumn(),
];

$titrePage = 'Articles';
$pageAdmin = 'articles';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main">
    <div class="admin-title-row">
      <h1>Articles</h1>
      <a href="article.php" class="btn">Nouvel article</a>
    </div>

<?php if ($message = lireMessage()): ?>
    <p class="form-success" role="status"><?= e($message) ?></p>
<?php endif; ?>

    <ul class="admin-stats">
<?php foreach ($chiffres as $libelle => $nombre): ?>
      <li><strong><?= (int) $nombre ?></strong> <?= e($libelle) ?></li>
<?php endforeach; ?>
    </ul>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <caption class="visually-hidden">Articles du magazine</caption>
        <thead>
          <tr>
            <th scope="col">Titre</th>
            <th scope="col">Rubrique</th>
            <th scope="col">Date</th>
            <th scope="col" class="num">J'aime</th>
            <th scope="col" class="num">Commentaires</th>
            <th scope="col"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($articles as $article): ?>
          <tr>
            <td>
              <a href="../article.php?id=<?= (int) $article['id'] ?>"><?= e($article['titre']) ?></a>
<?php   if ($article['a_la_une']): ?>
              <span class="admin-pill">À la une</span>
<?php   endif; ?>
              <span class="admin-sub">Par <?= e($article['auteur']) ?></span>
            </td>
            <td><?= e($article['rubrique']) ?></td>
            <td class="admin-date"><?= e(dateFr($article['date_publication'])) ?></td>
            <td class="num"><?= (int) $article['likes'] ?></td>
            <td class="num"><?= (int) $article['nb_commentaires'] ?></td>
            <td class="admin-actions">
              <a href="article.php?id=<?= (int) $article['id'] ?>">Modifier</a>
              <a href="supprimer.php?id=<?= (int) $article['id'] ?>" class="admin-danger">Supprimer</a>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

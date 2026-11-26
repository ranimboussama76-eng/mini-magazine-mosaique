<?php
/* =========================================================
   Administration : modération des commentaires
   ========================================================= */
require_once __DIR__ . '/securite.php';
exigerConnexion();

// Suppression d'un commentaire (formulaire POST avec jeton)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    bd()->prepare('DELETE FROM commentaires WHERE id = ?')->execute([$id]);
    message('Le commentaire a été supprimé.');
    header('Location: commentaires.php');
    exit;
}

$commentaires = bd()->query('SELECT co.id, co.nom, co.texte, co.date_creation, a.id AS article_id, a.titre
    FROM commentaires co JOIN articles a ON a.id = co.article_id
    ORDER BY co.date_creation DESC, co.id DESC')->fetchAll();

$titrePage = 'Commentaires';
$pageAdmin = 'commentaires';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main">
    <h1>Commentaires</h1>

<?php if ($message = lireMessage()): ?>
    <p class="form-success" role="status"><?= e($message) ?></p>
<?php endif; ?>

<?php if (!$commentaires): ?>
    <p>Aucun commentaire pour l'instant.</p>
<?php else: ?>
    <ul class="admin-list">
<?php foreach ($commentaires as $commentaire): ?>
      <li class="admin-card">
        <p class="comment-meta"><strong><?= e($commentaire['nom']) ?></strong> · <?= e(dateFr($commentaire['date_creation'])) ?> · sur <a href="../article.php?id=<?= (int) $commentaire['article_id'] ?>"><?= e($commentaire['titre']) ?></a></p>
        <p class="comment-text"><?= e($commentaire['texte']) ?></p>
        <form method="post">
          <?= champJeton() ?>
          <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
          <button type="submit" class="admin-link-btn admin-danger">Supprimer ce commentaire</button>
        </form>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

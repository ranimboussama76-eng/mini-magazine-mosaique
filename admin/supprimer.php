<?php
/* =========================================================
   Administration : supprimer un article
   GET  ?id=3  -> page de confirmation
   POST id=3   -> suppression (ses commentaires partent avec lui :
                  clé étrangère ON DELETE CASCADE)
   ========================================================= */
require_once __DIR__ . '/securite.php';
exigerConnexion();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

$requete = bd()->prepare('SELECT id, titre, image FROM articles WHERE id = ?');
$requete->execute([$id]);
$article = $requete->fetch();

if (!$article) {
    message("Cet article n'existe pas.");
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    bd()->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);

    // Une image envoyée depuis l'administration est supprimée avec l'article
    if (str_starts_with($article['image'], 'uploads/') && is_file(__DIR__ . '/../images/' . $article['image'])) {
        unlink(__DIR__ . '/../images/' . $article['image']);
    }

    message('L\'article « ' . $article['titre'] . ' » a été supprimé.');
    header('Location: index.php');
    exit;
}

$nb = bd()->prepare('SELECT COUNT(*) FROM commentaires WHERE article_id = ?');
$nb->execute([$id]);
$nbCommentaires = (int) $nb->fetchColumn();

$titrePage = 'Supprimer un article';
$pageAdmin = 'articles';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main">
    <h1>Supprimer cet article ?</h1>
    <div class="admin-card admin-confirm">
      <p><strong><?= e($article['titre']) ?></strong></p>
      <p>L'article sera supprimé définitivement<?= $nbCommentaires ? ', avec ses ' . $nbCommentaires . ' commentaire' . ($nbCommentaires > 1 ? 's' : '') : '' ?>. Cette action ne peut pas être annulée.</p>
      <form method="post" class="admin-confirm-actions">
        <?= champJeton() ?>
        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
        <button type="submit" class="btn admin-btn-danger">Supprimer définitivement</button>
        <a href="index.php">Annuler</a>
      </form>
    </div>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

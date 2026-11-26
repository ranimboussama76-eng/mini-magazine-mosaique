<?php
/* =========================================================
   Administration : messages reçus par le formulaire de contact
   ========================================================= */
require_once __DIR__ . '/securite.php';
exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    bd()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    message('Le message a été supprimé.');
    header('Location: messages.php');
    exit;
}

$messages = bd()->query('SELECT * FROM messages ORDER BY date_envoi DESC, id DESC')->fetchAll();

$titrePage = 'Messages';
$pageAdmin = 'messages';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main">
    <h1>Messages de contact</h1>

<?php if ($texte = lireMessage()): ?>
    <p class="form-success" role="status"><?= e($texte) ?></p>
<?php endif; ?>

<?php if (!$messages): ?>
    <p>Aucun message pour l'instant.</p>
<?php else: ?>
    <ul class="admin-list">
<?php foreach ($messages as $message): ?>
      <li class="admin-card">
        <p class="comment-meta">
          <strong><?= e($message['nom']) ?></strong> · <?= e($message['email']) ?> · <?= e(dateFr($message['date_envoi'])) ?>
          <span class="admin-pill"><?= e(SUJETS[$message['sujet']] ?? $message['sujet']) ?></span>
        </p>
        <p class="comment-text"><?= nl2br(e($message['message'])) ?></p>
        <form method="post">
          <?= champJeton() ?>
          <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
          <button type="submit" class="admin-link-btn admin-danger">Supprimer ce message</button>
        </form>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

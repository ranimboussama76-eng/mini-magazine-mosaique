<?php
/* =========================================================
   API « J'aime » : appelée par js/reactions.js avec fetch
   POST article_id=3&action=ajouter   (ou action=retirer)
   Réponse : {"ok": true, "likes": 23}
   ========================================================= */
require_once __DIR__ . '/../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondreJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$id = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['ajouter', 'retirer'], true)) {
    repondreJson(['ok' => false, 'message' => 'Requête invalide.'], 400);
}

try {
    // Le calcul se fait dans la requête : deux clics simultanés ne s'écrasent pas
    $sql = $action === 'ajouter'
        ? 'UPDATE articles SET likes = likes + 1 WHERE id = ?'
        : 'UPDATE articles SET likes = IF(likes > 0, likes - 1, 0) WHERE id = ?';
    bd()->prepare($sql)->execute([$id]);

    $requete = bd()->prepare('SELECT likes FROM articles WHERE id = ?');
    $requete->execute([$id]);
    $likes = $requete->fetchColumn();

    if ($likes === false) {
        repondreJson(['ok' => false, 'message' => 'Article introuvable.'], 404);
    }
    repondreJson(['ok' => true, 'likes' => (int) $likes]);
} catch (PDOException $erreur) {
    repondreJson(['ok' => false, 'message' => 'Erreur du serveur, réessayez plus tard.'], 500);
}

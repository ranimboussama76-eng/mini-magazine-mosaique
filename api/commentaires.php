<?php
/* =========================================================
   API commentaires : appelée par js/reactions.js avec fetch
   GET  ?article=3                              -> liste des commentaires
   POST article_id=3&nom=...&commentaire=...    -> ajoute un commentaire
   Sans JavaScript, le formulaire est envoyé normalement et on revient
   sur la page de l'article.
   ========================================================= */
require_once __DIR__ . '/../includes/fonctions.php';

// Commentaire au format envoyé au JavaScript
function commentaireJson(array $ligne): array
{
    return [
        'id' => (int) $ligne['id'],
        'nom' => $ligne['nom'],
        'texte' => $ligne['texte'],
        'date' => date('c', strtotime($ligne['date_creation'])),
    ];
}

try {
    /* ---------- Lecture ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = filter_input(INPUT_GET, 'article', FILTER_VALIDATE_INT);
        if (!$id) {
            repondreJson(['ok' => false, 'message' => 'Article manquant.'], 400);
        }
        $requete = bd()->prepare('SELECT * FROM commentaires WHERE article_id = ? ORDER BY date_creation, id');
        $requete->execute([$id]);
        repondreJson(['ok' => true, 'commentaires' => array_map('commentaireJson', $requete->fetchAll())]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        repondreJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
    }

    /* ---------- Ajout ---------- */
    $id = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT) ?: 0;
    $nom = trim($_POST['nom'] ?? '');
    $texte = trim($_POST['commentaire'] ?? '');

    // Validation côté serveur : on ne fait jamais confiance au navigateur
    $erreurs = array_filter([
        'nom' => verifierNom($nom),
        'commentaire' => match (true) {
            mb_strlen($texte) < 3 => 'Votre commentaire doit contenir au moins 3 caractères.',
            mb_strlen($texte) > 300 => 'Votre commentaire ne doit pas dépasser 300 caractères.',
            default => '',
        },
    ]);

    $existe = bd()->prepare('SELECT COUNT(*) FROM articles WHERE id = ?');
    $existe->execute([$id]);
    if (!$existe->fetchColumn()) {
        $erreurs['article'] = 'Article introuvable.';
    }

    if ($erreurs) {
        if (!demandeJson()) {
            header('Location: ../article.php?id=' . $id . '#titre-reactions');
            exit;
        }
        repondreJson(['ok' => false, 'erreurs' => $erreurs], 422);
    }

    $requete = bd()->prepare('INSERT INTO commentaires (article_id, nom, texte) VALUES (?, ?, ?)');
    $requete->execute([$id, $nom, $texte]);

    $requete = bd()->prepare('SELECT * FROM commentaires WHERE id = ?');
    $requete->execute([bd()->lastInsertId()]);
    $commentaire = commentaireJson($requete->fetch());

    if (!demandeJson()) {
        header('Location: ../article.php?id=' . $id . '#titre-reactions');
        exit;
    }
    repondreJson(['ok' => true, 'commentaire' => $commentaire], 201);
} catch (PDOException $erreur) {
    repondreJson(['ok' => false, 'message' => 'Erreur du serveur, réessayez plus tard.'], 500);
}

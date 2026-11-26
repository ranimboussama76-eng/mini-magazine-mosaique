<?php
/* =========================================================
   API newsletter : enregistre une adresse e-mail
   POST email
   ========================================================= */
require_once __DIR__ . '/../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondreJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$email = mb_strtolower(trim($_POST['email'] ?? ''));
$erreur = verifierEmail($email);

if ($erreur) {
    if (!demandeJson()) {
        header('Location: ../index.php');
        exit;
    }
    repondreJson(['ok' => false, 'erreurs' => ['email' => $erreur]], 422);
}

try {
    // INSERT IGNORE : une adresse déjà inscrite n'est pas ajoutée deux fois (colonne UNIQUE)
    $requete = bd()->prepare('INSERT IGNORE INTO abonnes (email) VALUES (?)');
    $requete->execute([$email]);
    $nouvelle = $requete->rowCount() === 1;
} catch (PDOException $erreur) {
    repondreJson(['ok' => false, 'message' => 'Erreur du serveur, réessayez plus tard.'], 500);
}

if (!demandeJson()) {
    header('Location: ../index.php');
    exit;
}
repondreJson(['ok' => true, 'message' => $nouvelle
    ? 'Merci ! Votre inscription à la newsletter est confirmée.'
    : 'Cette adresse est déjà inscrite à la newsletter.']);

<?php
/* =========================================================
   API contact : enregistre un message du formulaire de contact
   POST nom, email, sujet, message
   Réponse JSON pour fetch, ou retour sur contact.php sans JavaScript.
   ========================================================= */
require_once __DIR__ . '/../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondreJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$sujet = $_POST['sujet'] ?? '';
$message = trim($_POST['message'] ?? '');

// Mêmes règles que js/formulaires.js, vérifiées à nouveau côté serveur
$erreurs = array_filter([
    'nom' => verifierNom($nom),
    'email' => verifierEmail($email),
    'sujet' => isset(SUJETS[$sujet]) ? '' : 'Choisissez un sujet.',
    'message' => match (true) {
        mb_strlen($message) < 20 => 'Votre message doit contenir au moins 20 caractères.',
        mb_strlen($message) > 500 => 'Votre message ne doit pas dépasser 500 caractères.',
        default => '',
    },
]);

if ($erreurs) {
    if (!demandeJson()) {
        header('Location: ../contact.php?erreur=1');
        exit;
    }
    repondreJson(['ok' => false, 'erreurs' => $erreurs], 422);
}

try {
    $requete = bd()->prepare('INSERT INTO messages (nom, email, sujet, message) VALUES (?, ?, ?, ?)');
    $requete->execute([$nom, $email, $sujet, $message]);
} catch (PDOException $erreur) {
    repondreJson(['ok' => false, 'message' => 'Erreur du serveur, réessayez plus tard.'], 500);
}

if (!demandeJson()) {
    header('Location: ../contact.php?envoye=1');
    exit;
}
repondreJson(['ok' => true, 'message' => 'Merci ! Votre message a bien été envoyé. Nous vous répondrons sous 48 heures.']);

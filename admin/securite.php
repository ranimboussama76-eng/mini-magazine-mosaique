<?php
/* =========================================================
   Sécurité de l'administration : session, connexion, jeton CSRF
   Inclus en haut de chaque page du dossier admin/.
   ========================================================= */
require_once __DIR__ . '/../includes/fonctions.php';

// Cookie de session : inaccessible au JavaScript, envoyé seulement par ce site
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

function estConnecte(): bool
{
    return isset($_SESSION['admin_id']);
}

/* À appeler en haut de chaque page protégée */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        header('Location: connexion.php');
        exit;
    }
}

/* ---------- Jeton CSRF ----------
   Chaque formulaire de l'administration contient un jeton secret, gardé
   aussi dans la session. Un site pirate ne connaît pas ce jeton : il ne
   peut donc pas faire supprimer un article à l'insu de l'administrateur. */
function jeton(): string
{
    if (empty($_SESSION['jeton'])) {
        $_SESSION['jeton'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton'];
}

function champJeton(): string
{
    return '<input type="hidden" name="jeton" value="' . jeton() . '">';
}

function verifierJeton(): void
{
    if (!hash_equals(jeton(), $_POST['jeton'] ?? '')) {
        http_response_code(403);
        exit('Requête refusée : formulaire expiré. Rechargez la page et recommencez.');
    }
}

/* ---------- Message affiché une fois après une redirection ---------- */
function message(string $texte): void
{
    $_SESSION['message'] = $texte;
}

function lireMessage(): string
{
    $texte = $_SESSION['message'] ?? '';
    unset($_SESSION['message']);
    return $texte;
}

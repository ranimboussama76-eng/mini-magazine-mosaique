<?php
/* =========================================================
   Administration : déconnexion (formulaire POST avec jeton)
   ========================================================= */
require_once __DIR__ . '/securite.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $_SESSION = [];
    session_destroy();
}
header('Location: connexion.php');
exit;

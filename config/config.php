<?php
/* =========================================================
   Configuration de la base de données (partie PHP)
   Valeurs par défaut de XAMPP : utilisateur root, sans mot de passe.
   ========================================================= */

const BD_HOTE = 'localhost';
const BD_NOM = 'mosaique';
const BD_UTILISATEUR = 'root';
const BD_MOT_DE_PASSE = '';

/* Connexion PDO partagée par tout le site : créée une seule fois par requête */
function bd(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . BD_HOTE . ';dbname=' . BD_NOM . ';charset=utf8mb4',
            BD_UTILISATEUR,
            BD_MOT_DE_PASSE,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // une erreur SQL lève une exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // lignes sous forme de tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES => false,                // vraies requêtes préparées
            ]
        );
    }
    return $pdo;
}

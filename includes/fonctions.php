<?php
/* =========================================================
   Fonctions communes à toutes les pages PHP
   ========================================================= */

require_once __DIR__ . '/../config/config.php';

/* Échappe un texte avant de l'afficher dans le HTML (protection XSS) */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/* ---------- Dates en français ---------- */
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
    'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

// "2026-10-21" -> "21 octobre 2026"
function dateFr(string $date): string
{
    $t = strtotime($date);
    return date('j', $t) . ' ' . MOIS[date('n', $t) - 1] . ' ' . date('Y', $t);
}

// Date du jour pour le bandeau : "Jeudi 26 novembre 2026"
function dateDuJour(): string
{
    return ucfirst(JOURS[date('w')]) . ' ' . dateFr(date('Y-m-d'));
}

/* ---------- Auteurs ---------- */
// "Ranim Boussama" -> "RB" (pastille de l'auteur)
function initiales(string $nom): string
{
    $lettres = '';
    foreach (preg_split('/\s+/', trim($nom)) as $mot) {
        $lettres .= mb_strtoupper(mb_substr($mot, 0, 1));
    }
    return mb_substr($lettres, 0, 2);
}

// "Ranim Boussama" -> "Ranim B." (signature des cartes)
function auteurCourt(string $nom): string
{
    $mots = preg_split('/\s+/', trim($nom));
    return count($mots) > 1 ? $mots[0] . ' ' . mb_substr($mots[1], 0, 1) . '.' : $mots[0];
}

/* ---------- Contenu des articles ----------
   Le texte est saisi dans l'administration avec une mise en forme simple :
   paragraphes séparés par une ligne vide, « ## » = intertitre, « > » = citation.
   Le texte est échappé : un rédacteur ne peut pas insérer de HTML. */
function formaterContenu(string $contenu): string
{
    $html = '';
    $blocs = preg_split('/\R\s*\R/', trim($contenu));

    foreach ($blocs as $bloc) {
        $bloc = trim($bloc);
        if (str_starts_with($bloc, '## ')) {
            $html .= '<h2>' . e(substr($bloc, 3)) . "</h2>\n";
        } elseif (str_starts_with($bloc, '> ')) {
            $html .= '<blockquote><p>' . e(substr($bloc, 2)) . "</p></blockquote>\n";
        } elseif ($bloc !== '') {
            $html .= '<p>' . nl2br(e($bloc)) . "</p>\n";
        }
    }
    return $html;
}

/* ---------- Images ----------
   Les photos d'origine existent en deux tailles (article-1.webp et
   article-1-600.webp) : on propose les deux au navigateur avec srcset. */
function attributsImage(string $image, string $tailles): string
{
    $petite = preg_replace('/\.webp$/', '-600.webp', $image);
    $attributs = 'src="images/' . e($image) . '"';

    if ($petite !== $image && is_file(__DIR__ . '/../images/' . $petite)) {
        $attributs .= ' srcset="images/' . e($petite) . ' 600w, images/' . e($image) . ' 1000w"'
            . ' sizes="' . e($tailles) . '"';
    }
    return $attributs;
}

const TAILLE_CARTE = '(max-width: 520px) 100vw, (max-width: 900px) 50vw, 380px';

/* Carte d'un article dans une grille (accueil, rubrique, « À lire aussi ») */
function carteArticle(array $article, bool $differee = true): string
{
    $chargement = $differee ? ' loading="lazy"' : '';
    return '
        <article class="card">
          <a href="article.php?id=' . (int) $article['id'] . '" class="card-link">
            <div class="card-media">
              <img ' . attributsImage($article['image'], TAILLE_CARTE) . ' alt="' . e($article['image_alt']) . '" width="800" height="500"' . $chargement . '>
            </div>
            <div class="card-body">
              <span class="tag tag-' . e($article['categorie_slug']) . '">' . e($article['categorie_nom']) . '</span>
              <h3 class="card-title">' . e($article['titre']) . '</h3>
              <p class="card-excerpt">' . e($article['resume']) . '</p>
              <p class="card-meta">Par ' . e(auteurCourt($article['auteur'])) . ', ' . (int) $article['temps_lecture'] . ' min de lecture</p>
            </div>
          </a>
        </article>';
}

/* ---------- Requêtes communes ---------- */
// Début de requête : un article avec le nom et le slug de sa rubrique
const SQL_ARTICLES = 'SELECT a.*, c.slug AS categorie_slug, c.nom AS categorie_nom
    FROM articles a JOIN categories c ON c.id = a.categorie_id';

function categories(): array
{
    return bd()->query('SELECT * FROM categories ORDER BY id')->fetchAll();
}

/* ---------- Réponses JSON (scripts du dossier api/) ---------- */
function repondreJson(array $donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

// Vrai si la requête vient de fetch (JavaScript), faux pour un formulaire classique
function demandeJson(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/* Sujets proposés dans le formulaire de contact */
const SUJETS = [
    'question' => 'Une question',
    'idee' => 'Proposer un article',
    'erreur' => 'Signaler une erreur',
    'autre' => 'Autre',
];

/* ---------- Validation (mêmes règles que js/formulaires.js) ---------- */
function verifierNom(string $nom): string
{
    if ($nom === '') return 'Indiquez votre nom.';
    if (mb_strlen($nom) < 3) return 'Le nom doit contenir au moins 3 caractères.';
    if (!preg_match("/^[\p{L}' -]+$/u", $nom)) return 'Le nom ne doit contenir que des lettres.';
    return '';
}

function verifierEmail(string $email): string
{
    if ($email === '') return 'Indiquez votre adresse e-mail.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Adresse e-mail invalide (exemple : nom@domaine.com).';
    return '';
}

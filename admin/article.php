<?php
/* =========================================================
   Administration : ajouter ou modifier un article
   article.php        -> nouvel article
   article.php?id=3   -> modification de l'article 3
   ========================================================= */
require_once __DIR__ . '/securite.php';
exigerConnexion();

const IMAGE_TAILLE_MAX = 2 * 1024 * 1024; // 2 Mo
const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$categories = categories();

// Valeurs du formulaire : vides pour un nouvel article
$article = [
    'titre' => '', 'categorie_id' => '', 'auteur' => '', 'date_publication' => date('Y-m-d'),
    'temps_lecture' => 5, 'chapo' => '', 'resume' => '', 'contenu' => '',
    'image' => '', 'image_alt' => '', 'a_la_une' => 0,
];

if ($id) {
    $requete = bd()->prepare('SELECT * FROM articles WHERE id = ?');
    $requete->execute([$id]);
    $article = $requete->fetch();
    if (!$article) {
        message("Cet article n'existe pas.");
        header('Location: index.php');
        exit;
    }
}

$erreurs = [];

/* Enregistre l'image envoyée dans images/uploads/ et renvoie son chemin,
   ou ajoute un message dans $erreurs. */
function enregistrerImage(array $fichier, array &$erreurs): ?string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $erreurs['image'] = "L'image n'a pas pu être envoyée. Réessayez.";
        return null;
    }
    if ($fichier['size'] > IMAGE_TAILLE_MAX) {
        $erreurs['image'] = "L'image ne doit pas dépasser 2 Mo.";
        return null;
    }
    // Le type est lu dans le contenu du fichier, pas dans son nom (un .jpg peut mentir)
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset(IMAGE_TYPES[$type])) {
        $erreurs['image'] = "Format accepté : JPEG, PNG ou WebP.";
        return null;
    }

    $dossier = __DIR__ . '/../images/uploads';
    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }
    // Nom aléatoire : évite les doublons et les noms de fichiers dangereux
    $nom = bin2hex(random_bytes(8)) . '.' . IMAGE_TYPES[$type];
    if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
        $erreurs['image'] = "L'image n'a pas pu être enregistrée.";
        return null;
    }
    return 'uploads/' . $nom;
}

/* Supprime une image envoyée depuis l'administration (jamais les photos d'origine) */
function supprimerImage(string $image): void
{
    if (str_starts_with($image, 'uploads/') && is_file(__DIR__ . '/../images/' . $image)) {
        unlink(__DIR__ . '/../images/' . $image);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();

    $article = array_merge($article, [
        'titre' => trim($_POST['titre'] ?? ''),
        'categorie_id' => (int) ($_POST['categorie_id'] ?? 0),
        'auteur' => trim($_POST['auteur'] ?? ''),
        'date_publication' => $_POST['date_publication'] ?? '',
        'temps_lecture' => (int) ($_POST['temps_lecture'] ?? 0),
        'chapo' => trim($_POST['chapo'] ?? ''),
        'resume' => trim($_POST['resume'] ?? ''),
        'contenu' => trim($_POST['contenu'] ?? ''),
        'image_alt' => trim($_POST['image_alt'] ?? ''),
        'a_la_une' => isset($_POST['a_la_une']) ? 1 : 0,
    ]);

    /* ---------- Validation ---------- */
    $longueur = fn(string $texte, int $min, int $max) => mb_strlen($texte) >= $min && mb_strlen($texte) <= $max;
    $date = DateTime::createFromFormat('Y-m-d', $article['date_publication']);

    if (!$longueur($article['titre'], 5, 200)) $erreurs['titre'] = 'Le titre doit contenir entre 5 et 200 caractères.';
    if (!in_array($article['categorie_id'], array_column($categories, 'id'))) $erreurs['categorie_id'] = 'Choisissez une rubrique.';
    if ($message = verifierNom($article['auteur'])) $erreurs['auteur'] = $message;
    if (!$date || $date->format('Y-m-d') !== $article['date_publication']) $erreurs['date_publication'] = 'Date invalide.';
    if ($article['temps_lecture'] < 1 || $article['temps_lecture'] > 60) $erreurs['temps_lecture'] = 'Entre 1 et 60 minutes.';
    if (!$longueur($article['chapo'], 10, 400)) $erreurs['chapo'] = "L'introduction doit contenir entre 10 et 400 caractères.";
    if (!$longueur($article['resume'], 10, 300)) $erreurs['resume'] = 'Le résumé doit contenir entre 10 et 300 caractères.';
    if (mb_strlen($article['contenu']) < 50) $erreurs['contenu'] = "Le texte de l'article doit contenir au moins 50 caractères.";
    if (!$longueur($article['image_alt'], 5, 200)) $erreurs['image_alt'] = "Décrivez l'image en 5 à 200 caractères.";

    $fichier = $_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    if ($fichier['error'] === UPLOAD_ERR_NO_FILE) {
        if (!$id) $erreurs['image'] = 'Choisissez une image pour le nouvel article.';
    } elseif (!$erreurs) {
        // L'image n'est enregistrée que si le reste du formulaire est correct
        $nouvelleImage = enregistrerImage($fichier, $erreurs);
    }

    /* ---------- Enregistrement ---------- */
    if (!$erreurs) {
        $ancienneImage = $article['image'];
        if (!empty($nouvelleImage)) {
            $article['image'] = $nouvelleImage;
        }

        $valeurs = [
            $article['categorie_id'], $article['titre'], $article['chapo'], $article['resume'],
            $article['contenu'], $article['auteur'], $article['image'], $article['image_alt'],
            $article['temps_lecture'], $article['a_la_une'], $article['date_publication'],
        ];

        if ($id) {
            $requete = bd()->prepare('UPDATE articles SET categorie_id = ?, titre = ?, chapo = ?, resume = ?,
                contenu = ?, auteur = ?, image = ?, image_alt = ?, temps_lecture = ?, a_la_une = ?,
                date_publication = ? WHERE id = ?');
            $requete->execute([...$valeurs, $id]);
            if (!empty($nouvelleImage)) supprimerImage($ancienneImage);
            message('L\'article « ' . $article['titre'] . ' » a été modifié.');
        } else {
            $requete = bd()->prepare('INSERT INTO articles (categorie_id, titre, chapo, resume, contenu, auteur,
                image, image_alt, temps_lecture, a_la_une, date_publication) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $requete->execute($valeurs);
            message('L\'article « ' . $article['titre'] . ' » a été publié.');
        }
        header('Location: index.php');
        exit;
    }
}

/* Affiche un champ avec son libellé et son éventuelle erreur */
function champ(string $nom, string $libelle, string $controle, array $erreurs, string $aide = ''): void
{
    $idAide = $aide ? ' aria-describedby="' . $nom . '-aide"' : '';
    if (isset($erreurs[$nom])) {
        $controle = str_replace('class="input"', 'class="input" aria-invalid="true" aria-describedby="' . $nom . '-erreur"', $controle);
    } else {
        $controle = str_replace('class="input"', 'class="input"' . $idAide, $controle);
    }
    echo '<div class="form-field">';
    echo '<label for="' . $nom . '">' . $libelle . '</label>';
    if ($aide) echo '<p class="form-help" id="' . $nom . '-aide">' . $aide . '</p>';
    echo $controle;
    if (isset($erreurs[$nom])) echo '<p class="field-error" id="' . $nom . '-erreur">' . e($erreurs[$nom]) . '</p>';
    echo "</div>\n";
}

$titrePage = $id ? 'Modifier un article' : 'Nouvel article';
$pageAdmin = 'articles';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main">
    <p><a href="index.php" class="back-link">Retour aux articles</a></p>
    <h1><?= e($titrePage) ?></h1>

<?php if ($erreurs): ?>
    <p class="field-error" role="alert">L'article n'a pas été enregistré : corrigez les champs signalés.</p>
<?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="admin-form admin-card" novalidate>
      <?= champJeton() ?>

<?php
champ('titre', 'Titre', '<input type="text" id="titre" name="titre" class="input" value="' . e($article['titre']) . '" maxlength="200" required>', $erreurs);

$options = '<option value="">Choisissez une rubrique</option>';
foreach ($categories as $categorie) {
    $choisie = (int) $article['categorie_id'] === (int) $categorie['id'] ? ' selected' : '';
    $options .= '<option value="' . (int) $categorie['id'] . '"' . $choisie . '>' . e($categorie['nom']) . '</option>';
}
?>
      <div class="form-row">
<?php
champ('categorie_id', 'Rubrique', '<select id="categorie_id" name="categorie_id" class="input" required>' . $options . '</select>', $erreurs);
champ('auteur', 'Auteur', '<input type="text" id="auteur" name="auteur" class="input" value="' . e($article['auteur']) . '" required>', $erreurs);
?>
      </div>
      <div class="form-row">
<?php
champ('date_publication', 'Date de publication', '<input type="date" id="date_publication" name="date_publication" class="input" value="' . e($article['date_publication']) . '" required>', $erreurs);
champ('temps_lecture', 'Temps de lecture (minutes)', '<input type="number" id="temps_lecture" name="temps_lecture" class="input" value="' . (int) $article['temps_lecture'] . '" min="1" max="60" required>', $erreurs);
?>
      </div>
<?php
champ('chapo', 'Introduction', '<textarea id="chapo" name="chapo" class="input" rows="2" maxlength="400" required>' . e($article['chapo']) . '</textarea>', $erreurs, 'Affichée sous le titre de l\'article.');
champ('resume', 'Résumé', '<textarea id="resume" name="resume" class="input" rows="2" maxlength="300" required>' . e($article['resume']) . '</textarea>', $erreurs, 'Texte court affiché sur les cartes de l\'accueil.');
champ('contenu', 'Texte de l\'article', '<textarea id="contenu" name="contenu" class="input admin-textarea-long" rows="14" required>' . e($article['contenu']) . '</textarea>', $erreurs,
    'Laissez une ligne vide entre deux paragraphes. Commencez un paragraphe par <code>## </code> pour un intertitre, ou par <code>&gt; </code> pour une citation.');
?>

      <fieldset class="admin-fieldset">
        <legend>Image</legend>
<?php if ($article['image']): ?>
        <img src="../images/<?= e($article['image']) ?>" alt="" class="admin-apercu" width="240" height="150">
<?php endif; ?>
<?php
champ('image', $id ? 'Remplacer l\'image (facultatif)' : 'Image', '<input type="file" id="image" name="image" class="input" accept="image/jpeg,image/png,image/webp"' . ($id ? '' : ' required') . '>', $erreurs, 'JPEG, PNG ou WebP, 2 Mo au maximum.');
champ('image_alt', 'Description de l\'image', '<input type="text" id="image_alt" name="image_alt" class="input" value="' . e($article['image_alt']) . '" required>', $erreurs, 'Lue par les lecteurs d\'écran et affichée sous la photo.');
?>
      </fieldset>

      <label class="admin-check">
        <input type="checkbox" name="a_la_une" value="1"<?= $article['a_la_une'] ? ' checked' : '' ?>>
        Afficher dans le carrousel « À la une » de l'accueil
      </label>

      <button type="submit" class="btn"><?= $id ? 'Enregistrer les modifications' : 'Publier l\'article' ?></button>
    </form>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

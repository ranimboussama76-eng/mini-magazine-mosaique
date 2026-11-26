<?php
/* =========================================================
   Administration : connexion
   ========================================================= */
require_once __DIR__ . '/securite.php';

if (estConnecte()) {
    header('Location: index.php');
    exit;
}

$erreur = '';
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $requete = bd()->prepare('SELECT id, mot_de_passe FROM administrateurs WHERE identifiant = ?');
    $requete->execute([$identifiant]);
    $admin = $requete->fetch();

    // password_verify compare avec le hachage enregistré : le mot de passe n'est jamais stocké en clair
    if ($admin && password_verify($motDePasse, $admin['mot_de_passe'])) {
        session_regenerate_id(true); // nouvel identifiant de session après la connexion
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_nom'] = $identifiant;
        header('Location: index.php');
        exit;
    }

    sleep(1); // ralentit les essais de mots de passe en série
    $erreur = 'Identifiant ou mot de passe incorrect.';
}

$titrePage = 'Connexion';
require __DIR__ . '/en-tete.php';
?>

  <main id="contenu" class="admin-main admin-login">
    <h1>Administration</h1>
    <p class="admin-intro">Connectez-vous pour gérer les articles du magazine.</p>

    <form method="post" class="admin-form admin-card">
      <?= champJeton() ?>
<?php if ($erreur): ?>
      <p class="field-error" role="alert"><?= e($erreur) ?></p>
<?php endif; ?>
      <div class="form-field">
        <label for="identifiant">Identifiant</label>
        <input type="text" id="identifiant" name="identifiant" class="input" value="<?= e($identifiant) ?>" autocomplete="username" required>
      </div>
      <div class="form-field">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" class="input" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn">Se connecter</button>
    </form>
    <p><a href="../index.php" class="back-link">Retour au site</a></p>
  </main>

<?php require __DIR__ . '/pied.php'; ?>

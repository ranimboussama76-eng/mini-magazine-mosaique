<?php
/* =========================================================
   Page contact (version PHP)
   Le formulaire est validé en JavaScript puis envoyé avec fetch à
   api/contact.php. Sans JavaScript, il est envoyé normalement et
   api/contact.php revient ici avec ?envoye=1 ou ?erreur=1.
   ========================================================= */
require_once __DIR__ . '/includes/fonctions.php';

$titrePage = 'Contact, Mosaïque';
$descriptionPage = "Écrire à l'équipe de Mosaïque : une question, une idée d'article ou une remarque.";
$pageActive = 'contact';
require __DIR__ . '/includes/en-tete.php';
?>

  <!-- ===== Contenu principal ===== -->
  <main id="contenu">

    <section class="container page-intro" aria-labelledby="titre-contact">
      <h1 id="titre-contact">Nous contacter</h1>
      <p>Une question, une idée d'article ou une remarque sur le magazine ? Écrivez-nous, nous répondons sous 48 heures.</p>
    </section>

    <div class="container contact-layout">

      <!-- Informations de contact -->
      <aside class="contact-info" aria-labelledby="titre-infos">
        <h2 id="titre-infos">L'équipe</h2>
        <p>Mosaïque est réalisé par deux étudiantes de l'ISSAT Sousse.</p>
        <dl>
          <dt>E-mail</dt>
          <dd><a href="mailto:ranim.boussama76@gmail.com">ranim.boussama76@gmail.com</a></dd>
          <dd><a href="mailto:yasmine.mtawaa@gmail.com">yasmine.mtawaa@gmail.com</a></dd>
          <dt>Adresse</dt>
          <dd>ISSAT Sousse, Cité Taffala, Ibn Khaldoun, 4003 Sousse</dd>
          <dt>Rédaction</dt>
          <dd>Ranim Boussama et Yasmine Mtawaa</dd>
        </dl>
      </aside>

      <!-- Formulaire : validation js/formulaires.js, enregistrement api/contact.php -->
      <form class="contact-form" method="post" action="api/contact.php">
<?php if (isset($_GET['envoye'])): ?>
        <p class="form-success" role="status">Merci ! Votre message a bien été envoyé. Nous vous répondrons sous 48 heures.</p>
<?php elseif (isset($_GET['erreur'])): ?>
        <p class="field-error" role="alert">Le message n'a pas pu être envoyé : vérifiez que tous les champs sont bien remplis.</p>
<?php endif; ?>
        <div class="form-row">
          <div class="form-field">
            <label for="nom">Nom complet</label>
            <input type="text" id="nom" name="nom" class="input" autocomplete="name" required>
          </div>
          <div class="form-field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" class="input" autocomplete="email" required>
          </div>
        </div>

        <div class="form-field">
          <label for="sujet">Sujet</label>
          <select id="sujet" name="sujet" class="input" required>
            <option value="">Choisissez un sujet</option>
<?php foreach (SUJETS as $valeur => $libelle): ?>
            <option value="<?= e($valeur) ?>"><?= e($libelle) ?></option>
<?php endforeach; ?>
          </select>
        </div>

        <div class="form-field">
          <label for="message">Message</label>
          <textarea id="message" name="message" class="input" rows="6" required></textarea>
        </div>

        <p class="form-note">Tous les champs sont obligatoires.</p>
        <button type="submit" class="btn">Envoyer le message</button>
      </form>
    </div>
  </main>

<?php require __DIR__ . '/includes/pied.php'; ?>

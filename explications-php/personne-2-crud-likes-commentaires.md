# PHP, Personne 2 : CRUD des articles, likes et commentaires dans la base

**Your role in one sentence:** you explain how the site **writes** to the database: the admin **adds, edits and deletes** articles (CRUD), and the readers' **likes and comments** are sent by JavaScript to PHP and **saved in MySQL**.

| # | Part | Files | What the professor asked |
|---|---|---|---|
| 0 | What CRUD means (intro, 1 min) | — | CRUD |
| 1 | Admin dashboard: list of articles (**R**ead) | `admin/index.php` | Interface d'administration |
| 2 | Add and edit an article (**C**reate, **U**pdate) | `admin/article.php` | Gestion complète : ajout, modification |
| 3 | Delete an article (**D**elete) + comment moderation | `admin/supprimer.php`, `admin/commentaires.php` | Gestion complète : suppression |
| 4 | Likes saved in the database (JS ↔ PHP) | `api/likes.php` + `js/reactions.js` | « Enregistrement d'un like par un appel JavaScript » |
| 5 | Comments saved in the database (JS ↔ PHP) | `api/commentaires.php` + `js/reactions.js` + `js/formulaires.js` | Enregistrement des commentaires dans la base |

It continues your JavaScript part: in week 2, likes and comments were saved in **localStorage** (only in your browser). Now they are saved in the **database**, so **everyone** sees them.

> ⚠️ **Demo:** use **XAMPP** (Apache + MySQL), not Live Server. Import `database/mosaique.sql` in phpMyAdmin, then open `http://localhost/mosaique/`. Admin: `http://localhost/mosaique/admin/` (login in `README.md`). Your partner explains the login and the security (session, CSRF token); you just **use** them.

---

## 0. What is CRUD? (intro, like you're five 📒)

CRUD = the **4 things you can do with data**, like with a **notebook**:

| Letter | Action | In a notebook | SQL | In our site |
|---|---|---|---|---|
| **C** | Create | write a new page | `INSERT` | "Nouvel article" |
| **R** | Read | read the pages | `SELECT` | the article list, the public pages |
| **U** | Update | correct a page | `UPDATE` | "Modifier" |
| **D** | Delete | tear out a page | `DELETE` | "Supprimer" |

🇫🇷 *« CRUD veut dire Create, Read, Update, Delete : créer, lire, modifier et supprimer. Dans notre administration, on peut ajouter un article avec `INSERT`, afficher la liste avec `SELECT`, le modifier avec `UPDATE` et le supprimer avec `DELETE`. »*

### The 3 words of PHP you'll see everywhere
| Code | Meaning |
|---|---|
| `$_SERVER['REQUEST_METHOD'] === 'POST'` | "was a form **submitted**?" (GET = just opening the page, POST = sending a form) |
| `$_POST['titre']` | the value typed in the field `name="titre"` |
| `$_GET['id']` / `filter_input(INPUT_GET, 'id', ...)` | the value in the address: `article.php?id=3` |
| `bd()->prepare('... ?')` + `->execute([...])` | a **prepared statement**: the values go in the `?` separately, so no SQL injection |
| `header('Location: index.php'); exit;` | **redirect** to another page and stop |

---

# 1️⃣ The admin dashboard: list of articles (Read)

**File:** `admin/index.php` (83 lines)

```php
require_once __DIR__ . '/securite.php';   // the toolbox of the admin (session, token...)
exigerConnexion();                         // not logged in → back to the login page

// Lines 8–14: all the articles, with their category and their number of comments
$articles = bd()->query('SELECT a.id, a.titre, a.auteur, a.date_publication, a.likes, a.a_la_une,
        c.nom AS rubrique, COUNT(co.id) AS nb_commentaires
    FROM articles a
    JOIN categories c ON c.id = a.categorie_id
    LEFT JOIN commentaires co ON co.article_id = a.id
    GROUP BY a.id
    ORDER BY a.date_publication DESC, a.id DESC')->fetchAll();

// Lines 17–22: the numbers at the top of the dashboard
$chiffres = [
    'Articles' => count($articles),
    'Commentaires' => bd()->query('SELECT COUNT(*) FROM commentaires')->fetchColumn(),
    'Messages' => bd()->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
    'Abonnés' => bd()->query('SELECT COUNT(*) FROM abonnes')->fetchColumn(),
];
```
### The SQL, like you're five
- **`JOIN categories`**: for each article, also get its **category name** (two tables glued together).
- **`LEFT JOIN commentaires`** + **`COUNT(co.id)`** + **`GROUP BY a.id`**: for each article, **count** its comments. `LEFT` keeps the articles with **0** comments (a normal `JOIN` would hide them).
- **`fetchColumn()`**: get just **one value** (the number).
- `$chiffres` is an **associative array** (like a JS object): `'Articles' => 10`.

Then a loop writes one table row per article (lines 59–77), with 2 links:
```php
<a href="article.php?id=<?= (int) $article['id'] ?>">Modifier</a>
<a href="supprimer.php?id=<?= (int) $article['id'] ?>" class="admin-danger">Supprimer</a>
```
And the button **"Nouvel article"** (line 32) goes to `article.php` **without** an id.

---

# 2️⃣ Add and edit an article (Create + Update) ⭐

**File:** `admin/article.php` (226 lines). **The same file** does both:
- `article.php` (no id) → **new** article → `INSERT`
- `article.php?id=3` → **edit** article 3 → `UPDATE`

### Step 1: prepare the form values (lines 13–32)
```php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;   // the id in the address, or 0

// Valeurs du formulaire : vides pour un nouvel article
$article = [
    'titre' => '', 'categorie_id' => '', 'auteur' => '', 'date_publication' => date('Y-m-d'),
    'temps_lecture' => 5, 'chapo' => '', 'resume' => '', 'contenu' => '',
    'image' => '', 'image_alt' => '', 'a_la_une' => 0,
];

if ($id) {                                                // editing → load the article from the database
    $requete = bd()->prepare('SELECT * FROM articles WHERE id = ?');
    $requete->execute([$id]);
    $article = $requete->fetch();
    if (!$article) {                                      // doesn't exist → back to the list
        message("Cet article n'existe pas.");
        header('Location: index.php');
        exit;
    }
}
```
**Like you're five:** new article = an **empty form**; editing = the form is **already filled** with the article from the database.

### Step 2: when the form is sent (lines 76–90)
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();                                     // 🔒 the CSRF token (see Personne 1)

    $article = array_merge($article, [                   // replace the values with what was typed
        'titre' => trim($_POST['titre'] ?? ''),
        'categorie_id' => (int) ($_POST['categorie_id'] ?? 0),
        'auteur' => trim($_POST['auteur'] ?? ''),
        ...
        'a_la_une' => isset($_POST['a_la_une']) ? 1 : 0, // checkbox: sent only if checked
    ]);
```
- `?? ''` = "if this field wasn't sent, use an empty text" (avoids errors).
- `(int)` = force a number.

### Step 3: server-side validation (lines 92–104)
```php
    $longueur = fn(string $texte, int $min, int $max) => mb_strlen($texte) >= $min && mb_strlen($texte) <= $max;

    if (!$longueur($article['titre'], 5, 200)) $erreurs['titre'] = 'Le titre doit contenir entre 5 et 200 caractères.';
    if (!in_array($article['categorie_id'], array_column($categories, 'id'))) $erreurs['categorie_id'] = 'Choisissez une rubrique.';
    if ($message = verifierNom($article['auteur'])) $erreurs['auteur'] = $message;
    if ($article['temps_lecture'] < 1 || $article['temps_lecture'] > 60) $erreurs['temps_lecture'] = 'Entre 1 et 60 minutes.';
    ...
```
Each problem goes into the `$erreurs` array, under the field's name. If `$erreurs` is empty → everything is OK.
- `fn(...) => ...` = a **short function** (arrow function, like in JS).
- `verifierNom()` = the **same rule** as the JS validation (`includes/fonctions.php`).

### Step 4: the image upload (lines 38–66, used at 106–112) 🖼️
```php
function enregistrerImage(array $fichier, array &$erreurs): ?string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) { ... return null; }      // upload failed
    if ($fichier['size'] > IMAGE_TAILLE_MAX) { ... return null; }      // more than 2 MB
    // Le type est lu dans le contenu du fichier, pas dans son nom (un .jpg peut mentir)
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset(IMAGE_TYPES[$type])) { ... return null; }               // not JPEG/PNG/WebP

    ...
    // Nom aléatoire : évite les doublons et les noms de fichiers dangereux
    $nom = bin2hex(random_bytes(8)) . '.' . IMAGE_TYPES[$type];
    move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom);   // move it to images/uploads/
    return 'uploads/' . $nom;                                          // this path is saved in the database
}
```
- **`$_FILES['image']`**: the uploaded file. The form needs `enctype="multipart/form-data"` (line 175) to send files.
- 🔒 **Security:** we check the **real content** of the file (`finfo`), not its name. Someone could rename `virus.php` to `photo.jpg`. And we give it a **random name**, so nobody can choose the file name.
- The **image** goes in a **folder**; the **database** only stores its **path** (`uploads/e470c6a9.webp`).

### Step 5: save in the database (lines 115–142) ⭐
```php
    if (!$erreurs) {
        ...
        $valeurs = [
            $article['categorie_id'], $article['titre'], $article['chapo'], $article['resume'],
            $article['contenu'], $article['auteur'], $article['image'], $article['image_alt'],
            $article['temps_lecture'], $article['a_la_une'], $article['date_publication'],
        ];

        if ($id) {
            // ✏️ UPDATE (modification)
            $requete = bd()->prepare('UPDATE articles SET categorie_id = ?, titre = ?, chapo = ?, resume = ?,
                contenu = ?, auteur = ?, image = ?, image_alt = ?, temps_lecture = ?, a_la_une = ?,
                date_publication = ? WHERE id = ?');
            $requete->execute([...$valeurs, $id]);            // the 11 values + the id for WHERE
            if (!empty($nouvelleImage)) supprimerImage($ancienneImage);   // delete the old uploaded image
            message('L\'article « ' . $article['titre'] . ' » a été modifié.');
        } else {
            // ➕ INSERT (ajout)
            $requete = bd()->prepare('INSERT INTO articles (categorie_id, titre, chapo, resume, contenu, auteur,
                image, image_alt, temps_lecture, a_la_une, date_publication) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $requete->execute($valeurs);
            message('L\'article « ' . $article['titre'] . ' » a été publié.');
        }
        header('Location: index.php');                        // back to the list
        exit;
    }
```
- **11 `?`** = 11 values, **in the same order** as `$valeurs`.
- `[...$valeurs, $id]` = the spread operator (like `...` in JS): the 11 values, then the id.
- **`message()`** saves a text in the session; the list page shows it **once** in a green box ("L'article ... a été publié").
- **Post/Redirect/Get:** after saving, we **redirect**. If the admin presses F5, the form is **not sent twice**.

### Step 6: the form (lines 146–223)
The `champ()` function (lines 146–160) writes **one field** with its label, its help text and its **error in red** (`aria-invalid`, `field-error`: the **same CSS classes** as the JS validation). Each value is put back with `e()`, so after an error the admin **doesn't lose** what they typed.

🇫🇷 **À dire (partie 2)** :
> « Le même fichier `admin/article.php` sert à ajouter et à modifier un article. Sans identifiant dans l'adresse, le formulaire est vide ; avec `?id=3`, on charge l'article depuis la base. À l'envoi, on vérifie le jeton de sécurité, puis on valide chaque champ côté serveur. L'image est vérifiée par son contenu réel, pas par son nom, et enregistrée avec un nom aléatoire. Si tout est correct, on fait un `UPDATE` pour une modification ou un `INSERT` pour un ajout, avec une requête préparée, puis on redirige vers la liste avec un message de confirmation. »

---

# 3️⃣ Delete an article (Delete) + comment moderation

## `admin/supprimer.php` (61 lines): 2 steps
```
GET  supprimer.php?id=3   → a CONFIRMATION page: "Supprimer cet article ?"
POST id=3 + jeton          → the article is really deleted
```
**Why 2 steps?** A simple link could delete by mistake (or a bad site could trigger it). Deleting needs a **click on a button in a form**, with the **token**.

```php
// Lines 24–36: the real deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();                                                   // 🔒 no token → 403
    bd()->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]); // 🗑️ DELETE

    // Une image envoyée depuis l'administration est supprimée avec l'article
    if (str_starts_with($article['image'], 'uploads/') && is_file(__DIR__ . '/../images/' . $article['image'])) {
        unlink(__DIR__ . '/../images/' . $article['image']);           // delete the file too
    }

    message('L\'article « ' . $article['titre'] . ' » a été supprimé.');
    header('Location: index.php');
    exit;
}
```
- **The comments?** We don't delete them by hand: the database does it with **`ON DELETE CASCADE`** (in `database/mosaique.sql`). The confirmation page warns: "avec ses 2 commentaires" (lines 38–40 count them).
- `unlink()` = delete a file. Only images in `uploads/`, never the original photos.

## `admin/commentaires.php` (53 lines): moderation
Same idea: the admin sees **all** comments (`SELECT ... JOIN articles`, lines 18–20) and can **delete** one (lines 9–16):
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    bd()->prepare('DELETE FROM commentaires WHERE id = ?')->execute([$id]);
    message('Le commentaire a été supprimé.');
    header('Location: commentaires.php');
    exit;
}
```
(`admin/messages.php` is the same for the contact messages.)

🇫🇷 **À dire (partie 3)** :
> « La suppression se fait en deux temps : d'abord une page de confirmation, puis un formulaire en POST avec le jeton de sécurité. On exécute un `DELETE` avec une requête préparée ; les commentaires de l'article sont supprimés automatiquement grâce à la clé étrangère `ON DELETE CASCADE`, et l'image envoyée est effacée du dossier. L'administrateur peut aussi modérer les commentaires de la même façon. »

---

# 4️⃣ Likes saved in the database (JS ↔ PHP) ❤️

**This is the professor's second example: "enregistrement d'un like par un appel JavaScript".**

## The flow
```
1. Click on ♥ J'aime ──▶ reactions.js
2. fetch("api/likes.php", POST article_id=3 & action=ajouter) ─────▶ api/likes.php (PHP)
                                                                          │ UPDATE articles SET likes = likes + 1
3. ◀──────────── JSON: {"ok": true, "likes": 49} ──────────────────────────┘
4. reactions.js writes 49 on the button
```
**Like you're five:** the JS sends a **little note** 📨 to PHP: "+1 for article 3". PHP writes it in the notebook (database) and sends back a note: "OK, now it's 49". The page **doesn't reload**.

## The HTML (written by PHP): `article.php` lines 89–95
```php
<section class="container reactions" ... data-article="<?= (int) $article['id'] ?>" data-api="api/">
  <button type="button" class="like-btn" aria-pressed="false" data-likes="<?= (int) $article['likes'] ?>">
    ...
    <span class="like-count"><?= (int) $article['likes'] ?></span>   <!-- the REAL number from the database -->
  </button>
```
- `data-api="api/"` tells the JS: "this is the **PHP version**, send things to the `api/` folder".

## The JavaScript side: `js/reactions.js`
```js
// Lines 75–79: which version?
if (section.dataset.api) {
  initialiserVersionServeur(section);   // PHP page → database
} else {
  initialiserVersionLocale(section);    // old HTML pages → localStorage (your week 2 code)
}
```
```js
// Lines 106–133: click on J'aime
bouton.addEventListener("click", async function () {
  const aime = aimes.includes(idArticle);     // did THIS visitor already like it?
  bouton.disabled = true;                     // block double clicks while waiting

  try {
    const reponse = await fetch(api + "likes.php", {      // 📨 send to PHP
      method: "POST",
      body: new URLSearchParams({ article_id: idArticle, action: aime ? "retirer" : "ajouter" })
    });
    const donnees = await reponse.json();                 // 📩 read PHP's JSON answer
    if (!donnees.ok) throw new Error(donnees.message);

    // Le nombre affiché est celui de la base, renvoyé par le PHP
    compteur.textContent = donnees.likes;
    ... remember in localStorage that this visitor liked it (mosaique-aimes) ...
  } catch (erreur) {
    statut.textContent = "Votre « J'aime » n'a pas pu être enregistré. Réessayez.";
  } finally {
    bouton.disabled = false;
  }
});
```
- `method: "POST"` = we **send** data (not just read).
- `new URLSearchParams({...})` = makes `article_id=3&action=ajouter`, like a form.
- **localStorage is still used**, but only to remember **which articles this visitor liked** (key `mosaique-aimes`), so the ♥ stays red. The **number** comes from the database.

## The PHP side: `api/likes.php` (37 lines)
```php
// Lines 9–11: only POST is accepted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondreJson(['ok' => false, 'message' => 'Méthode non autorisée.'], 405);
}

// Lines 13–18: read and check what JS sent
$id = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
if (!$id || !in_array($action, ['ajouter', 'retirer'], true)) {
    repondreJson(['ok' => false, 'message' => 'Requête invalide.'], 400);
}

try {
    // Le calcul se fait dans la requête : deux clics simultanés ne s'écrasent pas
    $sql = $action === 'ajouter'
        ? 'UPDATE articles SET likes = likes + 1 WHERE id = ?'
        : 'UPDATE articles SET likes = IF(likes > 0, likes - 1, 0) WHERE id = ?';
    bd()->prepare($sql)->execute([$id]);

    $requete = bd()->prepare('SELECT likes FROM articles WHERE id = ?');   // read the new total
    $requete->execute([$id]);
    $likes = $requete->fetchColumn();
    ...
    repondreJson(['ok' => true, 'likes' => (int) $likes]);                // 📩 answer in JSON
} catch (PDOException $erreur) {
    repondreJson(['ok' => false, 'message' => 'Erreur du serveur, réessayez plus tard.'], 500);
}
```
- **`likes = likes + 1`** is calculated **by MySQL**. If two people click at the same moment, both +1 are counted (if PHP read 48 and wrote 49 twice, one like would be lost).
- `IF(likes > 0, likes - 1, 0)` = never go below 0.
- **`repondreJson()`** (`includes/fonctions.php` lines 120–126): sets the HTTP code, says "this is JSON" (`Content-Type: application/json`), and `json_encode` turns the PHP array into JSON text. It's the **PHP version of `JSON.stringify`**.

### HTTP status codes (likely question!)
| Code | Meaning | When |
|---|---|---|
| **200** | OK | like saved |
| **201** | Created | comment created |
| **400** | Bad request | missing / wrong data |
| **405** | Method not allowed | GET instead of POST |
| **422** | Invalid data | validation errors |
| **500** | Server error | database problem |

🇫🇷 **À dire (partie 4)** :
> « Quand on clique sur J'aime, `reactions.js` envoie une requête `fetch` en POST à `api/likes.php`, avec l'identifiant de l'article et l'action, ajouter ou retirer. Le PHP vérifie les données, puis fait un `UPDATE` : le calcul `likes + 1` est fait par MySQL, donc deux clics en même temps ne s'écrasent pas. Il relit le total et le renvoie en JSON avec `json_encode`. Le JavaScript lit la réponse avec `reponse.json()` et affiche le nouveau nombre, sans recharger la page. `localStorage` sert seulement à se souvenir des articles que ce visiteur a aimés. »

---

# 5️⃣ Comments saved in the database (JS ↔ PHP) 💬

## The flow
```
1. Submit the comment form ──▶ formulaires.js checks the fields (your week 2 validation)
2. fetch("api/commentaires.php", POST article_id, nom, commentaire) ──▶ PHP checks AGAIN
                                                                        │ INSERT INTO commentaires
3. ◀──── JSON {"ok": true, "commentaire": {...}} (code 201) ────────────┘
4. reactions.js re-reads the list: fetch("api/commentaires.php?article=3") (GET) ──▶ SELECT
5. ◀──── JSON {"ok": true, "commentaires": [ ... ]} ─── the list is redrawn
```

## The form (written by PHP): `article.php` lines 108–119
```php
<form class="comment-form" method="post" action="api/commentaires.php">     <!-- where to send it -->
  <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>"> <!-- which article -->
  <input type="text" id="commentaire-nom" name="nom" ...>
  <textarea id="commentaire-texte" name="commentaire" ...></textarea>
  <button type="submit" class="btn">Publier le commentaire</button>
</form>
```
The existing comments are **written by PHP** when the page opens (lines 100–105, `foreach` + `e()`).

## The JavaScript side: `js/formulaires.js` (upgraded in week 3)
```js
// Line 104: is this a PHP form? (its action points to the api/ folder)
const versLeServeur = /(^|\/)api\//.test(formulaire.getAttribute("action") || "");

// Lines 87–95: send the form to PHP
async function envoyerAuServeur(formulaire) {
  const reponse = await fetch(formulaire.action, {
    method: "POST",
    body: new FormData(formulaire),                    // all the fields (+ the hidden article_id)
    headers: { Accept: "application/json" }           // "please answer in JSON"
  });
  const donnees = await reponse.json();
  return donnees;
}
```
Then in the `submit` listener (lines 123–171): **first** the JS validation (week 2), **then** `envoyerAuServeur()`. If PHP refuses a field, its **error message is shown under that field** (line 153, `reponse.erreurs`). If it's OK, `quandValide` is called (line 171).

## In `js/reactions.js`: re-read the list (lines 141–160)
```js
// Lecture des commentaires enregistrés dans la base (GET api/commentaires.php)
async function rechargerCommentaires() {
  try {
    const reponse = await fetch(api + "commentaires.php?article=" + idArticle);   // GET
    const donnees = await reponse.json();
    if (!donnees.ok) return;
    liste.replaceChildren(...donnees.commentaires.map(function (commentaire) {
      return creerCommentaire(commentaire);           // createElement + textContent (safe)
    }));
    nombre.textContent = donnees.commentaires.length;
    messageVide.hidden = donnees.commentaires.length > 0;
  } catch (erreur) {
    // La liste affichée par le PHP au chargement de la page reste en place
  }
}

const formulaire = section.querySelector(".comment-form");
initialiserCompteur(formulaire.querySelector("textarea"), 300);
initialiserFormulaire(formulaire, "Merci ! Votre commentaire est publié.", rechargerCommentaires);
//                                                                         ↑ the callback "quandValide"
```
**Same trick as week 2:** the comment form **reuses** `initialiserFormulaire` with a callback. Before, the callback saved in localStorage; now it **re-reads the list from the database**.

## The PHP side: `api/commentaires.php` (81 lines)
**One file, two jobs**, depending on the HTTP method:
```php
// Lines 24–32: GET ?article=3 → send the list
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = filter_input(INPUT_GET, 'article', FILTER_VALIDATE_INT);
    ...
    $requete = bd()->prepare('SELECT * FROM commentaires WHERE article_id = ? ORDER BY date_creation, id');
    $requete->execute([$id]);
    repondreJson(['ok' => true, 'commentaires' => array_map('commentaireJson', $requete->fetchAll())]);
}

// Lines 39–51: POST → add a comment. Read and validate AGAIN.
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
// Lines 53–57: does the article exist?
...
// Lines 59–65: errors → JSON with code 422 (or redirect if no JavaScript)
if ($erreurs) {
    if (!demandeJson()) { header('Location: ../article.php?id=' . $id . '#titre-reactions'); exit; }
    repondreJson(['ok' => false, 'erreurs' => $erreurs], 422);
}

// Lines 67–68: ➕ INSERT
$requete = bd()->prepare('INSERT INTO commentaires (article_id, nom, texte) VALUES (?, ?, ?)');
$requete->execute([$id, $nom, $texte]);

// Lines 70–78: send back the new comment (code 201 = created)
$requete = bd()->prepare('SELECT * FROM commentaires WHERE id = ?');
$requete->execute([bd()->lastInsertId()]);          // the id MySQL just gave it
...
repondreJson(['ok' => true, 'commentaire' => $commentaire], 201);
```
### Important points
- **Validation twice** (likely question!): JS checks first (fast, comfortable), **PHP checks again** (security: someone can turn off JS or send a request by hand). The rules are the **same** (`verifierNom` = same as `case "nom"` in JS).
- **`array_filter`** removes the empty messages: `$erreurs` only keeps the real errors.
- **`match (true)`** = like `switch`, but returns a value.
- **`date_creation`** is filled by MySQL (`DEFAULT CURRENT_TIMESTAMP`).
- **`lastInsertId()`** = the id of the row we just inserted.
- **Works without JavaScript too:** `demandeJson()` checks the `Accept: application/json` header. JS sends it → JSON answer. A normal form (no JS) doesn't → PHP **redirects** back to the article. The site never breaks.
- 🔒 Comments are shown with `e()` in PHP and `textContent` in JS: no XSS.

🇫🇷 **À dire (partie 5)** :
> « Le formulaire de commentaire est d'abord validé en JavaScript, puis envoyé avec `fetch` à `api/commentaires.php`. Le PHP revalide les données, parce qu'on ne fait jamais confiance au navigateur, puis fait un `INSERT` avec une requête préparée et renvoie le commentaire en JSON avec le code 201. Ensuite, le JavaScript relit la liste avec une requête GET sur le même fichier, et l'affiche avec `textContent`. Si le serveur refuse un champ, son message d'erreur s'affiche sous le champ. Sans JavaScript, le formulaire fonctionne quand même : le PHP redirige vers l'article. »

---

## ❓ Possible questions (all your parts)
- **What is CRUD?** Create, Read, Update, Delete → `INSERT`, `SELECT`, `UPDATE`, `DELETE`.
- **How does the same file add AND edit?** No `id` in the address → empty form and `INSERT`; with `?id=3` → filled form and `UPDATE`.
- **How do you protect against SQL injection?** Prepared statements: `prepare(... ?)` + `execute([...])`.
- **Why validate again in PHP when JS already does it?** JS can be turned off or bypassed; the server is the real security.
- **How is the uploaded image secured?** We check its real type with `finfo`, its size (2 MB), and give it a random name.
- **What happens to the comments when an article is deleted?** They're deleted automatically by `ON DELETE CASCADE`.
- **Why a confirmation page and a POST to delete?** To avoid deleting by mistake with a simple link, and to check the CSRF token.
- **How does JS talk to PHP for the likes?** `fetch` in POST to `api/likes.php`; PHP answers in JSON with `json_encode`; JS reads it with `reponse.json()`.
- **Why `likes = likes + 1` in SQL and not in PHP?** So two clicks at the same time are both counted.
- **What is `json_encode`?** The PHP version of `JSON.stringify`: it turns an array into JSON text.
- **What's the difference with week 2?** Before: localStorage, only in one browser. Now: in the database, everyone sees the same likes and comments.
- **Why redirect after saving (`header('Location: ...')`)?** So pressing F5 doesn't send the form twice.

## 🎬 Demo (with XAMPP)
1. Log in to `http://localhost/mosaique/admin/` → the dashboard with the numbers and the list.
2. **Create:** "Nouvel article", submit it empty → red errors. Fill it with an image → "a été publié". It appears on the home page.
3. **Update:** "Modifier" on that article, change the title → "a été modifié".
4. **Delete:** "Supprimer" → confirmation page → "Supprimer définitivement" → gone.
5. **Likes:** open an article, **F12 → Network**, click ♥ → a request to `likes.php` with the answer `{"ok":true,"likes":49}`. Refresh: still 49. Check the `likes` column in **phpMyAdmin**.
6. **Comments:** publish a comment → it appears; in **Network**, a POST to `commentaires.php` (201) then a GET. Open the article **in another browser**: the comment is there too (impossible with localStorage!). See it in phpMyAdmin → table `commentaires`.
7. Admin → **Commentaires** → delete it.

## 🔗 Conclusion
> « Notre partie montre comment le site écrit dans la base : le CRUD complet des articles dans l'administration, avec validation côté serveur et envoi d'image sécurisé, et l'enregistrement des likes et des commentaires, envoyés par JavaScript avec `fetch` et traités par des scripts PHP qui répondent en JSON. »

# PHP, Personne 1 : la base, les pages publiques, la navigation et la connexion admin

**Your role in one sentence:** you explain how the site **reads** its content from the database, how the pages are **built by PHP**, how JavaScript **loads them without reloading**, and how the administration is **protected**.

| # | Part | Files | What the professor asked |
|---|---|---|---|
| 0 | How the PHP site works (intro, 1 min) | `README.md` | — |
| 1 | The database + the PDO connection | `database/mosaique.sql`, `config/config.php` | Base de données |
| 2 | Pages built from the database | `includes/fonctions.php`, `includes/en-tete.php`, `index.php`, `article.php`, `categorie.php` | Contenu affiché depuis la base |
| 3 | Navigation without reloading (JS ↔ PHP) | `js/navigation.js` | « Navigation entre articles sans rechargement : le contenu est renvoyé par PHP » |
| 4 | Admin login and security | `admin/securite.php`, `admin/connexion.php`, `admin/deconnexion.php` | Interface d'administration (accès protégé) |

> ⚠️ **Demo:** PHP doesn't work with Live Server. Use **XAMPP**: start **Apache** and **MySQL**, put the project in `C:\xampp\htdocs\mosaique`, import `database/mosaique.sql` in **phpMyAdmin** (Importer tab), then open `http://localhost/mosaique/`. (Full steps in `README.md`.)

---

## 0. How the PHP site works (intro, like you're five 🍽️)

Think of a **restaurant**:
- the **browser** is the **customer** 🙋: it asks for a page (`article.php?id=3`);
- **PHP** is the **cook** 👩‍🍳: it runs **on the server**, goes to the fridge, prepares the plate;
- **MySQL** is the **fridge** 🧊: all the articles, comments and likes are stored there;
- the **HTML page** is the **plate** 🍝 the customer receives. The customer never sees the kitchen (the PHP code), only the result.

```
Browser ──asks──▶ article.php?id=3 (PHP) ──SQL──▶ MySQL
   ▲                     │                          │
   └──── HTML page ◀─────┴────── the article ◀──────┘
```

**Weeks 1–2 vs week 3:** before, the 10 articles were written **by hand** in 10 HTML files. Now there is **one** `article.php` that shows **any** article: the `?id=3` in the address says which one. Adding an article = adding a row in the database, not a new file.

🇫🇷 *« En semaine 3, le site devient dynamique. Le PHP s'exécute sur le serveur : il lit les articles dans la base MySQL et fabrique la page HTML envoyée au navigateur. Une seule page `article.php` affiche n'importe quel article grâce au paramètre `?id=` dans l'adresse. »*

---

# 1️⃣ The database + the PDO connection

## 1a. The tables: `database/mosaique.sql`

**Like you're five:** a database is a **set of Excel sheets** 📊. Each sheet = a **table**, each line = a **row** (one article), each column = an **information** (title, author...).

```sql
-- Lines 15–21: the categories (IA, Gadgets...)
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,     -- unique number, given automatically (1, 2, 3...)
  slug VARCHAR(20) NOT NULL UNIQUE,      -- short name used in the address (?rubrique=ia)
  nom VARCHAR(60) NOT NULL,              -- label: « Jeux vidéo »
  ...
);

-- Lines 24–39: the articles
CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id INT NOT NULL,             -- WHICH category this article belongs to
  titre VARCHAR(200) NOT NULL,
  contenu TEXT NOT NULL,                 -- the text of the article
  auteur VARCHAR(80) NOT NULL,
  image VARCHAR(150) NOT NULL,           -- the file name in images/
  a_la_une TINYINT(1) NOT NULL DEFAULT 0, -- 1 = shown in the carousel
  likes INT UNSIGNED NOT NULL DEFAULT 0, -- the number of likes
  date_publication DATE NOT NULL,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)   -- 🔗 link to the categories table
);

-- Lines 42–49: the comments
CREATE TABLE commentaires (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,               -- WHICH article this comment is about
  nom VARCHAR(80) NOT NULL,
  texte VARCHAR(300) NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- date filled automatically
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE  -- 🔗 deleted with its article
);
```
Also: `messages` (contact form), `abonnes` (newsletter, email `UNIQUE`), `administrateurs` (login + **hashed** password).

### The 6 tables and their links
```
categories 1 ───< articles 1 ───< commentaires
  (id)        (categorie_id)  (id)       (article_id)

messages      abonnes      administrateurs     (alone, no link)
```
`1 ───<` = "one category has **many** articles", "one article has **many** comments".

### Words to know
| Word | Meaning |
|---|---|
| `PRIMARY KEY` | the **unique identifier** of a row (like your student ID number) |
| `AUTO_INCREMENT` | MySQL gives the next number by itself |
| `FOREIGN KEY ... REFERENCES` | a **link** to another table: `categorie_id` must exist in `categories` |
| `ON DELETE CASCADE` | delete an article → its comments are **deleted automatically** |
| `NOT NULL` | the field is **required** |
| `UNIQUE` | no two rows with the same value (same e-mail can't subscribe twice) |
| `DEFAULT` | the value used if we don't give one |

## 1b. The connection: `config/config.php` (30 lines)
```php
// Lines 7–10: connection settings (XAMPP defaults)
const BD_HOTE = 'localhost';
const BD_NOM = 'mosaique';
const BD_UTILISATEUR = 'root';
const BD_MOT_DE_PASSE = '';

/* Connexion PDO partagée par tout le site : créée une seule fois par requête */
function bd(): PDO
{
    static $pdo = null;                         // "static": remembered between two calls

    if ($pdo === null) {                        // first call only → open the connection
        $pdo = new PDO(
            'mysql:host=' . BD_HOTE . ';dbname=' . BD_NOM . ';charset=utf8mb4',
            BD_UTILISATEUR,
            BD_MOT_DE_PASSE,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // an SQL error → an exception (we can catch it)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // rows as arrays: $article['titre']
                PDO::ATTR_EMULATE_PREPARES => false,                // real prepared statements (security)
            ]
        );
    }
    return $pdo;                                // later calls → the same connection
}
```
**Like you're five:** `bd()` is the **phone line to the fridge** ☎️. The first time, we **dial the number** (`new PDO`). After that, we reuse the **same call** instead of hanging up and redialing for every question.

- **PDO** = the PHP tool to talk to a database.
- `charset=utf8mb4` = accents (é, à) and emojis are stored correctly.
- `.` in PHP = **joins text** (like `+` for text in JS).
- `config/.htaccess` contains `Require all denied`: nobody can open the `config/` folder from the browser (the password stays secret). Same for `includes/` and `database/`.

🇫🇷 *« La base contient six tables. Les articles sont liés à leur rubrique et les commentaires à leur article par des clés étrangères ; avec `ON DELETE CASCADE`, supprimer un article supprime ses commentaires. La connexion se fait avec PDO dans `config/config.php` : la fonction `bd()` crée la connexion une seule fois, puis la réutilise. »*

---

# 2️⃣ Pages built from the database

## 2a. The shared toolbox: `includes/fonctions.php`
Every page starts with:
```php
require_once __DIR__ . '/includes/fonctions.php';   // bring in the toolbox (and the connection)
```
`require_once` = "include this file **once**". `__DIR__` = "the folder of the current file".

The most important tools:
```php
// Lines 9–12: 🔒 protection against XSS
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}
```
**`e()` is used around EVERY text that comes from the database.** `htmlspecialchars` turns `<` into `&lt;` etc., so if someone saved `<script>` in a comment, it's **shown as text**, never **run**. (Same idea as `textContent` in your JavaScript.)

```php
// Lines 111–112: the start of every "articles" query (with the category name)
const SQL_ARTICLES = 'SELECT a.*, c.slug AS categorie_slug, c.nom AS categorie_nom
    FROM articles a JOIN categories c ON c.id = a.categorie_id';
```
- `JOIN` = **combine** two tables: for each article, also get its category's name. `a` and `c` are short names (aliases).

```php
// Lines 90–107: the HTML of ONE card (used on the home page, category pages, "À lire aussi")
function carteArticle(array $article, bool $differee = true): string
{
    ...
    return '
        <article class="card">
          <a href="article.php?id=' . (int) $article['id'] . '" class="card-link">
            ...
              <h3 class="card-title">' . e($article['titre']) . '</h3>
            ...
        </article>';
}
```
Written **once**, used **everywhere** → no copy-paste. `(int)` forces a number (safety).

Other helpers: `dateFr()` (lines 20–24) turns `2026-10-21` into "21 octobre 2026"; `categories()` (lines 114–117) gets the 5 categories.

## 2b. The shared header and footer: `includes/en-tete.php` and `includes/pied.php`
In weeks 1–2, the header was **copied in 15 HTML files**. Now it's written **once**, and each page includes it:
```php
require __DIR__ . '/includes/en-tete.php';   // header (logo, menu, date)
...  the page content ...
require __DIR__ . '/includes/pied.php';      // footer
```
The **"Catégories" menu now comes from the database** (`includes/en-tete.php` lines 61–64):
```php
<?php foreach (categories() as $categorie): ?>
  <li><a href="categorie.php?rubrique=<?= e($categorie['slug']) ?>" class="dropdown-link">
      <?= e($categorie['nom']) ?></a></li>
<?php endforeach; ?>
```
- `<?php ... ?>` = PHP code inside the HTML.
- `<?= ... ?>` = short for `<?php echo ... ?>`: **write** this value in the page.
- `foreach (liste as $element)` = a **loop**: for each category, write one `<li>`.
- The date in the top bar is also made by PHP now: `<?= e(dateDuJour()) ?>`.

## 2c. The home page: `index.php`
```php
// Line 8: the 3 featured articles for the carousel
$aLaUne = bd()->query(SQL_ARTICLES . ' WHERE a.a_la_une = 1 ORDER BY a.date_publication DESC LIMIT 3')->fetchAll();
// Line 10: the 9 latest articles for the grid
$derniers = bd()->query(SQL_ARTICLES . ' ORDER BY a.date_publication DESC, a.id DESC LIMIT 9')->fetchAll();
```
| SQL | Meaning |
|---|---|
| `WHERE a.a_la_une = 1` | only the "featured" ones |
| `ORDER BY ... DESC` | newest first (`DESC` = descending) |
| `LIMIT 3` | at most 3 |
| `->fetchAll()` | get **all** the rows, as a PHP array |

Then a loop writes the HTML (lines 71–74):
```php
<?php foreach ($derniers as $article): ?>
<?= carteArticle($article) ?>
<?php endforeach; ?>
```
The **same CSS and JS** as before still work (grid, carousel, zoom), because PHP writes the **same HTML classes**.

## 2d. The article page: `article.php?id=3` ⭐
```php
// Line 7: read the ?id=3 from the address, and check it's a whole number
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

// Lines 8–10: a PREPARED STATEMENT 🔒
$requete = bd()->prepare(SQL_ARTICLES . ' WHERE a.id = ?');   // 1. the query with a "?" placeholder
$requete->execute([$id]);                                      // 2. the value is sent SEPARATELY
$article = $requete->fetch();                                  // 3. get ONE row

// Lines 12–29: no article with this id → a "404" page
if (!$article) {
    http_response_code(404);
    ... "Article introuvable" ...
    exit;
}
```
### 🔒 Prepared statements = protection against SQL injection (very likely question!)
**Like you're five:** imagine a form at the bank: "Give the money to: ____". A thief writes in the blank: "*me, AND empty all the accounts*". If the bank **reads the whole sentence as an order**, disaster.
- ❌ **Dangerous**: `"... WHERE id = " . $_GET['id']` → the user's text becomes **part of the SQL order**. Someone could type `1 OR 1=1` or worse (`DROP TABLE`...).
- ✅ **Safe**: `prepare('... WHERE id = ?')` then `execute([$id])` → the `?` is a **blank box**; the value goes in it as **data only**, never as an order.

Then (lines 32–39): the comments of this article, and 3 "À lire aussi" suggestions (same category first). Line 81: `formaterContenu()` turns the text into paragraphs (`## ` = subtitle, `> ` = quote), escaped with `e()`.

## 2e. The category page: `categorie.php?rubrique=ia`
Same logic (lines 7–20): read `?rubrique=ia` → prepared query on `categories WHERE slug = ?` → if it doesn't exist, **redirect** to the home page (`header('Location: index.php')`) → otherwise get its articles with `WHERE a.categorie_id = ?`.

🇫🇷 **À dire (partie 2)** :
> « Chaque page commence par inclure `fonctions.php`, qui contient la connexion et des fonctions communes. L'en-tête et le pied de page sont écrits une seule fois et inclus avec `require`. Sur l'accueil, on récupère les articles avec des requêtes SQL et une boucle `foreach` écrit les cartes. La page `article.php` lit l'identifiant dans l'adresse, puis utilise une requête préparée : la valeur est envoyée séparément, ce qui empêche les injections SQL. Enfin, chaque texte de la base passe par `htmlspecialchars` avant d'être affiché, contre les failles XSS. »

---

# 3️⃣ Navigation without reloading: the content is returned by PHP (JS ↔ PHP)

**This is the professor's first "JS ↔ PHP communication" example.** You already know `js/navigation.js` from the JavaScript part. In week 3, it only needed **small changes** to work with PHP pages.

## What happens when you click on an article
```
1. Click on a card ──▶ navigation.js catches it (preventDefault)
2. fetch("article.php?id=3")  ──────────────▶ Apache runs article.php (PHP)
                                                  │ reads MySQL
3. ◀────────────── HTML page built by PHP ────────┘
4. DOMParser + replaceWith: only header, <main>, footer are swapped
5. history.pushState: the address becomes article.php?id=3
```
**Like you're five:** JavaScript is a **waiter** 🧑‍🍳 who goes to the kitchen (PHP) **without making you leave the table**. He brings back only the new plate and puts it in front of you. Before, you had to **leave the restaurant and come back in** (full reload).

## The changes for PHP (`js/navigation.js`)
```js
// Lines 11–15: the address WITHOUT the #anchor, but WITH the ?id=3
// (la partie ?id=3 compte : article.php?id=1 et ?id=2 sont deux pages)
function adresseSansAncre(url) {
  return url.pathname + url.search;   // "/article.php" + "?id=3"
}

// Line 42: our pages can now end with .php
if (!/(\.html|\.php|\/)$/.test(lien.pathname)) return false;
// Line 44: the admin and the api/ scripts are NOT magazine pages → normal links
if (/\/(admin|api)\//.test(lien.pathname)) return false;
```
- **Why `url.search`?** Before, every article had its own file (`article-1.html`, `article-2.html`). Now they're **all** `article.php`; only the `?id=` changes. Without `search`, the script would think `article.php?id=1` and `article.php?id=2` are the **same page**.
- The rest is unchanged (line 54 `fetch(url)`, line 57 `DOMParser`, line 61 `pushState`, line 67 `replaceWith`, line 74 `apresChargement()`).

🇫🇷 **À dire (partie 3)** :
> « C'est le premier exemple de communication entre JavaScript et PHP. Quand on clique sur un article, `navigation.js` bloque le chargement normal et demande la page à PHP avec `fetch`. Le serveur exécute `article.php`, lit l'article dans la base et renvoie le HTML. Le JavaScript remplace seulement l'en-tête, le contenu et le pied de page, puis change l'adresse avec `history.pushState`. Pour la version PHP, on a ajouté les pages `.php`, on prend en compte le paramètre `?id=`, et on exclut l'administration et les scripts `api/`. »

---

# 4️⃣ Admin login and security

## 4a. `admin/securite.php`: included at the top of **every** admin page
```php
// Lines 9–12: start a SESSION
session_start([
    'cookie_httponly' => true,       // the session cookie can't be read by JavaScript
    'cookie_samesite' => 'Strict',   // only sent by our own site
]);

// Lines 14–17
function estConnecte(): bool
{
    return isset($_SESSION['admin_id']);   // logged in = an admin id is in the session
}

// Lines 20–26: called at the top of every protected page
function exigerConnexion(): void
{
    if (!estConnecte()) {
        header('Location: connexion.php');   // not logged in → back to the login page
        exit;                                 // STOP: the rest of the page is never sent
    }
}
```
**Like you're five: the session is a wristband at a concert** 🎟️. At the entrance (login), you show your ticket and get a **wristband**. After that, each guard (each admin page) just checks the **wristband** (`$_SESSION['admin_id']`) instead of asking for your ticket again. No wristband → back to the entrance.

- **`$_SESSION`** = data kept **on the server** for one visitor, between pages. The browser only has a cookie with a random number.

### The CSRF token (lines 32–51)
```php
function jeton(): string
{
    if (empty($_SESSION['jeton'])) {
        $_SESSION['jeton'] = bin2hex(random_bytes(32));   // a long random secret, kept in the session
    }
    return $_SESSION['jeton'];
}

function champJeton(): string     // a hidden field with the secret, put in EVERY admin form
{
    return '<input type="hidden" name="jeton" value="' . jeton() . '">';
}

function verifierJeton(): void    // called before any action (delete, save...)
{
    if (!hash_equals(jeton(), $_POST['jeton'] ?? '')) {   // the form's secret ≠ the session's secret?
        http_response_code(403);
        exit('Requête refusée : formulaire expiré. Rechargez la page et recommencez.');
    }
}
```
**Like you're five:** a **secret password between you and the guard** 🤫. A bad website could secretly send a "delete article 3" form while the admin is logged in (attack called **CSRF**). But that bad site **doesn't know the secret word**, so the guard refuses (error 403). I tested it: without the token, deleting returns **403**.

## 4b. `admin/connexion.php`: logging in
```php
// Lines 15–35
if ($_SERVER['REQUEST_METHOD'] === 'POST') {        // the form was submitted
    verifierJeton();
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $requete = bd()->prepare('SELECT id, mot_de_passe FROM administrateurs WHERE identifiant = ?');
    $requete->execute([$identifiant]);
    $admin = $requete->fetch();

    // password_verify compare avec le hachage enregistré : le mot de passe n'est jamais stocké en clair
    if ($admin && password_verify($motDePasse, $admin['mot_de_passe'])) {
        session_regenerate_id(true); // nouvel identifiant de session après la connexion
        $_SESSION['admin_id'] = $admin['id'];          // 🎟️ the wristband
        $_SESSION['admin_nom'] = $identifiant;
        header('Location: index.php');                 // go to the admin dashboard
        exit;
    }

    sleep(1); // ralentit les essais de mots de passe en série
    $erreur = 'Identifiant ou mot de passe incorrect.';
}
```
### 🔒 The hashed password (likely question!)
The database **never** contains the real password. It contains a **hash**: `$2y$10$uDqcF3vRg5IVahwu...`.
**Like you're five:** a hash is like a **fingerprint** 🫆 of the password: from the password you can make the fingerprint, but from the fingerprint you **can't** get the password back. `password_verify` takes what you typed, makes its fingerprint, and compares.
→ Even if someone steals the database, they don't get the password.

Other protections:
- `session_regenerate_id(true)`: a **new** session number after login (an attacker can't reuse an old one).
- `sleep(1)`: each wrong try waits 1 second, so guessing thousands of passwords is very slow.
- The same message for "wrong login" and "wrong password": we don't tell an attacker which one exists.

## 4c. `admin/deconnexion.php`: logging out
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierJeton();
    $_SESSION = [];          // empty the wristband
    session_destroy();       // destroy the session on the server
}
header('Location: connexion.php');
```
Logout is a **POST form with the token** (not a simple link), so another site can't log you out.

🇫🇷 **À dire (partie 4)** :
> « L'administration est protégée par une session. À la connexion, on cherche l'identifiant avec une requête préparée, puis `password_verify` compare le mot de passe avec le hachage stocké dans la base : le mot de passe n'est jamais enregistré en clair. Si c'est correct, on met l'identifiant de l'administrateur dans `$_SESSION`. Chaque page d'administration appelle `exigerConnexion()`, qui renvoie vers la connexion si la session est vide. Enfin, chaque formulaire contient un jeton CSRF secret, vérifié par `verifierJeton()` avant chaque action, pour qu'un autre site ne puisse pas agir à la place de l'administrateur. »

---

## ❓ Possible questions (all your parts)
- **Where does the PHP code run?** On the server. The browser only receives the HTML result.
- **What is PDO?** The PHP extension to talk to a database. `bd()` opens the connection once and reuses it.
- **What is a foreign key?** A column that points to the `id` of another table (`articles.categorie_id` → `categories.id`).
- **What does `ON DELETE CASCADE` do?** Deleting an article deletes its comments automatically.
- **How do you protect against SQL injection?** Prepared statements: `prepare('... = ?')` + `execute([$valeur])`.
- **How do you protect against XSS?** `htmlspecialchars` (our `e()` function) on every text before writing it in the HTML.
- **What is `JOIN`?** Combining two tables in one query (an article + its category's name).
- **`require` vs `include`?** `require` stops with an error if the file is missing; `require_once` includes it only once.
- **How is the "JS ↔ PHP" navigation done?** `fetch` asks PHP for the page, PHP returns HTML, JS swaps only the content.
- **What is a session?** Data stored on the server for one visitor, identified by a cookie. It keeps the admin logged in.
- **Why hash the password?** If the database is stolen, the real password stays unknown.
- **What is CSRF and how do you block it?** A bad site making the admin's browser send a form. Each form has a secret token checked by the server.

## 🎬 Demo (with XAMPP)
1. **phpMyAdmin** (`http://localhost/phpmyadmin`) → database `mosaique`: show the 6 tables and the `articles` table.
2. Open `http://localhost/mosaique/article.php?id=3`, then change the address to `?id=5`: another article, **same file**.
3. Try `?id=999` → "Article introuvable" (404).
4. **F12 → Network**, click on a card: a `fetch` request to `article.php?id=...` and no full reload.
5. Open `http://localhost/mosaique/admin/` **without logging in** → redirected to the login page.
6. Log in (identifiant `admin`, password in the `README.md`). Show the hashed password in the `administrateurs` table in phpMyAdmin.
7. **F12 → Elements** on an admin form: show the hidden `<input name="jeton">`.

## 🔗 Conclusion
> « Notre partie montre comment le site lit son contenu : la base MySQL, la connexion PDO, les pages construites par PHP, la navigation sans rechargement avec `fetch`, et la protection de l'administration par session, mot de passe haché et jeton CSRF. »

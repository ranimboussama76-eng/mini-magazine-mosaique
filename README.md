# Mosaïque — mini magazine en ligne

Mini projet du module Développement Web (FIA3, ISSAT Sousse, A.U. 2025/2026),
sujet 6 : **Mini magazine en ligne**.

Réalisé par **Ranim Boussama** et **Yasmine Mtawaa**.

Site en ligne (version statique) : <https://mini-magazine-mosaique.vercel.app/>

## Contenu

Un magazine sur la tech et le numérique, avec cinq rubriques : IA, Gadgets,
Jeux vidéo, Cybersécurité et Dev web. Le projet existe en deux versions :

| | Version statique (semaines 1 et 2) | Version PHP (semaine 3) |
| --- | --- | --- |
| Accueil | `index.html` | `index.php` |
| Articles | `pages/article-1.html` … `article-10.html` | `article.php?id=1` |
| Rubriques | `pages/categorie-ia.html`… | `categorie.php?rubrique=ia` |
| Contact | `pages/contact.html` | `contact.php` |
| Likes et commentaires | `localStorage` (navigateur) | base de données MySQL |
| Hébergement | Vercel, Live Server | XAMPP (Apache + MySQL) |

La version statique reste en ligne sur Vercel, qui n'exécute pas le PHP.

## Étapes du projet

### Semaine 1 : HTML et CSS

- HTML5 sémantique, une seule feuille de style `css/style.css`
- Grille d'articles avec CSS Grid, zoom au survol des images
- Responsive : 3 colonnes (ordinateur), 2 (tablette), 1 (téléphone), menu burger
- Charte graphique et maquettes réalisées sur Figma

### Semaine 2 : JavaScript

JavaScript « vanilla » (sans bibliothèque), organisé en modules ES dans `js/` :

| Fonctionnalité | Module |
| --- | --- |
| Navigation dynamique entre les pages (fetch local) | `js/navigation.js` |
| Carrousel des articles à la une | `js/carrousel.js` |
| « J'aime » et commentaires sauvegardés avec localStorage | `js/reactions.js` |
| Menu qui disparaît en descendant et réapparaît en remontant | `js/en-tete.js` |
| Témoignages automatiques avec fondu (lus avec fetch dans `data/temoignages.json`) | `js/temoignages.js` |
| Validation des formulaires côté client (contact, newsletter, commentaires) | `js/formulaires.js` |
| Filtre des articles par rubrique sur l'accueil | `js/filtre.js` |
| Barre de progression de lecture et bouton « retour en haut » | `js/lecture.js` |

`js/main.js` est le point d'entrée : il importe les modules et les lance.

Le site reste utilisable sans JavaScript, et les animations s'arrêtent si
l'utilisateur a activé la réduction des animations (`prefers-reduced-motion`).

### Semaine 3 : PHP et MySQL

PHP natif (sans framework) avec PDO et des requêtes préparées.

| Fonctionnalité | Fichiers |
| --- | --- |
| Articles, rubriques et commentaires lus dans la base | `index.php`, `article.php`, `categorie.php` |
| Gestion complète des articles : ajout, modification, suppression, image | `admin/index.php`, `admin/article.php`, `admin/supprimer.php` |
| Interface d'administration protégée par mot de passe | `admin/connexion.php`, `admin/securite.php` |
| Modération des commentaires, lecture des messages de contact | `admin/commentaires.php`, `admin/messages.php` |
| « J'aime » enregistrés dans la base | `api/likes.php` |
| Commentaires enregistrés et relus dans la base | `api/commentaires.php` |
| Formulaire de contact et newsletter enregistrés dans la base | `api/contact.php`, `api/newsletter.php` |

**Communication JavaScript ↔ PHP** (avec `fetch`, sans rechargement de la page) :

- un clic sur « J'aime » envoie l'article à `api/likes.php`, qui renvoie le nouveau total en JSON ;
- un commentaire est envoyé à `api/commentaires.php`, puis la liste est relue
  depuis la base (`GET api/commentaires.php?article=3`) ;
- les formulaires de contact et de newsletter sont validés en JavaScript,
  envoyés au PHP, puis validés une seconde fois côté serveur ;
- la navigation entre les articles charge les pages renvoyées par PHP
  (`js/navigation.js`).

**Sécurité** : requêtes préparées (injections SQL), `htmlspecialchars` à
l'affichage (XSS), mots de passe hachés avec `password_hash`, session pour
l'administration, jeton CSRF dans chaque formulaire de l'administration,
type réel des images vérifié avant l'envoi.

## Lancer le projet

### Version statique

Les modules JavaScript et `fetch` ne fonctionnent pas en ouvrant
`index.html` directement (adresse en `file://`). Il faut un serveur local :

- **VS Code** : installer l'extension **Live Server**, ouvrir le dossier du
  projet, puis clic droit sur `index.html` → *Open with Live Server* ;
- **ou Python** : dans le dossier du projet, lancer `python -m http.server 8000`,
  puis ouvrir <http://localhost:8000>.

### Version PHP (XAMPP)

1. Ouvrir le **XAMPP Control Panel** et démarrer **Apache** et **MySQL**.
2. Placer le dossier du projet dans `C:\xampp\htdocs\` (par exemple
   `C:\xampp\htdocs\mosaique`).
3. Ouvrir <http://localhost/phpmyadmin>, onglet **Importer**, choisir
   `database/mosaique.sql` et cliquer sur **Importer**. La base `mosaique`
   est créée avec les 10 articles. Réimporter ce fichier remet la base à zéro.
4. Ouvrir <http://localhost/mosaique/>.

Les paramètres de connexion (utilisateur `root` sans mot de passe, comme
dans XAMPP) sont dans `config/config.php`.

**Administration** : <http://localhost/mosaique/admin/>

- identifiant : `admin`
- mot de passe de test : `mosaique-f78bbc9e`

Ce compte sert uniquement aux tests en local.

## Structure

```
mosaique/
├── index.html, pages/       version statique (Vercel)
├── index.php                accueil (version PHP)
├── article.php              page article : article.php?id=3
├── categorie.php            page rubrique : categorie.php?rubrique=ia
├── contact.php              formulaire de contact
├── admin/                   administration (connexion, articles, commentaires, messages)
├── api/                     scripts appelés par le JavaScript (réponses JSON)
├── config/config.php        connexion à la base (PDO)
├── includes/                fonctions communes, en-tête et pied de page
├── database/mosaique.sql    création de la base et données de départ
├── css/                     style.css (site), admin.css (administration)
├── data/temoignages.json
├── images/                  photos des articles (Unsplash) ; uploads/ pour l'administration
├── js/                      modules JavaScript
└── README.md
```

## Crédits

- Polices : Playfair Display et Inter (Google Fonts)
- Photos des articles : [Unsplash](https://unsplash.com/)

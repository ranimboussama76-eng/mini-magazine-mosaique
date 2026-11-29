-- =========================================================
-- Mosaïque : base de données (partie PHP)
-- À importer dans phpMyAdmin (onglet Importer) ou avec :
--   mysql -u root < database/mosaique.sql
-- Le compte administrateur de test est décrit dans le README.
-- =========================================================

CREATE DATABASE IF NOT EXISTS mosaique CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mosaique;

-- On repart de zéro à chaque import (l'ordre respecte les clés étrangères)
DROP TABLE IF EXISTS commentaires, articles, categories, messages, abonnes, administrateurs;

-- Rubriques du magazine
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(20) NOT NULL UNIQUE,      -- nom court dans l'adresse (?rubrique=ia)
  nom VARCHAR(60) NOT NULL,              -- étiquette : « Jeux vidéo »
  titre VARCHAR(100) NOT NULL,           -- titre de la page rubrique
  description VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Articles (gérés depuis l'administration)
CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id INT NOT NULL,
  titre VARCHAR(200) NOT NULL,
  chapo VARCHAR(400) NOT NULL,           -- introduction sous le titre
  resume VARCHAR(300) NOT NULL,          -- texte court des cartes
  contenu TEXT NOT NULL,                 -- paragraphes ; « ## » = intertitre, « > » = citation
  auteur VARCHAR(80) NOT NULL,
  image VARCHAR(150) NOT NULL,           -- nom du fichier dans images/
  image_alt VARCHAR(200) NOT NULL,
  temps_lecture TINYINT UNSIGNED NOT NULL DEFAULT 5,
  a_la_une TINYINT(1) NOT NULL DEFAULT 0, -- affiché dans le carrousel de l'accueil
  likes INT UNSIGNED NOT NULL DEFAULT 0,
  date_publication DATE NOT NULL,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- Commentaires des lecteurs (supprimés avec leur article)
CREATE TABLE commentaires (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  nom VARCHAR(80) NOT NULL,
  texte VARCHAR(300) NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Messages du formulaire de contact
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  sujet VARCHAR(30) NOT NULL,
  message TEXT NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Inscriptions à la newsletter
CREATE TABLE abonnes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Comptes de l'administration (mot de passe haché avec password_hash)
CREATE TABLE administrateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  identifiant VARCHAR(50) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- ---------- Données de départ ----------

INSERT INTO categories (slug, nom, titre, description) VALUES
  ('ia', 'IA', 'Intelligence artificielle', 'Ce que l''intelligence artificielle change vraiment, expliqué sans jargon : outils, usages et limites.'),
  ('gadgets', 'Gadgets', 'Gadgets', 'Écouteurs, montres, accessoires : on teste les objets connectés pour savoir lesquels valent le coup.'),
  ('jeux', 'Jeux vidéo', 'Jeux vidéo', 'Jeux indépendants, consoles, cloud gaming : l''actualité du jeu vidéo racontée par des joueurs.'),
  ('cyber', 'Cybersécurité', 'Cybersécurité', 'Les bons réflexes pour protéger ses comptes, ses données et son téléphone au quotidien.'),
  ('dev', 'Dev web', 'Développement web', 'HTML, CSS et un peu plus : des explications simples pour apprendre à construire le web.');

INSERT INTO articles (id, categorie_id, titre, chapo, resume, contenu, auteur, image, image_alt, temps_lecture, a_la_une, likes, date_publication) VALUES
  (1, 1, 'L''IA en 2026 : ce qui a vraiment changé dans notre quotidien', 'Traduction instantanée, photos retouchées, devoirs relus : l''intelligence artificielle s''est installée partout, souvent sans qu''on s''en rende compte.', 'Traduction instantanée, photos retouchées, devoirs relus : l''intelligence artificielle s''est installée partout, souvent sans qu''on s''en rende compte.', 'Il y a quelques années, parler à une IA semblait réservé aux films de science-fiction. Aujourd''hui, elle traduit nos messages, trie nos photos, propose des réponses à nos e-mails et aide à réviser. La plupart du temps, on ne remarque même plus sa présence.

## Une IA discrète mais partout

Le changement le plus visible concerne le téléphone. L''appareil photo améliore automatiquement les images, le clavier devine la fin des phrases et les applications de traduction fonctionnent même sans connexion. Ces outils reposent sur des modèles entraînés sur d''énormes quantités de données.

> « L''IA la plus utile est souvent celle qu''on ne voit pas. »

## Garder un regard critique

Ces outils restent imparfaits : ils peuvent se tromper avec beaucoup d''assurance. Vérifier une information importante dans une source fiable reste donc indispensable, surtout pour les études.', 'Ranim Boussama', 'article-1.webp', 'Smartphone qui photographie un écran affichant un visage généré par l''IA', 8, 1, 48, '2026-10-21'),
  (2, 1, 'Comment l''IA générative change notre façon d''écrire', 'Des correcteurs aux assistants de rédaction, tour d''horizon des outils qui s''invitent dans nos textes.', 'Des correcteurs aux assistants de rédaction, tour d''horizon des outils qui s''invitent dans nos textes.', 'Corriger l''orthographe, reformuler une phrase, résumer un long document : les assistants d''écriture font désormais tout cela en quelques secondes. Ils sont intégrés aux traitements de texte, aux messageries et même aux moteurs de recherche.

## Un gain de temps réel

Pour un premier jet ou un plan, ces outils aident à démarrer quand on bloque devant une page blanche. Ils sont aussi pratiques pour vérifier le ton d''un e-mail formel ou traduire un paragraphe.

> « Un bon assistant d''écriture propose, mais c''est toujours vous qui décidez. »

## Les pièges à éviter

Un texte généré peut sembler juste tout en contenant des erreurs. Il manque aussi souvent de personnalité. L''idéal est de s''en servir comme d''un brouillon à retravailler avec ses propres mots.', 'Ranim Boussama', 'article-2.webp', 'Personne en train d''écrire sur un ordinateur portable', 5, 0, 31, '2026-10-18'),
  (3, 2, 'Écouteurs à réduction de bruit : valent-ils leur prix ?', 'On a comparé trois gammes de prix pour savoir si le haut de gamme fait vraiment la différence.', 'On a comparé trois gammes de prix pour savoir si le haut de gamme fait vraiment la différence.', 'Dans le bus, à la bibliothèque ou en open space, la réduction de bruit active est devenue l''argument numéro un des écouteurs. Mais entre un modèle d''entrée de gamme et un modèle haut de gamme, l''écart de prix peut être énorme.

## Ce que l''on paie vraiment

Les modèles les plus chers filtrent mieux les voix et les bruits irréguliers. Les modèles moins chers gèrent bien le bruit constant, comme celui d''un moteur, mais laissent passer les conversations.

> « Pour un usage quotidien en transport, un modèle milieu de gamme suffit largement. »

## Notre conseil

Avant d''acheter, regardez l''autonomie, le confort après une heure d''écoute et la qualité du micro pour les appels. Ce sont souvent ces détails qui font la différence au quotidien.', 'Yasmine Mtawaa', 'article-3.webp', 'Casque audio sans fil posé à plat', 6, 0, 22, '2026-10-16'),
  (4, 3, 'Le grand retour des jeux indépendants', 'Petites équipes, idées originales : les studios indés font de l''ombre aux grosses productions.', 'Petites équipes, idées originales : les studios indés font de l''ombre aux grosses productions.', 'Certains des jeux les plus marquants de ces dernières années ont été créés par des équipes de moins de dix personnes. Avec des budgets modestes, ces studios misent sur des idées fortes plutôt que sur des graphismes ultra réalistes.

## Pourquoi ça marche

Les plateformes de téléchargement permettent à n''importe quel studio de publier son jeu. Les joueurs, eux, recherchent des expériences différentes : des histoires originales, des mécaniques simples mais inventives.

> « Un petit studio peut se permettre de prendre des risques qu''un grand éditeur évite. »

## Des jeux qui durent

Souvent moins chers, ces jeux sont aussi plus courts, ce qui convient bien à un emploi du temps d''étudiant. Une bonne façon de découvrir le jeu vidéo autrement.', 'Ranim Boussama', 'article-4.webp', 'Poste de jeu avec plusieurs écrans affichant des illustrations de jeux', 5, 0, 37, '2026-10-14'),
  (5, 4, 'Cinq réflexes pour protéger ses comptes en ligne', 'Mots de passe, double authentification, mises à jour : les bases que tout le monde devrait appliquer.', 'Mots de passe, double authentification, mises à jour : les bases que tout le monde devrait appliquer.', 'La plupart des piratages de comptes ne viennent pas d''attaques sophistiquées, mais de mots de passe trop simples ou réutilisés. Quelques habitudes suffisent pour éviter la majorité des problèmes.

## Les cinq réflexes

Utilisez un mot de passe différent pour chaque compte, idéalement avec un gestionnaire de mots de passe. Activez la double authentification, installez les mises à jour, méfiez-vous des réseaux Wi-Fi publics et vérifiez régulièrement les appareils connectés à vos comptes.

> « Un mot de passe réutilisé, c''est une seule clé pour toutes vos portes. »

## Et si c''est déjà arrivé ?

Changez immédiatement le mot de passe du compte concerné, puis ceux des comptes qui utilisaient le même. Prévenez vos contacts si des messages suspects ont été envoyés en votre nom.', 'Yasmine Mtawaa', 'article-5.webp', 'Cadenas rouge posé sur un clavier d''ordinateur', 4, 1, 26, '2026-10-12'),
  (6, 5, 'CSS Grid expliqué simplement', 'Lignes, colonnes, espacements : comprendre la mise en page en grille avec des exemples concrets.', 'Lignes, colonnes, espacements : comprendre la mise en page en grille avec des exemples concrets.', 'CSS Grid permet de découper une page en lignes et en colonnes, un peu comme un tableau, mais beaucoup plus souple. C''est exactement ce qu''on utilise pour la grille d''articles de ce magazine.

## Les trois propriétés à connaître

On déclare d''abord display: grid sur le conteneur. Ensuite, grid-template-columns définit le nombre et la taille des colonnes, et gap règle l''espace entre les éléments. Avec repeat(3, 1fr), on obtient trois colonnes de même largeur.

> « Avec Grid, on décrit la mise en page, et le navigateur fait le reste. »

## Grid et responsive

Pour s''adapter aux écrans, il suffit de changer grid-template-columns dans une media query : trois colonnes sur ordinateur, deux sur tablette, une seule sur mobile.', 'Ranim Boussama', 'article-6.webp', 'Lignes de code HTML et CSS dans un éditeur', 7, 0, 19, '2026-10-10'),
  (7, 1, 'Les assistants vocaux nous comprennent-ils vraiment ?', 'Accents, bruit de fond, phrases à rallonge : ce que les assistants savent faire, et leurs limites.', 'Accents, bruit de fond, phrases à rallonge : ce que les assistants savent faire, et leurs limites.', 'Régler une alarme, lancer une musique, poser une question rapide : les assistants vocaux font partie du quotidien. Mais dès que la demande devient un peu complexe, les malentendus arrivent vite.

## Ce qui fonctionne bien

Les commandes courtes et précises sont très bien reconnues, même avec un accent. Les progrès de la reconnaissance vocale permettent aussi de dicter des messages avec peu d''erreurs.

> « Plus la demande est courte et claire, plus la réponse est juste. »

## Les limites

Le bruit de fond, le mélange de plusieurs langues dans une même phrase ou les demandes en plusieurs étapes restent difficiles. Et il faut garder en tête que ces appareils écoutent en permanence le mot d''activation.', 'Yasmine Mtawaa', 'article-7.webp', 'Enceinte connectée Google Home Mini à côté d''un smartphone', 5, 0, 15, '2026-10-08'),
  (8, 2, 'Montres connectées : vraiment utiles au quotidien ?', 'Suivi du sommeil, notifications, sport : on a porté une montre connectée pendant un mois.', 'Suivi du sommeil, notifications, sport : on a porté une montre connectée pendant un mois.', 'Pendant un mois, nous avons porté une montre connectée du matin au soir. L''objectif : savoir si elle apporte vraiment quelque chose ou si elle finit au fond d''un tiroir.

## Les points forts

Le suivi des pas et de l''activité motive à bouger un peu plus. Les notifications au poignet évitent de sortir le téléphone toutes les cinq minutes, ce qui est plutôt agréable en cours.

> « La montre est utile tant qu''elle ne devient pas une source de stress. »

## Les points faibles

L''autonomie oblige à la recharger souvent, et les données de sommeil restent approximatives. Un bon achat si l''on aime le sport, moins indispensable sinon.', 'Ranim Boussama', 'article-8.webp', 'Personne portant une montre connectée au poignet', 6, 1, 28, '2026-10-06'),
  (9, 4, 'Phishing : comment reconnaître un faux message', 'Adresse douteuse, urgence inventée, lien piégé : les signes qui doivent vous alerter.', 'Adresse douteuse, urgence inventée, lien piégé : les signes qui doivent vous alerter.', 'Un colis en attente, un compte bloqué, un remboursement à réclamer : les messages de phishing imitent des services connus pour pousser à cliquer sur un lien ou à donner ses informations.

## Les signes qui doivent alerter

Une adresse d''expéditeur bizarre, des fautes d''orthographe, un ton urgent ou menaçant, et surtout une demande de mot de passe ou de coordonnées bancaires. Aucun service sérieux ne demande ces informations par message.

> « Dans le doute, ne cliquez pas : passez par l''application ou le site officiel. »

## Que faire ?

Ne répondez pas, ne cliquez sur aucun lien et supprimez le message. Si vous avez déjà saisi des informations, changez vos mots de passe et contactez le service concerné.', 'Yasmine Mtawaa', 'article-9.webp', 'Icône de l''application de messagerie sur un smartphone', 5, 0, 34, '2026-10-04'),
  (10, 3, 'Le cloud gaming va-t-il remplacer les consoles ?', 'Jouer sans console, directement en streaming : promesse tenue ou pas encore ?', 'Jouer sans console, directement en streaming : promesse tenue ou pas encore ?', 'Le principe du cloud gaming est simple : le jeu tourne sur un serveur distant et l''image est envoyée sur votre écran, comme une vidéo. Plus besoin d''une console puissante, une bonne connexion suffit.

## Une bonne connexion avant tout

Tout repose sur la qualité du réseau. Avec la fibre, l''expérience est souvent fluide. Avec une connexion instable, le moindre décalage rend les jeux rapides difficiles à jouer.

> « Le cloud gaming dépend moins de votre matériel que de votre connexion. »

## Pas encore la fin des consoles

Pour l''instant, le cloud gaming complète les consoles plutôt qu''il ne les remplace. C''est une bonne solution pour essayer un jeu ou jouer sur un ordinateur peu puissant.', 'Ranim Boussama', 'article-10.webp', 'Joueur tenant une manette devant un téléviseur', 6, 0, 41, '2026-10-02');

INSERT INTO commentaires (article_id, nom, texte, date_creation) VALUES
  (5, 'Amira K', 'Merci pour ces conseils, je viens d''activer la double authentification partout.', '2026-10-13 18:20:00'),
  (1, 'Youssef B', 'Très bon résumé. La traduction instantanée m''aide beaucoup en cours.', '2026-10-22 09:45:00');

-- Compte de test : voir le README pour l'identifiant et le mot de passe
INSERT INTO administrateurs (identifiant, mot_de_passe) VALUES ('admin', '$2y$10$uDqcF3vRg5IVahwuCkOpv.0dBtPaWnQG24EbTcgsydjj/qjut4z6O');

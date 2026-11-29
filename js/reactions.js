/* =========================================================
   Module réactions : « J'aime » et commentaires des articles
   Deux versions selon la page :
   - version PHP (article.php, attribut data-api) : les likes et les
     commentaires sont enregistrés dans la base par les scripts api/ ;
     localStorage retient seulement les articles que ce visiteur a aimés ;
   - version statique (pages/article-N.html) : tout reste dans localStorage,
     sous la clé « mosaique-reactions ».
   ========================================================= */

import { initialiserFormulaire, initialiserCompteur } from "./formulaires.js";

const CLE = "mosaique-reactions"; // version statique : likes + commentaires
const CLE_AIMES = "mosaique-aimes"; // version PHP : identifiants des articles aimés

// Lecture / écriture protégées : localStorage peut être bloqué (navigation privée)
function lireStockage(cle, valeurParDefaut) {
  try {
    return JSON.parse(localStorage.getItem(cle)) || valeurParDefaut;
  } catch (erreur) {
    return valeurParDefaut;
  }
}

function ecrireStockage(cle, valeur) {
  try {
    localStorage.setItem(cle, JSON.stringify(valeur));
  } catch (erreur) {
    // Stockage indisponible : la réaction reste visible jusqu'au rechargement
  }
}

// textContent (et jamais innerHTML) : un commentaire contenant du HTML
// s'affiche comme du texte et ne peut pas modifier la page
function creerCommentaire(commentaire, quandSupprimer) {
  const element = document.createElement("li");
  element.className = "comment";

  const entete = document.createElement("p");
  entete.className = "comment-meta";
  const auteur = document.createElement("strong");
  auteur.textContent = commentaire.nom;
  const date = document.createElement("time");
  date.dateTime = commentaire.date;
  date.textContent = new Date(commentaire.date).toLocaleDateString("fr-FR", {
    day: "numeric",
    month: "long",
    hour: "2-digit",
    minute: "2-digit"
  });
  entete.append(auteur, " · ", date);

  const texte = document.createElement("p");
  texte.className = "comment-text";
  texte.textContent = commentaire.texte;
  element.append(entete, texte);

  // Version statique seulement : le visiteur peut retirer son commentaire
  if (quandSupprimer) {
    const supprimer = document.createElement("button");
    supprimer.type = "button";
    supprimer.className = "comment-delete";
    supprimer.textContent = "Supprimer";
    supprimer.setAttribute("aria-label", "Supprimer le commentaire de " + commentaire.nom);
    supprimer.addEventListener("click", quandSupprimer);
    element.append(supprimer);
  }
  return element;
}

export function initialiserReactions() {
  const section = document.querySelector(".reactions");
  if (!section) return;

  if (section.dataset.api) {
    initialiserVersionServeur(section);
  } else {
    initialiserVersionLocale(section);
  }
}

/* =========================================================
   Version PHP : communication JavaScript -> PHP avec fetch
   ========================================================= */
function initialiserVersionServeur(section) {
  const api = section.dataset.api; // "api/"
  const idArticle = Number(section.dataset.article);

  /* ---------- Bouton « J'aime » ---------- */
  const bouton = section.querySelector(".like-btn");
  const compteur = bouton.querySelector(".like-count");
  const aimes = lireStockage(CLE_AIMES, []);

  // Message lu par les lecteurs d'écran si l'enregistrement échoue
  const statut = document.createElement("span");
  statut.className = "like-status";
  statut.setAttribute("role", "status");
  bouton.insertAdjacentElement("afterend", statut);

  function afficherEtat() {
    const aime = aimes.includes(idArticle);
    bouton.setAttribute("aria-pressed", String(aime));
    bouton.classList.toggle("is-liked", aime);
  }

  bouton.addEventListener("click", async function () {
    const aime = aimes.includes(idArticle);
    bouton.disabled = true;
    statut.textContent = "";

    try {
      const reponse = await fetch(api + "likes.php", {
        method: "POST",
        body: new URLSearchParams({ article_id: idArticle, action: aime ? "retirer" : "ajouter" })
      });
      const donnees = await reponse.json();
      if (!donnees.ok) throw new Error(donnees.message);

      // Le nombre affiché est celui de la base, renvoyé par le PHP
      compteur.textContent = donnees.likes;
      if (aime) {
        aimes.splice(aimes.indexOf(idArticle), 1);
      } else {
        aimes.push(idArticle);
      }
      ecrireStockage(CLE_AIMES, aimes);
      afficherEtat();
    } catch (erreur) {
      statut.textContent = "Votre « J'aime » n'a pas pu être enregistré. Réessayez.";
    } finally {
      bouton.disabled = false;
    }
  });

  /* ---------- Commentaires ---------- */
  const liste = section.querySelector(".comment-list");
  const nombre = section.querySelector(".comment-count");
  const messageVide = section.querySelector(".comment-empty");

  // Lecture des commentaires enregistrés dans la base (GET api/commentaires.php)
  async function rechargerCommentaires() {
    try {
      const reponse = await fetch(api + "commentaires.php?article=" + idArticle);
      const donnees = await reponse.json();
      if (!donnees.ok) return;
      liste.replaceChildren(...donnees.commentaires.map(function (commentaire) {
        return creerCommentaire(commentaire);
      }));
      nombre.textContent = donnees.commentaires.length;
      messageVide.hidden = donnees.commentaires.length > 0;
    } catch (erreur) {
      // La liste affichée par le PHP au chargement de la page reste en place
    }
  }

  // Le formulaire envoie le commentaire à api/commentaires.php (attribut action) ;
  // une fois enregistré, la liste est relue depuis la base.
  const formulaire = section.querySelector(".comment-form");
  initialiserCompteur(formulaire.querySelector("textarea"), 300);
  initialiserFormulaire(formulaire, "Merci ! Votre commentaire est publié.", rechargerCommentaires);

  afficherEtat();
}

/* =========================================================
   Version statique : tout est gardé dans localStorage
   { "article-1": { "aime": true, "commentaires": [ {...}, ... ] }, ... }
   ========================================================= */
function initialiserVersionLocale(section) {
  const idArticle = section.dataset.article;
  const toutes = lireStockage(CLE, {});
  const reactions = toutes[idArticle] || { aime: false, commentaires: [] };

  function sauvegarder() {
    toutes[idArticle] = reactions;
    ecrireStockage(CLE, toutes);
  }

  /* ---------- Bouton « J'aime » ---------- */
  const bouton = section.querySelector(".like-btn");
  const compteur = bouton.querySelector(".like-count");
  const likesDeDepart = Number(bouton.dataset.likes); // nombre fictif écrit dans le HTML

  function afficherLike() {
    compteur.textContent = likesDeDepart + (reactions.aime ? 1 : 0);
    bouton.setAttribute("aria-pressed", String(reactions.aime));
    bouton.classList.toggle("is-liked", reactions.aime);
  }

  bouton.addEventListener("click", function () {
    reactions.aime = !reactions.aime;
    sauvegarder();
    afficherLike();
  });

  /* ---------- Commentaires ---------- */
  const liste = section.querySelector(".comment-list");
  const nombre = section.querySelector(".comment-count");
  const messageVide = section.querySelector(".comment-empty");

  function afficherCommentaires() {
    liste.replaceChildren(...reactions.commentaires.map(function (commentaire, position) {
      return creerCommentaire(commentaire, function () {
        reactions.commentaires.splice(position, 1);
        sauvegarder();
        afficherCommentaires();
        section.querySelector(".comments-title").focus();
      });
    }));
    nombre.textContent = reactions.commentaires.length;
    messageVide.hidden = reactions.commentaires.length > 0;
  }

  // Le titre peut recevoir le focus après une suppression
  section.querySelector(".comments-title").setAttribute("tabindex", "-1");

  // Le formulaire réutilise la validation du module formulaires.js
  const formulaire = section.querySelector(".comment-form");
  initialiserCompteur(formulaire.querySelector("textarea"), 300);
  initialiserFormulaire(formulaire, "Merci ! Votre commentaire est publié.", function (donnees) {
    reactions.commentaires.push({
      nom: donnees.get("nom").trim(),
      texte: donnees.get("commentaire").trim(),
      date: new Date().toISOString()
    });
    sauvegarder();
    afficherCommentaires();
  });

  afficherLike();
  afficherCommentaires();
}

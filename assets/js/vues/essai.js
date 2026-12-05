// « Essayer sans compte » (BL-046) : depuis l'écran de connexion, une partie
// de 10 questions sur le premier chapitre du cours, avant de confier son
// compte Google ou Discord. Le mot japonais s'affiche, on choisit son sens
// parmi quatre.
//
// ⚠️ Rien n'est enregistré : ni sur le serveur (l'action publique
// `essai.mots` ne fait que lire le cours commun, Depot::motsEssai), ni dans
// le navigateur (règle 11 de CLAUDE.md : la partie vit dans cette fonction
// et disparaît avec l'écran). Cet écran n'utilise pas etat.js : il n'y a
// pas de compte, donc pas de données ni de préférences à lire.
//
// Depuis une page publique de vocabulaire (BL-067, vocabulaire/*.html) :
// « Réviser cette liste » ouvre #/essai?liste=jlpt-n5-N, et l'essai porte
// sur les mots de cette page, lus dans donnees/listes_publiques.js (FABRIQUÉ
// par outils/jlpt/generer_pages_publiques.py, chargé à la demande) et non
// dans la base : la liste JLPT n'est pas forcément importée dans le cours.

import { appeler } from '../api.js';
import { masu } from '../masu.js';
import { japonaisEnLigne } from '../composants.js';
import { echapper, melanger, libelleChapitre } from '../utils.js';
import { icone } from '../icones.js';

const NB_QUESTIONS = 10;
const NB_PROPOSITIONS = 4;

/** Les 10 questions : des sens distincts, pour qu'une seule tuile soit juste. */
function preparerPartie(mots) {
  const parSens = new Map();
  for (const m of melanger(mots)) {
    const sens = m.fr[0];
    if (sens && (m.jp_kana[0] || m.jp_kanji[0]) && !parSens.has(sens)) parSens.set(sens, m);
  }
  const uniques = [...parSens.values()];
  const questions = uniques.slice(0, NB_QUESTIONS).map((mot) => {
    // Pas de leurre qui soit aussi un sens du mot (synonyme) : il serait juste et compté faux.
    const leurres = melanger(uniques.filter((m) => m !== mot && !mot.fr.includes(m.fr[0]))).slice(0, NB_PROPOSITIONS - 1).map((m) => m.fr[0]);
    return { mot, propositions: melanger([mot.fr[0], ...leurres]) };
  });
  return { questions, index: 0, bons: 0, erreurs: [] };
}

/**
 * Les mots de l'essai et son titre : la liste publique `liste` si elle
 * existe, sinon le premier chapitre du cours (action publique `essai.mots`).
 */
async function chargerMots(liste) {
  if (liste) {
    const { LISTES } = await import('../donnees/listes_publiques.js');
    const l = Object.prototype.hasOwnProperty.call(LISTES, liste) ? LISTES[liste] : null;
    if (l) return { titre: l.titre, mots: l.mots };
  }
  const r = await appeler('essai.mots', {}, { silencieux: true });
  return { titre: r.chapitre ? libelleChapitre(r.chapitre) : 'cours', mots: r.mots || [] };
}

/**
 * Affiche l'essai dans `racine`. `creerCompte()` : retour à l'écran de
 * connexion (le bilan et « Quitter l'essai » y ramènent). `liste` : la clé
 * d'une liste publique (BL-067), facultative.
 */
export function afficher(racine, { creerCompte, liste = '' }) {
  racine.innerHTML = '<p class="chargement">Préparation de l’essai…</p>';
  let titre = '';
  let partie = null;

  const charger = async () => {
    let r;
    try {
      r = await chargerMots(liste);
    } catch (e) {
      racine.innerHTML = `
        <div class="feuille panne">
          <h1>L’essai ne se charge pas</h1>
          <p>${echapper(e.message)}</p>
          <button class="bouton bouton-principal" type="button" data-retour-connexion>Revenir à la connexion</button>
        </div>`;
      racine.querySelector('[data-retour-connexion]').addEventListener('click', creerCompte);
      return;
    }
    titre = r.titre;
    partie = preparerPartie(r.mots);
    if (partie.questions.length < 2) {
      racine.innerHTML = `
        <div class="feuille panne">
          <h1>Pas encore de mots à essayer</h1>
          <p>Le cours de ce serveur est vide.</p>
          <button class="bouton bouton-principal" type="button" data-retour-connexion>Revenir à la connexion</button>
        </div>`;
      racine.querySelector('[data-retour-connexion]').addEventListener('click', creerCompte);
      return;
    }
    cadre();
    afficherQuestion();
  };

  const cadre = () => {
    racine.innerHTML = `
      <div class="exercice essai">
        <div class="essai-tete">
          <button type="button" class="bouton-texte" data-quitter>${icone('retour')}Quitter l’essai</button>
          <span class="surtitre">Essai sans compte · ${echapper(titre)}</span>
        </div>
        <article class="feuille feuille-exercice" data-feuille></article>
      </div>`;
    racine.querySelector('[data-quitter]').addEventListener('click', creerCompte);
  };

  // Une feuille NEUVE par question, relue dans le DOM à chaque fois (règle 6).
  const nouvelleFeuille = () => {
    const feuille = document.createElement('article');
    feuille.className = 'feuille feuille-exercice';
    feuille.dataset.feuille = '';
    racine.querySelector('[data-feuille]').replaceWith(feuille);
    return feuille;
  };

  const afficherQuestion = () => {
    const { mot, propositions } = partie.questions[partie.index];
    const feuille = nouvelleFeuille();
    const lecture = mot.jp_kanji.length ? mot.jp_kana[0] || '' : '';
    feuille.innerHTML = `
      <div class="exercice-tete">
        <span class="exercice-position">Question ${partie.index + 1} sur ${partie.questions.length}</span>
      </div>
      <p class="consigne surtitre">Que veut dire ce mot ?</p>
      <div class="question">${masu(mot.jp_kanji[0] || mot.jp_kana[0], { lecture })}</div>
      <div class="tuiles tuiles-larges" data-tuiles>${propositions.map((p) => `<button type="button" class="tuile tuile-sens" data-tuile="${echapper(p)}">${echapper(p)}</button>`).join('')}</div>
      <div data-correction></div>`;
    feuille.querySelector('[data-tuiles]').addEventListener('click', (e) => {
      const t = e.target.closest('[data-tuile]');
      if (!t || feuille.dataset.repondu) return;
      repondre(feuille, mot, t.dataset.tuile);
    });
    feuille.querySelector('.tuile')?.focus({ preventScroll: true });
  };

  // Mise à jour EN PLACE : la tuile cliquée n'est pas reconstruite (règle 6).
  const repondre = (feuille, mot, choix) => {
    feuille.dataset.repondu = '1';
    const juste = choix === mot.fr[0];
    if (juste) partie.bons += 1;
    else partie.erreurs.push(mot);
    feuille.querySelectorAll('.tuile').forEach((t) => {
      t.disabled = true;
      if (t.dataset.tuile === mot.fr[0]) t.classList.add('tuile-bonne');
      else if (t.dataset.tuile === choix) t.classList.add('tuile-fausse');
    });
    const derniere = partie.index + 1 >= partie.questions.length;
    feuille.querySelector('[data-correction]').innerHTML = `
      <div class="correction ${juste ? 'correction-bonne' : 'correction-fausse'}" role="status">
        <div class="correction-tete"><div>
          <strong>${juste ? 'Bonne réponse' : 'Mauvaise réponse'}</strong>
          <span class="correction-note">${japonaisEnLigne(mot)} : ${echapper(mot.fr.join(', '))}</span>
        </div></div>
        <button type="button" class="bouton bouton-principal" data-suivant>${derniere ? 'Voir le bilan' : 'Suivant'}${icone('suivant')}</button>
      </div>`;
    const suivant = feuille.querySelector('[data-suivant]');
    suivant.addEventListener('click', () => {
      partie.index += 1;
      if (derniere) afficherBilan();
      else afficherQuestion();
    });
    suivant.focus({ preventScroll: true });
  };

  const afficherBilan = () => {
    const feuille = nouvelleFeuille();
    const total = partie.questions.length;
    feuille.innerHTML = `
      <div class="bilan">
        <h1>Essai terminé</h1>
        <p class="bilan-score"><span class="bilan-nombre">${partie.bons}</span><span class="bilan-sur">sur ${total}</span></p>
        ${partie.erreurs.length ? `
          <h2>À retravailler</h2>
          <ul class="bilan-erreurs">${partie.erreurs.map((m) => `<li><span class="bilan-jp">${japonaisEnLigne(m)}</span><span class="bilan-fr">${echapper(m.fr.join(', '))}</span></li>`).join('')}</ul>` : '<p class="bilan-parfait">Aucune erreur.</p>'}
        <p class="essai-invitation"><strong>Créez votre compte pour garder vos progrès.</strong> Nihonjo retient alors chaque mot, vous les redonne au bon moment, et vous retrouvez tout sur vos autres appareils.</p>
        <div class="actions">
          <button type="button" class="bouton bouton-principal" data-creer>${icone('plus')}Créer mon compte</button>
          <button type="button" class="bouton bouton-secondaire" data-rejouer>${icone('rejouer')}Refaire un essai</button>
        </div>
      </div>`;
    feuille.querySelector('[data-creer]').addEventListener('click', creerCompte);
    feuille.querySelector('[data-rejouer]').addEventListener('click', () => {
      racine.innerHTML = '<p class="chargement">Préparation de l’essai…</p>';
      charger();
    });
    feuille.querySelector('[data-creer]').focus({ preventScroll: true });
  };

  charger();
}

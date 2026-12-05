// Fragments d'interface réutilisés par plusieurs vues. Les couleurs des cinq
// états (nouveau / en cours / à revoir / acquis / à rafraîchir) sont les mêmes partout : la barre, la
// pastille et le badge se lisent ensemble.

import { LIBELLES_STATUT, classeStatut, echapper, libelleChapitre } from './utils.js';
import { compterStatuts, donnees } from './etat.js';
import { urlServeur } from './plateforme.js';

/** Barre segmentée acquis / à rafraîchir / en cours / à revoir / nouveaux. */
export function barreStatuts(mots, { grande = false } = {}) {
  const c = compterStatuts(mots);
  const total = mots.length || 1;
  const part = (n) => `${((n / total) * 100).toFixed(2)}%`;
  return `<span class="barre-statuts${grande ? ' barre-grande' : ''}" role="img"
      aria-label="${c.acquis} acquis, ${c['a rafraichir']} à rafraîchir, ${c['en cours']} en cours, ${c['a revoir']} à revoir, ${c['non acquis']} nouveaux">
      <i class="seg-acquis" style="width:${part(c.acquis)}"></i><i class="seg-a-rafraichir" style="width:${part(c['a rafraichir'])}"></i><i class="seg-en-cours" style="width:${part(c['en cours'])}"></i><i class="seg-a-revoir" style="width:${part(c['a revoir'])}"></i>
    </span>`;
}

/** Le badge d'un état. `attributs` : du HTML d'attributs déjà sûr (le titre passe par `titreProgression`). */
export function badgeStatut(statut, { bouton = false, attributs = '' } = {}) {
  const balise = bouton ? 'button' : 'span';
  const type = bouton ? ' type="button"' : '';
  return `<${balise}${type} class="badge badge-${classeStatut(statut)}" ${attributs}>${LIBELLES_STATUT[statut]}</${balise}>`;
}

/** Le japonais d'un mot en ligne : écriture principale en grand, lecture en kana dessous si elle diffère. */
export function japonaisEnLigne(mot) {
  const principal = mot.jp_kanji[0] || mot.jp_kana[0] || '';
  const lecture = mot.jp_kanji.length ? mot.jp_kana.join('、') : mot.jp_kana.slice(1).join('、');
  return `<span class="jp-principal" lang="ja">${echapper(principal)}</span>${lecture ? `<span class="jp-lecture" lang="ja">${echapper(lecture)}</span>` : ''}`;
}

/** <option> des chapitres, groupés par catégorie. */
export function optionsChapitres(selectionne = '') {
  const { categories, chapitres } = donnees();
  return categories.map((cat) => {
    const liste = chapitres.filter((c) => c.categorie === cat.nom);
    if (!liste.length) return '';
    return `<optgroup label="${echapper(cat.nom)}">${liste.map((c) =>
      `<option value="${echapper(c.id)}"${c.id === selectionne ? ' selected' : ''}>${echapper(libelleChapitre(c.id))}</option>`).join('')}</optgroup>`;
  }).join('');
}

/** Contrôle segmenté (boutons radio) ; `nom` sert d'attribut name. */
export function segments(nom, options, valeur, libelle) {
  return `<fieldset class="segments">
      <legend>${echapper(libelle)}</legend>
      <div class="segments-rangee">${options.map(([v, l]) => `
        <label><input type="radio" name="${nom}" value="${echapper(v)}"${v === valeur ? ' checked' : ''}><span>${echapper(l)}</span></label>`).join('')}
      </div>
    </fieldset>`;
}

/**
 * L'avatar d'un compte : sa photo (Google, Discord) ou son initiale.
 * `referrerpolicy` : les serveurs de photos n'apprennent pas d'où l'on vient.
 */
export function avatar({ nom = '', email = '', photo = '' } = {}, { grand = false } = {}) {
  const classe = `avatar${grand ? ' avatar-grand' : ''}`;
  if (photo) return `<img class="${classe}" src="${echapper(photo)}" alt="" referrerpolicy="no-referrer">`;
  const initiale = (nom || email || '?').trim().charAt(0).toUpperCase() || '?';
  return `<span class="${classe}" aria-hidden="true">${echapper(initiale)}</span>`;
}

/** Dates de la progression d'un mot, en clair (titre d'un badge) : acquis le…, à rafraîchir le… */
export function titreProgression(progression) {
  const p = progression || {};
  const date = (j) => new Date(`${j}T12:00:00`).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
  const morceaux = [];
  if (p.acquis_le) morceaux.push(`Acquis le ${date(p.acquis_le)}`);
  if (p.valide_le && p.valide_le !== p.acquis_le) morceaux.push(`revu le ${date(p.valide_le)}`);
  if (p.prochaine_revision) morceaux.push(`à rafraîchir à partir du ${date(p.prochaine_revision)}`);
  if (!morceaux.length && p.serie) morceaux.push(`${p.serie} réussite${p.serie > 1 ? 's' : ''} de suite`);
  return morceaux.join(', ');
}

/**
 * Les liens vers les pages légales publiques (legal/*.html, BL-024) : écran
 * de connexion, bas de « Mon compte ». Pages statiques du SITE : dans
 * l'application Android, elles ne sont pas dans l'APK, d'où urlServeur
 * (adresse absolue, ouverte dans le navigateur du téléphone). Nouvel onglet
 * sur le site : la révision en cours n'est pas perdue.
 */
export function liensLegaux() {
  const lien = (fichier, texte) => `<a href="${urlServeur(`legal/${fichier}`)}" target="_blank" rel="noopener">${texte}</a>`;
  return `<nav class="liens-legaux" aria-label="Informations légales">
      ${lien('mentions-legales.html', 'Mentions légales')}
      ${lien('confidentialite.html', 'Confidentialité')}
      ${lien('cgu.html', "Conditions d'utilisation")}
      ${lien('supprimer-compte.html', 'Supprimer son compte')}
    </nav>`;
}

// ---------------------------------------------------------------------
// Le calendrier d'activité (BL-072) : une case par jour, une colonne par
// semaine (lundi en haut), la teinte dit combien de réponses ce jour-là.
// Utilisé par « Mon année » (vues/annee.js) et « Mon compte ».
// ---------------------------------------------------------------------

const MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

/** Jour AAAA-MM-JJ → Date à midi UTC (pas de saut d'heure d'été dans les calculs). */
function jourEnDate(jour) {
  return new Date(`${jour}T12:00:00Z`);
}

function dateEnJour(date) {
  return date.toISOString().slice(0, 10);
}

/** La teinte d'un jour : 0 sans réponse, puis 1 à 4 (1–4, 5–9, 10–19, 20 et plus). */
export function niveauActivite(n) {
  if (!n) return 0;
  if (n < 5) return 1;
  if (n < 10) return 2;
  if (n < 20) return 3;
  return 4;
}

/**
 * Le calendrier de `debut` à `fin` (AAAA-MM-JJ). `jours` : { 'AAAA-MM-JJ': réponses }
 * (action `annee`) ; les jours après `aujourdhui` sont dessinés vides et pâles.
 */
export function calendrierActivite(jours, debut, fin, aujourdhui) {
  const premier = jourEnDate(debut);
  const decalage = (premier.getUTCDay() + 6) % 7; // lundi = 0
  const cases = [];
  const mois = [];
  for (let i = 0; i < decalage; i++) cases.push('<span class="cal-case cal-hors"></span>');
  for (let d = new Date(premier), rang = decalage; dateEnJour(d) <= fin; d.setUTCDate(d.getUTCDate() + 1), rang++) {
    const jour = dateEnJour(d);
    const n = jours[jour] || 0;
    const colonne = Math.floor(rang / 7) + 1;
    // Le nom du mois sur la colonne de son 1er ; le premier mois aussi s'il en reste assez.
    if (d.getUTCDate() === 1 || (jour === debut && d.getUTCDate() <= 18)) mois.push([colonne, MOIS_COURTS[d.getUTCMonth()]]);
    const futur = jour > aujourdhui;
    const date = d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
    const titre = futur ? date : `${date} : ${n ? `${n.toLocaleString('fr-FR')} réponse${n > 1 ? 's' : ''}` : 'aucune réponse'}`;
    cases.push(`<span class="cal-case cal-n${futur ? 'f' : niveauActivite(n)}" title="${titre}"></span>`);
  }
  const etiquettes = mois.map(([c, nom]) => `<span style="grid-column: ${c}">${nom}</span>`).join('');
  const colonnes = Math.ceil(cases.length / 7);
  return `
    <div class="calendrier" data-calendrier>
      <div class="cal-grille" style="--colonnes: ${colonnes}">
        <div class="cal-mois" aria-hidden="true">${etiquettes}</div>
        <div class="cal-jours" role="img" aria-label="Calendrier d'activité, du ${jourEnDate(debut).toLocaleDateString('fr-FR', { timeZone: 'UTC' })} au ${jourEnDate(fin).toLocaleDateString('fr-FR', { timeZone: 'UTC' })}">${cases.join('')}</div>
      </div>
    </div>
    <p class="cal-legende" aria-hidden="true">moins <span class="cal-case cal-n0"></span><span class="cal-case cal-n1"></span><span class="cal-case cal-n2"></span><span class="cal-case cal-n3"></span><span class="cal-case cal-n4"></span> plus</p>`;
}

/** Fait défiler un calendrier trop large (téléphone) jusqu'aux jours les plus récents. */
export function calendrierAuBout(racine) {
  racine.querySelectorAll('[data-calendrier]').forEach((c) => { c.scrollLeft = c.scrollWidth; });
}

/** Le jour AAAA-MM-JJ, `n` jours plus tôt (n négatif : plus tard). */
export function joursAvant(jour, n) {
  const d = jourEnDate(jour);
  d.setUTCDate(d.getUTCDate() - n);
  return dateEnJour(d);
}

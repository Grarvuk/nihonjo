// Les publicités de l'APPLICATION Android (BL-033) : le consentement RGPD,
// puis une bannière AdMob en bas de l'écran, hors des exercices. Le site,
// lui, n'affiche aucune publicité (legal/confidentialite.html) : hors de
// l'application, tout ici ne fait rien.
//
// L'ordre est celui que promet la politique de confidentialité :
//   1. `requestConsentInfo` puis `showConsentForm` (le formulaire du message
//      RGPD réglé dans la console AdMob, BL-025 ; le SDK ne l'affiche que
//      s'il le faut : en Europe, au premier lancement ou quand le message
//      change) ;
//   2. seulement si `canRequestAds` : `initialize` du SDK, puis la bannière.
// Le choix (accord ou refus) est gardé par le SDK sur le téléphone, au
// format TCF que lit Google : un refus donne des annonces non personnalisées
// sans rien faire de plus ici. Ce n'est pas une préférence du compte (règle
// 11) : c'est le SDK de Google qui la tient, par appareil, comme la loi le
// demande.
//
// ⚠️ La bannière est une vue NATIVE posée PAR-DESSUS la WebView : elle cache
// ce qui est dessous. Sa hauteur (événement `bannerAdSizeChanged`) est
// recopiée dans la variable CSS `--hauteur-pub`, qui remonte la navigation
// du téléphone, les messages et le bas de la page (nihonjo.css, « Publicités »).
//
// Greffon : @capacitor-community/admob (application_android/package.json),
// appelé par le pont de la WebView (plateforme.js, `greffon`).

import { estApplication, greffon, ecouterGreffon } from './plateforme.js';
import { ID_BLOC_BANNIERE } from './config_publicites.js';

const GREFFON = 'AdMob';

/** Les écrans sans bannière : les exercices et les jeux (la place va à la question), et la connexion. */
const SANS_BANNIERE = new Set(['exercice', 'ecriture', 'paires', 'jeu-kana', 'jeu-kanji', 'connexion']);

let consentement = null; // promesse de l'état du consentement (AdmobConsentInfo), ou null hors de l'application
let pret = false; // SDK initialisé et publicités permises
let banniere = 'absente'; // 'absente' | 'affichee' | 'cachee'
let file = Promise.resolve(); // les appels à la bannière, un à la fois
let vueCourante = 'connexion';

function poserHauteur(hauteur) {
  document.documentElement.style.setProperty('--hauteur-pub', `${Math.max(0, Number(hauteur) || 0)}px`);
}

/** Recueille le consentement (formulaire affiché seulement s'il le faut). */
async function recueillirConsentement() {
  let info = await greffon(GREFFON, 'requestConsentInfo', {});
  if (info.status === 'REQUIRED' || info.status === 'UNKNOWN') {
    info = { ...info, ...(await greffon(GREFFON, 'showConsentForm')) };
  }
  return info;
}

/**
 * Au démarrage de l'application : consentement, puis le SDK, puis la
 * bannière si l'écran du moment en accepte une. Ne bloque rien : une erreur
 * (pas de réseau, pas de message RGPD configuré) laisse l'application sans
 * publicité, sans message à l'utilisateur.
 */
export function demarrerPublicites() {
  if (!estApplication() || consentement) return;
  consentement = recueillirConsentement();
  consentement
    .then(async (info) => {
      if (!info.canRequestAds) return;
      await greffon(GREFFON, 'initialize', {});
      ecouterGreffon(GREFFON, 'bannerAdSizeChanged', (taille) => poserHauteur(banniere === 'affichee' ? taille?.height : 0));
      // Annonce non chargée (pas de réseau, pas d'annonce à servir) : le
      // greffon détruit sa bannière. Sans ce retour à 'absente', hide/resume
      // ne visent plus rien et la bannière ne revient plus de la session ;
      // ainsi, le prochain écran qui en veut une la redemande.
      ecouterGreffon(GREFFON, 'bannerAdFailedToLoad', () => {
        banniere = 'absente';
        poserHauteur(0);
      });
      pret = true;
      majBanniere(vueCourante);
    })
    .catch((e) => console.warn('Publicités indisponibles :', e));
}

/** Montre ou cache la bannière selon l'écran (appelé à chaque changement de vue). */
export function majBanniere(vue) {
  vueCourante = vue;
  if (!pret) return;
  file = file.then(async () => {
    const voulue = !SANS_BANNIERE.has(vueCourante);
    if (voulue && banniere === 'absente') {
      banniere = 'affichee';
      await greffon(GREFFON, 'showBanner', {
        adId: ID_BLOC_BANNIERE,
        adSize: 'ADAPTIVE_BANNER',
        position: 'BOTTOM_CENTER',
        margin: 0,
        isTesting: ID_BLOC_BANNIERE.startsWith('ca-app-pub-3940256099942544/'),
      });
    } else if (voulue && banniere === 'cachee') {
      banniere = 'affichee';
      await greffon(GREFFON, 'resumeBanner');
    } else if (!voulue && banniere === 'affichee') {
      banniere = 'cachee';
      poserHauteur(0);
      await greffon(GREFFON, 'hideBanner');
    }
  }).catch((e) => {
    console.warn('Bannière :', e);
    // L'état natif est inconnu (ex. hideBanner refusé : bannière détruite) :
    // repartir de zéro, showBanner la recrée ou la recharge.
    banniere = 'absente';
    poserHauteur(0);
  });
}

/**
 * Résolue quand le formulaire de consentement est passé (ou d'emblée hors de
 * l'application, ou s'il a échoué) : le rappel quotidien (rappels.js) attend
 * ce moment pour demander la permission des notifications.
 */
export function consentementRegle() {
  return consentement ? consentement.then(() => {}, () => {}) : Promise.resolve();
}

/**
 * Vrai si l'utilisateur doit pouvoir revoir son choix (en Europe, dans
 * l'application) : « Mon compte » montre alors « Revoir mon choix ».
 */
export async function choixPublicitesModifiable() {
  if (!consentement) return false;
  const info = await consentement.catch(() => null);
  return info?.privacyOptionsRequirementStatus === 'REQUIRED';
}

/** Rouvre le formulaire de Google (accepter, refuser, détailler). */
export function revoirChoixPublicites() {
  return greffon(GREFFON, 'showPrivacyOptionsForm');
}

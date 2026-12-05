// Le rappel quotidien de l'APPLICATION Android (BL-012) : chaque jour, à
// l'heure choisie, une notification « 12 mots à rafraîchir ». Le site n'en
// envoie pas : hors de l'application, tout ici ne fait rien.
//
// Des notifications LOCALES (greffon @capacitor/local-notifications,
// application_android/package.json), sans serveur d'envoi : le téléphone
// les déclenche seul, même application fermée. Leur texte est donc écrit
// d'avance, au moment où on les planifie. D'où la méthode :
//   - à chaque planification, on efface nos rappels en attente et on
//     reprogramme les JOURS_PLANIFIES prochains, chacun avec le compte des
//     mots qui seront dus ce jour-là : les « à revoir », plus les acquis
//     dont `prochaine_revision` sera arrivée (Depot::lireMots en fait des
//     « à rafraîchir ») ;
//   - un jour sans rien à faire n'a pas de rappel ; aujourd'hui non plus si
//     l'objectif du jour (BL-011, `etat.serie`) est déjà atteint ;
//   - on replanifie à l'entrée dans l'application, à chaque retour à
//     l'accueil (série relue au serveur) et quand l'application passe en
//     arrière-plan : les chiffres suivent ce qu'on vient de réviser.
// Sans ouverture de l'application pendant JOURS_PLANIFIES jours, les
// rappels s'arrêtent : on ne relance pas indéfiniment qui a laissé tomber.
//
// Le réglage (actif, heure) est une préférence du COMPTE (`rappel`,
// Depot::CLES_PREFERENCES, règle 11) ; « Mon compte » le change. La
// permission d'afficher des notifications (Android 13 et plus), elle, est
// propre au téléphone : Android la garde.
//
// Greffon appelé par le pont de la WebView (plateforme.js, `greffon`) ;
// dates passées en ISO UTC, le format qu'attend le greffon
// (LocalNotificationSchedule.JS_DATE_FORMAT).

import { estApplication, greffon } from './plateforme.js';
import { donnees, preference, majSerie, statut } from './etat.js';
import { appeler } from './api.js';
import { consentementRegle } from './publicites.js';

const GREFFON = 'LocalNotifications';
/** Nos identifiants de notification : PREMIER_ID (aujourd'hui) à PREMIER_ID + JOURS_PLANIFIES - 1. */
const PREMIER_ID = 1200;
const JOURS_PLANIFIES = 7;
/** L'icône de la barre d'état (application_android/res/drawable), blanche sur transparent comme le veut Android. */
const ICONE = 'ic_stat_nihonjo';

export const HEURE_PAR_DEFAUT = '19:00';
const FORME_HEURE = /^([01]\d|2[0-3]):[0-5]\d$/;

/** Le réglage du compte, lu avec ses valeurs par défaut : actif, à 19 h. */
export function reglageRappel() {
  const r = preference('rappel', {}) || {};
  return {
    actif: r.actif !== false,
    heure: FORME_HEURE.test(r.heure || '') ? r.heure : HEURE_PAR_DEFAUT,
  };
}

/** AAAA-MM-JJ d'une date, dans le fuseau du téléphone (celui des dates de révision : un jour). */
function jourDe(date) {
  const d2 = (n) => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${d2(date.getMonth() + 1)}-${d2(date.getDate())}`;
}

/** Les mots dus le jour de `date` si l'on ne révise pas d'ici là. */
export function motsDus(mots, date) {
  const jour = jourDe(date);
  let aRevoir = 0;
  let aRafraichir = 0;
  for (const m of mots) {
    const s = statut(m);
    if (s === 'a revoir') aRevoir++;
    else if (s === 'a rafraichir') aRafraichir++;
    else if (s === 'acquis' && m.progression?.prochaine_revision && m.progression.prochaine_revision <= jour) aRafraichir++;
  }
  return { aRevoir, aRafraichir };
}

/** Le texte de la notification : « 12 mots à rafraîchir », « 3 mots à revoir et 12 à rafraîchir ». */
export function texteRappel({ aRevoir, aRafraichir }) {
  const mots = (n) => `${n.toLocaleString('fr-FR')} mot${n > 1 ? 's' : ''}`;
  if (aRevoir && aRafraichir) return `${mots(aRevoir)} à revoir et ${aRafraichir.toLocaleString('fr-FR')} à rafraîchir`;
  return aRevoir ? `${mots(aRevoir)} à revoir` : `${mots(aRafraichir)} à rafraîchir`;
}

function objectifAtteint(serie) {
  return Boolean(serie) && serie.aujourdhui >= serie.objectif;
}

/** Efface nos rappels en attente (un identifiant sans rappel est ignoré par le greffon). */
function effacer() {
  const notifications = Array.from({ length: JOURS_PLANIFIES }, (_, i) => ({ id: PREMIER_ID + i }));
  return greffon(GREFFON, 'cancel', { notifications });
}

/**
 * Vrai si le téléphone permet d'afficher des notifications ; la demande,
 * sinon, une fois le formulaire des publicités passé (deux fenêtres l'une
 * sur l'autre, au premier lancement, ce serait trop). Android ne la
 * reproposera plus après deux refus : il répond alors « denied ».
 */
async function permis() {
  const { display } = await greffon(GREFFON, 'checkPermissions');
  if (display === 'granted') return true;
  if (display === 'denied') return false;
  await consentementRegle();
  const r = await greffon(GREFFON, 'requestPermissions');
  return r.display === 'granted';
}

/** Rend 'hors-application', 'sans-compte', 'inactif', 'refuse' ou le nombre de rappels posés. */
async function planifier() {
  if (!estApplication()) return 'hors-application';
  await effacer();
  const d = donnees();
  if (!d.utilisateur) return 'sans-compte';
  const { actif, heure } = reglageRappel();
  if (!actif) return 'inactif';
  if (!(await permis())) return 'refuse';
  const [h, mn] = heure.split(':').map(Number);
  const maintenant = new Date();
  const notifications = [];
  for (let i = 0; i < JOURS_PLANIFIES; i++) {
    const quand = new Date(maintenant.getFullYear(), maintenant.getMonth(), maintenant.getDate() + i, h, mn);
    if (quand <= maintenant) continue;
    if (i === 0 && objectifAtteint(d.serie)) continue;
    const dus = motsDus(d.mots, quand);
    if (!dus.aRevoir && !dus.aRafraichir) continue;
    notifications.push({
      id: PREMIER_ID + i,
      title: 'Nihonjo',
      body: texteRappel(dus),
      smallIcon: ICONE,
      autoCancel: true,
      schedule: { at: quand.toISOString(), allowWhileIdle: true },
    });
  }
  if (notifications.length) await greffon(GREFFON, 'schedule', { notifications });
  return notifications.length;
}

let file = Promise.resolve();

/**
 * Replanifie les rappels d'après la copie en mémoire (mots, série, réglage).
 * Les appels passent un à un ; une erreur du greffon ne remonte pas (le
 * rappel est un plus) mais rend 'erreur'.
 */
export function planifierRappels() {
  file = file.then(planifier).catch((e) => {
    console.warn('Rappels :', e);
    return 'erreur';
  });
  return file;
}

/** Plus de compte sur ce téléphone (déconnexion, suppression) : plus de rappel. */
export function annulerRappels() {
  if (!estApplication()) return Promise.resolve();
  file = file.then(effacer).catch((e) => console.warn('Rappels :', e));
  return file;
}

// L'application passe en arrière-plan : la série relue (les réponses depuis
// le dernier accueil comptent pour l'objectif), puis les rappels refaits.
document.addEventListener('visibilitychange', () => {
  if (document.visibilityState !== 'hidden' || !estApplication() || !donnees().utilisateur) return;
  appeler('serie', undefined, { silencieux: true }).then(majSerie).catch(() => {}).finally(planifierRappels);
});

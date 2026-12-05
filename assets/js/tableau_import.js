// Lire un tableau collé ou choisi (BL-031, 02/12/2026) : un texte à colonnes
// copié d'un tableur (Excel, LibreOffice, Google Sheets : tabulations), un
// fichier .csv / .tsv, ou un paquet Anki exporté en « Notes en texte brut »
// (lignes d'en-tête `#separator:tab`, `#html:true`, `#tags column:N`…).
//
// Aucun import : le module se teste sous Node (`node tests/tableau_import_test.mjs`).
// Pas de bibliothèque CSV : le besoin tient en une quarantaine de lignes
// (guillemets doublés, retours à la ligne dans une cellule) et le front n'a
// pas d'étape de compilation (contexte.md, « Contraintes de la pile »).
//
// Le parcours : `lireTableau(texte)` découpe et devine le rôle de chaque
// colonne ; l'écran (`vues/importer.js`) laisse corriger ces rôles ;
// `entreesDuTableau(tableau, roles, entete)` en fait des entrées au format de
// la page d'import ({ fr, kana, kanji, romaji, contexte, thematiques },
// et exemple / exemple_fr quand une colonne les donne), que
// `verifierEntrees` contrôle comme une liste JSON.

/** Les rôles possibles d'une colonne, dans l'ordre du menu. */
export const ROLES = [
  ['', 'ne pas importer'],
  ['fr', 'français'],
  ['kana', 'kana (lecture)'],
  ['kanji', 'kanji'],
  ['romaji', 'rōmaji'],
  ['contexte', 'contexte'],
  ['exemple', 'phrase d’exemple'],
  ['exemple_fr', 'traduction de l’exemple'],
  ['thematiques', 'thèmes'],
];

const KANA_SEUL = /^[぀-ゟ゠-ヿㇰ-ㇿー・〜～\s、。！？!?（）()]+$/u;
const IDEOGRAMME = /[㐀-䶿一-鿿豈-﫿々〆ヶ]/u;
const ROMAJI = /^[a-zA-ZāīūēōĀĪŪĒŌâîûêôÂÎÛÊÔ' .\-]+$/u;
const LATIN = /[a-zA-ZÀ-ÿ]/u;

// Noms de colonnes reconnus sur une première ligne d'en-tête.
const NOMS = {
  fr: ['fr', 'francais', 'français', 'sens', 'traduction', 'french', 'meaning', 'definition', 'définition', 'back', 'verso'],
  kana: ['kana', 'hiragana', 'katakana', 'lecture', 'reading', 'furigana', 'yomi', 'よみ', 'かな'],
  kanji: ['kanji', 'japonais', 'japanese', 'expression', 'word', 'mot', 'front', 'recto', '漢字'],
  romaji: ['romaji', 'rōmaji', 'romanji', 'transcription'],
  contexte: ['contexte', 'context', 'note', 'notes', 'remarque', 'remarques'],
  exemple: ['exemple', 'exemples', 'phrase', 'phrase d’exemple', "phrase d'exemple", 'example', 'sentence', '例文'],
  exemple_fr: ['exemple_fr', 'traduction exemple', 'traduction de l’exemple', "traduction de l'exemple", 'traduction_exemple', 'traduction de la phrase', 'sentence translation'],
  thematiques: ['theme', 'thème', 'themes', 'thèmes', 'thematiques', 'thématiques', 'tags', 'etiquettes', 'étiquettes', 'catégorie', 'categorie'],
};

const SEPARATEURS_ANKI = { tab: '\t', comma: ',', semicolon: ';', pipe: '|', colon: ':', space: ' ' };
const NOM_SEPARATEUR = { '\t': 'des tabulations', ';': 'des points-virgules', ',': 'des virgules', '|': 'des barres verticales', ':': 'des deux-points', ' ': 'des espaces' };

/**
 * Découpe un texte CSV avec ce séparateur (guillemets doublés, retours à la ligne dans une cellule).
 * `numeros`, s'il est donné, reçoit pour chaque ligne gardée le numéro (dès 1) de la ligne du texte où elle commence.
 */
export function decouper(texte, sep, numeros = null) {
  const lignes = [];
  let ligne = [];
  let cellule = '';
  let entreGuillemets = false;
  let numero = 1; // la ligne du texte où l'on est
  let debut = 1; // la ligne du texte où commence la ligne du tableau en cours
  const finir = () => {
    ligne.push(cellule);
    if (ligne.some((x) => x.trim() !== '')) { lignes.push(ligne); if (numeros) numeros.push(debut); }
    ligne = []; cellule = '';
  };
  for (let i = 0; i < texte.length; i++) {
    const c = texte[i];
    if (entreGuillemets) {
      if (c === '"' && texte[i + 1] === '"') { cellule += '"'; i++; }
      else if (c === '"') entreGuillemets = false;
      else {
        if (c === '\n' || (c === '\r' && texte[i + 1] !== '\n')) numero++;
        cellule += c;
      }
    } else if (c === '"' && cellule.trim() === '') { cellule = ''; entreGuillemets = true; }
    else if (c === sep) { ligne.push(cellule); cellule = ''; }
    else if (c === '\n' || c === '\r') {
      if (c === '\r' && texte[i + 1] === '\n') i++;
      finir();
      numero++; debut = numero;
    } else cellule += c;
  }
  finir();
  return lignes;
}

/** Le séparateur qui donne le plus souvent le même nombre (≥ 2) de colonnes. */
function devinerSeparateur(texte) {
  const echantillon = texte.split(/\r?\n/).filter((l) => l.trim()).slice(0, 30).join('\n');
  let meilleur = null;
  for (const sep of ['\t', ';', ',', '|']) {
    const lignes = decouper(echantillon, sep);
    if (!lignes.length) continue;
    const comptes = new Map();
    lignes.forEach((l) => comptes.set(l.length, (comptes.get(l.length) || 0) + 1));
    const [n, fois] = [...comptes].sort((a, b) => b[1] - a[1])[0];
    if (n < 2 || fois / lignes.length < 0.8) continue;
    if (!meilleur || fois > meilleur.fois) meilleur = { sep, fois };
  }
  return meilleur && meilleur.sep;
}

/** Retire le HTML d'un champ Anki (`<br>`, `<div>`, `&nbsp;`…). */
function sansHtml(v) {
  if (!/[<&]/.test(v)) return v;
  return v
    .replace(/<br\s*\/?>|<\/div>|<\/p>/gi, ' ')
    .replace(/<[^>]+>/g, '')
    .replace(/&nbsp;/g, ' ').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#39;|&apos;/g, "'")
    .replace(/&#(\d+);/g, (_, n) => String.fromCodePoint(Number(n)))
    .replace(/&#x([0-9a-f]+);/gi, (_, n) => String.fromCodePoint(parseInt(n, 16)))
    .replace(/&amp;/g, '&')
    .replace(/\s+/g, ' ')
    .trim();
}

const clefNom = (v) => v.trim().toLowerCase().replace(/[\s_\-:]+/g, '');
function roleDuNom(v) {
  const c = clefNom(v);
  if (!c) return null;
  const trouve = Object.entries(NOMS).find(([, noms]) => noms.some((n) => clefNom(n) === c));
  return trouve ? trouve[0] : null;
}

/** Devine le rôle de chaque colonne d'après son contenu (sauf celles déjà fixées). */
function devinerRoles(lignes, nb, fixes) {
  const roles = [...fixes];
  const pris = new Set(roles.filter(Boolean));
  const part = (j, test) => {
    const cellules = lignes.map((l) => (l[j] || '').trim()).filter(Boolean);
    return cellules.length ? cellules.filter(test).length / cellules.length : 0;
  };
  const libres = () => [...Array(nb).keys()].filter((j) => roles[j] === undefined);
  const donner = (j, role) => { roles[j] = role; if (role) pris.add(role); };
  // Le japonais d'abord : c'est ce qui se reconnaît le mieux.
  libres().forEach((j) => {
    if (!pris.has('kana') && part(j, (v) => KANA_SEUL.test(v)) >= 0.8) donner(j, 'kana');
  });
  libres().forEach((j) => {
    if (!pris.has('kanji') && part(j, (v) => IDEOGRAMME.test(v)) >= 0.3) donner(j, 'kanji');
  });
  // Puis le latin : la première colonne est le français, une suivante en rōmaji pur le rōmaji.
  libres().forEach((j) => {
    if (part(j, (v) => LATIN.test(v)) < 0.5) return;
    if (!pris.has('fr')) donner(j, 'fr');
    else if (!pris.has('romaji') && part(j, (v) => ROMAJI.test(v)) >= 0.9) donner(j, 'romaji');
    else if (!pris.has('contexte')) donner(j, 'contexte');
  });
  return [...Array(nb).keys()].map((j) => roles[j] || '');
}

/**
 * Lit un texte à colonnes. Renvoie null si ce n'en est pas un (une seule
 * colonne, ou un nombre de colonnes qui change d'une ligne à l'autre).
 * @returns {null | { lignes: string[][], numeros: number[], colonnes: number, separateur: string, nomSeparateur: string, anki: boolean, entete: boolean, roles: string[], themesParEspaces: number[] }}
 */
export function lireTableau(texte) {
  let t = String(texte || '').replace(/^﻿/, '');
  // Les lignes d'en-tête d'un export Anki (2.1.55 et après).
  let sep = null;
  let html = false;
  const fixes = [];
  const themesParEspaces = [];
  let anki = false;
  let lignesAnki = 0; // les lignes « # » retirées : les numéros de ligne restent ceux du texte collé
  const lignesTexte = t.split(/\r?\n/);
  while (lignesTexte.length && /^#[a-z ]+:/i.test(lignesTexte[0])) {
    const [cle, valeur] = lignesTexte.shift().slice(1).split(/:(.*)/s).map((x) => x.trim());
    const cleN = cle.toLowerCase();
    anki = true;
    lignesAnki++;
    if (cleN === 'separator') sep = SEPARATEURS_ANKI[valeur.toLowerCase()] || (valeur.length === 1 ? valeur : null);
    else if (cleN === 'html') html = valeur.toLowerCase() === 'true';
    else if (/ column$/.test(cleN)) {
      const j = Number(valeur) - 1;
      if (j >= 0) {
        fixes[j] = cleN === 'tags column' ? 'thematiques' : '';
        if (cleN === 'tags column') themesParEspaces.push(j);
      }
    }
  }
  t = lignesTexte.join('\n');
  if (!t.trim()) return null;
  sep = sep || devinerSeparateur(t);
  if (!sep) return null;
  const numeros = [];
  let lignes = decouper(t, sep, numeros).map((l) => l.map((v) => (html || /<\/?[a-z][^>]*>/i.test(v) ? sansHtml(v) : v).trim()));
  const colonnes = Math.max(...lignes.map((l) => l.length));
  if (colonnes < 2) return null;
  lignes = lignes.map((l) => (l.length < colonnes ? [...l, ...Array(colonnes - l.length).fill('')] : l));

  // Une première ligne faite de noms de colonnes connus est un en-tête.
  const nomsEntete = lignes[0].map(roleDuNom);
  const entete = !anki && nomsEntete.filter(Boolean).length >= 2;
  if (entete) nomsEntete.forEach((r, j) => { if (r && fixes[j] === undefined) fixes[j] = r; });
  const roles = devinerRoles(entete ? lignes.slice(1) : lignes, colonnes, fixes);
  return { lignes, colonnes, separateur: sep, nomSeparateur: NOM_SEPARATEUR[sep] || `« ${sep} »`, anki, entete, roles, themesParEspaces, numeros: numeros.map((n) => n + lignesAnki) };
}

// Variantes dans une cellule : « thé / thé vert », 「ねこ、ネコ」.
const variantes = (v) => v.split(/\s*[\/／、；]\s*/).map((x) => x.trim()).filter(Boolean);

/** Furigana à la façon d'Anki : « 日本[にほん]語[ご] » → le kanji et la lecture. */
function furigana(v) {
  if (!/\[[^\]]+\]/.test(v)) return null;
  return {
    kanji: v.replace(/\[[^\]]*\]/g, '').replace(/\s+/g, ''),
    kana: v.replace(/\s*[^\s[\]]*?([㐀-䶿一-鿿々〆ヶ]+)\[([^\]]+)\]/gu, (m, _k, lecture) => m.slice(0, m.indexOf(_k)).trim() + lecture).replace(/\s+/g, ''),
  };
}

/**
 * Les entrées d'import d'un tableau, selon les rôles choisis.
 * @returns {{ n: number, entree: object }[]} n = numéro de ligne dans le texte collé (en-tête compris)
 */
export function entreesDuTableau(tableau, roles, entete) {
  const debut = entete ? 1 : 0;
  return tableau.lignes.slice(debut).map((ligne, i) => {
    const e = { fr: [], kana: [], kanji: [], romaji: [], contexte: '', thematiques: [] };
    ligne.forEach((v, j) => {
      const role = roles[j];
      if (!role || !v) return;
      if (role === 'contexte') { e.contexte = e.contexte ? `${e.contexte} ; ${v}` : v; return; }
      // BL-049 : la phrase d'exemple et sa traduction, posées seulement si la colonne en donne une.
      if (role === 'exemple' || role === 'exemple_fr') { e[role] = e[role] ? `${e[role]} ${v.trim()}` : v.trim(); return; }
      if (role === 'thematiques') {
        const sep = tableau.themesParEspaces.includes(j) ? /[\s,;\/、]+/ : /\s*[,;\/、]\s*/;
        e.thematiques.push(...v.split(sep).map((x) => x.replace(/::/g, ' ').trim()).filter(Boolean));
        return;
      }
      if (role === 'kanji') {
        variantes(v).forEach((x) => {
          const f = furigana(x);
          if (f) { e.kanji.push(f.kanji); e.kana.push(f.kana); }
          else if (!IDEOGRAMME.test(x) && KANA_SEUL.test(x)) e.kana.push(x); // un mot sans kanji, dans la colonne des kanji
          else e.kanji.push(x);
        });
        return;
      }
      e[role].push(...variantes(v));
    });
    return { n: tableau.numeros[i + debut], entree: e };
  });
}

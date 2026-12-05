// « Importer des mots » (#/importer, 23/10/2026) : une page qui s'explique
// d'elle-même, en trois étapes.
//   1. Préparer la liste — un texte à donner à une IA (quelques champs à
//      remplir : sujet, nombre, précisions, thème — ou, depuis BL-048, la
//      photo d'une page de manuel : nom du manuel, leçon), ou le format à la main ;
//   2. La coller (ou choisir un fichier .json) — lue et vérifiée tout de
//      suite : combien de mots prêts, lesquels sont incomplets et pourquoi,
//      lesquels existent déjà, un aperçu ;
//   3. La ranger — toujours dans « Mes mots » (imposé aussi par le serveur),
//      et dans les chapitres du compte choisis, ou un nouveau chapitre.
// L'envoi passe par `import.mots` (Depot::importerMots).
// Depuis le 02/12/2026 (BL-031), l'étape 2 lit aussi un tableau (copié d'un
// tableur, .csv / .tsv, export texte d'Anki) : `tableau_import.js` le découpe
// et devine les colonnes, un bloc `[data-colonnes]` laisse dire laquelle
// contient quoi.

import { appeler } from '../api.js';
import { donnees, recharger, estAdmin, chapitreMesMots, chapitresDuCompte, cocherSeulement } from '../etat.js';
import { naviguer } from '../routeur.js';
import { choisirFichierTexte, echapper, libelleChapitre, majuscule, normaliser, pluriel, telechargerJson } from '../utils.js';
import { icone } from '../icones.js';
import { segments } from '../composants.js';
import { tenter, toast } from '../ui.js';
import { appliquerProgression, exporterMots, mesMots } from '../echanges.js';
import { ROLES, entreesDuTableau, lireTableau } from '../tableau_import.js';

const MAX_MOTS = 5000; // Depot::MAX_LOT
const KANA = /^[぀-ゟ゠-ヿㇰ-ㇿー・〜～\s、。！？!?（）()]+$/u;

// ---------------------------------------------------------------------
// Le texte à donner à une IA
// ---------------------------------------------------------------------

/**
 * Les morceaux du texte : `{ t }` texte fixe, `{ v, vide }` valeur d'un champ (surlignée).
 * Deux variantes (BL-048) : `source` « sujet » (une liste sur un thème) ou
 * « photo » (la photo d'une page de vocabulaire d'un manuel, jointe par
 * l'utilisateur à SON IA : aucune IA côté serveur, aucune image envoyée à
 * Nihonjo). Le format demandé est le même.
 */
function morceauxPrompt({ source = 'sujet', sujet, nombre, precisions, theme, manuel, lecon }) {
  const champ = (v, vide) => ({ v: String(v || '').trim(), vide });
  const precis = String(precisions || '').trim() ? [{ t: '\nPrécisions : ' }, champ(precisions, '')] : [];
  const debut = source === 'photo' ? [
    { t: 'Tu es professeur de japonais. Je joins la photo d’une page de vocabulaire de mon manuel de japonais (Genki, Minna no Nihongo, Marugoto, Assimil…). Relève les mots de vocabulaire de cette page pour une application de révision.\n\nManuel : ' },
    champ(manuel, '[le nom du manuel]'),
    { t: '\nLeçon : ' },
    champ(lecon, '[le numéro de la leçon]'),
    ...precis,
    { t: `

Consignes pour la photo :
- Relève TOUS les mots de vocabulaire de la page, dans l'ordre où ils apparaissent ; ignore les titres, les consignes et les numéros de page.
- Recopie l'écriture japonaise telle qu'elle est imprimée (kanji et kana) ; si le manuel ne donne que les kana, mets "kanji": [].
- Traduis le sens en français, même si le manuel l'explique dans une autre langue (l'anglais, par exemple).
- Si un mot est illisible sur la photo, laisse-le de côté plutôt que de le deviner.` },
  ] : [
    { t: 'Tu es professeur de japonais. Prépare une liste de vocabulaire japonais pour une application de révision.\n\nSujet : ' },
    champ(sujet, '[votre sujet]'),
    { t: '\nNombre de mots : environ ' },
    champ(nombre, '30'),
    ...precis,
  ];
  return [
    ...debut,
    { t: `

Réponds UNIQUEMENT avec du JSON valide, sans aucun texte avant ni après, de cette forme :
{
  "mots": [
    {
      "fr": ["le sens en français"],
      "kanji": ["l'écriture en kanji, s'il y en a une"],
      "kana": ["la lecture en hiragana ou en katakana"],
      "romaji": ["la lecture en rōmaji (Hepburn)"],
      "contexte": "une précision courte, ou une chaîne vide",
      "exemple": "une phrase courte et simple qui emploie le mot, en japonais, ou une chaîne vide",
      "exemple_fr": "la traduction en français de cette phrase, ou une chaîne vide",
      "thematiques": ["` },
    champ(theme, 'un thème'),
    { t: `"]
    }
  ]
}

Règles :
- "fr" est obligatoire, ainsi que "kanji" ou "kana" (au moins l'un des deux).
- Un mot qui ne s'écrit pas en kanji (un nom en katakana, par exemple) : "kanji": [].
- Dans chaque liste, la forme la plus courante en premier ; d'autres variantes seulement si elles sont vraiment usitées.
- "kana" ne contient que des kana (pas de rōmaji, pas de kanji).
- "exemple" : une phrase de niveau débutant, juste et naturelle ; "exemple_fr" la traduit.
- Vérifie chaque lecture ; pas de mot inventé, pas de doublon.

Exemple de deux éléments :
{ "fr": ["chat"], "kanji": ["猫"], "kana": ["ねこ"], "romaji": ["neko"], "contexte": "", "exemple": "猫が好きです。", "exemple_fr": "J'aime les chats.", "thematiques": ["animal"] }
{ "fr": ["Pikachu"], "kanji": [], "kana": ["ピカチュウ"], "romaji": ["Pikachū"], "contexte": "Pokémon n° 25", "exemple": "", "exemple_fr": "", "thematiques": ["pokémon"] }` },
  ];
}

export function textePrompt(valeurs) {
  return morceauxPrompt(valeurs).map((m) => ('t' in m ? m.t : (m.v || m.vide))).join('');
}

function htmlPrompt(valeurs) {
  return morceauxPrompt(valeurs).map((m) => ('t' in m
    ? echapper(m.t)
    : `<mark class="${m.v ? '' : 'a-remplir'}">${echapper(m.v || m.vide)}</mark>`)).join('');
}

// ---------------------------------------------------------------------
// Lire ce qui est collé : tolérant sur la forme, précis sur les erreurs
// ---------------------------------------------------------------------

function liste(v) {
  if (v === undefined || v === null) return [];
  const brut = Array.isArray(v) ? v : (typeof v === 'string' ? v.split('&&') : [v]);
  return [...new Set(brut.filter((x) => typeof x === 'string' || typeof x === 'number').map((x) => String(x).trim()).filter(Boolean))];
}

/** Un champ texte libre : une chaîne (ou un nombre), sinon vide. */
function texte(v) {
  return typeof v === 'string' || typeof v === 'number' ? String(v).trim() : '';
}

function premier(e, ...cles) {
  const cle = cles.find((c) => e[c] !== undefined && e[c] !== null);
  return cle === undefined ? undefined : e[cle];
}

function signature(fr, kana, kanji) {
  const prep = (l, min) => [...l].map((v) => (min ? v.trim().toLowerCase() : v.trim())).sort();
  return JSON.stringify([prep(fr, true), prep(kana, false), prep(kanji, false)]);
}

/**
 * Lit le texte collé (réponse d'IA, fichier) : accepte les « ```json »
 * autour, du texte avant ou après, un tableau seul ou { "mots": [...] },
 * les noms de champs « humains » (kanji, kana, romaji, contexte, themes) et
 * ceux des exports (jp_kanji, jp_kana, jp_romaji, context, thematiques).
 * @returns {{ erreur?: string, mots?: object[], problemes?: {n:number, quoi:string}[], avertissements?: {n:number, quoi:string}[], doublons?: number, deja?: number }}
 */
export function lireListe(texte, themeParDefaut = '') {
  let t = String(texte || '').trim();
  if (!t) return {};
  t = t.replace(/^```[a-z]*\s*/i, '').replace(/```\s*$/, '').trim();
  const debut = t.search(/[[{]/);
  const fin = Math.max(t.lastIndexOf('}'), t.lastIndexOf(']'));
  if (debut === -1 || fin < debut) return { erreur: 'Aucune liste trouvée : collez du JSON (qui commence par { ou [), ou un tableau d’au moins deux colonnes (copié d’un tableur, ou exporté d’Anki).' };
  let donneesLues;
  try {
    donneesLues = JSON.parse(t.slice(debut, fin + 1));
  } catch (e) {
    return { erreur: `Ce n'est pas du JSON valide (${e.message}). Souvent : une virgule en trop ou un guillemet manquant. Redemandez à l'IA « uniquement du JSON valide ».` };
  }
  return { json: true, ...lireJson(donneesLues, themeParDefaut) };
}

function lireJson(donneesLues, themeParDefaut) {
  // Les deux autres fichiers de Nihonjo : on les reconnaît au lieu d'y lire des mots.
  if (donneesLues && donneesLues.type === 'nihonjo_progression' && Array.isArray(donneesLues.donnees)) {
    return { progression: donneesLues.donnees };
  }
  if (donneesLues && donneesLues.format === 'nihonjo_sauvegarde') {
    return { erreur: estAdmin()
      ? 'Ce fichier est une sauvegarde complète de la base : elle se restaure depuis le menu du compte (« Sauvegarde complète… »), pas ici.'
      : 'Ce fichier est une sauvegarde complète de la base : seul un administrateur peut la restaurer.' };
  }
  let entrees = Array.isArray(donneesLues) ? donneesLues : null;
  if (!entrees && donneesLues && typeof donneesLues === 'object') {
    entrees = Array.isArray(donneesLues.mots) ? donneesLues.mots
      : Object.values(donneesLues).find((v) => Array.isArray(v) && v.some((x) => x && typeof x === 'object'));
  }
  if (!entrees) return { erreur: 'Le JSON ne contient pas de liste de mots : il faut { "mots": [ … ] }.' };
  return verifierEntrees(entrees.map((entree, i) => ({ n: i + 1, entree })), themeParDefaut);
}

/**
 * Lit un texte qui n'est pas du JSON comme un tableau (BL-031). `colonnes`
 * = les choix de l'écran ({ roles, entete }) ; sans eux, ceux devinés.
 * @returns {null | object} null si ce n'est pas un tableau ; sinon le résultat de `verifierEntrees`, avec `tableau`
 */
export function lireListeTableau(texte, themeParDefaut = '', colonnes = null) {
  const tableau = lireTableau(texte);
  if (!tableau) return null;
  const { roles, entete } = colonnes && colonnes.roles.length === tableau.colonnes ? colonnes : tableau;
  const base = { tableau, unite: 'ligne' };
  if (!roles.includes('fr')) return { ...base, erreur: 'Dites quelle colonne contient le français (ci-dessus).' };
  if (!roles.includes('kana') && !roles.includes('kanji')) return { ...base, erreur: 'Dites quelle colonne contient les kana ou les kanji (ci-dessus).' };
  return { ...base, ...verifierEntrees(entreesDuTableau(tableau, roles, entete), themeParDefaut) };
}

/**
 * Contrôle des entrées ({ n, entree }) venues d'un JSON ou d'un tableau.
 * @returns {{ erreur?: string, mots?: object[], problemes?: {n:number, quoi:string}[], avertissements?: {n:number, quoi:string}[], doublons?: number, deja?: number }}
 */
function verifierEntrees(entrees, themeParDefaut) {
  if (entrees.length > MAX_MOTS) return { erreur: `${entrees.length.toLocaleString('fr-FR')} mots : c'est plus que les ${MAX_MOTS.toLocaleString('fr-FR')} acceptés d'un coup. Coupez la liste.` };

  const existants = new Set(donnees().mots.map((m) => signature(m.fr, m.jp_kana, m.jp_kanji)));
  const vus = new Set();
  const mots = [];
  const problemes = [];
  const avertissements = [];
  let doublons = 0;
  let deja = 0;
  entrees.forEach(({ n, entree: e }) => {
    if (!e || typeof e !== 'object' || Array.isArray(e)) { problemes.push({ n, quoi: 'ce n’est pas un mot (un objet { … } attendu)' }); return; }
    const mot = {
      fr: liste(premier(e, 'fr', 'francais', 'français', 'sens')),
      jp_kanji: liste(premier(e, 'jp_kanji', 'kanji')),
      jp_kana: liste(premier(e, 'jp_kana', 'kana', 'hiragana', 'katakana')),
      jp_romaji: liste(premier(e, 'jp_romaji', 'romaji', 'rōmaji')),
      context: String(premier(e, 'context', 'contexte') ?? '').trim(),
      exemple: texte(premier(e, 'exemple')),
      exemple_fr: texte(premier(e, 'exemple_fr', 'traduction_exemple', 'exemple_traduction')),
      thematiques: liste(premier(e, 'thematiques', 'themes', 'thèmes', 'theme', 'thème')).map((x) => x.toLowerCase()),
      chapitres: liste(e.chapitres),
    };
    if (!mot.fr.length) { problemes.push({ n, quoi: 'il manque le français (« fr »)' }); return; }
    if (!mot.jp_kanji.length && !mot.jp_kana.length) { problemes.push({ n, quoi: `« ${mot.fr[0]} » : il faut des kana ou des kanji` }); return; }
    if (mot.jp_kana.some((k) => !KANA.test(k))) avertissements.push({ n, quoi: `« ${mot.fr[0]} » : le champ kana contient autre chose que des kana (${mot.jp_kana.join(', ')})` });
    if (!mot.thematiques.length && themeParDefaut.trim()) mot.thematiques = [themeParDefaut.trim().toLowerCase()];
    const sig = signature(mot.fr, mot.jp_kana, mot.jp_kanji);
    if (vus.has(sig)) { doublons++; return; }
    vus.add(sig);
    if (existants.has(sig)) deja++;
    mots.push(mot);
  });
  return { mots, problemes, avertissements, doublons, deja };
}

// ---------------------------------------------------------------------
// L'écran
// ---------------------------------------------------------------------

export function afficher(racine) {
  const admin = estAdmin();
  const etat = { cible: 'perso', choisis: new Set(), lu: {}, enCours: false, colonnes: null, cleColonnes: null };
  const valeurs = { source: 'sujet', sujet: '', nombre: '30', precisions: '', theme: '', manuel: '', lecon: '' };

  racine.innerHTML = `
    <div class="importer">
      <a class="lien-retour" href="#/lexique">${icone('retour')}Lexique</a>
      <header class="entete-vue">
        <h1>Importer des mots</h1>
        <p class="sous-titre">Ajoutez d'un coup toute une liste à votre compte : une page de votre manuel, un thème qui vous plaît, les Pokémon de la première génération… Trois étapes, et les mots sont à réviser.</p>
      </header>

      <ol class="etapes-import">
        <li class="feuille etape">
          <h2><span class="etape-numero" aria-hidden="true">1</span>Préparez la liste</h2>
          ${segments('source', [['sujet', 'Une liste sur un sujet'], ['photo', 'Une page de mon manuel']], 'sujet', 'D’où viennent les mots')}
          <p class="etape-aide" data-source-champs="sujet">Le plus simple : la demander à une IA (ChatGPT, Claude, Gemini…). Remplissez ces champs : le texte se complète. Copiez-le, collez-le dans l'IA, puis revenez à l'étape 2 avec sa réponse.</p>
          <p class="etape-aide" data-source-champs="photo" hidden>Prenez en photo une page de vocabulaire de votre manuel, quel qu'il soit (Genki, Minna no Nihongo, Marugoto, Assimil…). Remplissez ces champs, copiez le texte, puis donnez-le à une IA qui lit les images (ChatGPT, Claude, Gemini…) <b>avec la photo jointe</b>. Revenez à l'étape 2 avec sa réponse. Nihonjo ne voit jamais la photo.</p>
          <div class="grille-formulaire grille-prompt">
            <label class="champ champ-plein" data-source-champs="sujet"><span class="champ-libelle">Sujet de la liste</span>
              <input type="text" data-valeur="sujet" placeholder="les 151 Pokémon de la première génération"></label>
            <label class="champ" data-source-champs="sujet"><span class="champ-libelle">Nombre de mots</span>
              <input type="number" min="1" max="${MAX_MOTS}" inputmode="numeric" data-valeur="nombre" value="30"></label>
            <label class="champ" data-source-champs="photo" hidden><span class="champ-libelle">Nom du manuel</span>
              <input type="text" data-valeur="manuel" placeholder="Genki I"></label>
            <label class="champ" data-source-champs="photo" hidden><span class="champ-libelle">Numéro de la leçon</span>
              <input type="text" data-valeur="lecon" placeholder="3"></label>
            <label class="champ"><span class="champ-libelle">Thème donné à chaque mot</span>
              <input type="text" data-valeur="theme" placeholder="pokémon"></label>
            <label class="champ champ-plein"><span class="champ-libelle">Précisions (facultatif)</span>
              <input type="text" data-valeur="precisions" placeholder="leur nom japonais officiel, et leur numéro dans le contexte"></label>
          </div>
          <div class="prompt-ia">
            <pre class="prompt-texte" data-prompt tabindex="0" aria-label="Texte à donner à l'IA"></pre>
            <button type="button" class="bouton bouton-principal" data-copier>${icone('copier')}Copier le texte pour l'IA</button>
          </div>
          <details class="exemple-photo" data-source-champs="photo" hidden>
            <summary>Voir un exemple : de la photo au chapitre</summary>
            <ol class="exemple-photo-etapes">
              <li>
                <span class="exemple-photo-legende">1. La photo de la page, jointe au texte</span>
                <div class="page-manuel" role="img" aria-label="Une page de manuel inventée : leçon 3, les animaux, ねこ cat, いぬ dog, とり bird">
                  <p class="page-manuel-titre"><span lang="ja">第3課</span> Lesson 3 — Animals</p>
                  <ul>
                    <li><span lang="ja">ねこ 猫</span><span lang="en">cat</span></li>
                    <li><span lang="ja">いぬ 犬</span><span lang="en">dog</span></li>
                    <li><span lang="ja">とり 鳥</span><span lang="en">bird</span></li>
                  </ul>
                  <p class="page-manuel-pied">— 42 —</p>
                </div>
              </li>
              <li>
                <span class="exemple-photo-legende">2. La réponse de l'IA, à coller à l'étape 2</span>
                <pre class="prompt-texte">{ "mots": [
  { "fr": ["chat"], "kanji": ["猫"], "kana": ["ねこ"], "romaji": ["neko"], "contexte": "", "thematiques": ["animaux"] },
  { "fr": ["chien"], "kanji": ["犬"], "kana": ["いぬ"], "romaji": ["inu"], "contexte": "", "thematiques": ["animaux"] },
  { "fr": ["oiseau"], "kanji": ["鳥"], "kana": ["とり"], "romaji": ["tori"], "contexte": "", "thematiques": ["animaux"] }
] }</pre>
              </li>
              <li>
                <span class="exemple-photo-legende">3. Le chapitre créé à l'étape 3</span>
                <p class="exemple-photo-chapitre">${icone('dossier')}« Genki I — leçon 3 » : 3 mots, traduits en français</p>
              </li>
            </ol>
          </details>
          <details class="format-import">
            <summary>Ou écrire la liste soi-même : le format</summary>
            <p>Un fichier (ou un texte) JSON : <code>{ "mots": [ … ] }</code>, un objet par mot.</p>
            <table class="tableau-format">
              <thead><tr><th>champ</th><th>ce qu'il contient</th><th></th></tr></thead>
              <tbody>
                <tr><td><code>fr</code></td><td>le ou les sens en français ; le premier est posé en question</td><td>obligatoire</td></tr>
                <tr><td><code>kanji</code></td><td>l'écriture en kanji (<code>[]</code> s'il n'y en a pas)</td><td rowspan="2">au moins l'un des deux</td></tr>
                <tr><td><code>kana</code></td><td>la lecture en hiragana ou katakana</td></tr>
                <tr><td><code>romaji</code></td><td>la lecture en lettres latines</td><td>facultatif</td></tr>
                <tr><td><code>contexte</code></td><td>une précision (« registre familier »)</td><td>facultatif</td></tr>
                <tr><td><code>exemple</code></td><td>une phrase en japonais qui emploie le mot, montrée et lue après la réponse</td><td>facultatif</td></tr>
                <tr><td><code>exemple_fr</code></td><td>la traduction de cette phrase</td><td>facultatif</td></tr>
                <tr><td><code>thematiques</code></td><td>un ou plusieurs thèmes, pour filtrer</td><td>facultatif</td></tr>
              </tbody>
            </table>
            <p><b>Un tableau marche aussi</b> : collez des colonnes copiées d'un tableur (Excel, LibreOffice, Google Sheets), un fichier <code>.csv</code> ou <code>.tsv</code> (enregistré en UTF-8), ou un paquet Anki exporté en « Notes en texte brut ». Une colonne par champ ; dans une cellule, séparez les variantes par « / » (<code>thé / thé vert</code>). Vous direz à l'étape 2 quelle colonne contient quoi.</p>
            <p>Chaque champ peut être une liste (<code>["thé", "thé vert"]</code>) ou un simple texte. Les fichiers exportés par Nihonjo (« Exporter mes mots », en bas de cette page, ou « Exporter ce chapitre ») s'importent aussi, avec leurs chapitres. Un fichier de progression de l'ancienne version (« ma_progression_nihonjo_… ») est reconnu : sa progression s'applique à vos mots.</p>
            <button type="button" class="bouton bouton-secondaire bouton-petit" data-modele>${icone('telecharger')}Télécharger un modèle</button>
          </details>
        </li>

        <li class="feuille etape">
          <h2><span class="etape-numero" aria-hidden="true">2</span>Donnez-la à Nihonjo</h2>
          <p class="etape-aide">Collez ici la réponse de l'IA telle quelle (même avec du texte autour), des colonnes copiées d'un tableur, ou choisissez un fichier (<code>.json</code>, <code>.csv</code>, <code>.txt</code> exporté d'Anki). La liste est vérifiée tout de suite.</p>
          <textarea class="champ-json" data-json rows="7" spellcheck="false" placeholder='{ "mots": [ { "fr": ["chat"], "kanji": ["猫"], "kana": ["ねこ"] } ] }&#10;&#10;ou un tableau :  chat    猫    ねこ' aria-label="Liste de mots : JSON, ou tableau à colonnes"></textarea>
          <div class="actions actions-gauche">
            <button type="button" class="bouton bouton-secondaire" data-fichier>${icone('importer')}Choisir un fichier…</button>
            <button type="button" class="bouton bouton-discret" data-effacer>Effacer</button>
          </div>
          <div class="colonnes-import" data-colonnes hidden></div>
          <div class="verdict" data-verdict aria-live="polite"></div>
        </li>

        <li class="feuille etape">
          <h2><span class="etape-numero" aria-hidden="true">3</span>Rangez-les et importez</h2>
          ${admin ? segments('cible', [['perso', 'Dans mon compte'], ['cours', 'Dans le cours (tous les comptes)']], 'perso', 'Où') : ''}
          <p class="etape-aide" data-aide-chapitres></p>
          <div class="puces puces-compactes" data-chapitres role="group" aria-label="Chapitres où ranger les mots"></div>
          <label class="champ champ-nouveau-import"><span class="champ-libelle">Et dans un nouveau chapitre (facultatif)</span>
            <input type="text" data-nouveau placeholder="Pokémon 1G"></label>
          <div class="actions actions-gauche">
            <button type="button" class="bouton bouton-principal bouton-hero" data-importer disabled>${icone('importer')}<span class="bouton-hero-texte"><b data-libelle-importer>Importer</b><small data-detail-importer>Collez d'abord une liste à l'étape 2</small></span></button>
          </div>
          <div data-resultat></div>
        </li>
      </ol>

      <section class="feuille export-mots" aria-labelledby="titre-export">
        <p><strong id="titre-export">Dans l'autre sens.</strong> Téléchargez vos mots — ceux que vous avez ajoutés, et ceux du cours rangés dans vos chapitres — dans ce même format : pour les garder, les donner à quelqu'un, ou les retravailler avec une IA.</p>
        <button type="button" class="bouton bouton-secondaire" data-exporter-mots>${icone('telecharger')}Exporter mes mots</button>
      </section>
    </div>`;

  const $ = (sel) => racine.querySelector(sel);
  const zoneJson = $('[data-json]');

  // ----- étape 1 : le texte pour l'IA ------------------------------------
  const rendrePrompt = () => { $('[data-prompt]').innerHTML = htmlPrompt(valeurs); };
  // Une page de manuel nomme le chapitre (« Genki I — leçon 3 ») : le champ
  // de l'étape 3 est rempli tant que l'utilisateur n'y a pas écrit lui-même.
  const nomDuManuel = () => {
    const manuel = valeurs.manuel.trim();
    const lecon = valeurs.lecon.trim();
    const libelleLecon = /^\d+$/.test(lecon) ? `leçon ${lecon}` : lecon;
    return [manuel, libelleLecon].filter(Boolean).join(' — ').slice(0, 60);
  };
  const majNomChapitre = () => {
    const champ = $('[data-nouveau]');
    if (champ.dataset.touche) return;
    champ.value = valeurs.source === 'photo' ? nomDuManuel() : '';
    champ.placeholder = valeurs.source === 'photo' ? 'Genki I — leçon 3'
      : (valeurs.sujet.trim() ? majuscule(valeurs.sujet.trim()).slice(0, 60) : 'Pokémon 1G');
    majBouton();
  };
  racine.querySelector('.etape [name="source"]').closest('fieldset').addEventListener('change', (e) => {
    valeurs.source = e.target.value;
    // Montrer / cacher en place : rien n'est reconstruit sous le clic.
    racine.querySelectorAll('[data-source-champs]').forEach((el) => { el.hidden = el.dataset.sourceChamps !== valeurs.source; });
    rendrePrompt();
    majNomChapitre();
  });
  racine.querySelectorAll('[data-valeur]').forEach((champ) => champ.addEventListener('input', () => {
    valeurs[champ.dataset.valeur] = champ.value;
    rendrePrompt();
    if (champ.dataset.valeur === 'theme') verifier(); // le thème par défaut change l'aperçu
    if (['sujet', 'manuel', 'lecon'].includes(champ.dataset.valeur)) majNomChapitre();
  }));
  $('[data-copier]').addEventListener('click', async () => {
    const texte = textePrompt(valeurs);
    try {
      await navigator.clipboard.writeText(texte);
      const manque = valeurs.source === 'photo'
        ? (!valeurs.manuel.trim() ? '« [le nom du manuel] »' : !valeurs.lecon.trim() ? '« [le numéro de la leçon] »' : '')
        : (!valeurs.sujet.trim() ? '« [votre sujet] »' : '');
      toast(manque ? `Texte copié. Pensez à remplacer ${manque}.`
        : valeurs.source === 'photo' ? 'Texte copié : collez-le dans l’IA, avec la photo de la page.' : 'Texte copié : collez-le dans l’IA.', 'succes');
    } catch {
      // Presse-papiers refusé (page non sécurisée, navigateur ancien) : sélectionner le texte.
      const sel = window.getSelection();
      const r = document.createRange();
      r.selectNodeContents($('[data-prompt]'));
      sel.removeAllRanges();
      sel.addRange(r);
      toast('Copie automatique impossible : le texte est sélectionné, copiez-le (Ctrl+C).', 'erreur', 6000);
    }
  });
  $('[data-modele]').addEventListener('click', () => telechargerJson('modele_import_nihonjo.json', {
    mots: [
      { fr: ['chat'], kanji: ['猫'], kana: ['ねこ'], romaji: ['neko'], contexte: '', exemple: '猫が好きです。', exemple_fr: 'J’aime les chats.', thematiques: ['animal'] },
      { fr: ['Pikachu'], kanji: [], kana: ['ピカチュウ'], romaji: ['Pikachū'], contexte: 'Pokémon n° 25', thematiques: ['pokémon'] },
    ],
  }));

  // ----- étape 2 : lire et vérifier --------------------------------------
  const verifier = () => {
    let lu = lireListe(zoneJson.value, valeurs.theme);
    // Pas du JSON : peut-être un tableau (tableur, CSV, export Anki).
    const tableau = lu.erreur && !lu.json ? lireTableau(zoneJson.value) : null;
    if (tableau) {
      const cle = [tableau.separateur, tableau.colonnes, tableau.lignes[0].join('')].join('');
      // Les choix de colonnes survivent à une retouche du texte, pas à un autre tableau.
      if (cle !== etat.cleColonnes) {
        etat.cleColonnes = cle;
        etat.colonnes = { roles: [...tableau.roles], entete: tableau.entete };
        rendreColonnes(tableau);
      }
      lu = lireListeTableau(zoneJson.value, valeurs.theme, etat.colonnes);
    } else if (etat.cleColonnes) {
      etat.cleColonnes = null;
      $('[data-colonnes]').hidden = true;
      $('[data-colonnes]').innerHTML = '';
    }
    etat.lu = lu;
    rendreVerdict();
    majBouton();
  };
  // Le bloc « quelle colonne contient quoi » : construit une fois par tableau ;
  // un choix ne relance que la vérification (le menu n'est pas reconstruit).
  const rendreColonnes = (tableau) => {
    const zone = $('[data-colonnes]');
    const apercu = tableau.lignes.slice(0, 4);
    zone.hidden = false;
    zone.innerHTML = `
      <p class="etape-aide"><b>Un tableau de ${tableau.colonnes} colonnes</b>${tableau.anki ? ', exporté d’Anki' : ''}, séparées par ${echapper(tableau.nomSeparateur)}. Dites ce que contient chaque colonne :</p>
      <div class="colonnes-defiler">
        <table class="tableau-colonnes">
          <thead><tr>${tableau.roles.map((r, j) => `<th><select data-role="${j}" aria-label="Colonne ${j + 1}">${ROLES.map(([v, l]) => `<option value="${v}"${v === r ? ' selected' : ''}>${l}</option>`).join('')}</select></th>`).join('')}</tr></thead>
          <tbody>${apercu.map((l, i) => `<tr${i === 0 && etat.colonnes.entete ? ' class="ligne-entete"' : ''}>${l.map((v) => `<td lang="${/[぀-ヿ一-鿿]/u.test(v) ? 'ja' : 'fr'}">${echapper(v)}</td>`).join('')}</tr>`).join('')}</tbody>
        </table>
      </div>
      ${tableau.lignes.length > 4 ? `<p class="apercu-suite">… ${pluriel(tableau.lignes.length - 4, 'autre ligne', 'autres lignes')}.</p>` : ''}
      <label class="colonnes-entete"><input type="checkbox" data-entete${etat.colonnes.entete ? ' checked' : ''}> La première ligne donne les noms des colonnes : ne pas l'importer</label>`;
  };
  $('[data-colonnes]').addEventListener('change', (e) => {
    if (!etat.colonnes) return;
    const menu = e.target.closest('[data-role]');
    if (menu) etat.colonnes.roles[Number(menu.dataset.role)] = menu.value;
    if (e.target.matches('[data-entete]')) {
      etat.colonnes.entete = e.target.checked;
      $('[data-colonnes] tbody tr')?.classList.toggle('ligne-entete', e.target.checked);
    }
    verifier();
  });
  const rendreVerdict = () => {
    const v = $('[data-verdict]');
    const { erreur, mots, progression, problemes = [], avertissements = [], doublons = 0, deja = 0 } = etat.lu;
    zoneJson.classList.toggle('champ-faux', Boolean(erreur));
    if (erreur) {
      v.innerHTML = `<p class="verdict-ligne verdict-erreur">${icone('croix')}${echapper(erreur)}</p>`;
      return;
    }
    if (progression) {
      const travailles = progression.filter((e) => e && ['acquis', 'a revoir'].includes(e.etat)).length;
      v.innerHTML = `
        <p class="verdict-ligne verdict-ok">${icone('coche')}<b>Ce fichier est une progression de l'ancienne version</b> : ${pluriel(travailles, 'mot travaillé', 'mots travaillés')}. Elle s'applique aux mots de Nihonjo qui leur correspondent, sans jamais faire reculer un mot (un « acquis » reste acquis).</p>
        <div class="actions actions-gauche"><button type="button" class="bouton bouton-principal" data-appliquer-progression>${icone('coche')}Appliquer à mes mots</button></div>`;
      v.querySelector('[data-appliquer-progression]').addEventListener('click', (e) => {
        e.currentTarget.disabled = true;
        tenter(async () => {
          const r = await appliquerProgression(progression);
          v.innerHTML = `<p class="verdict-ligne verdict-ok">${icone('coche')}<b>Progression appliquée</b> : ${pluriel(r.acquis, 'nouvel acquis', 'nouveaux acquis')}, ${r.a_revoir} « à revoir » en plus${r.introuvables ? `, ${pluriel(r.introuvables, 'mot introuvable', 'mots introuvables')} dans Nihonjo` : ''}.</p>`;
        });
      });
      return;
    }
    if (!mots) { v.innerHTML = ''; return; }
    const lignes = [];
    lignes.push(mots.length
      ? `<p class="verdict-ligne verdict-ok">${icone('coche')}<b>${pluriel(mots.length, 'mot prêt', 'mots prêts')}</b>${deja ? `, dont ${deja} déjà dans Nihonjo (ils seront seulement rangés dans vos chapitres)` : ''}.</p>`
      : '<p class="verdict-ligne verdict-erreur">' + icone('croix') + 'Aucun mot utilisable dans cette liste.</p>');
    if (doublons) lignes.push(`<p class="verdict-ligne">${pluriel(doublons, 'doublon retiré', 'doublons retirés')} (même sens, mêmes kana et kanji).</p>`);
    const detail = (titre, items, classe) => (items.length ? `
      <details class="verdict-detail ${classe}"${items.length <= 3 ? ' open' : ''}><summary>${titre}</summary>
        <ul>${items.slice(0, 20).map((p) => `<li>${etat.lu.unite === 'ligne' ? 'ligne' : 'n°'} ${p.n} : ${echapper(p.quoi)}</li>`).join('')}${items.length > 20 ? `<li>… et ${items.length - 20} autres</li>` : ''}</ul>
      </details>` : '');
    lignes.push(detail(`${pluriel(problemes.length, 'élément ignoré', 'éléments ignorés')}`, problemes, 'verdict-ignores'));
    lignes.push(detail(`${pluriel(avertissements.length, 'point à vérifier', 'points à vérifier')} (importés quand même)`, avertissements, 'verdict-avertis'));
    if (mots.length) {
      lignes.push(`
        <table class="tableau-apercu">
          <caption>Aperçu</caption>
          <thead><tr><th>Français</th><th>Japonais</th><th>Rōmaji</th><th>Thèmes</th></tr></thead>
          <tbody>${mots.slice(0, 6).map((m) => `
            <tr><td>${echapper(m.fr.join(', '))}${m.context ? `<span class="contexte">${echapper(m.context)}</span>` : ''}</td>
              <td><span class="jp-principal" lang="ja">${echapper(m.jp_kanji[0] || m.jp_kana[0])}</span>${m.jp_kanji.length && m.jp_kana.length ? `<span class="jp-lecture" lang="ja">${echapper(m.jp_kana.join('、'))}</span>` : ''}</td>
              <td>${echapper(m.jp_romaji.join(', '))}</td>
              <td>${m.thematiques.map((t) => `<span class="etiquette etiquette-lecture">${echapper(majuscule(t))}</span>`).join('')}</td></tr>`).join('')}
          </tbody>
        </table>
        ${mots.length > 6 ? `<p class="apercu-suite">… et ${pluriel(mots.length - 6, 'autre mot', 'autres mots')}.</p>` : ''}`);
    }
    v.innerHTML = lignes.join('');
  };
  let delai = null;
  zoneJson.addEventListener('input', () => { clearTimeout(delai); delai = setTimeout(verifier, 250); });
  $('[data-fichier]').addEventListener('click', () => tenter(async () => {
    const texte = await choisirFichierTexte('.json,.csv,.tsv,.txt,application/json,text/csv,text/tab-separated-values,text/plain');
    if (texte === null) return;
    zoneJson.value = texte;
    verifier();
  }));
  $('[data-effacer]').addEventListener('click', () => { zoneJson.value = ''; verifier(); zoneJson.focus(); });

  // ----- étape 3 : où ranger, et importer ---------------------------------
  const rendreChapitres = () => {
    const surLeCours = etat.cible === 'cours';
    const mesMots = chapitreMesMots();
    const proposes = surLeCours
      ? donnees().chapitres.filter((c) => c.origine === 'cours')
      : chapitresDuCompte().filter((c) => c !== mesMots);
    $('[data-aide-chapitres]').textContent = surLeCours
      ? 'Les mots iront dans le cours, visibles par tous les comptes. Choisissez au moins un chapitre du cours, ou créez-en un.'
      : 'Ils vont toujours dans « Mes mots ». Rangez-les aussi dans vos autres chapitres, si vous voulez :';
    $('[data-chapitres]').innerHTML = [
      surLeCours ? '' : `<button type="button" class="puce puce-verrouillee" aria-pressed="true" aria-disabled="true" title="Tous vos mots y sont, toujours">${icone('cadenas')}${echapper(libelleChapitre(mesMots ? mesMots.id : 'mes_mots'))}</button>`,
      ...proposes.map((c) => `<button type="button" class="puce" aria-pressed="${etat.choisis.has(c.id)}" data-chapitre="${echapper(c.id)}">${echapper(libelleChapitre(c.id))}</button>`),
    ].join('') || '<span class="discret">Aucun chapitre : donnez un nom ci-dessous pour en créer un.</span>';
  };
  $('[data-chapitres]').addEventListener('click', (e) => {
    const b = e.target.closest('[data-chapitre]');
    if (!b) return;
    const id = b.dataset.chapitre;
    if (etat.choisis.has(id)) etat.choisis.delete(id); else etat.choisis.add(id);
    b.setAttribute('aria-pressed', String(etat.choisis.has(id)));
    majBouton();
  });
  racine.querySelector('.etape [name="cible"]')?.closest('fieldset')?.addEventListener('change', (e) => {
    etat.cible = e.target.value;
    etat.choisis.clear();
    rendreChapitres();
    majBouton();
  });
  $('[data-nouveau]').addEventListener('input', (e) => {
    // Vidé à la main : le nom du manuel peut de nouveau le remplir.
    if (e.target.value.trim()) e.target.dataset.touche = '1'; else delete e.target.dataset.touche;
    majBouton();
  });

  const majBouton = () => {
    const b = $('[data-importer]');
    const n = etat.lu.mots?.length || 0;
    const nouveau = $('[data-nouveau]').value.trim();
    const coursSansChapitre = etat.cible === 'cours' && !etat.choisis.size && !nouveau;
    b.disabled = etat.enCours || !n || coursSansChapitre;
    $('[data-libelle-importer]').textContent = n ? `Importer ${pluriel(n, 'mot')}` : 'Importer';
    const ou = etat.cible === 'cours'
      ? [...[...etat.choisis].map(libelleChapitre), ...(nouveau ? [nouveau] : [])]
      : ['Mes mots', ...[...etat.choisis].map(libelleChapitre), ...(nouveau ? [nouveau] : [])];
    $('[data-detail-importer]').textContent = etat.lu.progression ? 'Ce fichier est une progression : appliquez-la à l’étape 2'
      : !n ? 'Collez d’abord une liste à l’étape 2'
      : coursSansChapitre ? 'Choisissez un chapitre du cours'
        : `Dans ${ou.map((x) => `« ${x} »`).join(', ')}`;
  };

  $('[data-importer]').addEventListener('click', async () => {
    const { mots } = etat.lu;
    if (!mots?.length || etat.enCours) return;
    etat.enCours = true;
    majBouton();
    const nouveau = $('[data-nouveau]').value.trim();
    try {
      const r = await appeler('import.mots', {
        mots,
        mode: 'ajouter',
        cible: etat.cible,
        chapitres: [...etat.choisis],
        nouveau_chapitre: nouveau,
      });
      await recharger();
      rendreResultat(r);
      toast(`${pluriel(r.crees + r.fusionnes, 'mot importé', 'mots importés')}.`, 'succes');
    } catch (e) {
      toast(e.message, 'erreur', 7000);
    } finally {
      etat.enCours = false;
      majBouton();
    }
  });

  const rendreResultat = (r) => {
    const chapitreCree = r.chapitre;
    const cleRevision = chapitreCree || (etat.cible === 'cours' ? [...etat.choisis][0] : chapitreMesMots()?.id);
    const zone = $('[data-resultat]');
    zone.innerHTML = `
      <div class="resultat-import">
        <p class="verdict-ligne verdict-ok">${icone('coche')}<b>Import terminé.</b>
          ${pluriel(r.crees, 'nouveau mot', 'nouveaux mots')}, ${pluriel(r.fusionnes, 'déjà présent rangé', 'déjà présents rangés')}${r.ignores ? `, ${pluriel(r.ignores, 'ignoré', 'ignorés')}` : ''}.</p>
        <div class="actions actions-gauche">
          ${cleRevision ? `<button type="button" class="bouton bouton-principal" data-reviser>${icone('jouer')}Réviser ${chapitreCree ? `« ${echapper(libelleChapitre(chapitreCree))} »` : 'ces mots'}</button>` : ''}
          ${cleRevision ? `<button type="button" class="bouton bouton-secondaire" data-gerer>${icone('dossier')}Gérer le chapitre</button>` : ''}
          <button type="button" class="bouton bouton-discret" data-autre>Importer une autre liste</button>
        </div>
      </div>`;
    zone.querySelector('[data-reviser]')?.addEventListener('click', () => { cocherSeulement([cleRevision]); naviguer('reviser'); });
    zone.querySelector('[data-gerer]')?.addEventListener('click', () => { location.hash = `#/chapitres?chapitre=${encodeURIComponent(cleRevision)}`; });
    zone.querySelector('[data-autre]').addEventListener('click', () => {
      zoneJson.value = '';
      $('[data-nouveau]').value = '';
      etat.choisis.clear();
      zone.innerHTML = '';
      verifier();
      rendreChapitres();
      racine.querySelector('.etapes-import').scrollIntoView({ behavior: 'smooth' });
    });
    zone.querySelector('button').focus();
  };

  $('[data-exporter-mots]').addEventListener('click', () => exporterMots(mesMots()));

  rendrePrompt();
  rendreChapitres();
  majBouton();
  // La vérification part 250 ms après la dernière frappe : quitter la page
  // avant ne doit pas la laisser écrire dans l'écran suivant.
  return () => clearTimeout(delai);
}

// Essais de la lecture des tableaux de la page d'import (BL-031) :
//   node tests/tableau_import_test.mjs
// Le module n'importe rien : il se charge sous Node sans navigateur.
import { decouper, entreesDuTableau, lireTableau } from '../assets/js/tableau_import.js';

let echecs = 0;
function egal(attendu, obtenu, quoi) {
  const a = JSON.stringify(attendu);
  const o = JSON.stringify(obtenu);
  if (a === o) console.log(`  ok  ${quoi}`);
  else { echecs++; console.log(`ÉCHEC ${quoi}\n      attendu ${a}\n      obtenu  ${o}`); }
}
const entrees = (texte) => { const t = lireTableau(texte); return entreesDuTableau(t, t.roles, t.entete).map((x) => x.entree); };

// CSV : guillemets doublés, séparateur et retour à la ligne dans une cellule.
egal([['a', 'b, c', 'dit "oui"'], ['x', 'deux\nlignes', 'z']],
  decouper('a,"b, c","dit ""oui"""\nx,"deux\nlignes",z\n', ','), 'CSV : guillemets');

// Copié d'un tableur : tabulations, sans en-tête ; colonnes devinées.
let t = lireTableau('chat\t猫\tねこ\tneko\nchien\t犬\tいぬ\tinu\nmaison\t家\tいえ\tie\n');
egal({ sep: '\t', colonnes: 4, entete: false, roles: ['fr', 'kanji', 'kana', 'romaji'] },
  { sep: t.separateur, colonnes: t.colonnes, entete: t.entete, roles: t.roles }, 'tableur : colonnes devinées');

// CSV point-virgule avec en-tête nommé, variantes « / », mot sans kanji dans la colonne des kanji.
egal([
  { fr: ['thé', 'thé vert'], kana: ['ちゃ'], kanji: ['茶'], romaji: [], contexte: '', thematiques: ['boisson'] },
  { fr: ['télévision'], kana: ['テレビ'], kanji: [], romaji: [], contexte: 'familier', thematiques: ['maison', 'objet'] },
], entrees('Français;Kanji;Lecture;Thèmes;Notes\nthé / thé vert;茶;ちゃ;boisson;\ntélévision;テレビ;;maison, objet;familier\n'),
'CSV ; avec en-tête, variantes et thèmes');
egal(true, lireTableau('Français;Kanji;Lecture\nthé;茶;ちゃ').entete, 'en-tête reconnu');

// Colonnes « Exemple » et « Traduction exemple » (BL-049) : la phrase et sa traduction.
t = lireTableau('Français;Kana;Exemple;Traduction exemple\neau;みず;水をください。;De l’eau, s’il vous plaît.\n');
egal(['fr', 'kana', 'exemple', 'exemple_fr'], t.roles, 'en-tête : exemple et sa traduction');
egal([{ fr: ['eau'], kana: ['みず'], kanji: [], romaji: [], contexte: '', thematiques: [], exemple: '水をください。', exemple_fr: 'De l’eau, s’il vous plaît.' }],
  entreesDuTableau(t, t.roles, t.entete).map((x) => x.entree), 'exemple : la phrase entière, sans découpe des variantes');

// Export Anki « Notes en texte brut » : lignes #, HTML, étiquettes, furigana.
t = lireTableau('#separator:tab\n#html:true\n#tags column:3\n日本[にほん]語[ご]\tla langue <b>japonaise</b>&nbsp;\tlangue jlpt::n5\n食[た]べる\tmanger<br>\tverbe\n');
egal(['kanji', 'fr', 'thematiques'], t.roles, 'Anki : colonnes (étiquettes fixées par l’en-tête)');
egal([
  { fr: ['la langue japonaise'], kana: ['にほんご'], kanji: ['日本語'], romaji: [], contexte: '', thematiques: ['langue', 'jlpt n5'] },
  { fr: ['manger'], kana: ['たべる'], kanji: ['食べる'], romaji: [], contexte: '', thematiques: ['verbe'] },
], entreesDuTableau(t, t.roles, t.entete).map((x) => x.entree), 'Anki : HTML retiré, furigana lus, étiquettes séparées');

// Pas un tableau : une seule colonne, ou de la prose.
egal(null, lireTableau('chat\nchien\n'), 'une seule colonne : pas un tableau');
egal(null, lireTableau('Bonjour, voici ma liste.\nJe ne sais pas faire de tableau.\nMerci'), 'prose : pas un tableau');

// Numéros de ligne (en-tête compté).
t = lireTableau('fr,kana\nchat,ねこ\n,いぬ\n');
egal([2, 3], entreesDuTableau(t, t.roles, t.entete).map((x) => x.n), 'numéros de ligne du texte collé');
// Lignes « # » d'Anki, ligne vide, cellule sur deux lignes : le numéro reste celui du texte.
t = lireTableau('#separator:tab\n#html:false\n猫\tchat\n\n犬\t"chien\nfidèle"\n水\teau\n');
egal([3, 5, 7], entreesDuTableau(t, t.roles, t.entete).map((x) => x.n), 'numéros de ligne : Anki, ligne vide, cellule sur deux lignes');

if (echecs) { console.log(`\n${echecs} échec(s)`); process.exit(1); }
console.log('\nTout est bon.');

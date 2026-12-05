// Essais des données des kana (BL-056) :
//   node tests/syllabaires_test.mjs
// Le module n'importe rien : il se charge sous Node sans navigateur.
import { caracteres, memeLecture, toutesLesLignes } from '../assets/js/donnees/syllabaires.js';

let echecs = 0;
function egal(attendu, obtenu, quoi) {
  const a = JSON.stringify(attendu);
  const o = JSON.stringify(obtenu);
  if (a === o) console.log(`  ok  ${quoi}`);
  else { echecs++; console.log(`ÉCHEC ${quoi}\n      attendu ${a}\n      obtenu  ${o}`); }
}
const tous = (alphabet) => caracteres(toutesLesLignes().map((l) => l.id), alphabet);
const un = (glyphe) => [...tous('hira'), ...tous('kata')].find((c) => c.glyphe === glyphe);
const lecture = (glyphe) => memeLecture(un(glyphe)).sort();

// Même lecture AFFICHÉE : acceptés l'un pour l'autre, jamais leurres.
egal(['じ', 'ぢ'].sort(), lecture('じ'), 'じ et ぢ (« ji »)');
egal(['ズ', 'ヅ'].sort(), lecture('ヅ'), 'ズ et ヅ (« zu »)');
egal(['ウォ', 'ヲ'].sort(), lecture('ウォ'), 'ヲ et ウォ (« wo »)');
// Une lecture Kunrei acceptée en « lire » (チ = ti) ne fait pas de チ un ティ.
egal(['ティ'], lecture('ティ'), 'ティ seul pour « ti » (pas チ)');
egal(['トゥ'], lecture('トゥ'), 'トゥ seul pour « tu » (pas ツ)');
egal(['ディ'], lecture('ディ'), 'ディ seul pour « di » (pas ヂ)');
egal(['お'], lecture('お'), 'お seul pour « o » (pas を)');

// Les katakana étendus n'existent pas en hiragana.
egal(0, caracteres(['xf', 'xt'], 'hira').length, 'étendus seuls en hiragana : aucun caractère');
egal(['ファ', 'フィ', 'フェ', 'フォ'], caracteres(['xf'], 'deux').map((c) => c.glyphe), 'étendus en « les deux » : katakana seulement');

console.log(echecs ? `\n${echecs} échec(s).` : '\nAucun échec.');
process.exit(echecs ? 1 : 0);

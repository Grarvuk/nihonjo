"""Fabrique les fichiers d'import des chapitres « JLPT N5 » et « JLPT N4 » (BL-045).

    python outils/jlpt/generer_jlpt.py

Entrées (dans ce dossier) :
  - source/n5.csv, source/n4.csv : les listes de vocabulaire JLPT
    d'open-anki-jlpt-decks (Jamie Sinclair, licence MIT, source/LICENSE),
    elles-mêmes tirées des listes de Jonathan Waller (tanos.co.uk, CC BY).
    Seules les colonnes japonaises (expression, lecture) sont reprises ; le
    sens anglais n'a servi qu'à traduire.
  - fr_n5_*.txt, fr_n4_*.txt : la traduction française, une ligne par mot,
    « rang|sens 1;sens 2|codes de thèmes[|kanji;…|kana;…] ». Le rang est celui
    de la ligne dans le CSV (en-tête exclu). Le premier sens est celui posé en
    question. Les deux derniers champs, facultatifs, remplacent les écritures
    du CSV quand il les donne mal (« - » : aucune).

Sorties :
  - import_jlpt_n5.json, import_jlpt_n4.json : format « nihonjo_mots », à
    importer par la page « Importer une liste » → « Dans le cours »
    (doc_pour_agents/donnees_et_migration.md). JAMAIS par l'amorce
    (CLAUDE.md, règle 1).
  - relecture_jlpt_n5.csv, relecture_jlpt_n4.csv : la même chose en tableau
    (séparateur « ; », s'ouvre dans un tableur) pour la relecture de José.

Un mot que le cours a déjà (mêmes kana et mêmes kanji dans
api/amorce/vocabulaire_initial.json) est repris TEL QUEL (sens, lectures,
thèmes) : l'import le reconnaît (Depot::signature) et le range seulement dans
le chapitre JLPT au lieu d'en créer un double.
"""

import csv
import json
import re
import sys
from pathlib import Path

ICI = Path(__file__).resolve().parent
RACINE = ICI.parent.parent
AMORCE = RACINE / 'api' / 'amorce' / 'vocabulaire_initial.json'

# Clé = nom du chapitre du cours : libelleChapitre() l'affiche « JLPT N5 ».
NIVEAUX = {'n5': 'JLPT_N5', 'n4': 'JLPT_N4'}
CATEGORIE = 'JLPT'

# Codes de thèmes des fichiers de traduction → thèmes qui existent déjà dans le
# cours (skill vocabulaire-nihonjo : ne pas en créer de nouveaux).
THEMES = {
    'v': 'verbe', 'a': 'adjectif', 'd': 'adverbe', 't': 'temps', 'l': 'lieu',
    'o': 'objet', 'n': 'nourriture', 'b': 'boisson', 'f': 'famille',
    'p': 'personne', 'c': 'corps', 's': 'santé', 'x': 'expression',
    'k': 'compteur', 'm': 'nombre', 'z': 'nature', 'w': 'météo',
    'r': 'transport', 'e': 'études', 'q': 'question', 'g': 'grammaire',
    'u': 'couleur', 'h': 'vêtement', 'j': 'loisir', 'y': 'sport',
    'i': 'animal', '$': 'argent', '~': 'communication', '*': 'sentiment',
    '%': 'travail',
}

KANJI = re.compile(r'[㐀-鿿々]')  # idéogrammes et 々

# --- kana → rōmaji, à la façon du cours (« issho ni », « koohii », « ten-in ») ---
_KATA_HIRA = {chr(c): chr(c - 0x60) for c in range(0x30A1, 0x30F7)}
_SYL = {
    'あ': 'a', 'い': 'i', 'う': 'u', 'え': 'e', 'お': 'o',
    'か': 'ka', 'き': 'ki', 'く': 'ku', 'け': 'ke', 'こ': 'ko',
    'が': 'ga', 'ぎ': 'gi', 'ぐ': 'gu', 'げ': 'ge', 'ご': 'go',
    'さ': 'sa', 'し': 'shi', 'す': 'su', 'せ': 'se', 'そ': 'so',
    'ざ': 'za', 'じ': 'ji', 'ず': 'zu', 'ぜ': 'ze', 'ぞ': 'zo',
    'た': 'ta', 'ち': 'chi', 'つ': 'tsu', 'て': 'te', 'と': 'to',
    'だ': 'da', 'ぢ': 'ji', 'づ': 'zu', 'で': 'de', 'ど': 'do',
    'な': 'na', 'に': 'ni', 'ぬ': 'nu', 'ね': 'ne', 'の': 'no',
    'は': 'ha', 'ひ': 'hi', 'ふ': 'fu', 'へ': 'he', 'ほ': 'ho',
    'ば': 'ba', 'び': 'bi', 'ぶ': 'bu', 'べ': 'be', 'ぼ': 'bo',
    'ぱ': 'pa', 'ぴ': 'pi', 'ぷ': 'pu', 'ぺ': 'pe', 'ぽ': 'po',
    'ま': 'ma', 'み': 'mi', 'む': 'mu', 'め': 'me', 'も': 'mo',
    'や': 'ya', 'ゆ': 'yu', 'よ': 'yo',
    'ら': 'ra', 'り': 'ri', 'る': 'ru', 'れ': 're', 'ろ': 'ro',
    'わ': 'wa', 'ゐ': 'i', 'ゑ': 'e', 'を': 'o', 'ん': 'n', 'ゔ': 'vu',
    'ぁ': 'a', 'ぃ': 'i', 'ぅ': 'u', 'ぇ': 'e', 'ぉ': 'o',
}
_PETITS_Y = {'ゃ': 'a', 'ゅ': 'u', 'ょ': 'o'}
_PETITES_V = {'ぁ': 'a', 'ぃ': 'i', 'ぅ': 'u', 'ぇ': 'e', 'ぉ': 'o'}


def romaji(kana: str) -> str:
    h = ''.join(_KATA_HIRA.get(c, c) for c in kana)
    sortie = []
    i = 0
    while i < len(h):
        c = h[i]
        suiv = h[i + 1] if i + 1 < len(h) else ''
        if c == 'っ':  # consonne doublée
            sortie.append('\0')
            i += 1
            continue
        if c == 'ー':  # voyelle longue : la dernière voyelle redoublée
            dernier = ''.join(sortie)
            sortie.append(dernier[-1] if dernier and dernier[-1] in 'aeiou' else '')
            i += 1
            continue
        if c in _SYL and suiv in _PETITS_Y and c not in 'ぁぃぅぇぉ':
            base = _SYL[c]
            if base in ('shi', 'chi', 'ji'):
                syl = base[:-1] + _PETITS_Y[suiv]
            else:
                syl = base[:-1] + 'y' + _PETITS_Y[suiv]
            sortie.append(syl)
            i += 2
            continue
        if c in _SYL and suiv in _PETITES_V and c not in 'ぁぃぅぇぉ':
            base = _SYL[c]
            if base == 'fu':
                syl = 'f' + _PETITES_V[suiv]
            elif base in ('te', 'de') and suiv == 'ぃ':
                syl = base[0] + 'i'
            elif base == 'u':
                syl = 'w' + _PETITES_V[suiv]
            elif base in ('shi', 'chi', 'ji'):
                syl = base[:-1] + _PETITES_V[suiv]
            else:
                syl = base[:-1] + _PETITES_V[suiv]
            sortie.append(syl)
            i += 2
            continue
        if c == 'ん':
            sortie.append('n-' if suiv and (_SYL.get(suiv, '')[:1] in ('a', 'i', 'u', 'e', 'o') or suiv in 'やゆよ') else 'n')
            i += 1
            continue
        sortie.append(_SYL.get(c, c))
        i += 1
    texte = ''.join(sortie)
    # っ : redoubler la consonne qui suit (« tch » pour « ch »).
    texte = re.sub('\0(ch)', r'tch', texte)
    texte = re.sub('\0([a-z])', r'\1\1', texte)
    return texte.replace('\0', '')


def separer(texte: str) -> list:
    morceaux = re.split(r'\s*[;、]\s*', texte)
    return [m for m in (normaliser(x) for x in morceaux) if m]


def normaliser(texte: str) -> str:
    t = texte.replace('～', '~').replace('〜', '~')
    t = re.sub(r'\([^)]*\)', '', t)  # « (する) », « (〜を) »
    return re.sub(r'\s+', '', t)


def ecritures(expression: str, lecture: str):
    exp = separer(expression)
    lec = separer(lecture)
    # Une lecture qui finit par « する » quand le mot n'en a pas : 運動 / うんどうする.
    if exp and not exp[0].endswith('する'):
        lec = [l[:-2] if l.endswith('する') and len(l) > 2 else l for l in lec]
    if any(KANJI.search(e) for e in exp):
        kanji = exp
        kana = lec or []
    else:
        kanji = []
        kana = exp + [l for l in lec if l not in exp]
    return kanji, kana


def lire_traductions(niveau: str) -> dict:
    trad = {}
    for fichier in sorted(ICI.glob(f'fr_{niveau}_*.txt')):
        for no, ligne in enumerate(fichier.read_text(encoding='utf-8').splitlines(), 1):
            if not ligne.strip():
                continue
            champs = ligne.split('|')
            if len(champs) not in (3, 5):
                sys.exit(f'{fichier.name}:{no} : 3 ou 5 champs attendus, pas {len(champs)}')
            rang = int(champs[0])
            if rang in trad:
                sys.exit(f'{fichier.name}:{no} : rang {rang} déjà traduit')
            sens = [s.strip() for s in champs[1].split(';') if s.strip()]
            codes = [c.strip() for c in champs[2].split(',') if c.strip()]
            inconnus = [c for c in codes if c not in THEMES]
            if not sens or inconnus:
                sys.exit(f'{fichier.name}:{no} : sens vide ou code de thème inconnu {inconnus}')
            forcees = None
            if len(champs) == 5:
                k = [] if champs[3].strip() == '-' else [normaliser(x) for x in champs[3].split(';') if x.strip()]
                n = [] if champs[4].strip() == '-' else [normaliser(x) for x in champs[4].split(';') if x.strip()]
                forcees = (k, n)
            trad[rang] = (sens, [THEMES[c] for c in codes], forcees)
    return trad


def index_du_cours() -> dict:
    """(kana, kanji) → mot du cours, pour reprendre tel quel un mot déjà là."""
    amorce = json.loads(AMORCE.read_text(encoding='utf-8'))
    index = {}
    for m in amorce['mots']:
        kanji = [normaliser(k) for k in m.get('jp_kanji', []) if k and k.strip()]
        for kana in m.get('jp_kana', []):
            cle = (normaliser(kana), kanji[0] if kanji else '')
            index.setdefault(cle, m)
    return index


def generer(niveau: str, cours: dict) -> None:
    chapitre = NIVEAUX[niveau]
    lignes = list(csv.DictReader((ICI / 'source' / f'{niveau}.csv').open(encoding='utf-8')))
    trad = lire_traductions(niveau)
    manquants = [i for i in range(len(lignes)) if i not in trad]
    en_trop = [i for i in trad if i >= len(lignes)]
    if manquants or en_trop:
        sys.exit(f'{niveau} : rangs sans traduction {manquants[:10]}, traductions sans mot {en_trop[:10]}')

    mots, du_cours, repris, vus = [], [], 0, set()
    for i, ligne in enumerate(lignes):
        sens, themes, forcees = trad[i]
        kanji, kana = ecritures(ligne['expression'], ligne['reading'])
        if forcees:
            kanji, kana = forcees
        if not kana:
            sys.exit(f'{niveau} rang {i} : aucune lecture en kana ({ligne["expression"]})')
        existant = None
        for k in kanji or ['']:
            for n in kana:
                existant = existant or cours.get((n, k))
        if existant and (bool(existant.get('jp_kanji')) == bool(kanji)):
            mot = {
                'fr': existant['fr'], 'jp_romaji': existant['jp_romaji'],
                'jp_kanji': existant['jp_kanji'], 'jp_kana': existant['jp_kana'],
                'context': existant.get('context', ''), 'thematiques': existant.get('thematiques', []),
            }
            repris += 1
            mot['_cours'] = True
        else:
            mot = {
                'fr': sens, 'jp_romaji': [romaji(n) for n in kana], 'jp_kanji': kanji, 'jp_kana': kana,
                'context': '', 'thematiques': themes or ['divers'],
            }
        signature = (tuple(sorted(s.lower() for s in mot['fr'])), tuple(sorted(mot['jp_kana'])), tuple(sorted(mot['jp_kanji'])))
        if signature in vus:
            repris -= mot.pop('_cours', False)
            continue
        vus.add(signature)
        du_cours.append(mot.pop('_cours', False))
        mot['chapitres'] = [chapitre]
        mots.append(mot)

    sortie = {
        'type': 'nihonjo_mots',
        'source': 'Listes JLPT de Jonathan Waller (tanos.co.uk, CC BY) via open-anki-jlpt-decks '
                  '(Jamie Sinclair, MIT) ; traduction française Nihonjo.',
        'categories_chapitres': {chapitre: CATEGORIE},
        'mots': mots,
    }
    (ICI / f'import_jlpt_{niveau}.json').write_text(json.dumps(sortie, ensure_ascii=False, indent=1) + '\n', encoding='utf-8')
    with (ICI / f'relecture_jlpt_{niveau}.csv').open('w', encoding='utf-8-sig', newline='') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['kanji', 'kana', 'rōmaji', 'français', 'thèmes', 'déjà dans le cours'])
        for m in mots:
            w.writerow([' / '.join(m['jp_kanji']), ' / '.join(m['jp_kana']), ' / '.join(m['jp_romaji']),
                        ' ; '.join(m['fr']), ', '.join(m['thematiques']), ''])
    # La dernière colonne : marquer les mots repris du cours (déjà relus).
    if repris:
        texte = (ICI / f'relecture_jlpt_{niveau}.csv').read_text(encoding='utf-8-sig').splitlines()
        du_cours = {(tuple(m['jp_kana']), tuple(m['jp_kanji'])) for m in mots
                    if any(cours.get((n, (m['jp_kanji'] or [''])[0])) is not None for n in m['jp_kana'])}
        nouveau = [texte[0]]
        for m, ligne in zip(mots, texte[1:]):
            nouveau.append(ligne + ('oui' if (tuple(m['jp_kana']), tuple(m['jp_kanji'])) in du_cours else ''))
        (ICI / f'relecture_jlpt_{niveau}.csv').write_text('\n'.join(nouveau) + '\n', encoding='utf-8-sig')
    print(f'{chapitre} : {len(mots)} mots ({repris} déjà dans le cours, repris tels quels)')


if __name__ == '__main__':
    cours = index_du_cours()
    for niveau in NIVEAUX:
        generer(niveau, cours)

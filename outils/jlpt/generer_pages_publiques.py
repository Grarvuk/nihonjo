"""Fabrique les pages publiques « Vocabulaire JLPT N5 en français » (BL-067).

    python outils/jlpt/generer_pages_publiques.py

Pour être trouvé sur Google par qui cherche « vocabulaire JLPT N5 » en
français : des pages HTML statiques, sans script ni connexion, une par
partie de la liste (PAR_PARTIE mots), avec un bouton « Réviser cette liste »
qui ouvre l'essai sans compte (BL-046) sur ces mots.

Entrées (dans ce dossier) : source/n5.csv et fr_n5_*.txt, les MÊMES que
generer_jlpt.py (dont on reprend la lecture). À relancer après toute
correction d'une traduction (BL-064).

⚠️ Les mots viennent SEULEMENT de la liste JLPT et de sa traduction Nihonjo,
JAMAIS de l'amorce (api/amorce/vocabulaire_initial.json) : celle-ci est le
vocabulaire du manuel de José, qu'on ne publie pas tant que ses droits ne
sont pas tranchés (BL-023). C'est pourquoi on ne lit pas import_jlpt_n5.json,
qui reprend tels quels les mots déjà dans le cours.

Sorties (toutes FABRIQUÉES : ne pas les modifier à la main) :
  - vocabulaire/index.html, vocabulaire/jlpt-n5-partie-N.html : les pages ;
  - assets/js/donnees/listes_publiques.js : les mêmes listes pour l'essai
    (vues/essai.js, adresse #/essai?liste=jlpt-n5-N) ;
  - sitemap.xml : l'accueil et ces pages, pour les moteurs de recherche
    (robots.txt, écrit à la main, le cite).
construire_version_prod.bat copie vocabulaire/, sitemap.xml et robots.txt.
"""

import csv
import html
import json
import math
import sys
from pathlib import Path

ICI = Path(__file__).resolve().parent
RACINE = ICI.parent.parent
sys.path.insert(0, str(ICI))
import generer_jlpt as jlpt  # noqa: E402  (lecture des sources et des traductions)

SITE = 'https://nihonjo.odyvresse.com/'
PAR_PARTIE = 60
NIVEAU = 'n5'
TITRE = 'Vocabulaire JLPT N5 en français'
SOURCE = ('Liste de vocabulaire JLPT N5 de Jonathan Waller (tanos.co.uk, licence CC BY), '
          'reprise d’open-anki-jlpt-decks (Jamie Sinclair, licence MIT) ; traduction française Nihonjo.')

DOSSIER_PAGES = RACINE / 'vocabulaire'
MODULE_ESSAI = RACINE / 'assets' / 'js' / 'donnees' / 'listes_publiques.js'
SITEMAP = RACINE / 'sitemap.xml'


def mots_jlpt(niveau: str) -> list:
    """Les mots de la liste, dans l'ordre de la source, sans double (comme generer_jlpt)."""
    with (ICI / 'source' / f'{niveau}.csv').open(encoding='utf-8') as f:
        lignes = list(csv.DictReader(f))
    trad = jlpt.lire_traductions(niveau)
    mots, vus = [], set()
    for i, ligne in enumerate(lignes):
        if i not in trad:
            sys.exit(f'{niveau} : le rang {i} n’a pas de traduction')
        sens, _themes, forcees = trad[i]
        kanji, kana = forcees if forcees else jlpt.ecritures(ligne['expression'], ligne['reading'])
        if not kana and not kanji:
            continue
        signature = (tuple(sens), tuple(kana), tuple(kanji))
        if signature in vus:
            continue
        vus.add(signature)
        mots.append({'fr': sens, 'jp_kana': kana, 'jp_kanji': kanji, 'jp_romaji': [jlpt.romaji(n) for n in kana]})
    return mots


def e(texte: str) -> str:
    """Échappe pour du HTML (texte, ou valeur d'attribut entre guillemets doubles)."""
    return html.escape(texte, quote=False).replace('"', '&quot;')


def entete(titre: str, description: str, canonique: str, retour: str) -> str:
    return f'''<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{e(titre)} — Nihonjo</title>
    <meta name="description" content="{e(description)}">
    <link rel="canonical" href="{e(canonique)}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{e(titre)}">
    <meta property="og:description" content="{e(description)}">
    <!-- Page FABRIQUÉE par outils/jlpt/generer_pages_publiques.py (BL-067) :
         ne pas la modifier à la main. Publique, sans script ni connexion. -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&family=Noto+Sans+JP:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="../assets/css/nihonjo.css">
</head>
<body class="page-legale page-vocabulaire">
    <header class="legale-entete">
        <a class="legale-marque" href="../">Nihonjo</a>
        <nav class="legale-navigation" aria-label="Listes de vocabulaire">
            <a href="./"{' aria-current="page"' if retour == 'index' else ''}>Vocabulaire JLPT N5</a>
            <a href="../">Réviser avec Nihonjo</a>
        </nav>
    </header>
'''


PIED = f'''
    <footer class="legale-pied">
        <p class="discret">{e(SOURCE)}</p>
        <p><a href="../">Nihonjo</a> · <a href="../legal/mentions-legales.html">Mentions légales</a> · <a href="../legal/confidentialite.html">Confidentialité</a></p>
    </footer>
</body>
</html>
'''


def libelle(mot: dict) -> str:
    """En kana : les listes sont rangées dans l'ordre des kana."""
    return (mot['jp_kana'] or mot['jp_kanji'])[0]


def page_partie(n: int, total: int, mots: list) -> str:
    cle = f'jlpt-n5-{n}'
    titre = f'{TITRE} — partie {n}'
    description = (f'{len(mots)} mots du JLPT N5 traduits en français, de {libelle(mots[0])} à {libelle(mots[-1])} : '
                   'kanji, kana, rōmaji et sens. Révisez-les gratuitement, sans compte.')
    lignes = '\n'.join(
        f'''                <tr><td lang="ja" class="vocabulaire-jp">{e('、'.join(m['jp_kanji']))}</td>'''
        f'''<td lang="ja" class="vocabulaire-jp">{e('、'.join(m['jp_kana']))}</td>'''
        f'''<td>{e(', '.join(m['jp_romaji']))}</td><td>{e(' ; '.join(m['fr']))}</td></tr>'''
        for m in mots)
    precedent = f'<a href="jlpt-n5-partie-{n - 1}.html">← Partie {n - 1}</a>' if n > 1 else ''
    suivant = f'<a href="jlpt-n5-partie-{n + 1}.html">Partie {n + 1} →</a>' if n < total else ''
    return entete(titre, description, f'{SITE}vocabulaire/jlpt-n5-partie-{n}.html', 'partie') + f'''
    <main class="feuille legale-texte">
        <h1>{e(titre)}</h1>
        <p>{len(mots)} mots du niveau N5 du JLPT (le premier niveau de l’examen de japonais), de <span lang="ja">{e(libelle(mots[0]))}</span> à <span lang="ja">{e(libelle(mots[-1]))}</span>, avec leur sens en français. Partie {n} sur {total}.</p>
        <p class="vocabulaire-action">
            <a class="bouton bouton-principal" href="../#/essai?liste={cle}">Réviser cette liste</a>
            <span class="discret">Dix questions, gratuit, sans compte.</span>
        </p>
        <table class="legale-tableau vocabulaire-tableau">
            <thead><tr><th>Kanji</th><th>Kana</th><th>Rōmaji</th><th>Français</th></tr></thead>
            <tbody>
{lignes}
            </tbody>
        </table>
        <nav class="vocabulaire-suite" aria-label="Autres parties">{precedent}<a href="./">Toutes les parties</a>{suivant}</nav>
    </main>
''' + PIED


def page_index(parties: list) -> str:
    nb = sum(len(p) for p in parties)
    description = (f'Les {nb} mots du vocabulaire JLPT N5 traduits en français, en {len(parties)} listes : '
                   'kanji, kana, rōmaji et sens. Révisez chaque liste gratuitement, sans compte.')
    items = '\n'.join(
        f'''            <li><a href="jlpt-n5-partie-{n}.html">Partie {n}</a> — {len(p)} mots, de <span lang="ja">{e(libelle(p[0]))}</span> à <span lang="ja">{e(libelle(p[-1]))}</span></li>'''
        for n, p in enumerate(parties, 1))
    return entete(TITRE, description, f'{SITE}vocabulaire/', 'index') + f'''
    <main class="feuille legale-texte">
        <h1>{TITRE}</h1>
        <p>Le vocabulaire du niveau N5 du JLPT, le premier niveau de l’examen de japonais : {nb} mots, avec leur écriture en kanji et en kana, leur rōmaji et leur sens en français. Il est rangé en {len(parties)} listes, dans l’ordre des kana.</p>
        <p>Chaque liste se révise sur Nihonjo, gratuitement et sans compte : dix questions, le mot japonais, son sens à choisir. Avec un compte, Nihonjo retient chaque mot et vous le redonne au moment où vous alliez l’oublier.</p>
        <ul>
{items}
        </ul>
    </main>
''' + PIED


def module_essai(parties: list) -> str:
    listes = {f'jlpt-n5-{n}': {'titre': f'JLPT N5 — partie {n}',
                               'mots': [{'fr': m['fr'], 'jp_kana': m['jp_kana'], 'jp_kanji': m['jp_kanji']} for m in p]}
              for n, p in enumerate(parties, 1)}
    return ('// FABRIQUÉ par outils/jlpt/generer_pages_publiques.py (BL-067) : ne pas modifier à la main.\n'
            '// Les listes des pages publiques vocabulaire/*.html, pour l’essai sans compte\n'
            '// (vues/essai.js, #/essai?liste=…). Chargé à la demande seulement.\n'
            f'// Source : {SOURCE}\n'
            f'export const LISTES = {json.dumps(listes, ensure_ascii=False, separators=(",", ":"))};\n')


def sitemap(total: int) -> str:
    # « Pour les professeurs » (BL-074) est écrite à la main, mais listée ici.
    adresses = [SITE, f'{SITE}professeurs/', f'{SITE}vocabulaire/'] + [f'{SITE}vocabulaire/jlpt-n5-partie-{n}.html' for n in range(1, total + 1)]
    lignes = '\n'.join(f'  <url><loc>{e(a)}</loc></url>' for a in adresses)
    return ('<?xml version="1.0" encoding="UTF-8"?>\n'
            '<!-- FABRIQUÉ par outils/jlpt/generer_pages_publiques.py (BL-067). -->\n'
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
            f'{lignes}\n</urlset>\n')


def main() -> None:
    mots = mots_jlpt(NIVEAU)
    nb_parties = math.ceil(len(mots) / PAR_PARTIE)
    # Des parties de taille égale (à un mot près), plutôt qu'une dernière minuscule.
    taille = math.ceil(len(mots) / nb_parties)
    parties = [mots[i:i + taille] for i in range(0, len(mots), taille)]

    DOSSIER_PAGES.mkdir(exist_ok=True)
    for ancien in DOSSIER_PAGES.glob('jlpt-n5-partie-*.html'):
        ancien.unlink()
    ecrire = lambda chemin, texte: chemin.write_text(texte, encoding='utf-8', newline='\n')  # noqa: E731
    for n, p in enumerate(parties, 1):
        ecrire(DOSSIER_PAGES / f'jlpt-n5-partie-{n}.html', page_partie(n, len(parties), p))
    ecrire(DOSSIER_PAGES / 'index.html', page_index(parties))
    ecrire(MODULE_ESSAI, module_essai(parties))
    ecrire(SITEMAP, sitemap(len(parties)))
    print(f'{TITRE} : {len(mots)} mots en {len(parties)} pages (vocabulaire/), '
          f'listes_publiques.js et sitemap.xml écrits')


if __name__ == '__main__':
    main()

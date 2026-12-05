"""Les trois captures de l'écran de connexion (BL-014) : assets/images/presentation/.

Accueil, une question « japonais → français » corrigée, le lexique (le vocabulaire du cours déjà saisi) : au
téléphone (390 × 844), thème clair, en JPEG (ces images ne suivent pas le
thème ; le clair se lit dans les deux).

Usage : serveur lancé SUR UNE BASE D'ESSAI par
    NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/essai.sqlite php -S 127.0.0.1:8765 -t .
puis, depuis la racine du projet :
    python3 outils/captures_presentation.py
Variable : URL (défaut http://127.0.0.1:8765/). Les polices viennent de Google
Fonts : sans accès au réseau, les captures prennent les polices de repli.
Ne JAMAIS le lancer sur la base de José : il se connecte en mode dev.
"""
import os, pathlib
from playwright.sync_api import sync_playwright

BASE = os.environ.get('URL', 'http://127.0.0.1:8765/')
SORTIE = pathlib.Path('assets/images/presentation')
SORTIE.mkdir(parents=True, exist_ok=True)


def prendre(page, nom):
    page.wait_for_timeout(900)
    page.evaluate("document.getElementById('toasts')?.remove()")  # le « Bienvenue » de l'inscription
    page.screenshot(path=str(SORTIE / f'{nom}.jpg'), type='jpeg', quality=72)


with sync_playwright() as p:
    nav = p.chromium.launch()
    ctx = nav.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, color_scheme='light')
    page = ctx.new_page()
    page.goto(BASE)
    page.wait_for_selector('[data-form-dev]')
    page.fill('[name=email]', 'camille@exemple.fr')
    page.click('[data-form-dev] [data-intention="inscription"]')
    page.wait_for_selector('.navigation', state='visible')
    page.goto(BASE + '#/reviser')
    prendre(page, 'accueil')
    page.click('[data-mode="jp-fr"]')  # traduire en français : la correction est en français
    page.wait_for_selector('[data-reponse]')
    # Une BONNE réponse (le mot est tiré au hasard) : une vitrine qui montre
    # « Mauvaise réponse » dessert la promesse. Le sens se lit dans l'état.
    sens = page.evaluate("""async () => {
      const { donnees } = await import('./assets/js/etat.js');
      const lu = document.querySelector('.feuille-exercice .question').textContent.replace(/\\s+/g, '');
      const mot = donnees().mots.find((m) => (m.jp_kana[0] || m.jp_kanji[0]) === lu);
      return mot ? mot.fr[0] : '';
    }""")
    assert sens, "mot de la question introuvable dans l'état"
    page.fill('[data-reponse]', sens)
    page.click('[data-valider]')
    page.wait_for_timeout(500)
    # La consigne en haut, la correction dessous (l'en-tête collant fait ~56 px).
    page.evaluate("window.scrollTo(0, document.querySelector('.feuille-exercice .consigne').getBoundingClientRect().top + scrollY - 70)")
    prendre(page, 'correction')
    page.goto(BASE + '#/lexique')
    prendre(page, 'lexique')
    nav.close()
print('captures :', ', '.join(sorted(f.name for f in SORTIE.glob('*.jpg'))))

"""La page « Pour les professeurs » (BL-074) : ses trois captures et la fiche A4.

Fabrique :
  - professeurs/images/creer.jpg     le groupe créé, son code à donner ;
  - professeurs/images/chapitres.jpg le choix des chapitres du groupe ;
  - professeurs/images/suivre.jpg    le bilan : membres, mots acquis, interros ;
  - professeurs/nihonjo-fiche-professeurs.pdf  la fiche A4 à distribuer,
    tirée de outils/fiche_professeurs.html (Chromium, page.pdf : pas de
    bibliothèque de plus).

Au téléphone (390 × 844), thème clair, en JPEG, comme
outils/captures_presentation.py. Un professeur crée « Japonais — mardi soir »,
y range deux chapitres du cours ; quatre élèves entrent le code, puis chacun
marque une partie de ses mots « acquis » et rend une interro
(progression.definir, interro.resultat) : un bilan vide ne montrerait rien.

Usage : serveur lancé SUR UNE BASE D'ESSAI NEUVE par
    NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/essai.sqlite php -S 127.0.0.1:8765 -t .
puis, depuis la racine du projet :
    python3 outils/captures_professeurs.py
Variable : URL (défaut http://127.0.0.1:8765/). Ne JAMAIS le lancer sur la
base de José : il crée des comptes en mode dev.
"""
import os, pathlib, re
from playwright.sync_api import sync_playwright

BASE = os.environ.get('URL', 'http://127.0.0.1:8765/')
DOSSIER = pathlib.Path('professeurs')
IMAGES = DOSSIER / 'images'
IMAGES.mkdir(parents=True, exist_ok=True)
FICHE = pathlib.Path('outils/fiche_professeurs.html').resolve()
PDF = DOSSIER / 'nihonjo-fiche-professeurs.pdf'
NOM_GROUPE = 'Japonais — mardi soir'
# Par élève : la part des mots marqués « acquis », puis la note d'interro
# (sur le premier chapitre) en bonnes réponses sur le nombre de mots.
ELEVES = [('alice', 0.8, 0.9), ('bruno', 0.55, 0.7), ('chloe', 0.4, 0.6), ('dylan', 0.25, None)]


def prendre(page, nom):
    page.wait_for_timeout(900)
    page.evaluate("document.getElementById('toasts')?.remove()")
    page.screenshot(path=str(IMAGES / f'{nom}.jpg'), type='jpeg', quality=72)


def inscrire(nav, adresse):
    ctx = nav.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, color_scheme='light')
    page = ctx.new_page()
    page.goto(BASE)
    page.wait_for_selector('[data-form-dev]')
    page.fill('[name=email]', adresse)
    page.click('[data-form-dev] [data-intention="inscription"]')
    page.wait_for_selector('.navigation', state='visible')
    return ctx, page


def haut_de(page, selecteur):
    """Amène un élément en haut de l'écran, sous l'en-tête collant (~56 px)."""
    page.evaluate(f"window.scrollTo(0, document.querySelector({selecteur!r}).getBoundingClientRect().top + scrollY - 70)")


with sync_playwright() as p:
    nav = p.chromium.launch()

    # --- Le professeur crée le groupe et choisit ses chapitres -------------
    ctx_prof, prof = inscrire(nav, 'professeur@exemple.fr')
    prof.goto(BASE + '#/groupes')
    prof.wait_for_selector('[data-form-creer]')
    prof.fill('[data-form-creer] [name=nom]', NOM_GROUPE)
    prof.click('[data-form-creer] button[type=submit]')
    prof.wait_for_selector('.choix-chapitres-groupe')
    cases = prof.locator('.choix-chapitres-groupe input[type=checkbox]')
    assert cases.count() >= 2, 'moins de deux chapitres du cours à choisir'
    cases.nth(0).check()
    cases.nth(1).check()
    prendre(prof, 'chapitres')
    prof.click('dialog button:has-text("Enregistrer les chapitres")')
    prof.wait_for_selector('.code-groupe')
    code = prof.inner_text('.code-groupe').strip()
    haut_de(prof, '.page-groupes section:last-of-type h2')
    prendre(prof, 'creer')

    # --- Quatre élèves rejoignent et travaillent ---------------------------
    for prenom, part_acquise, note in ELEVES:
        ctx, eleve = inscrire(nav, f'{prenom}@exemple.fr')
        eleve.goto(BASE + '#/groupes')
        eleve.wait_for_selector('[data-form-rejoindre]')
        eleve.fill('[data-form-rejoindre] [name=code]', code.lower())
        eleve.click('[data-form-rejoindre] button[type=submit]')
        eleve.wait_for_selector('[data-suivis] .groupe')
        eleve.evaluate("""async ([part, note]) => {
          const { appeler } = await import('./assets/js/api.js');
          const { suivis } = await appeler('groupes');
          const copies = suivis[0].chapitres.map((c) => c.copie).filter(Boolean);
          const { mots } = await appeler('donnees');
          for (const [i, cle] of copies.entries()) {
            const siens = mots.filter((m) => (m.chapitres || []).includes(cle));
            const n = Math.round(siens.length * part);
            for (const m of siens.slice(0, n)) await appeler('progression.definir', { mot_id: m.id, statut: 'acquis' });
            if (i === 0 && note !== null) {
              await appeler('interro.resultat', { chapitre: cle, justes: Math.round(siens.length * note), mots: siens.length });
            }
          }
        }""", [part_acquise, note])
        ctx.close()

    # --- Le professeur suit sa classe --------------------------------------
    prof.goto(BASE + '#/reviser')
    prof.goto(BASE + '#/groupes')
    prof.reload()
    prof.wait_for_selector('.bilan-groupe')
    haut_de(prof, '.groupe-code')
    prendre(prof, 'suivre')
    ctx_prof.close()

    # --- La fiche A4 -------------------------------------------------------
    fiche = nav.new_page()
    fiche.goto(FICHE.as_uri())
    fiche.wait_for_load_state('networkidle')
    fiche.pdf(path=str(PDF), format='A4', print_background=True, prefer_css_page_size=True)
    nav.close()

# Une fiche qui déborde sur une seconde page ne se distribue plus en une
# feuille : le dire plutôt que de livrer un PDF de deux pages (à 114 mm de
# hauteur de capture, le 03/12, elle débordait).
pages = len(re.findall(rb'/Type\s*/Page[^s]', PDF.read_bytes()))
assert pages == 1, f'la fiche fait {pages} pages : réduire .etapes img dans {FICHE.name}'
print('fabriqué :', ', '.join(sorted(str(f) for f in [*IMAGES.glob('*.jpg'), PDF])))

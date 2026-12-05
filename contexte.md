# Nihonjo — contexte du projet

Application de révision du vocabulaire japonais, faite pour José : le
vocabulaire de son manuel (pages 45 à 219, affichées « Chapitre 1 » à
« Chapitre 11 » depuis le 12/11), les jours, mois, nombres, deux
niveaux de kanjis, le cours et le jeu des kana, le cours et le jeu des kanjis
(26/10), et les mots que chacun ajoute.
Depuis le 23/10/2026, **plusieurs comptes** (comme Odyvresse : on crée son
compte puis on se connecte, avec Google — Firebase — ou Discord ; « Mon
compte » et, pour l'administrateur, « Gérer les comptes », depuis le 24/10) : le cours est commun, les mots ajoutés, les chapitres et la
progression sont propres à chaque compte — et ses réglages aussi, dans la
base : **rien de l'utilisateur dans le navigateur** (schéma v3). Chaque compte
a son chapitre « Mes mots », qui contient tous ses mots. En ligne :
`nihonjo.odyvresse.com`.

## La pile

| couche | technologie | où |
|---|---|---|
| interface | HTML + CSS + JavaScript **sans framework ni compilation** (modules ES natifs) | `index.html`, `assets/` |
| API | PHP (syntaxe 7.4+), un seul point d'entrée, actions JSON | `api/index.php`, `api/lib/` |
| connexion | Google : Firebase Authentication (projet « odyvresse »), jeton vérifié en PHP ; Discord : OAuth2 côté serveur, cookie de session signé | `assets/js/auth.js`, `api/lib/Authentification.php`, `api/discord.php` |
| base | **SQLite**, un fichier, via PDO | `data/nihonjo.sqlite` (créé au premier appel) |
| local | Docker : `php:8.3-apache`, port 8080, base : `data\nihonjo.sqlite` du poste (dossier partagé) | `Dockerfile`, `docker-compose.yml` |
| en ligne | hébergement mutualisé OVH, dossier `www/nihonjo/` ; son `.htaccess` racine écarte les règles du dossier parent (Odyvresse) ; mot de passe Basic en option, désactivé (26/10) | voir `doc_pour_agents/deploiement.md` |

Pourquoi SQLite + PHP et pas MySQL, Node ou l'IndexedDB de la v1 :
`doc_pour_agents/decisions/D-001-base-sqlite-et-api-php.md`.

## Ce qui a changé le 22/10/2026 (v2)

Jusque-là (v1), le vocabulaire du cours était un fichier JavaScript
(`data_cours.js`) et les mots ajoutés comme la progression vivaient dans le
navigateur (IndexedDB « NihonjoDB » via Dexie, localStorage). Tout est
désormais dans la base du serveur : mêmes données sur tous les appareils.
L'ancienne version est rangée dans `archives/v1/` — **à exclure des
recherches** : rien n'y est chargé. Sont aussi à exclure
`DESCRIPTION_POUR_MANUS.md` (copie pour un outil extérieur, figée au 24/10)
et `_a_supprimer/` (vieilles copies de compétences et de réglages). Le récit complet :
`CHANGEMENTS_2026-10.md` (puis `CHANGEMENTS_2026-11.md`, `CHANGEMENTS_2026-12.md`).

## Lancer, tester

| quoi | commande (depuis la racine du projet) |
|---|---|
| lancer en local | double-clic sur `lancer_nihonjo.bat` (ou `docker compose up -d --build`) puis http://localhost:8080 |
| essais de l'API | `php tests/api_test.php` (ou `docker compose exec nihonjo-app php tests/api_test.php`) |
| parcours navigateur | `NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/essai.sqlite php -S 127.0.0.1:8765 -t .` puis `python3 tests/parcours_navigateur.py` (Playwright ; connexion « dev » par simple adresse) |
| syntaxe JS | `node --check assets/js/<fichier>.js` |
| lecture des tableaux d'import | `node tests/tableau_import_test.mjs` |
| données des kana (même lecture, étendus) | `node tests/syllabaires_test.mjs` |
| régénérer l'amorce depuis la v1 | `node outils/convertir_donnees_v1.mjs` (sans effet sur une base existante) |
| préparer la mise en ligne | double-clic sur `construire_version_prod.bat` → `version_prod\` (le tri : jamais `data/nihonjo.sqlite` ni les secrets) |
| sauvegarder la base en ligne | double-clic sur `sauvegarder_production.bat` (une copie maintenant ; `installer` : chaque jour ; `verifier` : restauration d'essai) — `doc_pour_agents/sauvegarde.md` |
| application Android | double-clic sur `creer_application_android.bat` → `sortie_android\*.apk` (Capacitor, comme Odyvresse : le front dans l'APK, l'API en ligne ; `doc_pour_agents/deploiement.md`) |
| application simulée | `python3 tests/application_simulee.py` (front sur une autre origine, faux `window.Capacitor` : CORS, connexion Google native simulée) |

⚠️ Ouvrir `index.html` en double-cliquant ne marche pas : les modules ES et
l'API exigent un serveur. L'écran affiche alors « La base ne répond pas ».

## Arborescence

```
index.html                 coquille : en-tête, navigation, <main id="vue">
assets/css/nihonjo.css     toute la mise en forme (charte : CHARTE_GRAPHIQUE.md)
assets/js/app.js           démarrage, routage par ancre (#/reviser…), thème
assets/js/api.js           appeler(action, corps) — SEUL appelant de fetch ; joint le jeton
assets/js/auth.js          connexion Google (SDK Firebase à la demande) et départ vers Discord ; modes firebase / aucune / dev
assets/js/session.js       se déconnecter (terminerSession), libellés des comptes
assets/js/etat.js          copie en mémoire de la base + sélection de révision
assets/js/vues/*.js        un fichier par écran ; afficher(racine) → nettoyage
assets/js/…                utils, ui (toasts, dialogues), masu (cases), clavier, kana, icones, composants
assets/js/donnees/         syllabaires.js (hiragana/katakana et lectures), liste_kanjis.js (leurres), kanjis.js (626 kanjis, FABRIQUÉ par outils/generer_kanjis.py), listes_publiques.js (listes JLPT N5 de l'essai, FABRIQUÉ par outils/jlpt/generer_pages_publiques.py)
assets/js/kanjis.js        les kanjis comme matière : groupes, réponses acceptées, lectures (page et jeu « Kanji »)
assets/js/migration_navigateur.js   reprise des données v1 restées dans le navigateur
assets/js/tableau_import.js   lire un tableau collé (tableur, CSV, export Anki) pour la page d'import
assets/js/echanges.js      fichiers : exporter des mots, progression v1, sauvegarde complète (menu du compte)
api/index.php              point d'entrée ; garde JSON ; erreurs → JSON
api/lib/Base.php           connexion, PRAGMA, migrations du schéma
api/lib/Depot.php          les requêtes SQL du vocabulaire, POUR UN COMPTE ; ErreurApi
api/lib/Authentification.php   jeton Firebase, comptes (Comptes : inscription, pseudo, suppression), cookies signés, Discord, modes
api/discord.php            Discord : l'aller et le retour OAuth2 (des redirections)
api/sauvegarde_auto.php    la base en fichier SQLite, pour qui a la clé de sauvegarde (copie quotidienne du poste, BL-032)
api/lib/Amorcage.php       premier remplissage depuis api/amorce/
api/lib/Api.php            table des actions
api/config.php             chemin de la base (surcharge : api/config.local.php, NIHONJO_BASE)
professeurs/               page publique « Pour les professeurs » (BL-074), écrite à la main ; images/ et la fiche A4 en PDF FABRIQUÉES par outils/captures_professeurs.py
vocabulaire/               pages publiques « Vocabulaire JLPT N5 en français » (BL-067), FABRIQUÉES ; avec sitemap.xml (fabriqué) et robots.txt
data/                      la base ; .htaccess interdit l'accès web
tests/                     api_test.php, parcours_navigateur.py, tableau_import_test.mjs, syllabaires_test.mjs
lancer_nihonjo.bat         lancement local complet (Docker, attente de l'API, navigateur)
construire_version_prod.bat   la copie à mettre en ligne (version_prod\), essais et garde-fous
creer_application_android.bat l'application Android (Capacitor, comme odyvresse_app)
application_android/       son projet : package.json, capacitor.config.json, res/ (icônes : outils/icones_android.py)
assets/js/plateforme.js    site ou application ? adresse du serveur, greffons natifs (config_application.js : le serveur)
assets/js/publicites.js    application seulement : consentement RGPD puis bannière AdMob hors des exercices (config_publicites.js : le bloc)
assets/js/rappels.js       application seulement : rappel quotidien « 12 mots à rafraîchir » (notifications locales, préférence `rappel`)
assets/js/config_soutien.js   l'adresse de la page de dons « Soutenir Nihonjo » (Mon compte, sur le site seulement ; vide : pas de bouton, D-003)
manifest.webmanifest       le site installable (nom, icônes : assets/icones/)
outils/                    jlpt/ (chapitres JLPT N5 et N4 : listes, traduction, generer_jlpt.py → fichiers d'import, generer_pages_publiques.py → vocabulaire/ et sitemap.xml), convertir_donnees_v1.mjs, captures_ecrans.py (captures pour juger l'interface), captures_professeurs.py + fiche_professeurs.html (captures de « Mes groupes » et fiche A4 de professeurs/), generer_kanjis.py (KANJIDIC2 → donnees/kanjis.js), sauvegarder_production.ps1 + verifier_sauvegarde.php (sauvegarde de la base en ligne)
archives/v1/               l'ancienne version, pour mémoire (non chargée)
doc_pour_agents/           une mécanique par fichier (index : README.md), décisions dans decisions/
backlog/                   le travail à faire : un fichier par ticket (todo/, done/), index.md généré, INBOX.md
scripts/                   backlog-index.sh (régénère les sommaires du backlog), next-id.sh (prochain numéro), check-docs.sh (les index disent-ils vrai ?) ; usage : scripts/README.md
carnet_agent/              mémoire d'expérience des agents
```

## Contraintes de la pile

- **Pas d'étape de compilation** : ce qui est dans `assets/` est servi tel
  quel. Pas de npm côté front, pas de bibliothèque externe chargée (la v1
  chargeait Dexie et Font Awesome ; plus maintenant). Seuls viennent de
  dehors : les polices (Google Fonts, repli système si hors ligne) et le SDK
  Firebase (gstatic, version épinglée, chargé seulement en mode `firebase`).
- **Modules ES** : chaque fichier importe ce dont il a besoin ; les
  dépendances circulaires (`liste.js` ↔ `ecriture.js`) ne marchent que parce
  que les imports ne servent qu'à l'exécution, jamais au chargement.
- **Tout en français** : fichiers, fonctions, variables, commentaires, textes.
- **Langue des textes affichés** : phrases courtes, à la forme active, en
  minuscules (pas de capitales de titre) ; un bouton dit ce qu'il fait
  (« Ajouter le mot », pas « Valider »).

## Le backlog

Le travail à faire vit dans `backlog/`, **un fichier par ticket** (organisation
de la référence `over-9000-tokens-main`, depuis le 14/11/2026 ;
avant : `tickets/`, et **T-NNN = BL-NNN**, même numéro). Déplacé ici de
`CLAUDE.md` le 03/12/2026 (BL-066) ; `CLAUDE.md` garde la table « Où je note
ça ? ».

- `backlog/index.md` (**généré**) : les tâches ouvertes par gravité — le point
  d'entrée. `backlog/done/index.md` (**généré**) : les tâches faites, et si José
  les a validées.
- `backlog/todo/BL-NNN.md`, `backlog/done/BL-NNN.md` : en-tête (`severity`,
  `secteur`…) et détail. Un numéro ne sert qu'une fois ; un ticket ne se
  supprime jamais.
- `backlog/humain/BL-NNN.md` : ce que seul José peut faire (compte, argent,
  signature, décision, publication). Les agents ne les prennent pas ; un agent
  bloqué y déplace sa tâche, avec la raison (`backlog/README.md`).
- `backlog/INBOX.md` : les idées brutes de José.

Ne jamais modifier les `index.md` à la main : changer les tickets, puis
`bash scripts/backlog-index.sh`. Format et cycle : `backlog/README.md` et le
skill `backlog`.

Le détail des mécaniques est dans `doc_pour_agents/`.

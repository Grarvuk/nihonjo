---
name: verifier-nihonjo
description: Vérifier un travail sur Nihonjo avant de rendre la main — quels essais lancer selon ce qui a changé (api/ → tests/api_test.php ; assets/js → node --check puis le parcours navigateur en mode dev sur une base temporaire ; un écran → captures, deux tailles et deux thèmes ; un .bat → non éprouvé), les échecs au hasard connus à ne pas prendre pour une régression, la doc et le backlog à mettre à jour, et la phrase « ce qui n'a pas été vérifié ». À utiliser quand on termine une tâche, avant de dire « c'est fait ».
---

# Vérifier avant de rendre la main

Écrite pour BL-052 (03/12/2026). Jusque-là, quels essais lancer était
éparpillé entre `contexte.md` (« Lancer, tester »),
`carnet_agent/environnement.md` et les réflexes du carnet ; le réflexe n° 4
du carnet (« dire ce qui n'a pas été vérifié ») est né d'un « ça marche »
supposé : l'image Docker jamais construite, la vraie connexion Google jamais
faite.

Ce que cette compétence n'est pas :

| besoin | où |
|---|---|
| chercher dans le diff les douze règles qui ne lèvent aucune erreur | `.claude/skills/relire-un-changement-nihonjo/SKILL.md` (à faire **avant** ceci) |
| partir d'un symptôme pour trouver un défaut | `.claude/skills/corriger-un-defaut-nihonjo/SKILL.md` |
| fermer le ticket pas à pas | `.claude/skills/backlog/SKILL.md` |

## 1. Ce qui a changé → ce qu'il faut lancer

Partir de `git status --short` (les `??` comptent) et cocher chaque ligne
concernée. Plusieurs lignes, c'est le cas courant.

| changé | lancer | ce qui doit sortir |
|---|---|---|
| `api/` (PHP, SQL, schéma) | `php -l` sur chaque fichier touché, puis `php tests/api_test.php` | aucun échec ; un essai **ajouté** pour le changement (skill `api-php-sqlite-nihonjo`) |
| une requête sur `mot`, `chapitre`, `mot_chapitre`, `progression`, `kana_progression` | idem, et l'essai « isolation » à **deux comptes** | le second compte ne voit rien du premier |
| `assets/js/**` | `node --check assets/js/<fichier>.js` sur chaque fichier touché, puis le **parcours navigateur** (§ 2) | « Console : propre, ÉCHECS : aucun » |
| `assets/js/tableau_import.js` | `node tests/tableau_import_test.mjs` | aucun échec |
| `assets/js/donnees/syllabaires.js` (kana, lectures, katakana étendus) | `node tests/syllabaires_test.mjs` | aucun échec |
| un écran, le CSS, le thème (`assets/css/`, `assets/js/vues/`) | le parcours, puis `outils/captures_ecrans.py` (§ 3) et **regarder** les captures | bureau 1280 px et téléphone 390 px, thème clair et sombre |
| le front vu depuis l'application (`plateforme.js`, CORS, connexion native) | `python3 tests/application_simulee.py` | aucun échec |
| un `.bat`, `Dockerfile`, `docker-compose.yml` | voir § 4 | — |
| des `.md` du projet, un ticket | `bash scripts/check-docs.sh` | code 0 |
| une bibliothèque | `python scripts/check_licenses.py .` | code 0 |

Le parcours couvre aussi l'API vue du navigateur : un changement d'API qui
touche ce qu'affiche un écran passe par les deux.

## 2. Le parcours navigateur — jamais sur la vraie base

`NIHONJO_AUTH=dev` (connexion par simple adresse) et une base **jetable** :

```bash
NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/essai.sqlite php -S 127.0.0.1:8765 -t .
python3 tests/parcours_navigateur.py
```

⚠️ Ne jamais lancer le parcours ni les captures sur `data/nihonjo.sqlite` :
depuis le 25/10, c'est la base de José (dossier partagé avec Docker), et le
mode dev y créerait des comptes d'essai. Effacer `/tmp/essai.sqlite` entre
deux passages : les préférences et la progression d'un passage faussent le
suivant (vécu le 23/10, « hiragana par défaut »).

**Sur le poste de José (Claude Code), ni PHP ni Playwright** : tout passe
par Docker. Les commandes exactes (réseau `nihonjo-essai`, image
`mcr.microsoft.com/playwright/python:v1.48.0-jammy` lancée dans le réseau du
serveur pour que le presse-papiers marche, `MSYS_NO_PATHCONV=1`,
`DEBIAN_FRONTEND=noninteractive`) sont dans `carnet_agent/environnement.md`,
section « Claude Code sur le poste de José » — ne pas les recopier ici : les
tenir à jour là. Essais de l'API seuls :

```bash
MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app:ro" -w /app php:8.3-cli php tests/api_test.php
```

(`docker compose exec nihonjo-app php tests/api_test.php` lit le code de
l'**image** : une image ancienne fait échouer « chapitres JLPT (BL-045) »
sans que le code y soit pour rien.)

## 3. Les captures d'un écran

Serveur dev sur le port 8770 (même base jetable), puis :

```bash
python3 outils/captures_ecrans.py <dossier> reviser,exercice,kana   # les vues touchées
```

Puis **ouvrir les images** (outil `Read`) : la lecture du code ne montre
pas un bouton sous le pli au téléphone ni un contraste perdu en sombre
(réflexe n° 7 du carnet). Le thème sombre a deux jeux de jetons
(`CLAUDE.md`, règle 7) : regarder les deux thèmes, pas un seul.

## 4. Ce qui ne s'éprouve pas d'ici

| quoi | dire |
|---|---|
| un `.bat` (`lancer_nihonjo.bat`, `construire_version_prod.bat`, `sauvegarder_production.bat`…) | « non éprouvé sous Windows » sauf s'il a été lancé de bout en bout (`cmd /c "…\x.bat" < nul`, `carnet_agent/environnement.md`) ; même lancé, les `pause` et la fenêtre ne l'ont pas été |
| l'image Docker, `docker-compose.yml` | construite ou supposée ? Sans `docker compose up -d --build` réussi, c'est une supposition |
| la vraie connexion Google / Discord | le mode dev ne l'éprouve pas ; José seul la fait |
| l'hébergement OVH, la version de PHP en ligne | jamais vus (`carnet_agent/en_suspens.md`) |
| l'APK sur un vrai téléphone | `tests/application_simulee.py` simule, ne remplace pas |

## 5. Les échecs au hasard connus — relancer avant de chercher

Un échec de cette liste, sur un lot qui n'y touche pas : **relancer une
fois**. S'il repasse, ce n'est pas une régression ; le dire dans la réponse.
S'il échoue deux fois, chercher.

| essai | cause connue | suivi |
|---|---|---|
| parcours, « choix de lecture réussi : en cours » | le test retrouve le mot par son kanji ; 7 kanjis en double dans le cours | BL-057 |
| parcours, « Exercice Français → japonais » | le mot est retrouvé par son sens ; 73 sens en double | BL-057 |
| parcours, Kana, « autre alphabet : en cours, série à zéro » | non élucidée (1 fois sur 2 le 30/11) | `carnet_agent/en_suspens.md` |
| parcours, Exercice, « une réussite : en cours », « deux réussites de suite » | non élucidée (30/11, BL-017) | `carnet_agent/environnement.md` |
| parcours, Liste, « clic sur l'état : il change » | attente de 400 ms un peu courte | `carnet_agent/environnement.md` |
| parcours, Importer, « texte pour l'IA copié » | pas un échec au hasard : l'adresse n'est pas un contexte sûr (serveur hors du réseau de Playwright) | `carnet_agent/environnement.md` |
| `tests/application_simulee.py` attend `.puce-chapitre` 30 s | PHP sans `mbstring` dans le conteneur | idem |

Un nouvel échec instable : l'ajouter à `carnet_agent/en_suspens.md` (daté,
avec le lot en cours) et à ce tableau ; sûr et compris, il devient un ticket.

## 6. La doc et le backlog — font partie du travail

- La doc qui décrit ce qui a changé (`doc_pour_agents/`, le skill du
  domaine, `contexte.md` si un fichier s'ajoute à l'arborescence) dit
  maintenant vrai ? (skill `redaction-doc-agents`)
- Le récit du mois : une entrée dans `CHANGEMENTS_AAAA-MM.md`.
- Le ticket : déplacé dans `backlog/done/` avec `done:`, `valide: non`,
  **Correction**, **Tests**, **Comment tester** (skill `backlog`) ; s'il est
  dans `backlog/production-readiness.md`, son état aussi.
- Un défaut vu en chemin et pas corrigé (PÉRIMÈTRE) : un ticket ou
  `en_suspens.md` (table « Où je note ça ? » de `CLAUDE.md`).
- Le carnet : les questions de `carnet_agent/LISEZ-MOI.md`, « Au fil de
  l'eau ».
- En dernier : `bash scripts/backlog-index.sh` puis
  `bash scripts/check-docs.sh` (code 0).

## 7. La réponse : ce qui a été vérifié, et ce qui ne l'a pas été

La réponse à José nomme les essais lancés **avec leur résultat** (« 66 essais
de l'API réussis ; parcours : ÉCHECS aucun, au second passage — "choix de
lecture", BL-057 ») et finit par une ligne :

> **Pas vérifié** : … (ou « rien : tout ce qui a changé a été éprouvé »).

Y mettre tout ce qui relève du § 4, ce qu'on n'a pas pu lancer (et
pourquoi), et ce qu'on a seulement lu sans l'exécuter. Un « ça marche »
supposé coûte plus cher qu'un « je n'ai pas pu l'essayer » : José teste sur
la foi de la réponse.

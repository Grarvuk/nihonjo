---
name: corriger-un-defaut-nihonjo
description: Corriger un défaut de Nihonjo en partant du symptôme — un ticket de type bug, « ça ne marche pas », un clic sans effet, un mot qui disparaît, un compte qui voit les mots d'un autre, une erreur 4xx/5xx. Reproduire d'abord (compte « dev », base temporaire NIHONJO_BASE), remonter du symptôme à la cause avec les douze règles de CLAUDE.md et le carnet, ajouter un essai qui échouait avant (tests/api_test.php, tests/parcours_navigateur.py, à deux comptes si une requête est en jeu), chercher le défaut voisin, puis fermer le ticket.
---

# Corriger un défaut

Écrite pour BL-055 (03/12/2026). Les défauts de Nihonjo ont deux traits
qui rendent une correction « au jugé » dangereuse :

- **ils sont silencieux** : les douze règles de `CLAUDE.md` existent parce
  que leur violation ne lève aucune erreur — le symptôme ne désigne pas la
  cause (un clic avalé, une cascade qui ne joue pas, un mot d'un autre
  compte) ;
- **ils reviennent à côté** : réflexe n° 2 du carnet, « une correction de
  défaut en crée un voisin » (22/10 : la feuille neuve par mot dans
  `afficherMot` a laissé l'écouteur Entrée sur l'ancienne).

D'où l'ordre ci-dessous : reproduire, comprendre, prouver par un essai,
corriger, chercher le voisin. Ne pas sauter la première étape parce que le
ticket « dit déjà où c'est » : le ticket est une note, pas une preuve
(réflexe n° 3 : le test peut être faux, pas le code).

Ce que cette compétence n'est pas :

| besoin | où |
|---|---|
| chercher dans un diff les douze règles qui ne lèvent aucune erreur | `.claude/skills/relire-un-changement-nihonjo/SKILL.md` (à faire sur sa propre correction, § 5) |
| quels essais lancer avant de rendre la main | `.claude/skills/verifier-nihonjo/SKILL.md` (§ 6) |
| le format du ticket, son déplacement | `.claude/skills/backlog/SKILL.md` |
| le piège propre à un domaine (SQL, écran, exercice, connexion) | le skill du domaine, par l'AIGUILLAGE de `CLAUDE.md` — le lire aussi |

## 1. Lire avant de chercher

1. Le ticket entier (`backlog/todo/BL-NNN.md`) : **Constat**, étapes,
   fichiers nommés. Un défaut signalé par José sans ticket : en créer un
   d'abord (skill `backlog`), pour que la correction ait un endroit où
   s'écrire.
2. **Chercher dans le carnet le nom de chaque fichier et fonction en
   cause** :
   ```bash
   grep -rn "exercice.js\|afficherMot" carnet_agent/
   ```
   `carnet_agent/en_suspens.md` peut déjà tenir le soupçon (avec ce qui a
   été essayé), et `carnet_agent/environnement.md` les échecs au hasard
   connus — un « défaut » qui en est un n'est pas à corriger.
3. `carnet_agent/carte_du_code.md` : le flux concerné et ses points
   d'entrée, pour ne pas chercher dans `archives/v1/` (rien n'y est chargé)
   ni dans `api/amorce/` (lue seulement si la base est vide, règle 1).

## 2. Reproduire — jamais sur la vraie base

Un défaut qu'on n'a pas vu se produire ne se corrige pas : on corrige ce
qu'on imagine. Reproduire sur une base **jetable**, avec la connexion
`dev` (une simple adresse, aucune vraie identité) :

```bash
NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/essai.sqlite php -S 127.0.0.1:8765 -t .
```

⚠️ Jamais sur `data/nihonjo.sqlite` : depuis le 25/10, c'est la base de
José (dossier partagé avec Docker), et le mode dev y créerait des comptes.
`NIHONJO_AUTH=dev` ne se règle que par la variable d'environnement
(règle 10). Sur le poste de José, ni PHP ni Playwright : les commandes
Docker (réseau `nihonjo-essai`, image Playwright) sont dans
`carnet_agent/environnement.md`, « Claude Code sur le poste de José ».

| le défaut se voit… | le reproduire par |
|---|---|
| dans une réponse de l'API (mauvaise donnée, 4xx/5xx, « illisible du serveur ») | un essai dans `tests/api_test.php` (§ 4) : c'est déjà la reproduction la plus courte |
| à l'écran (clic sans effet, affichage faux, thème) | le serveur ci-dessus, deux adresses dev différentes si la donnée a un propriétaire ; la console du navigateur ; `outils/captures_ecrans.py` pour un défaut visuel |
| seulement chez José, en ligne ou dans l'application | ne pas le deviner : l'état de sa base, la version de PHP d'OVH (`carnet_agent/en_suspens.md`), l'APK ; si rien ne le reproduit ici, le noter dans `en_suspens.md` avec ce qui a été essayé plutôt que corriger à l'aveugle |

**Pas reproduit** : le dire. Ne pas livrer une « correction » d'un défaut
qu'on n'a pas vu ; écrire dans le ticket ce qui a été essayé et ce qui
manque (une sauvegarde de la base de José, une capture), et si seul José
peut le donner, le ticket va dans `backlog/humain/` (`backlog/README.md`).

## 3. Du symptôme à la cause

Le symptôme ne désigne pas la cause : partir de lui, et passer les règles
de `CLAUDE.md` comme une liste de suspects. Les plus fréquentes :

| symptôme | suspect | où regarder |
|---|---|---|
| un clic ne fait rien, sans erreur | règle 6 : un `innerHTML` relancé par `change` / `blur` / `input` reconstruit le bouton entre `mousedown` et `click` | les écouteurs de la vue, `assets/js/vues/*.js` |
| Entrée / un bouton n'agit plus après le premier mot | règle 6 : une référence gardée vers un nœud remplacé | toute variable qui garde un élément d'une vue qui se redessine |
| un compte voit, modifie ou perd les mots d'un autre | règle 9 : une requête sans `VISIBLE_MOT`, `VISIBLE_CHAPITRE` ou `utilisateur_id = :u` | `api/lib/Depot.php` |
| supprimer un mot laisse des liaisons ; renommer un chapitre vide ses mots | règle 3 : une connexion hors de `Base::ouvrir` (`foreign_keys` OFF) | `grep -rn "new PDO" api/` |
| une colonne « n'existe pas » sur une base qui tourne, pas sur une neuve | règle 4 : une migration livrée modifiée au lieu d'une nouvelle | `Base::MIGRATIONS`, `PRAGMA user_version` |
| 415 | règle 5 : une écriture qui n'est pas un POST JSON | l'appel, qui doit passer par `appeler()` (`assets/js/api.js`) |
| 401 alors qu'on est connecté | règle 5 : jeton mis dans `Authorization` (occupé par le Basic du `.htaccess`) | `X-Nihonjo-Jeton` ; skill `comptes-et-connexion-nihonjo` |
| erreur fatale en ligne seulement | règle 8 : syntaxe PHP 8 (Docker est en 8.3, OVH inconnu) | `match`, `str_contains`, types union… |
| le thème sombre est faux dans un cas sur deux | règle 7 : jeton écrit une seule fois | `@media (prefers-color-scheme: dark)` et `:root[data-theme="sombre"]` |
| un élément `position: fixed` se colle au mauvais endroit | règle 7 : `transform` / `filter` / `backdrop-filter` sur un parent | `assets/css/nihonjo.css` |
| un réglage ne suit pas d'un appareil à l'autre | règle 11 : `localStorage` au lieu de `Depot::CLES_PREFERENCES` | `etat.js`, `preference()` |
| un mot ajouté « n'apparaît pas » | règle 1 : modifié dans l'amorce ou `archives/v1/data_cours.js` | un import (skill `vocabulaire-nihonjo`) |
| « Mes mots » a perdu un mot, ou se renomme | règle 12 | `Depot::lierMesMots`, `assurerMesMots` |
| un texte de la base s'affiche en HTML | règle 5 : pas d'`echapper()` avant `innerHTML` | la vue |

Hors de ce tableau : réduire le cas (un seul mot, un seul chapitre, une
base neuve), lire **la donnée en base** avant le code (réflexe n° 3 :
« chat » existait déjà dans le cours), et se méfier d'un toast d'une étape
précédente encore à l'écran. Écrire la cause en une phrase avant de
corriger : si elle ne s'écrit pas, ce n'est pas encore la cause.

## 4. Un essai qui échouait avant

La correction n'est prouvée que par un essai **lancé avant elle et vu en
échec**, puis vu passer après. Un essai écrit après la correction et qui
passe du premier coup ne prouve pas qu'il touche le défaut.

| le défaut est dans… | l'essai va dans | sur le modèle de |
|---|---|---|
| l'API, le SQL, le schéma | `tests/api_test.php` : un `essai('…', function () { … })` avec `baseNeuve()`, `compte()`, `egal()`, `leve()` | les essais existants ; une migration : « migration vN → vN+1 » |
| une requête sur `mot`, `chapitre`, `mot_chapitre`, `progression`, `kana_progression` | idem, **à deux comptes** : le compte B ne voit ni ne change rien du compte A | « isolement : les mots et chapitres d'un compte sont invisibles aux autres » |
| un écran, un clic, un exercice | `tests/parcours_navigateur.py` : un `verifier(condition, 'quoi')` dans la section de l'écran | les sections existantes ; deux comptes : « Second compte » |
| la lecture d'un tableau collé | `tests/tableau_import_test.mjs` | — |

Nommer l'essai par ce qu'il garantit, avec le ticket : `'… (BL-NNN)'`. Un
défaut qu'aucun essai automatique ne peut atteindre (vraie connexion
Google, OVH, APK) : le dire dans **Tests**, avec la vérification faite à
la main.

## 5. Corriger, puis chercher le voisin

- Corriger **la cause**, pas le symptôme (pas un `setTimeout` qui
  « laisse le temps » au clic, pas un filtre ajouté dans la page quand la
  règle est au serveur — réflexe n° 8 : l'interface informe, le serveur
  décide).
- Commenter le **pourquoi** de la ligne : le défaut qu'elle ferme (skill
  `redaction-doc-agents`).
- **Le voisin** (réflexe n° 2) : après avoir remplacé un nœud, chercher
  toutes les références qu'on en gardait ; après avoir filtré une requête,
  `grep` les autres requêtes sur la même table ; après une règle mise au
  serveur, les autres actions qui écrivent la même donnée. Le même défaut
  ailleurs dans le **même mécanisme** se corrige dans le lot ; un défaut
  différent trouvé en chemin se signale (PÉRIMÈTRE : ticket s'il est sûr,
  `en_suspens.md` sinon).
- Relire sa propre correction avec
  `.claude/skills/relire-un-changement-nihonjo/SKILL.md`.

## 6. Vérifier et fermer

1. Les essais selon ce qui a changé : `.claude/skills/verifier-nihonjo/SKILL.md`
   (un échec au hasard connu se relance avant d'être pris pour une
   régression).
2. Le ticket, comme le décrit `backlog/README.md` :
   ```bash
   git mv backlog/todo/BL-NNN.md backlog/done/BL-NNN.md
   ```
   puis `done: AAAA-MM-JJ` (après `added`) et `valide: non` dans l'en-tête,
   et dans le corps **Correction** (la cause en une phrase, les fichiers),
   **Tests** (l'essai ajouté, vu en échec puis réussi) et **Comment
   tester** (les étapes pour José). Dans `production-readiness.md` : son
   état aussi.
3. `bash scripts/backlog-index.sh` puis `bash scripts/check-docs.sh`
   (code 0).
4. Le carnet : si la cause était trompeuse, une entrée dans
   `carnet_agent/journal/` (symptôme, vraie cause, leçon) ; un point
   d'`en_suspens.md` réglé se barre, daté. Si le piège est silencieux et
   général, le proposer comme règle (`carnet_agent/idees.md`).
5. La réponse : la cause, l'essai, et la ligne « **Pas vérifié** : … »
   (`verifier-nihonjo`, § 7).

Si un défaut a suivi un chemin que le tableau du § 3 ne prévoyait pas,
y ajouter la ligne : c'est ainsi qu'il reste utile.

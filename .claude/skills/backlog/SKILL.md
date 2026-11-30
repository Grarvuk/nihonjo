---
name: backlog
description: Lire, ajouter, reprioriser, fermer ou faire valider les tickets du backlog de Nihonjo — un fichier par ticket (backlog/todo/BL-NNN.md ouvert, backlog/done/BL-NNN.md fait, backlog/suggestions/SUG-NNN.md idée), sommaire généré backlog/index.md, INBOX de José. À utiliser quand José cite un numéro BL- (ou un ancien T-), signale un problème, demande ce qui reste, l'état du projet, une relecture ou un audit, quand un défaut est trouvé et pas corrigé, ou à la fin de toute tâche.
---

# Tenir le backlog

Format, en-têtes, gravité, secteur et cycle : `backlog/README.md` (le lire avant d'écrire un ticket pour la première fois dans une session). L'organisation vient de la référence `over-9000-tokens-main`, en français.

| Chemin | Contenu |
| --- | --- |
| `backlog/index.md` | **GÉNÉRÉ** : tâches ouvertes par gravité, puis les idées. Le point d'entrée |
| `backlog/todo/BL-NNN.md` | une tâche ouverte : en-tête (machine) + détail (humain) |
| `backlog/humain/BL-NNN.md` | une tâche que seul José peut faire : en-tête `humain: date — raison` ; jamais prise par un agent |
| `backlog/done/BL-NNN.md` | la même, faite : `done:`, `valide: non` puis `oui`, Correction / Tests / Comment tester |
| `backlog/done/index.md` | **GÉNÉRÉ** : les tâches faites, les plus récentes d'abord |
| `backlog/INBOX.md` | les idées brutes de José, à formaliser |
| `backlog/production-readiness.md` | la cible, l'avis par domaine, une ligne par tâche bloquante |

⚠️ **Les anciens numéros T-NNN sont les BL-NNN de même numéro** (conversion du 14/11/2026). Un récit daté (`CHANGEMENTS_2026-10.md`, `carnet_agent/journal/`) qui cite « T-008 » parle de `BL-008`.

## Lire, faire le point
- `backlog/index.md` : Critique, puis Haute, Moyenne, Basse ; ouvrir les fichiers utiles. Une tâche **Critical** se signale en premier, dans tout compte rendu.
- Ne pas commencer une tâche sans la demande de José, sauf pour signaler une Critical.

## Traiter l'INBOX
Chaque entrée de `backlog/INBOX.md` devient un ticket (`todo/`, ou directement `done/` si c'est déjà fait), puis est retirée de l'INBOX. Chercher d'abord un ticket existant (`grep -ril "mot" backlog/todo backlog/done`) : compléter plutôt que doubler.

## Ajouter une tâche
1. `bash scripts/next-id.sh BL` (jamais réutiliser un numéro).
2. Gravité (`backlog/README.md`) et secteur.
3. Créer `backlog/todo/BL-NNN.md` (ou `backlog/humain/BL-NNN.md` si seul José peut la faire : compte, argent, signature, décision, publication — avec `humain: date — raison`) (en-tête et corps du README ; `added` = aujourd'hui ; `personal-data: yes` si elle touche aux données des comptes — `CLAUDE.md`, règles 9 et 11).
4. Bloque-t-elle la mise en ligne ? `production: true` et une ligne dans `production-readiness.md`.
5. `bash scripts/backlog-index.sh`.

## Fermer une tâche
1. `git mv backlog/todo/BL-NNN.md backlog/done/`.
2. En-tête : `done: AAAA-MM-JJ` (après `added`), `valide: non`. Corps : `- **Correction** : …`, `- **Tests** : …`, `- **Comment tester** : …` (étapes numérotées pour José).
3. Une note pour `CHANGEMENTS_AAAA-MM.md` si la tâche change le produit (skill `redaction-doc-agents`).
4. `bash scripts/backlog-index.sh`, puis `bash scripts/backlog-index.sh --check`.

## José valide (ou refuse)
- Validée : `valide: oui` et `- **Validée** AAAA-MM-JJ` ; régénérer.
- Pas bonne : ajouter ce qui ne va pas, et rouvrir (`git mv` vers `todo/`, retirer `done` et `valide`) ou créer une tâche de suite qui la cite.

## Compte rendu
Les numéros `BL-` ajoutés, fermés ou modifiés, les Critical d'abord. Pas le contenu des tickets : il est dans les fichiers.

## La gravité Imperative

Au-dessus de Critical. **Seul José la donne**, à la main (tour de contrôle, « Transformer un texte en tickets »). Un agent ne l'écrit jamais, ni en créant ni en repriorisant : une urgence trouvée par un agent est Critical.

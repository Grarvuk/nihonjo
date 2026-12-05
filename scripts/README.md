# scripts — les outils de tenue du projet

Des scripts pour les agents (et pour José) qui tiennent le backlog et la doc de Nihonjo à jour. Ils se lancent depuis
n'importe où (chacun se place à la racine du projet). Sous Windows, `bash` est celui de Git for Windows (Git Bash).

Les outils de l'application elle-même (données, captures, sauvegarde de la base en ligne) sont ailleurs : `outils/`.

| Script | Ce qu'il fait | Quand le lancer | Code de sortie |
| --- | --- | --- | --- |
| `bash scripts/backlog-index.sh` | Régénère `backlog/index.md` et `backlog/done/index.md` à partir des en-têtes des tickets. `--check` n'écrit rien ; `--dump` sort une ligne par en-tête (champs séparés par des tabulations). | Après toute création, modification ou déplacement de ticket. | `--check` : 1 si un sommaire n'est plus à jour. |
| `bash scripts/next-id.sh BL` (ou `SUG`) | Donne le prochain numéro libre de tâche (cherche dans `todo/`, `humain/` et `done/`) ou d'idée (`suggestions/`). | Avant de créer un ticket ou une idée. | 2 si l'argument manque. |
| `bash scripts/check-docs.sh` | Vérifie que les index disent vrai (détail ci-dessous) et lance `backlog-index.sh --check`. N'écrit rien. | Après toute modification de doc ou de ticket, avant de rendre la main. | 1 et la liste des écarts si l'un d'eux ment. |
| `python scripts/check_licenses.py .` | Contrôle les licences des bibliothèques installées (npm, Python, PHP) contre la règle de José. | Après tout ajout ou mise à jour de bibliothèque (skill `reutiliser-avant-de-coder`). | 1 si un paquet livré a une licence refusée ou inconnue. |

## Ce que contrôle `check-docs.sh`

Écrit pour BL-043 : le 19/11, `backlog/index.md` est resté périmé après l'ajout de 14 tickets, et rien ne le signalait.

| Contrôle | Pour corriger |
| --- | --- |
| Une page `doc_pour_agents/*.md` (hors `README.md`) manque au tableau de `doc_pour_agents/README.md` (lien `(page.md)`). | L'inscrire au tableau. |
| La même page, ou `doc_pour_agents/decisions/`, manque à la table « DOC DE CONCEPTION » de `CLAUDE.md` (BL-066). | Y ajouter sa ligne « à lire quand… ». |
| Une compétence `.claude/skills/<nom>/SKILL.md` manque au tableau AIGUILLAGE de `CLAUDE.md`. | Y ajouter sa ligne. |
| Un `.md` cite encore `tickets/`, l'emplacement du backlog avant le 14/11/2026. | Remplacer par `backlog/` (ou `doc_pour_agents/decisions/`). |
| Un ticket de `backlog/todo/` ou `backlog/humain/` porte `done:`, ou un ticket de `backlog/done/` ne le porte pas. | Déplacer le ticket, ou corriger son en-tête (`backlog/README.md`, « Le cycle »). |
| Une tâche ouverte (`todo/` ou `humain/`) `production: true` manque à `backlog/production-readiness.md`. | Y ajouter sa ligne au tableau « Les tâches qui bloquent ». |
| Un sommaire du backlog est périmé (`backlog-index.sh --check`). | `bash scripts/backlog-index.sh`. |

Ce qui échappe au contrôle de l'ancien `tickets/` : `archives/`, `_a_supprimer/`, `carnet_agent/journal/`, `CHANGEMENTS_*`, et
les fiches de tickets elles-mêmes (`backlog/todo|done|humain|suggestions/`), récits datés qui citent leur origine. Une
ligne qui présente `tickets/` comme du passé (« avant », « ancien », « jusqu'au »…) est tolérée : garder ce mot sur la
**même ligne** que l'ancien `tickets/` : le script lit ligne par ligne.

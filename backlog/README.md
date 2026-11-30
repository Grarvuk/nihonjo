# Backlog — comment il marche

Le travail qui reste sur Nihonjo. **Les agents le tiennent à jour** : José fait des demandes, spontanées ou en citant un numéro (« fais BL-012 »), et n'a jamais à modifier, déplacer ou numéroter quoi que ce soit ici.

Organisation reprise de la référence de documentation des projets de José (`over-9000-tokens-main`, dossier `backlog/`), en français. Avant le 14/11/2026, les tickets vivaient dans `tickets/` (`BACKLOG.md` en tableau, fiches `tasks/totest/T-NNN-*.md`) : **T-NNN est devenu BL-NNN, même numéro** (T-007 → BL-007).

## L'organisation

```
backlog/
├── README.md                  ← ce fichier : format et règles (écrit à la main)
├── INBOX.md                   ← les idées brutes de José, à formaliser en tickets
├── index.md                   ← tâches ouvertes par gravité, puis les idées (GÉNÉRÉ)
├── production-readiness.md    ← ce qui bloque la mise en ligne (écrit à la main)
├── todo/                      ← tâches ouvertes, un fichier chacune : BL-NNN.md (les agents les font)
├── humain/                    ← tâches que seul José peut faire, un fichier chacune : BL-NNN.md
├── done/                      ← tâches faites, un fichier chacune : BL-NNN.md
│   └── index.md               ← les tâches faites, les plus récentes d'abord (GÉNÉRÉ)
└── suggestions/               ← idées produit, une par fichier : SUG-NNN.md
```

Les décisions d'architecture (anciennement `tickets/decisions/`) sont dans `doc_pour_agents/decisions/`.

**Une information n'est écrite qu'à un endroit.** Le détail d'une tâche n'existe que dans son `BL-NNN.md` ; les deux `index.md` sont construits à partir des en-têtes par `bash scripts/backlog-index.sh` (versionnés, pour être lus sans rien lancer). **Ne jamais les modifier à la main** : régénérer.

Principes :
- **Le dossier donne l'état, l'en-tête donne la gravité.** Changer la priorité d'une tâche modifie son en-tête, pas sa place.
- **Un fichier par ticket** : un historique git lisible par ticket, peu de conflits.
- **Rien ne se perd.** Un numéro n'est jamais réutilisé, un ticket n'est jamais supprimé : une tâche faite reste dans `done/`, une idée refusée dans `suggestions/`.

## Ce qui va où

`todo/` est **le seul endroit** pour ce qui reste à faire, quelle que soit l'origine : un défaut trouvé par un agent et pas corrigé dans le lot en cours (règle PÉRIMÈTRE de `CLAUDE.md`), un défaut signalé par José, les constats d'une relecture ou d'un audit, une proposition de la tour de contrôle que José a acceptée.

- `INBOX.md` : José y jette ses idées en vrac ; un agent les formalise en tickets (`todo/`, ou `done/` si c'est déjà fait), puis les retire de l'INBOX.
- `carnet_agent/en_suspens.md` reste le carnet des agents : seulement les défauts soupçonnés, encore à vérifier, et ce qui a été livré sans vérification. Un défaut sûr n'y va pas : c'est un ticket de `todo/`. Un point d'`en_suspens.md` qui se confirme devient un ticket et s'y barre avec son numéro.
- Les idées produit qui attendent la décision de José : `suggestions/` ; acceptée, une idée devient une tâche.

## Pour José : `humain/`

Une tâche que les agents **ne peuvent pas** mener au bout va dans `humain/` au lieu de `todo/` : ouvrir ou payer un compte
(Play Console, AdMob, OVH), signer ou détenir un secret (clé de signature, mot de passe FTP), trancher (statut juridique,
droits, prix), publier sous le nom de José (forums, réseaux), tout ce qui demande d'être là physiquement. Les `question`
y vont aussi. L'en-tête porte `humain: AAAA-MM-JJ — la raison en une ligne` (affichée dans `index.md`).

- **Le Développeur ne les prend jamais** (il ne lit que `todo/`). S'il est bloqué sur une tâche de `todo/` (STATUT
  BLOQUÉ : information, accès ou décision manquants), il la déplace lui-même dans `humain/` avec sa raison.
- **Une tâche mixte** : découper. La partie que José doit faire va dans `humain/`, la partie code reste dans `todo/`
  (et cite l'autre : « après BL-025 »).
- **José l'a faite** : le fichier passe dans `done/` (comme une autre). **Débloquée** (José a répondu, ouvert le
  compte) : le fichier revient dans `todo/`, avec `- **Débloquée** AAAA-MM-JJ : …` dans le corps, et l'en-tête `humain` retiré.

## Gravité

| Niveau (`severity`) | Quand |
| --- | --- |
| **Imperative** (impérative) | **Donnée par José seul, à la main** (tour de contrôle, « Transformer un texte en tickets »). Avant tout le reste, Critical compris. **Jamais par un agent** : un agent qui trouve une urgence met Critical. |
| **Critical** (critique) | Faille exploitable, perte ou corruption de données (la base `data/` de tous les comptes), fonction principale cassée. Avant toute nouveauté. |
| **High** (haute) | Défaut qui casse une fonction utilisée ou bloque un utilisateur ; préalable de la mise en ligne. |
| **Medium** (moyenne) | Défaut gênant avec contournement, dette qui coûtera, fonction attendue. |
| **Low** (basse) | Confort, finition, idée à étudier. |

## Le secteur

`secteur` dit à quel domaine du projet appartient la tâche, pour choisir quoi faire (« cette semaine, la sécurité ») et voir où il en est : `produit`, `ux`, `technique`, `securite`, `juridique`, `paiement`, `distribution`, `marketing`, `exploitation`, `documentation`, `mesure`. Plusieurs, séparés par des virgules ; le premier est le principal. `tags` garde les mots-clés libres (`#accueil #progression`).

## Une tâche ouverte : `todo/BL-NNN.md`

```markdown
---
id: BL-019
title: Titre court qui commence par un verbe
type: feature        # bug | security | debt | feature | doc | question
severity: Medium     # Critical | High | Medium | Low (Imperative : José seul)
production: false    # true quand elle bloque la mise en ligne (alors listée dans production-readiness.md)
personal-data: no    # yes quand elle touche aux données des comptes (exposition, conservation, suppression)
added: 2026-11-14
secteur: produit, ux
tags: #accueil
---

# BL-019 — Titre court qui commence par un verbe

- **Constat** : ce qui se passe, où (fichiers, fonctions), comment le reproduire.
- **Impact** : pour qui, à quel point.
- **Piste** : la correction proposée (facultatif).
- **Origine** : d'où vient la tâche (« demande de José », « relecture du 14/11 », « tour de contrôle, proposition n° 3 »).
```

L'en-tête (entre les `---`) est pour les machines : le script le lit. Une clé par ligne ; un `:` est permis dans le titre, un retour à la ligne non. Les valeurs de `type` et `severity` restent en anglais (ce sont celles du script de la référence). Le corps est pour les humains : on y ajoute au fil du temps `- **Repriorisée** AAAA-MM-JJ : raison`, `- **Mise à jour** AAAA-MM-JJ : …`, et à la fin `- **Correction** : …` et `- **Tests** : …` (ou `- **Décision** : …` pour une `question`).

## Une tâche faite : `done/BL-NNN.md`

Le même fichier, déplacé (`git mv backlog/todo/BL-NNN.md backlog/done/`), avec dans l'en-tête `done: AAAA-MM-JJ` (après `added`) et `valide: non`, et dans le corps :

```markdown
- **Correction** : ce qui a été fait (fichiers).
- **Tests** : essais ajoutés ou vérification faite.
- **Comment tester** : les étapes pour que José valide.
```

**Valider** : José essaie ; l'agent passe `valide: non` à `valide: oui` et ajoute `- **Validée** AAAA-MM-JJ`. Une tâche abandonnée va aussi dans `done/`, avec `- **Abandonnée** AAAA-MM-JJ : raison` (et une décision dans `doc_pour_agents/decisions/` si le raisonnement mérite d'être gardé).

## Une idée : `suggestions/SUG-NNN.md`

En-tête : `id`, `title`, `status` (`to-study | accepted | rejected`), `value` (1–5), `effort` (S, M, L, XL), `priority` (P1, P2, P3), `added` ; acceptée : `decided` et `became: BL-NNN` ; refusée : `decided` et une ligne `- **Refusée** AAAA-MM-JJ : la raison de José`. Une idée refusée n'est jamais reproposée.

## Le cycle, sur les fichiers

```
1. bash scripts/next-id.sh BL                 → BL-019 (cherche dans todo/ ET done/)
2. créer backlog/todo/BL-019.md
3. bash scripts/backlog-index.sh              → index.md à jour
   … travail …
4. git mv backlog/todo/BL-019.md backlog/done/BL-019.md
   + « done: date » et « valide: non » dans l'en-tête, Correction / Tests / Comment tester dans le corps
5. bash scripts/backlog-index.sh              → index.md et done/index.md à jour
6. si la tâche est dans production-readiness.md : son état devient « Faite le … »
7. bash scripts/backlog-index.sh --check      → code 1 si un sommaire n'est plus à jour
```

Sous Windows, `bash` est celui de Git for Windows (Git Bash) ; les scripts écrivent en fins de ligne LF.

## Le Développeur (boucle de gookup) et la tour de contrôle

La boucle « Développeur » de gookup prend la première tâche de `todo/` par gravité (Imperative, Critical, High, Medium, Low), puis par numéro, en sautant les `question` ; on peut lui demander un ou plusieurs secteurs. Elle ne lit jamais `humain/` ; une tâche sur laquelle elle est bloquée y part, avec sa raison. Elle code, fait relire, puis déplace le fichier dans `done/` (`valide: non`) et régénère les sommaires. Le Greffier de la tour inscrit ici, selon ce fichier, les propositions que José a acceptées.

## Règles pour les agents

- **Ajouter** une tâche dès qu'un défaut est trouvé et pas corrigé dans le lot en cours. Si elle bloque la mise en ligne : `production: true` et une ligne dans `production-readiness.md`.
- **Classer** : ce que seul José peut faire va dans `humain/`, pas dans `todo/` (voir « Pour José »).
- **Fermer** en déplaçant le fichier dans `done/` (voir le cycle) ; ne jamais le supprimer.
- **Régénérer** les sommaires après chaque changement de ticket.
- **Ne pas** commencer une tâche du backlog sans la demande de José, sauf une **Critical** : la signaler d'abord.
- Le skill `backlog` décrit ces opérations pas à pas.

---
name: redaction-doc-agents
description: Écrire ou mettre à jour la documentation et les commentaires de code de Nihonjo — CLAUDE.md, contexte.md, doc_pour_agents/, CHANGEMENTS_AAAA-MM.md, CHARTE_GRAPHIQUE.md, backlog, carnet_agent, en-têtes de fonction. À utiliser dès qu'un .md du projet est créé ou modifié, ou qu'un commentaire est ajouté au code.
---

# Écrire la doc et les commentaires de Nihonjo

Même forme que la doc d'odyvresse_all (dont ce skill est adapté) : c'est ce
qui fait qu'un agent qui arrive froid trouve en trois lignes pourquoi une
fonction est écrite ainsi.

## La règle qui commande toutes les autres : le POURQUOI

Un commentaire qui paraphrase le code ne vaut rien — le code est déjà là. Ce
qui manque toujours, c'est **la raison**, et surtout **le défaut que la ligne
ferme**.

```
// ✗ Crée une nouvelle feuille
// ✓ Une feuille NEUVE par mot : réutiliser l'ancienne empilerait ses
//   écouteurs (un clic sur « Suivant » sauterait plusieurs mots).
```

Quand un choix a été pris **contre** une alternative évidente, dire laquelle
et pourquoi elle a été écartée (« pas d'UPSERT : exige SQLite 3.24 »).

## ⚠️ signale un PIÈGE RÉEL, jamais une emphase

Un ⚠️ veut dire : « ici, quelqu'un s'est déjà fait avoir, et le symptôme ne
désignait pas la cause ». Il mérite sa place pour un comportement qui échoue
**sans erreur visible** (`foreign_keys` OFF, clic avalé par un re-rendu), une
perte de données silencieuse (`data/` écrasé par FTP), un ordre
contre-intuitif. Trois ⚠️ à la suite sans incident raconté : deux de trop.

## La forme

- **En français**, noms de fonctions et de variables compris.
- **Des tableaux** pour tout ce qui est « cas → conséquence », « v1 → v2 ».
- **Des chiffres mesurés et datés** : « 1 034 mots », « ~300 Ko », pas
  « beaucoup ».
- **Nommer fichiers et fonctions exactement** (`Depot::importerMots`,
  `assets/js/vues/exercice.js`) — **jamais de numéros de ligne** : ils
  périment à la première modification.
- Les limites connues se **déclarent** avec leur raison.

## Où écrire quoi

**Ce qu'on a trouvé → où le noter** (défaut, point à vérifier, idée,
mécanique, décision, piège, récit du mois) : la table « Où je note ça ? » de
`CLAUDE.md`, § BACKLOG — elle seule fait foi, ne pas la recopier ici (BL-030).

Elle ne couvre pas les fichiers qui portent les règles et la forme :

| fichier | contenu |
|---|---|
| `CLAUDE.md` | les règles qui ne se devinent pas, l'aiguillage vers les skills — court |
| `contexte.md` | la pile, l'arborescence, comment lancer |
| `.claude/skills/*/SKILL.md` | comment travailler sur une classe de tâche, les pièges |
| `CHARTE_GRAPHIQUE.md` | jetons, polices, règles visuelles |

⚠️ **Mettre à jour la doc fait partie du travail, pas après.** Une section qui
ment est pire qu'absente. Un point traité se barre et renvoie vers la section
qui le décrit.

## Après toute modification de doc : `bash scripts/check-docs.sh`

Une page absente d'un index est invisible aux agents, et un index qui ment
ne lève aucune erreur. Le script (BL-043) échoue, avec la liste des écarts,
si une page de `doc_pour_agents/` manque à son `README.md` ou à la
table « DOC DE CONCEPTION » de `CLAUDE.md` (BL-066), si une compétence
de `.claude/skills/` manque à l'AIGUILLAGE de `CLAUDE.md`, si un `.md` cite
l'ancien `tickets/` comme un emplacement vivant, si un `done:` est mal placé,
si une tâche ouverte `production: true` manque à
`backlog/production-readiness.md`, ou si les sommaires du backlog sont
périmés. Le lancer avant de rendre la main ; les autres scripts :
`scripts/README.md`.

## ⚠️ Documenter n'est pas corriger

Une tâche de doc porte sur les `.md`. Un défaut découvert en rédigeant se
**signale**, il ne se corrige pas dans la foulée : s'il est sûr, il devient un
ticket `backlog/todo/BL-NNN.md` (skill `backlog`) ; s'il reste à vérifier, une
note de `carnet_agent/en_suspens.md`. Et l'inverse : une tâche de code ne
devient pas une réécriture de la prose alentour.

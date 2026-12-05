---
name: relire-un-changement-nihonjo
description: Relire un changement de Nihonjo (le diff en cours, un lot d'un autre agent, un ticket qui revient de done/) en déroulant les douze règles de CLAUDE.md qui ne lèvent aucune erreur — filtre du compte sur le SQL, Base::ouvrir, migration nouvelle, appeler() et echapper(), PHP 7.4, rien dans localStorage, mode dev par variable d'environnement seulement, data/ et api/config*.php en 403. À utiliser avant de rendre un lot, avant de le valider, ou quand on demande une relecture ou une revue de code.
---

# Relire un changement

Les douze règles de `CLAUDE.md` ont un point commun : **les violer ne casse
rien de visible**. Le code tourne, les essais passent pour qui teste seul, et
le défaut se voit des semaines plus tard (un compte qui voit les mots d'un
autre, une cascade qui ne joue pas, la base téléchargeable). Une relecture
qui se contente de « ça marche » ne les trouve pas : il faut les **chercher**,
une par une, dans le diff.

Ce que cette compétence n'est pas :

| besoin | où |
|---|---|
| lancer les essais avant de rendre la main | `.claude/skills/verifier-nihonjo/SKILL.md` |
| partir d'un symptôme pour trouver un défaut | `.claude/skills/corriger-un-defaut-nihonjo/SKILL.md` |
| juger l'exposition du site en ligne en entier | `doc_pour_agents/securite.md` |

## 1. Délimiter le changement

```bash
git status --short                 # ce qui est touché, y compris les fichiers nouveaux (??)
git diff                           # non indexé
git diff --cached                  # indexé
git diff <commit>..HEAD            # un lot déjà commité
```

⚠️ `git diff` ne montre pas les fichiers **non suivis** (`??`) : les lire en
entier. Un fichier nouveau (une classe PHP, une vue) est justement celui qui
n'a jamais été relu.

Lister les fichiers touchés et, pour chacun, cocher les lignes du tableau
de la section 2 qui le concernent (par le dossier ou par ce que le diff
contient). Relire **le fichier autour du diff**, pas seulement les lignes
`+` : une requête ajoutée peut réutiliser une variable sans filtre écrite
plus haut.

## 2. Les contrôles, fichier par fichier

| touché | règle | chercher | défaut si absent |
|---|---|---|---|
| `api/**/*.php` avec du SQL sur `mot`, `chapitre`, `mot_chapitre`, `progression`, `kana_progression` | 9 | chaque requête porte `VISIBLE_MOT`, `VISIBLE_CHAPITRE` ou `utilisateur_id = :u` (`Depot`) ; une écriture vérifie que la ligne appartient au compte (ou que le compte est administrateur pour le cours) | un compte lit ou modifie les mots d'un autre, sans erreur |
| idem | 9 | une clé de chapitre de compte est `nom@id` ; un fichier échangé porte le **nom** | import/export qui mélange les comptes |
| idem | 12 | « Mes mots » reste imposé par le serveur (`Depot::lierMesMots`, `assurerMesMots`) : ni renommé, ni supprimé, aucun mot du compte n'en sort | la règle ne tient que dans la page, F12 la contourne |
| tout `api/` | 3 | aucun `new PDO` hors de `Base::ouvrir` (`grep -rn "new PDO" api/`) | `foreign_keys` OFF : les `ON DELETE / ON UPDATE CASCADE` ne jouent pas |
| `api/lib/Base.php`, schéma | 4 | le changement de schéma est une **nouvelle** entrée à la fin de `Base::MIGRATIONS` ; aucune migration déjà livrée n'est modifiée (`git diff` sur les entrées existantes = refus) | rien ne change sur une base qui tourne (`PRAGMA user_version`) |
| tout `.php` | 8 | syntaxe PHP 7.4 : pas de `match`, de types union (`int\|string`), de `readonly`, de `str_contains` / `str_starts_with` / `str_ends_with`, d'arguments nommés, de `?->`, de `enum`, de promotion de constructeur | erreur fatale chez OVH seulement (Docker est en PHP 8.3) |
| `api/config*.php`, `api/lib/Authentification.php`, `api/index.php` | 10 | le mode `dev` ne s'active que par `getenv('NIHONJO_AUTH') === 'dev'` ; aucune clé de `config.php` / `config.local.php` ne peut le choisir | en ligne, n'importe qui se connecte sous l'adresse qu'il envoie |
| `assets/js/**/*.js` | 5 | aucun `fetch(` hors de `assets/js/api.js` (`grep -rn "fetch(" assets/js \| grep -v api.js`) ; les écritures passent par `appeler(action, corps)` | 415, ou le jeton `X-Nihonjo-Jeton` absent (401) |
| idem | 5 | tout texte venu de la base (mot, traduction, nom de chapitre, pseudo, adresse) passe par `echapper()` (`assets/js/utils.js`) avant un `innerHTML` ou un gabarit `` `…${…}…` `` qui y finit | injection de HTML par un nom de chapitre ou un pseudo |
| idem | 11 | aucun `localStorage`, `sessionStorage`, `memoire.ecrire` nouveau ; une préférence nouvelle = une clé de `Depot::CLES_PREFERENCES` + `preference()` / `ecrirePreference()` (`etat.js`) | le réglage ne suit pas le compte d'un appareil à l'autre |
| idem | 6 | un re-rendu (`innerHTML`) déclenché par `change` / `blur` / `input` ne reconstruit pas un bouton qu'on peut être en train de cliquer ; une vue qui remplace un nœud ne garde pas de référence à l'ancien | clic avalé en silence ; écouteur sur une feuille disparue |
| `assets/css/nihonjo.css` | 7 | un jeton du thème sombre changé l'est **deux fois** (`@media (prefers-color-scheme: dark)` et `:root[data-theme="sombre"]`) ; pas de `backdrop-filter`, `transform`, `filter` sur un parent d'élément `position: fixed` | thème cassé dans un seul cas ; barre du téléphone collée en haut |
| `api/amorce/`, `archives/v1/data_cours.js` | 1 | le changement ne prétend pas ajouter du vocabulaire à une base qui tourne (il faut un import) | aucun effet, sans erreur |
| mise en ligne : `.htaccess`, `*/.htaccess`, `construire_version_prod.bat`, `doc_pour_agents/deploiement.md` | 2 | `data/.htaccess` (`Require all denied`), `api/.htaccess` (`FilesMatch ^config(\.local)?\.php$`) et `api/lib/.htaccess` sont toujours copiés et toujours fermants : `data/nihonjo.sqlite`, `api/config.php`, `api/config.local.php` répondent **403** ; `construire_version_prod.bat` ne copie ni `data/nihonjo.sqlite` ni les secrets | la base de **tous** les comptes se télécharge par une URL, ou la base locale écrase la production |

La liste des réponses attendues en ligne (403, 401, 404) est le tableau
« Ce qui est public, ce qui répond 403 » de `doc_pour_agents/securite.md`.

## 3. Les preuves, pas l'impression

- **Règle 9 : un essai à deux comptes.** Une requête nouvelle sur les tables
  du compte se couvre dans `tests/api_test.php`, sur le modèle de l'essai
  « isolement : les mots et chapitres d'un compte sont invisibles aux
  autres ». Lancer `php tests/api_test.php` (ou
  `docker compose exec nihonjo-app php tests/api_test.php`). Si le lot
  ajoute une requête sans essai à deux comptes, c'est un défaut de la
  relecture même si la requête est juste.
- **Règle 8** : `php -l` ne suffit pas si le PHP local est en 8.x ; relire
  à la main la liste de la section 2.
- **JS** : `node --check assets/js/<fichier>.js` sur chaque fichier touché.
- **Mise en ligne** : les URL à essayer après l'envoi sont en fin de
  `construire_version_prod.bat` et dans `doc_pour_agents/deploiement.md`.
- Ne pas écrire « vérifié » pour ce qui n'a été que lu : dire « lu, non
  essayé » (`carnet_agent/LISEZ-MOI.md`, réflexe 4).

## 4. Rendre la relecture

Pour chaque défaut trouvé : le fichier, la fonction, la règle, le scénario
concret (« le compte 2 appelle `chapitre.renommer` avec la clé `animaux@1` :
le chapitre du compte 1 est renommé »).

| le défaut | que faire |
|---|---|
| dans le lot qu'on relit et qu'on écrit soi-même | le corriger dans le lot, puis relire à nouveau la ligne du tableau |
| dans le lot d'un autre (relecture pour valider) | le dire dans le compte rendu ; le lot n'est pas validé |
| sûr, mais hors du lot (code voisin, ancien) | un ticket `backlog/todo/BL-NNN.md` (compétence `backlog`) — **PÉRIMÈTRE** : ne pas le corriger dans la foulée |
| soupçonné, à vérifier | une note de `carnet_agent/en_suspens.md` |

Une faille exploitable ou une perte de données possible (règles 2, 3, 9,
10) est **Critical**, et se signale en premier dans le compte rendu.

Si une règle a été violée d'une façon que le tableau ne prévoyait pas,
ajouter la ligne ici : c'est ainsi que la liste reste juste.

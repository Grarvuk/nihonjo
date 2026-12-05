# doc_pour_agents — la base de connaissances des agents qui développent Nihonjo

Ces pages sont écrites **pour les agents** (Claude Code et les autres) qui modifient Nihonjo, pas pour les utilisateurs. `CLAUDE.md` donne la version courte et les règles ; ici, la profondeur : une mécanique par fichier, ce qui casse, et pourquoi c'est fait ainsi.

Équivalent du dossier `doc_for_agents/` de la référence (`over-9000-tokens-main`), en français et découpé selon les mécaniques de Nihonjo.

| Fichier | Ce qu'on y trouve | La référence |
| --- | --- | --- |
| [architecture.md](architecture.md) | Vue d'ensemble de la v2 : couches, démarrage, routage, état en mémoire, préférences | architecture, frontend |
| [api.md](api.md) | Le point d'entrée PHP, les actions et leurs contrats, les erreurs | api-reference |
| [schema_bdd.md](schema_bdd.md) | Chaque table et colonne, les migrations, le filtre du compte | data-model |
| [comptes_et_connexion.md](comptes_et_connexion.md) | Google (Firebase), Discord, jeton, cookies, modes de connexion, droits | security-and-multi-user |
| [securite.md](securite.md) | Exposition en ligne : ce qui est public et ce qui répond 403, le `.htaccess` racine section par section (HTTPS, HSTS, CSP, X-Frame-Options), « CSP en rapport seul, HSTS court », Capacitor ≥ 8.4.3 | security-and-multi-user |
| [exercices.md](exercices.md) | Les exercices, la vérification des réponses, la progression | domaine propre à Nihonjo |
| [donnees_et_migration.md](donnees_et_migration.md) | Amorce, imports, exports, sauvegarde, reprise de la v1 | data-model, configuration |
| [deploiement.md](deploiement.md) | Lancer en local (Docker), construire la version en ligne, OVH, Android | configuration, operations |
| [sauvegarde.md](sauvegarde.md) | La copie quotidienne de la base de production hors d'OVH (clé, tâche planifiée), la restauration d'essai et la vraie | operations |
| [defi_discord.md](defi_discord.md) | Le « défi du jour » Discord : cinq mots du cours envoyés chaque jour par webhook (tâche planifiée OVH, `api/defi_discord.php`), l'adresse du webhook comme secret | operations |
| [registre_licences.md](registre_licences.md) | Politique des licences, copyleft faible gardé et pourquoi, seuils à surveiller, bibliothèques choisies (ou faites maison), dernier contrôle | third-party-licenses |
| [decisions/](decisions/) | Une décision d'architecture par fichier (`D-NNN-*.md`), avec ses options écartées | decisions-and-preferences |

Ailleurs, et pas ici : les pièges vécus et les préférences de José sont dans `carnet_agent/` (`LISEZ-MOI.md`, `en_suspens.md`, `travailler_avec_jose.md`), le travail à faire dans `backlog/`, la charte visuelle dans `CHARTE_GRAPHIQUE.md`.

## Tenir ces pages à jour

- **Vraies, toujours** : une modification qui rend une phrase fausse la corrige dans le même lot (skill `redaction-doc-agents`).
- **Une page par mécanique** qui demande plus d'un paragraphe, en minuscules et tirets bas (`notifications.md`), avec en tête son `title` et son `domain`.
- **L'inscrire** dans le tableau ci-dessus **et** dans la table « DOC DE CONCEPTION » de `CLAUDE.md` (« à lire quand… », BL-066) : une page absente de ces index est invisible aux agents ; `bash scripts/check-docs.sh` échoue si elle manque à l'un des deux.
- **Une décision** : `decisions/D-NNN-slug.md` d'après `decisions/_MODELE.md` (le numéro ne change jamais).

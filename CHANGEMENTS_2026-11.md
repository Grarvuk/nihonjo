# Changements — novembre 2026

Journal orienté « pourquoi ». Le comment est dans `doc_pour_agents/`.
Octobre : `CHANGEMENTS_2026-10.md`.

## 1. Les chapitres « Page 45 »… deviennent « Chapitre 1 »… (12/11)

José : « Renomme les chapitres qui sont nommés d'après une page, en les
renommant chapitre X. Le numéro de page la plus petite a 1 […] mets
l'information quelque part, que ces chapitres sont basés sur le manuel
d'apprentissage de japonais. »

| clé (inchangée) | avant | après |
|---|---|---|
| `vocabulaire_p_45` | Page 45 | Chapitre 1 |
| `vocabulaire_p_65` … `vocabulaire_p_203` | Page 65 … Page 203 | Chapitre 2 … Chapitre 10 |
| `vocabulaire_p_219` | Page 219 | Chapitre 11 |

**Seul l'affichage change** (`libelleChapitre`, `utils.js`) : renommer les
clés aurait demandé de modifier la base en ligne, et cassé les chapitres
cochés de chaque compte (préférence `chapitres_coches`) comme les fichiers
déjà exportés. Le numéro est le rang de la page parmi les chapitres du
manuel présents : une page ajoutée au cours (`vocabulaire_p_237`) devient
« Chapitre 12 » sans rien toucher.

**D'où ils viennent** : une phrase sous la catégorie, là où on choisit les
chapitres (accueil, « Quels mots réviser ») et dans le gestionnaire de
chapitres ; « Manuel de japonais, à partir de la page 81 » au survol d'un
chapitre et en surtitre de son détail.

## 2. Publicités : le greffon AdMob installé, rien d'affiché (12/11)

José veut des publicités sur le site et l'application Android. Installé : le
greffon `@capacitor-community/admob` (8.2.1) et, dans
`creer_application_android.bat`, la pose de l'identifiant d'application
AdMob dans le manifeste (`application_android/regler_admob.mjs`) — sans
elle, l'application se fermerait à l'ouverture. Identifiant d'essai de
Google tant que José n'a pas le sien. Ce qui reste (comptes AdSense et
AdMob, consentement, emplacements) et ce que demande le Play Store :
`doc_pour_agents/deploiement.md`, « Publicités et Play Store ».

## 3. Le backlog passe à un fichier par ticket : `tickets/` → `backlog/` (14/11)

José : « Fais directement les modifications nécessaires dans nihonjo afin
d'avoir l'architecture en .md demandée. » L'architecture demandée est celle de
la référence de documentation de ses projets (`over-9000-tokens-main`), que la
tour de contrôle utilise pour juger la doc de chaque projet, et que suit aussi
la boucle « Développeur » de gookup.

| avant | après |
|---|---|
| `tickets/BACKLOG.md` (un tableau, 🔴 / 🟡 / 🟢) | `backlog/todo/BL-NNN.md`, un fichier par tâche, gravité dans l'en-tête ; `backlog/index.md` généré |
| `tickets/tasks/totest/T-NNN-*.md` | `backlog/done/BL-NNN.md` avec `valide: non` (José n'a pas encore validé) |
| `tickets/INBOX.md` | `backlog/INBOX.md` |
| `tickets/decisions/D-NNN-*.md` | `doc_pour_agents/decisions/D-NNN-*.md` |
| `T-NNN` | **`BL-NNN`, même numéro** (T-007 → BL-007) |
| prochain numéro : un `ls … sed` | `bash scripts/next-id.sh BL` |

Pourquoi un fichier par ticket : la gravité se change dans l'en-tête sans
déplacer de ligne, chaque ticket a son historique git, et un script
(`scripts/backlog-index.sh`) refait le sommaire au lieu qu'on l'écrive à la
main. Ajouts propres à Nihonjo : le champ `secteur` (produit, ux, sécurité,
marketing…, déduit des anciens `#tags`) pour choisir quoi faire et voir où en
est chaque domaine, et `valide` pour l'étape « à tester par José », qui
n'existe pas dans la référence. Gravités : 🟡 normal → `Medium`, 🟢 → `Low`,
sauf BL-002 (mise en ligne), `High` et `production: true` : c'est le
préalable de la mise en ligne. Les récits datés (octobre, journal du carnet)
gardent leurs « T-NNN » : ils disaient vrai à leur date.

Aussi : `doc_pour_agents/README.md` (l'index des pages, comme la référence),
le skill `backlog`, `backlog/production-readiness.md`. Aucun fichier de
l'application ni la base n'ont changé.

## 4. Ce que seul José peut faire : `backlog/humain/` (19/11)

José : « Je veux que le max de tickets du backlog soit traité automatiquement, et avoir une
section backlog "humain" pour les tickets pas faisables par les agents. »

- **`backlog/humain/BL-NNN.md`** : une tâche qu'un agent ne peut pas mener au bout (compte à
  ouvrir ou payer, signature, secret, décision, publication sous le nom de José). En-tête
  `humain: AAAA-MM-JJ — raison`. Section « Pour José (humain) » dans `backlog/index.md`.
- **La boucle « Développeur »** ne lit que `todo/`, donc ne les prend jamais. Bloquée sur une
  tâche de `todo/` (STATUT BLOQUÉ), elle la déplace elle-même dans `humain/` avec sa raison.
- **Rangées le 19/11** : BL-015, BL-022, BL-023, BL-025, BL-027. BL-025 est découpée : le compte
  AdMob reste à José (BL-025), le code devient **BL-033** dans `todo/`.
- `scripts/next-id.sh` cherche aussi dans `humain/` ; `backlog-index.sh` lit `humain/`
  (colonne 18 du `--dump`).

## 5. La gravité « Imperative », au-dessus de Critical (19/11)

José veut une gravité plus haute que Critical, qu'il est seul à donner. `severity: Imperative` : donnée à la main par
José, dans la tour de contrôle (« Transformer un texte en tickets », page Backlog : il colle un texte, le Greffier
suggère des tickets, José corrige titres et gravités). **Jamais par un agent.** La boucle « Développeur » prend ces
tickets avant tous les autres ; `backlog-index.sh` leur donne une section « Impérative » en tête de `index.md`
(seulement quand il y en a). Règle dans `backlog/README.md` et le skill `backlog`.

## 6. Capacitor 8.4.3 : la faille de l'application Android corrigée (30/11)

BL-019 (critique). `@capacitor/android` 8.4.0, repris d'`odyvresse_app`, avait la faille GHSA-rvm3-566m-v7fv (du
contenu distant chargé à l'origine de l'application). `application_android/package.json` passe `android`, `core` et
`cli` en **8.4.3** ; `package-lock.json` suit, avec `glob` 14.0.7 et `minimatch` 11.0.9 (outils de construction).
`npm audit` : 0 vulnérabilité. APK refait (`sortie_android/Nihonjo-2026-11-30_1429.apk`), pas encore essayé sur
téléphone. `doc_pour_agents/deploiement.md` ne présente plus 8.4.0 comme voulue.

## 7. Les pages légales publiques (30/11)

BL-024. Quatre pages statiques, sans script ni connexion, dans `legal/` : `mentions-legales.html` (éditeur : la
micro-entreprise d'Odyvresse, BL-022 ; hébergeur OVH), `confidentialite.html` (données gardées et durées, Google /
Firebase, Discord, AdMob, OVH, droits RGPD), `cgu.html`, `supprimer-compte.html` (le bouton de « Mon compte », ou un
e-mail). Leur style : bloc « Pages légales » à la fin de `assets/css/nihonjo.css`. Liens : `liensLegaux()`
(`assets/js/composants.js`), sous l'écran de connexion et en bas de « Mon compte » ; dans l'application Android, ils
pointent vers le site (`urlServeur`). `construire_version_prod.bat` copie `legal/`. Reste à José : les mettre en
ligne, puis saisir les adresses dans la Play Console (BL-027).

## 8. Le `.aab` signé du Play Store (30/11)

BL-026. `creer_application_android.bat` fait maintenant, en plus de l'APK de debug, le **`.aab` release** que demande le
Play Store (`gradlew assembleDebug bundleRelease`), signé par une **clé d'envoi gardée hors du dépôt**
(`%USERPROFILE%\.nihonjo\`, créée au premier lancement par `application_android/regler_release.mjs`). Le même script
pose la signature dans `android/app/build.gradle` et un `versionCode` qui augmente à chaque construction (minutes depuis
le 01/01/2026). Il écrit aussi les empreintes SHA-1 à déclarer dans Firebase (`sortie_android/empreintes_sha1.txt`). L'APK de
debug garde la clé de debug, et donc la connexion Google qui marche déjà. Reste à José : sauvegarder la clé,
déclarer les empreintes dans Firebase, puis essayer depuis le test interne Play. Le détail :
`doc_pour_agents/deploiement.md`, « La version release ».

## 9. Consentement RGPD et bannière AdMob dans l'application (30/11)

BL-033. Nouveau `assets/js/publicites.js`, qui ne fait rien sur le site. Dans l'application Android, au démarrage :
d'abord le formulaire de consentement de Google (`requestConsentInfo`, puis `showConsentForm`, qui ne s'affiche que s'il
le faut). Ensuite, seulement si Google permet des publicités, le SDK démarre et une **bannière adaptative** se pose en bas
de l'écran. Elle est cachée pendant les exercices, l'écriture, les paires, les jeux des kana et des kanjis, et sur
l'écran de connexion. Sa hauteur passe dans la variable CSS `--hauteur-pub` : la navigation du téléphone et les messages
remontent d'autant. « Mon compte » montre, quand Google l'exige (en Europe), « Revoir mon choix pour les publicités ».
Le bloc d'annonces est celui d'ESSAI de Google (`assets/js/config_publicites.js`) ; le vrai se donne par
`NIHONJO_ADMOB_BANNIERE` à `creer_application_android.bat`. Reste à José (BL-025) : ses identifiants, le message RGPD
dans la console AdMob, `app-ads.txt`, l'essai sur un téléphone. Le détail : `doc_pour_agents/deploiement.md`,
« Publicités et Play Store ».

## 10. La série de jours et l'objectif du jour sur l'accueil (30/11)

BL-011 (tour de contrôle, proposition n° 1, inspirée de Duolingo et Bunpro) : donner une raison de revenir chaque
jour. À côté des anneaux de l'accueil, la pastille 火 de la maquette (« 4 jours de suite ») et une barre « 7 / 10 mots
aujourd'hui ». Un jour compte quand on a répondu à l'objectif (10 réponses par défaut, justes ou non ; « changer »
le règle, préférence `objectif_jour`). Un jour manqué par semaine est pardonné — le jour de repos, pour ne pas
punir — ; un second remet la série à zéro. Tout est compté et calculé au serveur, à l'heure de Paris (schéma v8,
table `activite_jour`), rien dans le navigateur. Le détail : `doc_pour_agents/exercices.md`, « La série de jours ».

## 11. Le rappel quotidien dans l'application Android (30/11)

BL-012 (tour de contrôle, proposition n° 2, inspirée de Duolingo et Anki) : chaque jour, à l'heure choisie (19:00 par
défaut), l'application Android envoie « 12 mots à rafraîchir » — les mots « à revoir » et les acquis dont la date de
rafraîchissement est arrivée. Rien les jours où il n'y a rien à faire, ni le soir où l'objectif du jour est atteint.
Des notifications locales (greffon `@capacitor/local-notifications`, MIT), posées pour les sept jours suivants et
refaites à chaque ouverture et à chaque retour à l'accueil (`assets/js/rappels.js`). Le réglage (actif, heure) est
une préférence du compte, `rappel`, dans « Mon compte » ; se déconnecter efface les rappels du téléphone. Le site
n'envoie rien. Le détail : `doc_pour_agents/deploiement.md`, « Rappel quotidien ».

## 12. La bibliothèque de chapitres partagés (30/11)

BL-013 (tour de contrôle, proposition n° 4, inspirée des paquets partagés d'Anki et des cours communautaires de
Memrise) : un compte **publie** un de ses chapitres (« Chapitres », bouton ⤒ du chapitre ; nom du manuel et leçon,
facultatifs) ; les autres le trouvent sous « Chapitres d'autres apprenants » → « Parcourir la bibliothèque » et le
**copient** en un clic. La copie est un chapitre à eux (« au_restaurant_2 » si le nom est pris) : les mots du cours y
sont rangés tels quels, ceux de l'auteur recréés dans leur compte (ou repris s'ils les ont déjà) et ajoutés à « Mes
mots ». Ce n'est pas un lien : ce que l'auteur change ensuite ne suit pas, et chacun garde sa progression. L'auteur
paraît sous son pseudo, ou « un apprenant » — jamais son adresse ni son nom chez Google ou Discord. Il retire sa
publication quand il veut ; un administrateur peut retirer celle de n'importe qui. Schéma v9 (table `publication`),
reprise par la sauvegarde complète. Le détail : `doc_pour_agents/api.md` et `schema_bdd.md`.

## 13. La base en ligne sauvegardée chaque jour hors d'OVH (30/11)

BL-032 : la base de production porte tous les comptes, et sa seule sauvegarde
était le bouton « Sauvegarde complète », à penser à cliquer. Désormais une
tâche planifiée du poste (`sauvegarder_production.bat installer`) télécharge
chaque jour le fichier SQLite par `api/sauvegarde_auto.php`, protégé par une
clé secrète (pas un compte Google : son jeton expire en une heure), le range
dans OneDrive et garde les 30 derniers. `sauvegarder_production.bat verifier`
fait une restauration d'essai sur une copie. À mettre en place une fois par
José (la clé sur le serveur) : `doc_pour_agents/sauvegarde.md`.

## 14. Les chapitres « JLPT N5 » et « JLPT N4 », prêts à importer (30/11)

BL-045 : Nihonjo ne servait qu'à qui a le manuel. Le vocabulaire des niveaux
N5 (717 mots) et N4 (668) est traduit en français dans `outils/jlpt/`, d'après
des listes libres (Jonathan Waller, CC BY, par open-anki-jlpt-decks, MIT), avec
les fichiers d'import (`import_jlpt_*.json`) et de relecture
(`relecture_jlpt_*.csv`). Les mots que le manuel a déjà sont repris tels quels :
l'import les range dans le chapitre JLPT sans les recopier. Une fois les
chapitres dans le cours, l'accueil propose « Pas de manuel ? Commencez par le
JLPT N5 », et la source est citée sous la catégorie. Reste à José : relire les
traductions puis importer (BL-064). Le détail :
`doc_pour_agents/donnees_et_migration.md`.

## 15. Essayer sans compte (30/11)

BL-046 (tour de contrôle, proposition n° 189, inspirée de Quizlet et Duolingo) :
un visiteur devait confier son compte Google ou Discord avant de voir quoi que
ce soit. L'écran de connexion a maintenant « Essayer sans compte » : dix
questions sur le premier chapitre du cours (le mot japonais, son sens à choisir
parmi quatre), puis un bilan qui dit « Créez votre compte pour garder vos
progrès » et ramène à la connexion. Les mots viennent d'une action publique en
lecture seule, `essai.mots`, bornée au cours commun ; rien n'est enregistré, ni
sur le serveur ni dans le navigateur. Le détail : `doc_pour_agents/api.md`.

## 16. Les mots souvent ratés reviennent plus vite (30/11)

BL-047 (tour de contrôle, proposition n° 190, inspirée d'Anki et de Gogaku) :
la répétition espacée traitait tous les mots de la même façon, et un mot dur
revenait aussi tard qu'un mot facile. Chaque mot compte maintenant ses échecs
(moins un à chaque rafraîchissement réussi, schéma v10) ; à trois, il est
« difficile » : une fois acquis, il revient au bout de 2, 4, 7, 15 puis 30
jours au lieu de 7, 15, 30, 60 et 120. Sur l'accueil, une section « À
travailler » propose le chapitre « Mots difficiles » (décoché par défaut) pour
les réviser à part, avec le conseil de leur inventer un moyen mnémotechnique.
Au départ, la difficulté reprend les échecs déjà comptés, bornés à trois. Le
détail : `doc_pour_agents/exercices.md`, « Mots difficiles ».

## 17. L'écran d'arrivée dit ce qu'est Nihonjo (30/11)

BL-014 (tour de contrôle, proposition n° 3) : qui arrivait sans compte ne
voyait qu'« Révisions de vocabulaire japonais » et des boutons de connexion ;
l'origine du vocabulaire n'était dite qu'au survol d'un chapitre. L'écran de
connexion commence maintenant par la promesse : « Le compagnon francophone de
votre manuel de japonais », pour les francophones qui suivent un manuel ou un
cours, le vocabulaire de chaque chapitre déjà saisi, corrigé en français et
révisé au bon moment, gratuit et sans abonnement ; puis trois captures
(l'accueil, une correction, le lexique). C'est la page à partager (BL-015) :
le lien porte la même phrase. Le manuel n'est pas nommé tant que ses droits
ne sont pas vérifiés. Le détail : `doc_pour_agents/comptes_et_connexion.md`.

## 18. L'accueil annonce les révisions de la semaine (30/11)

BL-016 (tour de contrôle, proposition n° 6, inspirée de Bunpro et d'Anki) :
la répétition espacée travaillait sans se montrer ; on ne savait pas combien
de mots reviendraient demain. Sous les anneaux de progression, l'accueil dit
maintenant « Demain 8 mots, cette semaine 35 », avec une barre par jour pour
les sept prochains jours : aujourd'hui les mots à revoir et à rafraîchir,
ensuite les mots acquis dont la date de rafraîchissement tombe ce jour-là.
Le détail : `doc_pour_agents/exercices.md`, « La prévision des révisions ».

## 19. Les groupes : un professeur donne ses chapitres à sa classe (30/11)

BL-017 (tour de contrôle, proposition n° 8) : un professeur ou une
association n'avait aucun moyen de donner les mêmes chapitres à tous ses
élèves, ni de voir où ils en étaient. Dans le menu du compte, « Mes groupes »
permet de créer un groupe : il reçoit un code de huit caractères (« 9C26-LA3Q »)
et l'on y range des chapitres, les siens ou ceux du cours. L'élève qui entre
le code reçoit aussitôt une copie de ces chapitres dans son compte, puis
ceux ajoutés plus tard à sa visite suivante ; il les garde s'il quitte le
groupe. Le responsable voit, chapitre par chapitre, combien de membres l'ont
reçu et quelle part des mots est acquise dans le groupe, sans aucun nom.
Schéma v11. Le détail : `doc_pour_agents/api.md` et `schema_bdd.md`.

## 20. « Soutenir Nihonjo » : gratuit, sans abonnement, un don libre (30/11)

BL-018 (tour de contrôle, proposition n° 9) : en plus des publicités de
l'application, offrir de soutenir Nihonjo sans jamais fermer un exercice
derrière un paiement. « Mon compte » a maintenant une section « Soutenir
Nihonjo » : tout est gratuit et sans abonnement, et le restera ; sur le site,
un bouton « Faire un don » ouvre une page de dons, dès que José en aura une
(`assets/js/config_soutien.js`, BL-065). Pas de bouton dans l'application
Android : Google Play y interdit les paiements extérieurs. L'achat unique
« sans publicité » attend Google Play Billing et la Play Console. Le
pourquoi : `doc_pour_agents/decisions/D-003-gratuit-sans-abonnement-et-dons.md`.

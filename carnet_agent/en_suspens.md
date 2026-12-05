# En suspens

Ce que j'ai livré sans pouvoir le vérifier, et les défauts soupçonnés qui
restent **à vérifier**. Le plus récent en haut de chaque section. Quand un
point est réglé : le barrer (`~~…~~`), dater, dire où.

## Livré sans vérification complète (03/12/2026, page « Pour les professeurs », BL-074)

- `construire_version_prod.bat` copie maintenant `professeurs\` : **non
  lancé** (comme pour `vocabulaire\`). Page, lien de l'accueil, PDF servi en
  `application/pdf` : éprouvés par le parcours navigateur (Docker, mode dev),
  pas en ligne.
- La fiche A4 (`professeurs/nihonjo-fiche-professeurs.pdf`, 1,4 Mo, une
  page) n'a été regardée qu'en capture Chromium « print », pas dans un
  lecteur PDF ni imprimée. Pas de QR code (aucune bibliothèque au projet) :
  l'adresse est écrite en gros.
- Le texte de la page et de la fiche est de l'agent, pas relu par José ; il
  décrit l'écran « Mes groupes » du 03/12 (interro comprise, BL-071).

⚠️ **Un défaut sûr, trouvé en route et pas corrigé (PÉRIMÈTRE), n'est pas
noté ici** : il devient un ticket `backlog/todo/BL-NNN.md` (skill `backlog`,
`CLAUDE.md` § BACKLOG). Un point d'ici qui se confirme passe de même en
ticket, et se barre ici avec son numéro.

## Livré sans vérification complète (03/12/2026, « Mon année », BL-072)

- Claude Code, 03/12 : essais de l'API (80, dont « mon année ») passés ;
  captures de `#/annee` et `#/compte` regardées (bureau et téléphone, clair
  et sombre, 192 jours d’activité semés par un script jetable (Depot::fixerJour + enregistrerResultat)) ;
  « Télécharger l'image » éprouvé dans Chromium (PNG reçu, console propre).
  **Pas éprouvé** : « Partager la carte » (`navigator.share` avec fichier :
  bouton caché sur Chromium de bureau ; à essayer sur un téléphone et dans
  l'application Android, où le WebView peut ne pas savoir partager un
  fichier — le bouton reste alors caché, le téléchargement aussi peut y
  échouer). Le parcours navigateur n'a pas de section « Mon année » ; il
  s'arrête toujours au `KeyError: 'note'` (plus bas).
- La carte prend les couleurs du thème affiché (sombre : carte sombre) et
  les polices de repli si Google Fonts n'a pas chargé (titre rapetissé).

## Livré sans vérification complète (03/12/2026, interro du chapitre, BL-071)

- Claude Code, 03/12 : essais de l'API (79, dont le nouveau « interro du
  chapitre ») et section « Interro du chapitre » du parcours navigateur
  passés ; parcours rejoué jusqu'au bout sur une copie qui contourne le
  `KeyError: 'note'` (plus bas) : console propre, aucun nouvel échec.
  Captures regardées (bureau clair, téléphone sombre : panneau, question,
  bilan, puce, groupe). Migration 17 jamais jouée sur la base en ligne.
- « carte Paires : 9 paires » (section Accueil, AVANT l'interro) a échoué
  une fois sur trois passages : au hasard, à surveiller.
- Choix faits sans José : chaque réponse de l'interro compte aussi pour la
  progression (comme Français → japonais) ; une interro abandonnée n'a pas
  de note ; le responsable voit les notes SANS nom (comme le bilan BL-017) —
  avec un seul membre, la note est donc la sienne (dit dans
  `legal/confidentialite.html`).

## Livré sans vérification complète (03/12/2026, mots nouveaux par jour, BL-070)

- Claude Code, 03/12 : essais de l'API (78, dont le nouveau) et section
  « mots nouveaux » du parcours navigateur passés. Le parcours s'arrête
  toujours au `KeyError: 'note'` (homonymes du cours, voir BL-067 plus bas) :
  rien après « Corrections » n'a été rejoué. Pas de capture de l'accueil
  (ligne « N / 10 mots nouveaux » sous l'objectif) au téléphone ni en sombre.
- Le compte compte une réponse sur un mot « non acquis » : un mot remis à
  « Nouveau » à la main dans la liste se redécouvre (compte de nouveau).
  Voulu (le plus simple), à revoir si José le trouve gênant.

## Livré sans vérification complète (03/12/2026, pages publiques JLPT N5, BL-067)

- `construire_version_prod.bat` copie maintenant `vocabulaire\`,
  `robots.txt` et `sitemap.xml` : **non lancé** (il vide `version_prod\` et
  ouvre l'explorateur). Les pages, le lien de l'accueil et l'essai sur une
  liste sont éprouvés par le parcours navigateur (Docker, mode dev) ; pas en
  ligne, ni le sitemap soumis à Google (Search Console : José).
- Les traductions publiées sont celles de l'agent, **pas encore relues**
  (BL-064) : relancer `python outils/jlpt/generer_pages_publiques.py` après.
- Le parcours navigateur échoue AILLEURS, sans lien avec BL-067 (vu le 03/12
  sur la copie de travail) : « “Aucun” sur Vocabulaire retire 692 mots »
  (1028 → 342 : le cours a changé avec BL-060/061 ?) et un `KeyError: 'note'`
  dans « Corrections, choix de lecture, dictée » (`juge['homo']['note']`),
  qui arrête le parcours. À vérifier : le test ou le code ?

## Livré sans vérification complète (03/12/2026, thèmes du cours, BL-061)

- La migration 15 (`Base::FUSION_THEMES`) a été jouée sur une COPIE de la
  base du poste (v12 → v15 : 91 → 60 thèmes du cours, « nombre » 44 mots,
  « saison » 8, les 151 « pokemon » d'un compte intacts) et sur une base
  neuve, **jamais sur la base en ligne**. Un thème du cours ajouté en ligne
  depuis (un import JLPT avec « nombres ») y sera fusionné aussi ; un mot
  d'un compte garde ses thèmes, même « nombres ».
- Le choix des thèmes d'arrivée (« banque » → « argent », « vie » →
  « humain », « écriture » → « études »…) est celui d'un agent, **non relu
  par José** ; la table est dans `Base::FUSION_THEMES`.

## Livré sans vérification complète (03/12/2026, doublons du cours, BL-060)

- La migration 14 (`Base::NETTOYAGE_COURS`) a été jouée sur une COPIE de la
  base du poste (v12 → v14 : 6 doublons fusionnés, 77 sens précisés, rien
  d'orphelin) et sur une base neuve, **jamais sur la base en ligne**. Elle s'y
  jouera à la première requête après la mise en ligne. Un mot du cours que
  José aurait corrigé à la main en ligne n'est pas touché (chaque ligne vise
  le sens ET les kana d'origine) : il peut donc rester un sens ambigu en
  ligne. Vérifier après la mise en ligne : « ce » doit valoir trois mots
  précisés (« ce (près de moi) »…), « viande » un seul mot, deux chapitres.
- Les 77 précisions (« (kanji) », « (près de toi) », sens remis en tête)
  sont le choix d'un agent, **non relues par José**.
- Les fichiers `outils/jlpt/import_jlpt_*.json` ont été régénérés pour
  reprendre les sens corrigés : ils reconnaissent les mots corrigés (essai
  « chapitres JLPT »). Une copie d'AVANT le 03/12 importée maintenant
  recopierait les mots dont le sens a changé (BL-064 : importer ceux du
  dépôt).

## Livré sans vérification complète (03/12/2026, jeu des kana « Choisir », katakana étendus, BL-056)

- Éprouvé par le parcours navigateur (Chromium du conteneur Playwright,
  bureau) mais **jamais regardé** : ni capture du sens « Choisir » (tuiles
  `.tuiles-kanji` dans `jeu_kana.js`), ni du tableau des katakana étendus
  (lignes à une seule case : sh, j, ch), ni du clavier de kana à sept
  rangées de petits kana, au téléphone comme au bureau, thème sombre compris.

## Livré sans vérification complète (03/12/2026, défi du jour Discord, BL-050)

- `api/defi_discord.php` n'a jamais écrit dans un vrai salon : aucun webhook
  disponible. `DefiDiscord::envoyer` (POST JSON, réponse 204 attendue) et le
  rendu du message (spoilers, échappement `\|`) ne sont vérifiés que par les
  essais et `--essai`. La tâche planifiée d'OVH (chemin
  `www/nihonjo/api/defi_discord.php`, version de PHP, fuseau horaire de
  `date()`) n'a jamais été créée. `doc_pour_agents/defi_discord.md`.

## Livré sans vérification complète (02/12/2026, photo d'une page de manuel, BL-048)

- Le texte « Une page de mon manuel » de `vues/importer.js`
  (`morceauxPrompt`, `source: 'photo'`) n'a jamais été donné à une vraie
  IA avec une vraie photo : rien ne prouve qu'elle relève toute la page ni
  qu'elle traduit en français un manuel en anglais. L'exemple illustré
  (`.page-manuel`) n'a été regardé qu'en grand écran et en thème clair.

## Livré sans vérification complète (02/12/2026, import d'un tableau, BL-031)

- Le bloc « quelle colonne contient quoi » de `vues/importer.js`
  (`.tableau-colonnes`) n'a pas été regardé en capture : largeur au
  téléphone (il défile en largeur), thème sombre. Parcours et essais Node
  passent.
- Jamais essayé sur un vrai export Anki ni un CSV d'Excel français (qui
  sort en Windows-1252, pas en UTF-8 : les accents seraient abîmés ;
  `choisirFichierTexte` lit en UTF-8).

## Livré sans vérification complète (25/10/2026, version de production, application Android)

| depuis | quoi | ce qui manque |
|---|---|---|
| 30/11 | **Sauvegarde automatique, BL-032** (`api/sauvegarde_auto.php`, `outils/sauvegarder_production.ps1`) | éprouvée de bout en bout sur une copie de la base locale servie par `php -S` (Docker `php:8.3-cli`) ; **pas chez OVH** (SQLite d'OVH relevée à 3.27.2 le 30/11 : `VACUUM INTO` y existe, le repli `BEGIN IMMEDIATE` + `copy` ne devrait pas servir), ni la tâche planifiée réellement déclenchée. Mise en place : José, BL-063 (`backlog/humain/`), `doc_pour_agents/sauvegarde.md` |
| 30/11 | **Rappel quotidien, BL-012** (`assets/js/rappels.js`, greffon `@capacitor/local-notifications`) | éprouvé par `tests/application_simulee.py` (faux pont : effacer puis poser, texte, dates, désactivation) et la compilation de l'APK ; **pas sur un téléphone** : demande de permission après le formulaire AdMob, notification qui arrive à l'heure (alarme inexacte sans `SCHEDULE_EXACT_ALARM` accordé), icône 日 dans la barre d'état, rappels après un redémarrage |
| 30/11 | **Série de jours, BL-011** (migration 8, `Depot::serieDesJours`, accueil) | éprouvée par `tests/api_test.php` et le parcours jusqu'à la section Importer (Docker, voir `environnement.md`) ; le parcours n'a pas pu aller au-delà (presse-papiers absent hors `localhost`). La migration 8 n'a pas été jouée sur la base du poste ni en ligne : elle le sera au premier appel (une table neuve, rien de réécrit). Captures de la bande regardées aux deux tailles et dans les deux thèmes |
| 30/11 | **Consentement et bannière AdMob, BL-033** (`assets/js/publicites.js`, `--hauteur-pub` de `nihonjo.css`) | vérifié sous Node avec un faux pont Capacitor (ordre consentement → `initialize` → bannière, cachée pendant les exercices), pas sur un téléphone : formulaire de Google réel, hauteur de la bannière face à la navigation du téléphone et aux barres système (bord à bord ou non), événement `bannerAdSizeChanged` reçu par `Capacitor.addListener`. Essai : BL-025 (José) |
| 30/11 | **`.htaccess` racine, BL-020** (http → https sur `%{SERVER_PORT} ^80$`, HSTS 300 s, CSP en rapport seul) | éprouvé sous un Apache 2.4.71 jetable, pas chez OVH : boucle de redirection possible, origines CSP non relevées sur une vraie connexion Google/Discord. Envoi et vérification : BL-034 (José) |
| 25/10 | **`creer_application_android.bat`** (Capacitor, comme Odyvresse) | ~~jamais lancé sous Windows~~ : compilé jusqu'à l'APK sous Windows le 30/11 (BL-019, Capacitor 8.4.3) ; reste le vrai téléphone. Avant : Répété dans le bac à sable : `npm ci`, `capacitor add android`, icônes recopiées sans doublon, `capacitor sync` (greffon `SocialLogin` trouvé). **Pas la compilation Gradle** (Maven de Google injoignable d'ici) ni un vrai téléphone |
| 25/10 | **Connexion Google dans l'application** | simulée seulement (`tests/application_simulee.py` : faux greffon, faux Firebase). Il faut que José déclare `com.odyvresse.nihonjo` + le SHA-1 de debug dans Firebase. Si la clé d'API Firebase est restreinte par référent, l'origine `https://odyvresse.com` est déjà celle d'Odyvresse (choisie pour cela) |
| 25/10 | **`api/.htaccess` chez OVH** (`<If>` sur l'en-tête Origin, `Require all granted`) | éprouvé sous Apache 2.4 du bac à sable avec un `.htaccess` racine Basic comme celui d'OVH ; pas sur OVH lui-même. Si OVH refusait `<If>` dans un `.htaccess` : erreur 500 sur toute l'API — retirer le bloc remet l'état d'avant |
| 25/10 | **Front embarqué dans l'APK** | une modification du front n'atteint l'application qu'en refaisant l'APK ; une API qui changerait de forme casserait une ancienne APK installée |
| 25/10 | **`construire_version_prod.bat`** | jamais lancé sous Windows (`robocopy`, `tar`, `dir /s` des garde-fous). La liste des fichiers copiés est celle de `deploiement.md` |



| depuis | quoi | ce qui manque |
|---|---|---|
| 25/10 | **Migration 5 sur la base de José** (`data\nihonjo.sqlite` du poste) | jouée au premier appel après la mise à jour. Éprouvée sur une **copie** de sa base (25/10, poste → bac à sable, copie effacée ensuite) : v4 → v5, ses 23 acquis le restent (de retour du 26 au 28/10), ses 5 « à revoir » aussi, `integrity_check` et `foreign_key_check` propres. Jouée ensuite sur le fichier lui-même (le Docker du poste répond `version_schema: 5`, 25/10) |
| 25/10 | **Voix japonaise** (`son.js`, Dictée, « Écouter ») | Chromium de test n'en a aucune : éprouvé avec une voix simulée. Jamais entendu une vraie voix : Windows en a une si la langue japonaise est installée (Paramètres → Heure et langue) ; Firefox sous Windows utilise les voix du système |
| 25/10 | **Fuseau du serveur** | `Depot::aujourdhui` prend Europe/Paris explicitement (pas le fuseau de PHP). Si l'extension de fuseaux manquait sur OVH, ce serait une exception à chaque réponse : non vérifié |
| 25/10 | **Curseurs des paliers** (2 réussites de suite ; « à rafraîchir » après 7, 15, 30, 60, 120 jours) | placés par moi à la demande de José (« je te laisse placer les curseurs »), pas d'après l'usage. Un réglage = `SERIE_POUR_ACQUIS` et `DELAIS_RAFRAICHIR` (`Depot.php`) + `doc_pour_agents/exercices.md` |

## Livré sans vérification complète (24/10/2026, inscription, Discord, Mon compte)

| depuis | quoi | ce qui manque |
|---|---|---|
| 25/10 | **Base dans `data\` du poste** (partage `./data`, pour DB Browser) | jamais lancé sous Windows. Points fragiles : la recopie depuis l'ancien volume (`docker cp nihonjo_web:…` dans le `.bat`, AVANT `--force-recreate`) ; SQLite sur un dossier partagé Windows (mode de journal par défaut DELETE, pas WAL : sans risque connu ici) ; DB Browser qui garde un verrou d'écriture ouvert ferait patienter l'API (`busy_timeout` 5 s) |
| 24/10 | **Vrai Discord** (`api/discord.php`, `ConnexionDiscord`) | discord.com n'est pas joignable d'ici. Éprouvé : l'aller (302 vers `discord.com/oauth2/authorize` avec `client_id`, `scope=identify email`, `redirect_uri`, `state` ; cookie posé, vu au `curl`), et tout le retour contre un faux Discord (`fauxDiscord`, `tests/api_test.php`). Jamais vu : la page de Discord, un vrai code, le format réel de `/users/@me` (repris de la doc Discord : `id`, `username`, `global_name`, `email`, `verified`, `avatar`) |
| 24/10 | **Actions de José chez Discord** | ajouter les adresses de retour `http://localhost:8080/api/discord.php` et `https://nihonjo.odyvresse.com/api/discord.php` dans l'application d'Odyvresse (OAuth2 → Redirects) ; fournir le secret (`.env` en local, `api/config.local.php` en ligne). Je n'ai pas lu le secret (il est dans le `.env` de deckolector) |
| 24/10 | **`client_id` Discord** 1509628157962227893 | relevé dans la doc de deckolector, supposé être l'application d'Odyvresse. Si José préfère une application Discord à part pour Nihonjo : changer `discord.client_id` (config) ou `NIHONJO_DISCORD_CLIENT_ID` (`.env`) |
| 24/10 | **Cookies sur OVH** | `Secure` posé si `HTTPS` ou `X-Forwarded-Proto: https` ; non vérifié derrière le proxy d'OVH. Si le cookie part sans `Secure`, la connexion marche quand même (SameSite=Lax) |
| 24/10 | **Comptes existants de la base de José** | la migration 4 leur donne `fournisseur = google` (uid Firebase). Pas de pseudo ni de photo tant qu'ils ne se reconnectent pas (la photo arrive avec le jeton suivant) |
| 24/10 | **Inscription explicite** pour les comptes Google déjà connus | rien à faire : un uid déjà en base se connecte directement. Seules les identités NOUVELLES passent par « Créer un compte » |

## Livré sans vérification complète (23/10/2026, préférences en base, import, gestionnaire)

| depuis | quoi | ce qui manque |
|---|---|---|
| 23/10 | **Préférence changée juste avant de fermer la page** | envoi immédiat en `keepalive` : 10 rechargements sur 10 justes juste après un clic, en mode `dev`. En mode `firebase`, l'envoi attend d'abord le jeton (une promesse, en principe déjà prête) : non mesuré. Sur Apache (plusieurs processus), l'envoi et la relecture d'une page rechargée À LA MÊME milliseconde peuvent se croiser ; le réglage est quand même enregistré |
| 23/10 | **Thème avant la connexion** | il n'est plus gardé dans le navigateur : l'écran de chargement suit le système, puis le thème du compte s'applique. Un léger changement de couleur au démarrage est possible pour qui a choisi l'inverse du système |
| 23/10 | **« Copier le texte pour l'IA »** | `navigator.clipboard` exige une page sûre (https ou localhost) : OK en ligne et en local. Sinon le texte est sélectionné, à copier à la main |
| 23/10 | **Gestionnaire de chapitres au téléphone** | ruban de chapitres qui défile en largeur : vu en capture (Chromium, 390 px), pas essayé au doigt sur un vrai téléphone |

## Livré sans vérification complète (23/10/2026, comptes, kana, `.bat`)

| depuis | quoi | ce qui manque |
|---|---|---|
| 23/10 | **Vraie connexion Google** (`auth.js`, `VerificateurJetonFirebase`) | Google et gstatic sont bloqués dans mon bac à sable : ni le SDK, ni la fenêtre Google, ni un vrai jeton n'ont été vus. Éprouvé : la vérification sur des jetons signés par une clé d'essai (signature, `aud`, `iss`, `exp`, `alg`), le mode `dev`, l'écran de panne quand le SDK ne charge pas. À faire par José : se connecter en ligne (en local, pas de connexion depuis le 23/10) |
| 23/10 | **Actions de José dans la console Firebase** | ajouter `nihonjo.odyvresse.com` aux domaines autorisés ; clé d'API peut-être restreinte par référent (non relevé dans odyvresse_all). Liste dans `doc_pour_agents/deploiement.md` |
| 23/10 | **SDK Firebase 10.12.2** (gstatic) | version reprise d'Odyvresse ; elle existe sur npm (`npm view firebase@10.12.2`, vérifié le 23/10), mais l'URL `https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js` n'a pas pu être ouverte d'ici |
| ~~23/10~~ | ~~**Requêtes sortantes de PHP sur OVH** vers `www.googleapis.com`~~ | Réglé (30/11, BL-002) : `sante` en ligne compte 1 compte, créé par `compte.creer`, qui exige un jeton Google vérifié par PHP |
| 23/10 | **Le premier compte connecté devient administrateur** et reprend les données d'avant | voulu (c'est José), mais si un autre se connecte avant lui en ligne, il récupère tout. Parade : `administrateurs` dans `api/config.local.php` avant la mise en ligne, ou garder le mot de passe Basic jusqu'à sa première connexion |
| 23/10 | **`lancer_nihonjo.bat`** | jamais lancé sous Windows (écrit et relu ici, fins de ligne CRLF contrôlées). Points fragiles : chemin de Docker Desktop (`%ProgramFiles%\Docker\Docker`), `curl` (présent depuis Windows 10 1803) |
| 23/10 | **Image Docker et Firebase** | le conteneur doit joindre `www.googleapis.com` (certificats) ; non vérifié (pas de démon ici). Revenu d'actualité le 23/10 au soir : Docker repasse en connexion Google (le mode `aucune` venait d'un malentendu). Repli : décommenter `NIHONJO_AUTH: aucune` |

## Livré sans vérification complète (22/10/2026, passage en base)

| depuis | quoi | ce qui manque |
|---|---|---|
| ~~22/10~~ | ~~**`.claude/`** refusé à l'écriture directe~~ | ~~—~~ Réglé le 22/10 : livré dans `claude_a_installer/` puis renommé `.claude` par `mv` dans le shell du poste (voir `environnement.md`). Reste `_a_supprimer/` (la note d'installation devenue inutile) : à supprimer par José |
| 22/10 | **Image Docker** `php:8.3-apache` (`Dockerfile`, `docker-compose.yml`, volume `nihonjo_donnees`) | jamais construite (toujours vrai le 23/10) : pas de démon Docker là où j'ai travaillé. L'API et l'interface ont tourné sous `php -S` (PHP 8.3.6, SQLite 3.45.1). À vérifier par José : `docker-compose up -d --build`, http://localhost:8080, puis menu du compte → « Sauvegarde complète… » → ligne « Serveur ». Point fragile : le volume nommé doit hériter du propriétaire `www-data` du dossier `data/` de l'image (sinon « Le dossier de la base n'est pas inscriptible par PHP ») |
| ~~22/10~~ | ~~**Hébergement OVH**~~ | Relevé le 30/11 (BL-002, `curl` sur `sante`) : **PHP 8.2.36**, SQLite **3.27.2** ; `data/nihonjo.sqlite`, `api/config.php` et `api/lib/` en 403. ⚠️ SQLite 3.27 (2019), plus ancien que le 3.45 de `php -S` en local : pas de `RETURNING` ni d'`UPSERT` à plusieurs `ON CONFLICT` (3.35), pas de colonnes générées (3.31), pas de `DROP COLUMN` (3.35). Une requête qui passe en local peut échouer en ligne. Reste à mettre à jour la règle 8 de `CLAUDE.md` (« version non relevée ») |
| 22/10 | **Reprise des données v1 du navigateur** (`migration_navigateur.js`) | éprouvée avec une IndexedDB `NihonjoDB` fabriquée à la main, de même structure que celle de Dexie (`tests/parcours_navigateur.py`). Pas avec les vraies données de José, ni sur son téléphone. Rien n'est effacé côté navigateur : un échec se rejoue |
| 22/10 | **Navigateurs** | éprouvé dans Chromium (Playwright) seulement. Safari/iOS : `<dialog>` (15.4+), `color-mix()` (16.2+, avec repli), modules ES — non essayés |
| 22/10 | **Polices** Klee One / Zen Kaku Gothic New (Google Fonts) | bloquées dans mon bac à sable : vues via les paquets `@fontsource` servis à la main pendant les captures. Sur le poste de José elles viennent de Google ; hors ligne, repli système |

## Défauts signalés, non corrigés

| depuis | où | quoi |
|---|---|---|
| ~~12/11~~ | ~~`tests/parcours_navigateur.py`, « choix de lecture réussi : en cours »~~ | **→ BL-057, 30/11.** ~~**échec au hasard** (1 fois sur 2 le 12/11, sans lien avec le changement du jour) : le test retrouve le mot par son kanji (`next(… jp_kanji[0] == kanji)`) ; si deux mots du cours ont le même kanji (les 7 doublons), il lit la progression de l'autre. Relancer ; remède : retrouver le mot par son id (exposé par la feuille)~~ |
| ~~26/10~~ | ~~jeu des kanjis~~ | **→ BL-058, 30/11.** ~~**pas d'état « à rafraîchir »** pour les kanjis (les mots l'ont) : un kanji acquis le reste. Et les sens de la liste v1 (« Sujet / Titre / Problème »…) n'ont pas été relus ; ceux de KANJIDIC2 (186 kanjis « plus loin ») non plus. À reprendre si José signale un sens étrange : la liste v1 ou `SENS_MANQUANTS`, puis `outils/generer_kanjis.py`~~ |
| ~~30/11~~ | ~~parcours, section Kana (`tests/parcours_navigateur.py`)~~ | **Réglé le 03/12 (BL-057).** ~~« autre alphabet : en cours, série à zéro (jamais acquis ainsi) » a échoué une fois sur deux passages (BL-018, lot sans rapport : « Mon compte ») puis a passé. Instable comme « choix de lecture » ; à surveiller avant d'en faire un ticket~~ Cause : le test relisait la progression avant que `progression.resultat` ait répondu (la correction s'affiche d'abord) ; `progression_apres` attend l'écriture |
| 30/11 | accueil, anneaux au téléphone (`.progres-texte`, `nihonjo.css`) | vu sur une capture de BL-016 (390 px, progressions simulées) : « 31 acquis sur 1 034 » ne tient pas dans sa colonne (`white-space: nowrap`) et chevauche le texte de l'anneau voisin. Avec un compte neuf (« 0 acquis sur 1 034 ») c'est déjà juste. À vérifier sur le téléphone de José avant d'en faire un ticket |
| 26/10 | jeu des kanjis, sur appareil | joué au navigateur de test seulement (bureau, téléphone simulé) ; pas encore sur le téléphone de José ni dans l'application Android |
| ~~23/10~~ | ~~`tests/parcours_navigateur.py`, « Exercice Français → japonais »~~ | **→ BL-057, 30/11.** ~~**échec au hasard** (vu 1 fois sur 3 le 23/10 au soir) : `mot_affiche` prend le premier mot dont le sens affiché correspond ; si le mot tiré partage son sens avec un autre (les 73 sens en double, ci-dessous), la réponse envoyée est celle de l'autre et l'exercice la refuse. Défaut du test, révélateur du défaut des données. Relancer ; remède durable : celui des homonymes ci-dessous. **Réglé le 25/10** : l'homonyme est accepté (`homonymes`, `exercice.js`)~~ |
| ~~23/10~~ | ~~chapitres~~ | **→ BL-059, 30/11 ; corrigé le 03/12.** ~~deux chapitres d'un compte peuvent ne différer que par la casse (« Animaux » / « animaux ») : `cleParNom` compare à l'exact. Seul « Mes mots » est protégé quelle que soit la casse (`Depot::estNomReserve`)~~ |
| 23/10 | données | « Remplacer mes mots » (mode `ecraser`) n'a plus de bouton : la nouvelle page d'import ne fait qu'ajouter. Le mode reste dans l'API (`import.mots`) si José le redemande |
| ~~22/10~~ | ~~données du cours (amorce)~~ | **→ BL-060, 30/11.** ~~**73 sens français en double** (« eau » ×2, « ce, cette » ×3, « poisson », « maintenant »…). En « Français → japonais », seule l'écriture du mot tiré est acceptée : « ce, cette » attend この, その ou あの selon le tirage, et seul le contexte les distingue. Hérité de la v1. **Réglé le 25/10 pour l'exercice** : les écritures des mots de même sens principal sont acceptées (`MODES['fr-jp'].autresReponses`), avec une note. Les données, elles, ont toujours leurs doublons~~ |
| ~~22/10~~ | ~~données du cours~~ | **→ BL-060, 30/11.** ~~**7 mots strictement identiques** (mêmes sens, kana, kanji) dans deux chapitres : gardés séparés à l'amorce, par fidélité à la v1. Leur progression est donc séparée. Fusionner = les rattacher aux deux chapitres et supprimer le doublon~~ |
| ~~22/10~~ | ~~données du cours~~ | **→ BL-061, 30/11.** ~~**Thèmes en double** : « nombre » / « nombres », « saison » / « saisons » ; et des thèmes à 1 ou 2 mots. Le filtre « Thème » en souffre. Pas d'outil de fusion de thèmes~~ |
| ~~22/10~~ | ~~racine du dépôt~~ | **→ BL-062 (le fichier n’est plus vide : une note étrangère au projet ; à José de décider), 30/11.** ~~`ameliorations` : fichier vide, rôle inconnu. Laissé tel quel. `backlog/INBOX.md` peut le remplacer~~ |
| 22/10 | racine | ~~`.htaccess` non versionné~~ **réglé le 26/10** : le `.htaccess` racine est dans le dépôt et part avec la version de production (`deploiement.md`). Avant : `.htaccess` (et `.htpasswd`) **non versionnés** : ils portent toute la sécurité en ligne, API comprise (`doc_pour_agents/api.md`). J'ai ajouté `.htpasswd` à `.gitignore` ; `.htaccess` reste hors git comme avant — à José de décider s'il le versionne (il contient le chemin absolu du compte) |
| 22/10 | git | Le passage en v2 **déplace** `data_cours.js`, `config.js`, `config_chapitres.js`, `script.js`, `style.css`, `liste_kanjis.js` dans `archives/v1/` (et y copie l'ancien `index.html`). La modification non commitée de `data_cours.js` (contexte de « えっ ») est dans l'archive ET dans l'amorce. Rien n'est commité : à José de le faire |
| 30/11 | `legal/*.html` (BL-024, Claude Code) | Pages légales **jamais vues en ligne** (serveur PHP local seulement). Après envoi : elles répondent sans connexion, la CSP du `.htaccess` (rapport seul) ne signale rien, et dans l'APK les liens de `liensLegaux()` (`composants.js`, `target="_blank"` vers le site) ouvrent le navigateur du téléphone. Leurs textes portent des engagements (sauvegardes ≤ 3 mois, journaux ≤ 1 an, suppression par e-mail ≤ 30 jours) : une donnée nouvelle gardée par l'API, un service tiers ajouté = mettre `confidentialite.html` à jour |

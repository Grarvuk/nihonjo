---
title: "Exposition en ligne et sécurité du site"
domain: "Sécurité"
related_files:
  - ".htaccess"
  - "data/.htaccess"
  - "api/.htaccess"
  - "api/lib/.htaccess"
  - "assets/.htaccess"
  - "api/index.php"
  - "api/discord.php"
  - "api/sauvegarde_auto.php"
  - "api/defi_discord.php"
  - "api/config.php"
  - "construire_version_prod.bat"
  - "application_android/package.json"
version: "1.0 (BL-044) — 30/11/2026"
---

# Exposition en ligne et sécurité du site

Ce que `nihonjo.odyvresse.com` montre au monde, ce qu'il doit refuser, et les
réglages qui l'en protègent. Les comptes, les jetons et les droits sont dans
`comptes_et_connexion.md` ; l'envoi FTP et l'hébergement OVH dans
`deploiement.md` ; la copie quotidienne de la base dans `sauvegarde.md`.

**Le principe** : le serveur ne sert que ce que `construire_version_prod.bat`
copie dans `version_prod\` ; les données ne sortent que par l'API, qui vérifie
la connexion à chaque appel. Les `.htaccess` ferment le reste, au cas où un
fichier serait posé au mauvais endroit.

## Ce qui est public, ce qui répond 403

| adresse | réponse attendue | pourquoi |
|---|---|---|
| `/`, `index.html`, `manifest.webmanifest`, `assets/…` | 200, à tous | le front, sans aucune donnée (`assets/.htaccess` : `Cache-Control: no-cache`) |
| `legal/*.html` (CGU, confidentialité, mentions, `supprimer-compte.html`) | 200, à tous | pages exigées par les stores et le RGPD (BL-024) |
| `vocabulaire/*.html`, `sitemap.xml`, `robots.txt` | 200, à tous | pages publiques du vocabulaire JLPT N5, pour les moteurs de recherche (BL-067) ; statiques, sans script, rien du manuel ni d'un compte |
| `professeurs/` (page, `images/*.jpg`, `nihonjo-fiche-professeurs.pdf`) | 200, à tous | la page « Pour les professeurs » et sa fiche A4 (BL-074) ; statique, sans script ; captures faites sur une base d'essai (comptes fictifs), rien d'un vrai compte |
| `api/index.php?action=sante` | 200, à tous | état du serveur (`Depot::sante` : versions de PHP, de SQLite et du schéma, nom du fichier de la base, dossier inscriptible, nombre de mots du cours **et nombre de comptes** ; modes de connexion), sans donnée d'un compte |
| `api/index.php`, autres actions | 401 sans jeton valide ; 403 pour une action d'administrateur | l'API se protège elle-même (`api/lib/Authentification.php`) ; écrire exige un POST JSON (415 sinon) |
| `api/discord.php` | des redirections vers Discord et retour | l'aller-retour OAuth2 ; ne rend aucune donnée |
| `api/sauvegarde_auto.php` | 404 si non réglée, 403 sans la bonne clé | rend la base entière à qui a la clé de `config.local.php` (`sauvegarde.md`) |
| `api/defi_discord.php` | 403 (`api/.htaccess`), 404 hors ligne de commande | le « défi du jour » Discord, lancé par la tâche planifiée ; les adresses des webhooks sont des secrets de `config.local.php` (`defi_discord.md`) |
| `data/…` (dont `data/nihonjo.sqlite`) | **403** | `data/.htaccess` : `Require all denied`. ⚠️ Sans lui, la base de **tous** les comptes se télécharge par une URL |
| `api/config.php`, `api/config.local.php` | **403** | `api/.htaccess` (`FilesMatch ^config(\.local)?\.php$`) : chemin de la base, secret Discord, administrateurs, clé de sauvegarde |
| `api/lib/…` | 403 | `api/lib/.htaccess` : les classes ne s'appellent que par `api/index.php` |
| fichiers cachés (`.htpasswd`, `.env`…), `*.sqlite`, `*.db`, `*.key`, `*.keystore`, `*.bak`, `*.zip`, `*.sql`, `*.log`, `*.ini`, `*.md`, `*.bat`… | 403 | `.htaccess` racine, section 4 : ceinture et bretelles si un tel fichier atterrit en ligne |
| un dossier sans `index.html` | 403, pas de listage | `Options -Indexes` (section 2) |

Les deux 403 (`data/nihonjo.sqlite`, `api/config.php`) et `sante` sont des
vérifications à faire après chaque envoi (`deploiement.md`, « Vérifications
après l'envoi »). Un 200 sur `data/nihonjo.sqlite` est l'incident le plus
grave possible du projet : toutes les adresses et tous les mots en clair.

Ce qui ne part **jamais** en ligne (tri de `construire_version_prod.bat`,
qui s'arrête s'il en trouve un dans `version_prod\`) : `*.sqlite` et leur
journal, `*.db`, `*.key`, `*.keystore`, `.env`, `.htpasswd`,
`config.local.php`, `certificats_firebase.json`. Il s'arrête aussi si un des
quatre `.htaccess` (racine, `data/`, `api/`, `api/lib/`) manque. Envoyer le dossier du projet au lieu de `version_prod\`
écraserait la base de production (`CLAUDE.md`, règle 2).

## Le `.htaccess` racine, section par section

| section | contenu | origine |
|---|---|---|
| 1. réécriture | ses propres règles, qui écartent celles du `.htaccess` parent d'Odyvresse ; `www.nihonjo…` → `https://nihonjo.odyvresse.com/` (302) ; **http → https** (302, condition `%{SERVER_PORT} ^80$`) | 26/10 ; https : BL-020 |
| 2. accueil | `Options -Indexes`, `DirectoryIndex index.html` | 26/10 |
| 3. types | `application/manifest+json` pour `.webmanifest` | 26/10 |
| 4. fichiers interdits | extensions sensibles et fichiers cachés → `Require all denied` | 26/10 |
| 5. en-têtes de sécurité | `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY`, `Strict-Transport-Security`, `Content-Security-Policy-Report-Only` | BL-020 (30/11) |
| 6. mot de passe Basic | commenté, désactivé depuis le 26/10 | — |

État au 30/11/2026 : ces réglages sont **écrits** et éprouvés sous un Apache
2.4 local (BL-020), **pas encore envoyés ni vérifiés chez OVH**. L'envoi, la
vérification avec une vraie connexion Google et Discord, puis le durcissement
sont le ticket humain **BL-034**.

### La règle : CSP d'abord en rapport seul, HSTS court

Deux en-têtes peuvent rendre le site inutilisable, et longtemps :

| en-tête | le risque | le réglage provisoire | quand durcir |
|---|---|---|---|
| `Strict-Transport-Security` | le navigateur **retient** l'obligation du https pour toute la durée de `max-age` : si le https casse, le site reste inaccessible pour ce visiteur jusqu'à l'échéance | `max-age=300` (5 min), **jamais** `includeSubDomains` ni `preload` (`odyvresse.com` porte d'autres sites, qui seraient forcés en https eux aussi) | `max-age=31536000` (un an) quand http → https est éprouvé chez OVH (BL-034) |
| `Content-Security-Policy` | une origine oubliée est **bloquée** : connexion Google ou Discord, polices, photos des comptes cassées, sans erreur côté serveur | `Content-Security-Policy-Report-Only` : le navigateur écrit les violations dans la console (F12) sans rien bloquer | retirer `-Report-Only` après une connexion Google **et** une connexion Discord sans violation dans la console (BL-034) |

Même prudence pour la redirection http → https : 302 (temporaire) tant
qu'elle n'est pas éprouvée, pour qu'une boucle (« trop de redirections » si
le serveur ne voit pas le port 80 derrière les équipements d'OVH) ne reste
pas gravée dans les navigateurs. Les conditions de rechange (`%{HTTPS} !=on`,
`%{HTTP:X-Forwarded-Proto} !https`) sont en commentaire dans la section 1.

### Ce que la CSP autorise, et ce qu'elle impose au code

Origines permises (le détail commenté est dans la section 5) : SDK Firebase
(`www.gstatic.com`), sa fenêtre de connexion (`apis.google.com`,
`odyvresse.firebaseapp.com`, `accounts.google.com`), ses appels
(`*.googleapis.com`), les polices Google, les photos des comptes
(`*.googleusercontent.com`, `cdn.discordapp.com`), `form-action`
`https://discord.com`. Discord passe par une navigation
(`location.assign` vers `api/discord.php`), que la CSP ne restreint pas.

Conséquences pour qui écrit du front :

- **Une nouvelle origine externe** (police, SDK, image d'un autre site) doit
  être ajoutée à la CSP dans le même lot ; en rapport seul, l'oubli ne se
  voit que dans la console, et cassera le jour où elle deviendra bloquante.
- **Pas de script en ligne** : ni `<script>…</script>` dans une page, ni
  `onclick="…"`. `script-src` n'a pas `'unsafe-inline'` : ce serait refusé.
- `style-src` a `'unsafe-inline'` parce que les vues écrivent des attributs
  `style="…"` (`masu.js`, `composants.js`, `vues/*.js`).
- `frame-ancestors 'none'` est ignoré tant que la CSP est en rapport seul :
  c'est `X-Frame-Options: DENY` qui empêche d'afficher le site dans le cadre
  d'un autre.

## L'API et les autres origines

L'application Android appelle l'API depuis l'origine `https://odyvresse.com`.
`api/index.php` (`nihonjo_cors`) ne répond CORS qu'aux origines de
`origines_application` (`api/config.php`), sans
`Access-Control-Allow-Credentials`. `api/.htaccess` lève le mot de passe
Basic pour cette origine (utile seulement s'il est réactivé) ; ⚠️ l'en-tête
`Origin` se fabrique : la vraie protection reste le jeton vérifié à chaque
appel. Détail : `deploiement.md`, partie Android.

## L'application Android : Capacitor 8.4.3 au minimum

`@capacitor/android` **8.4.0** a une faille connue, GHSA-rvm3-566m-v7fv : du
contenu distant chargé à l'origine de l'application. Corrigé le 30/11/2026
(BL-019) : `@capacitor/android`, `@capacitor/core` et `@capacitor/cli` en
**8.4.3** dans `application_android/package.json`. **Ne jamais redescendre
sous 8.4.3**, même pour s'aligner sur `odyvresse_app` (d'où venait la 8.4.0).
`creer_application_android.bat` relance `npm ci` dès que `npm ls` trouve un
`node_modules` qui ne correspond plus à `package.json` : un ancien
`node_modules` en 8.4.0 ne peut plus refaire un APK vulnérable en silence.
Après toute montée de version : `npm audit` dans `application_android/`.

---
title: "API PHP"
domain: "Serveur"
related_files:
  - "api/index.php"
  - "api/lib/Api.php"
  - "api/lib/Depot.php"
  - "api/lib/Authentification.php"
  - "api/discord.php"
  - "assets/js/api.js"
version: "2.1 (inscription, Discord, gestion des comptes) — 24/10/2026"
---

> 🧪 **Spécification exécutable** : `tests/api_test.php` éprouve chaque
> action ci-dessous sur une base jetable. En cas de doute entre cette page et
> le code, le test fait foi : `php tests/api_test.php`.

# L'API

Un seul point d'entrée : `api/index.php?action=<nom>`. Lecture en **GET**,
écriture en **POST avec un corps JSON**. Réponse toujours JSON :

```json
{ "ok": true,  "donnees": … }
{ "ok": false, "erreur": "Il faut au moins une écriture japonaise : kana ou kanji." }
{ "ok": false, "erreur": "Aucun compte Nihonjo pour marie@x.fr. Créez-le : un clic suffit.",
  "code": "compte_inexistant", "details": { "email": "marie@x.fr", "nom": "Marie", "fournisseur": "google" } }
```

`code` et `details` (depuis le 24/10) : quand l'interface doit réagir à une
erreur précise plutôt qu'afficher le message (`ErreurApi($message, $statut,
$code, $details)`). `appeler` les recopie sur l'`Error` levée (`e.code`,
`e.details`, `e.statut`).

Côté navigateur, une seule fonction l'appelle : `appeler(action, corps)`
(`assets/js/api.js`) — GET sans `corps`, POST JSON avec ; elle joint l'en-tête
de connexion (`enteteConnexion`, `auth.js`) et lève une `Error` dont le
message est **affichable tel quel**.

## Connexion

Toutes les actions exigent un compte, sauf `sante`, `session`,
`compte.creer`, `deconnexion`, `discord.attente` et `essai.mots` (traitées dans
`api/index.php` avant l'authentification) : en-tête
`X-Nihonjo-Jeton: <jeton Firebase>` (Google), cookie `nihonjo_session`
(Discord), ou `X-Nihonjo-Dev-Email: <adresse>` (mode `dev`, tests
seulement). Sans compte : **401** ; identité sans compte Nihonjo : **404
`compte_inexistant`**. Les deux étapes de Discord sont des redirections, dans
un fichier à part : `api/discord.php`. Détail :
`doc_pour_agents/comptes_et_connexion.md`.

Chaque action agit **pour le compte connecté** : `api/index.php` construit
`new Depot($pdo, $compte)`, et toutes les requêtes de `Depot` filtrent par ce
compte.

## Les actions

| action | verbe | corps | renvoie | `Depot::` | droits |
|---|---|---|---|---|---|
| `sante` | GET | — | versions, `nb_mots_du_cours`, `nb_comptes`, `auth: { mode, firebase, fournisseurs: { google, discord } }` | `sante` (+ `Authentification::pourInterface`) | **public** |
| `session` | GET | — | `{ connecte, utilisateur? }` — 200 dans les deux cas | `Authentification::utilisateur` | **public** |
| `compte.creer` | POST | `{}` | `{ utilisateur, nouveau }` ; déjà inscrit : `nouveau: false` | `Authentification::inscrire` | **public** (une identité Google, Discord en attente ou dev est requise, sinon 401) |
| `deconnexion` | POST | `{}` | `null` (efface les cookies de session) | `Authentification::deconnecter` | **public** |
| `discord.attente` | GET | — | `{ nom, email, photo, fournisseur }` ou `null` | `Authentification::attenteDiscord` | **public** |
| `essai.mots` | POST | `{}` | `{ chapitre, mots: [{ fr, jp_kana, jp_kanji, jp_romaji }] }` : jusqu'à 40 mots du **premier chapitre du cours**, au hasard, sans id ni progression ; base vide : `{ chapitre: null, mots: [] }`. Pour « Essayer sans compte » (BL-046, `vues/essai.js`) ; rien n'est écrit | `Depot::motsEssai` (statique : `proprietaire_id IS NULL` sur le chapitre ET le mot) | **public**, lecture seule |
| `donnees` | GET | — | `{ utilisateur, categories, chapitres, mots, kana, kanji, serie, preferences }` (assure d'abord « Mes mots » ; `serie` : comme l'action `serie`). Chaque chapitre porte `interro` : sa dernière interro `{ justes, mots, note, fait_le }`, ou null (BL-071) | `toutesLesDonnees` | compte |
| `interro.resultat` | POST | `{ chapitre, justes, mots }` — une interro FINIE ; `mots` de 1 au nombre de mots du chapitre visibles du compte, `justes` de 0 à `mots` (sinon 400) | `{ chapitre, justes, mots, note (sur 20, une décimale), fait_le }` — remplace la précédente (BL-071) | `enregistrerInterro` | compte ; chapitre invisible : 404 |
| `moi` | GET | — | `{ id, nom (affiché), nom_fournisseur, pseudo, email, photo, fournisseur, role, cree_le }` — jamais l'uid | `moi` | compte |
| `compte.profil` | GET | — | `{ compte, contenu: { mots, chapitres, acquis, a_revoir, en_cours, kana_acquis, kanji_acquis } }` | `profil` | compte |
| `compte.modifier` | POST | `{ pseudo }` (40 caractères, vide = nom du fournisseur) | comme `moi` | `modifierPseudo` | compte |
| `compte.supprimer` | POST | `{ confirmation: "supprimer" }` | `{ id, supprime: { mots, chapitres, … } }` ; efface la session | `supprimerMonCompte` | compte ; refusé en mode `aucune` ; 409 au dernier administrateur |
| `comptes.lister` | GET | — | `{ comptes: [{ …moi, reclame, contenu }], moi }` | `listerComptes` | admin |
| `comptes.chiffres` | GET | — | `{ comptes, actifs_7, actifs_30, nouveaux_7 }` (agrégats sur tous les comptes ; actif = au moins une réponse — mot, kana ou kanji — dont `derniere_revision` tombe dans les 7 / 30 derniers jours ; nouveau = `utilisateur.cree_le` des 7 derniers jours, UTC) | `statistiquesComptes` | admin (BL-041) |
| `comptes.role` | POST | `{ id, role: "membre"\|"admin" }` | le compte | `changerRoleCompte` | admin ; 409 au dernier administrateur |
| `comptes.supprimer` | POST | `{ id }` | comme `compte.supprimer` | `supprimerUnCompte` | admin ; pas soi-même (400), pas le dernier administrateur (409) |
| `annee` | GET | — | `{ annee, du, au, jours, bilan }` : « Mon année » (BL-072). `annee` : l'année du bilan (en cours ; en janvier, celle qui vient de finir) ; `jours` : `{ 'AAAA-MM-JJ': réponses }` de `du` (le plus ancien de « 1er janvier du bilan » et « aujourd'hui − 370 j ») à `au` (aujourd'hui, Paris), jours sans réponse absents ; `bilan` : `jours_actifs`, `reponses`, `decouverts`, `mots_acquis` (`acquis_le` dans l'année), `plus_longue_serie` (jours de suite avec une réponse, sans objectif ni repos), `chapitre` (`{ id, reponses }` ou null : hors « Mes mots », compteurs cumulés des mots revus dans l'année), `kanji` (`{ kanji, echecs }` ou null) | `monAnnee` | compte |
| `serie` | GET | — | `{ jours, aujourdhui, objectif, repos_pris, nouveaux, nouveaux_max }` : la série de jours de l'accueil (BL-011) — jours tenus de suite, réponses du jour, objectif (préférence `objectif_jour`, 10 par défaut), jour de repos de la semaine déjà pris ; mots découverts aujourd'hui et leur plafond (préférence `nouveaux_jour`, 10 par défaut, BL-070) | `serieDesJours` | compte |
| `sauvegarde` | GET | — | `{ format: "nihonjo_sauvegarde", version_schema, utilisateurs, categories, chapitres, mots, progression, kana, kanji, preferences, activite, publications, groupes, groupes_chapitres, groupes_membres, groupes_copies, interros }` | `sauvegarde` | admin |
| `mot.enregistrer` | POST | un mot (sans `id` = création) | le mot — un mot du compte est **toujours** dans « Mes mots », quoi qu'envoie le navigateur | `enregistrerMot` | ses mots ; cours : admin |
| `mot.supprimer` | POST | `{ id }` | `null` | `supprimerMot` | idem |
| `progression.resultat` | POST | `{ mot_id, reussite, niveau?, autre_alphabet? }` — `niveau` : `reconnaissance` (défaut), `rappel`, `production` ; inconnu → 400. `autre_alphabet: true` : le bon mot dans l'autre syllabaire (en cours, série à 0, jamais acquis ainsi) | la progression (`statut` — dont `a rafraichir`, calculé —, compteurs, `serie`, `production`, `acquis_le`, `valide_le`, `rafraichissements`, `prochaine_revision`, `difficulte`, `difficile` — BL-047) ; compte aussi une réponse du jour (`activite_jour`, série de l'accueil) | `enregistrerResultat` | compte |
| `progression.definir` | POST | `{ mot_id, statut }` (`non acquis`, `en cours`, `a revoir`, `acquis` ; pas `a rafraichir`) | la progression | `definirStatut` | compte |
| `progression.fusionner` | POST | `{ elements: [{ mot_id, statut }] }` | `{ acquis, en_cours, a_revoir, inchanges }` | `fusionnerStatuts` | compte |
| `kanji.resultat` | POST | `{ kanji, exercice: "sens"\|"lecture"\|"choix", reussite }` — un seul kanji (CJK), sinon 400 | `{ kanji, statut, serie_sens, serie_lecture, nb_reussites, nb_echecs, acquis_le, derniere_revision, rafraichissements, prochaine_revision }` — `statut` peut valoir `a rafraichir` (calculé, BL-058) | `enregistrerKanji` | compte |
| `kana.resultat` | POST | `{ kana, reussite }` | `{ kana, nb_reussites, nb_echecs, derniere_revision }` | `enregistrerKana` | compte |
| `chapitre.creer` | POST | `{ nom, categorie, peupler: ["theme:x", "chap:<clé>"], cours? }` | `{ id, nb_mots }` | `creerChapitre` | compte ; `cours: true` : admin |
| `chapitre.modifier` | POST | `{ id, nom?, categorie? }` | `{ id }` (nouvelle clé) | `modifierChapitre` | ses chapitres ; cours : admin |
| `chapitre.supprimer` | POST | `{ id }` | `{ mots_supprimes, mots_detaches }` ; « Mes mots » refusé | `supprimerChapitre` | idem |
| `chapitre.ajouterMots` | POST | `{ id, mots: [ids] }` (5 000 au plus) | `{ ajoutes, deja, refuses }` — refusés : invisibles, ou mot du compte vers le cours | `ajouterMotsAuChapitre` | chapitre modifiable |
| `chapitre.retirerMots` | POST | `{ id, mots: [ids] }` | `{ retires, gardes }` — gardés : les mots du compte dans « Mes mots » | `retirerMotsDuChapitre` | chapitre modifiable |
| `publications` | GET | — | `{ publications: [{ id, nom, categorie, manuel, lecon, auteur (pseudo, ou null), nb_mots, nb_copies, publie_le, apercu: [{ fr, jp }] (8 au plus), mienne, retirable }] }` — jamais l'adresse ni le nom chez le fournisseur ; la bibliothèque de chapitres partagés (BL-013) | `listerPublications` | compte |
| `publication.publier` | POST | `{ chapitre, manuel?, lecon? }` (60 caractères chacun, sans `<` `>`) | `{ id, chapitre, manuel, lecon }` ; déjà publié : met à jour | `publierChapitre` | ses chapitres seulement, ni « Mes mots », ni vide ; un chapitre du cours : 400 |
| `publication.retirer` | POST | `{ id }` | `{ id, retiree }` (le chapitre reste) | `retirerPublication` | son auteur ou un admin, sinon 403 |
| `publication.copier` | POST | `{ id }` | `{ id (clé du nouveau chapitre), nb_mots, crees, repris }` — mots du cours rangés tels quels, ceux de l'auteur **recréés** dans le compte (ou repris si identiques), tous dans « Mes mots » | `copierPublication` | compte ; sa propre publication : 409 |
| `groupes` | GET | — | `{ diriges: [{ id, nom, code, cree_le, nb_membres, chapitres: [{ id, nom, nb_mots, membres, mots, acquis, interros: [note…], moyenne }] }], suivis: [{ id, nom, rejoint_le, responsable (pseudo, ou null), chapitres: [{ nom, copie (clé de SA copie, ou null si supprimée) }] }] }` — le bilan n'est fait que de sommes : `membres` qui ont encore la copie, `mots` de leurs copies, `acquis` parmi eux ; `interros` : la dernière note de chaque membre sur sa copie, de la meilleure à la moins bonne, et leur `moyenne` (null sans note, BL-071) ; jamais un nom ni une adresse (BL-017) | `listerGroupes` | compte |
| `groupe.creer` | POST | `{ nom }` (60 caractères, sans `<` `>`) | `{ id, nom, code }` — code de 8 caractères sans 0/O/1/I | `creerGroupe` | compte ; 20 groupes dirigés au plus (409) |
| `groupe.chapitres` | POST | `{ id, chapitres: [clé…] }` | `{ id, chapitres }` — remplace la liste ; ses chapitres ou ceux du cours, jamais « Mes mots » | `definirChapitresGroupe` | son responsable (sinon 404) |
| `groupe.code` | POST | `{ id }` | `{ id, code }` — un nouveau code, les membres restent | `changerCodeGroupe` | son responsable (sinon 404) |
| `groupe.supprimer` | POST | `{ id }` | `{ id, supprime }` — les copies reçues restent aux membres | `supprimerGroupe` | son responsable ou un admin, sinon 403 |
| `groupe.rejoindre` | POST | `{ code }` (casse, espaces et tirets ignorés) | `{ id, nom, chapitres_recus: [clé…] }` — une **copie** de chaque chapitre du groupe dans le compte (comme `publication.copier`) ; les chapitres ajoutés ensuite arrivent à chaque `donnees` (`synchroniserGroupes`) ; une copie supprimée ne revient pas | `rejoindreGroupe` | compte ; code inconnu : 404 ; son propre groupe : 409 |
| `groupe.quitter` | POST | `{ id }` | `{ id, quitte }` — les copies restent | `quitterGroupe` | compte |
| `preference.ecrire` | POST | `{ cle, valeur }` (`null` efface) | `{ cle }` | `ecrirePreference` | compte ; clé de `CLES_PREFERENCES`, 64 Ko |
| `import.mots` | POST | `{ mots, mode: "ajouter"\|"ecraser", categories_chapitres?, cible?: "perso"\|"cours", chapitres?: [clés], nouveau_chapitre?: nom }` (5 000 mots au plus) | `{ crees, fusionnes, ignores, chapitre }` (`chapitre` : clé du nouveau) | `importerMots` | compte ; `cours` : admin ; `chapitres` : les siens (cours : ceux du cours), sinon 403 |
| `restauration` | POST | une sauvegarde complète (v1 ou v2) | `{ mots, comptes }` | `restaurer` | admin |

### Forme d'un mot (réponse)

```json
{
  "id": 12, "fr": ["eau"], "jp_romaji": ["mizu"], "jp_kanji": ["水"], "jp_kana": ["みず"],
  "context": "", "exemple": "水をください。", "exemple_fr": "De l’eau, s’il vous plaît.", "thematiques": ["boisson"], "chapitres": ["vocabulaire_p_81", "boissons@3"],
  "origine": "cours", "modifiable": false,
  "progression": { "statut": "acquis", "nb_reussites": 3, "nb_echecs": 1, "derniere_revision": "2026-10-22 20:14:03" }
}
```

`chapitres` = **clés** des chapitres visibles par le compte. `modifiable` dit
si le compte peut corriger le mot (l'interface cache les boutons sinon ; le
serveur refuse de toute façon : 403).

En **entrée** (`mot.enregistrer`, `import.mots`), chaque liste accepte aussi
une chaîne « `a && b` ». Un chapitre se désigne par sa clé **ou son nom** :
un nom inconnu crée un chapitre du compte (`Depot::resoudreChapitre`) ; un
suffixe `@n` venu d'un autre compte est retiré. Règles de `validerMot` :
français obligatoire ; kana **ou** kanji obligatoire ; sans thème →
`indéterminé` ; sans chapitre → « Mes mots » du compte. Un nom « Mes mots », « mes_mots » ou
« personnel » (fichiers d'avant le schéma v3) désigne le « Mes mots » du compte.

À l'import seulement (`Depot::champsImport`), les noms « humains » sont
compris : `kanji`, `kana`, `romaji`, `contexte`, `themes`, `traduction_exemple`
(ceux de l'API l'emportent s'ils sont là aussi).

`exemple` et `exemple_fr` (schéma v13, BL-049) sont facultatifs : un texte
d'une ligne (espaces resserrés, 500 caractères au plus) ; autre chose qu'un
texte donne `''`. Un mot déjà présent qu'un import fusionne garde sa phrase ; s'il n'en a pas, il prend celle du fichier (un mot du cours, seulement sur un import dans le cours).

## Statuts HTTP

| code | quand |
|---|---|
| 400 | paramètre manquant ou invalide, règle de validation (`ErreurApi`) |
| 401 | pas de compte, jeton illisible, refusé ou expiré, session Discord périmée → l'interface réaffiche l'écran de connexion |
| 403 | mot ou chapitre du cours modifié par un membre ; action réservée aux administrateurs |
| 404 | action inconnue ; mot ou chapitre absent **ou d'un autre compte** (on ne dit pas qu'il existe) ; `code: compte_inexistant` : l'identité n'a pas de compte (l'interface propose de le créer) ; `code: discord_absent` |
| 405 | mauvais verbe |
| 409 | chapitre déjà existant, casse et accents ignorés (création, renommage ; BL-059) ; copier sa propre publication ; rejoindre son propre groupe, plus de 20 groupes dirigés ; `code: dernier_admin` (retirer le rôle du dernier administrateur, le supprimer) |
| 415 | écriture sans `Content-Type: application/json` |
| 500 | toute autre exception ; message réel renvoyé et écrit dans le journal d'erreurs PHP |

## ⚠️ Les gardes, et pourquoi elles restent

- **JSON obligatoire en écriture** : un formulaire d'un autre site ne peut
  pas envoyer `application/json` sans vérification CORS préalable, que cette
  API ne satisfait que pour l'origine de l'application Android
  (`origines_application`, `api/config.php` ; `nihonjo_cors`, 25/10), et
  jamais avec cookie (pas d'`Access-Control-Allow-Credentials`). Ne pas
  accepter `application/x-www-form-urlencoded`. Le détail :
  `deploiement.md`, « Application Android ».
- **En-tête de connexion maison** : voir `comptes_et_connexion.md` (conflit
  avec l'authentification Basic, en-tête `Authorization` retiré en CGI).
- **Filtre par compte dans CHAQUE requête** : un oubli ne lève rien et montre
  les mots d'un autre. L'essai « isolement » de `tests/api_test.php` le garde.

## Ajouter une action

Recette pas à pas : `carnet_agent/recettes.md` ; règles et pièges : skill
`api-php-sqlite-nihonjo`.

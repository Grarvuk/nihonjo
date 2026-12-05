<!-- GÉNÉRÉ par scripts/backlog-index.sh à partir des en-têtes des tickets : ne pas modifier à la main. -->

# Backlog

Les tâches ouvertes par gravité, puis les idées. Un fichier par ticket : le détail est dans
`todo/BL-NNN.md` et `suggestions/SUG-NNN.md` ; les tâches faites sont dans [done/index.md](done/index.md).
Format et règles : [README.md](README.md). Ce qui bloque la mise en ligne : [production-readiness.md](production-readiness.md).

## Critique (Critical)

_Aucune tâche._

## Haute (High)

_Aucune tâche._

## Moyenne (Medium)

| ID | Titre | Secteur | Type | Bloque la mise en ligne | Ajoutée |
| --- | --- | --- | --- | --- | --- |
| [BL-083](todo/BL-083.md) | Transformer en tickets les remarques de relecture laissées dans backlog/INBOX.md | documentation, technique | doc |  | 2026-12-04 |
| [BL-084](todo/BL-084.md) | Corriger la règle 8 de CLAUDE.md (PHP 8.2 relevé chez OVH) et prévenir des limites de SQLite 3.27 | documentation, technique | doc |  | 2026-12-04 |
| [BL-085](todo/BL-085.md) | Remettre à jour backlog/production-readiness.md et faire vérifier ses liens par check-docs.sh | documentation | doc |  | 2026-12-04 |
| [BL-086](todo/BL-086.md) | Remettre le README.md à jour et l'ajouter à ce qu'on relit avant de rendre la main | documentation | doc |  | 2026-12-04 |
| [BL-091](todo/BL-091.md) | Proposer un « retour en douceur » après une pause en étalant les révisions en retard sur plusieurs jours | produit, ux | feature |  | 2026-12-04 |
| [BL-092](todo/BL-092.md) | Ajouter un exercice « Conjugaison » sur les verbes des chapitres cochés (forme en -te, -nai, puis -ta et dictionnaire) | produit | feature |  | 2026-12-04 |

## Basse (Low)

| ID | Titre | Secteur | Type | Bloque la mise en ligne | Ajoutée |
| --- | --- | --- | --- | --- | --- |
| [BL-087](todo/BL-087.md) | Réparer les renvois des compétences vers une section d'environnement.md qui n'existe pas | documentation | doc |  | 2026-12-04 |
| [BL-089](todo/BL-089.md) | Écrire doc_pour_agents/configuration.md, la liste de toutes les variables et de tous les fichiers de réglage | documentation, securite | doc |  | 2026-12-04 |
| [BL-090](todo/BL-090.md) | Marquer maquette/TODO.md comme historique, ou le ranger dans archives/ | documentation | doc |  | 2026-12-04 |
| [BL-094](todo/BL-094.md) | Proposer un objectif « JLPT » daté (niveau, session, nombre de mots par jour pour être prêt) | produit, marketing | feature |  | 2026-12-04 |
| [BL-095](todo/BL-095.md) | Écrire une page publique « Tu viens d'Anki ? » qui compare franchement et montre comment importer son paquet | marketing | feature |  | 2026-12-04 |
| [BL-096](todo/BL-096.md) | Expliquer comment installer la voix japonaise quand la Dictée est grisée | ux, produit | feature |  | 2026-12-04 |
| [BL-097](todo/BL-097.md) | Publier des fiches de kana à imprimer (tableau et feuille d'écriture en PDF) générées depuis syllabaires.js | marketing | feature |  | 2026-12-04 |

## Pour José (humain)

Ce que les agents ne peuvent pas faire : un compte à ouvrir, de l'argent, une signature, une décision,
une publication sous son nom. Le Développeur ne les prend jamais. Fait : le fichier passe dans `done/`.

| ID | Titre | Gravité | Secteur | Pourquoi |
| --- | --- | --- | --- | --- |
| [BL-015](humain/BL-015.md) | Se faire connaître là où les francophones demandent des listes | Low | marketing | 2026-11-19 — publier sur des forums et Reddit sous le nom de José |
| [BL-023](humain/BL-023.md) | Faire trancher les droits sur le vocabulaire du manuel (chapitres 1 à 11) | High | juridique, produit | 2026-11-19 — décision sur les droits du manuel : à José (éditeur, juriste) |
| [BL-025](humain/BL-025.md) | Créer le compte AdMob, l'application et le bloc bannière, et régler le message RGPD | High | paiement, distribution, juridique | 2026-11-19 — ouvrir le compte AdMob (SIRET, banque) et régler le message RGPD dans la console ; le code est BL-033 |
| [BL-027](humain/BL-027.md) | Ouvrir la Play Console, remplir la fiche et lancer le test fermé de 14 jours | High | distribution, marketing | 2026-11-19 — ouvrir et payer la Play Console, remplir la fiche, recruter les testeurs |
| [BL-034](humain/BL-034.md) | Envoyer le .htaccess de BL-020, vérifier HTTPS et CSP en ligne, puis les durcir | High | securite, exploitation | 2026-11-30 — mettre en ligne par FTP et se connecter avec Google et Discord sur le site réel |
| [BL-035](humain/BL-035.md) | Sauvegarder la clé d'envoi, déclarer ses empreintes dans Firebase et essayer l'application depuis le test interne Play | High | distribution | 2026-11-30 — Firebase, Play Console et téléphone : seul José y a accès |
| [BL-038](humain/BL-038.md) | Créer une adresse de contact dédiée et la mettre comme adresse développeur de la fiche Play | Medium | exploitation, distribution | 2026-11-30 — créer une boîte sur le domaine (compte OVH) et remplir la fiche Play : comptes de José |
| [BL-039](humain/BL-039.md) | Afficher l'adresse de contact dans « Mon compte » et dans les pages légales | Low | exploitation, juridique, ux | 2026-12-02 — attend l'adresse de contact que José doit créer (BL-038) |
| [BL-040](humain/BL-040.md) | Surveiller que le site répond, avec une alerte par courriel | Medium | exploitation | 2026-11-30 — ouvrir un compte sur un service de surveillance (UptimeRobot…) au nom de José |
| [BL-054](humain/BL-054.md) | Décider de supprimer le dossier _a_supprimer/ | Low | documentation | 2026-11-30 — José a mis ce dossier de côté ; lui seul décide de le supprimer |
| [BL-062](humain/BL-062.md) | Décider du sort du fichier « ameliorations » à la racine du dépôt | Low | documentation | 2026-11-30 — seul José sait à quoi sert ce fichier et s'il peut quitter le dépôt |
| [BL-063](humain/BL-063.md) | Mettre en service la sauvegarde automatique de la base (clé sur OVH, tâche planifiée) | Medium | exploitation, securite | 2026-11-30 — poser la clé dans le config.local.php du serveur OVH et lancer la tâche sur le poste : seul José a ces accès |
| [BL-064](humain/BL-064.md) | Relire les traductions JLPT N5 et N4 puis les importer dans le cours | Medium | produit, marketing | 2026-11-30 — la relecture humaine des traductions est demandée par BL-045 avant l'import, et l'import dans le cours de la base en ligne se fait avec le compte administrateur de José |
| [BL-065](humain/BL-065.md) | Ouvrir une page de dons et mettre son adresse dans config_soutien.js | Low | paiement | 2026-11-30 — ouvrir un compte de dons (Liberapay, Ko-fi…) à son nom, avec ses coordonnées bancaires |
| [BL-068](humain/BL-068.md) | Vérifier si les listes de vocabulaire Marugoto peuvent entrer dans Nihonjo, et demander l'autorisation si besoin | Medium | juridique, produit | 2026-12-03 — lire les conditions d'utilisation et écrire à la Fondation du Japon sous son nom : décision de droits, à José |
| [BL-069](humain/BL-069.md) | Préparer l'import des chapitres Marugoto d'après les listes officielles en français (après BL-068) | Medium | produit, marketing | 2026-12-03 — attend la décision de droits de BL-068 (conditions de la Fondation du Japon, autorisation écrite) : à José |
| [BL-075](humain/BL-075.md) | Envoyer le kit « professeurs » à quelques associations et cours du soir de japonais (après BL-074) | Low | marketing | 2026-12-03 — démarcher des associations et des professeurs sous le nom de José |
| [BL-077](humain/BL-077.md) | Décider du sort des données KANJIDIC2 (CC BY-SA) déjà livrées dans la page Kanji | Medium | juridique, produit | 2026-12-03 — la règle des licences refuse CC-BY-SA ; garder ces données demande que José change la règle ou accepte de les retirer |
| [BL-078](humain/BL-078.md) | Essayer sur téléphone l'APK refaite par BL-019 (Capacitor 8.4.3) et valider BL-019 | High | securite, distribution | 2026-12-03 — installer l'APK sur un vrai téléphone et s'y connecter : aucun agent ne peut le faire |
| [BL-079](humain/BL-079.md) | Valider les sept tickets du 03/12, les enregistrer dans git et les mettre en ligne avant le 20/12 | Medium | produit, exploitation | 2026-12-03 — essayer et valider, puis envoyer sur OVH : gestes de José |
| [BL-080](humain/BL-080.md) | Mettre en ligne la version actuelle complète (legal/, vocabulaire/, professeurs/, .htaccess) et contrôler sept adresses | High | exploitation, juridique, distribution | 2026-12-04 — envoi FTP sur OVH et contrôle du site réel : accès de José |
| [BL-082](humain/BL-082.md) | Choisir l'adresse publique de développeur et déclarer le statut DSA « professionnel » dans la Play Console | High | juridique, distribution | 2026-12-04 — décision sur l'adresse et le téléphone rendus publics, déclaration dans la Play Console : à José |
| [BL-088](humain/BL-088.md) | Déclarer le sitemap de Nihonjo dans Google Search Console après la mise en ligne | Low | marketing | 2026-12-04 — compte Google Search Console et vérification du domaine (DNS OVH ou fichier) : accès de José |
| [BL-093](humain/BL-093.md) | Demander à 3A Corporation si le vocabulaire de Minna no Nihongo peut être révisé leçon par leçon dans Nihonjo | Medium | juridique, produit | 2026-12-04 — écrire à 3A Corporation sous son nom, puis trancher la question des droits : à José |

## Idées à étudier

| ID | Idée | Priorité | Valeur | Effort | Ajoutée |
| --- | --- | --- | --- | --- | --- |
| [SUG-002](suggestions/SUG-002.md) | Envoyer version_prod sur OVH par un script, sans jamais toucher à data/ | P2 | 4 | M | 2026-12-02 |
| [SUG-003](suggestions/SUG-003.md) | Copier la base, datée, avant chaque restauration ou import « écraser » | P2 | 4 | S | 2026-12-02 |
| [SUG-001](suggestions/SUG-001.md) | Fusionner deux thèmes depuis le Lexique | P3 | 2 | S | 2026-12-02 |

## Idées acceptées

_Aucune._

## Idées refusées (jamais reproposées)

_Aucune._

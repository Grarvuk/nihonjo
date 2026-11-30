---
name: reutiliser-avant-de-coder
description: Avant d'écrire du code pour un problème qui n'est pas propre au projet (dates, analyse de texte, validation, formats de fichiers, PDF ou Office, images, graphiques, authentification, client HTTP, nouvelles tentatives, files d'attente, traductions, composants d'interface…), chercher une bibliothèque libre bien entretenue dont la licence permet à José de l'utiliser commercialement sans rien devoir, la noter dans le registre des licences, et ne la faire soi-même que si aucune ne convient. À utiliser en commençant une fonctionnalité, en ajoutant ou mettant à jour une dépendance, en hésitant entre une bibliothèque et du code maison, ou pour vérifier les licences du projet.
---

# Réutiliser avant de coder

La règle de José : **ne pas réinventer la roue**. Un problème générique déjà résolu prend une bibliothèque ; le temps
du projet va à ce qui lui est propre. Mais une bibliothèque n'est prise que si José peut l'utiliser **commercialement,
librement, sans rien devoir**.

## 1. Quand
- Le problème est générique et connu (il se résoudrait pareil dans un autre produit) **et** le code maison dépasserait
  quelques dizaines de lignes, ou demande du soin (cas limites, sécurité, normes, formats).
- En dessous, la règle du plus petit changement l'emporte : bibliothèque standard, fonction de la plateforme, dépendance
  déjà installée, ou quelques lignes maison. Jamais une dépendance pour quelques lignes.
- Déjà installée dans le projet ? S'en servir avant d'en chercher une autre.

## 2. Chercher des candidates
Dans l'écosystème du projet (npm, PyPI, Packagist…), les listes « awesome » et la documentation du framework utilisé.
Garder deux ou trois candidates. Pour chacune : licence, dernière version et dernier commit, tickets ouverts,
téléchargements ou utilisateurs, taille et dépendances entraînées, failles connues (`npm audit`, `pip-audit`, avis
GitHub), types et documentation, adéquation au besoin.

## 3. La règle des licences (non négociable)
| Verdict | Licences | Que faire |
| --- | --- | --- |
| **Permise** | MIT, MIT-0, ISC, BSD-2/3-Clause, 0BSD, Apache-2.0, Zlib, Unlicense, CC0, PSF/Python-2.0, BlueOak, BSL-1.0 (Boost), CC-BY (images, sons), OFL (polices) | La prendre. Seul devoir : garder sa mention de copyright (fichiers de licence livrés avec la construction ; un écran « À propos / licences » si le produit est distribué comme application). |
| **Seuil** | Gratuite jusqu'à un chiffre d'affaires ou une taille d'entreprise (PolyForm Small Business, certaines licences « fair source », licences d'éditeur « gratuit sous X € ») | Seulement si le seuil est **haut (au moins 1 000 000 € de chiffre d'affaires annuel, ou 50 personnes)**. L'écrire dans le registre, section « Seuils à surveiller », et ouvrir un ticket humain pour José. Seuil bas = refusée. |
| **Copyleft faible** | LGPL, MPL, EPL, CDDL | Tolérée seulement **non modifiée, comme paquet séparé** (installée par le gestionnaire de paquets, jamais recopiée dans le projet, jamais corrigée à la main) : ses devoirs ne coûtent alors rien (garder sa mention ; son code source est celui, public, de l'auteur). Préférer une alternative permissive équivalente quand elle existe. La signaler dans le registre. |
| **Refusée** | GPL, AGPL, EUPL, OSL, SSPL, BUSL / BSL-1.1, Elastic, Commons Clause, CC-BY-NC / ND / SA, « UNLICENSED », propriétaire, sans licence | Ne pas la livrer. Un outil de développement qui n'est jamais livré (lanceur de tests, greffon de construction) peut servir : le marquer « dev » dans le registre. |
| **Inconnue** | Pas de champ licence, texte maison | Lire le fichier de licence. Pas clair → refusée. |

Une double licence (« MIT OR GPL ») est permise : on prend la permissive. « A AND B » prend la pire des deux.

## 4. Décider : bibliothèque ou code maison
Prendre la bibliothèque si elle est permise (§ 3) **et** entretenue (une version ou un commit dans les 12 derniers mois,
ou stable et complète), utilisée par d'autres, qu'elle couvre le besoin sans bricolage et n'entraîne pas un arbre
lourd pour un petit gain. **La faire soi-même** quand aucune candidate ne passe : licence refusée ou inconnue,
abandonnée, trop grosse pour le besoin, de mauvaise qualité, inadaptée. Écrire la raison dans les décisions du projet
(une ligne : besoin, candidates regardées, pourquoi écartées), pour que le prochain agent ne recherche pas à nouveau.

## 5. Noter et vérifier
- Ajouter la bibliothèque au registre des licences du projet (nom, version, licence, pourquoi, livrée ou dev).
- Lancer `python scripts/verifier_licences.py` (sans réseau : lit `package-lock.json`, l'environnement virtuel Python et
  le fichier installed.json de Composer). Code 1 = un paquet livré a une licence refusée ou inconnue : corriger avant de rendre
  (remplacer le paquet, ou le faire soi-même). Recopier son tableau de synthèse dans le registre.
- Fixer la plage de versions comme le fait le projet ; citer la nouvelle dépendance dans le compte rendu à José.

# Registre des licences

Les bibliothèques tierces du projet et leurs licences (skill `reutiliser-avant-de-coder`). La règle de José : une
bibliothèque doit pouvoir servir à une activité commerciale **sans rien devoir**. Seul devoir permis : garder la
mention de copyright.

## Politique

| Verdict | Licences | Règle |
| --- | --- | --- |
| Permise | MIT, ISC, BSD, Apache-2.0, Zlib, Unlicense, CC0, PSF, BlueOak, BSL-1.0, OFL / UFL (polices), CC-BY (images, sons) | La prendre ; garder les mentions avec la construction |
| Copyleft faible | LGPL, MPL, EPL, CDDL | Seulement non modifiée, comme paquet séparé (jamais recopiée, jamais corrigée) ; préférer une équivalente permissive |
| Seuil | Gratuite sous un chiffre d'affaires ou une taille | Seulement si le seuil est ≥ 1 000 000 € de CA annuel ou ≥ 50 personnes ; notée ci-dessous + un ticket pour José |
| Refusée | GPL, AGPL, EUPL, SSPL, BUSL, Elastic, Commons Clause, CC-BY-NC/ND/SA, propriétaire, aucune | Jamais livrée ; un outil de développement seul est permis, marqué « dev » |
| Inconnue | Pas de champ licence, texte maison | Lire le fichier de licence ; pas clair = refusée |

## Seuils à surveiller

| Bibliothèque | Licence | Seuil | Au-delà | Ticket |
| --- | --- | --- | --- | --- |
| — | — | — | — | — |

## Copyleft faible en service (non modifié, paquet séparé)

| Paquet | Licence | Pourquoi on le garde |
| --- | --- | --- |
| `@capgo/capacitor-social-login` (`application_android/`) | MPL-2.0 | Connexion Google dans l'application Android ; jamais modifié |
| `@resvg/resvg-js*` (`_a_supprimer/twa/outils_android/`) | MPL-2.0 | Outil de construction d'icônes, dossier à supprimer ; pas livré |

## Bibliothèques choisies exprès

<!-- Une ligne quand une bibliothèque est ajoutée pour un besoin (pas pour chaque dépendance transitive) : ce qu'elle
     résout, licence, pourquoi elle, livrée ou dev. Et une ligne quand le besoin a été fait maison, avec la raison. -->

| Besoin | Bibliothèque (ou « maison ») | Licence | Pourquoi | Livrée ? |
| --- | --- | --- | --- | --- |
| Vocabulaire des chapitres « JLPT N5 » et « JLPT N4 » (BL-045) : listes japonaises (expression, lecture) | open-anki-jlpt-decks (`outils/jlpt/source/`, commit `1ad6673`), d'après les listes de Jonathan Waller (tanos.co.uk) | MIT (Jamie Sinclair) ; CC BY (J. Waller) | Seule source libre trouvée pour un usage commercial (JMdict, CC BY-SA, refusée : son sens anglais n'est pas repris, la traduction française est la nôtre). Devoir : citer — `noteJlpt` (`assets/js/utils.js`) l'affiche sous la catégorie « JLPT », `source/LICENSE` garde la mention MIT | oui (données importées dans la base) |
| Rappel quotidien de l'application Android (BL-012) : notifications locales planifiées | `@capacitor/local-notifications` 8.3.1 (`application_android/`) | MIT | Greffon officiel de Capacitor, même version majeure que le reste ; rien à héberger (pas de serveur d'envoi) | oui (dans l'APK) |
| Ordre des traits des kanjis sur la page Kanji (BL-076) | aucune : KanjiVG **refusée**, rien de livré ni de fait maison | CC BY-SA 3.0 (Ulrich Apel ; README, `COPYING` et kanjivg.tagaini.net, vérifié le 03/12/2026, aucune double licence) | Partage à l'identique = CC-BY-SA, dans la liste refusée : livrer ses SVG, même non modifiés, engagerait l'application sous ses conditions. Ne pas rechercher KanjiVG à nouveau ; une autre source n'est à prendre que si sa licence est permise | non |

## Dernier contrôle

30/11/2026 (`python scripts/check_licenses.py .`, après BL-012 : 393 paquets). L'API PHP n'a pas de dépendance Composer.

| Verdict | Count |
| --- | --- |
| allowed | 376 |
| unknown | 3 |
| weak-copyleft | 14 |

| Package | Version | Source | Licence | Shipped? | Verdict |
| --- | --- | --- | --- | --- | --- |
| @resvg/resvg-js | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-android-arm-eabi | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-android-arm64 | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-darwin-arm64 | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-darwin-x64 | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-linux-arm-gnueabihf | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-linux-arm64-gnu | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-linux-arm64-musl | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-linux-x64-gnu | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-linux-x64-musl | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-win32-arm64-msvc | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-win32-ia32-msvc | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| @resvg/resvg-js-win32-x64-msvc | 2.6.2 | npm (_a_supprimer/twa/outils_android) | MPL-2.0 | yes | weak-copyleft |
| dom-walk | 0.1.2 | npm (_a_supprimer/twa/outils_android) | (none) | yes | unknown |
| exif-parser | 0.1.12 | npm (_a_supprimer/twa/outils_android) | (none) | yes | unknown |
| valid-url | 1.0.9 | npm (_a_supprimer/twa/outils_android) | (none) | yes | unknown |
| @capgo/capacitor-social-login | 8.5.0 | npm (application_android) | MPL-2.0 | yes | weak-copyleft |

393 package(s); 3 shipped with a refused or unknown licence.

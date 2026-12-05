# Fiche Play Store de Nihonjo — textes prêts à coller

Brouillon de la fiche de l'application dans la Play Console (BL-073), à
reprendre par José quand il ouvrira la console (BL-027). **Le choix final du
titre lui revient.** Rédigé le 03/12/2026.

⚠️ Deux réserves avant de publier :

- **Le manuel n'est pas nommé** : tant que BL-023 (droits sur le vocabulaire
  du manuel) n'est pas tranché, ni ici ni sur les captures. Si BL-023 réserve
  les chapitres du manuel au compte de José, retirer de la description longue
  le paragraphe « Les chapitres de votre manuel » et l'allusion de la
  description courte.
- **JLPT N5 et N4** : les chapitres sont traduits mais pas encore dans le
  cours (BL-064, relecture puis import par José). Ne publier la fiche qu'une
  fois l'import fait, ou retirer la ligne JLPT d'ici là.

Limites de la Play Console : titre 30 caractères, description courte 80,
description longue 4 000. Les décomptes ci-dessous sont faits espaces
compris.

## Titre (30 caractères au plus)

Proposition retenue (30 caractères) :

```text
Nihonjo – vocabulaire japonais
```

Autres possibilités, si José préfère :

- `Nihonjo : vocabulaire japonais` (30)
- `Vocabulaire japonais – Nihonjo` (30)

## Description courte (80 caractères au plus)

Proposition retenue (77 caractères) :

```text
Les mots de votre manuel, en français, chapitre par chapitre, sans abonnement
```

La phrase du ticket, « Révisez en français les mots de votre manuel, chapitre
par chapitre, sans abonnement », fait 84 caractères : trop longue.

Variante sans le manuel, si BL-023 l'impose (79) :

```text
Vocabulaire japonais en français : kana, kanjis, JLPT N5 et N4, sans abonnement
```

## Description longue (4 000 caractères au plus)

Environ 2 250 caractères ; le texte va entre les deux lignes ```` ``` ````.

```text
Nihonjo vous fait réviser le vocabulaire japonais en français, à votre rythme, sans abonnement.

Pensé pour les francophones qui apprennent le japonais avec un manuel, en cours ou seuls, Nihonjo reprend vos mots chapitre par chapitre et vous les fait revoir au bon moment, jusqu'à ce qu'ils soient acquis.

LES CHAPITRES DE VOTRE MANUEL
• Le vocabulaire rangé par chapitre, comme dans le livre : vous révisez exactement ce que vous venez de voir en cours.
• Vos propres chapitres : ajoutez vos mots un par un, ou importez une liste (tableur, CSV, export Anki).
• « Faire l'interro » : tous les mots d'un chapitre, sans aide, et une note sur 20.

JLPT N5 ET N4
• Le vocabulaire des niveaux N5 et N4 du JLPT, traduit en français : pour commencer sans manuel ou préparer l'examen.

DES EXERCICES VARIÉS
• Français → japonais et japonais → français.
• Dictée : écoutez le mot et écrivez-le.
• Mots à trous, en kana ou en kanji.
• Lire les kanjis : sens, lecture, choix de la bonne lecture.
• Paires à associer, écriture du mot dans des cases de cahier.
• Une correction tolérante : une faute de frappe ou un homonyme ne vous fait pas perdre le mot.

KANA ET KANJIS
• Le tableau des hiragana et des katakana (avec les katakana étendus : ファ, ティ, ヴ…) et un jeu pour les apprendre, dans les deux sens.
• Plus de 600 kanjis en deux niveaux, avec leur sens et leurs lectures, et un jeu pour les retenir.

VOTRE PROGRESSION
• Chaque mot passe de « nouveau » à « acquis » ; ceux que vous oubliez reviennent plus tôt.
• Un rappel quotidien, si vous le souhaitez, quand des mots sont à revoir.
• « Mon année » : votre bilan et votre calendrier d'activité, à partager.
• Vos mots et votre progression sont gardés dans votre compte : vous les retrouvez sur le téléphone et sur le site.

POUR LES PROFESSEURS ET LES ASSOCIATIONS
• Le mode groupe : créez un groupe, donnez son code à vos élèves, choisissez les chapitres à réviser. Chaque élève les reçoit dans son compte, et vous suivez les progrès de la classe chapitre par chapitre, sans nom d'élève.

GRATUIT
• Tous les exercices et tous les chapitres sont gratuits, sans abonnement.
• Une petite bannière publicitaire s'affiche hors des exercices, jamais pendant une révision.

Connexion avec un compte Google.
```

## Captures à faire (format téléphone)

Avec `outils/captures_ecrans.py`, **jamais sur la base de José** : le script
se connecte en mode dev sur une base temporaire (son en-tête).

```text
NIHONJO_AUTH=dev NIHONJO_BASE=/tmp/fiche_play.sqlite php -S 127.0.0.1:8770 -t .
python3 outils/captures_ecrans.py temp/captures_play reviser,exercice,jeu-kana,kana,kanji,jeu-kanji,chapitres,groupes
```

Garder les fichiers `*_tel_clair.png` (et un ou deux `*_tel_sombre.png`) :
la Play Console en prend de 2 à 8 par téléphone. Ordre proposé, la première
étant celle que l'on voit dans les résultats de recherche :

| ordre | fichier | ce qu'elle montre |
|---|---|---|
| 1 | `reviser_tel_clair.png` | l'accueil : progression, grand bouton de révision, chapitres |
| 2 | `exercice_tel_clair.png` | une question Français → japonais |
| 3 | `exercice-faux_tel_clair.png` | la correction d'une réponse fausse |
| 4 | `kana_tel_clair.png` | le tableau des kana |
| 5 | `jeu-kana_tel_clair.png` | le jeu des kana |
| 6 | `kanji_tel_clair.png` | la grille des kanjis |
| 7 | `chapitres_tel_clair.png` | les chapitres et leurs mots |
| 8 | `groupes_tel_clair.png` ou `reviser_tel_sombre.png` | le mode groupe, ou le thème sombre |

À vérifier avant d'envoyer :

- **Proportions** : le script capture le téléphone en 390 × 844 ; la Play
  Console refuse un côté plus de deux fois plus long que l'autre. Recadrer
  en 390 × 780 (en gardant le haut), ou relancer avec une fenêtre plus
  courte.
- **Taille** : 390 px de large passe (minimum 320), mais Google met plutôt
  en avant les captures d'au moins 1 080 px ; au besoin, relancer avec
  `device_scale_factor=3` dans le script.
- **Contenu** : aucun nom de manuel visible (BL-023), aucune adresse
  personnelle (le compte dev s'appelle `jose@exemple.com` : vérifier que
  l'adresse n'apparaît pas, sinon choisir une autre vue).
- La Play Console demande aussi une **image de présentation** de
  1 024 × 500 et l'icône de 512 × 512 (`application_android/res/`) : hors de
  ce ticket.

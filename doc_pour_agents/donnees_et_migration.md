---
title: "Amorce, imports, exports, reprise de la v1"
domain: "Données"
related_files:
  - "outils/convertir_donnees_v1.mjs"
  - "api/amorce/vocabulaire_initial.json"
  - "api/lib/Amorcage.php"
  - "api/lib/Depot.php"
  - "assets/js/echanges.js"
  - "assets/js/vues/importer.js"
  - "assets/js/migration_navigateur.js"
version: "3.1 (écran Données supprimé) — 23/10/2026"
---

# D'où viennent les données, et comment elles circulent

## 1. L'amorce (premier lancement)

```
archives/v1/data_cours.js + archives/v1/config_chapitres.js
        │  node outils/convertir_donnees_v1.mjs   (une fois, le 22/10/2026)
        ▼
api/amorce/vocabulaire_initial.json     1 028 mots, 19 chapitres, 4 catégories
        │  Amorcage::siBaseVide — SEULEMENT si la base n'a ni catégorie ni mot
        ▼
data/nihonjo.sqlite                     mots et chapitres d'origine « cours »
```

- `convertir_donnees_v1.mjs` **évalue** `data_cours.js` dans un bac à sable
  Node (`vm`) au lieu de le nettoyer par expressions régulières : c'est du
  JavaScript (commentaires, virgule finale), pas du JSON.
- La modification non commitée de `data_cours.js` présente le 22/10/2026
  (contexte de « えっ ») est dans l'amorce.
- ⚠️ Modifier l'amorce n'a **aucun effet** sur une base existante. Elle ne
  sert qu'à une installation neuve (nouveau poste, volume Docker supprimé).
- Depuis le 03/12/2026 (BL-060), l'amorce n'est plus la copie exacte de la
  v1 : ses 6 mots en double sont fusionnés et 77 sens posés en question sont
  précisés (« ce (près de moi) », « aller (kanji) »), la même correction que
  la migration 14 (`Base::NETTOYAGE_COURS`) fait dans une base existante.
  `Amorcage::remplir` rejoue aussi ce SQL après le remplissage : une amorce
  régénérée par `convertir_donnees_v1.mjs` donnerait encore un cours
  corrigé. ⚠️ Mais elle ferait mentir les fichiers JLPT, qui reprennent les
  mots du cours DEPUIS l'amorce (sens compris) : un mot repris avec un
  ancien sens ne serait plus reconnu à l'import, et serait recopié.
- Depuis le 03/12/2026 (BL-061), ses thèmes aussi sont corrigés : les
  thèmes en double (« nombres », « chiffre », « saisons ») et ceux d'un à
  trois mots sont fusionnés dans un thème voisin, la même table que la
  migration 15 (`Base::FUSION_THEMES`), que `Amorcage::remplir` rejoue aussi.
  `generer_jlpt.py` range les nombres sous « nombre » (code `m`).
- Un sens précisé entre parenthèses ne gêne pas « Japonais → français » :
  `comparerFrancais` (`utils.js`) accepte le sens sans la précision.

## 2. Les fichiers d'échange

L'écran « Données » n'existe plus (23/10) : chaque fichier se fait là où on
en a besoin (`assets/js/echanges.js`).

| bouton | fichier | format | à l'import |
|---|---|---|---|
| menu du compte → Sauvegarde complète… → Télécharger (**administrateur**) | `nihonjo_sauvegarde_AAAA-MM-JJ.json` | v2+ : `{ format: "nihonjo_sauvegarde", version_schema, utilisateurs, categories, chapitres, mots (avec proprietaire_id), progression, kana, preferences }` (`preferences` depuis le schéma v3 ; absente d'une sauvegarde plus ancienne, sans dommage) | `restauration` **remplace toute la base, tous les comptes** ; ids conservés. Une sauvegarde v1 (22/10, sans comptes) s'accepte : le cours reste le cours, le reste va au compte qui restaure |
| (plus d'export depuis le 23/10 ; les anciens fichiers restent lisibles) | `ma_progression_nihonjo_AAAA-MM-JJ.json` | **format v1** : `{ type: "nihonjo_progression", donnees: [{ etat, fr, jp_romaji, jp_kanji, jp_kana }], count }` | collé ou choisi dans la page d'import : **reconnu**, « Appliquer à mes mots » → rapprochement puis `progression.fusionner` (jamais de recul) |
| page d'import → « Exporter mes mots » ; gestionnaire → « Exporter ce chapitre » (`nihonjo_<nom>.json`) | `nihonjo_mots_AAAA-MM-JJ.json` | `{ type: "nihonjo_mots", categories_chapitres, mots: [...] }` ; chapitres par leur **nom** (jamais `nom@id`) ; la v1 exportait un **tableau** de mots, accepté aussi | la page « Importer des mots » (`#/importer`, section 2 bis) ; elle lit aussi ce format, chapitres compris |

« Mes mots » = les mots du compte **et** les mots du cours rangés dans ses
chapitres (sinon ces rangements seraient perdus au transfert).

### 2 bis. La page « Importer des mots » (`vues/importer.js`, 23/10/2026)

Demandée par José : « une fonctionnalité d'import qui s'auto-explique »,
un fichier JSON, « Mes mots » toujours coché, d'autres chapitres du compte au
choix, et un texte à donner à une IA (exemple : les Pokémon de la 1re
génération). Trois étapes à l'écran :

| étape | ce qui se passe | où |
|---|---|---|
| 1. Préparer | deux sources (`segments` « source ») : **un sujet** — 4 champs (sujet, nombre, thème, précisions) — ou **une page de mon manuel** (BL-048, 02/12/2026) — manuel, leçon, thème, précisions ; les champs complètent en direct le texte pour l'IA (`textePrompt`) ; parties remplies surlignées, parties à remplir en ocre ; « Copier » (presse-papiers, sinon sélection du texte). Le format à la main et un modèle téléchargeable sont dans un `<details>` ; pour la page du manuel, un exemple illustré (page inventée → réponse de l'IA → chapitre) | `morceauxPrompt` |
| 2. Donner | collage (ou fichier `.json`, `choisirFichierTexte`) lu 250 ms après la frappe : `lireListe` | `lireListe` |
| 3. Ranger | « Mes mots » verrouillé ; puces des autres chapitres du compte ; un nouveau chapitre par son nom ; un administrateur peut viser le cours | `import.mots` avec `chapitres`, `nouveau_chapitre`, `cible` |

`lireListe` est tolérant sur la forme : « ```json » autour, du texte avant et
après (on prend du premier `{`/`[` au dernier `}`/`]`), un tableau seul ou
`{ "mots": [...] }` (ou n'importe quelle propriété qui contient une liste
d'objets), des textes simples au lieu de listes, les noms « humains »
(`kanji`, `kana`, `romaji`, `contexte`, `themes`) comme ceux des exports ;
`exemple` et `exemple_fr` (aussi `traduction_exemple`) portent la phrase
d'exemple facultative (BL-049), que le texte pour l'IA demande.
Et précis sur le fond : élément ignoré (sans français, sans kana ni kanji)
avec son numéro ; avertissement (importé quand même) quand le champ kana
contient autre chose que des kana — l'erreur la plus courante d'une IA
(« Zenigame » au lieu de « ゼニガメ ») ; doublons du fichier retirés ; mots déjà
présents comptés (ils seront seulement rangés). Le thème de l'étape 1 est
donné aux mots qui n'en ont pas.

**La photo d'une page de manuel** (BL-048, 02/12/2026). La variante
« Une page de mon manuel » du texte pour l'IA dit que la photo est jointe et
demande de relever tous les mots de la page, dans l'ordre, traduits en
français, sans deviner l'illisible ; le format demandé est le même. Aucune
IA côté serveur, aucune image envoyée à Nihonjo : l'utilisateur joint la
photo à **son** IA et colle la réponse à l'étape 2. Le manuel et la leçon
remplissent le champ « nouveau chapitre » de l'étape 3 (`nomDuManuel` :
« Genki I — leçon 3 », un numéro seul devient « leçon N ») tant que
l'utilisateur n'y a pas écrit (`dataset.touche`, retiré s'il le vide) ;
revenir à « un sujet » le vide. Les champs de l'autre source sont cachés
(`hidden`), pas reconstruits. Les mots vont dans le compte ; le cours
commun ne les reçoit que si un administrateur le vise à l'étape 3 (les
manuels des autres n'ont pas à y entrer : question de droits).

**Un tableau au lieu du JSON** (BL-031, 02/12/2026). Quand le texte n'est
pas du JSON (`lireListe` échoue sans avoir lu de JSON), `lireListeTableau`
essaie de le lire comme un tableau (`assets/js/tableau_import.js`, sans
bibliothèque : un découpage CSV d'une quarantaine de lignes) :

| source | ce qui est reconnu |
|---|---|
| copié d'un tableur (Excel, LibreOffice, Google Sheets) | tabulations |
| fichier `.csv` / `.tsv` (enregistré en UTF-8 : l'encodage n'est pas deviné) | tabulation, `;`, `,` ou `\|` : le séparateur qui donne le même nombre de colonnes (≥ 2) sur 80 % des lignes ; guillemets doublés, retour à la ligne dans une cellule |
| Anki, « Notes en texte brut » (2.1.55 et après) | lignes `#separator:`, `#html:true` (balises et entités retirées), `#tags column:N` (étiquettes = thèmes, séparées par des espaces, `::` → espace), `#notetype` / `#deck` / `#guid column:` ignorées ; furigana `日本[にほん]語[ご]` → kanji `日本語` et kana `にほんご` |

Le rôle de chaque colonne est deviné : par le nom de la première ligne
(`Français`, `Kanji`, `Lecture`, `Thèmes`…, deux noms reconnus = un
en-tête, qui n'est pas importé), sinon par le contenu (que des kana →
kana ; des idéogrammes dans 30 % des cellules → kanji ; la première colonne
latine → français, une suivante en rōmaji pur → rōmaji, une autre →
contexte). Les colonnes « Exemple » et « Traduction exemple » ne se
reconnaissent que par leur nom (BL-049). L'écran montre les quatre premières lignes sous un menu par
colonne et une case « la première ligne donne les noms des colonnes » :
José corrige, la vérification repart (le bloc n'est reconstruit que si le
tableau change de forme). Dans une cellule, les variantes se séparent par
`/`, `／`, `、` ou `；` ; une cellule de la colonne des kanji sans
idéogramme (un mot en katakana) va dans les kana. Ensuite, même contrôle que
le JSON (`verifierEntrees`), les problèmes numérotés par **ligne** du texte
collé. Essais : `node tests/tableau_import_test.mjs` ; parcours navigateur,
section « Importer ».

Côté serveur, rien ne repose sur le navigateur : cibles vérifiées (les
siennes, ou celles du cours pour un import dans le cours), « Mes mots »
imposé à chaque mot d'un import dans le compte (`lierMesMots`), 5 000 mots au
plus, noms « humains » repris (`Depot::champsImport`).

« Remplacer mes mots » (mode `ecraser`) n'a plus de bouton depuis le 23/10 :
la page d'import ne fait qu'ajouter. Le mode reste dans l'API.

### Rapprocher une progression v1 (`rapprocherProgression`, `echanges.js`)

La v1 prenait le premier mot qui partageait UN sens, UN kanji ou UN kana. On
garde ce critère, mais on choisit le mot qui en partage le plus (3 = sûr).
Les entrées sans correspondant sont comptées « introuvables » dans le message.

### Fusion à l'import de mots (`Depot::importerMots`)

Signature d'un mot = sens français (minuscules, triés) + kana triés + kanji
triés. Un mot importé dont la signature existe déjà **n'est pas recréé** : il
gagne seulement les chapitres et thèmes du fichier. C'est ce qui absorbe les
**copies** que la v1 fabriquait en peuplant un chapitre (« Créer et
peupler » clonait les mots du cours dans le lexique perso).

### Les chapitres « JLPT N5 » et « JLPT N4 » (`outils/jlpt/`, BL-045, 30/11/2026)

Pour qui n'a pas le manuel : le vocabulaire des niveaux N5 et N4, en
français, dans le cours commun. Clés `JLPT_N5`, `JLPT_N4` (affichées
« JLPT N5 » par `libelleChapitre`), catégorie « JLPT ».

| quoi | où |
|---|---|
| listes japonaises (expression, lecture) | `outils/jlpt/source/n5.csv`, `n4.csv` : open-anki-jlpt-decks (Jamie Sinclair, MIT, `source/LICENSE`), d'après les listes de Jonathan Waller (tanos.co.uk, CC BY) ; commit `1ad6673` |
| traduction française | `outils/jlpt/fr_n5_*.txt`, `fr_n4_*.txt` : `rang|sens;sens|codes de thèmes[|kanji;…|kana;…]` (codes : en tête de `generer_jlpt.py`) |
| fichiers d'import et de relecture | `python outils/jlpt/generer_jlpt.py` → `import_jlpt_n5.json`, `import_jlpt_n4.json` (format `nihonjo_mots`), `relecture_jlpt_*.csv` |
| citation de la source (CC BY) | `noteJlpt` (`utils.js`), sous la catégorie, là où l'on choisit les chapitres |
| « Pas de manuel ? Commencez par le JLPT N5 » | accueil (`vues/reviser.js`), seulement si le chapitre `JLPT_N5` existe ; ne coche que lui (`cocherSeulement`) |

Un mot que le cours a déjà (mêmes kana et kanji dans l'amorce) est repris
**tel quel** dans le fichier (relancer `generer_jlpt.py` après toute
correction de l'amorce, comme le 03/12 pour BL-060) : l'import le reconnaît par sa signature et le
range seulement dans le chapitre JLPT (341 mots du N5, 95 du N4). Le sens
anglais du CSV n'est pas repris.

Mise dans le cours (administrateur, une fois les traductions relues) :
Chapitres → créer « JLPT N5 », catégorie « JLPT », case « du cours » ; puis
Importer une liste → le fichier → « Dans le cours » → chapitre « JLPT N5 ».
Pareil pour le N4. Jamais par l'amorce (`CLAUDE.md`, règle 1). Essai :
`tests/api_test.php`, « chapitres JLPT ».

#### Les pages publiques « Vocabulaire JLPT N5 en français » (BL-067, 03/12/2026)

Pour être trouvé sur Google : le N5 en pages HTML statiques, sans script ni
connexion, **fabriquées** par `python outils/jlpt/generer_pages_publiques.py`
(à relancer après toute correction d'une traduction ; ne jamais modifier ses
sorties à la main) :

| sortie | rôle |
|---|---|
| `vocabulaire/index.html` | la liste des parties (lien depuis l'accueil public : `.promesse-lien`, `app.js`, sur le site seulement) |
| `vocabulaire/jlpt-n5-partie-N.html` | 60 mots par page (12 pages), kanji, kana, rōmaji, français ; bouton « Réviser cette liste » → `../#/essai?liste=jlpt-n5-N` |
| `assets/js/donnees/listes_publiques.js` | les mêmes listes pour l'essai sans compte (`vues/essai.js`, chargé à la demande) : l'essai ne dépend pas de l'import du chapitre JLPT dans la base (BL-064) |
| `sitemap.xml` | l'accueil et ces pages ; `robots.txt` (écrit à la main) le cite |

⚠️ Le script lit **seulement** `source/n5.csv` et `fr_n5_*.txt`, jamais
l'amorce ni `import_jlpt_n5.json` (qui reprend tels quels les mots du cours) :
le vocabulaire du manuel de José n'est pas publié tant que ses droits ne sont
pas tranchés (BL-023). Le N4 n'a pas de pages (ajouter un niveau = généraliser
`NIVEAU` du script). La citation de la source (CC BY) est en pied de chaque page.

### « Remplacer mes mots » (mode `ecraser`)

Supprime les mots **du compte connecté** (avec leur progression) et les
rattachements des mots du cours aux chapitres **du compte**, puis importe.
Les chapitres eux-mêmes restent (vides s'il le faut). Les mots des autres
comptes et le cours ne sont pas touchés ; `ecraser` est refusé avec
`cible: cours`.

## 3. La reprise de la v1 restée dans le navigateur

Elle va **au compte connecté** : José la fait connecté à son compte, sur
chaque navigateur où il utilisait la v1.

La v1 gardait dans **chaque navigateur** :

| où | quoi |
|---|---|
| IndexedDB `NihonjoDB` (Dexie), table `motsPerso` | mots ajoutés + copies de mots du cours ; clé `id` auto |
| IndexedDB `NihonjoDB`, table `progression` | `{ fr, statut }`, **indexée par le texte français** (`fr[0]` du mot) |
| localStorage `nihonjo_custom_chapters` | chapitres créés, même vides |
| localStorage `nihonjo_chap_categories` | `{ chapitre: catégorie }` |

`migration_navigateur.js` :

1. `detecterAnciennesDonnees` ouvre `NihonjoDB` **sans version** (lit la
   version existante, quelle qu'elle soit — Dexie multiplie la sienne par 10).
   ⚠️ `indexedDB.open` CRÉE une base absente : `ouvrirBaseV1` annule la
   création (`oldVersion === 0` → `transaction.abort()`), sinon chaque
   visite laisserait une `NihonjoDB` vide.
2. `migrer` : `import.mots` (mode « ajouter », avec les catégories) →
   `chapitre.creer` pour les chapitres restés vides → `recharger` →
   `progressionVersMots` (mots dont `fr[0]` est la clé, sinon ceux qui l'ont
   parmi leurs sens — la v1 partageait l'état entre homonymes) →
   `progression.fusionner`.
3. Bilan écrit dans la préférence du compte `migration_v1` (dans la base) ; le bandeau de « Réviser »
   disparaît. **Rien n'est effacé** dans le navigateur : la reprise peut être
   rejouée sans dégât (fusion + jamais de recul).

⚠️ Ces données n'existent que **dans le navigateur et à l'adresse** où la v1
a servi (même origine : `http://localhost:8080` en local, l'URL OVH en
ligne). Ouvrir la v2 sur un autre navigateur ne les voit pas — c'est normal.
José doit ouvrir l'accueil sur chaque appareil où il utilisait la v1 : le
bandeau « Importer dans la base » n'apparaît que là.

Éprouvé le 22/10/2026 avec une `NihonjoDB` fabriquée à la main de même
structure (`tests/parcours_navigateur.py`, section « Reprise de la v1 ») ;
pas encore avec les vraies données de José (`carnet_agent/en_suspens.md`).

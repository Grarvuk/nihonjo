# Changements — décembre 2026

Journal orienté « pourquoi ». Le comment est dans `doc_pour_agents/`.
Novembre : `CHANGEMENTS_2026-11.md`.

## 1. Les kanjis passent « à rafraîchir », comme les mots (02/12)

BL-058 : un kanji acquis dans le jeu des kanjis le restait pour toujours,
alors qu'un mot acquis revient « à rafraîchir » à sa date de retour. José
pouvait oublier un kanji sans que l'application le lui repropose.

Les kanjis suivent maintenant la même règle que les mots : un kanji acquis
revient 7 jours plus tard, puis 15, 30, 60 et 120 jours s'il est chaque fois
retrouvé (son sens ou une de ses lectures) ; raté, il retombe « à revoir ».
Il a sa couleur dans la grille de la page « Kanji » et sa ligne dans la
légende, passe juste après les « à revoir » dans le jeu, et compte comme su
dans les anneaux de l'accueil. Les kanjis déjà acquis reviennent 7 jours
après leur dernière révision. Schéma v12. Le détail :
`doc_pour_agents/exercices.md`, « Les kanjis : la page et le jeu ».

## 2. Importer depuis un tableur ou depuis Anki (02/12)

BL-031 : la page « Importer des mots » ne lisait que du JSON. Qui avait déjà
ses fiches dans un tableur ou dans Anki devait tout retaper, ou passer par
une IA pour convertir — le premier frein pour venir avec son vocabulaire.

L'étape 2 accepte maintenant aussi un tableau : des colonnes copiées
d'Excel, LibreOffice ou Google Sheets, un fichier `.csv` ou `.tsv`, ou un
paquet Anki exporté en « Notes en texte brut » (étiquettes reprises comme
thèmes, furigana `日本[にほん]語` compris). Nihonjo devine ce que contient
chaque colonne et le montre : un menu au-dessus de chacune permet de
corriger, et une case dit si la première ligne porte les noms des colonnes.
Le reste ne change pas : même vérification, mêmes chapitres. Le détail :
`doc_pour_agents/donnees_et_migration.md`, section 2 bis.

## 3. Importer une page de n'importe quel manuel, en photo (02/12)

BL-048 : le texte à donner à une IA ne savait demander qu'une liste sur un
sujet. Qui suit un autre manuel que celui de José (Genki, Minna no Nihongo,
Marugoto, Assimil…) devait recopier sa page à la main.

L'étape 1 de « Importer des mots » propose maintenant deux choix : « Une
liste sur un sujet » (comme avant) ou « Une page de mon manuel ». Le second
demande le nom du manuel et le numéro de la leçon ; le texte pour l'IA dit
de lire la photo jointe, de relever tous les mots dans l'ordre, de traduire
en français et de laisser de côté ce qui est illisible. Le manuel et la
leçon nomment le nouveau chapitre (« Genki I — leçon 3 ») tant qu'on n'y a
pas écrit soi-même. Un exemple illustré montre le chemin : la page, la
réponse de l'IA, le chapitre.

Aucune IA côté serveur et aucune photo envoyée à Nihonjo : l'utilisateur
joint la photo à son IA et colle la réponse, comme pour un sujet. Rien
n’entre dans le cours commun : les mots d’un manuel vont dans le compte
de qui les importe. Le détail : `doc_pour_agents/donnees_et_migration.md`,
section 2 bis.

## 4. Une phrase d'exemple par mot, après la réponse (02/12)

BL-049 : un mot n'était jamais montré dans une phrase. On le retient mieux
en le voyant employé, et l'oreille s'habitue à la phrase entière.

Chaque mot peut maintenant porter une phrase d'exemple en japonais et sa
traduction, toutes deux facultatives. Après la réponse, quel que soit
l'exercice, la phrase s'affiche sous la correction, avec un bouton pour
l'écouter (voix japonaise du système) — jamais avant, puisqu'elle contient
le mot. On la saisit dans la fiche du mot (Lexique, crayon), elle voyage
avec l'export et la sauvegarde, et le texte pour l'IA de la page d'import
la demande désormais. Les mots existants n'en ont pas : rien ne change pour
eux. Schéma v13. Le détail : `doc_pour_agents/exercices.md` (la voix) et
`doc_pour_agents/schema_bdd.md`.

## 5. Un « défi du jour » pour les serveurs Discord (03/12)

BL-050 : les apprenants francophones se retrouvent sur Discord. Nihonjo
peut maintenant y poster chaque jour cinq mots du cours à traduire, la
réponse cachée sous spoiler, avec un lien vers l'application (où l'on
essaie sans compte). Le message part par webhook, une adresse que chaque
serveur crée et nous confie : pas de bot, rien qui tourne en permanence ;
la tâche planifiée d'OVH lance `api/defi_discord.php` une fois par jour.
Les mots viennent du chapitre JLPT N5 quand il sera en ligne, sinon de
tout le cours, jamais des mots d'un compte ; le même jour, tous les
serveurs ont les mêmes. Les adresses des webhooks sont secrètes et ne
vivent que dans `api/config.local.php` du serveur. Rien ne part tant
qu'aucune n'est réglée. Le détail : `doc_pour_agents/defi_discord.md`.

## 6. Une compétence pour vérifier avant de rendre la main (03/12)

BL-052 : quels essais lancer selon ce qui a changé était éparpillé entre
`contexte.md`, le carnet et ses réflexes. La compétence
`.claude/skills/verifier-nihonjo/SKILL.md` le rassemble : les essais par
dossier touché (API, JS, écran, `.bat`), le parcours navigateur toujours
sur une base jetable, les échecs au hasard connus à relancer avant de
chercher, la doc et le backlog à tenir, et une dernière ligne « Pas
vérifié » dans chaque réponse. `CLAUDE.md` y renvoie (« termine une
tâche »).

## 7. Une compétence pour corriger un défaut (03/12)

BL-055 : les défauts de Nihonjo sont silencieux et reviennent à côté de
leur correction (réflexe n° 2 du carnet), et aucune procédure ne disait
comment les corriger. La compétence
`.claude/skills/corriger-un-defaut-nihonjo/SKILL.md` fixe l'ordre :
reproduire sur une base jetable en mode dev, remonter du symptôme à la
cause avec les douze règles de `CLAUDE.md`, écrire un essai vu en échec
avant la correction (à deux comptes si une requête est en jeu), chercher
le défaut voisin, puis fermer le ticket. `CLAUDE.md` y renvoie (« corrige
un défaut »).

## 8. Le jeu des kana à l'envers, et les katakana étendus (03/12)

BL-056 : le jeu des kana ne proposait que de lire ou d'écrire un caractère ;
il manquait le plus facile, reconnaître le caractère d'un son, utile pour
débuter. Et les katakana étendus (ファ, ティ, ヴ…), indispensables dès les
mots empruntés (ファイル, パーティー), n'étaient nulle part.

Le jeu a un troisième sens, « Choisir » : la lecture s'affiche, on touche le
bon caractère parmi quatre tuiles. Les katakana étendus ont leur tableau sur
la page « Kana » (en katakana et « Les deux ») et leurs lignes dans le jeu ;
le clavier de kana a gagné les petites voyelles et ヴ pour les écrire. Au
passage, quand le jeu montre une lecture, un caractère qui se lit pareil
(ぢ pour « ji », ヲ pour « wo ») est accepté et n'est jamais proposé comme
leurre. Le détail : `doc_pour_agents/exercices.md`, « Le jeu des kana ».

## 9. Un parcours navigateur qui n'échoue plus au hasard (03/12)

BL-057 : le parcours navigateur échouait parfois à « choix de lecture » ou
à « Français → japonais », sans rien de cassé. Deux causes. Le test
retrouvait le mot posé par son texte, alors que des mots partagent un sens
ou un kanji : la feuille d'exercice porte désormais l'id du mot
(`data-mot-id`), et le test le lit. Et il relisait la progression aussitôt
la correction affichée, alors que l'exercice l'enregistre juste après : il
attend maintenant que le serveur ait écrit. Cinq passages de suite, aucun
échec.

## 10. Plus de chapitres jumeaux à la casse près (03/12, BL-059)

Un compte pouvait avoir « Animaux » et « animaux », et un import visant
« animaux » ne remplissait pas « Animaux ». `Depot::cleParNom` compare
maintenant les noms sans la casse, en PHP (`mb_strtolower` : « Été » et
« été » sont le même chapitre ; `LOWER` de SQLite ne connaît que l'ASCII).
Création et renommage refusent le jumeau (409), l'import et la copie depuis
la bibliothèque visent le chapitre existant. Changer la seule casse de son
propre chapitre reste permis. Les doublons déjà créés ne sont pas fusionnés :
le nom exact l'emporte.

## 11. Les doublons du cours, fusionnés ou précisés (03/12, BL-060)

Hérités de la v1, six mots du cours existaient deux fois (« viande »,
« boire », « rhume », « droite », « gauche », « souvenir (cadeau) ») : deux
progressions pour un même mot. Et des questions « Français → japonais »
attendaient plusieurs réponses : « ce » valait この, その ou あの, « voir »
みます ou みえます, « aller » 行きます ou le kanji 行.

La migration 14 fusionne chaque doublon (le mot gardé prend les deux
chapitres et, pour chaque compte, la progression la plus avancée) et précise
77 sens posés en question : « ce (près de moi) », « se lever (du lit) » /
« se lever (debout) », « aller (kanji) » pour le mot du chapitre des kanjis
qui doublait celui du manuel ; ou met en tête un sens plus net (上 : « dessus,
haut »). En « Japonais → français », répondre « ce » reste juste : la
précision entre parenthèses n'est pas exigée. La même correction s'applique à
l'amorce, et les fichiers JLPT sont régénérés pour reconnaître les mots
corrigés. Restent des mots qui partagent un sens SECONDAIRE (« dessin » parmi
les sens de 図) : la question, elle, n'attend plus qu'une réponse.

## 12. Les thèmes du cours, sans doublon (03/12, BL-061)

Le filtre « Thème » de la révision proposait deux entrées pour la même
chose (« nombre » et « nombres », « saison » et « saisons », sans compter
« chiffre ») et une trentaine de thèmes d'un à trois mots (« fruit »,
« banque », « politesse »…), hérités de la v1.

La migration 15 range ces thèmes dans un thème voisin, pour les mots du
cours seulement : « nombres » et « chiffre » deviennent « nombre »,
« saisons » devient « saison », « fruit » et « condiment » « nourriture »,
« mobilier » « maison »… Le cours passe de 91 à 60 thèmes, chacun d'au moins
quatre mots. Les thèmes des mots que chacun a ajoutés ne changent pas.
L'amorce et les fichiers JLPT portent la même correction.

## 13. Quelle page de doc lire, dit par CLAUDE.md (03/12, BL-066)

`CLAUDE.md` ne nommait `doc_pour_agents/` que par une phrase : les pages
qu'aucun skill n'aiguille (déploiement, sauvegarde, sécurité, décisions)
n'étaient lues que si l'agent pensait à ouvrir l'index. Une table « fichier
→ à lire quand » les nomme toutes, avec `CHARTE_GRAPHIQUE.md`, et
`scripts/check-docs.sh` échoue si une page y manque. Pour garder `CLAUDE.md`
court, l'organisation du backlog est passée dans `contexte.md`.

## 14. Des pages publiques « Vocabulaire JLPT N5 en français » (03/12, BL-067)

Personne ne répond en français à la recherche « vocabulaire JLPT N5 » : ce
sont des paquets Quizlet ou Brainscape d'élèves qui sortent. Et Nihonjo
n'avait aucune page que Google puisse trouver, à part l'accueil.

Douze pages statiques, `vocabulaire/jlpt-n5-partie-1.html` à `-12`, donnent
chacune 60 mots du N5 (kanji, kana, rōmaji, français), avec un bouton
« Réviser cette liste » qui lance l'essai sans compte sur ces mots-là ; une
page `vocabulaire/` les liste, l'accueil public y renvoie (« Pas de
manuel ? »), et `sitemap.xml` et `robots.txt` les signalent aux moteurs de
recherche. Tout est fabriqué par `outils/jlpt/generer_pages_publiques.py`, à
partir de la liste JLPT et de sa traduction seulement : rien du manuel de
José n'est publié (BL-023). Les traductions n'étant pas encore relues
(BL-064), relancer le script après les corrections. Le détail :
`doc_pour_agents/donnees_et_migration.md`, « Les pages publiques ».

## 15. Au plus 10 mots nouveaux par jour (03/12, BL-070)

Rien ne limitait les mots nouveaux d'une journée : en découvrir trente un
soir, c'était trente mots à revoir le lendemain, puis à rafraîchir ensemble
une semaine plus tard. Une pile qui déborde est ce qui fait abandonner
(le reproche fait à Anki).

Le tirage ne prend plus de mot nouveau une fois le plafond du jour atteint
(10 par défaut ; « changer » sous l'objectif de l'accueil, de 0 à 500). Les
mots dus passent toujours devant ; plafond atteint, la session se complète
de mots déjà vus et l'accueil dit « 10 nouveaux mots aujourd'hui — c'est
assez, révisez ceux d'hier ». Le compte se fait au serveur, comme la série
du jour : il vaut sur tous les appareils. Schéma v16. Le détail :
`doc_pour_agents/exercices.md`, « Plafond de mots nouveaux par jour ».

## 16. L'interro du chapitre, notée sur 20 (03/12, BL-071)

Pour préparer l'interro du lendemain, il manquait un mode « examen » : ni
Duolingo ni Anki n'en ont. Sur l'écran Réviser, sous la sélection, « Interro
du chapitre » : on choisit un des chapitres cochés et « Faire l'interro ».
Tous ses mots défilent une fois, du français vers le japonais, sans aide ni
correction avant la fin. Puis une note sur 20, les mots ratés et « Réviser
les ratés ». La dernière note de chaque chapitre est gardée au serveur et
s'affiche sur sa carte ; dans « Mes groupes », le responsable voit les notes
de ses élèves et leur moyenne, sans nom. Schéma v17. Le détail :
`doc_pour_agents/exercices.md`, « L'interro du chapitre ».

## 17. « Mon année » : le bilan à partager et le calendrier d'activité (03/12, BL-072)

Rien ne montrait le travail dans la durée, ni rien à montrer autour de soi.
Dans le menu du compte, « Mon année » : les jours d'étude de l'année en
calendrier (une case par jour, plus foncée quand on a beaucoup répondu), le
nombre de jours d'étude, de mots acquis et de réponses, la plus longue suite
de jours, le chapitre le plus travaillé et le kanji le plus raté. Une carte
à partager reprend ces chiffres en image (sans nom ni adresse) : « Partager
la carte » sur le téléphone, « Télécharger l'image » partout ; elle n'est
gardée nulle part. En janvier, le bilan est celui de l'année qui vient de
finir. « Mon compte » garde le calendrier des douze derniers mois. Tout est
calculé au serveur à partir de ce qui était déjà compté : pas de changement
de schéma. Le détail : `doc_pour_agents/exercices.md`, « Mon année ».

## 18. Une page « Pour les professeurs » et sa fiche A4 (03/12, BL-074)

Le mode groupe (§ 19 de novembre) n'était expliqué nulle part au public.
Une page publique, `professeurs/`, s'adresse à qui enseigne le japonais
(association, cours du soir, lycée) : créer un groupe, partager ses
chapitres, suivre la classe, en trois captures de l'écran « Mes groupes ».
Elle propose une fiche A4 en PDF à imprimer ou à projeter. L'écran de
connexion du site y mène (« Vous enseignez le japonais ? ») et le plan du
site (`sitemap.xml`) la liste. Captures et fiche se refont par
`outils/captures_professeurs.py`, sur une base d'essai : un professeur et
quatre élèves fictifs. L'envoi aux associations reste à José (BL-075).

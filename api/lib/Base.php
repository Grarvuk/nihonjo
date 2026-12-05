<?php
declare(strict_types=1);

/**
 * Connexion SQLite et schéma de la base Nihonjo.
 *
 * Le schéma évolue par MIGRATIONS NUMÉROTÉES (`Base::MIGRATIONS`), suivies par
 * `PRAGMA user_version`. Une base existante n'est jamais recréée : on lui
 * applique seulement les migrations qui lui manquent. Ajouter une migration =
 * ajouter une entrée à la fin du tableau, ne JAMAIS modifier une entrée déjà
 * livrée (la base de production l'a déjà jouée et ne la rejouera pas).
 */
final class Base
{
    /**
     * BL-060 (03/12/2026) : dédoublonner les mots du COURS (proprietaire_id
     * IS NULL), hérités de la v1. Joué par la migration 14 sur une base
     * existante, et par Amorcage::remplir sur une base neuve (l'amorce passe
     * APRÈS les migrations). Tout est en SQL simple, sans fonctions JSON
     * (version de SQLite d'OVH inconnue).
     *
     * 1. Mots strictement identiques (mêmes sens, kana, kanji) : on garde le
     *    plus ancien (plus petit id). Il prend les chapitres et les thèmes
     *    de l'autre, son contexte et son exemple s'il n'en a pas ; pour
     *    chaque compte, la progression la plus avancée des deux (statut :
     *    acquis > en cours > à revoir > non acquis, puis le plus de
     *    réussites) ; puis l'autre est supprimé.
     * 2. Sens principaux en double avec des réponses japonaises différentes
     *    (« ce » : この, その, あの) : le sens posé en question est précisé
     *    entre parenthèses — comparerFrancais (utils.js) ignore la précision
     *    en Japonais → français —, ou un sens plus distinctif passe en tête
     *    (上 : « dessus, haut »). Un mot du chapitre des kanjis qui doublait
     *    un mot du manuel devient « … (kanji) ». Chaque ligne ne vise que le
     *    mot dans son état d'origine (sens ET kana) : un mot déjà corrigé à
     *    la main n'est pas touché.
     */
    public const NETTOYAGE_COURS = <<<'SQL'
            CREATE TEMP TABLE bl060_doublon (ancien INTEGER PRIMARY KEY, garde INTEGER NOT NULL);
            INSERT INTO bl060_doublon (ancien, garde)
                SELECT m.id, (SELECT MIN(g.id) FROM mot g
                               WHERE g.proprietaire_id IS NULL AND g.fr = m.fr
                                 AND g.jp_kana = m.jp_kana AND g.jp_kanji = m.jp_kanji)
                  FROM mot m
                 WHERE m.proprietaire_id IS NULL
                   AND EXISTS (SELECT 1 FROM mot g
                                WHERE g.proprietaire_id IS NULL AND g.id < m.id AND g.fr = m.fr
                                  AND g.jp_kana = m.jp_kana AND g.jp_kanji = m.jp_kanji);
            INSERT OR IGNORE INTO mot_chapitre (mot_id, chapitre_id)
                SELECT d.garde, mc.chapitre_id FROM mot_chapitre mc JOIN bl060_doublon d ON d.ancien = mc.mot_id;
            INSERT OR IGNORE INTO mot_thematique (mot_id, thematique)
                SELECT d.garde, mt.thematique FROM mot_thematique mt JOIN bl060_doublon d ON d.ancien = mt.mot_id;
            UPDATE mot SET contexte = (SELECT a.contexte FROM bl060_doublon d JOIN mot a ON a.id = d.ancien
                                        WHERE d.garde = mot.id AND a.contexte <> '' ORDER BY a.id LIMIT 1)
             WHERE contexte = '' AND id IN (SELECT d.garde FROM bl060_doublon d JOIN mot a ON a.id = d.ancien WHERE a.contexte <> '');
            UPDATE mot SET exemple = (SELECT a.exemple FROM bl060_doublon d JOIN mot a ON a.id = d.ancien
                                       WHERE d.garde = mot.id AND a.exemple <> '' ORDER BY a.id LIMIT 1),
                           exemple_fr = (SELECT a.exemple_fr FROM bl060_doublon d JOIN mot a ON a.id = d.ancien
                                          WHERE d.garde = mot.id AND a.exemple <> '' ORDER BY a.id LIMIT 1)
             WHERE exemple = '' AND id IN (SELECT d.garde FROM bl060_doublon d JOIN mot a ON a.id = d.ancien WHERE a.exemple <> '');
            DELETE FROM progression
             WHERE EXISTS (SELECT 1 FROM bl060_doublon d
                             JOIN progression a ON a.mot_id = d.ancien AND a.utilisateur_id = progression.utilisateur_id
                            WHERE d.garde = progression.mot_id
                              AND (CASE a.statut WHEN 'acquis' THEN 3 WHEN 'en cours' THEN 2 WHEN 'a revoir' THEN 1 ELSE 0 END * 1000000 + a.nb_reussites)
                                > (CASE progression.statut WHEN 'acquis' THEN 3 WHEN 'en cours' THEN 2 WHEN 'a revoir' THEN 1 ELSE 0 END * 1000000 + progression.nb_reussites));
            UPDATE OR IGNORE progression SET mot_id = (SELECT d.garde FROM bl060_doublon d WHERE d.ancien = progression.mot_id)
             WHERE mot_id IN (SELECT ancien FROM bl060_doublon);
            DELETE FROM progression WHERE mot_id IN (SELECT ancien FROM bl060_doublon);
            DELETE FROM mot_chapitre WHERE mot_id IN (SELECT ancien FROM bl060_doublon);
            DELETE FROM mot_thematique WHERE mot_id IN (SELECT ancien FROM bl060_doublon);
            DELETE FROM mot WHERE id IN (SELECT ancien FROM bl060_doublon);
            DROP TABLE bl060_doublon;
            UPDATE mot SET fr = '["ce (près de moi)","cette"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ce","cette"]' AND jp_kana = '["この"]';
            UPDATE mot SET fr = '["ce (près de toi)","cette"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ce","cette"]' AND jp_kana = '["その"]';
            UPDATE mot SET fr = '["ce (là-bas)","cette"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ce","cette"]' AND jp_kana = '["あの"]';
            UPDATE mot SET fr = '["je vous en prie (allez-y)","voici"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["je vous en prie","voici"]' AND jp_kana = '["どうぞ"]';
            UPDATE mot SET fr = '["euh... (surprise)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["euh..."]' AND jp_kana = '["えっ"]';
            UPDATE mot SET fr = '["nuit","soir"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["soir","nuit"]' AND jp_kana = '["よる"]';
            UPDATE mot SET fr = '["maison (chez soi)","foyer"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["maison","foyer"]' AND jp_kana = '["うち"]';
            UPDATE mot SET fr = '["se lever (du lit)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["se lever"]' AND jp_kana = '["おきます"]';
            UPDATE mot SET fr = '["animé (plein de vie)","vivant"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["animé","vivant"]' AND jp_kana = '["にぎやか（な）"]';
            UPDATE mot SET fr = '["fabriquer","faire"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["faire","fabriquer"]' AND jp_kana = '["つくります","つくる"]';
            UPDATE mot SET fr = '["balade en voiture","conduire"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["conduire","balade en voiture"]' AND jp_kana = '["ドライブ"]';
            UPDATE mot SET fr = '["à côté (voisin)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["à côté"]' AND jp_kana = '["となり"]';
            UPDATE mot SET fr = '["sucre (en poudre)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["sucre"]' AND jp_kana = '["さとう"]';
            UPDATE mot SET fr = '["beaucoup (en quantité)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["beaucoup"]' AND jp_kana = '["たくさん"]';
            UPDATE mot SET fr = '["femme (sa propre épouse)","épouse"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["femme","épouse"]' AND jp_kana = '["つま"]';
            UPDATE mot SET fr = '["mari (de quelqu''un)","mon époux"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["mari","mon époux"]' AND jp_kana = '["しゅじん","ごしゅじん","（ご）しゅじん"]';
            UPDATE mot SET fr = '["cool","beau"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["beau","cool"]' AND jp_kana = '["かっこいい"]';
            UPDATE mot SET fr = '["carte (de visite, bancaire)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["carte"]' AND jp_kana = '["カード"]';
            UPDATE mot SET fr = '["cuisine ~ (d''un pays)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["cuisine ~"]' AND jp_kana = '["~りょうり"]';
            UPDATE mot SET fr = '["de quelle manière","comment"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["comment","de quelle manière"]' AND jp_kana = '["どうやって"]';
            UPDATE mot SET fr = '["pouvoir voir","voir"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["voir","pouvoir voir"]' AND jp_kana = '["みえます"]';
            UPDATE mot SET fr = '["un peu (familier)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["un peu"]' AND jp_kana = '["ちょっと"]';
            UPDATE mot SET fr = '["se lever (debout)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["se lever"]' AND jp_kana = '["たちます"]';
            UPDATE mot SET fr = '["euh (approbation)","bien"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["euh","bien"]' AND jp_kana = '["ええ"]';
            UPDATE mot SET fr = '["sortir (de chez soi)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["sortir"]' AND jp_kana = '["でかけます"]';
            UPDATE mot SET fr = '["2 (jour du mois)","Deuxième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["2","Deuxième jour du mois"]' AND jp_kana = '["ふつか"]';
            UPDATE mot SET fr = '["3 (jour du mois)","Troisième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["3","Troisième jour du mois"]' AND jp_kana = '["みっか"]';
            UPDATE mot SET fr = '["4 (jour du mois)","Quatrième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["4","Quatrième jour du mois"]' AND jp_kana = '["よっか"]';
            UPDATE mot SET fr = '["5 (jour du mois)","Cinquième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["5","Cinquième jour du mois"]' AND jp_kana = '["いつか"]';
            UPDATE mot SET fr = '["6 (jour du mois)","Sixième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["6","Sixième jour du mois"]' AND jp_kana = '["むいか"]';
            UPDATE mot SET fr = '["7 (jour du mois)","Septième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["7","Septième jour du mois"]' AND jp_kana = '["ななか"]';
            UPDATE mot SET fr = '["8 (jour du mois)","Huitième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["8","Huitième jour du mois"]' AND jp_kana = '["ようか"]';
            UPDATE mot SET fr = '["9 (jour du mois)","Neuvième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["9","Neuvième jour du mois"]' AND jp_kana = '["ここのか"]';
            UPDATE mot SET fr = '["10 (jour du mois)","Dixième jour du mois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["10","Dixième jour du mois"]' AND jp_kana = '["とおか"]';
            UPDATE mot SET fr = '["matin (avant midi)","AM"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["Matin","AM"]' AND jp_kana = '["ごぜん"]';
            UPDATE mot SET fr = '["mois (kanji)","lune"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["mois","lune"]' AND jp_kana = '["つき","げつ"]';
            UPDATE mot SET fr = '["arbre","bois"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["bois","arbre"]' AND jp_kana = '["き","もく"]';
            UPDATE mot SET fr = '["dessus","haut"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["haut"]' AND jp_kana = '["うえ","じょう"]';
            UPDATE mot SET fr = '["dessous","bas"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["bas"]' AND jp_kana = '["した","か"]';
            UPDATE mot SET fr = '["enfant (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["enfant"]' AND jp_kana = '["こ","し"]';
            UPDATE mot SET fr = '["femme (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["femme"]' AND jp_kana = '["おんな","じょ"]';
            UPDATE mot SET fr = '["naissance","vie"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["vie","naissance"]' AND jp_kana = '["いきる","せい"]';
            UPDATE mot SET fr = '["école (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["école"]' AND jp_kana = '["こう"]';
            UPDATE mot SET fr = '["sortir (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["sortir"]' AND jp_kana = '["でる","しゅつ"]';
            UPDATE mot SET fr = '["entrer (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["entrer"]' AND jp_kana = '["はいる","にゅう"]';
            UPDATE mot SET fr = '["se reposer (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["se reposer"]' AND jp_kana = '["やすむ","きゅう"]';
            UPDATE mot SET fr = '["voir (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["voir"]' AND jp_kana = '["みる","けん"]';
            UPDATE mot SET fr = '["tôt (kanji)","rapide"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["tôt","rapide"]' AND jp_kana = '["はやい","そう"]';
            UPDATE mot SET fr = '["paradis","ciel"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ciel","paradis"]' AND jp_kana = '["あま","てん"]';
            UPDATE mot SET fr = '["blanc (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["blanc"]' AND jp_kana = '["しろ","はく"]';
            UPDATE mot SET fr = '["dessin (kanji)","trait"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["dessin","trait"]' AND jp_kana = '["えがく","が"]';
            UPDATE mot SET fr = '["fois (kanji)","tourner"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["fois","tourner"]' AND jp_kana = '["まわる","かい"]';
            UPDATE mot SET fr = '["activité","vie"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["vie","activité"]' AND jp_kana = '["いきる","かつ"]';
            UPDATE mot SET fr = '["rentrer (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["rentrer"]' AND jp_kana = '["かえる","き"]';
            UPDATE mot SET fr = '["enseigner (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["enseigner"]' AND jp_kana = '["おしえる","きょう"]';
            UPDATE mot SET fr = '["dire (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["dire"]' AND jp_kana = '["いう","げん"]';
            UPDATE mot SET fr = '["midi (heure)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["midi"]' AND jp_kana = '["ご"]';
            UPDATE mot SET fr = '["langue (kanji)","parler"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["langue","parler"]' AND jp_kana = '["かたる","ご"]';
            UPDATE mot SET fr = '["aller (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["aller"]' AND jp_kana = '["いく","こう"]';
            UPDATE mot SET fr = '["noir (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["noir"]' AND jp_kana = '["くろ","こく"]';
            UPDATE mot SET fr = '["marché","ville"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ville","marché"]' AND jp_kana = '["いち","し"]';
            UPDATE mot SET fr = '["temps (kanji)","heure"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["temps","heure"]' AND jp_kana = '["とき","じ"]';
            UPDATE mot SET fr = '["écrire (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["écrire"]' AND jp_kana = '["かく","しょ"]';
            UPDATE mot SET fr = '["manger (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["manger"]' AND jp_kana = '["たべる","しょく"]';
            UPDATE mot SET fr = '["couper (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["couper"]' AND jp_kana = '["きる","せつ"]';
            UPDATE mot SET fr = '["courir (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["courir"]' AND jp_kana = '["はしる","そう"]';
            UPDATE mot SET fr = '["sol","terre"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["terre","sol"]' AND jp_kana = '["ち"]';
            UPDATE mot SET fr = '["lire (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["lire"]' AND jp_kana = '["よむ","どく"]';
            UPDATE mot SET fr = '["acheter (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["acheter"]' AND jp_kana = '["かう","ばい"]';
            UPDATE mot SET fr = '["numéro (kanji)","tour"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["numéro","tour"]' AND jp_kana = '["ばん"]';
            UPDATE mot SET fr = '["minute (kanji)","diviser"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["minute","diviser"]' AND jp_kana = '["わかる","ぶん"]';
            UPDATE mot SET fr = '["entendre (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["entendre"]' AND jp_kana = '["きく","ぶん"]';
            UPDATE mot SET fr = '["ami (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["ami"]' AND jp_kana = '["とも","ゆう"]';
            UPDATE mot SET fr = '["jour de la semaine (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["jour de la semaine"]' AND jp_kana = '["よう"]';
            UPDATE mot SET fr = '["venir (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["venir"]' AND jp_kana = '["くる","らい"]';
            UPDATE mot SET fr = '["hameau","village"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["village"]' AND jp_kana = '["さと","り"]';
            UPDATE mot SET fr = '["parler (kanji)"]', modifie_le = datetime('now') WHERE proprietaire_id IS NULL AND fr = '["parler"]' AND jp_kana = '["はなす","わ"]';
            SQL;

    /**
     * BL-061 (03/12/2026) : fusionner les thèmes du COURS (proprietaire_id
     * IS NULL) qui disent la même chose (« nombres » et « chiffre » →
     * « nombre », « saisons » → « saison ») et ceux qui n'avaient qu'un à
     * trois mots, dans un thème voisin (« fruit » → « nourriture »). Les
     * thèmes des mots d'un compte ne sont pas touchés : ce sont les siens.
     * Joué par la migration 15 sur une base existante, et par
     * Amorcage::remplir sur une base neuve (l'amorce a été corrigée aussi, le
     * 03/12/2026, avec la même table ; une amorce régénérée depuis la v1
     * donnerait donc encore des thèmes fusionnés).
     * Un mot qui a déjà le thème d'arrivée perd seulement l'ancien
     * (INSERT OR IGNORE puis DELETE). SQL simple : version de SQLite d'OVH
     * inconnue.
     */
    public const FUSION_THEMES = <<<'SQL'
            CREATE TEMP TABLE bl061_theme (ancien TEXT PRIMARY KEY, nouveau TEXT NOT NULL);
            INSERT INTO bl061_theme (ancien, nouveau) VALUES
                ('nombres', 'nombre'), ('chiffre', 'nombre'), ('saisons', 'saison'),
                ('accessoire', 'objet'), ('administratif', 'social'), ('appareil', 'objet'),
                ('banque', 'argent'), ('caractéristique', 'adjectif'), ('condiment', 'nourriture'),
                ('conjonction', 'liaison'), ('cuisine', 'maison'), ('eau', 'nature'),
                ('fruit', 'nourriture'), ('genre', 'divertissement'), ('histoire', 'culture'),
                ('interjection', 'expression'), ('mobilier', 'maison'), ('mouvement', 'action'),
                ('métal', 'argent'), ('particule', 'grammaire'), ('politesse', 'expression'),
                ('politique', 'social'), ('pronom', 'grammaire'), ('taille', 'adjectif'),
                ('technologie', 'science'), ('vacances', 'loisir'), ('vie', 'humain'),
                ('ville', 'lieu'), ('écriture', 'études'), ('élément', 'nature'),
                ('émotion', 'sentiment');
            INSERT OR IGNORE INTO mot_thematique (mot_id, thematique)
                SELECT mt.mot_id, f.nouveau
                  FROM mot_thematique mt
                  JOIN bl061_theme f ON f.ancien = mt.thematique
                  JOIN mot m ON m.id = mt.mot_id
                 WHERE m.proprietaire_id IS NULL;
            DELETE FROM mot_thematique
             WHERE thematique IN (SELECT ancien FROM bl061_theme)
               AND mot_id IN (SELECT id FROM mot WHERE proprietaire_id IS NULL);
            DROP TABLE bl061_theme;
            SQL;

    /** @var array<int, string> version => SQL. La clé est la version ATTEINTE après la migration. */
    private const MIGRATIONS = [
        1 => <<<'SQL'
            CREATE TABLE categorie (
                id     INTEGER PRIMARY KEY,
                nom    TEXT    NOT NULL UNIQUE,
                ordre  INTEGER NOT NULL DEFAULT 0
            );

            -- L'identifiant d'un chapitre est son nom technique historique
            -- (« vocabulaire_p_45 », « personnel ») : c'est lui que portent les
            -- exports JSON de la v1 et les cases cochées gardées dans le
            -- localStorage. Le renommer change donc la clé primaire, d'où le
            -- ON UPDATE CASCADE de mot_chapitre.
            CREATE TABLE chapitre (
                id            TEXT    PRIMARY KEY,
                categorie_id  INTEGER NOT NULL REFERENCES categorie(id),
                ordre         INTEGER NOT NULL DEFAULT 0,
                origine       TEXT    NOT NULL DEFAULT 'perso' CHECK (origine IN ('cours', 'perso')),
                cree_le       TEXT    NOT NULL DEFAULT (datetime('now'))
            );

            -- fr / jp_* sont des LISTES de variantes acceptées (synonymes,
            -- lectures on/kun), rangées en JSON : on ne les interroge jamais
            -- une par une en SQL, la comparaison des réponses se fait dans le
            -- navigateur. Toujours passer par Depot::encoderListe/decoderListe.
            CREATE TABLE mot (
                id          INTEGER PRIMARY KEY,
                fr          TEXT NOT NULL,
                jp_romaji   TEXT NOT NULL DEFAULT '[]',
                jp_kanji    TEXT NOT NULL DEFAULT '[]',
                jp_kana     TEXT NOT NULL DEFAULT '[]',
                contexte    TEXT NOT NULL DEFAULT '',
                origine     TEXT NOT NULL DEFAULT 'perso' CHECK (origine IN ('cours', 'perso')),
                cree_le     TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le  TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE mot_chapitre (
                mot_id       INTEGER NOT NULL REFERENCES mot(id) ON DELETE CASCADE,
                chapitre_id  TEXT    NOT NULL REFERENCES chapitre(id) ON DELETE CASCADE ON UPDATE CASCADE,
                PRIMARY KEY (mot_id, chapitre_id)
            );
            CREATE INDEX idx_mot_chapitre_chapitre ON mot_chapitre(chapitre_id);

            CREATE TABLE mot_thematique (
                mot_id      INTEGER NOT NULL REFERENCES mot(id) ON DELETE CASCADE,
                thematique  TEXT    NOT NULL,
                PRIMARY KEY (mot_id, thematique)
            );

            -- Une ligne par mot DÉJÀ travaillé ; pas de ligne = « non acquis ».
            -- La v1 indexait la progression par le texte français (fr[0]) :
            -- deux mots de même sens partageaient leur état. Ici, par mot.
            CREATE TABLE progression (
                mot_id             INTEGER PRIMARY KEY REFERENCES mot(id) ON DELETE CASCADE,
                statut             TEXT    NOT NULL CHECK (statut IN ('non acquis', 'a revoir', 'acquis')),
                nb_reussites       INTEGER NOT NULL DEFAULT 0,
                nb_echecs          INTEGER NOT NULL DEFAULT 0,
                derniere_revision  TEXT
            );
            SQL,

        // v2 (23/10/2026) — comptes Firebase. Une base v1 (un seul
        // utilisateur) devient le « compte initial » (id 1, sans uid) : la
        // première connexion le réclame (Comptes::pourIdentite) et retrouve
        // ainsi ses mots, ses chapitres et sa progression.
        2 => <<<'SQL'
            CREATE TABLE utilisateur (
                id       INTEGER PRIMARY KEY,
                uid      TEXT UNIQUE,                 -- uid Firebase ; NULL = compte initial pas encore réclamé
                email    TEXT NOT NULL DEFAULT '',
                nom      TEXT NOT NULL DEFAULT '',
                role     TEXT NOT NULL DEFAULT 'membre' CHECK (role IN ('membre', 'admin')),
                cree_le  TEXT NOT NULL DEFAULT (datetime('now')),
                vu_le    TEXT
            );
            INSERT INTO utilisateur (id, nom, role) VALUES (1, 'Compte initial', 'admin');

            -- NULL = mot du cours, partagé par tous les comptes.
            ALTER TABLE mot ADD COLUMN proprietaire_id INTEGER REFERENCES utilisateur(id) ON DELETE CASCADE;
            UPDATE mot SET proprietaire_id = 1 WHERE origine = 'perso';
            CREATE INDEX idx_mot_proprietaire ON mot(proprietaire_id);

            -- Deux comptes peuvent avoir chacun leur chapitre « animaux » : la
            -- clé d'un chapitre de compte devient « nom@idCompte » ; celle d'un
            -- chapitre du cours reste son nom (vocabulaire_p_45). Les liaisons
            -- suivent par ON UPDATE CASCADE.
            ALTER TABLE chapitre ADD COLUMN proprietaire_id INTEGER REFERENCES utilisateur(id) ON DELETE CASCADE;
            ALTER TABLE chapitre ADD COLUMN nom TEXT NOT NULL DEFAULT '';
            UPDATE chapitre SET nom = id;
            UPDATE chapitre SET proprietaire_id = 1 WHERE origine = 'perso';
            UPDATE chapitre SET id = nom || '@1' WHERE proprietaire_id = 1;
            CREATE INDEX idx_chapitre_proprietaire ON chapitre(proprietaire_id);

            -- La progression devient propre à chaque compte : nouvelle clé
            -- primaire, donc table reconstruite (SQLite ne change pas une PK).
            CREATE TABLE progression_v2 (
                utilisateur_id     INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                mot_id             INTEGER NOT NULL REFERENCES mot(id) ON DELETE CASCADE,
                statut             TEXT    NOT NULL CHECK (statut IN ('non acquis', 'a revoir', 'acquis')),
                nb_reussites       INTEGER NOT NULL DEFAULT 0,
                nb_echecs          INTEGER NOT NULL DEFAULT 0,
                derniere_revision  TEXT,
                PRIMARY KEY (utilisateur_id, mot_id)
            );
            INSERT INTO progression_v2 (utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision)
                SELECT 1, mot_id, statut, nb_reussites, nb_echecs, derniere_revision FROM progression;
            DROP TABLE progression;
            ALTER TABLE progression_v2 RENAME TO progression;

            -- Le jeu des kana : une ligne par compte et par caractère joué
            -- (« か » et « カ » sont deux caractères distincts).
            CREATE TABLE kana_progression (
                utilisateur_id     INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                kana               TEXT    NOT NULL,
                nb_reussites       INTEGER NOT NULL DEFAULT 0,
                nb_echecs          INTEGER NOT NULL DEFAULT 0,
                derniere_revision  TEXT,
                PRIMARY KEY (utilisateur_id, kana)
            );
            SQL,

        // v3 (23/10/2026) — tout ce qui restait dans le navigateur (sélection
        // de révision, filtres, réglages, thème) passe dans la base, par
        // compte ; et le chapitre par défaut « personnel » devient « Mes mots »
        // (mes_mots@<id>), que chaque compte possède et qui contient TOUS ses
        // mots (Depot::assurerMesMots le tient à jour ensuite).
        3 => <<<'SQL'
            CREATE TABLE preference (
                utilisateur_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                cle             TEXT    NOT NULL,      -- liste blanche : Depot::CLES_PREFERENCES
                valeur          TEXT    NOT NULL,      -- JSON
                modifie_le      TEXT    NOT NULL DEFAULT (datetime('now')),
                PRIMARY KEY (utilisateur_id, cle)
            );

            -- « personnel@3 » → « mes_mots@3 » ; les liaisons suivent par
            -- ON UPDATE CASCADE (foreign_keys est déjà ON : Base::ouvrir).
            UPDATE chapitre SET nom = 'mes_mots', id = 'mes_mots@' || proprietaire_id
             WHERE nom = 'personnel' AND proprietaire_id IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM chapitre x WHERE x.id = 'mes_mots@' || chapitre.proprietaire_id);

            -- ⚠️ Seulement sur une base DÉJÀ remplie : sur une base neuve, créer
            -- une catégorie ici empêcherait l'amorce (Amorcage::estVide compte
            -- les catégories). Depot::assurerMesMots crée alors « Mes mots » au
            -- premier appel du compte.
            -- (Sous-requête pour MAX : « SELECT MAX(…) FROM t WHERE <faux> »
            -- renvoie QUAND MÊME une ligne — un agrégat sans GROUP BY.)
            INSERT OR IGNORE INTO categorie (nom, ordre)
                SELECT 'Personnel', (SELECT COALESCE(MAX(ordre), 0) + 1 FROM categorie) WHERE EXISTS (SELECT 1 FROM mot);
            INSERT INTO chapitre (id, nom, categorie_id, ordre, origine, proprietaire_id)
                SELECT 'mes_mots@' || u.id, 'mes_mots', (SELECT id FROM categorie WHERE nom = 'Personnel'), 0, 'perso', u.id
                  FROM utilisateur u
                 WHERE EXISTS (SELECT 1 FROM categorie WHERE nom = 'Personnel')
                   AND NOT EXISTS (SELECT 1 FROM chapitre c WHERE c.id = 'mes_mots@' || u.id);
            INSERT OR IGNORE INTO mot_chapitre (mot_id, chapitre_id)
                SELECT m.id, 'mes_mots@' || m.proprietaire_id FROM mot m
                 WHERE m.proprietaire_id IS NOT NULL
                   AND EXISTS (SELECT 1 FROM chapitre c WHERE c.id = 'mes_mots@' || m.proprietaire_id);
            SQL,

        // v4 (24/10/2026) — gestion des comptes comme Odyvresse : inscription
        // explicite, deux fournisseurs (Google par Firebase, Discord par
        // OAuth2), un pseudo que l'utilisateur choisit (le nom du fournisseur
        // est rafraîchi à chaque connexion, le pseudo jamais), une photo.
        4 => <<<'SQL'
            ALTER TABLE utilisateur ADD COLUMN fournisseur TEXT;  -- google | discord | dev ; NULL = compte initial pas encore réclamé
            ALTER TABLE utilisateur ADD COLUMN pseudo TEXT;       -- nom choisi dans « Mon compte » ; NULL = le nom du fournisseur
            ALTER TABLE utilisateur ADD COLUMN photo TEXT NOT NULL DEFAULT '';  -- URL de l'avatar du fournisseur
            UPDATE utilisateur SET fournisseur = CASE
                WHEN uid IS NULL THEN NULL
                WHEN uid LIKE 'dev:%' THEN 'dev'
                WHEN uid LIKE 'discord:%' THEN 'discord'
                ELSE 'google' END;
            SQL,

        // v5 (25/10/2026) — paliers de progression : un mot réussi une fois
        // n'est plus « acquis » d'emblée. Nouvel état « en cours » (CHECK
        // changé, donc table reconstruite) ; « acquis » demande des réussites
        // sur deux jours différents dont une en production (écrire le
        // japonais) ; chaque mot a une date de prochaine révision.
        // Les mots déjà acquis le restent ; ils reviennent 3 jours après leur
        // dernière révision.
        5 => <<<'SQL'
            CREATE TABLE progression_v5 (
                utilisateur_id      INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                mot_id              INTEGER NOT NULL REFERENCES mot(id) ON DELETE CASCADE,
                statut              TEXT    NOT NULL CHECK (statut IN ('non acquis', 'en cours', 'a revoir', 'acquis')),
                nb_reussites        INTEGER NOT NULL DEFAULT 0,
                nb_echecs           INTEGER NOT NULL DEFAULT 0,
                derniere_revision   TEXT,
                jours_reussis       INTEGER NOT NULL DEFAULT 0,  -- jours DIFFÉRENTS avec une réussite (rappel ou production) depuis le dernier échec
                dernier_jour_reussi TEXT,                        -- AAAA-MM-JJ, heure de Paris
                production          INTEGER NOT NULL DEFAULT 0,  -- 1 : réussi en production depuis le dernier échec
                prochaine_revision  TEXT,                        -- AAAA-MM-JJ : le mot revient à partir de ce jour ; NULL = pas de date
                PRIMARY KEY (utilisateur_id, mot_id)
            );
            INSERT INTO progression_v5 (utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision,
                                        jours_reussis, dernier_jour_reussi, production, prochaine_revision)
                SELECT utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision,
                       CASE WHEN statut = 'acquis' THEN 2 ELSE 0 END,
                       CASE WHEN statut = 'acquis' THEN date(derniere_revision) END,
                       CASE WHEN statut = 'acquis' THEN 1 ELSE 0 END,
                       CASE WHEN statut = 'acquis' THEN date(COALESCE(derniere_revision, 'now'), '+3 days')
                            WHEN statut = 'a revoir' THEN date(COALESCE(derniere_revision, 'now')) END
                  FROM progression;
            DROP TABLE progression;
            ALTER TABLE progression_v5 RENAME TO progression;
            SQL,

        // v6 (25/10/2026, le soir) — José : « acquis » = deux réussites DE
        // SUITE (plus deux jours différents) ; et un état pour revoir les mots
        // appris il y a longtemps (« à rafraîchir », calculé : un acquis dont
        // la date de rafraîchissement est arrivée). D'où la date
        // d'acquisition, la date de dernière validation et le nombre de
        // rafraîchissements réussis. Table reconstruite pour retirer
        // jours_reussis / dernier_jour_reussi (RENAME / DROP COLUMN exigent un
        // SQLite récent, inconnu chez OVH).
        6 => <<<'SQL'
            CREATE TABLE progression_v6 (
                utilisateur_id      INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                mot_id              INTEGER NOT NULL REFERENCES mot(id) ON DELETE CASCADE,
                statut              TEXT    NOT NULL CHECK (statut IN ('non acquis', 'en cours', 'a revoir', 'acquis')),
                nb_reussites        INTEGER NOT NULL DEFAULT 0,
                nb_echecs           INTEGER NOT NULL DEFAULT 0,
                derniere_revision   TEXT,
                serie               INTEGER NOT NULL DEFAULT 0,  -- réussites de suite (rappel ou production) depuis le dernier échec
                production          INTEGER NOT NULL DEFAULT 0,  -- 1 : réussi en production depuis le dernier échec (information)
                acquis_le           TEXT,                        -- AAAA-MM-JJ (Paris) : devenu acquis ; NULL sinon
                valide_le           TEXT,                        -- AAAA-MM-JJ : dernière réussite d'un mot acquis (ou son acquisition)
                rafraichissements   INTEGER NOT NULL DEFAULT 0,  -- fois où il a été réussi alors qu'il était « à rafraîchir »
                prochaine_revision  TEXT,                        -- AAAA-MM-JJ : un acquis devient « à rafraîchir » ce jour-là ; NULL hors acquis
                PRIMARY KEY (utilisateur_id, mot_id)
            );
            INSERT INTO progression_v6 (utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision,
                                        serie, production, acquis_le, valide_le, rafraichissements, prochaine_revision)
                SELECT utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision,
                       CASE statut WHEN 'acquis' THEN MAX(jours_reussis, 2) WHEN 'en cours' THEN MIN(MAX(jours_reussis, 0), 1) ELSE 0 END,
                       production,
                       CASE WHEN statut = 'acquis' THEN COALESCE(dernier_jour_reussi, date(derniere_revision), date('now')) END,
                       CASE WHEN statut = 'acquis' THEN COALESCE(dernier_jour_reussi, date(derniere_revision), date('now')) END,
                       0,
                       CASE WHEN statut = 'acquis' THEN date(COALESCE(dernier_jour_reussi, date(derniere_revision), date('now')), '+7 days') END
                  FROM progression;
            DROP TABLE progression;
            ALTER TABLE progression_v6 RENAME TO progression;
            SQL,

        // v7 (26/10/2026) — les kanjis (page « Kanji » et son jeu) ont leur
        // progression, à part de celle des mots : un kanji n'est pas un mot.
        // Deux facettes, chacune avec sa série de réussites : le SENS (taper
        // le sens en français) et la LECTURE (taper une lecture en kana).
        // « acquis » = les deux séries à Depot::SERIE_POUR_ACQUIS
        // (Depot::enregistrerKanji). Clé : le caractère (« 水 »).
        7 => <<<'SQL'
            CREATE TABLE kanji_progression (
                utilisateur_id     INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                kanji              TEXT    NOT NULL,
                statut             TEXT    NOT NULL DEFAULT 'non acquis' CHECK (statut IN ('non acquis', 'en cours', 'a revoir', 'acquis')),
                serie_sens         INTEGER NOT NULL DEFAULT 0,  -- sens réussi de suite depuis le dernier échec sur le sens
                serie_lecture      INTEGER NOT NULL DEFAULT 0,  -- lecture réussie de suite depuis le dernier échec sur la lecture
                nb_reussites       INTEGER NOT NULL DEFAULT 0,
                nb_echecs          INTEGER NOT NULL DEFAULT 0,
                acquis_le          TEXT,                        -- AAAA-MM-JJ (Paris) ; NULL hors acquis
                derniere_revision  TEXT,
                PRIMARY KEY (utilisateur_id, kanji)
            );
            SQL,
        // v8 (30/11/2026, BL-011) : la série de jours et l'objectif du jour de
        // l'accueil. Une ligne par compte et par jour (heure de Paris) où le
        // compte a répondu sur des mots ; `nb_reponses` compte toutes les
        // réponses (justes ou non) envoyées à `progression.resultat`. La série
        // se calcule à la lecture (Depot::serieDesJours), d'après l'objectif
        // du moment (préférence `objectif_jour`) : rien d'autre n'est stocké.
        8 => <<<'SQL'
            CREATE TABLE activite_jour (
                utilisateur_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                jour            TEXT    NOT NULL,              -- AAAA-MM-JJ (Paris)
                nb_reponses     INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (utilisateur_id, jour)
            );
            SQL,
        // v9 (30/11/2026, BL-013) : la bibliothèque de chapitres partagés. Un
        // compte PUBLIE un de ses chapitres (nom du manuel, leçon) ; les autres
        // le COPIENT dans leur compte (Depot::copierPublication) : une copie,
        // jamais un lien, le filtre par compte reste entier. La publication
        // suit le chapitre (renommé : ON UPDATE CASCADE ; supprimé, ou compte
        // supprimé : ON DELETE CASCADE). Un chapitre n'est publié qu'une fois.
        9 => <<<'SQL'
            CREATE TABLE publication (
                id           INTEGER PRIMARY KEY,
                chapitre_id  TEXT    NOT NULL UNIQUE REFERENCES chapitre(id) ON DELETE CASCADE ON UPDATE CASCADE,
                auteur_id    INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                manuel       TEXT    NOT NULL DEFAULT '',   -- nom du manuel, facultatif
                lecon        TEXT    NOT NULL DEFAULT '',   -- leçon (« 12 », « Leçon 3 »), facultative
                nb_copies    INTEGER NOT NULL DEFAULT 0,
                publie_le    TEXT    NOT NULL DEFAULT (datetime('now'))
            );
            CREATE INDEX idx_publication_auteur ON publication(auteur_id);
            SQL,
        // v10 (30/11/2026, BL-047) : les mots « difficiles ». `difficulte`
        // compte les échecs d'un mot pour le compte, moins ses rafraîchissements
        // réussis (Depot::enregistrerResultat) ; à Depot::SEUIL_DIFFICILE, le
        // mot revient plus vite (DELAIS_DIFFICILE) et entre dans le chapitre
        // virtuel « Mots difficiles ». Départ : les échecs déjà comptés,
        // bornés au seuil (un rafraîchissement réussi suffit à en sortir).
        10 => <<<'SQL'
            ALTER TABLE progression ADD COLUMN difficulte INTEGER NOT NULL DEFAULT 0;
            UPDATE progression SET difficulte = MIN(nb_echecs, 3);
            SQL,
        // v11 (30/11/2026, BL-017) : les groupes (un professeur, une
        // association). Un compte crée un groupe, qui reçoit un code ; il y
        // range des chapitres (les siens, ou du cours). Un compte qui entre le
        // code devient membre et REÇOIT une copie de chaque chapitre du groupe
        // dans son compte (Depot::synchroniserGroupes, même copie que la
        // bibliothèque) : ensuite, ce sont ses mots (règle 9). `groupe_copie`
        // retient ce qui a été donné, pour ne pas le redonner (une copie
        // supprimée par le membre ne revient pas : chapitre_copie passe à
        // NULL) et pour le bilan du responsable (combien de mots acquis dans
        // les copies, sans nom). Tout suit par cascade : chapitre source
        // renommé ou supprimé, membre qui quitte, compte supprimé.
        11 => <<<'SQL'
            CREATE TABLE groupe (
                id              INTEGER PRIMARY KEY,
                nom             TEXT    NOT NULL,
                code            TEXT    NOT NULL UNIQUE,
                responsable_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                cree_le         TEXT    NOT NULL DEFAULT (datetime('now'))
            );
            CREATE INDEX idx_groupe_responsable ON groupe(responsable_id);
            CREATE TABLE groupe_chapitre (
                groupe_id    INTEGER NOT NULL REFERENCES groupe(id) ON DELETE CASCADE,
                chapitre_id  TEXT    NOT NULL REFERENCES chapitre(id) ON DELETE CASCADE ON UPDATE CASCADE,
                ajoute_le    TEXT    NOT NULL DEFAULT (datetime('now')),
                PRIMARY KEY (groupe_id, chapitre_id)
            );
            CREATE INDEX idx_groupe_chapitre_chapitre ON groupe_chapitre(chapitre_id);
            CREATE TABLE groupe_membre (
                groupe_id       INTEGER NOT NULL REFERENCES groupe(id) ON DELETE CASCADE,
                utilisateur_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                rejoint_le      TEXT    NOT NULL DEFAULT (datetime('now')),
                PRIMARY KEY (groupe_id, utilisateur_id)
            );
            CREATE INDEX idx_groupe_membre_utilisateur ON groupe_membre(utilisateur_id);
            CREATE TABLE groupe_copie (
                groupe_id        INTEGER NOT NULL,
                chapitre_source  TEXT    NOT NULL,
                utilisateur_id   INTEGER NOT NULL,
                chapitre_copie   TEXT    REFERENCES chapitre(id) ON DELETE SET NULL ON UPDATE CASCADE,
                PRIMARY KEY (groupe_id, chapitre_source, utilisateur_id),
                FOREIGN KEY (groupe_id, chapitre_source) REFERENCES groupe_chapitre(groupe_id, chapitre_id) ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (groupe_id, utilisateur_id) REFERENCES groupe_membre(groupe_id, utilisateur_id) ON DELETE CASCADE
            );
            CREATE INDEX idx_groupe_copie_copie ON groupe_copie(chapitre_copie);
            SQL,
        // v12 (02/12/2026, BL-058) : les kanjis passent « à rafraîchir »,
        // comme les mots. `prochaine_revision` (AAAA-MM-JJ, Paris) : le jour
        // où un kanji acquis revient ; `rafraichissements` : combien de fois
        // il a déjà tenu jusque-là (Depot::DELAIS_RAFRAICHIR : 7, 15, 30…).
        // « à rafraîchir » se CALCULE à la lecture (Depot::formaterKanji),
        // jamais écrit dans `statut`. Départ : les kanjis déjà acquis
        // reviennent 7 jours après leur dernière révision.
        12 => <<<'SQL'
            ALTER TABLE kanji_progression ADD COLUMN rafraichissements INTEGER NOT NULL DEFAULT 0;
            ALTER TABLE kanji_progression ADD COLUMN prochaine_revision TEXT;
            UPDATE kanji_progression
               SET prochaine_revision = date(COALESCE(date(derniere_revision), acquis_le, date('now')), '+7 days')
             WHERE statut = 'acquis';
            SQL,
        // v13 (02/12/2026, BL-049) : une phrase d'exemple facultative par mot,
        // en japonais (`exemple`) et sa traduction (`exemple_fr`). Chaîne vide
        // = pas d'exemple. Montrée sous la correction d'un exercice, lue par
        // la voix japonaise.
        13 => <<<'SQL'
            ALTER TABLE mot ADD COLUMN exemple TEXT NOT NULL DEFAULT '';
            ALTER TABLE mot ADD COLUMN exemple_fr TEXT NOT NULL DEFAULT '';
            SQL,
        // v14 (03/12/2026, BL-060) : les doublons du cours hérités de la v1.
        // Le SQL est dans Base::NETTOYAGE_COURS, que l'amorçage d'une base
        // neuve rejoue aussi (Amorcage::remplir) : l'amorce reste la copie
        // fidèle de la v1.
        14 => self::NETTOYAGE_COURS,
        // v15 (03/12/2026, BL-061) : les thèmes en double ou presque vides du
        // cours. Le SQL est dans Base::FUSION_THEMES, rejoué aussi par
        // Amorcage::remplir.
        15 => self::FUSION_THEMES,
        // v16 (03/12/2026, BL-070) : le plafond de mots nouveaux par jour.
        // `nb_nouveaux` compte les mots DÉCOUVERTS ce jour-là par le compte :
        // une réponse (juste ou non) sur un mot encore « non acquis »
        // (Depot::enregistrerResultat). Le tirage (tirerPrioritaires, etat.js)
        // n'en prend plus une fois la préférence `nouveaux_jour` atteinte.
        16 => <<<'SQL'
            ALTER TABLE activite_jour ADD COLUMN nb_nouveaux INTEGER NOT NULL DEFAULT 0;
            SQL,
        // v17 (03/12/2026, BL-071) : l'interro du chapitre. La DERNIÈRE note
        // de chaque compte pour chaque chapitre (une ligne, remplacée à chaque
        // interro finie) : `nb_justes` sur `nb_mots`, la note sur 20 se
        // calcule (Depot::formaterInterro). Suit le chapitre (renommé :
        // ON UPDATE CASCADE ; supprimé : partie) et le compte.
        17 => <<<'SQL'
            CREATE TABLE interro (
                utilisateur_id  INTEGER NOT NULL REFERENCES utilisateur(id) ON DELETE CASCADE,
                chapitre_id     TEXT    NOT NULL REFERENCES chapitre(id) ON DELETE CASCADE ON UPDATE CASCADE,
                nb_justes       INTEGER NOT NULL CHECK (nb_justes >= 0),
                nb_mots         INTEGER NOT NULL CHECK (nb_mots > 0 AND nb_justes <= nb_mots),
                fait_le         TEXT    NOT NULL DEFAULT (datetime('now')),
                PRIMARY KEY (utilisateur_id, chapitre_id)
            );
            CREATE INDEX idx_interro_chapitre ON interro(chapitre_id);
            SQL,
    ];

    public static function ouvrir(string $chemin): PDO
    {
        $dossier = dirname($chemin);
        if (!is_dir($dossier) && !@mkdir($dossier, 0775, true)) {
            throw new RuntimeException("Impossible de créer le dossier de la base : $dossier");
        }
        if (!is_writable($dossier)) {
            // ⚠️ SQLite écrit un fichier de journal À CÔTÉ de la base pendant
            // chaque écriture : un dossier non inscriptible fait échouer les
            // écritures même si le fichier .sqlite lui-même l'est.
            throw new RuntimeException("Le dossier de la base n'est pas inscriptible par PHP : $dossier");
        }

        $pdo = new PDO('sqlite:' . $chemin, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // ⚠️ foreign_keys est réglé PAR CONNEXION et vaut OFF par défaut.
        // Sans cette ligne, ON DELETE CASCADE et ON UPDATE CASCADE ne font
        // rien, sans une erreur : supprimer un mot laisse ses liaisons, et
        // renommer un chapitre vide silencieusement ses mots.
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        // Pas de journal WAL : il exige une mémoire partagée que les
        // hébergements mutualisés (OVH) ne garantissent pas sur leur stockage.
        self::migrer($pdo);
        return $pdo;
    }

    public static function versionSchema(PDO $pdo): int
    {
        return (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    }

    public static function versionCible(): int
    {
        return max(array_keys(self::MIGRATIONS));
    }

    private static function migrer(PDO $pdo): void
    {
        $actuelle = self::versionSchema($pdo);
        foreach (self::MIGRATIONS as $version => $sql) {
            if ($version <= $actuelle) {
                continue;
            }
            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);
                // PRAGMA n'accepte pas de paramètre lié : $version est un entier de ce fichier.
                $pdo->exec('PRAGMA user_version = ' . (int) $version);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw new RuntimeException("Migration $version du schéma impossible : " . $e->getMessage(), 0, $e);
            }
        }
    }
}

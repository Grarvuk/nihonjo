<?php
declare(strict_types=1);

// Essais de l'API (Depot par compte, comptes, jetons Firebase, routeur), sur
// des bases jetables.
// Usage, depuis la racine du projet :   php tests/api_test.php
// Dans Docker :   docker compose exec nihonjo-app php tests/api_test.php
// Aucune dépendance : ni PHPUnit, ni Composer. Sortie : une ligne par essai,
// code de retour 1 au premier échec.

require __DIR__ . '/../api/lib/Base.php';
require __DIR__ . '/../api/lib/Depot.php';
require __DIR__ . '/../api/lib/Amorcage.php';
require __DIR__ . '/../api/lib/Authentification.php';
require __DIR__ . '/../api/lib/Api.php';
require __DIR__ . '/../api/lib/SauvegardeAuto.php';
require __DIR__ . '/../api/lib/DefiDiscord.php';

$AMORCE = __DIR__ . '/../api/amorce/vocabulaire_initial.json';
$nbEssais = 0;

function cheminJetable(): string
{
    $chemin = sys_get_temp_dir() . '/nihonjo_test_' . bin2hex(random_bytes(4)) . '.sqlite';
    register_shutdown_function(function () use ($chemin) { @unlink($chemin); });
    return $chemin;
}

function baseNeuve(): PDO
{
    global $AMORCE;
    $pdo = Base::ouvrir(cheminJetable());
    Amorcage::siBaseVide($pdo, $AMORCE);
    return $pdo;
}

/** L'identité Google (Firebase) de cette adresse, telle que la donne un jeton vérifié. */
function identite(string $email, array $plus = []): array
{
    return $plus + ['sub' => 'uid-' . $email, 'email' => $email, 'name' => explode('@', $email)[0], 'fournisseur' => 'google'];
}

/** Le Depot du compte de cette adresse (inscrit au besoin : « Créer un compte » puis connexion). */
function compte(PDO $pdo, string $email, array $admins = []): Depot
{
    return new Depot($pdo, Comptes::pourIdentite($pdo, identite($email), $admins, true));
}

function essai(string $nom, callable $f): void
{
    global $nbEssais;
    try {
        $f();
        $nbEssais++;
        echo "  ok  $nom\n";
    } catch (Throwable $e) {
        echo "ÉCHEC  $nom\n      " . get_class($e) . ' : ' . $e->getMessage() . "\n      " . $e->getFile() . ':' . $e->getLine() . "\n";
        exit(1);
    }
}

function egal($attendu, $obtenu, string $quoi = ''): void
{
    if ($attendu !== $obtenu) {
        throw new RuntimeException(($quoi ? "$quoi : " : '') . 'attendu ' . json_encode($attendu, JSON_UNESCAPED_UNICODE) . ', obtenu ' . json_encode($obtenu, JSON_UNESCAPED_UNICODE));
    }
}

function leve(callable $f, string $fragment, ?int $code = null): void
{
    try {
        $f();
    } catch (ErreurApi $e) {
        if (strpos($e->getMessage(), $fragment) === false) {
            throw new RuntimeException('ErreurApi levée, mais message inattendu : ' . $e->getMessage());
        }
        if ($code !== null && $e->statutHttp !== $code) {
            throw new RuntimeException("ErreurApi levée, mais code {$e->statutHttp} au lieu de $code");
        }
        return;
    }
    throw new RuntimeException("Aucune ErreurApi levée (attendu : « $fragment »)");
}

function motParFr(Depot $d, string $fr): array
{
    foreach ($d->toutesLesDonnees()['mots'] as $m) {
        if (in_array($fr, $m['fr'], true)) {
            return $m;
        }
    }
    throw new RuntimeException("Mot « $fr » introuvable");
}

function chapitre(Depot $d, string $nom): ?array
{
    foreach ($d->toutesLesDonnees()['chapitres'] as $c) {
        if ($c['nom'] === $nom) {
            return $c;
        }
    }
    return null;
}

echo "Amorçage et schéma\n";
essai('base neuve : dernier schéma, tout le vocabulaire en cours (la migration 3 ne bloque pas l’amorce), aucun compte réclamé', function () {
    $pdo = baseNeuve();
    $amorce = json_decode(file_get_contents($GLOBALS['AMORCE']), true);
    egal(Base::versionCible(), Base::versionSchema($pdo), 'version du schéma');
    egal(17, Base::versionCible(), 'version cible');
    egal(count($amorce['mots']), (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL')->fetchColumn(), 'mots du cours');
    egal(0, (int) $pdo->query("SELECT COUNT(*) FROM chapitre WHERE nom IN ('personnel', 'mes_mots')")->fetchColumn(), 'ni « personnel » ni « Mes mots » dans le cours');
    egal([null, 'admin'], $pdo->query('SELECT uid, role FROM utilisateur WHERE id = 1')->fetch(PDO::FETCH_NUM), 'compte initial');
});
essai("l'amorçage ne se rejoue pas sur une base remplie", function () {
    $pdo = baseNeuve();
    egal(false, Amorcage::siBaseVide($pdo, $GLOBALS['AMORCE']));
});
essai('migration v1 → v2 : les données perso vont au compte initial, la progression le suit', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    $pdo->exec($migrations[1]);
    $pdo->exec('PRAGMA user_version = 1');
    $pdo->exec("INSERT INTO categorie (id, nom, ordre) VALUES (1, 'Vocabulaire', 1), (4, 'Personnel', 4)");
    $pdo->exec("INSERT INTO chapitre (id, categorie_id, ordre, origine) VALUES ('vocabulaire_p_45', 1, 10, 'cours'), ('personnel', 4, 0, 'perso'), ('mes_lieux', 4, 10, 'perso')");
    $pdo->exec("INSERT INTO mot (id, fr, jp_kana, origine) VALUES (1, '[\"ici\"]', '[\"ここ\"]', 'cours'), (2, '[\"axolotl\"]', '[\"ウーパールーパー\"]', 'perso')");
    $pdo->exec("INSERT INTO mot_chapitre VALUES (1, 'vocabulaire_p_45'), (1, 'mes_lieux'), (2, 'personnel')");
    $pdo->exec("INSERT INTO progression (mot_id, statut, nb_reussites) VALUES (1, 'acquis', 3)");
    $pdo = null;

    $pdo = Base::ouvrir($chemin);
    egal(Base::versionCible(), Base::versionSchema($pdo));
    $jose = compte($pdo, 'jose@exemple.fr'); // première connexion : réclame le compte initial
    $moi = $jose->moi();
    egal([1, 'jose', 'jose@exemple.fr', 'admin', 'google'], [$moi['id'], $moi['nom'], $moi['email'], $moi['role'], $moi['fournisseur']]);
    $ici = motParFr($jose, 'ici');
    egal(['vocabulaire_p_45', 'mes_lieux@1'], $ici['chapitres'], 'chapitres de « ici »');
    egal(['acquis', 3], [$ici['progression']['statut'], $ici['progression']['nb_reussites']]);
    egal(['mes_mots@1'], motParFr($jose, 'axolotl')['chapitres'], '« personnel » devenu « Mes mots »');
    $autre = compte($pdo, 'autre@exemple.fr');
    egal('non acquis', motParFr($autre, 'ici')['progression']['statut'], 'progression propre à chaque compte');
    egal(['vocabulaire_p_45'], motParFr($autre, 'ici')['chapitres'], 'les chapitres de José ne se voient pas');
});

essai('migration v2 → v3 : « personnel@1 » devient « mes_mots@1 », liaisons gardées, tous les mots du compte y entrent', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    $pdo->exec($migrations[1]);
    $pdo->exec($migrations[2]);
    $pdo->exec('PRAGMA user_version = 2');
    $pdo->exec("INSERT INTO categorie (id, nom, ordre) VALUES (1, 'Vocabulaire', 1), (4, 'Personnel', 4)");
    $pdo->exec("INSERT INTO utilisateur (id, uid, email, nom, role) VALUES (2, 'u2', 'b@x.fr', 'b', 'membre')");
    $pdo->exec("INSERT INTO chapitre (id, nom, categorie_id, ordre, origine, proprietaire_id) VALUES ('vocabulaire_p_45', 'vocabulaire_p_45', 1, 10, 'cours', NULL), ('personnel@1', 'personnel', 4, 0, 'perso', 1), ('animaux@1', 'animaux', 4, 10, 'perso', 1)");
    $pdo->exec("INSERT INTO mot (id, fr, jp_kana, origine, proprietaire_id) VALUES (1, '[\"ici\"]', '[\"ここ\"]', 'cours', NULL), (2, '[\"axolotl\"]', '[\"ウーパールーパー\"]', 'perso', 1), (3, '[\"chat\"]', '[\"ねこ\"]', 'perso', 1)");
    $pdo->exec("INSERT INTO mot_chapitre VALUES (1, 'vocabulaire_p_45'), (1, 'personnel@1'), (2, 'personnel@1'), (3, 'animaux@1')");
    $pdo = null;

    $pdo = Base::ouvrir($chemin);
    egal(Base::versionCible(), Base::versionSchema($pdo));
    egal(0, (int) $pdo->query("SELECT COUNT(*) FROM chapitre WHERE nom = 'personnel'")->fetchColumn(), 'plus de « personnel »');
    $liens = $pdo->query("SELECT mot_id FROM mot_chapitre WHERE chapitre_id = 'mes_mots@1' ORDER BY mot_id")->fetchAll(PDO::FETCH_COLUMN);
    egal([1, 2, 3], array_map('intval', $liens), 'mot du cours rangé gardé, mots du compte tous dedans');
    egal(1, (int) $pdo->query("SELECT COUNT(*) FROM chapitre WHERE id = 'mes_mots@2'")->fetchColumn(), 'un compte sans « personnel » reçoit son « Mes mots »');
});

echo "Comptes\n";
essai('premier connecté = administrateur ; les suivants membres ; même uid = même compte', function () {
    $pdo = baseNeuve();
    egal('admin', compte($pdo, 'a@x.fr')->moi()['role']);
    egal('membre', compte($pdo, 'b@x.fr')->moi()['role']);
    egal(2, compte($pdo, 'b@x.fr')->moi()['id'], 'reconnexion');
});
essai('liste « administrateurs » : seule une de ces adresses réclame le compte initial', function () {
    $pdo = baseNeuve();
    $intrus = compte($pdo, 'intrus@x.fr', ['jose@x.fr']);
    egal(['membre', 2], [$intrus->moi()['role'], $intrus->moi()['id']]);
    $jose = compte($pdo, 'JOSE@x.fr', ['jose@x.fr']);
    egal(['admin', 1], [$jose->moi()['role'], $jose->moi()['id']]);
});

essai('migration v3 → v4 : le fournisseur se déduit de l’uid, pseudo vide, photo vide', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    foreach ([1, 2, 3] as $n) {
        $pdo->exec($migrations[$n]);
    }
    $pdo->exec('PRAGMA user_version = 3');
    $pdo->exec("INSERT INTO utilisateur (id, uid, email, nom, role) VALUES (2, 'abcGoogle', 'g@x.fr', 'g', 'membre'), (3, 'discord:42', '', 'd', 'membre'), (4, 'dev:t@x.fr', 't@x.fr', 't', 'membre')");
    $pdo = null;
    $pdo = Base::ouvrir($chemin);
    $lignes = $pdo->query('SELECT id, fournisseur, pseudo, photo FROM utilisateur ORDER BY id')->fetchAll(PDO::FETCH_NUM);
    egal([[1, null, null, ''], [2, 'google', null, ''], [3, 'discord', null, ''], [4, 'dev', null, '']], array_map(function ($l) { $l[0] = (int) $l[0]; return $l; }, $lignes));
});
essai('migrations v4 → v6 : les acquis le restent, acquis à leur dernière révision, « à rafraîchir » 7 jours après', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    foreach ([1, 2, 3, 4] as $n) {
        $pdo->exec($migrations[$n]);
    }
    $pdo->exec('PRAGMA user_version = 4');
    $pdo->exec("INSERT INTO mot (id, fr, jp_romaji, jp_kanji, jp_kana, contexte, origine) VALUES (1, '[\"a\"]', '[]', '[]', '[\"あ\"]', '', 'cours'), (2, '[\"b\"]', '[]', '[]', '[\"い\"]', '', 'cours')");
    $pdo->exec("INSERT INTO progression (utilisateur_id, mot_id, statut, nb_reussites, nb_echecs, derniere_revision) VALUES (1, 1, 'acquis', 4, 1, '2026-10-20 08:00:00'), (1, 2, 'a revoir', 0, 2, '2026-10-21 08:00:00')");
    $pdo = null;
    $pdo = Base::ouvrir($chemin);
    $l = $pdo->query('SELECT mot_id, statut, nb_reussites, serie, acquis_le, valide_le, rafraichissements, prochaine_revision FROM progression ORDER BY mot_id')->fetchAll(PDO::FETCH_NUM);
    egal([['1', 'acquis', '4', '2', '2026-10-20', '2026-10-20', '0', '2026-10-27'], ['2', 'a revoir', '0', '0', '', '', '0', '']],
        array_map(function ($x) { return array_map('strval', $x); }, $l));
    $pdo->exec("UPDATE progression SET statut = 'en cours' WHERE mot_id = 2");
});
essai('migration v11 → v12 (BL-058) : un kanji acquis revient 7 jours après sa dernière révision', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    foreach (range(1, 11) as $n) {
        $pdo->exec($migrations[$n]);
    }
    $pdo->exec('PRAGMA user_version = 11');
    $pdo->exec("INSERT OR IGNORE INTO utilisateur (id, email) VALUES (1, 'a@x.fr')");
    $pdo->exec("INSERT INTO kanji_progression (utilisateur_id, kanji, statut, serie_sens, serie_lecture, nb_reussites, nb_echecs, acquis_le, derniere_revision)
                VALUES (1, '水', 'acquis', 2, 2, 4, 0, '2026-10-26', '2026-11-02 09:00:00'), (1, '木', 'en cours', 1, 0, 1, 0, NULL, '2026-11-02 09:00:00')");
    $pdo = null;
    $pdo = Base::ouvrir($chemin);
    $l = $pdo->query('SELECT kanji, rafraichissements, prochaine_revision FROM kanji_progression ORDER BY kanji')->fetchAll(PDO::FETCH_NUM);
    egal([['木', '0', ''], ['水', '0', '2026-11-09']], array_map(function ($x) { return array_map('strval', $x); }, $l));
});
essai('migration v12 → v13 (BL-049) : les mots existants gardent tout, sans phrase d’exemple', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    foreach (range(1, 12) as $n) {
        $pdo->exec($migrations[$n]);
    }
    $pdo->exec('PRAGMA user_version = 12');
    $pdo->exec("INSERT INTO mot (id, fr, jp_romaji, jp_kanji, jp_kana, contexte, origine) VALUES (1, '[\"a\"]', '[]', '[]', '[\"あ\"]', 'note', 'cours')");
    $pdo = null;
    $pdo = Base::ouvrir($chemin);
    egal(Base::versionCible(), Base::versionSchema($pdo)); // jusqu'à la dernière (17 : BL-071)
    egal(['note', '', ''], array_values($pdo->query('SELECT contexte, exemple, exemple_fr FROM mot WHERE id = 1')->fetch(PDO::FETCH_ASSOC)));
});
essai('migration v5 → v6 : un « en cours » de deux jours sans production garde une réussite d’avance', function () {
    $chemin = cheminJetable();
    $pdo = new PDO('sqlite:' . $chemin, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = (new ReflectionClassConstant('Base', 'MIGRATIONS'))->getValue();
    foreach ([1, 2, 3, 4, 5] as $n) {
        $pdo->exec($migrations[$n]);
    }
    $pdo->exec('PRAGMA user_version = 5');
    $pdo->exec("INSERT INTO mot (id, fr, jp_romaji, jp_kanji, jp_kana, contexte, origine) VALUES (1, '[\"a\"]', '[]', '[]', '[\"あ\"]', '', 'cours'), (2, '[\"b\"]', '[]', '[]', '[\"い\"]', '', 'cours')");
    $pdo->exec("INSERT INTO progression (utilisateur_id, mot_id, statut, jours_reussis, dernier_jour_reussi, production, prochaine_revision) VALUES (1, 1, 'acquis', 3, '2026-10-22', 1, '2026-10-29'), (1, 2, 'en cours', 2, '2026-10-24', 0, '2026-10-25')");
    $pdo = null;
    $pdo = Base::ouvrir($chemin);
    $l = $pdo->query('SELECT statut, serie, acquis_le, prochaine_revision FROM progression ORDER BY mot_id')->fetchAll(PDO::FETCH_NUM);
    egal([['acquis', '3', '2026-10-22', '2026-10-29'], ['en cours', '1', '', '']], array_map(function ($x) { return array_map('strval', $x); }, $l));
});
essai('connexion sans compte → « compte_inexistant » (404, détails) ; inscription → membre ; s’inscrire deux fois = se connecter', function () {
    $pdo = baseNeuve();
    compte($pdo, 'jose@x.fr'); // réclame le compte initial
    $e = null;
    try { Comptes::pourIdentite($pdo, identite('marie@x.fr', ['name' => 'Marie']), []); } catch (ErreurApi $x) { $e = $x; }
    egal([404, 'compte_inexistant'], [$e ? $e->statutHttp : null, $e ? $e->codeErreur : null]);
    egal(['email' => 'marie@x.fr', 'nom' => 'Marie', 'fournisseur' => 'google'], $e->details);
    egal(1, (int) $pdo->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn(), 'rien de créé par une simple connexion');
    $nouveau = null;
    $marie = Comptes::pourIdentite($pdo, identite('marie@x.fr', ['name' => 'Marie']), [], true, $nouveau);
    egal([2, 'membre', true], [$marie['id'], $marie['role'], $nouveau]);
    Comptes::pourIdentite($pdo, identite('marie@x.fr'), [], true, $nouveau);
    egal(false, $nouveau, 'déjà inscrite : simple connexion');
    egal(2, Comptes::pourIdentite($pdo, identite('marie@x.fr'), [])['id'], 'connexion ensuite');
});
essai('le compte initial est réclamé par la première identité, connexion comme inscription', function () {
    $pdo = baseNeuve();
    $nouveau = null;
    $c = Comptes::pourIdentite($pdo, identite('jose@x.fr'), [], false, $nouveau);
    egal([1, 'admin', true, 'google'], [$c['id'], $c['role'], $nouveau, $c['fournisseur']]);
});
essai('pseudo : choisi, affiché ; vide = nom du fournisseur ; jamais écrasé par la reconnexion ; borné', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'jose@x.fr');
    egal('Sensei', $d->modifierPseudo('  Sensei  ')['nom']);
    $d = compte($pdo, 'jose@x.fr'); // reconnexion : le nom Google revient, pas le pseudo
    egal(['Sensei', 'jose', 'Sensei'], [$d->moi()['nom'], $d->moi()['nom_fournisseur'], $d->moi()['pseudo']]);
    egal(['jose', null], [$d->modifierPseudo('')['nom'], $d->moi()['pseudo']]);
    leve(function () use ($d) { $d->modifierPseudo(str_repeat('é', Comptes::LONGUEUR_PSEUDO + 1)); }, 'caractères au plus');
    leve(function () use ($d) { $d->modifierPseudo('<b>moi</b>'); }, 'non admis');
});
essai('photo : seules les adresses https sont gardées ; jamais d’uid dans moi()', function () {
    $pdo = baseNeuve();
    egal('https://exemple.fr/a.png', (new Depot($pdo, Comptes::pourIdentite($pdo, identite('a@x.fr', ['picture' => 'https://exemple.fr/a.png']), [], true)))->moi()['photo']);
    $d = new Depot($pdo, Comptes::pourIdentite($pdo, identite('b@x.fr', ['picture' => 'javascript:alert(1)']), [], true));
    egal('', $d->moi()['photo']);
    egal(false, array_key_exists('uid', $d->moi()));
});
essai('suppression d’un compte : ses mots, chapitres, progression, kana et réglages partent ; le cours et les autres restent', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $b->definirStatut(motParFr($b, 'ici')['id'], 'acquis');
    $b->enregistrerKana('か', true);
    $b->enregistrerKanji('水', 'sens', true);
    $b->ecrirePreference('theme', 'sombre');
    $a->enregistrerMot(['fr' => 'tanuki', 'jp_kana' => 'たぬき']);
    $coursAvant = (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL')->fetchColumn();
    $profil = $b->profil();
    egal([1, 2, 1, 1], [$profil['contenu']['mots'], $profil['contenu']['chapitres'], $profil['contenu']['acquis'], $profil['contenu']['kana_acquis']], 'contenu avant');
    $bilan = $b->supprimerMonCompte();
    egal(1, $bilan['supprime']['mots']);
    foreach (['mot WHERE proprietaire_id = 2', 'chapitre WHERE proprietaire_id = 2', 'progression WHERE utilisateur_id = 2', 'kana_progression WHERE utilisateur_id = 2', 'kanji_progression WHERE utilisateur_id = 2', 'preference WHERE utilisateur_id = 2', 'utilisateur WHERE id = 2'] as $quoi) {
        egal(0, (int) $pdo->query("SELECT COUNT(*) FROM $quoi")->fetchColumn(), $quoi);
    }
    egal($coursAvant, (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL')->fetchColumn(), 'le cours');
    egal('tanuki', motParFr($a, 'tanuki')['fr'][0], 'les mots de l’autre compte');
});
essai('administration : liste et rôles réservés ; le dernier administrateur ne se rétrograde ni ne se supprime ; pas soi-même par l’écran d’administration', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    leve(function () use ($b) { $b->listerComptes(); }, 'Réservé', 403);
    leve(function () use ($b) { $b->changerRoleCompte(1, 'membre'); }, 'Réservé', 403);
    leve(function () use ($b) { $b->supprimerUnCompte(1); }, 'Réservé', 403);
    $liste = $a->listerComptes();
    egal([2, 1], [count($liste['comptes']), $liste['moi']]);
    egal(false, array_key_exists('uid', $liste['comptes'][0]), 'pas d’uid dans la liste');
    leve(function () use ($a) { $a->changerRoleCompte(1, 'membre'); }, 'dernier administrateur', 409);
    leve(function () use ($a) { $a->supprimerMonCompte(); }, 'dernier administrateur', 409);
    leve(function () use ($a) { $a->supprimerUnCompte(1); }, 'Mon compte');
    egal('admin', $a->changerRoleCompte(2, 'admin')['role']);
    leve(function () use ($a) { $a->changerRoleCompte(2, 'roi'); }, 'Rôle inconnu');
    egal('membre', $a->changerRoleCompte(1, 'membre')['role'], 'un autre administrateur existe');
    egal(['id' => 1], array_intersect_key(compte($pdo, 'b@x.fr')->supprimerUnCompte(1), ['id' => 0]));
});
essai('chiffres des comptes (BL-041) : administrateur seul ; actifs à 7 et 30 jours (mots, kana, kanjis), nouveaux de la semaine', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    compte($pdo, 'c@x.fr');
    leve(function () use ($b) { $b->statistiquesComptes(); }, 'Réservé', 403);
    egal(['comptes' => 3, 'actifs_7' => 0, 'actifs_30' => 0, 'nouveaux_7' => 3], $a->statistiquesComptes(), 'personne n’a répondu');
    $b->enregistrerKana('か', true);
    $a->enregistrerKanji('水', 'sens', true);
    $pdo->exec("UPDATE kanji_progression SET derniere_revision = datetime('now', '-10 days') WHERE utilisateur_id = 1");
    $pdo->exec("UPDATE utilisateur SET cree_le = datetime('now', '-40 days') WHERE id = 1");
    egal(['comptes' => 3, 'actifs_7' => 1, 'actifs_30' => 2, 'nouveaux_7' => 2], $a->statistiquesComptes());
    $pdo->exec("UPDATE kana_progression SET derniere_revision = datetime('now', '-40 days')");
    $s = $a->statistiquesComptes();
    egal([0, 1], [$s['actifs_7'], $s['actifs_30']], 'hors période');
    $pdo->exec("UPDATE kana_progression SET derniere_revision = datetime('now')");
    $mot = (int) $pdo->query('SELECT id FROM mot WHERE proprietaire_id IS NULL LIMIT 1')->fetchColumn();
    compte($pdo, 'c@x.fr')->enregistrerResultat($mot, false, 'reconnaissance', false);
    egal(2, $a->statistiquesComptes()['actifs_7'], 'une réponse sur un mot compte aussi');
});

echo "Mots\n";
essai('création : « && » découpe, vides retirés, chapitre « Mes mots » du compte, thème par défaut', function () {
    $pdo = baseNeuve();
    compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $m = $b->enregistrerMot(['fr' => ' platypus &&  && ornithorynque ', 'jp_kana' => 'カモノハシ', 'jp_kanji' => '', 'context' => 'N/A']);
    egal(['platypus', 'ornithorynque'], $m['fr']);
    egal([], $m['jp_kanji']);
    egal('', $m['context'], '« N/A » de la v1');
    egal(['mes_mots@2'], $m['chapitres']);
    egal(['indéterminé'], $m['thematiques']);
    egal([true, 'perso'], [$m['modifiable'], $m['origine']]);
    egal(['', ''], [$m['exemple'], $m['exemple_fr']], 'pas d’exemple par défaut');
});
essai('phrase d’exemple (BL-049) : facultative, enregistrée, modifiée, une ligne bornée ; un tableau donne vide', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $m = $a->enregistrerMot(['fr' => 'chat', 'jp_kana' => 'ねこ', 'exemple' => "  ねこが  すきです。
", 'exemple_fr' => 'J’aime les chats.']);
    egal(['ねこが すきです。', 'J’aime les chats.'], [$m['exemple'], $m['exemple_fr']]);
    $m = $a->enregistrerMot(['id' => $m['id'], 'fr' => 'chat', 'jp_kana' => 'ねこ', 'exemple' => ['x'], 'exemple_fr' => str_repeat('a', 600)]);
    egal(['', 500], [$m['exemple'], mb_strlen($m['exemple_fr'])]);
    $a->importerMots([['fr' => 'tapir', 'kana' => 'バク', 'exemple' => 'バクが いる。', 'traduction_exemple' => 'Il y a un tapir.']], 'ajouter', [], 'perso');
    $tapir = motParFr($a, 'tapir');
    egal(['バクが いる。', 'Il y a un tapir.'], [$tapir['exemple'], $tapir['exemple_fr']], 'import : « exemple » et « traduction_exemple »');
    // Réimport : un mot fusionné sans phrase prend celle du fichier ; un mot qui en a une la garde.
    $a->enregistrerMot(['fr' => 'okapi', 'jp_kana' => 'オカピ']);
    $a->importerMots([
        ['fr' => 'okapi', 'kana' => 'オカピ', 'exemple' => 'オカピが いる。', 'exemple_fr' => 'Il y a un okapi.'],
        ['fr' => 'tapir', 'kana' => 'バク', 'exemple' => 'ほかの ぶん。', 'exemple_fr' => 'Autre phrase.'],
    ], 'ajouter', [], 'perso');
    egal(['オカピが いる。', 'Il y a un okapi.'], [motParFr($a, 'okapi')['exemple'], motParFr($a, 'okapi')['exemple_fr']], 'fusion : phrase vide complétée');
    egal('バクが いる。', motParFr($a, 'tapir')['exemple'], 'fusion : phrase existante gardée');
    // Un autre compte qui importe le même mot ne touche pas celui de A.
    $b = compte($pdo, 'b@x.fr');
    $b->importerMots([['fr' => 'okapi', 'kana' => 'オカピ', 'exemple' => 'ちがう。']], 'ajouter', [], 'perso');
    egal('オカピが いる。', motParFr($a, 'okapi')['exemple'], 'isolement : le mot de A ne change pas');
    egal('ちがう。', motParFr($b, 'okapi')['exemple']);
});
essai('isolement : les mots et chapitres d’un compte sont invisibles aux autres', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $m = $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    egal(count($a->toutesLesDonnees()['mots']) + 1, count($b->toutesLesDonnees()['mots']));
    egal(null, chapitre($a, 'animaux'));
    leve(function () use ($a, $m) { $a->lireMot($m['id']); }, "n'existe pas", 404);
    leve(function () use ($a, $m) { $a->supprimerMot($m['id']); }, "n'existe pas", 404);
    // deux comptes peuvent avoir chacun leur « animaux »
    $a->enregistrerMot(['fr' => 'axolotl', 'jp_kana' => 'ウーパールーパー', 'chapitres' => ['animaux']]);
    egal(['animaux@1', 'animaux@2'], [chapitre($a, 'animaux')['id'], chapitre($b, 'animaux')['id']]);
});
essai('essai sans compte (BL-046) : seulement des mots du cours, du premier chapitre, sans id ; rien n’est écrit', function () {
    $pdo = baseNeuve();
    $b = compte($pdo, 'b@x.fr');
    $m = $b->enregistrerMot(['fr' => 'secret-de-b', 'jp_kana' => 'ひみつ']);
    // Même rangé de force dans le premier chapitre du cours, le mot d'un compte ne sort pas.
    $pdo->prepare('INSERT INTO mot_chapitre (mot_id, chapitre_id) VALUES (?, ?)')->execute([$m['id'], 'vocabulaire_p_45']);
    $avant = (int) $pdo->query('SELECT COUNT(*) FROM progression')->fetchColumn();
    $essai = Depot::motsEssai($pdo);
    egal('vocabulaire_p_45', $essai['chapitre'], 'chapitre');
    egal(true, count($essai['mots']) >= 10 && count($essai['mots']) <= 40, 'nombre de mots');
    foreach ($essai['mots'] as $mot) {
        egal(['fr', 'jp_kana', 'jp_kanji', 'jp_romaji'], array_keys($mot), 'champs');
        egal(false, in_array('secret-de-b', $mot['fr'], true), 'mot d’un compte');
    }
    egal($avant, (int) $pdo->query('SELECT COUNT(*) FROM progression')->fetchColumn(), 'progression');
    egal(['chapitre' => null, 'mots' => []], Depot::motsEssai(Base::ouvrir(cheminJetable())), 'base vide');
});
essai('un membre ne modifie pas le cours ; l’administrateur oui', function () {
    $pdo = baseNeuve();
    $admin = compte($pdo, 'a@x.fr');
    $membre = compte($pdo, 'b@x.fr');
    $ici = motParFr($membre, 'ici');
    egal(false, $ici['modifiable']);
    leve(function () use ($membre, $ici) { $membre->enregistrerMot(['id' => $ici['id'], 'fr' => 'là', 'jp_kana' => 'ここ']); }, 'appartient au cours', 403);
    leve(function () use ($membre, $ici) { $membre->supprimerMot($ici['id']); }, 'appartient au cours', 403);
    $m = $admin->enregistrerMot(['id' => $ici['id'], 'fr' => ['ici', 'à cet endroit'], 'jp_kana' => $ici['jp_kana'], 'chapitres' => $ici['chapitres'], 'thematiques' => $ici['thematiques']]);
    egal(['ici', 'à cet endroit'], $m['fr']);
    egal('cours', $m['origine']);
    egal(['ici', 'à cet endroit'], motParFr($membre, 'ici')['fr'], 'la correction profite à tous');
});
essai('l’administrateur qui corrige un mot du cours ne détache pas les chapitres des autres', function () {
    $pdo = baseNeuve();
    $admin = compte($pdo, 'a@x.fr');
    $membre = compte($pdo, 'b@x.fr');
    $membre->creerChapitre('mes lieux', '', ['theme:lieu']);
    $ici = motParFr($admin, 'ici');
    $admin->enregistrerMot(['id' => $ici['id'], 'fr' => $ici['fr'], 'jp_kana' => $ici['jp_kana'], 'chapitres' => $ici['chapitres'], 'thematiques' => $ici['thematiques']]);
    egal(true, in_array('mes_lieux@2', motParFr($membre, 'ici')['chapitres'], true));
});
essai('création refusée sans français ou sans japonais', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    leve(function () use ($d) { $d->enregistrerMot(['jp_kana' => 'ねこ']); }, 'français');
    leve(function () use ($d) { $d->enregistrerMot(['fr' => 'chat', 'jp_romaji' => 'neko']); }, 'kana ou kanji');
    leve(function () use ($d) { $d->enregistrerMot(['fr' => 'chat', 'jp_kana' => 'ねこ', 'chapitres' => ['a@b']]); }, '@');
});
essai('suppression : la progression part avec le mot', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $m = $d->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ']);
    $d->enregistrerResultat($m['id'], true);
    $d->supprimerMot($m['id']);
    egal(0, (int) $pdo->query('SELECT COUNT(*) FROM progression WHERE mot_id = ' . $m['id'])->fetchColumn());
    egal(0, (int) $pdo->query('SELECT COUNT(*) FROM mot_chapitre WHERE mot_id = ' . $m['id'])->fetchColumn());
});

echo "Progression\n";
essai('résultat : une réussite → en cours, échec → à revoir, compteurs cumulés, par compte', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $id = motParFr($a, 'ici')['id'];
    $a->fixerJour('2026-10-25');
    $p = $a->enregistrerResultat($id, true, 'production');
    egal(['en cours', 1, 0, 1, true, null], [$p['statut'], $p['nb_reussites'], $p['nb_echecs'], $p['serie'], $p['production'], $p['acquis_le']]);
    $p = $a->enregistrerResultat($id, false, 'rappel');
    egal(['a revoir', 1, 1, 0, false], [$p['statut'], $p['nb_reussites'], $p['nb_echecs'], $p['serie'], $p['production']]);
    egal('non acquis', $b->lireMot($id)['progression']['statut'], 'l’autre compte n’est pas touché');
    leve(function () use ($a, $id) { $a->enregistrerResultat($id, true, 'devinette'); }, 'Niveau');
});
essai('paliers : acquis = deux réussites de suite (même jour possible) ; la reconnaissance ne compte pas ; un échec casse la série', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $id = motParFr($d, 'ici')['id'];
    $d->fixerJour('2026-10-25');
    egal('en cours', $d->enregistrerResultat($id, true)['statut'], 'paires (sans niveau) : en cours');
    $p = $d->enregistrerResultat($id, true, 'reconnaissance');
    egal([0, 'en cours'], [$p['serie'], $p['statut']], 'la reconnaissance ne compte pas dans la série');
    $d->enregistrerResultat($id, true, 'rappel');
    $d->enregistrerResultat($id, false, 'rappel');
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal(['en cours', 1], [$p['statut'], $p['serie']], 'un échec entre deux réussites : la série repart');
    $d->enregistrerResultat($id, true, 'reconnaissance'); // ne casse pas la série non plus
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal(['acquis', 2, '2026-10-25', '2026-10-25', '2026-11-01'], [$p['statut'], $p['serie'], $p['acquis_le'], $p['valide_le'], $p['prochaine_revision']],
        'deux de suite, le même jour, sans production : acquis le 25, à rafraîchir dans 7 jours');
});
essai('autre alphabet (ミズ pour みず) : une réussite qui casse la série, jamais acquis ; un acquis le reste', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $id = motParFr($d, 'ici')['id'];
    $d->fixerJour('2026-10-26');
    $d->enregistrerResultat($id, true, 'production');
    $p = $d->enregistrerResultat($id, true, 'production', true);
    egal(['en cours', 0, 2, 0], [$p['statut'], $p['serie'], $p['nb_reussites'], $p['nb_echecs']], 'réussite comptée, série remise à zéro');
    $p = $d->enregistrerResultat($id, true, 'production', true);
    egal(['en cours', 0], [$p['statut'], $p['serie']], 'deux fois dans l’autre alphabet : toujours pas acquis');
    $d->enregistrerResultat($id, true, 'production');
    $p = $d->enregistrerResultat($id, true, 'production');
    egal('acquis', $p['statut'], 'deux de suite dans le bon alphabet : acquis');
    $p = $d->enregistrerResultat($id, true, 'production', true);
    egal(['acquis', '2026-10-26'], [$p['statut'], $p['valide_le']], 'un acquis reste acquis');
});
essai('« à rafraîchir » : un acquis dont la date est passée ; réussi, il s’éloigne (7, 15, 30…) ; raté, il retombe', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $id = motParFr($d, 'ici')['id'];
    $d->fixerJour('2026-10-01');
    $d->enregistrerResultat($id, true, 'rappel');
    $d->enregistrerResultat($id, true, 'production');
    $d->fixerJour('2026-10-07');
    egal('acquis', $d->lireMot($id)['progression']['statut'], 'avant 7 jours : acquis');
    $d->fixerJour('2026-10-08');
    egal('a rafraichir', $d->lireMot($id)['progression']['statut'], 'le 7e jour : à rafraîchir (calculé)');
    egal('a rafraichir', $d->enregistrerResultat($id, true, 'reconnaissance')['statut'], 'reconnu parmi des tuiles : toujours à rafraîchir');
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal(['acquis', 1, '2026-10-08', '2026-10-23', '2026-10-01'], [$p['statut'], $p['rafraichissements'], $p['valide_le'], $p['prochaine_revision'], $p['acquis_le']],
        'rafraîchi : 15 jours, date d’acquisition gardée');
    $d->fixerJour('2026-10-10');
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal([1, '2026-10-25'], [$p['rafraichissements'], $p['prochaine_revision']], 'réussi avant l’heure : revalidé, même délai');
    $d->fixerJour('2026-10-30');
    $p = $d->enregistrerResultat($id, false, 'production');
    egal(['a revoir', null, 0, null], [$p['statut'], $p['acquis_le'], $p['rafraichissements'], $p['prochaine_revision']], 'raté : à revoir, tout recommence');
    leve(function () use ($d, $id) { $d->definirStatut($id, 'a rafraichir'); }, 'État inconnu');
});
essai('mots difficiles (BL-047) : trois échecs = difficile, revient plus vite (2, 4… jours) ; un rafraîchissement réussi retire un échec ; par compte', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $id = motParFr($d, 'ici')['id'];
    $d->fixerJour('2026-10-01');
    $d->enregistrerResultat($id, false, 'rappel');
    $p = $d->enregistrerResultat($id, false, 'rappel');
    egal([2, false], [$p['difficulte'], $p['difficile']], 'deux échecs : pas encore difficile');
    $p = $d->enregistrerResultat($id, false, 'reconnaissance');
    egal([3, true], [$p['difficulte'], $p['difficile']], 'trois échecs (tout exercice) : difficile');
    egal([0, false], [motParFr($b, 'ici')['progression']['difficulte'], motParFr($b, 'ici')['progression']['difficile']], 'l’autre compte n’est pas touché');
    $d->enregistrerResultat($id, true, 'rappel');
    $p = $d->enregistrerResultat($id, true, 'production');
    egal(['acquis', '2026-10-03', 3], [$p['statut'], $p['prochaine_revision'], $p['difficulte']], 'acquis : revient dans 2 jours (au lieu de 7), toujours difficile');
    $d->fixerJour('2026-10-03');
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal(['acquis', 2, false, '2026-10-18'], [$p['statut'], $p['difficulte'], $p['difficile'], $p['prochaine_revision']],
        'rafraîchi : un échec de moins, plus difficile, délai normal (15 jours)');
    $d->fixerJour('2026-10-05');
    $p = $d->enregistrerResultat($id, true, 'rappel');
    egal(2, $p['difficulte'], 'réussi avant l’heure : pas de rafraîchissement, rien ne change');
    $p = $d->enregistrerResultat($id, false, 'production');
    egal(['a revoir', 3, true], [$p['statut'], $p['difficulte'], $p['difficile']], 'raté de nouveau : difficile de nouveau');
    $p = $d->definirStatut($id, 'acquis');
    egal(['2026-10-07', 3], [$p['prochaine_revision'], $p['difficulte']], 'remis « acquis » à la main : délai court, difficulté gardée');
});
essai('migration v9 → v10 : la difficulté part des échecs déjà comptés, bornée au seuil', function () {
    global $AMORCE;
    $chemin = cheminJetable();
    $pdo = Base::ouvrir($chemin);
    Amorcage::siBaseVide($pdo, $AMORCE);
    $d = compte($pdo, 'a@x.fr');
    [$m1, $m2] = $d->toutesLesDonnees()['mots'];
    for ($i = 0; $i < 5; $i++) {
        $d->enregistrerResultat($m1['id'], false);
    }
    $d->enregistrerResultat($m2['id'], false);
    $pdo->exec('ALTER TABLE progression DROP COLUMN difficulte');
    // la base d'avant v10 n'avait pas non plus les groupes (v11)
    $pdo->exec('DROP TABLE groupe_copie; DROP TABLE groupe_membre; DROP TABLE groupe_chapitre; DROP TABLE groupe');
    // ni la date de retour des kanjis (v12, BL-058)
    $pdo->exec('ALTER TABLE kanji_progression DROP COLUMN prochaine_revision; ALTER TABLE kanji_progression DROP COLUMN rafraichissements');
    // ni la phrase d'exemple (v13, BL-049)
    $pdo->exec('ALTER TABLE mot DROP COLUMN exemple; ALTER TABLE mot DROP COLUMN exemple_fr');
    // ni le compte des mots nouveaux (v16, BL-070)
    $pdo->exec('ALTER TABLE activite_jour DROP COLUMN nb_nouveaux');
    // ni les notes d'interro (v17, BL-071)
    $pdo->exec('DROP TABLE interro');
    $pdo->exec('PRAGMA user_version = 9');
    $pdo = null;
    $d = compte(Base::ouvrir($chemin), 'a@x.fr');
    egal([3, true], [$d->lireMot($m1['id'])['progression']['difficulte'], $d->lireMot($m1['id'])['progression']['difficile']], 'cinq échecs : 3, difficile');
    egal([1, false], [$d->lireMot($m2['id'])['progression']['difficulte'], $d->lireMot($m2['id'])['progression']['difficile']], 'un échec : 1');
});
essai('série de jours (BL-011) : objectif atteint = jour tenu ; aujourd’hui ne casse rien ; un jour de repos par semaine ; par compte', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $id = motParFr($a, 'ici')['id'];
    $repondre = function (Depot $d, string $jour, int $n) use ($id) {
        $d->fixerJour($jour);
        for ($i = 0; $i < $n; $i++) {
            $d->enregistrerResultat($id, $i % 2 === 0, 'rappel'); // justes ou fausses : toutes comptent
        }
    };
    $a->fixerJour('2026-11-23'); // un lundi
    egal(['jours' => 0, 'aujourdhui' => 0, 'objectif' => 10, 'repos_pris' => false, 'nouveaux' => 0, 'nouveaux_max' => 10], $a->serieDesJours(), 'compte neuf');
    $repondre($a, '2026-11-23', 7);
    egal([0, 7], [$a->serieDesJours()['jours'], $a->serieDesJours()['aujourdhui']], '7 / 10 : pas encore tenu');
    $repondre($a, '2026-11-23', 3);
    egal(1, $a->serieDesJours()['jours'], '10 / 10 : un jour');
    $repondre($a, '2026-11-24', 10);
    $repondre($a, '2026-11-25', 4); // mercredi manqué : le jour de repos de la semaine
    $a->fixerJour('2026-11-26');
    egal(['jours' => 2, 'aujourdhui' => 0, 'objectif' => 10, 'repos_pris' => true, 'nouveaux' => 0, 'nouveaux_max' => 10], $a->serieDesJours(), 'jeudi matin : la journée en cours ne casse rien, mercredi pardonné');
    $repondre($a, '2026-11-26', 10);
    $a->fixerJour('2026-11-28'); // vendredi manqué aussi : second repos de la semaine
    egal(1, $a->serieDesJours()['jours'], 'samedi : vendredi est le repos, mercredi un 2e manque de la semaine : la série repart de jeudi');
    $repondre($a, '2026-11-29', 10); // dimanche
    $repondre($a, '2026-11-30', 10); // lundi : nouvelle semaine
    egal(['jours' => 2, 'aujourdhui' => 10, 'objectif' => 10, 'repos_pris' => false, 'nouveaux' => 0, 'nouveaux_max' => 10], $a->serieDesJours(), 'lundi : samedi manqué = repos (semaine passée), vendredi en est le 2e manque, arrête');
    $a->ecrirePreference('objectif_jour', 5);
    $a->fixerJour('2026-11-30');
    egal([5, 2], [$a->serieDesJours()['objectif'], $a->serieDesJours()['jours']], 'objectif réglable par préférence');
    $a->ecrirePreference('objectif_jour', 4);
    $a->fixerJour('2026-11-26');
    egal([4, false], [$a->serieDesJours()['jours'], $a->serieDesJours()['repos_pris']], 'l’objectif vaut aussi pour les jours passés : mercredi (4 réponses) devient tenu');
    $a->ecrirePreference('objectif_jour', 'n’importe quoi');
    egal(10, $a->serieDesJours()['objectif'], 'objectif illisible : 10');
    $b->fixerJour('2026-11-30');
    egal(['jours' => 0, 'aujourdhui' => 0, 'objectif' => 10, 'repos_pris' => false, 'nouveaux' => 0, 'nouveaux_max' => 10], $b->serieDesJours(), 'l’autre compte n’est pas touché');
    egal(true, isset($a->toutesLesDonnees()['serie']['jours']), 'la série arrive avec les données');
});
essai('mon année (BL-072) : jours, plus longue suite, mots acquis, chapitre et kanji ; janvier = l’année finie ; par compte', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    // derniere_revision est la vraie date (UTC) : le bilan porte sur l'année réelle.
    $y = (int) gmdate('Y');
    $ici = motParFr($a, 'ici');
    $chat = motParFr($a, 'chat')['id'];
    $repondre = function (string $jour, int $id, bool $juste) use ($a) {
        $a->fixerJour($jour);
        $a->enregistrerResultat($id, $juste, 'rappel');
    };
    $repondre(($y - 1) . '-12-31', $chat, false); // l'année d'avant : au calendrier, pas au bilan
    foreach (["$y-03-01", "$y-03-02", "$y-03-03", "$y-03-05"] as $jour) {
        $repondre($jour, $ici['id'], true);
    }
    $repondre("$y-03-05", $ici['id'], false);
    $a->enregistrerKanji('水', 'sens', false);
    $a->enregistrerKanji('水', 'sens', false);
    $a->enregistrerKanji('火', 'sens', false);
    $a->fixerJour("$y-06-15");
    $r = $a->monAnnee();
    egal([$y, "$y-06-15"], [$r['annee'], $r['au']], 'l’année en cours');
    egal(1, $r['jours'][($y - 1) . '-12-31'] ?? null, 'le calendrier couvre les douze derniers mois');
    egal(2, $r['jours']["$y-03-05"], 'réponses du jour');
    $bilan = $r['bilan'];
    egal([4, 5, 3], [$bilan['jours_actifs'], $bilan['reponses'], $bilan['plus_longue_serie']], 'jours actifs, réponses, plus longue suite (1er → 3 mars)');
    egal(true, in_array($bilan['chapitre']['id'] ?? '', $ici['chapitres'], true) && strpos($bilan['chapitre']['id'], 'mes_mots') !== 0, 'un chapitre du mot, jamais « Mes mots »');
    egal(['kanji' => '水', 'echecs' => 2], $bilan['kanji'], 'le kanji le plus raté');
    // Un chapitre de B qui contient le même mot du cours ne remonte jamais chez A (règle 9).
    $b->creerChapitre('aaa_de_b', 'Personnel', ['chap:' . $bilan['chapitre']['id']]);
    $chapA = $a->monAnnee()['bilan']['chapitre']['id'] ?? '';
    egal(true, in_array($chapA, $ici['chapitres'], true), 'le chapitre de B n’entre pas dans le bilan de A : ' . $chapA);
    $a->definirStatut($chat, 'acquis');
    egal(1, $a->monAnnee()['bilan']['mots_acquis'], 'un mot acquis dans l’année');
    $a->fixerJour(($y + 1) . '-01-10');
    egal([$y, "$y-01-01"], [$a->monAnnee()['annee'], $a->monAnnee()['du']], 'en janvier : l’année qui vient de finir, calendrier depuis son 1er janvier');
    $b->fixerJour("$y-06-15");
    egal(['jours' => [], 'jours_actifs' => 0, 'chapitre' => null, 'kanji' => null, 'mots_acquis' => 0],
        ['jours' => $b->monAnnee()['jours'], 'jours_actifs' => $b->monAnnee()['bilan']['jours_actifs'], 'chapitre' => $b->monAnnee()['bilan']['chapitre'],
         'kanji' => $b->monAnnee()['bilan']['kanji'], 'mots_acquis' => $b->monAnnee()['bilan']['mots_acquis']], 'l’autre compte ne voit rien du premier');
});
essai('mots nouveaux par jour (BL-070) : comptés au serveur, une fois par mot découvert ; plafond réglable ; par compte ; gardés par la sauvegarde', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $ici = motParFr($a, 'ici')['id'];
    $chat = motParFr($a, 'chat')['id'];
    $a->fixerJour('2026-12-03');
    $a->enregistrerResultat($ici, true, 'reconnaissance'); // découvert : « non acquis » → « en cours »
    $a->enregistrerResultat($ici, true, 'rappel');         // déjà vu : ne compte plus
    $a->enregistrerResultat($chat, false, 'rappel');       // un échec découvre aussi le mot
    $a->enregistrerResultat($chat, true, 'rappel');
    egal([4, 2, 10], [$a->serieDesJours()['aujourdhui'], $a->serieDesJours()['nouveaux'], $a->serieDesJours()['nouveaux_max']], 'quatre réponses, deux mots découverts, plafond par défaut');
    $a->definirStatut($ici, 'non acquis'); // remis à zéro à la main…
    $a->enregistrerResultat($ici, true, 'rappel');
    egal(3, $a->serieDesJours()['nouveaux'], '… il se redécouvre');
    $a->fixerJour('2026-12-04');
    egal(0, $a->serieDesJours()['nouveaux'], 'le lendemain : le compte repart de zéro');
    $a->ecrirePreference('nouveaux_jour', 0);
    egal(0, $a->serieDesJours()['nouveaux_max'], 'zéro permis : aucun mot nouveau');
    $a->ecrirePreference('nouveaux_jour', 9999);
    egal(Depot::NOUVEAUX_JOUR_MAX, $a->serieDesJours()['nouveaux_max'], 'borné');
    $a->ecrirePreference('nouveaux_jour', 'n’importe quoi');
    egal(10, $a->serieDesJours()['nouveaux_max'], 'illisible : 10');
    $a->ecrirePreference('nouveaux_jour', 5);
    $b->fixerJour('2026-12-03');
    egal([0, 10], [$b->serieDesJours()['nouveaux'], $b->serieDesJours()['nouveaux_max']], 'l’autre compte n’est pas touché');
    $sauvegarde = $a->sauvegarde();
    $ligne = array_values(array_filter($sauvegarde['activite'], function ($l) { return $l['jour'] === '2026-12-03'; }))[0];
    egal(3, (int) $ligne['nb_nouveaux'], 'la sauvegarde complète garde le compte');
});
essai('fusion : « acquis » l’emporte, « à revoir » ne remplace que « non acquis »', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $a = motParFr($d, 'ici')['id'];
    $b = motParFr($d, 'là')['id'];
    $c = motParFr($d, 'là-bas')['id'];
    $d->enregistrerResultat($b, true);
    $d->enregistrerResultat($c, false);
    $compte = $d->fusionnerStatuts([
        ['mot_id' => $a, 'statut' => 'a revoir'],
        ['mot_id' => $b, 'statut' => 'a revoir'],
        ['mot_id' => $c, 'statut' => 'acquis'],
        ['mot_id' => 999999, 'statut' => 'acquis'],
    ]);
    egal(['acquis' => 1, 'en_cours' => 0, 'a_revoir' => 1, 'inchanges' => 2], $compte);
    egal(['a revoir', 'en cours', 'acquis'], [$d->lireMot($a)['progression']['statut'], $d->lireMot($b)['progression']['statut'], $d->lireMot($c)['progression']['statut']]);
});
essai('état manuel : refuse un état inconnu', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $id = motParFr($d, 'ici')['id'];
    egal('acquis', $d->definirStatut($id, 'acquis')['statut']);
    leve(function () use ($d, $id) { $d->definirStatut($id, 'su'); }, 'État inconnu');
});
essai('kana : compteurs par compte et par caractère ; refuse ce qui n’est pas un kana', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $a->enregistrerKana('か', true);
    $r = $a->enregistrerKana('か', false);
    egal([1, 1], [$r['nb_reussites'], $r['nb_echecs']]);
    $a->enregistrerKana('キャ', true);
    egal(['か', 'キャ'], array_keys($a->toutesLesDonnees()['kana']));
    egal([], $b->toutesLesDonnees()['kana']);
    leve(function () use ($a) { $a->enregistrerKana('水', true); }, "n'est pas un kana");
    leve(function () use ($a) { $a->enregistrerKana('', true); }, "n'est pas un kana");
});

essai('kanjis : acquis = sens ET lecture réussis deux fois de suite ; le choix ne compte pas ; un échec ne casse que sa facette', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $a->fixerJour('2026-10-26');
    egal('en cours', $a->enregistrerKanji('水', 'choix', true)['statut'], 'choix : en cours');
    $a->enregistrerKanji('水', 'sens', true);
    $r = $a->enregistrerKanji('水', 'sens', true);
    egal(['en cours', 2, 0], [$r['statut'], $r['serie_sens'], $r['serie_lecture']], 'le sens seul ne suffit pas');
    $a->enregistrerKanji('水', 'lecture', true);
    $r = $a->enregistrerKanji('水', 'lecture', false);
    egal(['a revoir', 2, 0, null], [$r['statut'], $r['serie_sens'], $r['serie_lecture'], $r['acquis_le']], 'échec de lecture : la série de sens reste');
    $a->enregistrerKanji('水', 'choix', true);
    $a->enregistrerKanji('水', 'lecture', true);
    $r = $a->enregistrerKanji('水', 'lecture', true);
    egal(['acquis', '2026-10-26', 7, 1], [$r['statut'], $r['acquis_le'], $r['nb_reussites'], $r['nb_echecs']], 'les deux séries à deux : acquis');
    egal('acquis', $a->enregistrerKanji('水', 'choix', true)['statut'], 'un choix ne fait pas redescendre');
    egal(['水'], array_keys((array) $a->toutesLesDonnees()['kanji']));
    egal([], (array) $b->toutesLesDonnees()['kanji'], 'par compte');
    leve(function () use ($a) { $a->enregistrerKanji('か', 'sens', true); }, "n'est pas un kanji");
    leve(function () use ($a) { $a->enregistrerKanji('水木', 'sens', true); }, "n'est pas un kanji");
    leve(function () use ($a) { $a->enregistrerKanji('水', 'dessin', true); }, 'inconnu');
});
essai('kanjis « à rafraîchir » (BL-058) : un acquis revient à sa date ; retrouvé, il s’éloigne (7, 15…) ; raté, il retombe', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $a->fixerJour('2026-11-01');
    foreach (['sens', 'sens', 'lecture', 'lecture'] as $ex) {
        $r = $a->enregistrerKanji('水', $ex, true);
    }
    egal(['acquis', 0, '2026-11-08'], [$r['statut'], $r['rafraichissements'], $r['prochaine_revision']], 'acquis : retour dans 7 jours');
    $a->fixerJour('2026-11-07');
    egal('acquis', $a->toutesLesDonnees()['kanji']->{'水'}['statut'], 'avant la date : acquis');
    $a->fixerJour('2026-11-08');
    egal('a rafraichir', $a->toutesLesDonnees()['kanji']->{'水'}['statut'], 'le jour venu : à rafraîchir (calculé)');
    egal('acquis', $pdo->query("SELECT statut FROM kanji_progression WHERE kanji = '水'")->fetchColumn(), 'jamais écrit en base');
    egal('a rafraichir', $a->enregistrerKanji('水', 'choix', true)['statut'], 'reconnu parmi quatre : toujours à rafraîchir');
    $r = $a->enregistrerKanji('水', 'lecture', true);
    egal(['acquis', 1, '2026-11-23'], [$r['statut'], $r['rafraichissements'], $r['prochaine_revision']], 'rafraîchi : 15 jours');
    $a->fixerJour('2026-11-10');
    egal([1, '2026-11-25'], array_values(array_intersect_key($a->enregistrerKanji('水', 'sens', true), ['rafraichissements' => 1, 'prochaine_revision' => 1])), 'retrouvé avant la date : s’éloigne, sans rafraîchissement de plus');
    $a->fixerJour('2026-11-25');
    $r = $a->enregistrerKanji('水', 'sens', false);
    egal(['a revoir', 0, null, null], [$r['statut'], $r['rafraichissements'], $r['prochaine_revision'], $r['acquis_le']], 'raté : à revoir, tout recommence');
    // Sauvegarde complète : la date suit ; une sauvegarde d'avant v12 en reçoit une.
    $a->fixerJour('2026-11-26');
    $a->enregistrerKanji('木', 'sens', true); $a->enregistrerKanji('木', 'sens', true);
    $a->enregistrerKanji('木', 'lecture', true); $a->enregistrerKanji('木', 'lecture', true);
    $pdo->exec("UPDATE kanji_progression SET derniere_revision = '2026-11-26 10:00:00' WHERE kanji = '木'");
    $sauvegarde = json_decode(json_encode($a->sauvegarde(), JSON_UNESCAPED_UNICODE), true);
    egal('2026-12-03', array_values(array_filter($sauvegarde['kanji'], function ($k) { return $k['kanji'] === '木'; }))[0]['prochaine_revision'], 'exportée');
    foreach ($sauvegarde['kanji'] as $i => $k) {
        unset($sauvegarde['kanji'][$i]['rafraichissements'], $sauvegarde['kanji'][$i]['prochaine_revision']);
    }
    $a->restaurer($sauvegarde);
    egal('2026-12-03', $pdo->query("SELECT prochaine_revision FROM kanji_progression WHERE kanji = '木'")->fetchColumn(), 'sauvegarde ancienne : 7 jours après la dernière révision');
});

echo "Chapitres\n";
essai('création peuplée : les mots sont RATTACHÉS (pas copiés), chapitre du compte', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $avant = (int) $pdo->query('SELECT COUNT(*) FROM mot')->fetchColumn();
    $r = $d->creerChapitre('révision lieux', 'Mes révisions', ['theme:lieu', 'chap:mois']);
    egal('révision_lieux@1', $r['id']);
    egal($avant, (int) $pdo->query('SELECT COUNT(*) FROM mot')->fetchColumn(), 'aucun mot créé');
    $ici = motParFr($d, 'ici');
    egal(true, in_array('révision_lieux@1', $ici['chapitres'], true) && in_array('vocabulaire_p_45', $ici['chapitres'], true));
    leve(function () use ($d) { $d->creerChapitre('révision_lieux', '', []); }, 'existe déjà', 409);
    leve(function () use ($d) { $d->creerChapitre('mois', '', []); }, 'existe déjà', 409);
});
essai('chapitre du cours : administrateur seulement', function () {
    $pdo = baseNeuve();
    $admin = compte($pdo, 'a@x.fr');
    $membre = compte($pdo, 'b@x.fr');
    leve(function () use ($membre) { $membre->creerChapitre('page 237', 'Vocabulaire', [], true); }, 'Réservé', 403);
    egal('page_237', $admin->creerChapitre('page 237', 'Vocabulaire', [], true)['id']);
    egal(['cours', false], [chapitre($membre, 'page_237')['origine'], chapitre($membre, 'page_237')['modifiable']]);
    leve(function () use ($membre) { $membre->supprimerChapitre('page_237'); }, 'appartient au cours', 403);
});
essai('renommage : les mots suivent (ON UPDATE CASCADE), la clé garde le compte', function () {
    $d = compte(baseNeuve(), 'a@x.fr');
    $nb = $d->creerChapitre('a', 'Personnel', ['chap:mois'])['nb_mots'];
    egal(['id' => 'les_mois@1'], $d->modifierChapitre('a@1', 'les mois', 'Temps & Nombres'));
    $c = chapitre($d, 'les_mois');
    egal([$nb, 'Temps & Nombres'], [$c['nb_mots'], $c['categorie']]);
    $d->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ']);
    leve(function () use ($d) { $d->modifierChapitre('mes_mots@1', 'autre', null); }, 'ne se renomme pas');
    leve(function () use ($d) { $d->supprimerChapitre('mes_mots@1'); }, 'ne se supprime pas');
    leve(function () use ($d) { $d->creerChapitre('Mes mots', 'Personnel', []); }, 'existe déjà', 409);
});
essai('deux chapitres d’un compte ne diffèrent pas que par la casse, accents compris (BL-059)', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    egal('Animaux@1', $d->creerChapitre('Animaux', 'Personnel', [])['id']);
    leve(function () use ($d) { $d->creerChapitre('animaux', 'Personnel', []); }, 'existe déjà', 409);
    egal('animaux@2', compte($pdo, 'b@x.fr')->creerChapitre('animaux', 'Personnel', [])['id'], 'le chapitre d’un autre compte ne gêne pas');
    $d->creerChapitre('Été', 'Personnel', []);
    leve(function () use ($d) { $d->creerChapitre('été', 'Personnel', []); }, 'existe déjà', 409);
    leve(function () use ($d) { $d->creerChapitre('MOIS', 'Personnel', []); }, 'existe déjà', 409);
    leve(function () use ($d) { $d->modifierChapitre('Été@1', 'ANIMAUX', null); }, 'existe déjà', 409);
    egal(['id' => 'animaux@1'], $d->modifierChapitre('Animaux@1', 'animaux', null), 'changer la casse de son propre nom');
    $r = $d->importerMots([['fr' => 'tapir', 'kana' => 'バク']], 'ajouter', [], 'perso', [], 'ANIMAUX');
    egal('animaux@1', $r['chapitre'], 'l’import vise le chapitre existant');
    $r = $d->importerMots([['fr' => 'okapi', 'kana' => 'オカピ', 'chapitres' => ['été']]], 'ajouter');
    egal(true, in_array('Été@1', motParFr($d, 'okapi')['chapitres'], true), 'chapitre désigné par son nom, autre casse');
    egal(1, (int) $pdo->query("SELECT COUNT(*) FROM chapitre WHERE proprietaire_id = 1 AND nom IN ('animaux', 'Animaux', 'ANIMAUX')")->fetchColumn());
    // Un doublon d’avant BL-059 : le nom exact l’emporte.
    $pdo->prepare("INSERT INTO chapitre (id, nom, categorie_id, ordre, origine, proprietaire_id) SELECT ?, ?, categorie_id, 99, 'perso', 1 FROM chapitre WHERE id = ?")
        ->execute(['Animaux@1', 'Animaux', 'animaux@1']);
    $r = $d->importerMots([['fr' => 'gnou', 'kana' => 'ヌー']], 'ajouter', [], 'perso', [], 'Animaux');
    egal('Animaux@1', $r['chapitre']);
});
essai('suppression d’un chapitre du compte : aucun mot ne disparaît (ses mots restent dans « Mes mots »)', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $d->creerChapitre('liste', 'Personnel', ['chap:mois']);
    $seul = $d->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['liste']]);
    egal(['mots_supprimes' => 0, 'mots_detaches' => 13], $d->supprimerChapitre('liste@1'));
    egal(['mes_mots@1'], $d->lireMot($seul['id'])['chapitres'], 'le mot est resté dans « Mes mots »');
    egal(12, count(array_filter($d->toutesLesDonnees()['mots'], function ($m) { return in_array('mois', $m['chapitres'], true); })), 'les mois du cours restent');
});

echo "Import\n";
essai('import v1 : format brut ([""], « statut ») accepté, copies du cours fusionnées', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $avant = (int) $pdo->query('SELECT COUNT(*) FROM mot')->fetchColumn();
    $r = $d->importerMots([
        ['fr' => ['ici'], 'jp_romaji' => ['koko'], 'jp_kanji' => [''], 'jp_kana' => ['ここ'], 'context' => '', 'thematiques' => ['lieu', 'nouveau thème'], 'chapitres' => ['mes_lieux', 'vocabulaire_p_45'], 'statut' => 'non acquis'],
        ['fr' => ['ornithorynque'], 'jp_romaji' => ['kamonohashi'], 'jp_kanji' => [''], 'jp_kana' => ['カモノハシ'], 'context' => 'N/A', 'thematiques' => ['animal'], 'chapitres' => ['mes_animaux@7']],
        ['fr' => [''], 'jp_kana' => ['ねこ']],
        'pas un objet',
    ], 'ajouter', ['mes_lieux' => 'Mes révisions']);
    egal(['crees' => 1, 'fusionnes' => 1, 'ignores' => 2, 'chapitre' => null], $r);
    egal($avant + 1, (int) $pdo->query('SELECT COUNT(*) FROM mot')->fetchColumn());
    $ici = motParFr($d, 'ici');
    egal(true, in_array('mes_lieux@1', $ici['chapitres'], true));
    egal(false, in_array('nouveau thème', $ici['thematiques'], true), 'pas de thème ajouté à un mot du cours');
    egal('Mes révisions', chapitre($d, 'mes_lieux')['categorie']);
    egal(['mes_animaux@1', 'mes_mots@1'], motParFr($d, 'ornithorynque')['chapitres'], 'le suffixe d’un autre compte est retiré ; « Mes mots » imposé');
});
essai('import par un membre : ne touche pas au cours', function () {
    $pdo = baseNeuve();
    compte($pdo, 'a@x.fr');
    $membre = compte($pdo, 'b@x.fr');
    $membre->importerMots([['fr' => 'ici', 'jp_kana' => 'ここ', 'chapitres' => ['mois']]], 'ajouter');
    egal(0, (int) $pdo->query("SELECT COUNT(*) FROM mot_chapitre mc JOIN mot m ON m.id = mc.mot_id WHERE mc.chapitre_id = 'mois' AND m.fr = '[\"ici\"]'")->fetchColumn());
    leve(function () use ($membre) { $membre->importerMots([['fr' => 'gare', 'jp_kana' => 'えき']], 'ajouter', [], 'cours'); }, 'Réservé', 403);
});
essai('import dans le cours (administrateur) : visible par tous les comptes', function () {
    $pdo = baseNeuve();
    $admin = compte($pdo, 'a@x.fr');
    $membre = compte($pdo, 'b@x.fr');
    $r = $admin->importerMots([['fr' => 'téléphérique', 'jp_kana' => 'ロープウェー', 'chapitres' => ['vocabulaire_p_237']]], 'ajouter', ['vocabulaire_p_237' => 'Vocabulaire'], 'cours');
    egal(1, $r['crees']);
    $gare = motParFr($membre, 'téléphérique');
    egal(['cours', ['vocabulaire_p_237']], [$gare['origine'], $gare['chapitres']]);
    leve(function () use ($admin) { $admin->importerMots([], 'ecraser', [], 'cours'); }, 'Écraser');
});
essai('import « écraser » : vide les mots du compte, garde le cours et les autres comptes', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->enregistrerMot(['fr' => 'mot de b', 'jp_kana' => 'び']);
    $a->importerMots([['fr' => 'ornithorynque', 'jp_kana' => 'カモノハシ'], ['fr' => 'ici', 'jp_kana' => 'ここ', 'chapitres' => ['perso2']]], 'ajouter');
    egal(['crees' => 1, 'fusionnes' => 0, 'ignores' => 0, 'chapitre' => null], $a->importerMots([['fr' => 'axolotl', 'jp_kana' => 'ウーパールーパー']], 'ecraser'));
    egal(1, (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id = 1')->fetchColumn());
    egal(1, (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id = 2')->fetchColumn(), 'b intact');
    egal(false, in_array('perso2@1', motParFr($a, 'ici')['chapitres'], true));
});

echo "Mes mots, gestion des chapitres, préférences\n";
essai('« Mes mots » imposé : un mot du compte y reste même si le navigateur l’omet (F12)', function () {
    $pdo = baseNeuve();
    $d = compte($pdo, 'a@x.fr');
    $m = $d->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    egal(['animaux@1', 'mes_mots@1'], $m['chapitres']);
    $m = $d->enregistrerMot(['id' => $m['id'], 'fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux@1']]);
    egal(['animaux@1', 'mes_mots@1'], $m['chapitres'], 'modification sans « Mes mots » : il revient');
    $cours = motParFr($d, 'ici');
    $d->enregistrerMot(['id' => $cours['id'], 'fr' => $cours['fr'], 'jp_kana' => $cours['jp_kana'], 'chapitres' => $cours['chapitres']]);
    egal(false, in_array('mes_mots@1', motParFr($d, 'ici')['chapitres'], true), 'un mot du cours n’est pas forcé dans « Mes mots »');
    egal('mes_mots@1', $d->cleMesMots());
    egal(['id' => 'mes_mots@1', 'nom' => 'mes_mots', 'ordre' => 0, 'origine' => 'perso', 'categorie' => 'Personnel', 'modifiable' => true],
        array_diff_key(chapitre($d, 'mes_mots'), ['nb_mots' => 0, 'publication' => 0, 'interro' => 0]), 'chaque compte a son « Mes mots »');
});
essai('import vers des chapitres choisis + un nouveau chapitre ; « Mes mots » toujours ; cibles d’autrui refusées', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->creerChapitre('animaux', 'Personnel', []);
    $r = $b->importerMots([
        ['fr' => 'Bulbizarre', 'kana' => 'フシギダネ', 'romaji' => ['Fushigidane'], 'kanji' => [], 'contexte' => 'n° 1', 'themes' => ['pokémon']],
        ['fr' => ['ici'], 'jp_kana' => ['ここ']],
    ], 'ajouter', [], 'perso', ['animaux@2'], 'Pokémon 1G');
    egal(['crees' => 1, 'fusionnes' => 1, 'ignores' => 0, 'chapitre' => 'Pokémon_1G@2'], $r);
    $bulbi = motParFr($b, 'Bulbizarre');
    egal([['フシギダネ'], ['Fushigidane'], 'n° 1', ['pokémon']], [$bulbi['jp_kana'], $bulbi['jp_romaji'], $bulbi['context'], $bulbi['thematiques']], 'noms « humains » compris');
    $chaps = $bulbi['chapitres'];
    sort($chaps);
    egal(['Pokémon_1G@2', 'animaux@2', 'mes_mots@2'], $chaps);
    egal(true, in_array('Pokémon_1G@2', motParFr($b, 'ici')['chapitres'], true), 'un mot du cours déjà présent est rangé aussi');
    leve(function () use ($b) { $b->importerMots([['fr' => 'x', 'jp_kana' => 'え']], 'ajouter', [], 'perso', ['vocabulaire_p_45']); }, 'vos chapitres', 403);
    leve(function () use ($b) { $b->importerMots([['fr' => 'x', 'jp_kana' => 'え']], 'ajouter', [], 'perso', ['mes_mots@1']); }, "n'existe pas", 404);
    egal('mes_mots@2', $b->importerMots([['fr' => 'y', 'jp_kana' => 'わ']], 'ajouter', [], 'perso', [], 'Mes mots')['chapitre'], '« Mes mots » tapé comme nouveau chapitre = le sien');
    $r = $a->importerMots([['fr' => 'monorail', 'jp_kana' => 'モノレール'], ['fr' => 'funiculaire', 'jp_kana' => 'ケーブルカー']], 'ajouter', [], 'cours', [], 'page 237');
    egal(['page_237'], motParFr($b, 'funiculaire')['chapitres'], 'import dans le cours, nouveau chapitre du cours');
    egal(0, $a->importerMots([['fr' => 'orphelin', 'jp_kana' => 'ん']], 'ajouter', [], 'cours')['crees'], 'sur le cours, un mot sans chapitre est ignoré');
});
essai('gestion : ajouter et retirer des mots d’un chapitre ; un mot du compte ne quitte pas « Mes mots »', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->creerChapitre('revoir', 'Personnel', []);
    $mien = $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ']);
    $deA = $a->enregistrerMot(['fr' => 'secret', 'jp_kana' => 'ひみつ']);
    $mois = array_values(array_map(function ($m) { return $m['id']; }, array_filter($b->toutesLesDonnees()['mots'], function ($m) { return in_array('mois', $m['chapitres'], true); })));
    $r = $b->ajouterMotsAuChapitre('revoir@2', array_merge($mois, [$mien['id'], $deA['id'], $mois[0]]));
    egal(['ajoutes' => 13, 'deja' => 0, 'refuses' => 1], $r, 'les 12 mois + le mien ; le mot de a est invisible');
    egal(['ajoutes' => 0, 'deja' => 13, 'refuses' => 0], $b->ajouterMotsAuChapitre('revoir@2', array_merge($mois, [$mien['id']])), 'rien en double');
    egal(['retires' => 12, 'gardes' => 0], $b->retirerMotsDuChapitre('revoir@2', $mois));
    egal(['mes_mots@2', 'revoir@2'], $b->lireMot($mien['id'])['chapitres']);
    egal(['retires' => 0, 'gardes' => 1], $b->retirerMotsDuChapitre('mes_mots@2', [$mien['id']]), 'gardé dans « Mes mots »');
    $b->ajouterMotsAuChapitre('mes_mots@2', [$mois[0]]);
    egal(['retires' => 1, 'gardes' => 0], $b->retirerMotsDuChapitre('mes_mots@2', [$mois[0]]), 'un mot du cours, lui, en sort');
    leve(function () use ($b, $mois) { $b->ajouterMotsAuChapitre('mois', $mois); }, 'appartient au cours', 403);
    leve(function () use ($b, $mois) { $b->ajouterMotsAuChapitre('mes_mots@1', $mois); }, "n'existe pas", 404);
    egal(['ajoutes' => 0, 'deja' => 0, 'refuses' => 1], $a->ajouterMotsAuChapitre('mois', [$deA['id']]), 'un mot du compte n’entre pas dans un chapitre du cours');
    leve(function () use ($b) { $b->ajouterMotsAuChapitre('revoir@2', range(1, Depot::MAX_LOT + 1)); }, 'Trop de mots');
});
essai('préférences : par compte, liste blanche, taille bornée, null efface', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $a->ecrirePreference('chapitres_coches', ['vocabulaire_p_45' => false]);
    $a->ecrirePreference('theme', 'sombre');
    $a->ecrirePreference('theme', 'clair');
    egal(['chapitres_coches' => ['vocabulaire_p_45' => false], 'theme' => 'clair'], (array) $a->toutesLesDonnees()['preferences']);
    egal('{}', json_encode($b->toutesLesDonnees()['preferences']), 'rien chez b, et un objet JSON vide');
    leve(function () use ($a) { $a->ecrirePreference('nimporte', 1); }, 'Préférence inconnue');
    leve(function () use ($a) { $a->ecrirePreference('filtres', str_repeat('x', Depot::TAILLE_MAX_PREFERENCE)); }, 'trop volumineuse');
    $a->ecrirePreference('theme', null);
    egal(['chapitres_coches'], array_keys((array) $a->toutesLesDonnees()['preferences']));
});

echo "Bibliothèque de chapitres partagés (BL-013)\n";
essai('publier : seulement ses chapitres, ni « Mes mots », ni le cours, ni vide ; republier met à jour ; champs bornés', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $b->creerChapitre('vide', 'Personnel', []);
    leve(function () use ($b) { $b->publierChapitre('mois', '', ''); }, 'déjà communs');
    leve(function () use ($b) { $b->publierChapitre('mes_mots@2', '', ''); }, 'ne se publie pas');
    leve(function () use ($b) { $b->publierChapitre('vide@2', '', ''); }, 'est vide');
    leve(function () use ($a) { $a->publierChapitre('animaux@2', '', ''); }, "n'existe pas", 404);
    leve(function () use ($b) { $b->publierChapitre('animaux@2', '<b>', ''); }, 'non admis');
    leve(function () use ($b) { $b->publierChapitre('animaux@2', str_repeat('x', Depot::LONGUEUR_PUBLICATION + 1), ''); }, 'caractères au plus');
    $p = $b->publierChapitre('animaux@2', '  Minna   no Nihongo ', '12');
    egal(['Minna no Nihongo', '12'], [$p['manuel'], $p['lecon']]);
    egal($p['id'], $b->publierChapitre('animaux@2', 'Genki', '3')['id'], 'republier = même publication');
    egal(['id' => $p['id'], 'manuel' => 'Genki', 'lecon' => '3', 'nb_copies' => 0], chapitre($b, 'animaux')['publication'], 'visible dans ses données');
    egal(null, chapitre($a, 'mois')['publication']);
});
essai('bibliothèque : tout compte la voit (pseudo, jamais l’adresse) ; copie = nouveau chapitre et nouveaux mots du compte ; l’auteur n’est pas touché', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $c = compte($pdo, 'c@x.fr');
    $mois = motParFr($b, 'ici');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'thematiques' => ['animaux'], 'chapitres' => ['animaux']]);
    $b->enregistrerMot(['fr' => 'axolotl', 'jp_kana' => 'ウーパールーパー', 'chapitres' => ['animaux']]);
    $b->ajouterMotsAuChapitre('animaux@2', [$mois['id']]);
    $b->enregistrerResultat(motParFr($b, 'platypus')['id'], true, 'rappel');
    $pub = $b->publierChapitre('animaux@2', 'Genki', '3')['id'];
    $liste = $a->listerPublications()['publications'];
    egal(1, count($liste));
    egal(['animaux', null, 3, false, true], [$liste[0]['nom'], $liste[0]['auteur'], $liste[0]['nb_mots'], $liste[0]['mienne'], $liste[0]['retirable']], 'vu par l’administrateur');
    egal(['fr' => 'platypus', 'jp' => 'カモノハシ'], $liste[0]['apercu'][0]);
    egal(false, strpos(json_encode($liste), 'b@x.fr'), 'pas d’adresse');
    Comptes::modifierPseudo($pdo, 2, 'Bébert');
    egal(['Bébert', false], [$c->listerPublications()['publications'][0]['auteur'], $c->listerPublications()['publications'][0]['retirable']]);
    // c a déjà un « animaux » et un axolotl identique : nom suivant, mot repris.
    $c->enregistrerMot(['fr' => 'axolotl', 'jp_kana' => 'ウーパールーパー', 'chapitres' => ['animaux']]);
    $r = $c->copierPublication($pub);
    egal(['id' => 'animaux_2@3', 'nb_mots' => 3, 'crees' => 1, 'repris' => 1], $r);
    $copie = motParFr($c, 'platypus');
    egal(true, $copie['id'] !== motParFr($b, 'platypus')['id'], 'un NOUVEAU mot');
    egal([['mes_mots@3', 'animaux_2@3'], ['animaux'], 'non acquis', 'perso'], [$copie['chapitres'], $copie['thematiques'], $copie['progression']['statut'], $copie['origine']]);
    egal(true, in_array('animaux_2@3', motParFr($c, 'ici')['chapitres'], true), 'mot du cours rangé tel quel');
    egal(false, in_array('mes_mots@3', motParFr($c, 'ici')['chapitres'], true), 'un mot du cours n’entre pas dans « Mes mots »');
    egal(['animaux@2', 'mes_mots@2'], motParFr($b, 'platypus')['chapitres'], 'l’auteur n’est pas touché');
    // la copie appartient à c : b ne la voit ni ne la modifie
    leve(function () use ($b, $copie) { $b->supprimerMot($copie['id']); }, "n'existe pas", 404);
    egal(1, $a->listerPublications()['publications'][0]['nb_copies']);
    leve(function () use ($b, $pub) { $b->copierPublication($pub); }, 'votre chapitre', 409);
    leve(function () use ($c) { $c->copierPublication(999); }, 'n’existe pas', 404);
});
essai('retrait : l’auteur ou un administrateur ; la publication suit le chapitre (renommé, supprimé) et le compte', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $c = compte($pdo, 'c@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $pub = $b->publierChapitre('animaux@2', '', '')['id'];
    leve(function () use ($c, $pub) { $c->retirerPublication($pub); }, 'Seuls son auteur', 403);
    egal(['id' => $pub, 'retiree' => true], $a->retirerPublication($pub), 'administrateur');
    egal([], $c->listerPublications()['publications']);
    $pub = $b->publierChapitre('animaux@2', '', '')['id'];
    $b->retirerPublication($pub);
    $b->publierChapitre('animaux@2', '', '');
    $b->modifierChapitre('animaux@2', 'bêtes', null);
    egal('bêtes', $c->listerPublications()['publications'][0]['nom'], 'renommé : ON UPDATE CASCADE');
    $b->supprimerChapitre('bêtes@2');
    egal([], $c->listerPublications()['publications'], 'chapitre supprimé : ON DELETE CASCADE');
    $b->enregistrerMot(['fr' => 'loutre', 'jp_kana' => 'カワウソ', 'chapitres' => ['rivière']]);
    $b->publierChapitre('rivière@2', '', '');
    $b->supprimerMonCompte();
    egal([], $c->listerPublications()['publications'], 'compte supprimé');
});

echo "Groupes d'un professeur ou d'une association (BL-017)\n";
essai('groupe : créer (code de 8 caractères), choisir ses chapitres ou ceux du cours, jamais « Mes mots » ni ceux d’un autre ; réservé au responsable', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $c = compte($pdo, 'c@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $c->enregistrerMot(['fr' => 'loutre', 'jp_kana' => 'カワウソ', 'chapitres' => ['rivière']]);
    leve(function () use ($b) { $b->creerGroupe('  '); }, 'Donnez un nom');
    leve(function () use ($b) { $b->creerGroupe('<b>classe</b>'); }, 'non admis');
    $g = $b->creerGroupe('  Classe   de 2nde ');
    egal('Classe de 2nde', $g['nom']);
    egal(1, preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $g['code']), 'code lisible : ' . $g['code']);
    leve(function () use ($b, $g) { $b->definirChapitresGroupe($g['id'], ['mes_mots@2']); }, 'ne se donne pas');
    leve(function () use ($b, $g) { $b->definirChapitresGroupe($g['id'], ['rivière@3']); }, "n'existe pas", 404);
    leve(function () use ($c, $g) { $c->definirChapitresGroupe($g['id'], ['rivière@3']); }, 'n’existe pas', 404);
    leve(function () use ($c, $g) { $c->changerCodeGroupe($g['id']); }, 'n’existe pas', 404);
    egal(['animaux@2', 'mois'], $b->definirChapitresGroupe($g['id'], ['animaux@2', 'mois', 'animaux@2'])['chapitres']);
    egal(['mois'], $b->definirChapitresGroupe($g['id'], ['mois'])['chapitres'], 'la liste remplace la précédente');
    $l = $b->listerGroupes();
    egal([1, 'Classe de 2nde', 0, ['mois']], [count($l['diriges']), $l['diriges'][0]['nom'], $l['diriges'][0]['nb_membres'], array_column($l['diriges'][0]['chapitres'], 'id')]);
    egal(['diriges' => [], 'suivis' => []], $c->listerGroupes(), 'un autre compte ne voit rien');
    $nouveau = $b->changerCodeGroupe($g['id'])['code'];
    egal(true, $nouveau !== $g['code']);
    leve(function () use ($c, $g) { $c->supprimerGroupe($g['id']); }, 'Seuls son responsable', 403);
    egal(['id' => $g['id'], 'supprime' => true], $a->supprimerGroupe($g['id']), 'administrateur');
    egal([], $b->listerGroupes()['diriges']);
});
essai('groupe : entrer le code = recevoir une COPIE des chapitres ; les nouveaux arrivent au chargement ; une copie supprimée ne revient pas', function () {
    $pdo = baseNeuve();
    compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $c = compte($pdo, 'c@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $b->enregistrerMot(['fr' => 'loutre', 'jp_kana' => 'カワウソ', 'chapitres' => ['rivière']]);
    $b->ajouterMotsAuChapitre('animaux@2', [motParFr($b, 'ici')['id']]);
    $g = $b->creerGroupe('Club manga');
    $b->definirChapitresGroupe($g['id'], ['animaux@2']);
    leve(function () use ($c) { $c->rejoindreGroupe('ZZZZZZZZ'); }, 'Aucun groupe', 404);
    leve(function () use ($c) { $c->rejoindreGroupe(''); }, 'Aucun groupe', 404);
    leve(function () use ($b, $g) { $b->rejoindreGroupe($g['code']); }, 'votre groupe', 409);
    // tapé en minuscules, avec un tiret : accepté
    $code = strtolower(substr($g['code'], 0, 4) . '-' . substr($g['code'], 4));
    egal(['id' => $g['id'], 'nom' => 'Club manga', 'chapitres_recus' => ['animaux@3']], $c->rejoindreGroupe($code));
    $copie = motParFr($c, 'platypus');
    egal(true, $copie['id'] !== motParFr($b, 'platypus')['id'], 'un NOUVEAU mot, du compte');
    egal(['mes_mots@3', 'animaux@3'], $copie['chapitres']);
    egal(true, in_array('animaux@3', motParFr($c, 'ici')['chapitres'], true), 'mot du cours rangé tel quel');
    egal([], $c->rejoindreGroupe($g['code'])['chapitres_recus'], 'rejoindre deux fois ne redonne rien');
    // le responsable ajoute un chapitre : il arrive au prochain chargement
    $b->definirChapitresGroupe($g['id'], ['animaux@2', 'rivière@2']);
    egal(1, chapitre($c, 'rivière')['nb_mots'], 'reçu au chargement');
    // le membre supprime sa copie : elle ne revient pas
    $c->supprimerChapitre('animaux@3');
    $c->toutesLesDonnees();
    egal(null, chapitre($c, 'animaux'));
    $suivi = $c->listerGroupes()['suivis'][0];
    egal(['Club manga', null], [$suivi['nom'], $suivi['responsable']]);
    egal([['nom' => 'animaux', 'copie' => null], ['nom' => 'rivière', 'copie' => 'rivière@3']], $suivi['chapitres']);
    egal(false, strpos(json_encode($suivi), 'b@x.fr'), 'pas d’adresse du responsable');
    Comptes::modifierPseudo($pdo, 2, 'Mme Tanaka');
    egal('Mme Tanaka', $c->listerGroupes()['suivis'][0]['responsable']);
    // quitter : les copies restent
    egal(['id' => $g['id'], 'quitte' => true], $c->quitterGroupe($g['id']));
    egal([], $c->listerGroupes()['suivis']);
    egal(1, chapitre($c, 'rivière')['nb_mots'], 'les chapitres reçus restent');
    egal(0, $b->listerGroupes()['diriges'][0]['nb_membres']);
});
essai('groupe : le bilan du responsable compte les mots acquis par chapitre, en somme, sans nom ; suit le renommage et la suppression', function () {
    $pdo = baseNeuve();
    compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $c = compte($pdo, 'c@x.fr');
    $d = compte($pdo, 'd@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    $b->enregistrerMot(['fr' => 'axolotl', 'jp_kana' => 'ウーパールーパー', 'chapitres' => ['animaux']]);
    $g = $b->creerGroupe('Classe');
    $b->definirChapitresGroupe($g['id'], ['animaux@2']);
    $c->rejoindreGroupe($g['code']);
    $d->rejoindreGroupe($g['code']);
    $id = motParFr($c, 'platypus')['id'];
    $c->enregistrerResultat($id, true, 'rappel');
    $c->enregistrerResultat($id, true, 'rappel');
    egal('acquis', motParFr($c, 'platypus')['progression']['statut']);
    $d->enregistrerResultat(motParFr($d, 'axolotl')['id'], true, 'rappel'); // en cours : pas acquis
    // la progression du responsable ne compte pas
    $b->definirStatut(motParFr($b, 'platypus')['id'], 'acquis');
    $groupe = $b->listerGroupes()['diriges'][0];
    egal(2, $groupe['nb_membres']);
    egal([['id' => 'animaux@2', 'nom' => 'animaux', 'nb_mots' => 2, 'membres' => 2, 'mots' => 4, 'acquis' => 1, 'interros' => [], 'moyenne' => null]], $groupe['chapitres']);
    egal(false, strpos(json_encode($groupe), 'c@x.fr'), 'aucun membre nommé');
    $b->modifierChapitre('animaux@2', 'bêtes', null);
    egal('bêtes@2', $b->listerGroupes()['diriges'][0]['chapitres'][0]['id'], 'renommé : ON UPDATE CASCADE');
    egal(1, $b->listerGroupes()['diriges'][0]['chapitres'][0]['acquis'], 'le bilan suit le renommage');
    $d->supprimerMonCompte();
    $ch = $b->listerGroupes()['diriges'][0];
    egal([1, 1, 2], [$ch['nb_membres'], $ch['chapitres'][0]['membres'], $ch['chapitres'][0]['mots']], 'membre supprimé');
    $b->supprimerChapitre('bêtes@2');
    egal([], $b->listerGroupes()['diriges'][0]['chapitres'], 'chapitre supprimé : ON DELETE CASCADE');
    egal(2, chapitre($c, 'animaux')['nb_mots'], 'la copie du membre reste');
    $b->supprimerMonCompte();
    egal([], $c->listerGroupes()['suivis'], 'responsable supprimé : le groupe part');
});

echo "Sauvegarde\n";
essai('sauvegarde → restauration (v2) : identique, comptes compris ; administrateur seulement', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux'], 'exemple' => 'カモノハシが いる。', 'exemple_fr' => 'Il y a un ornithorynque.']);
    $a->enregistrerResultat(motParFr($a, 'ici')['id'], false);
    $a->enregistrerKana('か', true);
    $a->enregistrerKanji('日', 'lecture', true);
    $a->creerChapitre('révision', 'Mes révisions', ['chap:mois']);
    $b->publierChapitre('animaux@2', 'Genki', '3');
    $g = $b->creerGroupe('Classe');
    $b->definirChapitresGroupe($g['id'], ['animaux@2', 'mois']);
    $recus = $a->rejoindreGroupe($g['code'])['chapitres_recus'];
    $a->enregistrerInterro('mois', 9, 12);
    $a->enregistrerInterro($recus[0], 1, 1);
    leve(function () use ($b) { $b->sauvegarde(); }, 'Réservé', 403);
    $s = json_decode(json_encode($a->sauvegarde(), JSON_UNESCAPED_UNICODE), true);
    $pdo2 = baseNeuve();
    $a2 = compte($pdo2, 'a@x.fr');
    egal(2, $a2->restaurer($s)['comptes']);
    // Comparé en JSON : `preferences` est un objet, et deux objets ne sont jamais ===.
    $a->ecrirePreference('theme', 'sombre');
    $s = json_decode(json_encode($a->sauvegarde(), JSON_UNESCAPED_UNICODE), true);
    $a2->restaurer($s);
    egal(json_encode($a->toutesLesDonnees()), json_encode(compte($pdo2, 'a@x.fr')->toutesLesDonnees()), 'compte a (préférences comprises)');
    egal(json_encode($b->toutesLesDonnees()), json_encode(compte($pdo2, 'b@x.fr')->toutesLesDonnees()), 'compte b');
    egal(json_encode($a->listerPublications()), json_encode(compte($pdo2, 'a@x.fr')->listerPublications()), 'publications (BL-013)');
    egal(json_encode($b->listerGroupes()), json_encode(compte($pdo2, 'b@x.fr')->listerGroupes()), 'groupes du responsable (BL-017)');
    egal(json_encode($a->listerGroupes()), json_encode(compte($pdo2, 'a@x.fr')->listerGroupes()), 'groupes du membre');
    leve(function () use ($a2) { $a2->restaurer(['format' => 'autre']); }, 'sauvegarde complète');
});
essai('restauration d’une sauvegarde v1 (un seul utilisateur) : le perso va au compte qui restaure', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $v1 = [
        'format' => 'nihonjo_sauvegarde', 'version_schema' => 1,
        'categories' => [['nom' => 'Vocabulaire', 'ordre' => 1], ['nom' => 'Personnel', 'ordre' => 4]],
        'chapitres' => [['id' => 'vocabulaire_p_45', 'categorie' => 'Vocabulaire', 'ordre' => 10, 'origine' => 'cours'], ['id' => 'personnel', 'categorie' => 'Personnel', 'ordre' => 0, 'origine' => 'perso']],
        'mots' => [
            ['id' => 1, 'fr' => ['ici'], 'jp_kana' => ['ここ'], 'origine' => 'cours', 'chapitres' => ['vocabulaire_p_45'], 'thematiques' => ['lieu'], 'progression' => ['statut' => 'acquis', 'nb_reussites' => 2, 'nb_echecs' => 0]],
            ['id' => 2, 'fr' => ['axolotl'], 'jp_kana' => ['ウーパールーパー'], 'origine' => 'perso', 'chapitres' => ['personnel'], 'thematiques' => ['animal']],
        ],
    ];
    egal(['mots' => 2, 'comptes' => 1], $a->restaurer($v1));
    $a = compte($pdo, 'a@x.fr');
    egal(['mes_mots@1'], motParFr($a, 'axolotl')['chapitres'], '« personnel » d’une vieille sauvegarde devenu « Mes mots » au chargement');
    egal('acquis', motParFr($a, 'ici')['progression']['statut']);
    $pi = motParFr($a, 'ici')['progression'];
    egal([2, true], [$pi['serie'], $pi['production']], 'sauvegarde sans paliers : un acquis garde ses paliers');
    egal(true, $pi['acquis_le'] !== null && $pi['prochaine_revision'] !== null, 'sauvegarde sans paliers : une date d’acquisition et de rafraîchissement');
    egal(true, motParFr($a, 'ici')['modifiable'], 'toujours administrateur');
});

echo "Jetons Firebase\n";
// Une paire de clés et un certificat faits ici jouent le rôle de ceux de Google.
$cle = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$csr = openssl_csr_new(['commonName' => 'essai'], $cle, ['digest_alg' => 'sha256']);
openssl_x509_export(openssl_csr_sign($csr, null, $cle, 1, ['digest_alg' => 'sha256']), $CERT);
$MAINTENANT = 1_800_000_000;
function jeton(array $charge, array $entete = []): string
{
    global $cle;
    $b64 = function (string $s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); };
    $tete = $b64(json_encode($entete + ['alg' => 'RS256', 'kid' => 'k1', 'typ' => 'JWT']));
    $corps = $b64(json_encode($charge));
    openssl_sign("$tete.$corps", $signature, $cle, OPENSSL_ALGO_SHA256);
    return "$tete.$corps." . $b64($signature);
}
function verificateur(): VerificateurJetonFirebase
{
    global $CERT, $MAINTENANT;
    return new VerificateurJetonFirebase('odyvresse', function () use ($CERT) { return ['k1' => $CERT]; }, function () use ($MAINTENANT) { return $MAINTENANT; });
}
function chargeValide(array $plus = []): array
{
    global $MAINTENANT;
    return $plus + ['iss' => 'https://securetoken.google.com/odyvresse', 'aud' => 'odyvresse', 'sub' => 'uid123',
        'iat' => $MAINTENANT - 60, 'auth_time' => $MAINTENANT - 60, 'exp' => $MAINTENANT + 3000, 'email' => 'jose@x.fr', 'name' => 'José'];
}
essai('jeton valide : revendications rendues', function () {
    $r = verificateur()->verifier(jeton(chargeValide()));
    egal(['uid123', 'jose@x.fr'], [$r['sub'], $r['email']]);
});
essai('jetons refusés : expiré, autre projet, autre émetteur, alg none, signature altérée, kid inconnu, illisible', function () {
    global $MAINTENANT;
    $v = verificateur();
    leve(function () use ($v, $MAINTENANT) { $v->verifier(jeton(chargeValide(['exp' => $MAINTENANT - 1]))); }, 'expirée', 401);
    leve(function () use ($v) { $v->verifier(jeton(chargeValide(['aud' => 'autre']))); }, 'aud', 401);
    leve(function () use ($v) { $v->verifier(jeton(chargeValide(['iss' => 'https://securetoken.google.com/autre']))); }, 'iss', 401);
    leve(function () use ($v) { $v->verifier(jeton(chargeValide(), ['alg' => 'none'])); }, 'algorithme', 401);
    leve(function () use ($v) { $v->verifier(jeton(chargeValide(), ['kid' => 'k9'])); }, 'certificat inconnu', 401);
    leve(function () use ($v, $MAINTENANT) { $v->verifier(jeton(chargeValide(['iat' => $MAINTENANT + 3600]))); }, 'date', 401);
    $j = explode('.', jeton(chargeValide()));
    $j[1] = rtrim(strtr(base64_encode(json_encode(chargeValide(['sub' => 'pirate']))), '+/', '-_'), '=');
    leve(function () use ($v, $j) { $v->verifier(implode('.', $j)); }, 'signature', 401);
    leve(function () use ($v) { $v->verifier('pas-un-jeton'); }, 'illisible', 401);
});

echo "Sessions et Discord\n";
function configEssai(PDO $pdo = null): array
{
    return [
        'chemin_secret' => cheminJetable() . '.key', 'administrateurs' => [],
        'firebase' => ['projectId' => 'odyvresse'],
        'discord' => ['client_id' => '123', 'client_secret' => 'secret-essai', 'retour' => 'http://localhost:8080/api/discord.php'],
    ];
}
/** Un faux Discord : répond au code « bon-code » ; garde la trace des requêtes. */
function fauxDiscord(array $profil, array &$traces = null): callable
{
    $traces = [];
    return function (string $methode, string $url, array $entetes, ?string $corps) use ($profil, &$traces) {
        $traces[] = [$methode, $url, $corps];
        if ($url === ConnexionDiscord::URL_JETON) {
            parse_str((string) $corps, $p);
            return ($p['code'] ?? '') === 'bon-code' && ($p['client_secret'] ?? '') === 'secret-essai'
                ? [200, json_encode(['access_token' => 'acces', 'token_type' => 'Bearer'])] : [400, '{"error":"invalid_grant"}'];
        }
        return in_array('Authorization: Bearer acces', $entetes, true) ? [200, json_encode($profil)] : [401, '{}'];
    };
}
/** Simule l'aller (debut) puis le retour de Discord ; rend l'adresse finale. */
function allerRetourDiscord(PDO $pdo, array $config, string $intention, array $profil, string $code = 'bon-code'): string
{
    $_SERVER['SCRIPT_NAME'] = '/api/discord.php';
    $url = Authentification::debutDiscord($config, $intention);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
    egal(['code', '123', 'identify email', 'http://localhost:8080/api/discord.php'], [$q['response_type'], $q['client_id'], $q['scope'], $q['redirect_uri']]);
    return Authentification::retourDiscord($pdo, $config, ['code' => $code, 'state' => $q['state']], fauxDiscord($profil));
}
$PROFIL_DISCORD = ['id' => '987', 'username' => 'kitsune', 'global_name' => 'Kitsune', 'email' => 'k@x.fr', 'verified' => true, 'avatar' => 'abc'];

essai('jetons signés : charge rendue ; signature altérée, autre clé, date passée refusées', function () {
    $j = new JetonsSignes(str_repeat('a', 64));
    $jeton = $j->signer(['t' => 'session', 'c' => 3], 60);
    egal(3, $j->lire($jeton)['c']);
    egal(null, (new JetonsSignes(str_repeat('b', 64)))->lire($jeton), 'autre clé');
    [$corps, $sig] = explode('.', $jeton);
    $faux = rtrim(strtr(base64_encode(json_encode(['t' => 'session', 'c' => 1, 'exp' => time() + 60])), '+/', '-_'), '=');
    egal(null, $j->lire("$faux.$sig"), 'charge changée');
    egal(null, $j->lire($j->signer(['c' => 3], -1)), 'expiré');
    egal(null, $j->lire('nimporte'), 'illisible');
    $chemin = cheminJetable() . '.key';
    JetonsSignes::depuisFichier($chemin);
    egal(64, strlen((string) file_get_contents($chemin)), 'clé créée au premier besoin');
    @unlink($chemin);
});
essai('Discord, inscription : identité « discord:<id> », compte créé, session ouverte, puis déconnexion', function () use ($PROFIL_DISCORD) {
    $pdo = baseNeuve();
    compte($pdo, 'jose@x.fr');
    $config = configEssai();
    $_COOKIE = [];
    $traces = null;
    $vers = allerRetourDiscord($pdo, $config, 'inscription', $PROFIL_DISCORD);
    egal('/#/reviser?bienvenue=1', $vers);
    $c = $pdo->query("SELECT id, uid, email, nom, fournisseur, photo FROM utilisateur WHERE uid = 'discord:987'")->fetch();
    egal([2, 'k@x.fr', 'Kitsune', 'discord', 'https://cdn.discordapp.com/avatars/987/abc.png?size=128'], [(int) $c['id'], $c['email'], $c['nom'], $c['fournisseur'], $c['photo']]);
    egal(true, isset($_COOKIE[Cookies::SESSION]), 'session posée');
    egal(false, isset($_COOKIE[Cookies::DISCORD]), 'aller-retour effacé');
    egal(2, Authentification::utilisateur($pdo, $config, 'firebase')['id'], 'la session ouvre le compte');
    Authentification::deconnecter();
    leve(function () use ($pdo, $config) { Authentification::utilisateur($pdo, $config, 'firebase'); }, 'Connexion requise', 401);
});
essai('Discord, connexion sans compte : « inexistant », identité en attente, puis « Créer le compte »', function () use ($PROFIL_DISCORD) {
    $pdo = baseNeuve();
    compte($pdo, 'jose@x.fr');
    $config = configEssai();
    $_COOKIE = [];
    egal('/#/connexion?discord=inexistant', allerRetourDiscord($pdo, $config, 'connexion', $PROFIL_DISCORD));
    egal(1, (int) $pdo->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn(), 'rien de créé');
    egal(['nom' => 'Kitsune', 'email' => 'k@x.fr'], array_intersect_key(Authentification::attenteDiscord($config), ['nom' => 0, 'email' => 0]));
    $r = Authentification::inscrire($pdo, $config, 'firebase');
    egal([2, true, 'discord'], [$r['compte']['id'], $r['nouveau'], $r['compte']['fournisseur']]);
    egal(null, Authentification::attenteDiscord($config), 'attente effacée');
    egal(2, Authentification::utilisateur($pdo, $config, 'firebase')['id']);
    egal('/#/reviser', allerRetourDiscord($pdo, $config, 'connexion', $PROFIL_DISCORD), 'connexion suivante');
});
essai('Discord : e-mail non vérifié ignoré (pas de rôle d’administrateur volé) ; état falsifié, refus, mauvais code', function () use ($PROFIL_DISCORD) {
    $pdo = baseNeuve();
    compte($pdo, 'jose@x.fr');
    $config = configEssai();
    $config['administrateurs'] = ['jose@x.fr'];
    $_COOKIE = [];
    allerRetourDiscord($pdo, $config, 'inscription', ['email' => 'jose@x.fr', 'verified' => false] + $PROFIL_DISCORD);
    egal(['', 'membre'], $pdo->query("SELECT email, role FROM utilisateur WHERE uid = 'discord:987'")->fetch(PDO::FETCH_NUM));
    $_SERVER['SCRIPT_NAME'] = '/api/discord.php';
    Authentification::debutDiscord($config, 'connexion');
    egal('/#/connexion?discord=expire', Authentification::retourDiscord($pdo, $config, ['code' => 'bon-code', 'state' => 'faux'], fauxDiscord($PROFIL_DISCORD)));
    egal('/#/connexion?discord=expire', Authentification::retourDiscord($pdo, $config, ['code' => 'bon-code', 'state' => 'x'], fauxDiscord($PROFIL_DISCORD)), 'sans aller (cookie consommé)');
    Authentification::debutDiscord($config, 'connexion');
    egal('/#/connexion?discord=refuse', Authentification::retourDiscord($pdo, $config, ['error' => 'access_denied'], fauxDiscord($PROFIL_DISCORD)));
    $journal = ini_set('error_log', '/dev/null'); // l'échec est journalisé : pas dans la sortie des essais
    egal('/#/connexion?discord=erreur', allerRetourDiscord($pdo, $config, 'connexion', $PROFIL_DISCORD, 'mauvais-code'));
    ini_set('error_log', (string) $journal);
    $_SERVER['SCRIPT_NAME'] = '/nihonjo/api/discord.php';
    egal('/nihonjo/', Authentification::racine(), 'application dans un sous-dossier');
    $_SERVER['SCRIPT_NAME'] = '/api/discord.php';
});
essai('session Discord : un compte supprimé dont l’id est redonné à un autre n’est pas ouvert', function () use ($PROFIL_DISCORD) {
    $pdo = baseNeuve();
    compte($pdo, 'jose@x.fr');
    $config = configEssai();
    $_COOKIE = [];
    allerRetourDiscord($pdo, $config, 'inscription', $PROFIL_DISCORD);
    $session = $_COOKIE[Cookies::SESSION];
    Comptes::supprimer($pdo, 2);
    egal(2, Comptes::pourIdentite($pdo, identite('marie@x.fr'), [], true)['id'], 'id redonné');
    $_COOKIE = [Cookies::SESSION => $session];
    leve(function () use ($pdo, $config) { Authentification::utilisateur($pdo, $config, 'firebase'); }, 'Connexion requise', 401);
    egal(false, isset($_COOKIE[Cookies::SESSION]), 'session périmée effacée');
});
essai('Discord sans secret : pas de bouton, « discord_absent » ; fournisseurs annoncés par « sante »', function () {
    $config = configEssai();
    egal(['google' => true, 'discord' => true], Authentification::pourInterface($config, 'firebase')['fournisseurs']);
    $config['discord']['client_secret'] = '';
    egal(['google' => true, 'discord' => false], Authentification::pourInterface($config, 'firebase')['fournisseurs']);
    egal(['google' => false, 'discord' => false], Authentification::pourInterface(configEssai(), 'dev')['fournisseurs']);
    leve(function () use ($config) { Authentification::debutDiscord($config, 'connexion'); }, 'pas configurée', 404);
});
essai('mode dev : connexion sans compte → compte_inexistant, « compte.creer » l’inscrit', function () {
    $pdo = baseNeuve();
    $config = configEssai();
    $_COOKIE = [];
    $_SERVER['HTTP_X_NIHONJO_DEV_EMAIL'] = 'premier@x.fr';
    egal(1, Authentification::utilisateur($pdo, $config, 'dev')['id'], 'compte initial réclamé');
    $_SERVER['HTTP_X_NIHONJO_DEV_EMAIL'] = 'second@x.fr';
    leve(function () use ($pdo, $config) { Authentification::utilisateur($pdo, $config, 'dev'); }, 'Aucun compte', 404);
    $r = Authentification::inscrire($pdo, $config, 'dev');
    egal([2, true, 'dev'], [$r['compte']['id'], $r['nouveau'], $r['compte']['fournisseur']]);
    unset($_SERVER['HTTP_X_NIHONJO_DEV_EMAIL']);
    leve(function () use ($pdo, $config) { Authentification::inscrire($pdo, $config, 'dev'); }, 'Connexion requise', 401);
});

echo "Routeur\n";
essai('action inconnue → 404, mauvais verbe → 405, paramètre manquant → 400', function () {
    $api = new Api(compte(baseNeuve(), 'a@x.fr'));
    foreach ([['GET', 'nimporte', 404], ['GET', 'mot.supprimer', 405], ['POST', 'mot.supprimer', 400]] as [$verbe, $action, $code]) {
        try { $api->traiter($verbe, $action, []); throw new RuntimeException('pas levé'); } catch (ErreurApi $e) { egal($code, $e->statutHttp, $action); }
    }
});
essai('routeur : les actions du gestionnaire, de l’import et des préférences', function () {
    $pdo = baseNeuve();
    $api = new Api(compte($pdo, 'a@x.fr'));
    egal(['cle' => 'theme'], $api->traiter('POST', 'preference.ecrire', ['cle' => 'theme', 'valeur' => 'sombre']));
    // Le rappel quotidien de l'application (BL-012) : une préférence du compte, relue telle quelle.
    egal(['cle' => 'rappel'], $api->traiter('POST', 'preference.ecrire', ['cle' => 'rappel', 'valeur' => ['actif' => false, 'heure' => '07:30']]));
    egal(['actif' => false, 'heure' => '07:30'], ((array) $api->traiter('GET', 'donnees', [])['preferences'])['rappel']);
    $r = $api->traiter('POST', 'import.mots', ['mots' => [['fr' => 'Pikachu', 'kana' => 'x', 'jp_kana' => ['ピカチュウ']]], 'chapitres' => [], 'nouveau_chapitre' => 'pokémon']);
    egal('pokémon@1', $r['chapitre']);
    $id = motParFr(compte($pdo, 'a@x.fr'), 'Pikachu')['id'];
    egal(['retires' => 1, 'gardes' => 0], $api->traiter('POST', 'chapitre.retirerMots', ['id' => 'pokémon@1', 'mots' => [$id]]));
    egal(['ajoutes' => 1, 'deja' => 0, 'refuses' => 0], $api->traiter('POST', 'chapitre.ajouterMots', ['id' => 'pokémon@1', 'mots' => [$id]]));
    // La bibliothèque (BL-013).
    $pub = $api->traiter('POST', 'publication.publier', ['chapitre' => 'pokémon@1', 'manuel' => 'Pokédex', 'lecon' => '1'])['id'];
    $autre = new Api(compte($pdo, 'b@x.fr'));
    egal(['Pokédex'], array_column($autre->traiter('GET', 'publications', [])['publications'], 'manuel'));
    egal('pokémon@2', $autre->traiter('POST', 'publication.copier', ['id' => $pub])['id']);
    egal(['id' => $pub, 'retiree' => true], $api->traiter('POST', 'publication.retirer', ['id' => $pub]));
    // Les groupes (BL-017).
    $g = $api->traiter('POST', 'groupe.creer', ['nom' => 'Classe']);
    egal(['id' => $g['id'], 'chapitres' => ['pokémon@1']], $api->traiter('POST', 'groupe.chapitres', ['id' => $g['id'], 'chapitres' => ['pokémon@1']]));
    $code = $api->traiter('POST', 'groupe.code', ['id' => $g['id']])['code'];
    egal(['pokémon_2@2'], $autre->traiter('POST', 'groupe.rejoindre', ['code' => $code])['chapitres_recus']);
    egal(1, $api->traiter('GET', 'groupes', [])['diriges'][0]['nb_membres']);
    egal(['id' => $g['id'], 'quitte' => true], $autre->traiter('POST', 'groupe.quitter', ['id' => $g['id']]));
    egal(['id' => $g['id'], 'supprime' => true], $api->traiter('POST', 'groupe.supprimer', ['id' => $g['id']]));
    // L'interro du chapitre (BL-071).
    $r = $api->traiter('POST', 'interro.resultat', ['chapitre' => 'pokémon@1', 'justes' => 1, 'mots' => 1]);
    egal(['pokémon@1', 20.0], [$r['chapitre'], $r['note']]);
});
essai('interro du chapitre (BL-071) : dernière note gardée, bornée, par compte ; suit le chapitre ; le responsable voit les notes sans nom', function () {
    $pdo = baseNeuve();
    $a = compte($pdo, 'a@x.fr');
    $b = compte($pdo, 'b@x.fr');
    $chap = function (Depot $d, string $cle): array {
        foreach ($d->toutesLesDonnees()['chapitres'] as $c) {
            if ($c['id'] === $cle) {
                return $c;
            }
        }
        throw new RuntimeException("chapitre $cle introuvable");
    };
    $nbMois = (int) $pdo->query("SELECT COUNT(*) FROM mot_chapitre WHERE chapitre_id = 'mois'")->fetchColumn();
    egal(null, $chap($a, 'mois')['interro'], 'pas encore d’interro');
    $r = $a->enregistrerInterro('mois', 7, $nbMois);
    egal([7, $nbMois, Depot::noteSur20(7, $nbMois)], [$r['justes'], $r['mots'], $r['note']]);
    egal(14.5, Depot::noteSur20(29, 40), 'note à une décimale');
    egal(7, $chap($a, 'mois')['interro']['justes'], 'relue avec le chapitre');
    $a->enregistrerInterro('mois', $nbMois, $nbMois);
    egal(20.0, $chap($a, 'mois')['interro']['note'], 'la dernière remplace la précédente');
    egal(1, (int) $pdo->query('SELECT COUNT(*) FROM interro WHERE utilisateur_id = 1')->fetchColumn(), 'une seule ligne');
    egal(null, $chap($b, 'mois')['interro'], 'l’autre compte ne la voit pas');
    leve(function () use ($a, $nbMois) { $a->enregistrerInterro('mois', 1, $nbMois + 1); }, 'invalide');
    leve(function () use ($a) { $a->enregistrerInterro('mois', 0, 0); }, 'invalide');
    leve(function () use ($a) { $a->enregistrerInterro('mois', 3, 2); }, 'invalide');
    leve(function () use ($a) { $a->enregistrerInterro('mois', -1, 2); }, 'invalide');
    leve(function () use ($a) { $a->enregistrerInterro('inconnu', 1, 1); }, 'existe pas', 404);
    $b->enregistrerMot(['fr' => 'platypus', 'jp_kana' => 'カモノハシ', 'chapitres' => ['animaux']]);
    leve(function () use ($a) { $a->enregistrerInterro('animaux@2', 1, 1); }, 'existe pas', 404);
    // Le chapitre renommé garde la note ; supprimé, elle part.
    $b->enregistrerInterro('animaux@2', 0, 1);
    $nouvelle = $b->modifierChapitre('animaux@2', 'bêtes', null)['id'];
    egal(0, $chap($b, $nouvelle)['interro']['justes'], 'suit le renommage');
    $b->supprimerChapitre($nouvelle);
    egal(0, (int) $pdo->query('SELECT COUNT(*) FROM interro WHERE utilisateur_id = 2')->fetchColumn(), 'part avec le chapitre');
    // Le groupe : les notes des membres sur leur copie, sans nom.
    $c = compte($pdo, 'c@x.fr');
    $g = $a->creerGroupe('Classe');
    $a->definirChapitresGroupe($g['id'], ['mois']);
    $copieB = $b->rejoindreGroupe($g['code'])['chapitres_recus'][0];
    $copieC = $c->rejoindreGroupe($g['code'])['chapitres_recus'][0];
    $nbCopie = count(array_filter($b->toutesLesDonnees()['mots'], function ($m) use ($copieB) { return in_array($copieB, $m['chapitres'], true); }));
    $b->enregistrerInterro($copieB, $nbCopie, $nbCopie);
    $c->enregistrerInterro($copieC, 0, $nbCopie);
    $ligne = $a->listerGroupes()['diriges'][0]['chapitres'][0];
    egal([[20.0, 0.0], 10.0], [$ligne['interros'], $ligne['moyenne']], 'notes et moyenne');
    egal(false, strpos(json_encode($a->listerGroupes()), 'b@x.fr') !== false, 'aucune adresse');
    $c->quitterGroupe($g['id']);
    egal([20.0], $a->listerGroupes()['diriges'][0]['chapitres'][0]['interros'], 'un membre parti ne compte plus');
    // La note du responsable sur le chapitre source n'entre pas.
    egal(1, count($a->listerGroupes()['diriges'][0]['chapitres'][0]['interros']), 'pas celle du responsable');
});
essai('routeur : « Mon compte » (profil, pseudo, suppression confirmée) ; refus sur un poste sans connexion', function () {
    $pdo = baseNeuve();
    compte($pdo, 'a@x.fr');
    $api = new Api(compte($pdo, 'b@x.fr'));
    egal('b@x.fr', $api->traiter('GET', 'compte.profil', [])['compte']['email']);
    egal('Bee', $api->traiter('POST', 'compte.modifier', ['pseudo' => 'Bee'])['nom']);
    leve(function () use ($api) { $api->traiter('POST', 'compte.supprimer', []); }, 'non confirmée');
    egal(2, $api->traiter('POST', 'compte.supprimer', ['confirmation' => 'supprimer'])['id']);
    $local = new Api(new Depot($pdo, Comptes::lire($pdo, 1)), 'aucune');
    leve(function () use ($local) { $local->traiter('POST', 'compte.supprimer', ['confirmation' => 'supprimer']); }, 'poste local');
    egal(1, count($local->traiter('GET', 'comptes.lister', [])['comptes']));
});
essai('mode « dev » : seulement par la variable d’environnement', function () {
    putenv('NIHONJO_AUTH');
    egal('firebase', Authentification::mode(['authentification' => 'dev']));
    egal('aucune', Authentification::mode(['authentification' => 'aucune']));
    putenv('NIHONJO_AUTH=dev');
    egal('dev', Authentification::mode([]));
    putenv('NIHONJO_AUTH=aucune');
    egal('aucune', Authentification::mode(['authentification' => 'firebase']));
    putenv('NIHONJO_AUTH=nimporte');
    egal('firebase', Authentification::mode([]));
    putenv('NIHONJO_AUTH');
});
essai('sauvegarde automatique (BL-032) : clé exigée, copie complète et lisible', function () {
    $court = ['cle_sauvegarde' => 'trop-courte'];
    egal(null, SauvegardeAuto::cleDuServeur($court), 'clé trop courte = fermé');
    egal(false, SauvegardeAuto::cleValide($court, 'trop-courte'));
    egal(false, SauvegardeAuto::cleValide([], ''), 'sans clé : fermé');
    $cle = str_repeat('ab', 20);
    egal(true, SauvegardeAuto::cleValide(['cle_sauvegarde' => $cle], $cle . "\n"));
    egal(false, SauvegardeAuto::cleValide(['cle_sauvegarde' => $cle], strrev($cle) . 'x'));
    $chemin = cheminJetable();
    $pdo = Base::ouvrir($chemin);
    Amorcage::siBaseVide($pdo, $GLOBALS['AMORCE']);
    compte($pdo, 'a@x.fr');
    $copie = SauvegardeAuto::instantane($pdo, $chemin);
    try {
        egal(dirname($chemin), dirname($copie), 'copie à côté de la base');
        $lue = Base::ouvrir($copie);
        egal('ok', $lue->query('PRAGMA integrity_check')->fetchColumn());
        foreach (['mot', 'utilisateur', 'chapitre'] as $t) {
            egal((int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn(), (int) $lue->query("SELECT COUNT(*) FROM $t")->fetchColumn(), $t);
        }
        $lue = null;
    } finally {
        @unlink($copie);
    }
});

essai('chapitres JLPT (BL-045) : les fichiers d’outils/jlpt s’importent dans le cours sans perte ; un mot du manuel y est rangé, pas recopié', function () {
    $pdo = baseNeuve();
    $admin = compte($pdo, 'a@x.fr');
    $avant = (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL')->fetchColumn();
    $crees = 0;
    foreach (['n5' => 'JLPT_N5', 'n4' => 'JLPT_N4'] as $niveau => $cle) {
        $f = json_decode((string) file_get_contents(__DIR__ . "/../outils/jlpt/import_jlpt_$niveau.json"), true);
        egal($cle, $admin->creerChapitre(str_replace('_', ' ', $cle), 'JLPT', [], true)['id'] ?? $cle, 'clé du chapitre');
        $r = $admin->importerMots($f['mots'], 'ajouter', $f['categories_chapitres'], 'cours', [$cle]);
        egal(0, $r['ignores'], "$niveau : aucun mot refusé");
        egal(count($f['mots']), $r['crees'] + $r['fusionnes'], "$niveau : tous importés");
        egal(true, $r['fusionnes'] > 50, "$niveau : des mots du manuel reconnus ({$r['fusionnes']})");
        $crees += $r['crees'];
        $dans = $pdo->prepare('SELECT COUNT(*) FROM mot_chapitre WHERE chapitre_id = ?');
        $dans->execute([$cle]);
        egal(true, (int) $dans->fetchColumn() >= $r['crees'], "$niveau : rangés dans $cle");
    }
    egal($avant + $crees, (int) $pdo->query('SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL')->fetchColumn(), 'pas de doublon des mots du manuel');
    // 駅 (gare) est au manuel et au N5 : un seul mot, dans les deux chapitres.
    $gare = $pdo->query("SELECT m.id FROM mot m WHERE m.jp_kanji = '[\"駅\"]' AND m.proprietaire_id IS NULL")->fetchAll(PDO::FETCH_COLUMN);
    egal(1, count($gare), 'un seul « gare »');
    $chaps = $pdo->query('SELECT chapitre_id FROM mot_chapitre WHERE mot_id = ' . (int) $gare[0])->fetchAll(PDO::FETCH_COLUMN);
    egal(true, in_array('JLPT_N5', $chaps, true) && count($chaps) >= 2, '« gare » dans le manuel et le JLPT N5');
});

essai('défi du jour Discord (BL-050) : mots du cours seulement, même tirage le même jour, réponses sous spoiler, webhooks filtrés', function () {
    $pdo = baseNeuve();
    $membre = compte($pdo, 'b@x.fr');
    $membre->enregistrerMot(['fr' => 'secretperso', 'jp_kana' => 'ひみつ']);
    $r = DefiDiscord::reglages([]);
    egal(5, $r['nombre']);
    egal([], $r['webhooks'], 'aucun webhook par défaut');
    // Pas de chapitre JLPT_N5 dans la base neuve : tout le cours.
    $candidats = Depot::motsPourDefi($pdo, 'JLPT_N5');
    egal(true, count($candidats) > 100, 'repli sur tout le cours');
    foreach ($candidats as $m) {
        egal(true, !in_array('secretperso', $m['fr'], true), 'jamais un mot de compte');
    }
    $a = DefiDiscord::preparer($pdo, $r, '2026-12-03');
    $b = DefiDiscord::preparer($pdo, $r, '2026-12-03');
    $c = DefiDiscord::preparer($pdo, $r, '2026-12-04');
    egal(5, count($a['mots']));
    egal(array_column($a['mots'], 'id'), array_column($b['mots'], 'id'), 'même jour, mêmes mots');
    egal(true, array_column($a['mots'], 'id') !== array_column($c['mots'], 'id'), 'autre jour, autres mots');
    $texte = $a['message']['content'];
    egal(true, strpos($texte, '03/12/2026') !== false, 'la date');
    egal(true, strpos($texte, '<https://nihonjo.odyvresse.com/>') !== false, 'le lien');
    egal(5, substr_count($texte, ' → ||'), 'cinq réponses sous spoiler');
    egal(['parse' => []], $a['message']['allowed_mentions'], 'aucune mention');
    // Un chapitre du cours donné : ses mots seulement.
    $chap = (string) $pdo->query("SELECT c.id FROM chapitre c WHERE c.proprietaire_id IS NULL AND EXISTS (SELECT 1 FROM mot_chapitre mc WHERE mc.chapitre_id = c.id) ORDER BY c.id LIMIT 1")->fetchColumn();
    $dans = $pdo->prepare('SELECT mot_id FROM mot_chapitre WHERE chapitre_id = ?');
    $dans->execute([$chap]);
    $ids = array_map('intval', $dans->fetchAll(PDO::FETCH_COLUMN));
    foreach (Depot::motsPourDefi($pdo, $chap) as $m) {
        egal(true, in_array($m['id'], $ids, true), "un mot de $chap");
    }
    // Un texte qui imiterait la mise en forme ne sort pas du spoiler.
    $m = DefiDiscord::message([['fr' => ['a||b'], 'jp_kana' => ['あ'], 'jp_kanji' => []]], '2026-12-03', '');
    egal(true, strpos($m['content'], 'a\|\|b') !== false, 'spoiler échappé');
    // Webhooks : seules les adresses Discord en https passent.
    $ok = 'https://discord.com/api/webhooks/123456/abc_DEF-9';
    egal([$ok], DefiDiscord::webhooks([$ok, 'http://discord.com/api/webhooks/1/x', 'https://exemple.com/api/webhooks/1/x', '', $ok]));
    egal([$ok], DefiDiscord::reglages(['defi_discord' => ['webhooks' => $ok, 'nombre' => 99]])['webhooks'], 'une chaîne seule');
    egal(10, DefiDiscord::reglages(['defi_discord' => ['nombre' => 99]])['nombre'], 'au plus 10 mots');
});

essai('doublons du cours (BL-060) : base neuve sans mot identique ni sens principal ambigu ; fusion = chapitres réunis, meilleure progression gardée', function () {
    $pdo = baseNeuve();
    $cours = $pdo->query('SELECT id, fr, jp_kana, jp_kanji FROM mot WHERE proprietaire_id IS NULL')->fetchAll();
    $vus = [];
    foreach ($cours as $m) {
        $cle = $m['fr'] . $m['jp_kana'] . $m['jp_kanji'];
        egal(false, isset($vus[$cle]), 'mot en double : ' . $m['fr']);
        $vus[$cle] = true;
    }
    // Le sens posé en question (le premier) n'attend qu'une réponse.
    $parSens = [];
    foreach ($cours as $m) {
        $fr = Depot::decoderListe($m['fr']);
        $jp = array_merge(Depot::decoderListe($m['jp_kana']), Depot::decoderListe($m['jp_kanji']));
        $cle = mb_strtolower(trim($fr[0]));
        foreach ($parSens[$cle] ?? [] as $autre) {
            egal(true, (bool) array_intersect($autre, $jp), "« {$fr[0]} » attend deux réponses");
        }
        $parSens[$cle][] = $jp;
    }
    egal(3, (int) $pdo->query("SELECT COUNT(*) FROM mot WHERE proprietaire_id IS NULL AND fr LIKE '[\"ce (%'")->fetchColumn(), 'この, その, あの précisés');
    $viande = $pdo->query("SELECT mc.chapitre_id FROM mot m JOIN mot_chapitre mc ON mc.mot_id = m.id WHERE m.proprietaire_id IS NULL AND m.fr = '[\"viande\"]' ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
    egal(['kanji_niveau_2', 'vocabulaire_p_45'], $viande, 'viande : un mot, deux chapitres');

    // La fusion rejouée sur un doublon fabriqué, deux comptes, progressions croisées.
    $a = compte($pdo, 'a@exemple.com');
    compte($pdo, 'b@exemple.com');
    $ua = (int) $pdo->query("SELECT id FROM utilisateur WHERE email = 'a@exemple.com'")->fetchColumn();
    $ub = (int) $pdo->query("SELECT id FROM utilisateur WHERE email = 'b@exemple.com'")->fetchColumn();
    $garde = (int) $pdo->query("SELECT id FROM mot WHERE proprietaire_id IS NULL AND fr = '[\"eau\"]' ORDER BY id LIMIT 1")->fetchColumn();
    $pdo->exec("INSERT INTO mot (fr, jp_romaji, jp_kanji, jp_kana, contexte, origine) SELECT fr, jp_romaji, jp_kanji, jp_kana, 'copie', 'cours' FROM mot WHERE id = $garde");
    $copie = (int) $pdo->lastInsertId();
    $pdo->exec("INSERT INTO mot_chapitre (mot_id, chapitre_id) VALUES ($copie, 'vocabulaire_p_65')");
    $ins = $pdo->prepare('INSERT INTO progression (utilisateur_id, mot_id, statut, nb_reussites) VALUES (?, ?, ?, ?)');
    $ins->execute([$ua, $garde, 'en cours', 2]);
    $ins->execute([$ua, $copie, 'acquis', 1]);   // A : la copie est plus avancée
    $ins->execute([$ub, $garde, 'acquis', 5]);
    $ins->execute([$ub, $copie, 'en cours', 9]); // B : le mot gardé l'est
    $pdo->exec(Base::NETTOYAGE_COURS);
    egal(0, (int) $pdo->query("SELECT COUNT(*) FROM mot WHERE id = $copie")->fetchColumn(), 'copie supprimée');
    egal(1, (int) $pdo->query("SELECT COUNT(*) FROM mot_chapitre WHERE mot_id = $garde AND chapitre_id = 'vocabulaire_p_65'")->fetchColumn(), 'chapitre repris');
    $prog = $pdo->prepare('SELECT statut, nb_reussites FROM progression WHERE utilisateur_id = ? AND mot_id = ?');
    $prog->execute([$ua, $garde]);
    egal(['statut' => 'acquis', 'nb_reussites' => 1], $prog->fetch(), 'A garde son « acquis »');
    $prog->execute([$ub, $garde]);
    egal(['statut' => 'acquis', 'nb_reussites' => 5], $prog->fetch(), 'B garde son « acquis »');
    egal(0, (int) $pdo->query("SELECT COUNT(*) FROM progression WHERE mot_id = $copie")->fetchColumn(), 'pas de progression orpheline');
    $ids = array_column($a->toutesLesDonnees()['mots'], 'id');
    egal(true, in_array($garde, $ids, true) && !in_array($copie, $ids, true), 'A voit le mot gardé, plus la copie');
});

essai('thèmes du cours (BL-061) : ni « nombres », ni « saisons », ni thème de moins de quatre mots ; les mots d’un compte gardent les leurs', function () {
    $pdo = baseNeuve();
    $themes = $pdo->query('SELECT mt.thematique, COUNT(*) FROM mot_thematique mt JOIN mot m ON m.id = mt.mot_id
                            WHERE m.proprietaire_id IS NULL GROUP BY mt.thematique')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (['nombres', 'saisons', 'chiffre'] as $double) {
        egal(false, isset($themes[$double]), "thème « $double » encore là");
    }
    foreach ($themes as $theme => $nb) {
        egal(true, $nb >= 4, "thème « $theme » : $nb mot(s)");
    }

    // La fusion rejouée sur une base existante : un mot du cours qui a les
    // deux thèmes n'en garde qu'un ; le mot d'un compte n'est pas touché.
    $a = compte($pdo, 'a@exemple.com');
    $cours = (int) $pdo->query("SELECT id FROM mot WHERE proprietaire_id IS NULL ORDER BY id LIMIT 1")->fetchColumn();
    $pdo->exec("DELETE FROM mot_thematique WHERE mot_id = $cours");
    $pdo->exec("INSERT INTO mot_thematique (mot_id, thematique) VALUES ($cours, 'nombres'), ($cours, 'nombre'), ($cours, 'fruit')");
    $perso = $a->enregistrerMot(['fr' => 'pomme', 'jp_kana' => 'りんご', 'thematiques' => ['fruit', 'nombres']]);
    $idPerso = (int) $perso['id'];
    $pdo->exec(Base::FUSION_THEMES);
    $lire = $pdo->prepare('SELECT thematique FROM mot_thematique WHERE mot_id = ? ORDER BY thematique');
    $lire->execute([$cours]);
    egal(['nombre', 'nourriture'], $lire->fetchAll(PDO::FETCH_COLUMN), 'mot du cours');
    $lire->execute([$idPerso]);
    egal(['fruit', 'nombres'], $lire->fetchAll(PDO::FETCH_COLUMN), 'mot du compte inchangé');
});

echo "\n$nbEssais essais réussis.\n";
